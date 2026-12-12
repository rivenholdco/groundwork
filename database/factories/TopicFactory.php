<?php

namespace Database\Factories;

use App\Enums\TopicSource;
use App\Models\Material;
use App\Models\Topic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Topic>
 */
class TopicFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'material_id' => Material::factory(),
            'position' => fake()->unique()->numberBetween(1, 10000),
            'title' => fake()->sentence(3),
            'summary' => fake()->sentence(),
            'source' => TopicSource::Ai,
        ];
    }
}
