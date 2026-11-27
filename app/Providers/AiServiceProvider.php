<?php

namespace App\Providers;

use App\Services\AI\Contracts\AiServiceInterface;
use App\Services\AI\FakeAiService;
use App\Services\AI\FastApiAiService;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

/**
 * Mengikat AiServiceInterface ke implementasi sesuai config('ai.driver').
 * Ganti AI_DRIVER di .env (fake | fastapi) lalu `php artisan config:clear`.
 */
class AiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AiServiceInterface::class, function () {
            return match (config('ai.driver')) {
                'fake' => new FakeAiService(delayMs: app()->runningUnitTests() ? 0 : 400),
                'fastapi' => FastApiAiService::fromConfig(),
                default => throw new InvalidArgumentException(
                    'AI_DRIVER tidak dikenal: "'.config('ai.driver').'". Gunakan "fake" atau "fastapi".'
                ),
            };
        });
    }
}
