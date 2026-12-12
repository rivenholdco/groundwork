<?php

namespace App\Services\Ai\Validators;

use App\Exceptions\InvalidAiOutput;
use App\Services\Ai\LabelledChunks;

class TopicsValidator
{
    public const MAX_TOPICS = 12;

    public function __construct(private readonly SchemaValidator $schema) {}

    /**
     * Drops references to passages that don't exist, then topics left without any passage.
     *
     * @param  array<string, mixed>  $output
     * @return non-empty-list<array{title: string, summary: string, chunk_ids: non-empty-list<string>}>
     *
     * @throws InvalidAiOutput
     */
    public function validate(array $output, LabelledChunks $chunks): array
    {
        $this->schema->check($output, [
            'topics' => ['required', 'array', 'list', 'max:'.self::MAX_TOPICS],
            'topics.*.title' => ['required', 'string', 'max:80'],
            'topics.*.summary' => ['required', 'string', 'max:400'],
            'topics.*.chunk_refs' => ['present', 'array'],
            'topics.*.chunk_refs.*' => ['string'],
        ]);

        $topics = [];

        foreach ($output['topics'] as $topic) {
            $ids = [];

            foreach ($topic['chunk_refs'] as $label) {
                $chunk = $chunks->find($label);

                if ($chunk !== null) {
                    $ids[$chunk->id] = $chunk->id;
                }
            }

            if ($ids !== []) {
                $topics[] = ['title' => $topic['title'], 'summary' => $topic['summary'], 'chunk_ids' => array_values($ids)];
            }
        }

        return $topics !== []
            ? $topics
            : throw new InvalidAiOutput(['No topic refers to a passage from the material. Use the labels exactly as given, such as C1.']);
    }
}
