<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentType extends Model
{
    use HasFactory;

    protected $table = 'payment_types';

    protected $primaryKey = 'id';

    protected $fillable = [
        'code',
        'label',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Relation : payment_type -> reservationDeposits
     */
    public function reservationDeposits(): HasMany
    {
        return $this->hasMany(ReservationDeposit::class, 'payment_type_id');
    }
}