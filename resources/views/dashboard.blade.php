@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ activeModal: null }">

    {{-- En-tête du Dashboard --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-content-primary">Bonjour, {{ Auth::user()->name ?? 'Admin' }} 👋</h1>
            <p class="text-xs text-content-secondary">Voici ce qui se passe aujourd'hui.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" class="px-3 py-1.5 rounded-md text-xs font-semibold bg-brand-navy text-white shadow-card">Aujourd'hui</button>
            <button type="button" class="px-3 py-1.5 rounded-md text-xs font-medium text-content-secondary hover:text-content-primary transition-colors">7 jours</button>
            <button type="button" class="px-3 py-1.5 rounded-md text-xs font-medium text-content-secondary hover:text-content-primary transition-colors">30 jours</button>
            <button type="button" class="p-2 rounded-md border border-border-subtle bg-bg-surface text-content-secondary hover:text-content-primary transition-colors shadow-card">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </button>
        </div>
    </div>

    {{-- 1. Grille des cartes KPI (Mobile-first : 1 col sur mobile, 2 sur sm, 5 sur lg) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">

        @php
            $kpiConfig = [
                'arrivals' => ['label' => 'Arrivées', 'icon' => 'M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1', 'color' => 'blue', 'val' => $kpis['arrivals']['count']],
                'departures' => ['label' => 'Départs', 'icon' => 'M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1', 'color' => 'amber', 'val' => $kpis['departures']['count']],
                'occupancy' => ['label' => 'Occupation', 'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4', 'color' => 'emerald', 'val' => $kpis['occupancy']['rate'] . '%'],
                'reservations' => ['label' => 'Réservations', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', 'color' => 'purple', 'val' => $kpis['reservations']['count']],
                'revenue' => ['label' => 'Revenus du jour', 'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z', 'color' => 'amber', 'val' => number_format($kpis['revenue']['amount'], 0, ',', ' ') . ' <span class="text-xs font-semibold">FCFA</span>'],
            ];
        @endphp

        @foreach($kpiConfig as $key => $config)
        <div class="p-4 rounded-xl border border-border-subtle bg-bg-surface shadow-card flex items-center justify-between">
            <div class="space-y-1">
                <span class="text-xs font-medium text-content-secondary">{{ $config['label'] }}</span>
                <div class="text-2xl font-bold text-content-primary">{!! $config['val'] !!}</div>
                <span class="inline-flex items-center text-[10px] font-semibold {{ $kpis[$key]['is_positive'] ? 'text-emerald-600' : 'text-red-600' }}">
                    <svg class="w-3 h-3 mr-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        @if($kpis[$key]['is_positive'])
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"/>
                        @else
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/>
                        @endif
                    </svg>
                    {{ $kpis[$key]['trend'] }}
                </span>
            </div>
            <div class="w-10 h-10 rounded-lg bg-{{ $config['color'] }}-500/10 text-{{ $config['color'] }}-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $config['icon'] }}"/></svg>
            </div>
        </div>
        @endforeach

    </div>

    {{-- 2. Section Graphiques & Activités --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        {{-- Courbe d'occupation --}}
        <div class="lg:col-span-5 p-5 rounded-xl border border-border-subtle bg-bg-surface shadow-card flex flex-col justify-between">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-sm font-semibold text-content-primary">Occupation</h2>
                    <div class="flex items-baseline gap-2 mt-1">
                        <span class="text-xl font-bold text-content-primary">{{ $kpis['occupancy']['rate'] }}%</span>
                        <span class="text-xs font-medium text-emerald-600">{{ $kpis['occupancy']['trend'] }} depuis hier</span>
                    </div>
                </div>
                <select class="text-xs bg-bg-input border border-border-subtle text-content-secondary rounded-lg px-2.5 py-1 focus:outline-none">
                    <option>Ce mois</option>
                    <option>Mois dernier</option>
                </select>
            </div>

            <div class="relative w-full h-44 mt-2">
                <svg class="w-full h-full overflow-visible" viewBox="0 0 400 150" preserveAspectRatio="none">
                    <defs>
                        <linearGradient id="chartGradient" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#3b82f6" stop-opacity="0.25"/>
                            <stop offset="100%" stop-color="#3b82f6" stop-opacity="0.0"/>
                        </linearGradient>
                    </defs>
                    <path d="M 0,110 Q 40,80 80,100 T 160,50 T 240,90 T 320,30 T 400,20 L 400,150 L 0,150 Z" fill="url(#chartGradient)"/>
                    <path d="M 0,110 Q 40,80 80,100 T 160,50 T 240,90 T 320,30 T 400,20" fill="none" stroke="#3b82f6" stroke-width="2.5" stroke-linecap="round"/>
                </svg>
            </div>
            <div class="flex justify-between text-[11px] text-content-secondary mt-2 px-1">
                <span>Jan</span><span>Fév</span><span>Mar</span><span>Avr</span><span>Mai</span><span>Juin</span><span>Juil</span><span>Août</span><span>Sep</span>
            </div>
        </div>

        {{-- Statut des chambres (Donut Chart) --}}
        <div class="lg:col-span-4 p-5 rounded-xl border border-border-subtle bg-bg-surface shadow-card flex flex-col justify-between">
            <h2 class="text-sm font-semibold text-content-primary mb-2">Statut des chambres</h2>

            <div class="flex flex-col sm:flex-row items-center gap-6 my-auto py-2">
                <div class="relative w-32 h-32 flex-shrink-0 flex items-center justify-center">

                    @php
                        $total = max((int) $roomStats['total'], 1);

                        $pctAvailable = ($roomStats['available'] / $total) * 100;
                        $pctOccupied = ($roomStats['occupied'] / $total) * 100;
                        $pctCleaning = ($roomStats['cleaning'] / $total) * 100;
                        $pctMaintenance = ($roomStats['maintenance'] / $total) * 100;
                        $pctOutOfOrder = ($roomStats['out_of_order'] / $total) * 100;
                        $pctUnknown = (($roomStats['unknown'] ?? 0) / $total) * 100;

                        $offsetAvailable = 0;
                        $offsetOccupied = $offsetAvailable + $pctAvailable;
                        $offsetCleaning = $offsetOccupied + $pctOccupied;
                        $offsetMaintenance = $offsetCleaning + $pctCleaning;
                        $offsetOutOfOrder = $offsetMaintenance + $pctMaintenance;
                        $offsetUnknown = $offsetOutOfOrder + $pctOutOfOrder;
                    @endphp

                    <svg
                        class="w-full h-full -rotate-90"
                        viewBox="0 0 36 36"
                        aria-label="Statut des chambres"
                    >

                        <!-- Fond -->
                        <circle
                            cx="18"
                            cy="18"
                            r="15.9155"
                            pathLength="100"
                            fill="none"
                            stroke="var(--bg-elevated)"
                            stroke-width="3.8"
                        />

                        <!-- Disponibles -->
                        @if($pctAvailable > 0)
                            <circle
                                cx="18"
                                cy="18"
                                r="15.9155"
                                pathLength="100"
                                fill="none"
                                stroke="#10b981"
                                stroke-width="3.8"
                                stroke-dasharray="{{ $pctAvailable }} {{ 100 - $pctAvailable }}"
                                stroke-dashoffset="0"
                            />
                        @endif

                        <!-- Occupées -->
                        @if($pctOccupied > 0)
                            <circle
                                cx="18"
                                cy="18"
                                r="15.9155"
                                pathLength="100"
                                fill="none"
                                stroke="#3b82f6"
                                stroke-width="3.8"
                                stroke-dasharray="{{ $pctOccupied }} {{ 100 - $pctOccupied }}"
                                stroke-dashoffset="-{{ $offsetOccupied }}"
                            />
                        @endif

                        <!-- Nettoyage -->
                        @if($pctCleaning > 0)
                            <circle
                                cx="18"
                                cy="18"
                                r="15.9155"
                                pathLength="100"
                                fill="none"
                                stroke="#f59e0b"
                                stroke-width="3.8"
                                stroke-dasharray="{{ $pctCleaning }} {{ 100 - $pctCleaning }}"
                                stroke-dashoffset="-{{ $offsetCleaning }}"
                            />
                        @endif

                        <!-- Maintenance -->
                        @if($pctMaintenance > 0)
                            <circle
                                cx="18"
                                cy="18"
                                r="15.9155"
                                pathLength="100"
                                fill="none"
                                stroke="#ef4444"
                                stroke-width="3.8"
                                stroke-dasharray="{{ $pctMaintenance }} {{ 100 - $pctMaintenance }}"
                                stroke-dashoffset="-{{ $offsetMaintenance }}"
                            />
                        @endif

                        <!-- Hors service -->
                        @if($pctOutOfOrder > 0)
                            <circle
                                cx="18"
                                cy="18"
                                r="15.9155"
                                pathLength="100"
                                fill="none"
                                stroke="#6b7280"
                                stroke-width="3.8"
                                stroke-dasharray="{{ $pctOutOfOrder }} {{ 100 - $pctOutOfOrder }}"
                                stroke-dashoffset="-{{ $offsetOutOfOrder }}"
                            />
                        @endif

                        <!-- Statut non reconnu (à surveiller) -->
                        @if($pctUnknown > 0)
                            <circle
                                cx="18"
                                cy="18"
                                r="15.9155"
                                pathLength="100"
                                fill="none"
                                stroke="#a855f7"
                                stroke-width="3.8"
                                stroke-dasharray="{{ $pctUnknown }} {{ 100 - $pctUnknown }}"
                                stroke-dashoffset="-{{ $offsetUnknown }}"
                            />
                        @endif

                    </svg>

                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                        <span
                            class="text-lg font-bold leading-none"
                            style="color: var(--text-primary);"
                        >
                            {{ $roomStats['total'] }}
                        </span>

                        <span
                            class="text-[10px]"
                            style="color: var(--text-secondary);"
                        >
                            Total
                        </span>
                    </div>

                </div>

                <div class="space-y-1.5 text-xs w-full">
                    <div class="flex items-center justify-between">
                        <span class="flex items-center text-content-secondary"><span class="w-2 h-2 rounded-full bg-emerald-500 mr-2"></span>Disponibles</span>
                        <span class="font-semibold text-content-primary">{{ $roomStats['available'] }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="flex items-center text-content-secondary"><span class="w-2 h-2 rounded-full bg-blue-500 mr-2"></span>Occupées</span>
                        <span class="font-semibold text-content-primary">{{ $roomStats['occupied'] }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="flex items-center text-content-secondary"><span class="w-2 h-2 rounded-full bg-amber-500 mr-2"></span>En nettoyage</span>
                        <span class="font-semibold text-content-primary">{{ $roomStats['cleaning'] }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="flex items-center text-content-secondary"><span class="w-2 h-2 rounded-full bg-red-500 mr-2"></span>Maintenance</span>
                        <span class="font-semibold text-content-primary">{{ $roomStats['maintenance'] }}</span>
                    </div>
                    @if($roomStats['out_of_order'] > 0)
                    <div class="flex items-center justify-between">
                        <span class="flex items-center text-content-secondary"><span class="w-2 h-2 rounded-full bg-gray-500 mr-2"></span>Hors service</span>
                        <span class="font-semibold text-content-primary">{{ $roomStats['out_of_order'] }}</span>
                    </div>
                    @endif
                    @if(($roomStats['unknown'] ?? 0) > 0)
                    <div class="flex items-center justify-between" title="Statut de chambre non reconnu — vérifier l'enum en base et STATUS_MAP dans DashboardController">
                        <span class="flex items-center text-content-secondary"><span class="w-2 h-2 rounded-full bg-purple-500 mr-2"></span>À vérifier</span>
                        <span class="font-semibold text-content-primary">{{ $roomStats['unknown'] }}</span>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Activités récentes --}}
        <div class="lg:col-span-3 p-5 rounded-xl border border-border-subtle bg-bg-surface shadow-card flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-semibold text-content-primary">Activités récentes</h2>
                    <a href="#" @click.prevent="activeModal = 'activities'" class="text-xs font-medium text-brand-gold hover:underline">Voir tout</a>
                </div>

                <div class="space-y-3.5 text-xs">
                    @forelse($activities as $activity)
                    <div class="flex items-start gap-3">
                        <div class="w-7 h-7 rounded-lg {{ $activity['bg_class'] }} {{ $activity['text_class'] }} flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-content-primary truncate">{{ $activity['title'] }}</p>
                            <p class="text-[11px] text-content-secondary truncate">{{ $activity['desc'] }}</p>
                        </div>
                        <span class="text-[10px] text-content-secondary shrink-0">{{ $activity['time'] }}</span>
                    </div>
                    @empty
                        <p class="text-content-secondary text-center py-4">Aucune activité pour le moment.</p>
                    @endforelse
                </div>
            </div>
        </div>

    </div>

    {{-- 3. Planning & Alertes --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        {{-- Aperçu du planning (Mobile-first avec défilement horizontal fluide) --}}
        <div class="lg:col-span-9 p-5 rounded-xl border border-border-subtle bg-bg-surface shadow-card overflow-hidden">
            <h2 class="text-sm font-semibold text-content-primary mb-4">Aperçu du planning</h2>

            <div class="overflow-x-auto pb-2">
                <div class="min-w-[650px]">
                    {{-- En-tête des heures --}}
                    <div class="grid grid-cols-8 text-[11px] font-medium text-content-secondary text-center pb-2 border-b border-border-subtle">
                        <span class="text-left font-semibold">Aujourd'hui</span>
                        <span>10h00</span>
                        <span>12h00</span>
                        <span>14h00</span>
                        <span>16h00</span>
                        <span>18h00</span>
                        <span>20h00</span>
                        <span>22h00</span>
                    </div>

                    {{-- Lignes des chambres --}}
                    <div class="divide-y divide-border-subtle text-xs">
                        @forelse($planning as $entry)
                            <div class="grid grid-cols-8 items-center py-3">
                                <span class="font-medium text-content-primary">{{ $entry['room'] }}</span>
                                <div class="col-span-7 relative h-7">
                                    @foreach($entry['blocks'] as $block)
                                        <div class="absolute h-full {{ $block['bg'] }} border {{ $block['border'] }} rounded-lg flex items-center px-2 text-[11px] {{ $block['text'] }} font-medium overflow-hidden whitespace-nowrap"
                                             style="left: {{ $block['left'] }}; width: {{ $block['width'] }};"
                                             title="{{ $block['client'] }} ({{ $block['time'] }})">
                                            <span class="truncate">{{ $block['client'] }}</span>
                                            <span class="text-[9px] opacity-75 ml-1 shrink-0">({{ $block['time'] }})</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <p class="text-content-secondary text-center py-4">Aucune réservation à afficher aujourd'hui.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Alertes --}}
        <div class="lg:col-span-3 p-5 rounded-xl border border-border-subtle bg-bg-surface shadow-card flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-semibold text-content-primary">Alertes</h2>
                    <a href="#" @click.prevent="activeModal = 'alerts'" class="text-xs font-medium text-brand-gold hover:underline">Voir tout</a>
                </div>

                <div class="space-y-3 text-xs">
                    @forelse($alerts as $alert)
                        <div class="flex items-center gap-2 text-amber-600 font-medium">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <span class="truncate">{{ $alert }}</span>
                        </div>
                    @empty
                        <span class="text-content-secondary">Aucune alerte.</span>
                    @endforelse
                </div>
            </div>

            <div class="flex justify-end mt-4">
                <button type="button" class="w-10 h-10 rounded-full bg-brand-navy text-white shadow-lg flex items-center justify-center hover:opacity-90 transition-opacity">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                </button>
            </div>
        </div>

    </div>

    {{--
        MODALS "Voir tout"
        -------------------
        Fix appliqué : x-teleport="body" déplace ces éléments pour qu'ils
        deviennent des enfants DIRECTS de <body> au rendu. Ça les sort
        complètement de la pile d'empilement (stacking context) créée par
        n'importe quel parent — topbar fixed, sidebar fixed, overflow-hidden
        sur une carte parente, etc. C'est la façon la plus robuste de
        garantir qu'une modal Alpine reste visible peu importe le CSS du
        reste du layout, sans avoir à connaître/deviner le z-index exact du
        topbar ou de la sidebar.
    --}}

    {{-- MODAL : Toutes les Activités Récentes --}}
    <template x-teleport="body">
        <div x-show="activeModal === 'activities'"
             x-cloak
             class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/50 backdrop-blur-sm p-4"
             @keydown.escape.window="activeModal = null">
            <div class="bg-bg-surface border border-border-subtle rounded-xl shadow-2xl w-full max-w-2xl max-h-[85vh] flex flex-col overflow-hidden"
                 @click.outside="activeModal = null">
                <div class="flex items-center justify-between px-5 py-4 border-b border-border-subtle">
                    <h3 class="text-sm font-semibold text-content-primary">Toutes les activités récentes</h3>
                    <button type="button" @click="activeModal = null" class="text-content-secondary hover:text-content-primary">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="p-5 overflow-y-auto space-y-4 text-xs">
                    @forelse($activities as $activity)
                    <div class="flex items-start gap-3 pb-3 border-b border-border-subtle last:border-b-0 last:pb-0">
                        <div class="w-8 h-8 rounded-lg {{ $activity['bg_class'] }} {{ $activity['text_class'] }} flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-content-primary">{{ $activity['title'] }}</p>
                            <p class="text-xs text-content-secondary">{{ $activity['desc'] }}</p>
                        </div>
                        <span class="text-xs text-content-secondary shrink-0">{{ $activity['time'] }}</span>
                    </div>
                    @empty
                        <p class="text-content-secondary text-center py-4">Aucune activité pour le moment.</p>
                    @endforelse
                </div>
                <div class="flex justify-end px-5 py-3 border-t border-border-subtle bg-bg-surface">
                    <button type="button" @click="activeModal = null" class="px-4 py-2 bg-brand-navy text-white text-xs rounded-lg font-semibold hover:opacity-90">Fermer</button>
                </div>
            </div>
        </div>
    </template>

    {{-- MODAL : Toutes les Alertes --}}
    <template x-teleport="body">
        <div x-show="activeModal === 'alerts'"
             x-cloak
             class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/50 backdrop-blur-sm p-4"
             @keydown.escape.window="activeModal = null">
            <div class="bg-bg-surface border border-border-subtle rounded-xl shadow-2xl w-full max-w-lg max-h-[85vh] flex flex-col overflow-hidden"
                 @click.outside="activeModal = null">
                <div class="flex items-center justify-between px-5 py-4 border-b border-border-subtle">
                    <h3 class="text-sm font-semibold text-content-primary">Toutes les alertes</h3>
                    <button type="button" @click="activeModal = null" class="text-content-secondary hover:text-content-primary">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="p-5 overflow-y-auto space-y-3 text-xs">
                    @forelse($alerts as $alert)
                        <div class="flex items-center gap-3 p-3 rounded-lg bg-amber-500/10 text-amber-600 font-medium">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <span>{{ $alert }}</span>
                        </div>
                    @empty
                        <span class="text-content-secondary">Aucune alerte.</span>
                    @endforelse
                </div>
                <div class="flex justify-end px-5 py-3 border-t border-border-subtle bg-bg-surface">
                    <button type="button" @click="activeModal = null" class="px-4 py-2 bg-brand-navy text-white text-xs rounded-lg font-semibold hover:opacity-90">Fermer</button>
                </div>
            </div>
        </div>
    </template>

</div>
@endsection