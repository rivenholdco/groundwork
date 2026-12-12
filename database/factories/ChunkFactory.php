<?php

namespace Database\Factories;

use App\Models\Chunk;
use App\Models\Material;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Chunk>
 */
class ChunkFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'material_id' => Material::factory(),
            'position' => fake()->unique()->numberBetween(1, 10000),
            'page' => 1,
            'content' => fake()->paragraph(),
        ];
    }
}
