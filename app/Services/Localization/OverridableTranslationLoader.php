<?php

namespace App\Services\Localization;

use App\Models\TranslationOverride;
use App\Services\Content\PageState;
use Illuminate\Contracts\Translation\Loader;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;

/**
 * Wraps the file loader so JSON translations edited in the admin panel take
 * precedence over lang/*.json, without anyone editing files on the server.
 */
class OverridableTranslationLoader implements Loader
{
    public function __construct(private Loader $files) {}

    /**
     * @return array<string, string>
     */
    public function load($locale, $group, $namespace = null)
    {
        $lines = $this->files->load($locale, $group, $namespace);

        if ($group !== '*' || $namespace !== '*') {
            return $lines;
        }

        return array_merge($lines, app(PageState::class)->previewTexts($locale, self::overrides($locale)));
    }

    public function addNamespace($namespace, $hint)
    {
        $this->files->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path)
    {
        $this->files->addJsonPath($path);
    }

    public function namespaces()
    {
        return $this->files->namespaces();
    }

    /**
     * @return array<string, string>
     */
    public static function overrides(string $locale): array
    {
        try {
            return Cache::rememberForever(self::cacheKey($locale), fn (): array => TranslationOverride::query()
                ->where('locale', $locale)
                ->pluck('value', 'source')
                ->all());
        } catch (QueryException) {
            return [];
        }
    }

    /**
     * The built-in lines of lang/<locale>.json. English has no file: its text is the key itself.
     *
     * @return array<string, string>
     */
    public static function fileLines(string $locale): array
    {
        $path = lang_path($locale.'.json');
        $lines = is_file($path) ? json_decode((string) file_get_contents($path), true) : [];

        return is_array($lines) ? $lines : [];
    }

    public static function forget(string $locale): void
    {
        Cache::forget(self::cacheKey($locale));
    }

    private static function cacheKey(string $locale): string
    {
        return 'translation_overrides.'.$locale;
    }
}
