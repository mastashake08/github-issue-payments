<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Issue extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'github_issue_number',
        'github_repo_owner',
        'github_repo_name',
        'title',
        'body',
        'state',
        'bounty_amount_cents',
        'github_user_login',
        'github_url',
        'labels',
        'github_created_at',
        'github_updated_at',
    ];

    protected $casts = [
        'labels' => 'array',
        'bounty_amount_cents' => 'integer',
        'github_created_at' => 'datetime',
        'github_updated_at' => 'datetime',
    ];

    /**
     * Get the user who created the bounty.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the bounty amount in dollars.
     */
    public function getBountyAmountDollarsAttribute(): float
    {
        return $this->bounty_amount_cents / 100;
    }

    /**
     * Get the full repository name.
     */
    public function getRepositoryFullNameAttribute(): string
    {
        return "{$this->github_repo_owner}/{$this->github_repo_name}";
    }

    /**
     * Check if issue has a bounty.
     */
    public function hasBounty(): bool
    {
        return $this->bounty_amount_cents > 0;
    }
}
