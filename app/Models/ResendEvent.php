<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A verified Resend webhook event, kept locally because Resend retains events for 30 days only.
 */
#[Fillable(['resend_event_id', 'type', 'payload', 'processed_at'])]
class ResendEvent extends Model
{
    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }
}
