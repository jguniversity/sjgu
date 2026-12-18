<?php

namespace App\Helpers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ViewTracker
{
    public static function track(
        $model,
        Request $request,
        int $minutes = 30,
        array $methods = ['GET']
    ): bool {

        // Periksa HTTP method
        if (!in_array($request->method(), $methods, true)) {
            return false;
        }

        $userAgent = strtolower($request->userAgent() ?? '');

        // Daftar bot dan crawler
        $botPatterns = [
            'bot',
            'crawler',
            'spider',
            'slurp',
            'curl',
            'wget',
            'python',
            'scrapy',
            'headless',
            'phantomjs',
            'selenium',
            'playwright',
            'puppeteer',
            'gptbot',
            'chatgpt-user',
            'oai-searchbot',
            'claudebot',
            'claude-web',
            'anthropic-ai',
            'perplexitybot',
            'google-extended',
            'bytespider',
            'ccbot',
            'amazonbot',
            'facebookexternalhit',
            'twitterbot',
            'linkedinbot',
        ];

        // Filter bot
        foreach ($botPatterns as $pattern) {
            if (Str::contains($userAgent, $pattern)) {
                return false;
            }
        }

        // Fingerprint pengunjung
        $fingerprint = hash_hmac(
            'sha256',
            $request->ip() . '|' . $userAgent,
            config('app.key')
        );

        // Cache unik berdasarkan model dan ID
        $cacheKey = 'view_tracker:' .
            get_class($model) . ':' .
            $model->getKey() . ':' .
            $fingerprint;

        // Cegah penghitungan berulang
        if (!Cache::add($cacheKey, true, $minutes * 60)) {
            return false;
        }

        // Tambahkan views
        $model->increment('views');

        return true;
    }
}
