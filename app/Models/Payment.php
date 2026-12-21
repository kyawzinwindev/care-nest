<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payment extends Model
{
    use Auditable, SoftDeletes;

    /** Receipts are financial records, so they never go on the public disk. */
    public const RECEIPT_DISK = 'local';

    /** The largest amount the price and payment columns can hold. */
    public const MAX_AMOUNT = 999999.99;

    protected $fillable = [
        'amount',
        'method',
        'status',
        'screenshot',
        'appointment_id',
        'paid_at'
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'paid_at' => 'datetime'
        ];
    }

    public function receiptUrl(): ?string
    {
        return $this->screenshot ? route('payments.receipt', $this) : null;
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }
}
