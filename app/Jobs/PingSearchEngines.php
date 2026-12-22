<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Tells IndexNow search engines that website addresses changed (went live, moved or went offline), so they look
 * again soon instead of on their next crawl. Does nothing until INDEXNOW_KEY is set.
 */
class PingSearchEngines implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 600];

    /**
     * @param  list<string>  $urls  full addresses on the website app's host
     */
    public function __construct(public array $urls) {}

    /**
     * @param  list<string>  $urls
     */
    public static function dispatchFor(array $urls): void
    {
        $urls = array_values(array_unique(array_filter($urls)));
        if ($urls !== [] && filled(config('services.indexnow.key'))) {
            self::dispatch($urls)->afterCommit();
        }
    }

    public function handle(): void
    {
        $key = (string) config('services.indexnow.key');
        $host = parse_url($this->urls[0], PHP_URL_HOST);
        if ($key === '' || ! is_string($host) || in_array($host, ['localhost', '127.0.0.1'], true)) {
            return;
        }
        $scheme = parse_url($this->urls[0], PHP_URL_SCHEME) ?: 'https';

        $response = Http::timeout(10)->acceptJson()->post((string) config('services.indexnow.endpoint'), [
            'host' => $host,
            'key' => $key,
            'keyLocation' => "{$scheme}://{$host}/indexnow-key.txt",
            'urlList' => $this->urls,
        ]);

        // 200/202: taken. 4xx: a setup problem that retrying will not fix.
        if ($response->clientError()) {
            Log::warning('IndexNow refused the ping', ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 300)]);

            return;
        }
        $response->throw();
    }
}
