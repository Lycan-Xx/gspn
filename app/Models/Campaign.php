<?php

namespace App\Models;

use App\Enums\CampaignAudience;
use App\Enums\CampaignStatus;
use App\Enums\CampaignType;
use Database\Factories\CampaignFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An invitation or newsletter written in the admin panel and sent through Resend Broadcasts
 * (spec §6 "campaigns", §7.4 "Campaigns").
 */
#[Fillable([
    'type', 'subject', 'preview_text', 'body_html', 'audience', 'filters', 'resend_segment_id',
    'resend_broadcast_id', 'status', 'scheduled_at', 'recipient_count', 'sent_at', 'error_message',
    'created_by',
])]
class Campaign extends Model
{
    /** @use HasFactory<CampaignFactory> */
    use HasFactory;

    protected $attributes = [
        'type' => 'newsletter',
        'audience' => 'members',
        'status' => 'draft',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'type' => CampaignType::class,
            'audience' => CampaignAudience::class,
            'status' => CampaignStatus::class,
            'filters' => 'array',
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
            'recipient_count' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isEditable(): bool
    {
        return $this->status->isEditable();
    }
}
