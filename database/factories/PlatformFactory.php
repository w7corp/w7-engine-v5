<?php

namespace Database\Factories;

use App\Models\Platform;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Platform>
 */
class PlatformFactory extends Factory
{
    public function configure(): static
    {
        return $this->afterCreating(function (Platform $platform): void {
            $platform->configuration()->fill(['app_secret' => fake()->uuid()])->save();
        });
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'vendor' => 'wechat',
            'type' => 'miniapp',
            'app_id' => fake()->uuid(),
        ];
    }
}
