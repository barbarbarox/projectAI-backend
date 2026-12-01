<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (
            str_starts_with(env('APP_URL', ''), 'https://') ||
            (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
        ) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        \Illuminate\Support\Facades\View::composer('layouts.app', function ($view) {
            $userId = \Illuminate\Support\Facades\Auth::id();
            $geminiService = app(\App\Services\GeminiService::class);
            $availableModels = $geminiService->getAvailableModels($userId);

            $userConfig = $userId ? \App\Models\UserAiConfig::getActiveForUser($userId) : null;
            $hasUserAiConfig = (bool) ($userConfig && !empty($userConfig->getActiveKey()));

            $defaultModelId = $userConfig ? ($userConfig->selected_model ?? '') : '';
            $defaultModelName = $hasUserAiConfig ? 'Model AI Pribadi' : 'Belum diatur';

            foreach ($availableModels as $m) {
                if ($m['id'] === $defaultModelId) {
                    $defaultModelName = $m['name'];
                    break;
                }
            }

            $view->with(compact('availableModels', 'defaultModelName', 'hasUserAiConfig'));
        });
    }
}
