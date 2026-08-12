<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservationItem extends Model
{
    use HasFactory;

    /**
     * La table associée au modèle.
     *
     * @var string
     */
    protected $table = 'reservation_items';

    /**
     * Les attributs assignables en masse.
     * Corresponde exactement aux colonnes de la table MySQL.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'reservation_id',
        'room_id',
        'unit_price',
        'nights',
        'subtotal',
    ];

    /**
     * Les typages d'attributs.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'unit_price' => 'integer',
        'nights' => 'integer',
        'subtotal' => 'integer',
    ];

    /**
     * Relation : Un élément de réservation appartient à une réservation.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'reservation_id');
    }

    /**
     * Relation : Un élément de réservation concerne une chambre.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }
}