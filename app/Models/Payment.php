<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public const METHOD_LABELS = [
        'cash'     => 'Tunai',
        'transfer' => 'Transfer',
    ];

    public const STATUS_LABELS = [
        'pending'   => 'Menunggu Konfirmasi',
        'confirmed' => 'Dikonfirmasi',
        'rejected'  => 'Ditolak',
    ];

    public const STATUS_BADGES = [
        'pending'   => 'bg-warning text-dark',
        'confirmed' => 'bg-success',
        'rejected'  => 'bg-danger',
    ];

    protected $fillable = [
        'order_id',
        'payment_method',
        'amount',
        'payment_date',
        'payment_status',
        'proof_of_payment',
        'confirmed_by',
        'confirmed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'date',
        'confirmed_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function getMethodLabelAttribute(): string
    {
        return self::METHOD_LABELS[$this->payment_method] ?? $this->payment_method;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->payment_status] ?? $this->payment_status;
    }

    public function getStatusBadgeAttribute(): string
    {
        return self::STATUS_BADGES[$this->payment_status] ?? 'bg-secondary';
    }
}
