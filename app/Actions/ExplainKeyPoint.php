<?php

namespace App\Actions;

use App\Enums\Locale;
use App\Exceptions\AiUnavailable;
use App\Models\Attempt;
use App\Services\Ai\AiClient;
use App\Services\Ai\JsonSchema;
use App\Services\Ai\LabelledChunks;
use App\Services\Ai\PromptLoader;
use App\Services\Ai\Validators\ExplanationValidator;

/**
 * Explains an idea the learner missed in another way, starting from what they wrote.
 */
class ExplainKeyPoint
{
    private const PROMPT_CHARACTERS = 12_000;

    /** Taken in turn. Asked only for "another way", the AI says the same thing in other words. */
    private const APPROACHES = [
        'As a chain of events, one step per sentence: what happens first, what that causes, and what follows. Do not talk about the learner\'s answer.',
        'As a comparison with the learner\'s answer. First say which part of it fits the material. Then say exactly where it and the material part ways, and why that difference matters.',
        'As a tiny dialogue of two or three short questions, each answered right away in one sentence. Each answer leads to the next question, and the last answer is the idea.',
    ];

    public function __construct(
        private readonly AiClient $ai,
        private readonly PromptLoader $prompts,
        private readonly ExplanationValidator $validator,
    ) {}

    /**
     * @param  array{id: string, text: string, quote: string, chunk_id: string, page: int|null}  $keyPoint
     * @param  list<string>  $earlier  explanations the learner has already read
     * @return array{explanation: string, quote: string, chunk_id: string, page: int|null}
     *
     * @throws AiUnavailable
     */
    public function handle(Attempt $attempt, array $keyPoint, array $earlier, Locale $locale): array
    {
        $question = $attempt->question;
        $chunks = new LabelledChunks($question->topic->chunks);

        $prompt = $this->prompts->load('explain_point', 'v1', [
            'question' => trim("{$question->prompt}\n{$question->flawed_statement}"),
            'key_point' => $keyPoint['text'],
            'quote' => $keyPoint['quote'],
            'earlier_explanations' => $earlier === [] ? '(none)' : '- '.implode("\n- ", $earlier),
            'approach' => self::APPROACHES[count($earlier) % count(self::APPROACHES)],
            'language' => $locale->languageName(),
            'passages' => $chunks->toPrompt(self::PROMPT_CHARACTERS),
            'answer' => $attempt->answer,
        ]);

        $schema = JsonSchema::object([
            'explanation' => JsonSchema::string(),
            'quote' => JsonSchema::string(),
            'chunk_ref' => JsonSchema::string(),
        ]);

        return $this->ai->structured(
            $question->topic->material,
            $prompt,
            $schema,
            fn (array $output): array => $this->validator->validate($output, $chunks),
        )->output;
    }
}
