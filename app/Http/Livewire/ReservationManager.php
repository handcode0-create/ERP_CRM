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

    // Recherche et Filtres
    public $search = '';
    public $statusFilter = 'all';
    public $selectedReservationId = null;

    // Formulaire de Création Rapide
    public $lastName = '';
    public $firstName = '';
    public $phone = '';
    public $email = '';
    public $checkInDate;
    public $checkOutDate;
    public $depositAmount = 0;
    public $roomId = '';
    public $notes = '';

    // Modale GÉRER
    public $showManageModal = false;
    public $manageReservationId = null;
    public $editCheckInDate = '';
    public $editCheckOutDate = '';
    public $editNights = 0; // Info globale du séjour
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

    public function mount()
    {
        $this->checkInDate = now()->format('Y-m-d');
        $this->checkOutDate = now()->addDay()->format('Y-m-d');
        $this->paymentTypes = PaymentType::where('is_active', true)->get();
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function selectReservation($id)
    {
        $this->selectedReservationId = $id;
    }

    /* =========================================================================
     * COMPUTED PROPERTIES
     * ========================================================================= */

    public function getInvoiceReservationProperty()
    {
        if (!$this->invoiceReservationId) return null;
        return Reservation::with(['guest', 'items.room.roomType'])->find($this->invoiceReservationId);
    }

    public function getInvoiceProperty()
    {
        if (!$this->invoiceId) return null;
        return Invoice::with(['guest', 'items', 'payments.paymentType', 'stay.orders.items.menuItem'])->find($this->invoiceId);
    }

    public function getManageReservationProperty()
    {
        if (!$this->manageReservationId) return null;
        return Reservation::with(['guest', 'items.room.roomType'])->find($this->manageReservationId);
    }

    /* =========================================================================
     * GESTION DE LA FACTURE
     * ========================================================================= */

    public function openInvoiceModal($reservationId)
    {
        $this->resetValidation();
        $this->paymentTypes = PaymentType::where('is_active', true)->get();
        $reservation = Reservation::with(['guest', 'items.room.roomType'])->find($reservationId);

        if (!$reservation) {
            session()->flash('error', 'Réservation introuvable.');
            return;
        }

        if ($reservation->items->isEmpty()) {
            session()->flash('error', 'Cette réservation n\'a aucune chambre associée, impossible de générer une facture.');
            return;
        }

        DB::beginTransaction();
        try {
            $firstItem = $reservation->items->first();
            $stay = Stay::firstOrCreate([
                'reservation_id' => $reservation->id,
            ], [
                'room_id'            => $firstItem ? $firstItem->room_id : null,
                'primary_guest_id'   => $reservation->guest_id,
                'actual_check_in'    => $reservation->check_in_date,
                'expected_check_out' => $reservation->check_out_date,
                'status'             => 'active',
            ]);

            $invoice = Invoice::firstOrCreate([
                'stay_id' => $stay->id,
            ], [
                'invoice_number'  => 'FAC-' . strtoupper(Str::random(8)),
                'guest_id'        => $reservation->guest_id,
                'created_by'      => Auth::id() ?? 1,
                'subtotal'        => $reservation->total_amount,
                'tax_amount'      => 0,
                'discount_amount' => 0,
                'total_amount'    => $reservation->total_amount,
                'paid_amount'     => $reservation->deposit_amount ?? 0,
                'status'          => ($reservation->deposit_amount >= $reservation->total_amount) ? 'paid' : (($reservation->deposit_amount > 0) ? 'partially_paid' : 'unpaid'),
                'due_date'        => $reservation->check_out_date,
            ]);

            DB::commit();

            // Synchronisation systématique pour s'assurer que les items correspondent
            $this->syncInvoiceWithReservation($reservation->id);

            $this->invoiceReservationId = $reservation->id;
            $this->invoiceId = $invoice->id;
            
            $this->paymentAmount = 0;
            $this->paymentTypeId = $this->paymentTypes->first()->id ?? '';
            $this->transactionRef = '';
            $this->showInvoiceModal = true;
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', 'Erreur d\'ouverture de la facture : ' . $e->getMessage());
        }
    }

    public function closeInvoiceModal()
    {
        $this->showInvoiceModal = false;
        $this->invoiceReservationId = null;
        $this->invoiceId = null;
    }

    public function recordPayment()
    {
        $this->validate([
            'paymentAmount' => 'required|numeric|min:1',
            'paymentTypeId' => 'required|exists:payment_types,id',
        ], [
            'paymentAmount.min' => 'Le montant du règlement doit être supérieur à 0 FCFA.',
        ]);

        if (!$this->invoiceId) {
            session()->flash('invoice_error', 'Aucune facture active.');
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
            $this->syncInvoiceTotals();
            $this->paymentAmount = 0;
            $this->transactionRef = '';
            session()->flash('invoice_success', 'Paiement enregistré avec succès.');
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('invoice_error', 'Erreur d\'enregistrement du paiement : ' . $e->getMessage());
        }
    }

    private function syncInvoiceTotals()
    {
        if (!$this->invoiceId) return;

        $invoice = Invoice::with(['items', 'payments', 'stay.orders'])->find($this->invoiceId);
        if (!$invoice) {
            $this->invoiceId = null;
            $this->invoiceReservationId = null;
            $this->showInvoiceModal = false;
            return;
        }

        $itemsSubtotal = $invoice->items->sum('total_price');
        $ordersTotal = 0;
        if ($invoice->stay && $invoice->stay->orders) {
            $ordersTotal = $invoice->stay->orders->whereIn('status', ['served', 'billed', 'completed'])->sum('total_amount');
        }

        $invoice->subtotal = $itemsSubtotal + $ordersTotal;
        $invoice->total_amount = max(0, $invoice->subtotal - $invoice->discount_amount + $invoice->tax_amount);

        $directPayments = $invoice->payments->sum('amount');
        $reservation = Reservation::find($invoice->stay->reservation_id);
        $initialDeposit = $reservation->deposit_amount ?? 0;
        $invoice->paid_amount = $directPayments + $initialDeposit;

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

    private function syncInvoiceWithReservation($reservationId)
    {
        $stay = Stay::where('reservation_id', $reservationId)->first();
        if (!$stay) return;

        $invoice = Invoice::with(['items', 'payments', 'stay.orders'])->where('stay_id', $stay->id)->first();
        if (!$invoice) return;

        $reservation = Reservation::with('items.room')->find($reservationId);
        $activeDescriptions = [];

        // 1. Mise à jour ou création des lignes de facture correspondantes
        foreach ($reservation->items as $rItem) {
            $desc = 'Hébergement - Chambre #' . ($rItem->room->room_number ?? 'N/A');
            $activeDescriptions[] = $desc;

            $invoiceItem = InvoiceItem::where('invoice_id', $invoice->id)
                                      ->where('description', $desc)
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

        // 2. Suppression des lignes d'hébergement pour les chambres retirées
        InvoiceItem::where('invoice_id', $invoice->id)
                   ->where('description', 'like', 'Hébergement - Chambre #%')
                   ->whereNotIn('description', $activeDescriptions)
                   ->delete();

        // 3. Recalcul des totaux de la facture (Paiements existants conservés)
        $this->invoiceId = $invoice->id; 
        $this->syncInvoiceTotals();
    }


    /* =========================================================================
     * MODALE GÉRER (MODIFICATION DATES ET CHAMBRES)
     * ========================================================================= */

    public function openManageModal($reservationId)
    {
        $this->resetValidation();
        $reservation = Reservation::with(['guest', 'items.room.roomType'])->find($reservationId);

        if (!$reservation) {
            session()->flash('manage_error', 'Réservation introuvable.');
            return;
        }

        $this->manageReservationId = $reservation->id;
        $this->editCheckInDate = optional($reservation->check_in_date)->format('Y-m-d');
        $this->editCheckOutDate = optional($reservation->check_out_date)->format('Y-m-d');
        $this->calculateEditNights(); // Calcul initial de la durée générale
        $this->addRoomId = '';
        $this->showManageModal = true;
    }

    public function closeManageModal()
    {
        $this->showManageModal = false;
        $this->manageReservationId = null;
        $this->editNights = 0;
    }

    // Hooks Livewire pour actualisation dynamique des dates générales
    public function updatedEditCheckInDate() { $this->calculateEditNights(); }
    public function updatedEditCheckOutDate() { $this->calculateEditNights(); }

    private function calculateEditNights()
    {
        $this->editNights = 0;
        if ($this->editCheckInDate && $this->editCheckOutDate) {
            try {
                $in = Carbon::parse($this->editCheckInDate);
                $out = Carbon::parse($this->editCheckOutDate);
                if ($out->greaterThan($in)) {
                    $this->editNights = max(1, $in->diffInDays($out));
                }
            } catch (\Exception $e) {
                $this->editNights = 0;
            }
        }
    }

    public function updateReservationDates()
    {
        $this->validate([
            'editCheckInDate'  => 'required|date',
            'editCheckOutDate' => 'required|date|after:editCheckInDate',
        ], [
            'editCheckOutDate.after' => 'La date de départ doit être postérieure à la date d\'arrivée.',
        ]);

        $reservation = $this->manageReservation;

        if (!$reservation) {
            session()->flash('manage_error', 'Réservation introuvable.');
            $this->closeManageModal();
            return;
        }

        DB::beginTransaction();
        try {
            // 1. Vérification de la disponibilité des chambres pour les nouvelles dates globales
            foreach ($reservation->items as $item) {
                if (!$this->isRoomAvailable($item->room_id, $this->editCheckInDate, $this->editCheckOutDate, $reservation->id)) {
                    session()->flash('manage_error', "Une ou plusieurs chambres ne sont plus disponibles pour ces dates.");
                    DB::rollBack();
                    return;
                }
            }

            // 2. Mise à jour du Stay
            $stay = Stay::where('reservation_id', $reservation->id)->first();
            if ($stay) {
                $stay->expected_check_out = $this->editCheckOutDate;
                if (!in_array($stay->status, ['active', 'checked_in', 'completed'])) {
                    $stay->actual_check_in = $this->editCheckInDate;
                }
                $stay->save();
            }

            // 3. Mise à jour de la réservation générale (Ne modifie PAS les nuits individuelles existantes)
            $reservation->update([
                'check_in_date'  => $this->editCheckInDate,
                'check_out_date' => $this->editCheckOutDate,
            ]);

            $this->recalculateReservationTotal($reservation->id);
            $this->syncInvoiceWithReservation($reservation->id);

            DB::commit();
            $this->calculateEditNights(); // Rafraîchir pour la vue
            session()->flash('manage_success', 'Les dates générales du séjour ont été mises à jour.');
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('manage_error', 'Une erreur est survenue lors de la mise à jour des dates.');
        }
    }

    /* =========================================================================
     * MODIFICATION INDIVIDUELLE DES CHAMBRES
     * ========================================================================= */

    public function updateRoomNights($itemId, $nights)
    {
        if (!is_numeric($nights) || $nights < 1) {
            return;
        }

        $reservation = $this->manageReservation;
        if (!$reservation) return;

        DB::beginTransaction();
        try {
            // Cible uniquement cette chambre dans cette réservation
            $item = ReservationItem::where('id', $itemId)
                                   ->where('reservation_id', $reservation->id)
                                   ->first();

            if ($item) {
                $item->nights = $nights;
                $item->subtotal = $item->unit_price * $nights;
                $item->save();

                $this->recalculateReservationTotal($reservation->id);
                $this->syncInvoiceWithReservation($reservation->id);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('manage_error', 'Erreur lors de la mise à jour de la durée de la chambre.');
        }
    }

    public function addRoomToReservation()
    {
        $this->validate([
            'addRoomId' => 'required|exists:rooms,id',
        ]);

        $reservation = $this->manageReservation;

        if (!$reservation) {
            session()->flash('manage_error', 'Réservation introuvable.');
            $this->closeManageModal();
            return;
        }

        DB::beginTransaction();
        try {
            $checkIn = Carbon::parse($reservation->check_in_date)->format('Y-m-d');
            $checkOut = Carbon::parse($reservation->check_out_date)->format('Y-m-d');

            if (!$this->isRoomAvailable($this->addRoomId, $checkIn, $checkOut, $reservation->id)) {
                session()->flash('manage_error', 'Cette chambre n\'est pas disponible.');
                DB::rollBack();
                return;
            }

            $room = Room::with('roomType')->find($this->addRoomId);
            $unitPrice = $this->determineRoomPrice($room, $checkIn);

            $cIn = Carbon::parse($checkIn);
            $cOut = Carbon::parse($checkOut);
            $nights = max(1, (int) $cIn->diffInDays($cOut)); // Base initiale

            ReservationItem::create([
                'reservation_id' => $reservation->id,
                'room_id'        => $room->id,
                'unit_price'     => $unitPrice,
                'nights'         => $nights,
                'subtotal'       => $unitPrice * $nights,
            ]);

            $this->recalculateReservationTotal($reservation->id);
            $this->syncInvoiceWithReservation($reservation->id);
            
            DB::commit();

            $this->addRoomId = '';
            session()->flash('manage_success', 'Chambre ajoutée.');
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('manage_error', 'Erreur d\'ajout : ' . $e->getMessage());
        }
    }

    public function removeRoomFromReservation($itemId)
    {
        $reservation = $this->manageReservation;

        if (!$reservation) {
            session()->flash('manage_error', 'Réservation introuvable.');
            $this->closeManageModal();
            return;
        }

        DB::beginTransaction();
        try {
            if ($reservation->items()->count() <= 1) {
                session()->flash('manage_error', 'Impossible de retirer la seule chambre.');
                DB::rollBack();
                return;
            }

            ReservationItem::where('id', $itemId)
                ->where('reservation_id', $reservation->id)
                ->delete();

            $this->recalculateReservationTotal($reservation->id);
            $this->syncInvoiceWithReservation($reservation->id);
            
            DB::commit();

            session()->flash('manage_success', 'Chambre retirée.');
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('manage_error', 'Erreur de suppression : ' . $e->getMessage());
        }
    }

    /* =========================================================================
     * PRICING & LOGIQUE DISPONIBILITÉ
     * ========================================================================= */

    private function determineRoomPrice(Room $room, $date)
    {
        $seasonalPrice = RoomPrice::where('room_type_id', $room->room_type_id)
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->first();

        if ($seasonalPrice) return (int) floatval($seasonalPrice->price);
        return (int) floatval($room->roomType->base_price ?? 0);
    }

    private function isRoomAvailable($roomId, $checkIn, $checkOut, $ignoreReservationId = null)
    {
        return !ReservationItem::where('room_id', $roomId)
            ->whereHas('reservation', function ($query) use ($checkIn, $checkOut, $ignoreReservationId) {
                if ($ignoreReservationId) {
                    $query->where('id', '!=', $ignoreReservationId);
                }
                $query->whereIn('status', ['confirmed', 'pending', 'checked_in'])
                      ->where(function ($q) use ($checkIn, $checkOut) {
                          $q->where('check_in_date', '<', $checkOut)
                            ->where('check_out_date', '>', $checkIn);
                      });
            })->exists();
    }

    private function recalculateReservationTotal($reservationId)
    {
        $reservation = Reservation::with('items')->find($reservationId);
        if (!$reservation) return;

        $reservation->total_amount = $reservation->items->sum('subtotal');
        $reservation->save();
    }

    /* =========================================================================
     * CRÉATION RAPIDE DE RÉSERVATION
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
        ]);

        DB::beginTransaction();
        try {
            if (!$this->isRoomAvailable($this->roomId, $this->checkInDate, $this->checkOutDate)) {
                $this->addError('roomId', 'Chambre indisponible pour ces dates.');
                DB::rollBack();
                return;
            }

            $guest = Guest::create([
                'first_name' => $this->firstName,
                'last_name'  => $this->lastName,
                'phone'      => $this->phone,
                'email'      => $this->email,
            ]);

            $room = Room::with('roomType')->find($this->roomId);
            $unitPrice = $this->determineRoomPrice($room, $this->checkInDate);

            $cIn = Carbon::parse($this->checkInDate);
            $cOut = Carbon::parse($this->checkOutDate);
            $nights = max(1, (int) $cIn->diffInDays($cOut));
            $subtotal = $unitPrice * $nights;

            $reservation = Reservation::create([
                'code'           => 'RES-' . strtoupper(Str::random(6)),
                'guest_id'       => $guest->id,
                'created_by'     => Auth::id() ?? 1,
                'check_in_date'  => $this->checkInDate,
                'check_out_date' => $this->checkOutDate,
                'total_amount'   => $subtotal,
                'deposit_amount' => $this->depositAmount ?? 0,
                'status'         => 'confirmed',
                'notes'          => $this->notes,
            ]);

            ReservationItem::create([
                'reservation_id' => $reservation->id,
                'room_id'        => $room->id,
                'unit_price'     => $unitPrice,
                'nights'         => $nights,
                'subtotal'       => $subtotal,
            ]);

            DB::commit();

            $this->reset(['lastName', 'firstName', 'phone', 'email', 'notes', 'depositAmount', 'roomId']);
            $this->dispatchBrowserEvent('close-reservation-modal');
            session()->flash('message', 'Réservation créée.');
        } catch (\Exception $e) {
            DB::rollBack();
            $this->addError('general', 'Erreur : ' . $e->getMessage());
        }
    }

    public function render()
    {
        $query = Reservation::with(['guest', 'items.room.roomType']);

        if ($this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }

        if (!empty($this->search)) {
            $query->where(function ($q) {
                $q->where('code', 'like', '%' . $this->search . '%')
                  ->orWhereHas('guest', function ($q2) {
                      $q2->where('first_name', 'like', '%' . $this->search . '%')
                         ->orWhere('last_name', 'like', '%' . $this->search . '%')
                         ->orWhere('phone', 'like', '%' . $this->search . '%');
                  })
                  ->orWhereHas('items.room', function ($q3) {
                      $q3->where('room_number', 'like', '%' . $this->search . '%');
                  });
            });
        }

        $reservations = $query->orderBy('created_at', 'desc')->paginate(10);
        $rooms = Room::with('roomType')->where('status', 'available')->get();

        $selectedReservation = $this->selectedReservationId
            ? Reservation::with(['guest', 'items.room.roomType'])->find($this->selectedReservationId)
            : null;

        if (!$selectedReservation) {
            $selectedReservation = $reservations->first();
            $this->selectedReservationId = $selectedReservation->id ?? null;
        }

        return view('livewire.reservation-manager', [
            'reservations'        => $reservations,
            'selectedReservation' => $selectedReservation,
            'rooms'               => $rooms,
            'paymentTypes'        => $this->paymentTypes,
            'totalCount'          => Reservation::count(),
            'invoice'             => $this->invoice,
            'invoiceReservation'  => $this->invoiceReservation,
            'manageReservation'   => $this->manageReservation,
        ]);
    }
}