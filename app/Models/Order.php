<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUS_LABELS = [
        'pending'   => 'Menunggu Konfirmasi',
        'received'  => 'Diterima',
        'washing'   => 'Sedang Dicuci',
        'ironing'   => 'Sedang Disetrika',
        'ready'     => 'Siap Diambil',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    public const STATUS_BADGES = [
        'pending'   => 'bg-secondary',
        'received'  => 'bg-info text-dark',
        'washing'   => 'bg-primary',
        'ironing'   => 'bg-warning text-dark',
        'ready'     => 'bg-success',
        'completed' => 'bg-dark',
        'cancelled' => 'bg-danger',
    ];

    public const PAYMENT_LABELS = [
        'unpaid'  => 'Belum Dibayar',
        'pending' => 'Menunggu Konfirmasi',
        'paid'    => 'Lunas',
    ];

    public const PAYMENT_BADGES = [
        'unpaid'  => 'bg-danger',
        'pending' => 'bg-warning text-dark',
        'paid'    => 'bg-success',
    ];

    protected $fillable = [
        'invoice_number',
        'user_id',
        'order_date',
        'estimated_completion',
        'total_price',
        'payment_status',
        'order_status',
        'notes',
    ];

    protected $casts = [
        'order_date' => 'date',
        'estimated_completion' => 'date',
        'total_price' => 'decimal:2',
    ];

    /* ---------- Relasi ---------- */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(OrderDetail::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    /* ---------- Scope ---------- */

    // Dipakai di semua query pelanggan agar tidak bisa melihat pesanan orang lain.
    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    /* ---------- Accessor ---------- */

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->order_status] ?? $this->order_status;
    }

    public function getStatusBadgeAttribute(): string
    {
        return self::STATUS_BADGES[$this->order_status] ?? 'bg-secondary';
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return self::PAYMENT_LABELS[$this->payment_status] ?? $this->payment_status;
    }

    public function getPaymentBadgeAttribute(): string
    {
        return self::PAYMENT_BADGES[$this->payment_status] ?? 'bg-secondary';
    }

    // Total pembayaran yang sudah dikonfirmasi admin.
    public function getPaidAmountAttribute(): float
    {
        return (float) $this->payments()->where('payment_status', 'confirmed')->sum('amount');
    }

    public function getRemainingAmountAttribute(): float
    {
        return max(0, (float) $this->total_price - $this->paid_amount);
    }

    /* ---------- Logika Status Pembayaran ---------- */

    // Aturan: ada pembayaran pending -> pending; terbayar penuh -> paid; selain itu unpaid.
    public function refreshPaymentStatus(): void
    {
        $payments = $this->payments()->get();

        $paid = (float) $payments->where('payment_status', 'confirmed')->sum('amount');
        $hasPending = $payments->where('payment_status', 'pending')->isNotEmpty();

        if ($hasPending) {
            $status = 'pending';
        } elseif ((float) $this->total_price > 0 && $paid >= (float) $this->total_price) {
            $status = 'paid';
        } else {
            $status = 'unpaid';
        }

        $this->update(['payment_status' => $status]);
    }
}
