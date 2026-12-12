<?php

namespace Database\Factories;

use App\Enums\Locale;
use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\Topic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'topic_id' => Topic::factory(),
            'locale' => Locale::English,
            'type' => QuestionType::Why,
            'difficulty' => 2,
            'prompt' => fake()->sentence(),
            'key_points' => [],
        ];
    }
}
