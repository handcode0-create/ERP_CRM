<?php

namespace App\Http\Livewire;

use App\Models\Room;
use App\Models\RoomType;
use App\Models\RoomPrice;
use Livewire\Component;
use Livewire\WithPagination;

class RoomManager extends Component
{
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    // Filtres
    public $search = '';
    public $statusFilter = 'all';

    // Modale "Voir"
    public $showViewModal = false;
    public $viewRoomId = null;

    // Modale "Modifier"
    public $showEditModal = false;
    public $editRoomId = null;
    public $editRoomTypeId = '';
    public $editRoomNumber = '';
    public $editFloor = '';
    public $editStatus = 'available';
    public $editIsActive = true;

    // Modale "Ajouter"
    public $showAddModal = false;
    public $addRoomTypeId = '';
    public $addRoomNumber = '';
    public $addFloor = '';
    public $addStatus = 'available';
    public $addIsActive = true;

    protected $statusLabels = [
        'available' => 'Disponible',
        'occupied' => 'Occupée',
        'cleaning' => 'Nettoyage',
        'maintenance' => 'Maintenance',
        'out_of_service' => 'Hors service',
    ];

    protected $validStatuses = ['available', 'occupied', 'cleaning', 'maintenance', 'out_of_service'];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function setStatusFilter($status)
    {
        $this->statusFilter = $status;
        $this->resetPage();
    }

    // ------------------------------------------------------------
    // VOIR
    // ------------------------------------------------------------
    public function openViewModal($roomId)
    {
        $this->viewRoomId = $roomId;
        $this->showViewModal = true;
    }

    public function closeViewModal()
    {
        $this->showViewModal = false;
        $this->viewRoomId = null;
    }

    // ------------------------------------------------------------
    // MODIFIER
    // ------------------------------------------------------------
    public function openEditModal($roomId)
    {
        $room = Room::findOrFail($roomId);

        $this->editRoomId = $room->id;
        $this->editRoomTypeId = $room->room_type_id;
        $this->editRoomNumber = $room->room_number;
        $this->editFloor = $room->floor;
        $this->editStatus = $room->status;
        $this->editIsActive = (bool) $room->is_active;

        $this->showEditModal = true;
    }

    public function closeEditModal()
    {
        $this->showEditModal = false;
        $this->reset(['editRoomId', 'editRoomTypeId', 'editRoomNumber', 'editFloor', 'editStatus', 'editIsActive']);
    }

    public function updateRoom()
    {
        $this->validate([
            'editRoomTypeId' => ['required', 'exists:room_types,id'],
            'editRoomNumber' => ['required', 'string', 'max:20', 'unique:rooms,room_number,' . $this->editRoomId],
            'editFloor' => ['required', 'integer'],
            'editStatus' => ['required', 'in:available,occupied,cleaning,maintenance,out_of_service'],
            'editIsActive' => ['boolean'],
        ], [], [
            'editRoomTypeId' => 'type de chambre',
            'editRoomNumber' => 'numéro de chambre',
            'editFloor' => 'étage',
            'editStatus' => 'statut',
        ]);

        $room = Room::findOrFail($this->editRoomId);
        $room->update([
            'room_type_id' => $this->editRoomTypeId,
            'room_number' => $this->editRoomNumber,
            'floor' => $this->editFloor,
            'status' => $this->editStatus,
            'is_active' => $this->editIsActive,
        ]);

        session()->flash('message', 'Chambre ' . $room->room_number . ' mise à jour avec succès.');

        $this->closeEditModal();
    }

    // ------------------------------------------------------------
    // AJOUTER
    // ------------------------------------------------------------
    public function openAddModal()
    {
        $this->reset(['addRoomTypeId', 'addRoomNumber', 'addFloor', 'addStatus', 'addIsActive']);
        $this->addStatus = 'available';
        $this->addIsActive = true;
        $this->showAddModal = true;
    }

    public function closeAddModal()
    {
        $this->showAddModal = false;
    }

    public function storeRoom()
    {
        $this->validate([
            'addRoomTypeId' => ['required', 'exists:room_types,id'],
            'addRoomNumber' => ['required', 'string', 'max:20', 'unique:rooms,room_number'],
            'addFloor' => ['required', 'integer'],
            'addStatus' => ['required', 'in:available,occupied,cleaning,maintenance,out_of_service'],
            'addIsActive' => ['boolean'],
        ], [], [
            'addRoomTypeId' => 'type de chambre',
            'addRoomNumber' => 'numéro de chambre',
            'addFloor' => 'étage',
            'addStatus' => 'statut',
        ]);

        Room::create([
            'room_type_id' => $this->addRoomTypeId,
            'room_number' => $this->addRoomNumber,
            'floor' => $this->addFloor,
            'status' => $this->addStatus,
            'is_active' => $this->addIsActive,
        ]);

        session()->flash('message', 'Chambre ' . $this->addRoomNumber . ' ajoutée avec succès.');

        $this->closeAddModal();
    }

    // ------------------------------------------------------------
    // CHANGEMENT DE STATUT RAPIDE (menu ⋮ sur la carte)
    // ------------------------------------------------------------
    public function quickStatus($roomId, $status)
    {
        if (!in_array($status, $this->validStatuses, true)) {
            return;
        }

        $room = Room::findOrFail($roomId);
        $room->update(['status' => $status]);

        session()->flash('message', 'Statut de la chambre ' . $room->room_number . ' mis à jour.');
    }

    // ------------------------------------------------------------
    // PRIX EFFECTIF (tarification saisonnière si applicable, sinon base_price)
    // ------------------------------------------------------------
    public function getEffectivePrice($roomTypeId, $basePrice)
    {
        $today = now()->toDateString();

        $seasonal = RoomPrice::where('room_type_id', $roomTypeId)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->orderByDesc('start_date')
            ->first();

        if ($seasonal) {
            return ['price' => $seasonal->price, 'season' => $seasonal->season_name];
        }

        return ['price' => $basePrice, 'season' => null];
    }

    // ------------------------------------------------------------
    // IMAGE DE LA CHAMBRE
    // ------------------------------------------------------------
    public function getRoomImagePath(Room $room)
    {
        $extensions = ['jpg', 'jpeg', 'png', 'webp'];

        // 1. Image spécifique à cette chambre
        foreach ($extensions as $ext) {
            $relative = 'images/rooms/' . $room->room_number . '.' . $ext;
            if (file_exists(public_path($relative))) {
                return asset($relative);
            }
        }

        // 2. Image par défaut du type de chambre
        $code = $room->roomType->code ?? null;
        if ($code) {
            foreach ($extensions as $ext) {
                $relative = 'images/rooms/' . $code . '.' . $ext;
                if (file_exists(public_path($relative))) {
                    return asset($relative);
                }
            }
        }

        return null;
    }

    public function render()
    {
        $today = now()->toDateString();

        // Requête SQL d'existence pour réservation active
        $rawActiveReservationSql = 'EXISTS (
            SELECT 1
            FROM reservation_items
            INNER JOIN reservations ON reservations.id = reservation_items.reservation_id
            WHERE reservation_items.room_id = rooms.id
              AND reservations.check_in_date <= ?
              AND reservations.check_out_date > ?
              AND reservations.status != ?
              AND reservations.deleted_at IS NULL
        )';

        $query = Room::with('roomType')
            ->select('rooms.*')
            ->selectRaw($rawActiveReservationSql . ' as has_active_reservation', [$today, $today, 'cancelled']);

        if ($this->search !== '') {
            $search = $this->search;
            $query->where(function ($q) use ($search) {
                $q->where('room_number', 'like', '%' . $search . '%')
                  ->orWhereHas('roomType', function ($rq) use ($search) {
                      $rq->where('name', 'like', '%' . $search . '%')
                         ->orWhere('code', 'like', '%' . $search . '%');
                  });
            });
        }

        if ($this->statusFilter !== 'all') {
            if ($this->statusFilter === 'occupied') {
                $query->where(function ($q) use ($rawActiveReservationSql, $today) {
                    $q->where('rooms.status', 'occupied')
                      ->orWhereRaw($rawActiveReservationSql, [$today, $today, 'cancelled']);
                });
            } else {
                $query->where('rooms.status', $this->statusFilter)
                      ->whereRaw('NOT ' . $rawActiveReservationSql, [$today, $today, 'cancelled']);
            }
        }

        $rooms = $query->orderBy('room_number')->paginate(12);

        $roomTypes = RoomType::orderBy('name')->get();

        // Statistiques KPI optimisées (sans doublons)
        $stats = [
            'total' => Room::count(),
            'available' => Room::where('status', 'available')
                ->whereRaw('NOT ' . $rawActiveReservationSql, [$today, $today, 'cancelled'])
                ->count(),
            'occupied' => Room::where(function ($q) use ($rawActiveReservationSql, $today) {
                $q->where('status', 'occupied')
                  ->orWhereRaw($rawActiveReservationSql, [$today, $today, 'cancelled']);
            })->count(),
            'cleaning' => Room::where('status', 'cleaning')
                ->whereRaw('NOT ' . $rawActiveReservationSql, [$today, $today, 'cancelled'])
                ->count(),
            'maintenance' => Room::where('status', 'maintenance')
                ->whereRaw('NOT ' . $rawActiveReservationSql, [$today, $today, 'cancelled'])
                ->count(),
        ];

        $viewRoom = $this->viewRoomId
            ? Room::with('roomType')
                ->select('rooms.*')
                ->selectRaw($rawActiveReservationSql . ' as has_active_reservation', [$today, $today, 'cancelled'])
                ->find($this->viewRoomId)
            : null;

        return view('livewire.room-manager', [
            'rooms' => $rooms,
            'roomTypes' => $roomTypes,
            'stats' => $stats,
            'statusLabels' => $this->statusLabels,
            'viewRoom' => $viewRoom,
        ]);
    }
}