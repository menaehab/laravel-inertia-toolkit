<?php

namespace MenaEhab\InertiaToolkit\Concerns;

use Illuminate\Http\Request;

trait SharesInertiaToolkitData
{
    /**
     * Share standard auth permissions, flash messages, locale, and translations with Inertia.
     *
     * @return array<string, mixed>
     */
    protected function toolkitSharedData(Request $request): array
    {
        $user = $request->user();

        return [
            'auth' => [
                'user' => $user,
                'permissions' => $user && method_exists($user, 'getAllPermissions')
                    ? $user->getAllPermissions()->pluck('name')->values()->toArray()
                    : [],
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                'info' => $request->session()->get('info'),
                'warning' => $request->session()->get('warning'),
                'toast' => $request->session()->get('toast'),
            ],
            'locale' => fn (): string => app()->getLocale(),
            'translations' => fn (): array => $this->loadToolkitTranslations(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function loadToolkitTranslations(): array
    {
        $locale = app()->getLocale();
        $translations = [];
        $langPath = lang_path($locale);

        if (is_dir($langPath)) {
            foreach (glob($langPath.'/*.php') ?: [] as $file) {
                $key = basename($file, '.php');
                $translations[$key] = require $file;
            }
        }

        $jsonFile = lang_path("{$locale}.json");
        if (file_exists($jsonFile)) {
            $jsonTranslations = json_decode((string) file_get_contents($jsonFile), true) ?? [];
            $translations = array_merge($translations, $jsonTranslations);
        }

        return $translations;
    }
}
