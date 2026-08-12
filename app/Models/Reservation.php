<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Reservation extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'reservations';

    protected $primaryKey = 'id';

    protected $fillable = [
        'code',
        'guest_id',
        'created_by',
        'check_in_date',
        'check_out_date',
        'status',
        'total_amount',
        'deposit_amount',
        'notes',
    ];

    protected $casts = [
        'check_in_date' => 'date',
        'check_out_date' => 'date',
        'total_amount' => 'decimal:2',
        'deposit_amount' => 'decimal:2',
    ];

    /**
     * Relation : reservation -> guest[cite: 11]
     */
    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class, 'guest_id');
    }

    /**
     * Relation : reservation -> user (créateur)[cite: 11]
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relation : reservation -> items (chambres réservées)[cite: 11]
     */
    public function items(): HasMany
    {
        return $this->hasMany(ReservationItem::class, 'reservation_id');
    }

    /**
     * Relation : reservation -> deposits (acomptes versés)[cite: 11]
     */
    public function deposits(): HasMany
    {
        return $this->hasMany(ReservationDeposit::class, 'reservation_id');
    }

    /**
     * Relation : reservation -> stay (séjour effectif associé)[cite: 11]
     */
    public function stay(): HasOne
    {
        return $this->hasOne(Stay::class, 'reservation_id');
    }

    /**
     * AJOUT : Relation directe vers la chambre principale (via les items de réservation)
     */
    public function room(): HasOneThrough
    {
        return $this->hasOneThrough(
            Room::class,
            ReservationItem::class,
            'reservation_id', // Clé étrangère sur reservation_items
            'id',             // Clé primaire sur rooms
            'id',             // Clé locale sur reservations
            'room_id'         // Clé étrangère sur reservation_items vers rooms
        );
    }

    /**
     * AJOUT (Optionnel) : Si une réservation peut concerner plusieurs chambres
     */
    public function rooms(): BelongsToMany
    {
        return $this->belongsToMany(Room::class, 'reservation_items', 'reservation_id', 'room_id');
    }
}