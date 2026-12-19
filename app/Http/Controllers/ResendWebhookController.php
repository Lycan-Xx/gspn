<?php

namespace App\Http\Controllers;

use App\Models\ResendEvent;
use App\Support\Outreach\ResendEventProcessor;
use App\Support\Resend\ResendGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Receives Resend webhook events (spec §6 "Outreach"): verifies the Svix signature, stores
 * each event once and applies it. A processing error returns 500 so Resend retries later.
 */
class ResendWebhookController extends Controller
{
    public function __invoke(Request $request, ResendGateway $resend, ResendEventProcessor $processor): JsonResponse
    {
        $payload = $request->getContent();
        $headers = [];
        foreach ($request->headers->all() as $name => $values) {
            $headers[mb_strtolower($name)] = is_array($values) ? (string) ($values[0] ?? '') : (string) $values;
        }

        try {
            $resend->verifyWebhook($payload, $headers);
        } catch (Throwable $e) {
            Log::warning('Resend webhook signature rejected', ['reason' => $e->getMessage()]);

            return response()->json(['message' => 'Invalid signature.'], 400);
        }

        $decoded = json_decode($payload, true);
        if (! is_array($decoded) || ! is_string($decoded['type'] ?? null)) {
            return response()->json(['message' => 'Invalid payload.'], 400);
        }

        $eventId = $headers['svix-id'] ?? '';
        if ($eventId === '') {
            $eventId = hash('sha256', $payload);
        }

        $event = ResendEvent::firstOrCreate(
            ['resend_event_id' => $eventId],
            ['type' => $decoded['type'], 'payload' => $decoded],
        );

        if (! $event->wasRecentlyCreated && $event->processed_at !== null) {
            return response()->json(['received' => true]);
        }

        try {
            $processor->process($event->type, $decoded);
            $event->forceFill(['processed_at' => now()])->save();
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'Could not process the event.'], 500);
        }

        return response()->json(['received' => true]);
    }
}
