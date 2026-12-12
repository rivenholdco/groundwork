<?php

use App\Enums\CoverageDecision;
use App\Models\AiRun;
use App\Models\Attempt;
use App\Models\Chunk;
use App\Models\Material;
use App\Models\Question;
use App\Models\Topic;
use Illuminate\Support\Facades\DB;

test('deleting a material removes everything made from it', function () {
    $material = Material::factory()->create();
    $chunk = Chunk::factory()->for($material)->create();
    $topic = Topic::factory()->for($material)->create();
    $topic->chunks()->attach($chunk);
    $run = AiRun::create([
        'material_id' => $material->id, 'prompt_name' => 'find_topics', 'prompt_version' => 'v1',
        'provider' => 'gemini', 'model' => 'test', 'input_hash' => str_repeat('a', 64),
        'output' => ['topics' => []], 'valid' => true, 'latency_ms' => 10,
    ]);
    $question = Question::factory()->for($topic)->create(['ai_run_id' => $run->id]);
    Attempt::factory()->for($question)->create(['user_id' => $material->user_id]);
    $material->tutorQuestions()->create([
        'user_id' => $material->user_id, 'question' => 'Why?', 'covered' => false,
        'quotes' => [], 'decided_by' => CoverageDecision::Retrieval,
    ]);

    $material->delete();

    foreach (['chunks', 'topics', 'chunk_topic', 'questions', 'attempts', 'tutor_questions', 'ai_runs'] as $table) {
        expect(DB::table($table)->count())->toBe(0, "{$table} still has rows");
    }
});
