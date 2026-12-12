<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Ai\AiClient;
use App\Services\Ai\Providers\GeminiEmbedder;
use App\Services\Ai\Providers\GeminiProvider;
use App\Services\Ai\Providers\GroqProvider;
use App\Services\Ai\Providers\GroqTranscriber;
use App\Services\Ai\Providers\LlmProvider;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AiClient::class, fn (): AiClient => new AiClient($this->llmProviders()));

        $this->app->singleton(GeminiEmbedder::class, fn (): GeminiEmbedder => new GeminiEmbedder(
            (string) config('services.gemini.key'),
            config()->string('services.gemini.embedding_model'),
        ));

        $this->app->singleton(GroqTranscriber::class, fn (): GroqTranscriber => new GroqTranscriber(
            (string) config('services.groq.key'),
            config()->string('services.groq.whisper_model'),
        ));
    }

    /**
     * Gemini answers first and Groq is the fallback. A provider without a key is left out.
     *
     * @return list<LlmProvider>
     */
    private function llmProviders(): array
    {
        $providers = [];

        if (filled($key = config('services.gemini.key'))) {
            $providers[] = new GeminiProvider($key, config()->string('services.gemini.model'));
        }

        if (filled($key = config('services.groq.key'))) {
            $providers[] = new GroqProvider($key, config()->string('services.groq.model'));
        }

        return $providers;
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAccess();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Model::shouldBeStrict(! app()->isProduction());

        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    protected function configureAccess(): void
    {
        Gate::define('manage-account', fn (User $user): bool => $user->hasCredentials());

        RateLimiter::for('start-session', fn (Request $request): Limit => Limit::perMinute(10)->by($request->ip()));
    }
}
