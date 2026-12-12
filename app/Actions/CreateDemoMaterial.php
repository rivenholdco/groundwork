<?php

namespace App\Actions;

use App\Enums\InputType;
use App\Enums\MarkedBy;
use App\Enums\MaterialStatus;
use App\Enums\SourceType;
use App\Enums\TopicSource;
use App\Models\Chunk;
use App\Models\Material;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Copies the processed sample document, with a few marked answers, into a visitor's account.
 *
 * The file was exported from a real run of this app on public/samples/plate-tectonics.pdf,
 * so the demo opens at once and keeps working when the AI quota is used up.
 */
class CreateDemoMaterial
{
    private const DATA = 'demo/plate-tectonics.json';

    public function __construct(private readonly PlanNextPractice $planNextPractice) {}

    public function handle(User $user): Material
    {
        $demo = File::json(resource_path(self::DATA));

        return DB::transaction(function () use ($user, $demo): Material {
            $material = $user->materials()->create([
                ...$demo['material'],
                'source_type' => SourceType::Pdf,
                'status' => MaterialStatus::Ready,
            ]);

            Chunk::query()->fillAndInsert(array_map(
                fn (array $chunk): array => ['material_id' => $material->id, ...$chunk],
                $demo['chunks'],
            ));
            $chunkIds = $material->chunks()->pluck('id', 'position');

            foreach ($demo['topics'] as $index => $data) {
                $topic = $material->topics()->create([
                    'position' => $index + 1,
                    'title' => $data['title'],
                    'summary' => $data['summary'],
                    'source' => TopicSource::Ai,
                ]);
                $topic->chunks()->attach($chunkIds->only($data['chunks'])->values());

                $this->createQuestions($topic, $user, $data['questions'], $chunkIds);
            }

            return $material;
        });
    }

    /**
     * @param  list<array<string, mixed>>  $questions
     * @param  Collection<int, string>  $chunkIds  keyed by position
     */
    private function createQuestions(Topic $topic, User $user, array $questions, Collection $chunkIds): void
    {
        foreach ($questions as $data) {
            $question = $topic->questions()->create([
                ...$data['question'],
                'key_points' => $this->linkQuotes($data['question']['key_points'], $chunkIds),
            ]);

            if ($data['attempt'] !== null) {
                $question->attempts()->create([
                    ...$data['attempt'],
                    'misconceptions' => $this->linkQuotes($data['attempt']['misconceptions'], $chunkIds),
                    'user_id' => $user->id,
                    'input_type' => InputType::Text,
                    'marked_by' => MarkedBy::Ai,
                ]);

                // As if answered yesterday, so the visitor returns on the day some topics are due.
                $this->planNextPractice->handle($topic, $data['attempt']['score'], now()->subHours(25));
            }
        }
    }

    /**
     * The file refers to passages by position, because every copy has its own ids.
     *
     * @param  list<array<string, mixed>>  $quotes
     * @param  Collection<int, string>  $chunkIds
     * @return list<array<string, mixed>>
     */
    private function linkQuotes(array $quotes, Collection $chunkIds): array
    {
        return array_map(function (array $quote) use ($chunkIds): array {
            $quote['chunk_id'] = $chunkIds[$quote['chunk']];
            unset($quote['chunk']);

            return $quote;
        }, $quotes);
    }
}
