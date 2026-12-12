<?php

namespace Tests\Support;

use Illuminate\Support\Facades\Http;

/**
 * Fakes both providers' HTTP APIs. Each call takes the next answer; an int means "fail with this status".
 */
class FakeAi
{
    /**
     * @param  list<array<string, mixed>|int>  $gemini
     * @param  list<array<string, mixed>|int>  $groq
     */
    public static function answers(array $gemini = [], array $groq = []): void
    {
        $sequence = function (array $answers, callable $wrap) {
            $sequence = Http::sequence();
            foreach ($answers as $answer) {
                is_int($answer) ? $sequence->pushStatus($answer) : $sequence->push($wrap((string) json_encode($answer)));
            }

            return $sequence;
        };

        Http::fake([
            'generativelanguage.googleapis.com/*' => $sequence($gemini, fn (string $json): array => [
                'candidates' => [['content' => ['parts' => [['text' => $json]]]]],
            ]),
            'api.groq.com/*' => $sequence($groq, fn (string $json): array => [
                'choices' => [['message' => ['content' => $json]]],
            ]),
        ]);
    }
}
