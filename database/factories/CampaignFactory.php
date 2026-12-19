<?php

namespace Database\Factories;

use App\Enums\CampaignAudience;
use App\Enums\CampaignStatus;
use App\Enums\CampaignType;
use App\Models\Campaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Campaign>
 */
class CampaignFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => CampaignType::Newsletter,
            'subject' => fake()->sentence(5),
            'preview_text' => fake()->sentence(8),
            'body_html' => '<p>'.fake()->paragraph().'</p>',
            'audience' => CampaignAudience::Members,
            'status' => CampaignStatus::Draft,
        ];
    }

    public function invitation(): static
    {
        return $this->state(fn () => [
            'type' => CampaignType::Invitation,
            'audience' => CampaignAudience::Invitees,
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function filtered(array $filters): static
    {
        return $this->state(fn () => [
            'type' => CampaignType::Newsletter,
            'audience' => CampaignAudience::Filtered,
            'filters' => $filters,
        ]);
    }
}
