<?php

use App\Enums\InputType;
use App\Livewire\Materials\Practice;
use App\Models\Attempt;
use App\Models\Chunk;
use App\Models\Material;
use App\Models\Question;
use App\Models\Topic;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $topic = Topic::factory()->for(Material::factory())->create();
    $chunk = Chunk::factory()->for($topic->material)->create();
    Question::factory()->for($topic)->create(['locale' => 'id', 'key_points' => [
        ['id' => 'K1', 'text' => 'Light splits water.', 'quote' => $chunk->content, 'chunk_id' => $chunk->id, 'page' => 1],
    ]]);
    app()->setLocale('id');
    $this->actingAs($topic->material->user);
    $this->practice = Livewire::test(Practice::class, ['material' => $topic->material, 'topic' => $topic->id])->call('nextQuestion');

    $this->speak = fn (string $mimeType = 'audio/webm', int $kilobytes = 300) => $this->practice
        ->set('recording', UploadedFile::fake()->create('answer', $kilobytes, $mimeType))
        ->call('transcribe');
    $this->storedFiles = fn (): array => Storage::disk('tmp-for-tests')->allFiles();
    $this->whisperHears = fn (string $text) => Http::fake(['*/audio/transcriptions' => Http::response(['text' => $text])]);
});

test('a spoken answer lands in the answer box, and the recording is deleted', function () {
    ($this->whisperHears)(' Cahaya memecah air di daun.');
    $this->practice->set('answer', 'Menurut saya:');

    ($this->speak)()
        ->assertHasNoErrors()
        ->assertSet('answer', 'Menurut saya: Cahaya memecah air di daun.')
        ->assertSet('recording', null);

    expect(($this->storedFiles)())->toBe([]);
    Http::assertSent(fn (Request $request): bool => $request->isMultipart()
        && str_contains($request->body(), 'filename="answer.webm"')
        && str_contains($request->body(), 'whisper-large-v3-turbo')
        && preg_match('/name="language".*?\bid\b/s', $request->body()) === 1);
});

test('the learner can correct the transcript before it is marked', function () {
    Http::fake([
        '*/audio/transcriptions' => Http::response(['text' => 'Cahaya memecah udara di daun.']),
        '*:generateContent' => Http::response(['candidates' => [['content' => ['parts' => [['text' => json_encode([
            'marks' => [['key_point' => 'K1', 'status' => 'covered', 'comment' => 'Tepat.']], 'misconceptions' => [], 'feedback' => 'Bagus.',
        ])]]]]]]),
    ]);

    ($this->speak)()->set('answer', 'Cahaya memecah air di daun.')->call('mark')->assertSee('Bagus.');

    expect(Attempt::sole())->input_type->toBe(InputType::Voice)->answer->toBe('Cahaya memecah air di daun.');
});

test('silence is not taken for an answer', function () {
    ($this->whisperHears)('Terima kasih.');

    ($this->speak)()->assertHasErrors('recording')->assertSet('answer', '')->assertSet('spoken', false);
});

test('if Whisper is down, the learner keeps what they typed and can go on typing', function () {
    Http::fake(['*/audio/transcriptions' => Http::response(status: 503)]);
    $this->practice->set('answer', 'Cahaya memecah');

    ($this->speak)()->assertHasErrors('recording')->assertSet('answer', 'Cahaya memecah')->assertSet('recording', null);
    expect(($this->storedFiles)())->toBe([]);
});

test('anything but a short recording is refused and deleted', function (string $mimeType, int $kilobytes) {
    Http::fake();

    ($this->speak)($mimeType, $kilobytes)->assertHasErrors('recording');

    expect(($this->storedFiles)())->toBe([]);
    Http::assertNothingSent();
})->with(['not audio' => ['application/pdf', 10], 'too large' => ['audio/webm', 2049]]);

test('speaking counts towards the AI limit', function () {
    Http::fake();
    config(['groundwork.ai_actions_per_minute' => 1]);

    ($this->speak)()->assertHasErrors('recording');
    Http::assertNothingSent();
});
