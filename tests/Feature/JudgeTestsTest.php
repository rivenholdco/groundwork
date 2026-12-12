<?php

use App\Enums\MaterialStatus;
use App\Livewire\Materials\Ask;
use App\Livewire\Materials\Create;
use App\Livewire\Materials\Practice;
use App\Livewire\Materials\Show;
use App\Models\Material;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\FakeAi;

/**
 * The five checks from the problem statement, done by one new guest on the real sample document.
 * Only the AI's answers are faked.
 */
test('a new guest can do all five judge tests', function () {
    Storage::fake('local');
    $question = fn (string $prompt): array => ['prompt' => $prompt, 'flawed_statement' => 'Crust is never destroyed.', 'key_points' => [
        ['text' => 'The plates move apart.', 'quote' => 'new crust is generated as the plates pull away from each other', 'chunk_ref' => 'C1'],
        ['text' => 'Crust is destroyed elsewhere.', 'quote' => 'crust is destroyed as one plate dives under another', 'chunk_ref' => 'C1'],
    ]];
    $marks = fn (string $status, string $feedback = 'Feedback.'): array => [
        'marks' => [['key_point' => 'K1', 'status' => $status, 'comment' => 'Comment.'], ['key_point' => 'K2', 'status' => $status, 'comment' => 'Comment.']],
        'misconceptions' => [],
        'feedback' => $feedback,
    ];
    FakeAi::answers(
        gemini: [
            ['topics' => [['title' => 'Plate boundaries', 'summary' => 'Where plates meet.', 'chunk_refs' => ['C1']]]],
            $question('Why is new crust made?'), $marks('covered'),
            $question('What if plates stopped?'), $marks('missing'),
            $question('Explain it.'), $marks('missing'),
            $question('Mengapa kerak baru terbentuk?'), $marks('covered', 'Bagus sekali.'),
        ],
        embeddings: [[[-1.0, 0.0], ...array_fill(0, 31, [1.0, 0.0])]],
    );

    // 1 and 2: upload a PDF, see its topics, and answer questions about it.
    $this->post(route('guest.store'));
    Livewire::test(Create::class)
        ->set('pdf', UploadedFile::fake()->createWithContent('plates.pdf', file_get_contents(public_path('samples/plate-tectonics.pdf'))))
        ->call('save')
        ->assertHasNoErrors();
    $material = Material::sole();
    Livewire::test(Show::class, ['material' => $material])->call('findTopics')->assertSee(['Plate boundaries', 'Page 1'])->assertDontSee('Your weak topics');
    expect($material->refresh())->status->toBe(MaterialStatus::Ready)->page_count->toBe(11);

    $practice = Livewire::test(Practice::class, ['material' => $material, 'topic' => $material->topics()->sole()->id]);
    $answer = fn () => $practice->call('nextQuestion')->set('answer', 'This is what I think about it.')->call('mark');
    $answer()->assertSee(['100', 'You got this', 'Page 1']);

    // 3: ask something that is not in the document.
    Livewire::test(Ask::class, ['material' => $material])->set('question', 'What is the capital of France?')->call('ask')
        ->assertSee('This isn\'t covered in your material.');

    // 5: two wrong answers on one topic change the weak topics.
    $answer()->assertSee(['Missing', 'new crust is generated as the plates pull away']);
    $answer();
    Livewire::test(Show::class, ['material' => $material])->assertSeeInOrder(['Your weak topics', 'Plate boundaries', 'Practise my weak topics']);

    // 4: switch the language, and the questions and feedback follow.
    $this->post(route('locale.update'), ['locale' => 'id']);
    $this->get(route('materials.show', $material))->assertSee('Topik lemah Anda');
    Livewire::test(Practice::class, ['material' => $material])
        ->call('nextQuestion')->assertSee('Mengapa kerak baru terbentuk?')
        ->set('answer', 'Karena lempeng saling menjauh.')->call('mark')->assertSee('Bagus sekali.');
});
