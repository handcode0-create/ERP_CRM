<div class="space-y-6" wire:poll.10s style="color: var(--text-primary);">

    @php
        $statusLabels = [
            'pending' => 'En attente',
            'confirmed' => 'Confirmée',
            'checked_in' => 'Enregistrée',
            'cancelled' => 'Annulée',
            'no_show' => 'Non présent',
        ];

        $orderStatusLabels = [
            'pending' => 'En attente',
            'preparing' => 'En préparation',
            'served' => 'Servie',
            'billed' => 'Facturée',
            'completed' => 'Terminée',
            'cancelled' => 'Annulée',
        ];
    @endphp

    <style>
        @media print {
            body * { visibility: hidden; }
            #printableInvoice, #printableInvoice * { visibility: visible; }
            #printableInvoice { position: absolute; left: 0; top: 0; width: 100%; background: #fff !important; color: #000 !important; padding: 20px; }
            .no-print { display: none !important; }
        }
    </style>
    
    <!-- En-tête & Barre de Recherche -->
    <div class="flex flex-col gap-4">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2">
            <div>
                <h1 class="text-2xl font-bold tracking-tight" style="color: var(--text-primary);">Gestion des Réservations</h1>
                <p class="text-sm" style="color: var(--text-secondary);">Hôtel La Source d'Adzopé • {{ $totalCount }} réservations enregistrées</p>
            </div>
            
            <button type="button" onclick="openReservationModal()" class="btn btn-primary">
                + Nouvelle Réservation
            </button>
        </div>

        <!-- Notification Globale -->
        @if (session()->has('message'))
            <div class="p-3 rounded-xl text-sm font-semibold bg-emerald-500/10 text-emerald-500 border border-emerald-500/20">
                {{ session('message') }}
            </div>
        @endif

        <!-- Barre de Filtres & Recherche -->
        <div class="card p-3 flex flex-wrap items-center gap-3" style="background-color: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: var(--radius-lg);">
            <div class="flex items-center gap-2 px-3 py-2 rounded-xl flex-1 min-w-[200px]" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle);">
                <svg class="w-4 h-4" style="color: var(--brand-gold);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Rechercher par code, client ou numéro de chambre..." class="bg-transparent text-sm focus:outline-none w-full" style="color: var(--text-primary);">
            </div>
        </div>

        <!-- Filtres par Statuts -->
        <div class="flex items-center gap-2 overflow-x-auto pb-2">
            <button wire:click="$set('statusFilter', 'all')" class="btn {{ $statusFilter === 'all' ? 'btn-primary' : 'btn-secondary' }}" style="border-radius: var(--radius-pill); font-size: 0.75rem; padding: 0.5rem 1rem;">Toutes</button>
            <button wire:click="$set('statusFilter', 'confirmed')" class="btn {{ $statusFilter === 'confirmed' ? 'btn-primary' : 'btn-secondary' }}" style="border-radius: var(--radius-pill); font-size: 0.75rem; padding: 0.5rem 1rem;">Confirmées</button>
            <button wire:click="$set('statusFilter', 'pending')" class="btn {{ $statusFilter === 'pending' ? 'btn-primary' : 'btn-secondary' }}" style="border-radius: var(--radius-pill); font-size: 0.75rem; padding: 0.5rem 1rem;">En attente</button>
            <button wire:click="$set('statusFilter', 'cancelled')" class="btn {{ $statusFilter === 'cancelled' ? 'btn-primary' : 'btn-secondary' }}" style="border-radius: var(--radius-pill); font-size: 0.75rem; padding: 0.5rem 1rem;">Annulées</button>
        </div>
    </div>

    <!-- Layout Grid Principal -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        
        <!-- Liste des Réservations -->
        <div class="lg:col-span-2 space-y-3">
            @forelse($reservations as $reservation)
                @php 
                    $isSelected = $selectedReservation && $selectedReservation->id === $reservation->id;
                    $guestName = trim(($reservation->guest->first_name ?? '') . ' ' . ($reservation->guest->last_name ?? '')) ?: 'Client Inconnu';
                    $firstRoom = $reservation->items->first()?->room;
                    $roomNumber = $firstRoom ? 'Chambre #' . $firstRoom->room_number : 'Chambre non assignée';
                    $initials = strtoupper(substr($reservation->guest->first_name ?? 'C', 0, 1) . substr($reservation->guest->last_name ?? 'L', 0, 1));
                @endphp

                <div wire:click="selectReservation({{ $reservation->id }})" 
                     class="card p-4 rounded-2xl flex items-center justify-between cursor-pointer transition-all shadow-sm border"
                     style="{{ $isSelected ? 'background-color: var(--text-primary); color: var(--bg-surface); border-color: var(--brand-gold);' : 'background-color: var(--bg-surface); border-color: var(--border-subtle);' }}">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl flex items-center justify-center font-bold" 
                             style="{{ $isSelected ? 'background-color: var(--bg-elevated); color: var(--text-primary);' : 'background-color: var(--bg-elevated); color: var(--text-primary); border: 1px solid var(--border-subtle);' }}">
                            {{ $initials }}
                        </div>
                        <div>
                            <h3 class="font-semibold flex items-center gap-2" style="{{ $isSelected ? 'color: var(--bg-surface);' : 'color: var(--text-primary);' }}">
                                {{ $roomNumber }}
                                <span class="text-xs px-2 py-0.5 rounded-full font-mono" style="{{ $isSelected ? 'background-color: var(--brand-gold); color: var(--text-primary);' : 'background-color: var(--bg-elevated); color: var(--text-secondary); border: 1px solid var(--border-subtle);' }}">
                                    {{ $reservation->code }}
                                </span>
                            </h3>
                            <p class="text-xs opacity-80">{{ $guestName }} • Du {{ optional($reservation->check_in_date)->format('d/m/Y') ?? 'N/A' }} au {{ optional($reservation->check_out_date)->format('d/m/Y') ?? 'N/A' }}</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="text-sm font-bold" style="color: var(--brand-gold);">{{ number_format($reservation->total_amount ?? 0, 0, ',', ' ') }} FCFA</span>
                        <p class="text-xs font-medium capitalize opacity-80">
                            {{ $statusLabels[$reservation->status] ?? $reservation->status }}
                        </p>
                    </div>
                </div>
            @empty
                <div class="card p-12 rounded-2xl text-center shadow-sm" style="background-color: var(--bg-surface); border: 1px solid var(--border-subtle);">
                    <div class="w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4 text-xl" style="background-color: var(--bg-elevated);">🏨</div>
                    <h3 class="text-base font-bold mb-1" style="color: var(--text-primary);">Aucune réservation trouvée.</h3>
                    <p class="text-xs" style="color: var(--text-secondary);">Les réservations apparaîtront ici dès leur création.</p>
                </div>
            @endforelse

            <div class="mt-4">
                {{ $reservations->links() }}
            </div>
        </div>

        <!-- Panneau Latéral Droit (Détails) -->
        <div class="card rounded-3xl p-6 flex flex-col justify-between shadow-sm h-fit sticky top-24" style="background-color: var(--bg-surface); border: 1px solid var(--border-subtle);">
            @if($selectedReservation)
                @php
                    $selectedGuestName = trim(($selectedReservation->guest->first_name ?? '') . ' ' . ($selectedReservation->guest->last_name ?? '')) ?: 'Client Inconnu';
                    $selectedInitials = strtoupper(substr($selectedReservation->guest->first_name ?? 'C', 0, 1) . substr($selectedReservation->guest->last_name ?? 'L', 0, 1));
                @endphp
                <div class="space-y-6">
                    <div class="text-center pb-6 border-b" style="border-color: var(--border-subtle);">
                        <div class="w-20 h-20 rounded-2xl mx-auto flex items-center justify-center text-2xl font-black shadow-lg mb-3" style="background-color: var(--text-primary); color: var(--bg-surface);">
                            {{ $selectedInitials }}
                        </div>
                        <h2 class="text-lg font-bold" style="color: var(--text-primary);">{{ $selectedGuestName }}</h2>
                        <p class="text-xs font-semibold mt-0.5 font-mono" style="color: var(--brand-gold);">Code : {{ $selectedReservation->code ?? 'N/A' }}</p>
                        <p class="text-xs mt-1" style="color: var(--text-secondary);">Séjour : Du {{ optional($selectedReservation->check_in_date)->format('d/m/Y') ?? 'N/A' }} au {{ optional($selectedReservation->check_out_date)->format('d/m/Y') ?? 'N/A' }}</p>
                        <p class="text-xs font-medium capitalize mt-2 py-1 px-3 inline-block rounded-full border" style="border-color: var(--border-subtle); color: var(--text-secondary);">
                            {{ $statusLabels[$selectedReservation->status] ?? $selectedReservation->status }}
                        </p>
                    </div>

                    <!-- Liste des Chambres -->
                    <div class="space-y-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider" style="color: var(--text-secondary);">Chambre(s) Occupée(s)</h4>
                        @foreach($selectedReservation->items as $item)
                            <div class="p-3 rounded-xl text-xs space-y-1" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle);">
                                <div class="flex justify-between font-bold" style="color: var(--text-primary);">
                                    <span>Chambre #{{ $item->room->room_number ?? 'N/A' }}</span>
                                    <span>{{ number_format($item->subtotal ?? 0, 0, ',', ' ') }} FCFA</span>
                                </div>
                                <div class="flex justify-between text-xs" style="color: var(--text-secondary);">
                                    <span>{{ number_format($item->unit_price ?? 0, 0, ',', ' ') }} FCFA / nuit</span>
                                    <span>{{ $item->nights }} nuit(s)</span>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Bilan Financier -->
                    <div class="space-y-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider" style="color: var(--text-secondary);">Bilan Financier</h4>
                        <div class="p-3.5 rounded-xl space-y-2 text-xs" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle);">
                            <div class="flex justify-between">
                                <span style="color: var(--text-secondary);">Montant Total :</span>
                                <span class="font-bold" style="color: var(--text-primary);">{{ number_format($selectedReservation->total_amount ?? 0, 0, ',', ' ') }} FCFA</span>
                            </div>
                            <div class="flex justify-between">
                                <span style="color: var(--text-secondary);">Acompte versé :</span>
                                <span class="font-medium" style="color: var(--brand-gold);">{{ number_format($selectedReservation->deposit_amount ?? 0, 0, ',', ' ') }} FCFA</span>
                            </div>
                            <div class="flex justify-between border-t pt-1 font-bold" style="border-color: var(--border-subtle);">
                                <span style="color: var(--text-secondary);">Solde restant :</span>
                                <span style="color: var(--brand-gold);">{{ number_format(max(0, ($selectedReservation->total_amount ?? 0) - ($selectedReservation->deposit_amount ?? 0)), 0, ',', ' ') }} FCFA</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BOUTONS D'ACTION (GÉRER & FACTURE) -->
                <div class="pt-6 mt-6 border-t flex gap-3" style="border-color: var(--border-subtle);">
                    <button type="button" wire:click="openManageModal({{ $selectedReservation->id }})" class="btn btn-primary flex-1">
                        Gérer
                    </button>
                    <button type="button" wire:click="openInvoiceModal({{ $selectedReservation->id }})" class="btn btn-secondary flex-1">
                        Facture
                    </button>
                </div>
            @else
                <div class="text-center py-12 text-xs" style="color: var(--text-secondary);">
                    Sélectionnez une réservation pour afficher les détails.
                </div>
            @endif
        </div>
    </div>

    <!-- MODALE 1 : GÉRER LA RÉSERVATION & CHAMBRES -->
    @if($showManageModal && $manageReservation)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4 sm:p-6 overflow-y-auto animate-fade-in" role="dialog" aria-modal="true">
            <div class="card rounded-2xl shadow-2xl w-full max-w-3xl p-6 space-y-6 max-h-[90vh] overflow-y-auto"
                 style="background-color: var(--bg-surface); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                
                <div class="flex justify-between items-center pb-4 border-b" style="border-color: var(--border-subtle);">
                    <div>
                        <h3 class="text-xl font-bold">Gestion de la Réservation</h3>
                        <p class="text-xs" style="color: var(--text-secondary);">Réservation {{ $manageReservation->code }} • {{ $manageReservation->guest->first_name }} {{ $manageReservation->guest->last_name }}</p>
                    </div>
                    <button type="button" wire:click="closeManageModal" class="btn btn-secondary text-lg" style="padding: 0.25rem 0.75rem;">&times;</button>
                </div>

                @if(session()->has('manage_success'))
                    <div class="p-3 text-xs font-semibold rounded-lg bg-emerald-500/10 text-emerald-500 border border-emerald-500/20">
                        {{ session('manage_success') }}
                    </div>
                @endif

                @if(session()->has('manage_error'))
                    <div class="p-3 text-xs font-semibold rounded-lg bg-red-500/10 text-red-500 border border-red-500/20">
                        {{ session('manage_error') }}
                    </div>
                @endif

                @error('editCheckOutDate')
                    <div class="p-3 text-xs font-semibold rounded-lg bg-red-500/10 text-red-500 border border-red-500/20">
                        {{ $message }}
                    </div>
                @enderror

                <!-- Formulaire de modification des dates (Ne modifie plus les nuits des chambres) -->
                <div class="p-4 rounded-xl space-y-4" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle);">
                    <h4 class="text-xs font-bold uppercase tracking-wider" style="color: var(--brand-gold);">Dates du Séjour Général</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium mb-1">Date d'arrivée</label>
                            <input type="date" wire:model.live="editCheckInDate" class="w-full rounded-md p-2 text-xs outline-none" style="background-color: var(--bg-surface); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Date de départ</label>
                            <input type="date" wire:model.live="editCheckOutDate" class="w-full rounded-md p-2 text-xs outline-none" style="background-color: var(--bg-surface); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                        </div>
                        
                        @if($editNights > 0)
                            <div class="col-span-1 sm:col-span-2 mt-1 p-2 rounded-lg flex items-center justify-center border-dashed transition-all" style="background-color: var(--bg-surface); border-width: 1px; border-color: var(--brand-gold);">
                                <span class="text-xs font-bold uppercase tracking-wider" style="color: var(--brand-gold);">Amplitude du séjour : {{ $editNights }} jour(s)</span>
                            </div>
                        @else
                            <div class="col-span-1 sm:col-span-2 mt-1 p-2 rounded-lg flex items-center justify-center border-dashed transition-all" style="background-color: var(--bg-surface); border-width: 1px; border-color: #ef4444;">
                                <span class="text-xs font-bold uppercase tracking-wider text-red-500">Dates invalides</span>
                            </div>
                        @endif
                    </div>
                    
                    <button type="button" wire:click="updateReservationDates" wire:loading.attr="disabled" wire:target="updateReservationDates" class="btn btn-primary text-xs w-full sm:w-auto relative">
                        <span wire:loading.remove wire:target="updateReservationDates">Mettre à jour les dates du séjour</span>
                        <span wire:loading wire:target="updateReservationDates">Traitement en cours...</span>
                    </button>
                </div>

                <!-- Gestion des Chambres avec Contrôles Individuels (- / +) -->
                <div class="space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider" style="color: var(--text-secondary);">Détails & Facturation par Chambre</h4>
                    
                    <div class="space-y-2">
                        @php $displayTotal = 0; @endphp
                        @foreach($manageReservation->items as $item)
                            @php
                                $displayTotal += $item->subtotal;
                            @endphp
                            <div class="p-3.5 rounded-xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-xs" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle);">
                                <div>
                                    <span class="font-bold block" style="color: var(--text-primary);">Chambre #{{ $item->room->room_number ?? 'N/A' }} ({{ $item->room->roomType->name ?? 'Standard' }})</span>
                                    <span style="color: var(--text-secondary);">
                                        {{ number_format($item->unit_price, 0, ',', ' ') }} FCFA / nuit
                                    </span>
                                </div>
                                
                                <div class="flex items-center gap-4 w-full sm:w-auto justify-between sm:justify-end">
                                    <!-- Contrôle Nuits Individuel -->
                                    <div class="flex items-center gap-2 bg-black/10 dark:bg-white/5 rounded-lg p-1 border" style="border-color: var(--border-subtle);">
                                        <button type="button" wire:click="updateRoomNights({{ $item->id }}, {{ $item->nights - 1 }})" @if($item->nights <= 1) disabled @endif class="flex items-center justify-center w-6 h-6 rounded bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 disabled:opacity-50 transition-colors" style="color: var(--text-primary); font-weight: bold;">
                                            &minus;
                                        </button>
                                        <span class="font-bold w-6 text-center" style="color: var(--text-primary);">{{ $item->nights }}</span>
                                        <button type="button" wire:click="updateRoomNights({{ $item->id }}, {{ $item->nights + 1 }})" class="flex items-center justify-center w-6 h-6 rounded bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 transition-colors" style="color: var(--text-primary); font-weight: bold;">
                                            &plus;
                                        </button>
                                    </div>

                                    <span class="font-bold text-sm transition-all" style="color: var(--brand-gold); min-width: 80px; text-align: right;">
                                        {{ number_format($item->subtotal, 0, ',', ' ') }} FCFA
                                    </span>

                                    <button type="button" 
                                            wire:click="removeRoomFromReservation({{ $item->id }})" 
                                            onclick="confirm('Retirer cette chambre de la réservation ?') || event.stopImmediatePropagation()" 
                                            class="text-red-400 hover:text-red-300 font-bold px-2 py-1 rounded transition-colors" 
                                            title="Supprimer">
                                        &times;
                                    </button>
                                </div>
                            </div>
                        @endforeach
                        
                        <!-- Affichage Dynamique du Total Réservation -->
                        <div class="flex justify-between items-center p-3 rounded-xl font-black mt-2" style="background-color: var(--bg-surface); border: 1px solid var(--border-subtle);">
                            <span class="text-xs uppercase" style="color: var(--text-secondary);">Total Réservation</span>
                            <span class="text-sm transition-all" style="color: var(--brand-gold);">{{ number_format($displayTotal, 0, ',', ' ') }} FCFA</span>
                        </div>
                    </div>

                    <!-- Formulaire Ajout de Chambre -->
                    <div class="pt-3 border-t flex flex-col sm:flex-row gap-3 items-end" style="border-color: var(--border-subtle);">
                        <div class="flex-1 w-full">
                            <label class="block text-xs font-medium mb-1" style="color: var(--text-secondary);">+ Ajouter une chambre disponible</label>
                            <select wire:model="addRoomId" class="w-full rounded-md p-2 text-xs outline-none" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                                <option value="">-- Sélectionner une chambre --</option>
                                @foreach($rooms as $room)
                                    <option value="{{ $room->id }}">
                                        Chambre #{{ $room->room_number }} ({{ $room->roomType->name ?? 'Standard' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="button" wire:click="addRoomToReservation" class="btn btn-secondary text-xs w-full sm:w-auto min-w-[120px]">
                            Ajouter
                        </button>
                    </div>
                </div>

                <div class="flex justify-end pt-4 border-t" style="border-color: var(--border-subtle);">
                    <button type="button" wire:click="closeManageModal" class="btn btn-secondary text-xs">Fermer</button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODALE 2 : FACTURE DYNAMIQUE ET RÈGLEMENTS -->
    @if($showInvoiceModal && $invoice)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4 sm:p-6 overflow-y-auto animate-fade-in" role="dialog" aria-modal="true">
            <div class="card rounded-2xl shadow-2xl w-full max-w-3xl p-6 space-y-6 max-h-[90vh] overflow-y-auto"
                 style="background-color: var(--bg-surface); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                
                <div class="flex justify-between items-center pb-4 border-b no-print" style="border-color: var(--border-subtle);">
                    <h3 class="text-xl font-bold">Facture Client</h3>
                    <div class="flex gap-2">
                        <button type="button" onclick="window.print()" class="btn btn-primary text-xs">🖨️ Imprimer</button>
                        <button type="button" wire:click="closeInvoiceModal" class="btn btn-secondary text-xs">&times;</button>
                    </div>
                </div>

                @if(session()->has('invoice_success'))
                    <div class="p-3 text-xs font-semibold rounded-lg bg-emerald-500/10 text-emerald-500 border border-emerald-500/20 no-print">
                        {{ session('invoice_success') }}
                    </div>
                @endif

                <!-- CONTENU IMPRIMABLE DE LA FACTURE -->
                <div id="printableInvoice" class="space-y-6">
                    <!-- En-tête Hôtel & Client -->
                    <div class="flex justify-between items-start border-b pb-4" style="border-color: var(--border-subtle);">
                        <div>
                            <h2 class="text-2xl font-black" style="color: var(--brand-gold);">Hôtel La Source d'Adzopé</h2>
                            <p class="text-xs opacity-80">Adzopé, Côte d'Ivoire</p>
                        </div>
                        <div class="text-right">
                            <span class="text-xs font-mono px-2 py-1 rounded font-bold" style="background-color: var(--bg-elevated); color: var(--brand-gold);">{{ $invoice->invoice_number }}</span>
                            <p class="text-xs mt-1">Date : {{ now()->format('d/m/Y') }}</p>
                            <p class="text-xs font-bold mt-1">Client : {{ $invoiceReservation->guest->first_name }} {{ $invoiceReservation->guest->last_name }}</p>
                        </div>
                    </div>

                    <!-- Détail de la facturation -->
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider mb-2" style="color: var(--brand-gold);">1. Hébergement</h4>
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="border-b" style="border-color: var(--border-subtle);">
                                    <th class="py-2">Description</th>
                                    <th class="py-2">Prix unitaire</th>
                                    <th class="py-2">Nuits / Quantité</th>
                                    <th class="py-2 text-right">Sous-total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($invoice->items as $iItem)
                                    <tr class="border-b" style="border-color: var(--border-subtle);">
                                        <td class="py-2 font-semibold">{{ $iItem->description }}</td>
                                        <td class="py-2">{{ number_format($iItem->unit_price, 0, ',', ' ') }} FCFA</td>
                                        <td class="py-2">{{ $iItem->quantity }}</td>
                                        <td class="py-2 text-right font-bold">{{ number_format($iItem->total_price, 0, ',', ' ') }} FCFA</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Commandes Restaurant -->
                    @if($invoice->stay && $invoice->stay->orders && $invoice->stay->orders->count() > 0)
                        <div>
                            <h4 class="text-xs font-bold uppercase tracking-wider mb-2" style="color: var(--brand-gold);">2. Consommations Restaurant & Extras</h4>
                            <table class="w-full text-left text-xs border-collapse">
                                <thead>
                                    <tr class="border-b" style="border-color: var(--border-subtle);">
                                        <th class="py-2">Commande</th>
                                        <th class="py-2">Statut</th>
                                        <th class="py-2 text-right">Montant</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($invoice->stay->orders as $order)
                                        <tr class="border-b" style="border-color: var(--border-subtle);">
                                            <td class="py-2 font-semibold">Commande #{{ $order->order_number }}</td>
                                            <td class="py-2">{{ $orderStatusLabels[$order->status] ?? $order->status }}</td>
                                            <td class="py-2 text-right font-bold">{{ number_format($order->total_amount, 0, ',', ' ') }} FCFA</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <!-- Récapitulatif Financier & Paiements -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                        <!-- Historique des Paiements -->
                        <div class="space-y-2">
                            <h4 class="text-xs font-bold uppercase tracking-wider" style="color: var(--text-secondary);">Règlements reçus</h4>
                            <div class="p-3 rounded-xl space-y-1.5 text-xs" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle);">
                                <div class="flex justify-between border-b pb-1" style="border-color: var(--border-subtle);">
                                    <span>Acompte réservation initial :</span>
                                    <span class="font-bold">{{ number_format($invoiceReservation->deposit_amount ?? 0, 0, ',', ' ') }} FCFA</span>
                                </div>
                                @foreach($invoice->payments as $p)
                                    <div class="flex justify-between">
                                        <span>{{ $p->paymentType->label ?? 'Paiement' }} ({{ \Carbon\Carbon::parse($p->payment_date)->format('d/m H:i') }}) :</span>
                                        <span class="font-bold text-emerald-400">{{ number_format($p->amount, 0, ',', ' ') }} FCFA</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Bilan Financier -->
                        <div class="p-4 rounded-xl space-y-2 text-xs" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle);">
                            <div class="flex justify-between">
                                <span>Total Facture :</span>
                                <span class="font-bold">{{ number_format($invoice->total_amount, 0, ',', ' ') }} FCFA</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Total Encaissé :</span>
                                <span class="font-bold text-emerald-400">{{ number_format($invoice->paid_amount, 0, ',', ' ') }} FCFA</span>
                            </div>
                            <div class="flex justify-between border-t pt-2 text-sm font-black" style="border-color: var(--border-subtle);">
                                <span>Solde à Payer :</span>
                                <span style="color: var(--brand-gold);">
                                    {{ number_format(max(0, $invoice->total_amount - $invoice->paid_amount), 0, ',', ' ') }} FCFA
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Formulaire d'Enregistrement de Règlement -->
                @if(($invoice->total_amount - $invoice->paid_amount) > 0)
                    <div class="p-4 rounded-xl space-y-3 no-print" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle);">
                        <h4 class="text-xs font-bold uppercase tracking-wider" style="color: var(--brand-gold);">+ Enregistrer un Paiement</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <input type="number" wire:model="paymentAmount" placeholder="Montant (FCFA)" class="w-full rounded-md p-2 text-xs outline-none" style="background-color: var(--bg-surface); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                            </div>
                            <div>
                                <select wire:model="paymentTypeId" class="w-full rounded-md p-2 text-xs outline-none" style="background-color: var(--bg-surface); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                                    @foreach($paymentTypes as $type)
                                        <option value="{{ $type->id }}">{{ $type->label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <input type="text" wire:model="transactionRef" placeholder="Réf. transaction (optionnel)" class="w-full rounded-md p-2 text-xs outline-none" style="background-color: var(--bg-surface); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                            </div>
                        </div>
                        <button type="button" wire:click="recordPayment" class="btn btn-primary text-xs">
                            Valider le paiement
                        </button>
                    </div>
                @endif

                <div class="flex justify-end pt-4 border-t no-print" style="border-color: var(--border-subtle);">
                    <button type="button" wire:click="closeInvoiceModal" class="btn btn-secondary text-xs">Fermer</button>
                </div>
            </div>
        </div>
    @endif

    <!-- Modale de Création Rapide -->
        <div id="reservationModal" wire:ignore.self class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-60 hidden animate-fade-in" role="dialog" aria-modal="true">
            <div class="card rounded-2xl shadow-2xl w-full max-w-2xl p-6 overflow-y-auto max-h-[90vh] animate-slide-up mx-4" style="background-color: var(--bg-surface); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                <div class="flex justify-between items-center pb-3 border-b" style="border-color: var(--border-subtle);">
                    <h3 class="text-xl font-bold">Nouvelle Réservation</h3>
                    <button type="button" onclick="closeReservationModal()" class="btn btn-secondary" style="padding: 0.25rem 0.5rem;">&times;</button>
                </div>

                <!-- Affichage d'erreur globale de la modale -->
                @error('general')
                    <div class="mt-3 p-3 text-xs font-semibold rounded-lg bg-red-500/10 text-red-500 border border-red-500/20">
                        {{ $message }}
                    </div>
                @enderror

                <form wire:submit.prevent="storeReservation" class="space-y-4 mt-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-1">Nom *</label>
                            <input type="text" wire:model="lastName" class="w-full rounded-md p-2 outline-none" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                            @error('lastName') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Prénoms *</label>
                            <input type="text" wire:model="firstName" class="w-full rounded-md p-2 outline-none" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                            @error('firstName') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-1">Téléphone *</label>
                            <input type="tel" wire:model="phone" class="w-full rounded-md p-2 outline-none" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                            @error('phone') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Chambre *</label>
                            <select wire:model.live="roomId" class="w-full rounded-md p-2 outline-none" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                                <option value="">-- Sélectionner --</option>
                                @foreach($rooms as $room)
                                    <option value="{{ $room->id }}">Chambre #{{ $room->room_number }}</option>
                                @endforeach
                            </select>
                            @error('roomId') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-1">Date d'Arrivée *</label>
                            <input type="date" wire:model.live="checkInDate" class="w-full rounded-md p-2 outline-none" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                            @error('checkInDate') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Date de Départ *</label>
                            <input type="date" wire:model.live="checkOutDate" class="w-full rounded-md p-2 outline-none" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                            @error('checkOutDate') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div class="flex justify-end space-x-3 pt-4 border-t" style="border-color: var(--border-subtle);">
                        <button type="button" onclick="closeReservationModal()" class="btn btn-secondary">Annuler</button>
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            function openReservationModal() {
                document.getElementById('reservationModal').classList.remove('hidden');
            }
            function closeReservationModal() {
                document.getElementById('reservationModal').classList.add('hidden');
            }
            window.addEventListener('close-reservation-modal', event => { closeReservationModal(); });
        </script>
    </div>