@php
    use Carbon\Carbon;

    $roomStatuses = [
        'available' => ['label' => 'Disponible', 'class' => 'bg-white text-[#1E293B] border-[#E2E8F0]'],
        'occupied' => ['label' => 'Occupée', 'class' => 'bg-[#0F172A] text-white border-[#0F172A]'],
        'cleaning' => ['label' => 'En nettoyage', 'class' => 'bg-[#F2F1EC] text-[#1E293B] border-[#CBD5E1]'],
        'maintenance' => ['label' => 'Maintenance', 'class' => 'bg-[#F5F6FA] text-[#64748B] border-[#CBD5E1]'],
        'out_of_service' => ['label' => 'Hors service', 'class' => 'bg-[#F5F6FA] text-[#94A3B8] border-[#CBD5E1]'],
    ];

    $statusLabelsFr = [
        'pending' => 'En attente',
        'confirmed' => 'Confirmée',
        'checked_in' => 'En cours',
        'cancelled' => 'Annulée',
        'no_show' => 'Non présent',
    ];
@endphp

@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-[#F5F6FA] p-6 text-[#1E293B]">
    
    @if(session('success'))
        <div class="mb-4 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl flex items-center justify-between">
            <span class="font-medium text-sm">{{ session('success') }}</span>
        </div>
    @endif

    {{-- En-tête de la page Planning --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#0F172A]">Planning hôtelier</h1>
            <p class="text-sm text-[#64748B]">Visualisation dynamique des chambres et réservations - Hôtel La Source d'Adzopé.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 bg-[#FFFFFF] p-2 rounded-2xl shadow-sm border border-[#E2E8F0]">
            <div class="flex items-center gap-1 bg-[#F5F6FA] p-1 rounded-xl">
                <a href="{{ route('planning.index', ['period' => '1', 'start_date' => $startDate->format('Y-m-d')]) }}" 
                   class="px-3 py-1.5 text-xs font-semibold rounded-lg transition {{ $period == '1' ? 'bg-[#0F172A] text-white shadow' : 'text-[#64748B] hover:text-[#0F172A]' }}">
                    Aujourd'hui
                </a>
                <a href="{{ route('planning.index', ['period' => '7', 'start_date' => $startDate->format('Y-m-d')]) }}" 
                   class="px-3 py-1.5 text-xs font-semibold rounded-lg transition {{ $period == '7' ? 'bg-[#0F172A] text-white shadow' : 'text-[#64748B] hover:text-[#0F172A]' }}">
                    7 jours
                </a>
                <a href="{{ route('planning.index', ['period' => '14', 'start_date' => $startDate->format('Y-m-d')]) }}" 
                   class="px-3 py-1.5 text-xs font-semibold rounded-lg transition {{ $period == '14' ? 'bg-[#0F172A] text-white shadow' : 'text-[#64748B] hover:text-[#0F172A]' }}">
                    14 jours
                </a>
                <a href="{{ route('planning.index', ['period' => '30', 'start_date' => $startDate->format('Y-m-d')]) }}" 
                   class="px-3 py-1.5 text-xs font-semibold rounded-lg transition {{ $period == '30' ? 'bg-[#0F172A] text-white shadow' : 'text-[#64748B] hover:text-[#0F172A]' }}">
                    30 jours
                </a>
            </div>

            <form method="GET" action="{{ route('planning.index') }}" class="flex items-center gap-2 pl-2 border-l border-[#E2E8F0]">
                <input type="hidden" name="period" value="{{ $period }}">
                <input type="date" name="start_date" value="{{ $startDate->format('Y-m-d') }}" 
                       onchange="this.form.submit()"
                       class="text-xs font-medium bg-[#F5F6FA] border border-[#CBD5E1] rounded-xl px-3 py-1.5 text-[#1E293B] focus:outline-none focus:border-[#C59B27]">
            </form>
        </div>
    </div>

    {{-- Layout principal : Grille centrale + Panneau latéral droit --}}
    <div class="grid grid-cols-1 xl:grid-cols-4 gap-6">
        
        {{-- Zone Grille Planning --}}
        <div class="xl:col-span-3 bg-[#FFFFFF] rounded-3xl shadow-sm border border-[#E2E8F0] overflow-hidden flex flex-col">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="bg-[#0F172A] text-white text-xs uppercase tracking-wider">
                            <th class="p-4 font-semibold min-w-[200px] sticky left-0 bg-[#0F172A] z-10 border-r border-slate-800">
                                Chambre
                            </th>
                            @foreach($dates as $date)
                                <th class="p-3 text-center min-w-[120px] border-r border-slate-800/50">
                                    <div class="font-bold">{{ $date->locale('fr')->isoFormat('ddd D MMM') }}</div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0] text-sm">
                        @forelse($rooms as $room)
                            @php
                                $roomStatusInfo = $roomStatuses[$room->status] ?? ['label' => $room->status, 'class' => 'bg-[#F5F6FA] text-[#1E293B] border-[#CBD5E1]'];
                                $skipCells = 0;
                            @endphp
                            <tr class="hover:bg-[#F5F6FA]/50 transition">
                                {{-- Colonne fixe Chambre --}}
                                <td class="p-4 sticky left-0 bg-[#FFFFFF] z-10 border-r border-[#E2E8F0] flex flex-col justify-center min-h-[76px]">
                                    <div class="flex items-center justify-between">
                                        <span class="font-bold text-[#0F172A]">Chambre #{{ $room->room_number }}</span>
                                        <span class="px-2 py-0.5 text-[10px] font-bold rounded-full border {{ $roomStatusInfo['class'] }}">
                                            {{ $roomStatusInfo['label'] }}
                                        </span>
                                    </div>
                                    <span class="text-xs text-[#64748B] mt-0.5">{{ $room->roomType->name ?? 'Standard' }}</span>
                                </td>

                                {{-- Cellules temporelles dynamiques connectées à la BDD --}}
                                @for($d = 0; $d < count($dates); $d++)
                                    @php
                                        if ($skipCells > 0) {
                                            $skipCells--;
                                            continue;
                                        }

                                        $currentDate = $dates[$d];
                                        $currentDateStr = $currentDate->format('Y-m-d');
                                        
                                        // Vérifie si une réservation existe sur la BDD pour cette chambre et cette date
                                        $matchedRes = null;
                                        if (isset($gridData[$room->id])) {
                                            foreach ($gridData[$room->id] as $res) {
                                                if ($res->check_in_date <= $currentDateStr && $res->check_out_date > $currentDateStr) {
                                                    $matchedRes = $res;
                                                    break;
                                                }
                                            }
                                        }
                                    @endphp

                                    @if($matchedRes)
                                        @php
                                            // Calcul du chevauchement visuel (colspan)
                                            $checkOut = Carbon::parse($matchedRes->check_out_date);
                                            $visibleEnd = $dates[count($dates) - 1]->copy()->addDay();
                                            
                                            $spanEnd = $checkOut->lt($visibleEnd) ? $checkOut : $visibleEnd;
                                            $spanDays = max(1, $currentDate->diffInDays($spanEnd));
                                            
                                            $remainingCols = count($dates) - $d;
                                            $colspan = min($spanDays, $remainingCols);
                                            $skipCells = $colspan - 1;

                                            $statusRes = $matchedRes->status;
                                            
                                            $statusColors = [
                                                'pending' => 'bg-[#FFFFFF] text-[#1E293B] border-[#C59B27] shadow-xs',
                                                'confirmed' => 'bg-[#0F172A] text-white border-[#0F172A] shadow-xs',
                                                'checked_in' => 'bg-[#C59B27] text-white border-[#C59B27] shadow-xs',
                                            ];
                                            $resClass = $statusColors[$statusRes] ?? 'bg-[#FFFFFF] text-[#1E293B] border-[#E2E8F0]';
                                        @endphp
                                        <td colspan="{{ $colspan }}" class="p-1.5 border border-[#E2E8F0] bg-[#F5F6FA]/30">
                                            <div class="h-14 p-2 rounded-xl border {{ $resClass }} flex flex-col justify-between overflow-hidden">
                                                <div class="flex items-center justify-between text-xs font-bold">
                                                    <span class="truncate pr-2">{{ $matchedRes->guest->first_name ?? '' }} {{ $matchedRes->guest->last_name ?? 'Client' }}</span>
                                                    <span class="text-[10px] px-1.5 py-0.5 rounded font-extrabold uppercase shrink-0 {{ $statusRes == 'confirmed' || $statusRes == 'checked_in' ? 'bg-white/20 text-white' : 'bg-[#F5F6FA] text-[#0F172A]' }}">
                                                        {{ $statusLabelsFr[$statusRes] ?? $statusRes }}
                                                    </span>
                                                </div>
                                                <div class="text-[11px] opacity-90 flex items-center justify-between font-medium">
                                                    <span>{{ Carbon::parse($matchedRes->check_in_date)->format('d/m') }} → {{ Carbon::parse($matchedRes->check_out_date)->format('d/m') }}</span>
                                                </div>
                                            </div>
                                        </td>
                                    @else
                                        {{-- Cellule disponible : Dispatch Livewire/Alpine pour ouvrir la Modale Unique --}}
                                        <td class="p-1 border border-[#E2E8F0] h-[76px] hover:bg-[#F5F6FA] transition cursor-pointer text-center group"
                                            x-data
                                            @click="$dispatch('open-reservation-modal', { room_id: {{ $room->id }}, check_in_date: '{{ $currentDateStr }}' })"
                                            title="Créer une réservation pour le {{ $currentDateStr }}">
                                            <div class="w-full h-full flex items-center justify-center text-[#94A3B8] group-hover:text-[#C59B27] font-bold text-lg transition">
                                                +
                                            </div>
                                        </td>
                                    @endif
                                @endfor
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($dates) + 1 }}" class="p-8 text-center text-[#64748B]">
                                    Aucune chambre active trouvée dans le système.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Panneau secondaire (Synthèse Dynamique & Arrivées / Départs) --}}
        <div class="space-y-6">
            
            <div class="bg-[#FFFFFF] rounded-3xl p-6 shadow-sm border border-[#E2E8F0]">
                <h2 class="text-xs font-extrabold tracking-wider uppercase text-[#64748B] mb-4">État au {{ \Carbon\Carbon::parse($targetDate)->format('d/m/Y') }}</h2>
                <div class="grid grid-cols-2 gap-3">
                    <div class="bg-[#F5F6FA] p-3.5 rounded-2xl border border-[#E2E8F0]">
                        <span class="text-xs text-[#64748B] font-medium">Chambres</span>
                        <div class="text-xl font-bold text-[#0F172A] mt-1">{{ $totalRooms }}</div>
                    </div>
                    <div class="bg-[#FFFFFF] p-3.5 rounded-2xl border border-[#C59B27]/40 shadow-xs">
                        <span class="text-xs text-[#C59B27] font-bold">Disponibles</span>
                        <div class="text-xl font-bold text-[#0F172A] mt-1">{{ $availableRooms }}</div>
                    </div>
                    <div class="bg-[#0F172A] p-3.5 rounded-2xl border border-[#0F172A] text-white">
                        <span class="text-xs text-slate-300 font-medium">Occupées</span>
                        <div class="text-xl font-bold mt-1">{{ $occupiedRooms }}</div>
                    </div>
                    <div class="bg-[#F2F1EC] p-3.5 rounded-2xl border border-[#CBD5E1]">
                        <span class="text-xs text-[#64748B] font-medium">Nettoyage</span>
                        <div class="text-xl font-bold text-[#1E293B] mt-1">{{ $cleaningRooms }}</div>
                    </div>
                </div>
            </div>

            <div class="bg-[#FFFFFF] rounded-3xl p-6 shadow-sm border border-[#E2E8F0]">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xs font-extrabold tracking-wider uppercase text-[#64748B]">Arrivées</h2>
                    <span class="px-2.5 py-0.5 bg-[#C59B27]/10 text-[#C59B27] text-xs font-bold rounded-full">{{ $arrivals->count() }}</span>
                </div>
                <div class="space-y-3 max-h-[250px] overflow-y-auto pr-1">
                    @forelse($arrivals as $arr)
                        <div class="p-3 rounded-2xl bg-[#F5F6FA] border border-[#E2E8F0] flex items-center justify-between">
                            <div>
                                <div class="text-xs font-bold text-[#0F172A]">
                                    {{ $arr->guest->first_name ?? '' }} {{ $arr->guest->last_name ?? '' }}
                                </div>
                                <div class="text-[11px] text-[#64748B] mt-0.5 font-medium">
                                    {{ Carbon::parse($arr->check_out_date)->diffInDays(Carbon::parse($arr->check_in_date)) }} nuit(s)
                                </div>
                            </div>
                            <span class="text-xs font-bold text-[#0F172A] bg-[#FFFFFF] px-2.5 py-1 rounded-xl shadow-xs border border-[#E2E8F0]">
                                #{{ $arr->items->first()->room->room_number ?? 'N/A' }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-[#94A3B8] text-center py-4">Aucune arrivée prévue ce jour.</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-[#FFFFFF] rounded-3xl p-6 shadow-sm border border-[#E2E8F0]">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xs font-extrabold tracking-wider uppercase text-[#64748B]">Départs</h2>
                    <span class="px-2.5 py-0.5 bg-[#0F172A]/10 text-[#0F172A] text-xs font-bold rounded-full">{{ $departures->count() }}</span>
                </div>
                <div class="space-y-3 max-h-[250px] overflow-y-auto pr-1">
                    @forelse($departures as $dep)
                        <div class="p-3 rounded-2xl bg-[#F5F6FA] border border-[#E2E8F0] flex items-center justify-between">
                            <div>
                                <div class="text-xs font-bold text-[#0F172A]">
                                    {{ $dep->guest->first_name ?? '' }} {{ $dep->guest->last_name ?? '' }}
                                </div>
                            </div>
                            <span class="text-xs font-bold text-white bg-[#0F172A] px-2.5 py-1 rounded-xl shadow-xs">
                                #{{ $dep->items->first()->room->room_number ?? 'N/A' }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-[#94A3B8] text-center py-4">Aucun départ prévu ce jour.</p>
                    @endforelse
                </div>
            </div>

        </div>
    </div>

</div>
@endsection