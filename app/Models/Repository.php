<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Repository extends Model
{
    use HasFactory;

    protected $fillable = [
        'owner_id',
        'name',
        'full_name',
        'github_id',
        'github_repo_owner',
        'github_repo_name',
        'description',
        'html_url',
        'webhook_secret',
        'open_issues_count',
        'is_private',
    ];

    protected $casts = [
        'github_id' => 'integer',
        'open_issues_count' => 'integer',
        'is_private' => 'boolean',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(Issue::class);
    }

    public function webhooks(): HasMany
    {
        return $this->hasMany(GitHubWebhook::class);
    }
}
