<div class="space-y-6" wire:poll.15s style="color: var(--text-primary);">

    @php
        $statusStyles = [
            'available' => 'bg-emerald-500/10 text-emerald-600',
            'occupied' => 'bg-slate-800/10 text-slate-700',
            'cleaning' => 'bg-orange-500/10 text-orange-600',
            'maintenance' => 'bg-amber-500/10 text-amber-600',
            'out_of_service' => 'bg-red-500/10 text-red-600',
        ];
    @endphp

    <!-- En-tête -->
    <div class="flex flex-col gap-4">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2">
            <div>
                <h1 class="text-2xl font-bold tracking-tight" style="color: var(--text-primary);">Chambres</h1>
                <p class="text-sm" style="color: var(--text-secondary);">Gestion et disponibilité des chambres</p>
            </div>

            <button type="button" wire:click="openAddModal" class="btn btn-primary">
                + Ajouter une chambre
            </button>
        </div>

        <!-- Notification -->
        @if (session()->has('message'))
            <div class="p-3 rounded-xl text-sm font-semibold bg-emerald-500/10 text-emerald-500 border border-emerald-500/20">
                {{ session('message') }}
            </div>
        @endif

        <!-- KPI -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
            <div class="card p-4 rounded-2xl" style="background-color: var(--bg-surface); border: 1px solid var(--border-subtle);">
                <p class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-secondary);">Total</p>
                <p class="text-2xl font-black mt-1" style="color: var(--text-primary);">{{ $stats['total'] }}</p>
            </div>
            <div class="card p-4 rounded-2xl" style="background-color: var(--bg-surface); border: 1px solid var(--border-subtle);">
                <p class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-secondary);">Disponibles</p>
                <p class="text-2xl font-black mt-1 text-emerald-600">{{ $stats['available'] }}</p>
            </div>
            <div class="card p-4 rounded-2xl" style="background-color: var(--bg-surface); border: 1px solid var(--border-subtle);">
                <p class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-secondary);">Occupées</p>
                <p class="text-2xl font-black mt-1" style="color: var(--brand-navy);">{{ $stats['occupied'] }}</p>
            </div>
            <div class="card p-4 rounded-2xl" style="background-color: var(--bg-surface); border: 1px solid var(--border-subtle);">
                <p class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-secondary);">Nettoyage</p>
                <p class="text-2xl font-black mt-1 text-orange-600">{{ $stats['cleaning'] }}</p>
            </div>
            <div class="card p-4 rounded-2xl" style="background-color: var(--bg-surface); border: 1px solid var(--border-subtle);">
                <p class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-secondary);">Maintenance</p>
                <p class="text-2xl font-black mt-1 text-amber-600">{{ $stats['maintenance'] }}</p>
            </div>
        </div>

        <!-- Barre de recherche -->
        <div class="card p-3 flex flex-wrap items-center gap-3" style="background-color: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: var(--radius-lg);">
            <div class="flex items-center gap-2 px-3 py-2 rounded-xl flex-1 min-w-[200px]" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle);">
                <svg class="w-4 h-4" style="color: var(--brand-gold);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Rechercher par numéro ou type de chambre..." class="bg-transparent text-sm focus:outline-none w-full" style="color: var(--text-primary);">
            </div>
        </div>

        <!-- Filtres statut -->
        <div class="flex items-center gap-2 overflow-x-auto pb-2">
            <button wire:click="setStatusFilter('all')" class="btn {{ $statusFilter === 'all' ? 'btn-primary' : 'btn-secondary' }}" style="border-radius: var(--radius-pill); font-size: 0.75rem; padding: 0.5rem 1rem;">Toutes</button>
            <button wire:click="setStatusFilter('available')" class="btn {{ $statusFilter === 'available' ? 'btn-primary' : 'btn-secondary' }}" style="border-radius: var(--radius-pill); font-size: 0.75rem; padding: 0.5rem 1rem;">Disponible</button>
            <button wire:click="setStatusFilter('occupied')" class="btn {{ $statusFilter === 'occupied' ? 'btn-primary' : 'btn-secondary' }}" style="border-radius: var(--radius-pill); font-size: 0.75rem; padding: 0.5rem 1rem;">Occupée</button>
            <button wire:click="setStatusFilter('cleaning')" class="btn {{ $statusFilter === 'cleaning' ? 'btn-primary' : 'btn-secondary' }}" style="border-radius: var(--radius-pill); font-size: 0.75rem; padding: 0.5rem 1rem;">Nettoyage</button>
            <button wire:click="setStatusFilter('maintenance')" class="btn {{ $statusFilter === 'maintenance' ? 'btn-primary' : 'btn-secondary' }}" style="border-radius: var(--radius-pill); font-size: 0.75rem; padding: 0.5rem 1rem;">Maintenance</button>
            <button wire:click="setStatusFilter('out_of_service')" class="btn {{ $statusFilter === 'out_of_service' ? 'btn-primary' : 'btn-secondary' }}" style="border-radius: var(--radius-pill); font-size: 0.75rem; padding: 0.5rem 1rem;">Hors service</button>
        </div>
    </div>

    <!-- Grille des chambres -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">

    @forelse($rooms as $room)

        @php
            $roomType = $room->roomType;

            $effective = $roomType
                ? $this->getEffectivePrice(
                    $roomType->id,
                    $roomType->base_price
                )
                : [
                    'price' => 0,
                    'season' => null
                ];

            $imageUrl = $this->getRoomImagePath($room);

            // Calcul du statut effectif (réservation active = 'occupied')
            $effectiveStatus = $room->has_active_reservation
                ? 'occupied'
                : $room->status;

            $badgeClasses =
                $statusStyles[$effectiveStatus]
                ?? 'bg-gray-500/10 text-gray-600';
        @endphp


        <!-- =========================================================
             ROOM CARD
        ========================================================== -->
        <div
            class="card rounded-2xl overflow-hidden shadow-sm border flex flex-col"
            style="
                background-color: var(--bg-surface);
                border-color: var(--border-subtle);

                width: 100%;
                height: 430px;
                min-height: 430px;
                max-height: 430px;
            "
        >

            <!-- =====================================================
                 IMAGE CONTAINER
            ====================================================== -->
            <div
                class="relative w-full flex-shrink-0 overflow-hidden"
                style="
                    width: 100%;
                    height: 220px;
                    min-height: 220px;
                    max-height: 220px;

                    overflow: hidden;

                    background:
                        linear-gradient(
                            135deg,
                            var(--brand-navy),
                            var(--brand-gold)
                        );
                "
            >

                @if($imageUrl)

                    <img
                        src="{{ $imageUrl }}"
                        alt="Chambre {{ $room->room_number }}"
                        class="block w-full h-full"
                        style="
                            width: 100%;
                            height: 100%;
                            min-width: 100%;
                            min-height: 100%;
                            max-width: 100%;
                            max-height: 100%;

                            object-fit: cover;
                            object-position: center;

                            display: block;
                        "
                    >

                @else

                    <!-- Image par défaut -->
                    <div
                        class="absolute inset-0 flex flex-col items-center justify-center text-white/90"
                        style="
                            width: 100%;
                            height: 100%;
                        "
                    >

                        <svg
                            class="w-10 h-10 mb-2"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.5"
                                d="M3 7v11m0-11a2 2 0 012-2h4a2 2 0 012 2m-8 0h18M3 18h18M13 7a2 2 0 012-2h4a2 2 0 012 2m-8 0v4m8-4v4M7 11h2m6 0h2"
                            />
                        </svg>

                        <span
                            class="text-xs font-semibold uppercase tracking-wider px-2 text-center"
                        >
                            {{ $roomType->name ?? 'Chambre' }}
                        </span>

                    </div>

                @endif


                <!-- =================================================
                     STATUS BADGE
                ================================================== -->
                <span
                    class="absolute text-xs font-semibold px-2.5 py-1 rounded-full whitespace-nowrap {{ $badgeClasses }}"
                    style="
                        top: 12px !important;
                        right: 12px !important;
                        left: auto !important;
                        bottom: auto !important;
                        z-index: 50 !important;
                    "
                >
                    {{ $statusLabels[$effectiveStatus] ?? $effectiveStatus }}
                </span>


                <!-- =================================================
                     INACTIVE BADGE
                ================================================== -->
                @if(!$room->is_active)

                    <span
                        class="absolute top-3 left-3 text-xs font-semibold px-2.5 py-1 rounded-full bg-gray-800/70 text-white"
                    >
                        Inactive
                    </span>

                @endif

            </div>


            <!-- =====================================================
                 CARD CONTENT
            ====================================================== -->
            <div
                class="p-4 flex flex-col flex-1"
                style="
                    min-height: 210px;
                    max-height: 210px;
                "
            >

                <!-- Room title -->
                <div class="mb-2">

                    <h3
                        class="font-bold text-sm truncate"
                        style="color: var(--text-primary);"
                    >
                        Chambre {{ $room->room_number }}
                    </h3>

                    <p
                        class="text-xs truncate"
                        style="color: var(--text-secondary);"
                    >
                        {{ $roomType->name ?? 'Type non défini' }}
                        •
                        Étage {{ $room->floor }}
                    </p>

                </div>


                <!-- Capacity + season -->
                <div
                    class="flex items-center justify-between text-xs mb-2"
                    style="color: var(--text-secondary);"
                >

                    <span
                        class="flex items-center gap-1 whitespace-nowrap"
                    >

                        <svg
                            class="w-3.5 h-3.5 flex-shrink-0"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"
                            />
                        </svg>

                        {{ $roomType->base_capacity ?? '-' }}
                        personne(s)

                    </span>


                    @if($effective['season'])

                        <span
                            class="text-xs font-medium px-2 py-0.5 rounded-full truncate ml-2"
                            style="
                                background-color: var(--bg-elevated);
                                color: var(--brand-gold);
                            "
                        >
                            {{ $effective['season'] }}
                        </span>

                    @endif

                </div>


                <!-- Price -->
                <p
                    class="text-sm font-bold mb-2"
                    style="color: var(--brand-gold);"
                >
                    {{ number_format($effective['price'], 0, ',', ' ') }}
                    FCFA / nuit
                </p>


                <!-- =================================================
                     ACTIONS
                ================================================== -->
                <div
                    class="mt-auto pt-3 border-t flex items-center gap-2"
                    style="border-color: var(--border-subtle);"
                >

                    <!-- Voir -->
                    <button
                        type="button"
                        wire:click="openViewModal({{ $room->id }})"
                        class="btn btn-secondary flex-1 text-xs"
                    >
                        Voir
                    </button>


                    <!-- Modifier -->
                    <button
                        type="button"
                        wire:click="openEditModal({{ $room->id }})"
                        class="btn btn-secondary flex-1 text-xs"
                    >
                        Modifier
                    </button>


                    <!-- More -->
                    <div
                        class="relative flex-shrink-0"
                        x-data="{ open: false }"
                    >

                        <button
                            type="button"
                            @click="open = !open"
                            class="btn btn-secondary text-xs px-2"
                            style="
                                min-width: 2rem;
                                width: 2rem;
                                height: 2rem;
                            "
                        >
                            ⋮
                        </button>


                        <!-- Dropdown -->
                        <div
                            x-show="open"
                            @click.outside="open = false"
                            x-transition
                            class="absolute right-0 bottom-full mb-2 w-44 rounded-xl shadow-lg z-50 overflow-hidden"
                            style="
                                background-color: var(--bg-surface);
                                border: 1px solid var(--border-subtle);
                                display: none;
                            "
                        >

                            <!-- Available -->
                            <button
                                type="button"
                                wire:click="quickStatus({{ $room->id }}, 'available')"
                                @click="open = false"
                                class="w-full text-left px-3 py-2 text-xs hover:opacity-80"
                                style="color: var(--text-primary);"
                            >
                                Marquer disponible
                            </button>


                            <!-- Cleaning -->
                            <button
                                type="button"
                                wire:click="quickStatus({{ $room->id }}, 'cleaning')"
                                @click="open = false"
                                class="w-full text-left px-3 py-2 text-xs hover:opacity-80"
                                style="color: var(--text-primary);"
                            >
                                Marquer en nettoyage
                            </button>


                            <!-- Maintenance -->
                            <button
                                type="button"
                                wire:click="quickStatus({{ $room->id }}, 'maintenance')"
                                @click="open = false"
                                class="w-full text-left px-3 py-2 text-xs hover:opacity-80"
                                style="color: var(--text-primary);"
                            >
                                Marquer en maintenance
                            </button>


                            <!-- Out of service -->
                            <button
                                type="button"
                                wire:click="quickStatus({{ $room->id }}, 'out_of_service')"
                                @click="open = false"
                                class="w-full text-left px-3 py-2 text-xs hover:opacity-80"
                                style="color: var(--text-primary);"
                            >
                                Marquer hors service
                            </button>

                        </div>

                    </div>

                </div>

            </div>

        </div>


    @empty

        <!-- =========================================================
             EMPTY STATE
        ========================================================== -->
        <div
            class="card p-12 rounded-2xl text-center shadow-sm col-span-full"
            style="
                background-color: var(--bg-surface);
                border: 1px solid var(--border-subtle);
            "
        >

            <div
                class="w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4 text-xl"
                style="background-color: var(--bg-elevated);"
            >
                🛏️
            </div>

            <h3
                class="text-base font-bold mb-1"
                style="color: var(--text-primary);"
            >
                Aucune chambre trouvée.
            </h3>

            <p
                class="text-xs"
                style="color: var(--text-secondary);"
            >
                Ajustez vos filtres ou ajoutez une nouvelle chambre.
            </p>

        </div>

    @endforelse

</div>


<!-- =============================================================
     PAGINATION
============================================================== -->
<div class="mt-4">
    {{ $rooms->links() }}
</div>

    <!-- MODALE VOIR -->
    @if($showViewModal && $viewRoom)
        @php
            $vType = $viewRoom->roomType;
            $vEffective = $vType ? $this->getEffectivePrice($vType->id, $vType->base_price) : ['price' => 0, 'season' => null];
            $vImage = $this->getRoomImagePath($viewRoom);
            $vEffectiveStatus = $viewRoom->has_active_reservation ? 'occupied' : $viewRoom->status;
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4 sm:p-6 overflow-y-auto animate-fade-in" role="dialog" aria-modal="true">
            <div class="card rounded-2xl shadow-2xl w-full max-w-lg p-6 space-y-4 max-h-[90vh] overflow-y-auto" style="background-color: var(--bg-surface); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                <div class="flex justify-between items-center pb-4 border-b" style="border-color: var(--border-subtle);">
                    <h3 class="text-xl font-bold">Chambre {{ $viewRoom->room_number }}</h3>
                    <button type="button" wire:click="closeViewModal" class="btn btn-secondary text-lg" style="padding: 0.25rem 0.75rem;">&times;</button>
                </div>

                <div class="rounded-xl overflow-hidden aspect-[16/10]" style="background: linear-gradient(135deg, var(--brand-navy), var(--brand-gold));">
                    @if($vImage)
                        <img src="{{ $vImage }}" alt="Chambre {{ $viewRoom->room_number }}" class="w-full h-full object-cover">
                    @else
                        <div class="w-full h-full flex items-center justify-center text-white/90 text-sm font-semibold uppercase tracking-wider">
                            {{ $vType->name ?? 'Chambre' }}
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div><span style="color: var(--text-secondary);">Type :</span> <span class="font-semibold">{{ $vType->name ?? 'N/A' }}</span></div>
                    <div><span style="color: var(--text-secondary);">Étage :</span> <span class="font-semibold">{{ $viewRoom->floor }}</span></div>
                    <div><span style="color: var(--text-secondary);">Capacité :</span> <span class="font-semibold">{{ $vType->base_capacity ?? '-' }} pers. (max {{ $vType->max_capacity ?? '-' }})</span></div>
                    <div><span style="color: var(--text-secondary);">Statut :</span> <span class="font-semibold">{{ $statusLabels[$vEffectiveStatus] ?? $vEffectiveStatus }}</span></div>
                    <div><span style="color: var(--text-secondary);">Prix de base :</span> <span class="font-semibold">{{ number_format($vType->base_price ?? 0, 0, ',', ' ') }} FCFA</span></div>
                    <div><span style="color: var(--text-secondary);">Prix applicable :</span> <span class="font-semibold" style="color: var(--brand-gold);">{{ number_format($vEffective['price'], 0, ',', ' ') }} FCFA @if($vEffective['season'])({{ $vEffective['season'] }})@endif</span></div>
                    <div><span style="color: var(--text-secondary);">Active :</span> <span class="font-semibold">{{ $viewRoom->is_active ? 'Oui' : 'Non' }}</span></div>
                </div>

                @if($vType && $vType->description)
                    <div class="pt-3 border-t text-xs" style="border-color: var(--border-subtle);">
                        <p style="color: var(--text-secondary);">{{ $vType->description }}</p>
                    </div>
                @endif

                <div class="flex justify-end pt-4 border-t" style="border-color: var(--border-subtle);">
                    <button type="button" wire:click="closeViewModal" class="btn btn-secondary text-xs">Fermer</button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODALE MODIFIER -->
    @if($showEditModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4 sm:p-6 overflow-y-auto animate-fade-in" role="dialog" aria-modal="true">
            <div class="card rounded-2xl shadow-2xl w-full max-w-lg p-6 space-y-4 max-h-[90vh] overflow-y-auto" style="background-color: var(--bg-surface); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                <div class="flex justify-between items-center pb-4 border-b" style="border-color: var(--border-subtle);">
                    <h3 class="text-xl font-bold">Modifier la chambre</h3>
                    <button type="button" wire:click="closeEditModal" class="btn btn-secondary text-lg" style="padding: 0.25rem 0.75rem;">&times;</button>
                </div>

                <form wire:submit.prevent="updateRoom" class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium mb-1">Type de chambre *</label>
                        <select wire:model.defer="editRoomTypeId" class="w-full rounded-md p-2 text-xs outline-none" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                            <option value="">-- Sélectionner --</option>
                            @foreach($roomTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                            @endforeach
                        </select>
                        @error('editRoomTypeId') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium mb-1">Numéro *</label>
                            <input type="text" wire:model.defer="editRoomNumber" class="w-full rounded-md p-2 text-xs outline-none" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                            @error('editRoomNumber') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Étage *</label>
                            <input type="number" wire:model.defer="editFloor" class="w-full rounded-md p-2 text-xs outline-none" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                            @error('editFloor') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Statut *</label>
                        <select wire:model.defer="editStatus" class="w-full rounded-md p-2 text-xs outline-none" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                            <option value="available">Disponible</option>
                            <option value="occupied">Occupée</option>
                            <option value="cleaning">Nettoyage</option>
                            <option value="maintenance">Maintenance</option>
                            <option value="out_of_service">Hors service</option>
                        </select>
                        @error('editStatus') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <label class="flex items-center gap-2 text-xs font-medium">
                        <input type="checkbox" wire:model.defer="editIsActive">
                        Chambre active
                    </label>

                    <div class="flex justify-end space-x-3 pt-4 border-t" style="border-color: var(--border-subtle);">
                        <button type="button" wire:click="closeEditModal" class="btn btn-secondary">Annuler</button>
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- MODALE AJOUTER -->
    @if($showAddModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4 sm:p-6 overflow-y-auto animate-fade-in" role="dialog" aria-modal="true">
            <div class="card rounded-2xl shadow-2xl w-full max-w-lg p-6 space-y-4 max-h-[90vh] overflow-y-auto" style="background-color: var(--bg-surface); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                <div class="flex justify-between items-center pb-4 border-b" style="border-color: var(--border-subtle);">
                    <h3 class="text-xl font-bold">Ajouter une chambre</h3>
                    <button type="button" wire:click="closeAddModal" class="btn btn-secondary text-lg" style="padding: 0.25rem 0.75rem;">&times;</button>
                </div>

                <form wire:submit.prevent="storeRoom" class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium mb-1">Type de chambre *</label>
                        <select wire:model.defer="addRoomTypeId" class="w-full rounded-md p-2 text-xs outline-none" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                            <option value="">-- Sélectionner --</option>
                            @foreach($roomTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                            @endforeach
                        </select>
                        @error('addRoomTypeId') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium mb-1">Numéro *</label>
                            <input type="text" wire:model.defer="addRoomNumber" class="w-full rounded-md p-2 text-xs outline-none" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                            @error('addRoomNumber') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Étage *</label>
                            <input type="number" wire:model.defer="addFloor" class="w-full rounded-md p-2 text-xs outline-none" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                            @error('addFloor') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Statut *</label>
                        <select wire:model.defer="addStatus" class="w-full rounded-md p-2 text-xs outline-none" style="background-color: var(--bg-elevated); border: 1px solid var(--border-subtle); color: var(--text-primary);">
                            <option value="available">Disponible</option>
                            <option value="occupied">Occupée</option>
                            <option value="cleaning">Nettoyage</option>
                            <option value="maintenance">Maintenance</option>
                            <option value="out_of_service">Hors service</option>
                        </select>
                        @error('addStatus') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <label class="flex items-center gap-2 text-xs font-medium">
                        <input type="checkbox" wire:model.defer="addIsActive">
                        Chambre active
                    </label>

                    <div class="flex justify-end space-x-3 pt-4 border-t" style="border-color: var(--border-subtle);">
                        <button type="button" wire:click="closeAddModal" class="btn btn-secondary">Annuler</button>
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>