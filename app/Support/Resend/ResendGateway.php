<?php

namespace App\Support\Resend;

/**
 * The subset of the Resend API this app uses. Bound to the SDK implementation in production;
 * tests swap in a fake through the container.
 */
interface ResendGateway
{
    /** Whether an API key is configured, so contacts and segments can be managed. */
    public function configured(): bool;

    /** Whether broadcasts can be sent: an API key and a real (non-placeholder) from address. */
    public function sendingEnabled(): bool;

    /** The From header used for broadcasts, e.g. "Network <hello@example.org>". */
    public function from(): string;

    public function replyTo(): ?string;

    /** Creates the contact if missing, updates names when given, and returns the Resend contact id. */
    public function ensureContact(string $email, ?string $firstName = null, ?string $lastName = null): string;

    public function setContactUnsubscribed(string $contactId, bool $unsubscribed): void;

    public function addToSegment(string $contactId, string $segmentId): void;

    public function removeFromSegment(string $contactId, string $segmentId): void;

    /** Deletes the contact in Resend (member deletion request). Missing contacts are ignored. */
    public function removeContact(string $contactId): void;

    /**
     * @return list<array{id: string, email: string}>
     */
    public function segmentContacts(string $segmentId): array;

    /**
     * @return list<array{id: string, email: string, unsubscribed: bool}>
     */
    public function listContacts(): array;

    /** Finds the segment by name or creates it, returning the segment id. */
    public function ensureSegment(string $name): string;

    /**
     * @param  array<string, mixed>  $parameters
     * @return string The Resend broadcast id.
     */
    public function createBroadcast(array $parameters): string;

    /**
     * Verifies Resend's Svix signature. Throws when the payload is not authentic.
     *
     * @param  array<string, string>  $headers
     */
    public function verifyWebhook(string $payload, array $headers): void;
}
