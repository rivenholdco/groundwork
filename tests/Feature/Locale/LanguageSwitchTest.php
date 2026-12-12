<?php

use App\Enums\Locale;
use App\Livewire\Materials\Practice;
use App\Models\Attempt;
use App\Models\Material;
use App\Models\Question;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

test('visitors start in their browser\'s language and can switch', function () {
    $this->get(route('home'), ['Accept-Language' => 'id-ID,id;q=0.9,en;q=0.8'])->assertSee('Coba sekarang');
    $this->get(route('home'), ['Accept-Language' => 'fr-FR'])->assertSee('Try it now');

    $this->from(route('home'))->post(route('locale.update'), ['locale' => 'id'])->assertRedirect(route('home'));
    $this->get(route('home'))->assertSee('Coba sekarang')->assertSee('lang="id"', false);
});

test('a new guest keeps the language of the landing page', function () {
    $this->post(route('locale.update'), ['locale' => 'id']);
    $this->post(route('guest.store'));

    expect(User::sole()->locale)->toBe(Locale::Indonesian);
    $this->get(route('materials.index'))->assertSee('Materi saya');
});

test('the choice is saved for learners, but not for the shared demo account', function () {
    $learner = User::factory()->create();
    $this->actingAs($learner)->post(route('locale.update'), ['locale' => 'id']);
    expect($learner->refresh()->locale)->toBe(Locale::Indonesian);

    $demo = User::factory()->create()->forceFill(['is_demo' => true]);
    $demo->save();
    $this->actingAs($demo)->post(route('locale.update'), ['locale' => 'id']);
    expect($demo->refresh()->locale)->toBe(Locale::English);
    $this->get(route('materials.index'))->assertSee('Materi saya');
});

test('unknown languages are refused', function () {
    $this->post(route('locale.update'), ['locale' => 'xx'])->assertSessionHasErrors('locale');
});

test('after switching, the next question is in the new language', function () {
    $topic = Topic::factory()->for(Material::factory())->create();
    Question::factory()->for($topic)->create(['locale' => Locale::English, 'prompt' => 'Why is it green?']);
    Question::factory()->for($topic)->create(['locale' => Locale::Indonesian, 'prompt' => 'Mengapa warnanya hijau?']);
    $this->actingAs($topic->material->user);

    $practise = fn () => Livewire::test(Practice::class, ['material' => $topic->material, 'topic' => $topic->id])->call('nextQuestion');
    $practise()->assertSee('Why is it green?');

    app()->setLocale('id');
    $practise()->assertSee(['Mengapa warnanya hijau?', 'Nilai jawaban saya'])->assertDontSee('Why is it green?');
    expect(Attempt::count())->toBe(0);
});

test('every text in the app has an Indonesian translation', function () {
    $translations = File::json(lang_path('id.json'));
    $used = collect([...File::allFiles(app_path()), ...File::allFiles(resource_path('views'))])
        ->flatMap(function (SplFileInfo $file): array {
            preg_match_all("/(?:__|trans_choice)\('((?:[^'\\\\]|\\\\.)*)'/", File::get($file->getPathname()), $matches);

            return array_map(stripslashes(...), $matches[1]);
        })
        ->unique();

    expect($used->diff(array_keys($translations))->values()->all())->toBe([])
        ->and(array_values(array_diff(array_keys($translations), $used->all())))->toBe([]);
});
