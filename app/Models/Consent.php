<?php

namespace App\Models;

use App\Enums\ConsentType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;

/**
 * Append-only record of a consent being granted or withdrawn (NDPA 2023).
 */
#[Fillable(['user_id', 'type', 'granted', 'policy_version', 'ip', 'user_agent'])]
class Consent extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'type' => ConsentType::class,
            'granted' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Record a consent decision for a user, capturing the current policy version and request details.
     */
    public static function record(User $user, ConsentType $type, bool $granted, ?Request $request = null): self
    {
        $request ??= request();

        return self::create([
            'user_id' => $user->getKey(),
            'type' => $type,
            'granted' => $granted,
            'policy_version' => (string) config('gspn.policy_version'),
            'ip' => $request?->ip(),
            'user_agent' => mb_substr((string) $request?->userAgent(), 0, 500),
        ]);
    }
}
