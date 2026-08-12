<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservationDeposit extends Model
{
    use HasFactory;

    protected $table = 'reservation_deposits';

    protected $primaryKey = 'id';

    protected $fillable = [
        'reservation_id',
        'payment_type_id',
        'amount',
        'transaction_reference',
        'received_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'received_at' => 'datetime',
    ];

    /**
     * Relation : deposit -> reservation
     */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'reservation_id');
    }

    /**
     * Relation : deposit -> payment_type
     */
    public function paymentType(): BelongsTo
    {
        return $this->belongsTo(PaymentType::class, 'payment_type_id');
    }
}