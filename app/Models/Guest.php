<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Guest extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'guests';

    protected $primaryKey = 'id';

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'nationality',
        'address',
        'city',
        'country',
        'is_vip',
        'notes',
    ];

    protected $casts = [
        'is_vip' => 'boolean',
    ];

    /**
     * Relation : guest -> guest_documents
     * Table : guest_documents
     * Clé : guest_id
     * Modèle : GuestDocument
     * Type : hasMany
     */
    public function documents(): HasMany
    {
        return $this->hasMany(GuestDocument::class, 'guest_id');
    }

    /**
     * Relation : guest -> reservations
     * Table : reservations
     * Clé : guest_id
     * Modèle : Reservation
     * Type : hasMany
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'guest_id');
    }

    /**
     * Relation : guest -> invoices
     * Table : invoices
     * Clé : guest_id
     * Modèle : Invoice
     * Type : hasMany
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'guest_id');
    }

    /**
     * Relation : guest -> stays (en tant que client principal)
     * Table : stays
     * Clé : primary_guest_id
     * Modèle : Stay
     * Type : hasMany
     */
    public function primaryStays(): HasMany
    {
        return $this->hasMany(Stay::class, 'primary_guest_id');
    }

    /**
     * Relation : guest -> stays (en tant qu'accompagnant via pivot)
     * Table : stay_guests
     * Clés : guest_id, stay_id
     * Modèle : Stay
     * Type : belongsToMany
     */
    public function stays(): BelongsToMany
    {
        return $this->belongsToMany(Stay::class, 'stay_guests', 'guest_id', 'stay_id');
    }
}