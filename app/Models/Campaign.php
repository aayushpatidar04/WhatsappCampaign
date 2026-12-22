<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    protected $fillable = [
        'name',
        'description',
        'whatsapp_account_id',
        'campaign_template_id',
        'template_name',
        'language_code',
        'status',
        'total_numbers',
        'sent_count',
        'delivered_count',
        'read_count',
        'failed_count',
        'started_at',
        'completed_at',
        'column_mapping',
        'country_code',
        'common_attachment_path',
        'common_attachment_filename',
        'common_attachment_mime_type',
        'common_attachment_size_bytes',
        'common_attachment_filename_template',
    ];

    protected $casts = [
        'started_at'     => 'datetime',
        'completed_at'   => 'datetime',
        'column_mapping' => 'array',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(WhatsappAccount::class, 'whatsapp_account_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(CampaignTemplate::class, 'campaign_template_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CampaignMessage::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(CampaignFile::class);
    }

    public function pendingMessages(): HasMany
    {
        return $this->messages()->where('status', 'pending');
    }

    public function sentMessages(): HasMany
    {
        return $this->messages()->where('status', 'sent');
    }

    public function deliveredMessages(): HasMany
    {
        return $this->messages()->where('status', 'delivered');
    }

    public function readMessages(): HasMany
    {
        return $this->messages()->where('status', 'read');
    }

    public function failedMessages(): HasMany
    {
        return $this->messages()->where('status', 'failed');
    }

    public function notRegisteredMessages(): HasMany
    {
        return $this->messages()->where('failure_reason', 'NOT_REGISTERED');
    }

    public function healthErrorMessages(): HasMany
    {
        return $this->messages()->where('failure_reason', 'HEALTH_ERROR');
    }

public function blockedMessages(): HasMany
    {
        return $this->hasMany(CampaignMessage::class)->where('failure_reason', 'BLOCKED');
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->whereHas(
            'account',
            fn (Builder $accountQuery) => $accountQuery->where('user_id', $user->id)
        );
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isSuperAdmin() ? $query : $query->forUser($user);
    }
}