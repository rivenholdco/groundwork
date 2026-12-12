<?php

namespace App\Services\Ai\Providers;

use App\Exceptions\ProviderFailed;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

trait SendsJsonRequests
{
    /**
     * Short timeouts matter: a learner is waiting, and the next provider may answer in two seconds.
     *
     * @param  array<string, string>  $headers
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     *
     * @throws ProviderFailed
     */
    private function post(string $url, array $headers, array $body): array
    {
        try {
            $response = Http::withHeaders($headers)->connectTimeout(5)->timeout(20)->post($url, $body);
        } catch (ConnectionException) {
            throw new ProviderFailed("{$this->name()} did not respond in time.");
        }

        if ($response->failed()) {
            throw new ProviderFailed("{$this->name()} returned HTTP {$response->status()}.");
        }

        return (array) $response->json();
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ProviderFailed
     */
    private function decode(string $json): array
    {
        $decoded = json_decode($json, associative: true);

        return is_array($decoded) ? $decoded : throw new ProviderFailed("{$this->name()} did not return JSON.");
    }
}
