<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Records administrative actions in the activity log (spec §8). Never put personal data in
 * the description or properties: use ids, statuses and counts.
 */
final class AdminLog
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public static function record(string $event, string $description, ?Model $subject = null, array $properties = []): void
    {
        $logger = activity('admin')
            ->event($event)
            ->causedBy(Auth::user())
            ->withProperties($properties);

        if ($subject) {
            $logger->performedOn($subject);
        }

        $logger->log($description);
    }
}
