<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Repository>
 */
class RepositoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->words(2, true);
        $owner = fake()->userName();
        
        return [
            'owner_id' => User::factory(),
            'name' => $name,
            'full_name' => $owner . '/' . $name,
            'github_id' => fake()->unique()->randomNumber(8),
            'github_repo_owner' => $owner,
            'github_repo_name' => $name,
            'description' => fake()->sentence(),
            'html_url' => 'https://github.com/' . $owner . '/' . $name,
            'webhook_secret' => fake()->sha256(),
            'open_issues_count' => fake()->numberBetween(0, 50),
        ];
    }
}
