<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Reservation;
use App\Models\Stay;
use App\Models\Payment;
use App\Models\Invoice;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        $yesterday = Carbon::yesterday();

        // -----------------------------------------------------------------
        // 1. KPIs
        // -----------------------------------------------------------------

        $arrivalsToday = Reservation::whereDate('check_in_date', $today)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->count();

        $arrivalsYesterday = Reservation::whereDate('check_in_date', $yesterday)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->count();

        $departuresToday = Reservation::whereDate('check_out_date', $today)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->count();

        $departuresYesterday = Reservation::whereDate('check_out_date', $yesterday)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->count();

        $activeRoomsCount = Room::where('is_active', true)->count();
        $occupiedRoomsCount = Room::where('status', 'occupied')->count();
        $occupancyRate = $activeRoomsCount > 0
            ? round(($occupiedRoomsCount / $activeRoomsCount) * 100)
            : 0;

        // Occupation d'hier (approximation via les séjours actifs à cette date)
        $occupiedYesterdayCount = Stay::whereDate('actual_check_in', '<=', $yesterday)
            ->where(function ($q) use ($yesterday) {
                $q->whereNull('actual_check_out')->orWhereDate('actual_check_out', '>=', $yesterday);
            })->count();
        $occupancyRateYesterday = $activeRoomsCount > 0
            ? round(($occupiedYesterdayCount / $activeRoomsCount) * 100)
            : 0;

        $reservationsToday = Reservation::whereDate('created_at', $today)->count();
        $reservationsYesterday = Reservation::whereDate('created_at', $yesterday)->count();

        $revenueToday = Payment::whereDate('payment_date', $today)->sum('amount');
        $revenueYesterday = Payment::whereDate('payment_date', $yesterday)->sum('amount');

        $kpis = [
            'arrivals' => [
                'count' => $arrivalsToday,
                'trend' => $this->formatTrend($arrivalsToday, $arrivalsYesterday),
                'is_positive' => $arrivalsToday >= $arrivalsYesterday,
            ],
            'departures' => [
                'count' => $departuresToday,
                'trend' => $this->formatTrend($departuresToday, $departuresYesterday),
                'is_positive' => $departuresToday <= $departuresYesterday,
            ],
            'occupancy' => [
                'rate' => $occupancyRate,
                'trend' => $this->formatTrend($occupancyRate, $occupancyRateYesterday),
                'is_positive' => $occupancyRate >= $occupancyRateYesterday,
            ],
            'reservations' => [
                'count' => $reservationsToday,
                'trend' => $this->formatTrend($reservationsToday, $reservationsYesterday),
                'is_positive' => $reservationsToday >= $reservationsYesterday,
            ],
            'revenue' => [
                'amount' => (float) $revenueToday,
                'trend' => $this->formatTrend((float) $revenueToday, (float) $revenueYesterday),
                'is_positive' => $revenueToday >= $revenueYesterday,
            ],
        ];

        // -----------------------------------------------------------------
        // 2. Statut des chambres
        // -----------------------------------------------------------------

        $roomStats = [
            'total' => Room::count(),
            'available' => Room::where('status', 'available')->count(),
            'occupied' => Room::where('status', 'occupied')->count(),
            'cleaning' => Room::where('status', 'cleaning')->count(),
            'maintenance' => Room::where('status', 'maintenance')->count(),
            'out_of_order' => Room::where('status', 'out_of_order')->count(),
        ];

        // -----------------------------------------------------------------
        // 3. Activités récentes (fusion réservations / check-ins / paiements)
        // -----------------------------------------------------------------

        $recentReservations = Reservation::with('guest')
            ->latest('created_at')
            ->take(5)
            ->get()
            ->map(function ($r) {
                return [
                    'title' => 'Nouvelle réservation',
                    'desc' => 'Réservation ' . $r->code . ($r->guest ? ' — ' . $r->guest->first_name . ' ' . $r->guest->last_name : ''),
                    'time' => $r->created_at,
                    'bg_class' => 'bg-red-500/10',
                    'text_class' => 'text-red-500',
                ];
            });

        $recentCheckIns = Stay::with(['room', 'primaryGuest'])
            ->latest('actual_check_in')
            ->take(5)
            ->get()
            ->map(function ($s) {
                return [
                    'title' => 'Check-in effectué',
                    'desc' => 'Chambre ' . ($s->room->room_number ?? '?') . ($s->primaryGuest ? ' par ' . $s->primaryGuest->first_name . ' ' . $s->primaryGuest->last_name : ''),
                    'time' => $s->actual_check_in,
                    'bg_class' => 'bg-emerald-500/10',
                    'text_class' => 'text-emerald-500',
                ];
            });

        $recentPayments = Payment::with('invoice')
            ->latest('payment_date')
            ->take(5)
            ->get()
            ->map(function ($p) {
                return [
                    'title' => 'Paiement reçu',
                    'desc' => 'Facture #' . ($p->invoice->invoice_number ?? $p->invoice_id),
                    'time' => $p->payment_date,
                    'bg_class' => 'bg-blue-500/10',
                    'text_class' => 'text-blue-500',
                ];
            });

        $activities = $recentReservations
            ->concat($recentCheckIns)
            ->concat($recentPayments)
            ->sortByDesc('time')
            ->take(5)
            ->map(function ($a) {
                $a['time'] = Carbon::parse($a['time'])->format('H:i');
                return $a;
            })
            ->values()
            ->all();

        // -----------------------------------------------------------------
        // 4. Alertes
        // -----------------------------------------------------------------

        $alerts = [];

        if ($departuresToday > 0) {
            $alerts[] = "{$departuresToday} départ" . ($departuresToday > 1 ? 's' : '') . " aujourd'hui";
        }

        $maintenanceCount = $roomStats['maintenance'];
        if ($maintenanceCount > 0) {
            $alerts[] = "{$maintenanceCount} chambre" . ($maintenanceCount > 1 ? 's' : '') . " en maintenance";
        }

        $pendingReservations = Reservation::where('status', 'pending')->count();
        if ($pendingReservations > 0) {
            $alerts[] = "{$pendingReservations} réservation" . ($pendingReservations > 1 ? 's' : '') . " en attente";
        }

        $unpaidInvoices = Invoice::whereIn('status', ['unpaid', 'partially_paid'])->count();
        if ($unpaidInvoices > 0) {
            $alerts[] = "{$unpaidInvoices} facture" . ($unpaidInvoices > 1 ? 's' : '') . " impayée" . ($unpaidInvoices > 1 ? 's' : '');
        }

        // -----------------------------------------------------------------
        // 5. Planning du jour (séjours actifs ou démarrant aujourd'hui)
        // -----------------------------------------------------------------

        $windowStartHour = 8;   // 8h00
        $windowEndHour = 22;    // 22h00
        $windowSpan = $windowEndHour - $windowStartHour;

        $todaysStays = Stay::with(['room', 'primaryGuest'])
            ->where(function ($q) use ($today) {
                $q->whereDate('actual_check_in', $today)
                  ->orWhere(function ($q2) use ($today) {
                      $q2->whereDate('actual_check_in', '<', $today)
                         ->where(function ($q3) use ($today) {
                             $q3->whereNull('actual_check_out')->orWhereDate('actual_check_out', '>=', $today);
                         });
                  });
            })
            ->get()
            ->groupBy(fn ($s) => $s->room->room_number ?? 'N/A');

        $planning = [];
        foreach ($todaysStays as $roomNumber => $stays) {
            $blocks = [];
            foreach ($stays as $stay) {
                $checkIn = Carbon::parse($stay->actual_check_in);
                $checkOutSource = $stay->actual_check_out ?? $stay->expected_check_out;
                $checkOut = $checkOutSource ? Carbon::parse($checkOutSource) : $checkIn->copy()->addHours(2);

                $startHour = max($checkIn->hour + $checkIn->minute / 60, $windowStartHour);
                $endHour = min($checkOut->hour + $checkOut->minute / 60, $windowEndHour);
                if ($endHour <= $startHour) {
                    $endHour = min($startHour + 1, $windowEndHour);
                }

                $left = (($startHour - $windowStartHour) / $windowSpan) * 100;
                $width = (($endHour - $startHour) / $windowSpan) * 100;

                $statusLabels = [
                    'active' => 'En cours',
                    'completed' => 'Terminé',
                    'extended' => 'Prolongé',
                ];

                $colors = [
                    'active' => ['bg' => 'bg-emerald-500/15', 'border' => 'border-emerald-500/30', 'text' => 'text-emerald-700'],
                    'completed' => ['bg' => 'bg-blue-500/15', 'border' => 'border-blue-500/30', 'text' => 'text-blue-700'],
                    'extended' => ['bg' => 'bg-indigo-500/15', 'border' => 'border-indigo-500/30', 'text' => 'text-indigo-700'],
                ];
                $color = $colors[$stay->status] ?? $colors['active'];

                $blocks[] = [
                    'client' => $stay->primaryGuest
                        ? $stay->primaryGuest->first_name . ' ' . $stay->primaryGuest->last_name
                        : 'Client',
                    'time' => $statusLabels[$stay->status] ?? $stay->status,
                    'bg' => $color['bg'],
                    'border' => $color['border'],
                    'text' => $color['text'],
                    'left' => round($left, 1) . '%',
                    'width' => round($width, 1) . '%',
                ];
            }

            $planning[] = [
                'room' => 'Chambre ' . $roomNumber,
                'blocks' => $blocks,
            ];
        }

        return view('dashboard', compact('kpis', 'roomStats', 'activities', 'alerts', 'planning'));
    }

    /**
     * Calcule un pourcentage de variation formaté (ex: "+ 12%") entre
     * une valeur actuelle et une valeur de référence.
     */
    private function formatTrend(float $current, float $previous): string
    {
        if ($previous == 0) {
            return $current > 0 ? '+ 100%' : '0%';
        }

        $change = round((($current - $previous) / $previous) * 100);
        $sign = $change >= 0 ? '+' : '-';

        return "{$sign} " . abs($change) . '%';
    }
}