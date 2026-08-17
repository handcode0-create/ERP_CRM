<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Room;
use App\Models\Reservation;
use App\Models\Guest;

class PlanningController extends Controller
{
    /**
     * Affiche le planning hôtelier connecté à la base de données.
     */
    public function index(Request $request)
    {
        // Période d'affichage
        $period = (int) $request->get('period', 7);
        if (!in_array($period, [1, 7, 14, 30])) {
            $period = 7;
        }

        // Date de référence
        $startDate = $request->filled('start_date') 
            ? Carbon::parse($request->get('start_date')) 
            : Carbon::today();

        $dates = [];
        for ($i = 0; $i < $period; $i++) {
            $dates[] = $startDate->copy()->addDays($i);
        }

        $endDate = $startDate->copy()->addDays($period - 1);

        // Chargement des chambres (avec leur type)
        $rooms = Room::with('roomType')->orderBy('room_number')->get();

        // Récupérer UNIQUEMENT les réservations actives qui chevauchent la fenêtre d'affichage
        $reservations = Reservation::with(['guest', 'items.room.roomType'])
            ->where('check_in_date', '<=', $endDate->format('Y-m-d'))
            ->where('check_out_date', '>', $startDate->format('Y-m-d'))
            ->whereNotIn('status', ['cancelled'])
            ->get();

        // Structuration des données pour un accès ultra-rapide dans la vue Blade
        $gridData = [];
        foreach ($reservations as $reservation) {
            foreach ($reservation->items as $item) {
                if ($item->room_id) {
                    $gridData[$item->room_id][] = $reservation;
                }
            }
        }

        $targetDate = $startDate->format('Y-m-d');
        
        $totalRooms = $rooms->count();
        $availableRooms = 0;
        $occupiedRooms = 0;
        $cleaningRooms = $rooms->where('status', 'cleaning')->count();
        $maintenanceRooms = $rooms->whereIn('status', ['maintenance', 'out_of_service'])->count();

        // Calcul dynamique des statistiques pour la date ciblée
        foreach ($rooms as $room) {
            $isOccupiedToday = false;
            if (isset($gridData[$room->id])) {
                foreach ($gridData[$room->id] as $res) {
                    if ($res->check_in_date <= $targetDate && $res->check_out_date > $targetDate) {
                        $isOccupiedToday = true;
                        break;
                    }
                }
            }
            
            if ($isOccupiedToday) {
                $occupiedRooms++;
            } else if ($room->status === 'available') {
                $availableRooms++;
            }
        }

        // Arrivées et départs réels de la BDD pour la date ciblée
        $arrivals = Reservation::with(['guest', 'items.room'])
            ->where('check_in_date', $targetDate)
            ->whereNotIn('status', ['cancelled'])
            ->get();

        $departures = Reservation::with(['guest', 'items.room'])
            ->where('check_out_date', $targetDate)
            ->whereNotIn('status', ['cancelled'])
            ->get();

        return view('admin.planning.index', compact(
            'period',
            'startDate',
            'endDate',
            'dates',
            'rooms',
            'gridData',
            'totalRooms',
            'availableRooms',
            'occupiedRooms',
            'cleaningRooms',
            'maintenanceRooms',
            'arrivals',
            'departures',
            'targetDate'
        ));
    }
}