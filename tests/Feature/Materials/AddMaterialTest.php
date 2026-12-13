<?php

use App\Enums\MaterialStatus;
use App\Livewire\Materials\Create;
use App\Models\Material;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\PdfFactory;

const PARAGRAPH = 'Photosynthesis stores light energy in sugar. Chlorophyll absorbs red and blue light, so leaves look green. '
    .'The light reactions happen in the thylakoid membrane and make ATP and NADPH.';

beforeEach(function () {
    $this->user = User::factory()->guest()->create();
    $this->actingAs($this->user);
    Storage::fake('local');
});

function pdfUpload(string $content, string $name = 'biology-chapter-5.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $content);
}

test('an uploaded PDF becomes passages with the right page numbers', function () {
    $pdf = PdfFactory::make([PARAGRAPH, 'The Calvin cycle uses that ATP and NADPH to build sugar. '.PARAGRAPH]);

    Livewire::test(Create::class)
        ->set('pdf', pdfUpload($pdf))
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('materials.show', Material::sole()));

    $material = Material::sole();
    expect($material->title)->toBe('biology-chapter-5')
        ->and($material->user_id)->toBe($this->user->id)
        ->and($material->page_count)->toBe(2)
        ->and($material->status)->toBe(MaterialStatus::FindingTopics)
        ->and($material->chunks->pluck('page')->all())->toBe([1, 2])
        ->and($material->chunks[1]->content)->toContain('Calvin cycle')
        ->and($material->chunks[1]->reference())->toBe('Page 2');
});

test('a PDF without space characters gets its spaces back', function () {
    Livewire::test(Create::class)
        ->set('pdf', pdfUpload(PdfFactory::makeSlide(PARAGRAPH.' '.PARAGRAPH)))
        ->call('save')
        ->assertHasNoErrors();

    expect(str_replace("\n", ' ', Material::sole()->chunks->sole()->content))->toBe(PARAGRAPH.' '.PARAGRAPH);
});

test('the spaces are not guessed when a PDF does not say how wide its letters are', function () {
    Livewire::test(Create::class)
        ->set('pdf', pdfUpload(PdfFactory::makeSlide(PARAGRAPH.' '.PARAGRAPH, withWidths: false)))
        ->call('save')
        ->assertHasNoErrors();

    expect(Material::sole()->chunks->sole()->content)->toContain('Photosynthesisstoreslightenergy');
});

test('the uploaded file is deleted once its text is read', function () {
    Livewire::test(Create::class)->set('pdf', pdfUpload(PdfFactory::make([PARAGRAPH, PARAGRAPH])))->call('save');

    expect(Storage::disk('local')->allFiles())->toBe([])
        ->and(Storage::disk('tmp-for-tests')->allFiles())->toBe([]);
});

test('pasted text becomes passages without page numbers', function () {
    Livewire::test(Create::class)
        ->set('source', 'text')
        ->set('title', 'Biology notes')
        ->set('text', PARAGRAPH."\n\n".PARAGRAPH)
        ->call('save')
        ->assertHasNoErrors();

    $material = Material::sole();
    expect($material->title)->toBe('Biology notes')
        ->and($material->page_count)->toBeNull()
        ->and($material->chunks->sole()->reference())->toBe('Passage 1');
});

test('a problem with the file is explained on the form and nothing is saved', function (Closure $content, string $message) {
    Livewire::test(Create::class)
        ->set('pdf', pdfUpload($content()))
        ->call('save')
        ->assertHasErrors('pdf')
        ->assertSee($message)
        ->assertNoRedirect();

    expect(Material::count())->toBe(0);
})->with([
    'damaged' => [fn () => '%PDF-1.4 this is not really a PDF', 'could not be read'],
    'no readable text' => [fn () => PdfFactory::make(['', '']), 'not enough text'],
    'too many pages' => [fn () => PdfFactory::make(array_fill(0, 61, PARAGRAPH)), 'has 61 pages'],
]);

test('only PDFs can be uploaded', function () {
    Livewire::test(Create::class)
        ->set('pdf', UploadedFile::fake()->image('photo.png'))
        ->call('save')
        ->assertHasErrors(['pdf' => 'mimes']);
});

test('a file or text is required', function () {
    Livewire::test(Create::class)->call('save')->assertHasErrors('pdf');
    Livewire::test(Create::class)->set('source', 'text')->call('save')->assertHasErrors('text');
    Livewire::test(Create::class)->set('source', 'text')->set('text', 'Too short.')->call('save')
        ->assertHasErrors('text')->assertSee('not enough text');
});
