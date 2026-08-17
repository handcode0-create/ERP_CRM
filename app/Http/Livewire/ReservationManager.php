<?php

namespace App\Http\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\RoomPrice;
use App\Models\Stay;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentType;
use App\Models\Guest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Str;

class ReservationManager extends Component
{
    use WithPagination;

    /*
     |--------------------------------------------------------------------------
     | Écoute des événements navigateur / Alpine
     |--------------------------------------------------------------------------
     |
     | La grille du planning déclenche "open-reservation-modal" via
     | Alpine ($dispatch). Livewire capte l'événement et appelle
     | openModal() avec le payload transmis.
     |
     */
    protected $listeners = [
        'open-reservation-modal' => 'openModal',
    ];

    // Recherche et Filtres
    public $search = '';
    public $statusFilter = 'all';
    public $selectedReservationId = null;

    // Formulaire de Création Rapide
    // Utilisé sur la page /admin/reservations
    public $lastName = '';
    public $firstName = '';
    public $phone = '';
    public $email = '';
    public $checkInDate;
    public $checkOutDate;
    public $depositAmount = 0;
    public $roomId = '';
    public $notes = '';

    // Modale UNIQUE de réservation
    // Déclenchée depuis le planning ou la page réservation
    public $isOpen = false;
    public $roomsList = [];
    public $guestsList = [];
    public $room_id;
    public $guest_id;
    public $check_in_date;
    public $check_out_date;
    public $total_amount;
    public $deposit_amount = 0;
    public $status = 'confirmed';

    // Modale GÉRER
    public $showManageModal = false;
    public $manageReservationId = null;
    public $editCheckInDate = '';
    public $editCheckOutDate = '';
    public $editNights = 0;
    public $addRoomId = '';

    // Modale FACTURE
    public $showInvoiceModal = false;
    public $invoiceReservationId = null;
    public $invoiceId = null;
    public $paymentAmount = 0;
    public $paymentTypeId = '';
    public $transactionRef = '';
    public $paymentTypes = [];

    protected $paginationTheme = 'tailwind';

    /**
     * Initialisation du composant.
     */
    public function mount()
    {
        $this->checkInDate = now()->format('Y-m-d');
        $this->checkOutDate = now()->addDay()->format('Y-m-d');

        $this->paymentTypes = PaymentType::where('is_active', true)->get();
    }

    /**
     * Réinitialise la pagination lors d'une recherche.
     */
    public function updatingSearch()
    {
        $this->resetPage();
    }

    /**
     * Réinitialise la pagination lors d'un changement de filtre.
     */
    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    /**
     * Sélectionne une réservation.
     */
    public function selectReservation($id)
    {
        $this->selectedReservationId = $id;
    }

    /* =========================================================================
     * COMPUTED PROPERTIES
     * ========================================================================= */

    /**
     * Réservation utilisée pour la facture.
     */
    public function getInvoiceReservationProperty()
    {
        if (!$this->invoiceReservationId) {
            return null;
        }

        return Reservation::with([
            'guest',
            'items.room.roomType'
        ])->find($this->invoiceReservationId);
    }

    /**
     * Facture actuellement ouverte.
     */
    public function getInvoiceProperty()
    {
        if (!$this->invoiceId) {
            return null;
        }

        return Invoice::with([
            'guest',
            'items',
            'payments.paymentType',
            'stay.orders.items.menuItem'
        ])->find($this->invoiceId);
    }

    /**
     * Réservation actuellement gérée.
     */
    public function getManageReservationProperty()
    {
        if (!$this->manageReservationId) {
            return null;
        }

        return Reservation::with([
            'guest',
            'items.room.roomType'
        ])->find($this->manageReservationId);
    }

    /* =========================================================================
     * GESTION DE LA FACTURE
     * ========================================================================= */

    /**
     * Ouvre la modale de facture.
     *
     * La facture est liée au séjour (stays),
     * et non directement à la réservation.
     */
    public function openInvoiceModal($reservationId)
    {
        $this->resetValidation();

        $this->paymentTypes = PaymentType::where('is_active', true)->get();

        $reservation = Reservation::with([
            'guest',
            'items.room.roomType'
        ])->find($reservationId);

        if (!$reservation) {
            session()->flash(
                'error',
                'Réservation introuvable.'
            );

            return;
        }

        if ($reservation->items->isEmpty()) {
            session()->flash(
                'error',
                'Cette réservation n\'a aucune chambre associée, impossible de générer une facture.'
            );

            return;
        }

        DB::beginTransaction();

        try {
            $firstItem = $reservation->items->first();

            /*
             * Une réservation doit disposer d'un séjour avant
             * de pouvoir être facturée.
             */
            $stay = Stay::firstOrCreate(
                [
                    'reservation_id' => $reservation->id,
                ],
                [
                    'room_id'            => $firstItem ? $firstItem->room_id : null,
                    'primary_guest_id'   => $reservation->guest_id,
                    'actual_check_in'    => $reservation->check_in_date,
                    'expected_check_out' => $reservation->check_out_date,
                    'status'             => 'active',
                ]
            );

            /*
             * Une facture appartient au séjour via stay_id.
             */
            $invoice = Invoice::firstOrCreate(
                [
                    'stay_id' => $stay->id,
                ],
                [
                    'invoice_number'  => 'FAC-' . strtoupper(Str::random(8)),
                    'guest_id'        => $reservation->guest_id,
                    'created_by'      => Auth::id() ?? 1,
                    'subtotal'        => $reservation->total_amount,
                    'tax_amount'      => 0,
                    'discount_amount' => 0,
                    'total_amount'    => $reservation->total_amount,
                    'paid_amount'     => $reservation->deposit_amount ?? 0,
                    'status'          => (
                        $reservation->deposit_amount >= $reservation->total_amount
                    )
                        ? 'paid'
                        : (
                            $reservation->deposit_amount > 0
                                ? 'partially_paid'
                                : 'unpaid'
                        ),
                    'due_date'        => $reservation->check_out_date,
                ]
            );

            DB::commit();

            /*
             * Synchronisation systématique des lignes
             * de facture avec les chambres de la réservation.
             */
            $this->syncInvoiceWithReservation($reservation->id);

            $this->invoiceReservationId = $reservation->id;
            $this->invoiceId = $invoice->id;

            $this->paymentAmount = 0;
            $this->paymentTypeId = $this->paymentTypes->first()->id ?? '';
            $this->transactionRef = '';

            $this->showInvoiceModal = true;

        } catch (\Exception $e) {

            DB::rollBack();

            session()->flash(
                'error',
                'Erreur d\'ouverture de la facture : ' . $e->getMessage()
            );
        }
    }

    /**
     * Ferme la modale facture.
     */
    public function closeInvoiceModal()
    {
        $this->showInvoiceModal = false;
        $this->invoiceReservationId = null;
        $this->invoiceId = null;
    }

    /**
     * Enregistre un paiement.
     */
    public function recordPayment()
    {
        $this->validate(
            [
                'paymentAmount' => 'required|numeric|min:1',
                'paymentTypeId' => 'required|exists:payment_types,id',
            ],
            [
                'paymentAmount.min' =>
                    'Le montant du règlement doit être supérieur à 0 FCFA.',
            ]
        );

        if (!$this->invoiceId) {
            session()->flash(
                'invoice_error',
                'Aucune facture active.'
            );

            return;
        }

        DB::beginTransaction();

        try {

            Payment::create([
                'invoice_id'            => $this->invoiceId,
                'payment_type_id'       => $this->paymentTypeId,
                'cash_register_id'      => null,
                'user_id'               => Auth::id() ?? 1,
                'amount'                => $this->paymentAmount,
                'transaction_reference' => $this->transactionRef,
                'payment_date'          => now(),
            ]);

            DB::commit();

            /*
             * Recalcul immédiat de la facture.
             */
            $this->syncInvoiceTotals();

            $this->paymentAmount = 0;
            $this->transactionRef = '';

            session()->flash(
                'invoice_success',
                'Paiement enregistré avec succès.'
            );

        } catch (\Exception $e) {

            DB::rollBack();

            session()->flash(
                'invoice_error',
                'Erreur d\'enregistrement du paiement : ' . $e->getMessage()
            );
        }
    }

    /**
     * Synchronise les totaux de la facture.
     */
    private function syncInvoiceTotals()
    {
        if (!$this->invoiceId) {
            return;
        }

        $invoice = Invoice::with([
            'items',
            'payments',
            'stay.orders'
        ])->find($this->invoiceId);

        if (!$invoice) {
            $this->invoiceId = null;
            $this->invoiceReservationId = null;
            $this->showInvoiceModal = false;

            return;
        }

        /*
         * Total des lignes de facture.
         */
        $itemsSubtotal = $invoice->items->sum('total_price');

        /*
         * Total des commandes associées au séjour.
         */
        $ordersTotal = 0;

        if ($invoice->stay && $invoice->stay->orders) {

            $ordersTotal = $invoice
                ->stay
                ->orders
                ->whereIn(
                    'status',
                    [
                        'served',
                        'billed',
                        'completed'
                    ]
                )
                ->sum('total_amount');
        }

        /*
         * Nouveau sous-total.
         */
        $invoice->subtotal =
            $itemsSubtotal + $ordersTotal;

        /*
         * Total général.
         */
        $invoice->total_amount = max(
            0,
            $invoice->subtotal
                - $invoice->discount_amount
                + $invoice->tax_amount
        );

        /*
         * Paiements directs enregistrés.
         */
        $directPayments = $invoice
            ->payments
            ->sum('amount');

        /*
         * Acompte initial de la réservation.
         */
        $reservation = Reservation::find(
            $invoice->stay->reservation_id
        );

        $initialDeposit =
            $reservation->deposit_amount ?? 0;

        /*
         * Total payé.
         */
        $invoice->paid_amount =
            $directPayments + $initialDeposit;

        /*
         * Mise à jour du statut de la facture.
         */
        if ($invoice->paid_amount >= $invoice->total_amount) {

            $invoice->status = 'paid';

        } elseif ($invoice->paid_amount > 0) {

            $invoice->status = 'partially_paid';

        } else {

            $invoice->status = 'unpaid';
        }

        $invoice->save();
    }

    /* =========================================================================
     * SYNCHRONISATION FACTURE <-> RÉSERVATION
     * ========================================================================= */

    /**
     * Synchronise les lignes invoice_items avec reservation_items.
     *
     * Chaque chambre de la réservation devient une ligne
     * d'hébergement dans la facture.
     */
    private function syncInvoiceWithReservation($reservationId)
    {
        $stay = Stay::where(
            'reservation_id',
            $reservationId
        )->first();

        if (!$stay) {
            return;
        }

        $invoice = Invoice::with([
            'items',
            'payments',
            'stay.orders'
        ])->where(
            'stay_id',
            $stay->id
        )->first();

        if (!$invoice) {
            return;
        }

        $reservation = Reservation::with(
            'items.room'
        )->find($reservationId);

        if (!$reservation) {
            return;
        }

        $activeDescriptions = [];

        /*
         * 1. Mise à jour ou création des lignes
         *    de facture correspondant aux chambres.
         */
        foreach ($reservation->items as $rItem) {

            $desc =
                'Hébergement - Chambre #' .
                ($rItem->room->room_number ?? 'N/A');

            $activeDescriptions[] = $desc;

            $invoiceItem = InvoiceItem::where(
                'invoice_id',
                $invoice->id
            )
                ->where(
                    'description',
                    $desc
                )
                ->first();

            if ($invoiceItem) {

                $invoiceItem->update([
                    'quantity'    => $rItem->nights,
                    'unit_price'  => $rItem->unit_price,
                    'total_price' => $rItem->subtotal,
                ]);

            } else {

                InvoiceItem::create([
                    'invoice_id'  => $invoice->id,
                    'description' => $desc,
                    'quantity'    => $rItem->nights,
                    'unit_price'  => $rItem->unit_price,
                    'total_price' => $rItem->subtotal,
                ]);
            }
        }

        /*
         * 2. Suppression des lignes d'hébergement
         *    correspondant aux chambres retirées.
         */
        InvoiceItem::where(
            'invoice_id',
            $invoice->id
        )
            ->where(
                'description',
                'like',
                'Hébergement - Chambre #%'
            )
            ->when(
                !empty($activeDescriptions),
                function ($query) use ($activeDescriptions) {
                    $query->whereNotIn(
                        'description',
                        $activeDescriptions
                    );
                },
                function ($query) {
                    $query->delete();
                }
            )
            ->delete();
    }

        /* =========================================================================
     * MODALE GÉRER (MODIFICATION DATES ET CHAMBRES)
     * ========================================================================= */

    public function openManageModal($reservationId)
    {
        $this->resetValidation();

        $reservation = Reservation::with([
            'guest',
            'items.room.roomType'
        ])->find($reservationId);

        if (!$reservation) {
            session()->flash(
                'manage_error',
                'Réservation introuvable.'
            );

            return;
        }

        $this->manageReservationId = $reservation->id;

        $this->editCheckInDate = optional(
            $reservation->check_in_date
        )->format('Y-m-d');

        $this->editCheckOutDate = optional(
            $reservation->check_out_date
        )->format('Y-m-d');

        // Calcul initial de la durée générale
        $this->calculateEditNights();

        $this->addRoomId = '';

        $this->showManageModal = true;
    }

    /**
     * Ferme la modale Gérer.
     */
    public function closeManageModal()
    {
        $this->showManageModal = false;

        $this->manageReservationId = null;

        $this->editNights = 0;
    }

    /*
     |--------------------------------------------------------------------------
     | Hooks Livewire
     |--------------------------------------------------------------------------
     |
     | Recalcul automatique du nombre de nuits lorsque les dates générales
     | de la réservation sont modifiées.
     |
     */

    public function updatedEditCheckInDate()
    {
        $this->calculateEditNights();
    }

    public function updatedEditCheckOutDate()
    {
        $this->calculateEditNights();
    }

    /**
     * Calcule le nombre de nuits à partir des dates générales.
     */
    private function calculateEditNights()
    {
        $this->editNights = 0;

        if (
            !$this->editCheckInDate ||
            !$this->editCheckOutDate
        ) {
            return;
        }

        try {

            $in = Carbon::parse(
                $this->editCheckInDate
            );

            $out = Carbon::parse(
                $this->editCheckOutDate
            );

            if ($out->greaterThan($in)) {

                $this->editNights = max(
                    1,
                    $in->diffInDays($out)
                );
            }

        } catch (\Exception $e) {

            $this->editNights = 0;
        }
    }

    /**
     * Met à jour les dates générales de la réservation.
     *
     * IMPORTANT :
     * Cette méthode ne modifie pas automatiquement les nuits
     * individuelles des ReservationItem.
     *
     * Les nuits individuelles sont gérées séparément par
     * updateRoomNights().
     */
    public function updateReservationDates()
    {
        $this->validate(
            [
                'editCheckInDate'  => 'required|date',
                'editCheckOutDate' => 'required|date|after:editCheckInDate',
            ],
            [
                'editCheckOutDate.after' =>
                    'La date de départ doit être postérieure à la date d\'arrivée.',
            ]
        );

        $reservation = $this->manageReservation;

        if (!$reservation) {

            session()->flash(
                'manage_error',
                'Réservation introuvable.'
            );

            $this->closeManageModal();

            return;
        }

        DB::beginTransaction();

        try {

            /*
             * 1. Vérification de la disponibilité de CHAQUE chambre
             *    pour les nouvelles dates.
             *
             * La réservation actuelle est ignorée afin qu'une chambre
             * ne soit pas considérée comme indisponible à cause
             * de sa propre réservation.
             */
            foreach ($reservation->items as $item) {

                if (
                    !$this->isRoomAvailable(
                        $item->room_id,
                        $this->editCheckInDate,
                        $this->editCheckOutDate,
                        $reservation->id
                    )
                ) {

                    session()->flash(
                        'manage_error',
                        'Une ou plusieurs chambres ne sont plus disponibles pour ces dates.'
                    );

                    DB::rollBack();

                    return;
                }
            }

            /*
             * 2. Mise à jour du séjour associé.
             */
            $stay = Stay::where(
                'reservation_id',
                $reservation->id
            )->first();

            if ($stay) {

                $stay->expected_check_out =
                    $this->editCheckOutDate;

                /*
                 * Pour un séjour déjà actif/terminé,
                 * on évite d'écraser actual_check_in.
                 */
                if (
                    !in_array(
                        $stay->status,
                        [
                            'active',
                            'checked_in',
                            'completed'
                        ]
                    )
                ) {

                    $stay->actual_check_in =
                        $this->editCheckInDate;
                }

                $stay->save();
            }

            /*
             * 3. Mise à jour des dates générales de la réservation.
             *
             * IMPORTANT :
             * Les ReservationItem.nights existants ne sont PAS
             * modifiés ici.
             */
            $reservation->update([
                'check_in_date'  => $this->editCheckInDate,
                'check_out_date' => $this->editCheckOutDate,
            ]);

            /*
             * 4. Recalcul du total de la réservation.
             */
            $this->recalculateReservationTotal(
                $reservation->id
            );

            /*
             * 5. Synchronisation immédiate avec la facture.
             */
            $this->syncInvoiceWithReservation(
                $reservation->id
            );

            DB::commit();

            /*
             * Rafraîchissement de l'affichage.
             */
            $this->calculateEditNights();

            session()->flash(
                'manage_success',
                'Les dates générales du séjour ont été mises à jour.'
            );

        } catch (\Exception $e) {

            DB::rollBack();

            session()->flash(
                'manage_error',
                'Une erreur est survenue lors de la mise à jour des dates.'
            );
        }
    }


    /* =========================================================================
     * MODIFICATION INDIVIDUELLE DES CHAMBRES
     * ========================================================================= */

    /**
     * Modifie uniquement le nombre de nuits d'une chambre donnée.
     *
     * IMPORTANT :
     * $itemId correspond à reservation_items.id.
     *
     * Cela permet de modifier une chambre individuellement sans
     * modifier les autres chambres de la réservation.
     */
    public function updateRoomNights($itemId, $nights)
    {
        /*
         * Validation simple côté serveur.
         */
        if (
            !is_numeric($nights) ||
            $nights < 1
        ) {
            return;
        }

        $reservation = $this->manageReservation;

        if (!$reservation) {
            return;
        }

        DB::beginTransaction();

        try {

            /*
             * On recherche UNIQUEMENT le reservation_item
             * appartenant à cette réservation.
             */
            $item = ReservationItem::where(
                'id',
                $itemId
            )
                ->where(
                    'reservation_id',
                    $reservation->id
                )
                ->first();

            if ($item) {

                /*
                 * Modification individuelle de la durée.
                 */
                $item->nights = $nights;

                /*
                 * Recalcul du sous-total de cette chambre.
                 */
                $item->subtotal =
                    $item->unit_price * $nights;

                $item->save();

                /*
                 * Recalcul du montant global de la réservation.
                 */
                $this->recalculateReservationTotal(
                    $reservation->id
                );

                /*
                 * Mise à jour automatique de la facture.
                 */
                $this->syncInvoiceWithReservation(
                    $reservation->id
                );
            }

            DB::commit();

        } catch (\Exception $e) {

            DB::rollBack();

            session()->flash(
                'manage_error',
                'Erreur lors de la mise à jour de la durée de la chambre.'
            );
        }
    }


    /* =========================================================================
     * AJOUT D'UNE CHAMBRE À UNE RÉSERVATION
     * ========================================================================= */

    public function addRoomToReservation()
    {
        $this->validate([
            'addRoomId' => 'required|exists:rooms,id',
        ]);

        $reservation = $this->manageReservation;

        if (!$reservation) {

            session()->flash(
                'manage_error',
                'Réservation introuvable.'
            );

            $this->closeManageModal();

            return;
        }

        DB::beginTransaction();

        try {

            $checkIn = Carbon::parse(
                $reservation->check_in_date
            )->format('Y-m-d');

            $checkOut = Carbon::parse(
                $reservation->check_out_date
            )->format('Y-m-d');

            /*
             * Vérification de disponibilité de la nouvelle chambre.
             */
            if (
                !$this->isRoomAvailable(
                    $this->addRoomId,
                    $checkIn,
                    $checkOut,
                    $reservation->id
                )
            ) {

                session()->flash(
                    'manage_error',
                    'Cette chambre n\'est pas disponible.'
                );

                DB::rollBack();

                return;
            }

            /*
             * Récupération de la chambre et de son type.
             */
            $room = Room::with(
                'roomType'
            )->find(
                $this->addRoomId
            );

            if (!$room) {

                session()->flash(
                    'manage_error',
                    'Chambre introuvable.'
                );

                DB::rollBack();

                return;
            }

            /*
             * Détermination du prix applicable.
             */
            $unitPrice = $this->determineRoomPrice(
                $room,
                $checkIn
            );

            /*
             * Calcul du nombre de nuits initial.
             *
             * Cette valeur peut ensuite être modifiée
             * individuellement dans la modale Gérer.
             */
            $cIn = Carbon::parse($checkIn);
            $cOut = Carbon::parse($checkOut);

            $nights = max(
                1,
                (int) $cIn->diffInDays($cOut)
            );

            /*
             * Création du ReservationItem.
             */
            ReservationItem::create([
                'reservation_id' => $reservation->id,
                'room_id'        => $room->id,
                'unit_price'     => $unitPrice,
                'nights'         => $nights,
                'subtotal'       => $unitPrice * $nights,
            ]);

            /*
             * Recalcul du total de la réservation.
             */
            $this->recalculateReservationTotal(
                $reservation->id
            );

            /*
             * Synchronisation automatique de la facture.
             */
            $this->syncInvoiceWithReservation(
                $reservation->id
            );

            DB::commit();

            /*
             * Reset du select.
             */
            $this->addRoomId = '';

            session()->flash(
                'manage_success',
                'Chambre ajoutée.'
            );

        } catch (\Exception $e) {

            DB::rollBack();

            session()->flash(
                'manage_error',
                'Erreur d\'ajout : ' . $e->getMessage()
            );
        }
    }


    /* =========================================================================
     * SUPPRESSION D'UNE CHAMBRE D'UNE RÉSERVATION
     * ========================================================================= */

    public function removeRoomFromReservation($itemId)
    {
        $reservation = $this->manageReservation;

        if (!$reservation) {

            session()->flash(
                'manage_error',
                'Réservation introuvable.'
            );

            $this->closeManageModal();

            return;
        }

        DB::beginTransaction();

        try {

            /*
             * Une réservation doit conserver au minimum
             * une chambre.
             */
            if (
                $reservation->items()->count() <= 1
            ) {

                session()->flash(
                    'manage_error',
                    'Impossible de retirer la seule chambre.'
                );

                DB::rollBack();

                return;
            }

            /*
             * Suppression uniquement de la ligne ciblée.
             */
            ReservationItem::where(
                'id',
                $itemId
            )
                ->where(
                    'reservation_id',
                    $reservation->id
                )
                ->delete();

            /*
             * Recalcul du total.
             */
            $this->recalculateReservationTotal(
                $reservation->id
            );

            /*
             * Suppression/synchronisation automatique
             * de la ligne correspondante dans invoice_items.
             */
            $this->syncInvoiceWithReservation(
                $reservation->id
            );

            DB::commit();

            session()->flash(
                'manage_success',
                'Chambre retirée.'
            );

        } catch (\Exception $e) {

            DB::rollBack();

            session()->flash(
                'manage_error',
                'Erreur de suppression : ' . $e->getMessage()
            );
        }
    }


    /* =========================================================================
     * PRICING & LOGIQUE DISPONIBILITÉ
     * ========================================================================= */

    /**
     * Détermine le prix d'une chambre.
     *
     * Priorité :
     * 1. Prix saisonnier RoomPrice
     * 2. Prix de base du RoomType
     */
    private function determineRoomPrice(
        Room $room,
        $date
    ) {
        $seasonalPrice = RoomPrice::where(
            'room_type_id',
            $room->room_type_id
        )
            ->where(
                'start_date',
                '<=',
                $date
            )
            ->where(
                'end_date',
                '>=',
                $date
            )
            ->first();

        if ($seasonalPrice) {

            return (int) floatval(
                $seasonalPrice->price
            );
        }

        return (int) floatval(
            $room->roomType->base_price ?? 0
        );
    }

    /**
     * Vérifie si une chambre est disponible.
     *
     * Les réservations annulées ne bloquent pas la chambre.
     *
     * $ignoreReservationId permet d'ignorer la réservation
     * actuellement modifiée.
     */
    private function isRoomAvailable(
        $roomId,
        $checkIn,
        $checkOut,
        $ignoreReservationId = null
    ) {
        return !ReservationItem::where(
            'room_id',
            $roomId
        )
            ->whereHas(
                'reservation',
                function ($query) use (
                    $checkIn,
                    $checkOut,
                    $ignoreReservationId
                ) {

                    if ($ignoreReservationId) {

                        $query->where(
                            'id',
                            '!=',
                            $ignoreReservationId
                        );
                    }

                    /*
                     * Seules les réservations actives
                     * bloquent la disponibilité.
                     */
                    $query->whereIn(
                        'status',
                        [
                            'confirmed',
                            'pending',
                            'checked_in'
                        ]
                    );

                    /*
                     * Détection du chevauchement :
                     *
                     * check_in existant < nouveau check_out
                     * ET
                     * check_out existant > nouveau check_in
                     */
                    $query->where(
                        function ($q) use (
                            $checkIn,
                            $checkOut
                        ) {

                            $q->where(
                                'check_in_date',
                                '<',
                                $checkOut
                            )
                                ->where(
                                    'check_out_date',
                                    '>',
                                    $checkIn
                                );
                        }
                    );
                }
            )
            ->exists();
    }

    /**
     * Recalcule le montant global d'une réservation
     * à partir de ses ReservationItem.
     */
    private function recalculateReservationTotal(
        $reservationId
    ) {
        $reservation = Reservation::with(
            'items'
        )->find(
            $reservationId
        );

        if (!$reservation) {
            return;
        }

        $reservation->total_amount =
            $reservation->items->sum(
                'subtotal'
            );

        $reservation->save();
    }


    /* =========================================================================
     * CRÉATION RAPIDE DE RÉSERVATION
     * Page /admin/reservations
     * ========================================================================= */

    public function storeReservation()
    {
        $this->validate([
            'lastName'      => 'required|string|max:100',
            'firstName'     => 'required|string|max:100',
            'phone'         => 'required|string|max:20',
            'checkInDate'   => 'required|date',
            'checkOutDate'  => 'required|date|after:checkInDate',
            'roomId'        => 'required|exists:rooms,id',
            'depositAmount' => 'nullable|numeric|min:0',
        ], [
            'lastName.required'     => 'Le nom est obligatoire.',
            'firstName.required'    => 'Le prénom est obligatoire.',
            'phone.required'        => 'Le numéro de téléphone est obligatoire.',
            'checkInDate.required'  => 'La date d\'arrivée est obligatoire.',
            'checkOutDate.required' => 'La date de départ est obligatoire.',
            'checkOutDate.after'    => 'La date de départ doit être postérieure à la date d\'arrivée.',
            'roomId.required'       => 'Veuillez sélectionner une chambre.',
            'roomId.exists'         => 'La chambre sélectionnée est invalide.',
        ]);

        DB::beginTransaction();

        try {

            /*
             * Récupération de la chambre et vérification d'existence.
             */
            $room = Room::with('roomType')->find($this->roomId);

            if (!$room) {
                $this->addError('roomId', 'Chambre introuvable.');
                DB::rollBack();
                return;
            }

            /*
             * Vérification de disponibilité avant création.
             */
            if (
                !$this->isRoomAvailable(
                    $this->roomId,
                    $this->checkInDate,
                    $this->checkOutDate
                )
            ) {
                $this->addError(
                    'roomId',
                    'Chambre indisponible pour ces dates.'
                );

                DB::rollBack();
                return;
            }

            /*
             * Réutilisation ou création du client (Guest).
             */
            $guest = Guest::where('phone', $this->phone)->first();

            if (!$guest) {
                $guest = Guest::create([
                    'first_name' => $this->firstName,
                    'last_name'  => $this->lastName,
                    'phone'      => $this->phone,
                    'email'      => $this->email ?: null,
                ]);
            }

            /*
             * Prix de la chambre (utilise le moteur de prix du projet).
             */
            $unitPrice = $this->determineRoomPrice(
                $room,
                $this->checkInDate
            );

            /*
             * Calcul du nombre de nuits et du sous-total.
             */
            $cIn  = Carbon::parse($this->checkInDate);
            $cOut = Carbon::parse($this->checkOutDate);

            $nights   = max(1, (int) $cIn->diffInDays($cOut));
            $subtotal = $unitPrice * $nights;

            /*
             * Création de la réservation.
             */
            $reservation = Reservation::create([
                'code'           => 'RES-' . strtoupper(Str::random(6)),
                'guest_id'       => $guest->id,
                'created_by'     => Auth::id() ?? 1,
                'check_in_date'  => $this->checkInDate,
                'check_out_date' => $this->checkOutDate,
                'total_amount'   => $subtotal,
                'deposit_amount' => $this->depositAmount ?? 0,
                'status'         => $this->status ?? 'confirmed',
                'notes'          => $this->notes,
            ]);

            /*
             * Création de la ligne de réservation.
             */
            ReservationItem::create([
                'reservation_id' => $reservation->id,
                'room_id'        => $room->id,
                'unit_price'     => $unitPrice,
                'nights'         => $nights,
                'subtotal'       => $subtotal,
            ]);

            DB::commit();

            /*
             * Réinitialisation propre du formulaire.
             */
            $this->reset([
                'lastName',
                'firstName',
                'phone',
                'email',
                'notes',
                'depositAmount',
                'roomId'
            ]);

            $this->checkInDate  = now()->format('Y-m-d');
            $this->checkOutDate = now()->addDay()->format('Y-m-d');

            /*
             * Fermeture de la modale et notification.
             */
            $this->dispatch('close-reservation-modal');

            session()->flash(
                'message',
                'Réservation enregistrée avec succès.'
            );

        } catch (\Exception $e) {

            DB::rollBack();

            $this->addError(
                'general',
                'Erreur lors de l’enregistrement : ' . $e->getMessage()
            );
        }
    }

    /**
     * Ferme la modale de réservation.
     */
    public function closeModal()
    {
        $this->isOpen = false;
    }


    /**
     * Enregistre une réservation créée depuis la modale.
     */
    public function saveReservation()
    {
        /*
         * Validation des données.
         */
        $this->validate([
            'room_id' =>
                'required|exists:rooms,id',

            'guest_id' =>
                'required|exists:guests,id',

            'check_in_date' =>
                'required|date',

            'check_out_date' =>
                'required|date|after:check_in_date',

            'total_amount' =>
                'required|numeric|min:0',

            'deposit_amount' =>
                'nullable|numeric|min:0',
        ]);


        /*
         * Vérification de disponibilité.
         *
         * On utilise EXACTEMENT la même méthode que les autres
         * opérations du composant afin d'éviter les doubles réservations.
         */
        if (
            !$this->isRoomAvailable(
                $this->room_id,
                $this->check_in_date,
                $this->check_out_date
            )
        ) {

            $this->addError(
                'check_in_date',
                'La chambre est déjà occupée sur cette période.'
            );

            return;
        }


        DB::beginTransaction();

        try {

            /*
             * Calcul du nombre de nuits.
             */
            $cIn = Carbon::parse(
                $this->check_in_date
            );

            $cOut = Carbon::parse(
                $this->check_out_date
            );

            $nights = max(
                1,
                (int) $cIn->diffInDays($cOut)
            );


            /*
             * Calcul du prix unitaire.
             *
             * Le montant total saisi correspond au montant
             * global de la réservation.
             */
            $unitPrice =
                $nights > 0
                    ? round(
                        $this->total_amount / $nights,
                        2
                    )
                    : $this->total_amount;


            /*
             * Création de la réservation.
             */
            $reservation = Reservation::create([
                'code' =>
                    'RES-' . strtoupper(
                        Str::random(6)
                    ),

                'guest_id' =>
                    $this->guest_id,

                'created_by' =>
                    Auth::id() ?? 1,

                'check_in_date' =>
                    $this->check_in_date,

                'check_out_date' =>
                    $this->check_out_date,

                'total_amount' =>
                    $this->total_amount,

                'deposit_amount' =>
                    $this->deposit_amount ?: 0,

                'notes' =>
                    $this->notes,

                'status' =>
                    $this->status ?: 'confirmed',
            ]);


            /*
             * Création du ReservationItem.
             *
             * Structure conforme à la table reservation_items.
             */
            ReservationItem::create([
                'reservation_id' =>
                    $reservation->id,

                'room_id' =>
                    $this->room_id,

                'unit_price' =>
                    $unitPrice,

                'nights' =>
                    $nights,

                'subtotal' =>
                    $this->total_amount,
            ]);


            DB::commit();


            /*
             * Fermeture de la modale.
             */
            $this->closeModal();


            /*
             * Retour vers le planning.
             *
             * IMPORTANT :
             * Le nom de route doit correspondre à la route réellement
             * déclarée dans routes/web.php.
             */
            return redirect()
                ->route('planning.index')
                ->with(
                    'success',
                    'Réservation enregistrée avec succès.'
                );

        } catch (\Exception $e) {

            DB::rollBack();

            $this->addError(
                'general',
                'Erreur lors de l\'enregistrement : '
                . $e->getMessage()
            );
        }
    }


    /* =========================================================================
     * RENDER
     * ========================================================================= */

    public function render()
    {
        /*
         * Requête principale des réservations.
         *
         * Les relations utilisées ici doivent exister dans les modèles :
         *
         * Reservation
         * ├── guest
         * └── items
         *      └── room
         *           └── roomType
         */
        $query = Reservation::with([
            'guest',
            'items.room.roomType'
        ]);


        /*
         * Filtre par statut.
         */
        if ($this->statusFilter !== 'all') {

            $query->where(
                'status',
                $this->statusFilter
            );
        }


        /*
         * Recherche globale.
         *
         * Recherche sur :
         *
         * - code réservation
         * - prénom client
         * - nom client
         * - téléphone
         * - numéro de chambre
         */
        if (!empty($this->search)) {

            $query->where(function ($q) {

                $q->where(
                    'code',
                    'like',
                    '%' . $this->search . '%'
                )

                ->orWhereHas(
                    'guest',
                    function ($q2) {

                        $q2->where(
                            'first_name',
                            'like',
                            '%' . $this->search . '%'
                        )

                        ->orWhere(
                            'last_name',
                            'like',
                            '%' . $this->search . '%'
                        )

                        ->orWhere(
                            'phone',
                            'like',
                            '%' . $this->search . '%'
                        );
                    }
                )

                ->orWhereHas(
                    'items.room',
                    function ($q3) {

                        $q3->where(
                            'room_number',
                            'like',
                            '%' . $this->search . '%'
                        );
                    }
                );
            });
        }


        /*
         * Pagination.
         */
        $reservations = $query
            ->orderBy(
                'created_at',
                'desc'
            )
            ->paginate(10);


        /*
         * Chambres actuellement disponibles.
         */
        $rooms = Room::with('roomType')
            ->where(
                'status',
                'available'
            )
            ->get();


        /*
         * Réservation sélectionnée.
         */
        $selectedReservation =
            $this->selectedReservationId

                ? Reservation::with([
                    'guest',
                    'items.room.roomType'
                ])->find(
                    $this->selectedReservationId
                )

                : null;


        /*
         * Si aucune réservation n'est sélectionnée,
         * on sélectionne automatiquement la première.
         */
        if (!$selectedReservation) {

            $selectedReservation =
                $reservations->first();

            $this->selectedReservationId =
                $selectedReservation->id ?? null;
        }


        /*
         * Retour de la vue Livewire.
         */
        return view(
            'livewire.reservation-manager',
            [
                'reservations' =>
                    $reservations,

                'selectedReservation' =>
                    $selectedReservation,

                'rooms' =>
                    $rooms,

                'paymentTypes' =>
                    $this->paymentTypes,

                'totalCount' =>
                    Reservation::count(),

                'invoice' =>
                    $this->invoice,

                'invoiceReservation' =>
                    $this->invoiceReservation,

                'manageReservation' =>
                    $this->manageReservation,
            ]
        );
    }
}

