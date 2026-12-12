<?php

namespace Tests\Support;

use Illuminate\Http\Client\ResponseSequence;
use Illuminate\Support\Facades\Http;

/**
 * Fakes both providers' HTTP APIs. Each call takes the next answer; an int means "fail with this status".
 */
class FakeAi
{
    /**
     * @param  list<array<string, mixed>|int>  $gemini
     * @param  list<array<string, mixed>|int>  $groq
     * @param  list<list<list<float>>|int>  $embeddings  each call's vectors, or a failure status
     */
    public static function answers(array $gemini = [], array $groq = [], array $embeddings = []): void
    {
        $sequence = function (array $answers, callable $wrap): ResponseSequence {
            $sequence = Http::sequence();
            foreach ($answers as $answer) {
                is_int($answer) ? $sequence->pushStatus($answer) : $sequence->push($wrap($answer));
            }

            return $sequence;
        };

        Http::fake([
            '*:batchEmbedContents' => $sequence($embeddings, fn (array $vectors): array => [
                'embeddings' => array_map(fn (array $vector): array => ['values' => $vector], $vectors),
            ]),
            '*:generateContent' => $sequence($gemini, fn (array $answer): array => [
                'candidates' => [['content' => ['parts' => [['text' => json_encode($answer)]]]]],
            ]),
            'api.groq.com/*' => $sequence($groq, fn (array $answer): array => [
                'choices' => [['message' => ['content' => json_encode($answer)]]],
            ]),
        ]);
    }
}
