<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stay extends Model
{
    use HasFactory;

    protected $table = 'stays';

    protected $primaryKey = 'id';

    // Pas de SoftDeletes : la table `stays` n'a pas de colonne `deleted_at`.

    protected $fillable = [
        'reservation_id',
        'room_id',
        'primary_guest_id',
        'actual_check_in',
        'expected_check_out',
        'actual_check_out',
        'status',
    ];

    protected $casts = [
        'actual_check_in' => 'datetime',
        'expected_check_out' => 'datetime',
        'actual_check_out' => 'datetime',
    ];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'reservation_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function primaryGuest(): BelongsTo
    {
        return $this->belongsTo(Guest::class, 'primary_guest_id');
    }

    public function accompanyingGuests(): BelongsToMany
    {
        return $this->belongsToMany(Guest::class, 'stay_guests', 'stay_id', 'guest_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'stay_id');
    }

    public function orders()
    {
        return $this->hasMany(\App\Models\Order::class, 'stay_id');
    }
}