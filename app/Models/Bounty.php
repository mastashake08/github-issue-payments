<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bounty extends Model
{
    protected $fillable = [
        'issue_id',
        'creator_id',
        'amount_cents',
        'service_fee_cents',
        'status',
        'stripe_payment_intent_id',
        'stripe_checkout_session_id',
        'claimed_by',
        'claimed_at',
        'completed_at',
    ];

    protected $casts = [
        'amount_cents' => 'integer',
        'service_fee_cents' => 'integer',
        'claimed_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function claimedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimed_by');
    }

    public function getTotalAmountCentsAttribute(): int
    {
        return $this->amount_cents + $this->service_fee_cents;
    }

    public function getAmountDollarsAttribute(): string
    {
        return number_format($this->amount_cents / 100, 2);
    }

    public function getTotalAmountDollarsAttribute(): string
    {
        return number_format($this->total_amount_cents / 100, 2);
    }

    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    public function scopeClaimed($query)
    {
        return $query->where('status', 'claimed');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }
}
