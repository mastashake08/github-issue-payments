<?php

namespace Database\Factories;

use App\Models\Issue;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Issue>
 */
class IssueFactory extends Factory
{
    protected $model = Issue::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'repository_id' => null, // Can be set explicitly or via relationship
            'github_issue_number' => (string) fake()->numberBetween(1, 9999),
            'github_repo_owner' => fake()->userName(),
            'github_repo_name' => fake()->slug(2),
            'title' => fake()->sentence(),
            'body' => fake()->paragraphs(3, true),
            'state' => 'open',
            'bounty_amount_cents' => fake()->numberBetween(5000, 100000), // $50 to $1000
            'github_user_login' => fake()->userName(),
            'github_url' => fake()->url(),
            'labels' => fake()->randomElements(['bug', 'enhancement', 'documentation', 'good first issue'], fake()->numberBetween(0, 3)),
            'github_created_at' => fake()->dateTimeBetween('-1 month', 'now'),
            'github_updated_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ];
    }

    /**
     * Indicate that the issue has no bounty.
     */
    public function withoutBounty(): static
    {
        return $this->state(fn (array $attributes) => [
            'bounty_amount_cents' => 0,
        ]);
    }

    /**
     * Indicate that the issue is closed.
     */
    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'state' => 'closed',
        ]);
    }
}
