<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'code',
        'download_token',
        'client',
        'product',
        'price',
        'price_numeric',
        'duration_label',
        'duration_days',
        'unique_code',
        'total_amount',
        'status',
        'payment_status',
        'payment_method',
        'payment_account_bank',
        'payment_account_number',
        'payment_account_holder',
        'paid_at',
        'active_until',
        'payment_reference',
        'payment_proof_path',
        'payment_proof_uploaded_at',
        'ordered_at',
        'notes',
    ];

    protected $casts = [
        'ordered_at' => 'datetime',
        'paid_at' => 'datetime',
        'active_until' => 'datetime',
        'payment_proof_uploaded_at' => 'datetime',
        'price_numeric' => 'integer',
        'duration_days' => 'integer',
        'unique_code' => 'integer',
        'total_amount' => 'integer',
    ];

    public function getTotalAmountFormattedAttribute(): string
    {
        $amount = $this->total_amount > 0 ? $this->total_amount : $this->price_numeric;
        if ($amount <= 0) {
            return $this->price ?: 'Konsultasi';
        }

        return 'Rp ' . number_format($amount, 0, ',', '.');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getFormattedPaidAtAttribute(): ?string
    {
        if (!$this->paid_at) {
            return null;
        }

        return $this->paid_at
            ->timezone('Asia/Jakarta')
            ->locale('id')
            ->translatedFormat('d M Y, H:i');
    }

    public function getFormattedActiveUntilAttribute(): ?string
    {
        if (!$this->active_until) {
            return null;
        }

        return $this->active_until
            ->timezone('Asia/Jakarta')
            ->locale('id')
            ->translatedFormat('d M Y');
    }

    public function getFormattedDateAttribute(): string
    {
        return $this->ordered_at
            ->timezone('Asia/Jakarta')
            ->locale('id')
            ->translatedFormat('d M Y');
    }
}
