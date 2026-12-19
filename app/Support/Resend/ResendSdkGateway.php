<?php

namespace App\Support\Resend;

use Resend\Client;
use Resend\Collection;
use Resend\Contact;
use Resend\Exceptions\ErrorException;
use Resend\WebhookSignature;

/**
 * Talks to the Resend API through the official PHP SDK. The client is created lazily so pages
 * and commands work before RESEND_API_KEY is set ("setup mode").
 */
class ResendSdkGateway implements ResendGateway
{
    private ?Client $client = null;

    public function configured(): bool
    {
        return filled(config('services.resend.key'));
    }

    public function sendingEnabled(): bool
    {
        $from = (string) config('mail.from.address');

        return $this->configured()
            && filled($from)
            && ! str_ends_with(mb_strtolower($from), '@example.com');
    }

    public function from(): string
    {
        return sprintf('%s <%s>', config('mail.from.name'), config('mail.from.address'));
    }

    public function replyTo(): ?string
    {
        $inbox = config('gspn.admin_inbox');

        return filled($inbox) ? (string) $inbox : null;
    }

    public function ensureContact(string $email, ?string $firstName = null, ?string $lastName = null): string
    {
        $client = $this->client();
        $names = array_filter(['first_name' => $firstName, 'last_name' => $lastName], fn ($v) => filled($v));

        try {
            $contact = $client->contacts->get($email);

            if ($names !== []) {
                $contact = $client->contacts->update($contact->id, $names);
            }

            return $contact->id;
        } catch (ErrorException $e) {
            if (! $this->isNotFound($e)) {
                throw $e;
            }
        }

        $contact = $client->contacts->create(['email' => $email] + $names);

        return $contact->id;
    }

    public function setContactUnsubscribed(string $contactId, bool $unsubscribed): void
    {
        $this->client()->contacts->update($contactId, ['unsubscribed' => $unsubscribed]);
    }

    public function addToSegment(string $contactId, string $segmentId): void
    {
        try {
            $this->client()->contacts->segments->add($contactId, $segmentId);
        } catch (ErrorException $e) {
            // Already in the segment: nothing to do.
            if (! str_contains(mb_strtolower($e->getMessage()), 'already')) {
                throw $e;
            }
        }
    }

    public function removeFromSegment(string $contactId, string $segmentId): void
    {
        try {
            $this->client()->contacts->segments->remove($contactId, $segmentId);
        } catch (ErrorException $e) {
            // Not in the segment: nothing to remove.
            if (! $this->isNotFound($e)) {
                throw $e;
            }
        }
    }

    public function removeContact(string $contactId): void
    {
        try {
            $this->client()->contacts->remove($contactId);
        } catch (ErrorException $e) {
            if (! $this->isNotFound($e)) {
                throw $e;
            }
        }
    }

    public function segmentContacts(string $segmentId): array
    {
        return $this->contactsFrom(fn (array $options) => $this->client()->contacts->list(['segment_id' => $segmentId] + $options));
    }

    public function listContacts(): array
    {
        return $this->contactsFrom(fn (array $options) => $this->client()->contacts->list($options));
    }

    public function ensureSegment(string $name): string
    {
        foreach ($this->listSegments() as $segment) {
            if ($segment['name'] === $name) {
                return $segment['id'];
            }
        }

        return $this->client()->segments->create(['name' => $name])->id;
    }

    public function createBroadcast(array $parameters): string
    {
        return $this->client()->broadcasts->create($parameters)->id;
    }

    public function verifyWebhook(string $payload, array $headers): void
    {
        $secret = (string) config('gspn.resend.webhook_secret');

        if ($secret === '') {
            throw new \RuntimeException('RESEND_WEBHOOK_SECRET is not configured.');
        }

        WebhookSignature::verify($payload, $headers, $secret);
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function listSegments(): array
    {
        $segments = [];
        $after = null;

        do {
            $options = array_filter(['limit' => 100, 'after' => $after], fn ($v) => $v !== null);
            $page = $this->client()->segments->list($options);
            $count = count($page->data ?? []);

            foreach ($page->data ?? [] as $segment) {
                $segments[] = ['id' => $segment->id, 'name' => $segment->name];
                $after = $segment->id;
            }
        } while ($this->hasMore($page, $count) && $count > 0 && count($segments) < 1000);

        return $segments;
    }

    /**
     * @param  callable(array<string, mixed>): Collection<int, Contact>  $fetch
     * @return list<array{id: string, email: string, unsubscribed: bool}>
     */
    private function contactsFrom(callable $fetch): array
    {
        $contacts = [];
        $after = null;

        do {
            $options = array_filter(['limit' => 100, 'after' => $after], fn ($v) => $v !== null);
            $page = $fetch($options);
            $count = count($page->data ?? []);

            foreach ($page->data ?? [] as $contact) {
                $contacts[] = [
                    'id' => $contact->id,
                    'email' => mb_strtolower($contact->email),
                    'unsubscribed' => (bool) ($contact->unsubscribed ?? false),
                ];
                $after = $contact->id;
            }
        } while ($this->hasMore($page, $count) && $count > 0 && count($contacts) < 5000);

        return $contacts;
    }

    private function hasMore(Collection $page, int $count): bool
    {
        if (array_key_exists('has_more', $page->getAttributes())) {
            return (bool) $page->getAttributes()['has_more'];
        }

        return $count === 100;
    }

    private function isNotFound(ErrorException $e): bool
    {
        return in_array(mb_strtolower((string) $e->getErrorType()), ['not_found', 'missing'], true)
            || $e->getErrorCode() === 404;
    }

    private function client(): Client
    {
        return $this->client ??= \Resend::client((string) config('services.resend.key'));
    }
}
