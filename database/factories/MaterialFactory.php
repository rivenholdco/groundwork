<?php

namespace Database\Factories;

use App\Enums\MaterialStatus;
use App\Enums\SourceType;
use App\Models\Material;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Material>
 */
class MaterialFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'source_type' => SourceType::Pdf,
            'page_count' => 3,
            'char_count' => 3000,
            'status' => MaterialStatus::Ready,
        ];
    }
}
