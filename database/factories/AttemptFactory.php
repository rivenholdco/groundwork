<?php

namespace Database\Factories;

use App\Enums\InputType;
use App\Enums\MarkedBy;
use App\Models\Attempt;
use App\Models\Question;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attempt>
 */
class AttemptFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'question_id' => Question::factory(),
            'user_id' => User::factory(),
            'answer' => fake()->sentence(),
            'input_type' => InputType::Text,
            'marks' => [],
            'misconceptions' => [],
            'score' => 50,
            'marked_by' => MarkedBy::Ai,
        ];
    }
}
