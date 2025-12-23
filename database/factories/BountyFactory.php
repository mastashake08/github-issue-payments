<?php

namespace Database\Factories;

use App\Models\Issue;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Bounty>
 */
class BountyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'issue_id' => Issue::factory(),
            'creator_id' => User::factory(),
            'amount_cents' => fake()->numberBetween(1000, 100000), // $10 to $1000
            'service_fee_cents' => 100, // Always $1.00
            'status' => 'open',
            'stripe_payment_intent_id' => null,
            'stripe_checkout_session_id' => null,
            'claimed_by' => null,
            'claimed_at' => null,
            'completed_at' => null,
        ];
    }

    public function claimed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'claimed',
            'claimed_by' => User::factory(),
            'claimed_at' => now(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'claimed_by' => User::factory(),
            'claimed_at' => now()->subDays(7),
            'completed_at' => now(),
        ]);
    }
}
