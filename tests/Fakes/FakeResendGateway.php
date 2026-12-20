<?php

namespace Tests\Fakes;

use App\Support\Resend\ResendGateway;

/**
 * In-memory Resend stand-in. Tests can swap it into the container through ResendGateway.
 */
class FakeResendGateway implements ResendGateway
{
    public bool $configured = true;

    public bool $sendingEnabled = true;

    /** @var array<string, array{id: string, email: string, first_name: ?string, last_name: ?string, unsubscribed: bool}> */
    public array $contacts = [];

    /** @var array<string, list<string>> segment id => contact ids */
    public array $segments = [];

    /** @var array<string, string> segment name => id */
    public array $segmentsByName = [];

    /** @var list<array<string, mixed>> */
    public array $broadcasts = [];

    /** @var list<string> */
    public array $removedContacts = [];

    /** @var list<string> */
    public array $verifiedPayloads = [];

    public bool $failBroadcasts = false;

    public bool $failContacts = false;

    public int $contactAttempts = 0;

    private int $nextContact = 1;

    private int $nextSegment = 1;

    public function __construct()
    {
        $this->segments = [
            'seg_invitees' => [],
            'seg_members' => [],
            'seg_filtered' => [],
        ];
    }

    public function configured(): bool
    {
        return $this->configured;
    }

    public function sendingEnabled(): bool
    {
        return $this->configured && $this->sendingEnabled;
    }

    public function from(): string
    {
        return 'Network <hello@example.org>';
    }

    public function replyTo(): ?string
    {
        return 'inbox@example.org';
    }

    public function ensureContact(string $email, ?string $firstName = null, ?string $lastName = null): string
    {
        $this->contactAttempts++;

        if ($this->failContacts) {
            throw new \RuntimeException('The API key cannot manage contacts.');
        }

        $email = mb_strtolower(trim($email));

        foreach ($this->contacts as &$contact) {
            if ($contact['email'] === $email) {
                $contact['first_name'] = $firstName ?? $contact['first_name'];
                $contact['last_name'] = $lastName ?? $contact['last_name'];

                return $contact['id'];
            }
        }
        unset($contact);

        $id = 'contact_'.$this->nextContact++;
        $this->contacts[$id] = [
            'id' => $id,
            'email' => $email,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'unsubscribed' => false,
        ];

        return $id;
    }

    public function setContactUnsubscribed(string $contactId, bool $unsubscribed): void
    {
        if (isset($this->contacts[$contactId])) {
            $this->contacts[$contactId]['unsubscribed'] = $unsubscribed;
        }
    }

    public function addToSegment(string $contactId, string $segmentId): void
    {
        $members = $this->segments[$segmentId] ?? [];
        if (! in_array($contactId, $members, true)) {
            $this->segments[$segmentId] = [...$members, $contactId];
        }
    }

    public function removeFromSegment(string $contactId, string $segmentId): void
    {
        $this->segments[$segmentId] = array_values(array_filter(
            $this->segments[$segmentId] ?? [],
            fn (string $id) => $id !== $contactId,
        ));
    }

    public function removeContact(string $contactId): void
    {
        unset($this->contacts[$contactId]);
        foreach ($this->segments as $segmentId => $members) {
            $this->segments[$segmentId] = array_values(array_filter($members, fn (string $id) => $id !== $contactId));
        }
        $this->removedContacts[] = $contactId;
    }

    public function segmentContacts(string $segmentId): array
    {
        return array_values(array_map(
            fn ($contact) => ['id' => $contact['id'], 'email' => $contact['email'], 'unsubscribed' => $contact['unsubscribed']],
            array_filter($this->contacts, fn ($contact) => in_array($contact['id'], $this->segments[$segmentId] ?? [], true)),
        ));
    }

    public function listContacts(): array
    {
        return array_values(array_map(
            fn ($contact) => ['id' => $contact['id'], 'email' => $contact['email'], 'unsubscribed' => $contact['unsubscribed']],
            $this->contacts,
        ));
    }

    public function ensureSegment(string $name): string
    {
        if (! isset($this->segmentsByName[$name])) {
            $id = 'seg_'.$this->nextSegment++;
            $this->segmentsByName[$name] = $id;
            $this->segments[$id] = [];
        }

        return $this->segmentsByName[$name];
    }

    public function createBroadcast(array $parameters): string
    {
        if ($this->failBroadcasts) {
            throw new \RuntimeException('Resend is down for maintenance.');
        }

        $this->broadcasts[] = $parameters;

        return 'broadcast_'.count($this->broadcasts);
    }

    public function verifyWebhook(string $payload, array $headers): void
    {
        if (($headers['svix-signature'] ?? null) !== 'valid') {
            throw new \RuntimeException('Invalid signature.');
        }
        $this->verifiedPayloads[] = $payload;
    }

    public function idForEmail(string $email): ?string
    {
        foreach ($this->contacts as $id => $contact) {
            if ($contact['email'] === mb_strtolower($email)) {
                return $id;
            }
        }

        return null;
    }
}
