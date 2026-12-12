<?php

namespace App\Actions;

use App\Enums\InputType;
use App\Enums\KeyPointStatus;
use App\Enums\Locale;
use App\Enums\MarkedBy;
use App\Exceptions\AiUnavailable;
use App\Models\Attempt;
use App\Models\Question;
use App\Models\User;
use App\Services\Ai\AiClient;
use App\Services\Ai\JsonSchema;
use App\Services\Ai\LabelledChunks;
use App\Services\Ai\PromptLoader;
use App\Services\Ai\Validators\MarksValidator;
use App\Services\Rules\ScoreCalculator;
use Illuminate\Support\Facades\DB;

/**
 * Marks an answer point by point. The AI labels the key points; code turns the labels into a score.
 */
class MarkAnswer
{
    private const PROMPT_CHARACTERS = 12_000;

    public function __construct(
        private readonly AiClient $ai,
        private readonly PromptLoader $prompts,
        private readonly MarksValidator $validator,
        private readonly ScoreCalculator $score,
        private readonly PlanNextPractice $planNextPractice,
    ) {}

    /**
     * @throws AiUnavailable the caller then offers self-marking
     */
    public function withAi(Question $question, User $user, string $answer, InputType $inputType, Locale $locale): Attempt
    {
        $chunks = new LabelledChunks($question->topic->chunks);

        $prompt = $this->prompts->load('mark_answer', 'v1', [
            'type' => $question->type->value,
            'question' => trim("{$question->prompt}\n{$question->flawed_statement}"),
            'key_points' => $this->describeKeyPoints($question),
            'passages' => $chunks->toPrompt(self::PROMPT_CHARACTERS),
            'answer' => $answer,
            'language' => $locale->languageName(),
        ]);

        $schema = JsonSchema::object([
            'marks' => JsonSchema::listOf(JsonSchema::object([
                'key_point' => JsonSchema::oneOf(array_column($question->key_points, 'id')),
                'status' => JsonSchema::oneOf(array_column(KeyPointStatus::cases(), 'value')),
                'comment' => JsonSchema::string(),
            ])),
            'misconceptions' => JsonSchema::listOf(JsonSchema::object([
                'claim' => JsonSchema::string(),
                'correction' => JsonSchema::string(),
                'quote' => JsonSchema::string(),
                'chunk_ref' => JsonSchema::string(),
            ])),
            'feedback' => JsonSchema::string(),
        ]);

        $marked = $this->ai->structured(
            $question->topic->material,
            $prompt,
            $schema,
            fn (array $output): array => $this->validator->validate($output, $question, $chunks),
        )->output;

        return $this->record($question, $user, $answer, $inputType, MarkedBy::Ai, $marked);
    }

    /**
     * The fallback when the AI is down: the learner compares their answer with the key points.
     *
     * @param  array<string, KeyPointStatus>  $statuses  keyed by key point id
     */
    public function bySelf(Question $question, User $user, string $answer, InputType $inputType, array $statuses): Attempt
    {
        $marks = array_map(fn (array $point): array => [
            'key_point_id' => $point['id'],
            'status' => $statuses[$point['id']]->value,
            'comment' => null,
        ], $question->key_points);

        return $this->record($question, $user, $answer, $inputType, MarkedBy::Learner, [
            'marks' => $marks,
            'misconceptions' => [],
            'feedback' => null,
        ]);
    }

    /**
     * @param  array{marks: list<array{key_point_id: string, status: string, comment: string|null}>, misconceptions: list<array<string, mixed>>, feedback: string|null}  $marked
     */
    private function record(Question $question, User $user, string $answer, InputType $inputType, MarkedBy $markedBy, array $marked): Attempt
    {
        $statuses = array_map(fn (array $mark): KeyPointStatus => KeyPointStatus::from($mark['status']), $marked['marks']);

        return DB::transaction(function () use ($question, $user, $answer, $inputType, $markedBy, $marked, $statuses): Attempt {
            $attempt = $question->attempts()->create([
                ...$marked,
                'user_id' => $user->id,
                'answer' => $answer,
                'input_type' => $inputType,
                'marked_by' => $markedBy,
                'score' => $this->score->calculate($statuses, $marked['misconceptions'] !== []),
            ]);

            $this->planNextPractice->handle($question->topic, $attempt->score, now());

            return $attempt;
        });
    }

    private function describeKeyPoints(Question $question): string
    {
        return implode("\n", array_map(
            fn (array $point): string => "{$point['id']}: {$point['text']} (material: \"{$point['quote']}\")",
            $question->key_points,
        ));
    }
}
