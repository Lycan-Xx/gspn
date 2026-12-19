<?php

namespace Database\Factories;

use App\Enums\ContactStatus;
use App\Models\Contact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contact>
 */
class ContactFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'source' => 'diaspora-list.csv',
            'status' => ContactStatus::Imported,
        ];
    }

    public function registered(?int $userId = null): static
    {
        return $this->state(fn () => [
            'status' => ContactStatus::Registered,
            'user_id' => $userId,
            'registered_at' => now(),
        ]);
    }

    public function unsubscribed(): static
    {
        return $this->state(fn () => [
            'status' => ContactStatus::Unsubscribed,
            'unsubscribed_at' => now(),
        ]);
    }
}
