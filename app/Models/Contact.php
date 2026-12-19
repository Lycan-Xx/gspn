<?php

namespace App\Models;

use App\Enums\ContactStatus;
use Database\Factories\ContactFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One known email address: an imported invitee or a registered member (spec §6 "Outreach").
 */
#[Fillable([
    'email', 'first_name', 'last_name', 'source', 'status', 'user_id', 'resend_contact_id',
    'invited_at', 'registered_at', 'unsubscribed_at',
])]
class Contact extends Model
{
    /** @use HasFactory<ContactFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'imported',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'status' => ContactStatus::class,
            'invited_at' => 'datetime',
            'registered_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Contact $contact) {
            $contact->email = static::normalizeEmail($contact->email);
            $contact->first_name = static::cleanName($contact->first_name);
            $contact->last_name = static::cleanName($contact->last_name);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function normalizeEmail(?string $email): ?string
    {
        $email = mb_strtolower(trim((string) $email));

        return $email === '' ? null : $email;
    }

    private static function cleanName(?string $name): ?string
    {
        $name = trim((string) $name);

        return $name === '' ? null : $name;
    }

    public function isSuppressed(): bool
    {
        return in_array($this->status, ContactStatus::suppressed(), true);
    }

    public function displayName(): ?string
    {
        return trim(($this->first_name ?? '').' '.($this->last_name ?? '')) ?: null;
    }
}
