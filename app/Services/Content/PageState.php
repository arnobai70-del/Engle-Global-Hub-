<?php

namespace App\Services\Content;

use App\Services\SettingService;
use Throwable;

/**
 * What a public page shows besides its text: which sections, in which order, and which
 * photos and button links replace the built-in ones. Empty means "as built". The Blade
 * directives @pageblock, @pageblocks, @pageimage and @pagelink ask here.
 *
 * A staff preview puts a draft on top for the current request only.
 */
class PageState
{
    public const GROUP = 'pages';

    /** @var array<string, array<string, mixed>>|null */
    private ?array $published = null;

    /** @var array{page: string, keys: list<string>, payload: array<string, mixed>}|null */
    private ?array $preview = null;

    /** @var list<string> */
    private array $open = [];

    /** @var array<string, array<string, string>> */
    private array $blocks = [];

    public function __construct(private SettingService $settings) {}

    /** @return array<string, mixed> */
    public function layout(string $page): array
    {
        if ($this->preview !== null && $this->preview['page'] === $page) {
            return $this->preview['payload'];
        }
        try {
            $this->published ??= $this->settings->group(self::GROUP);
        } catch (Throwable) {
            return [];
        }
        $layout = $this->published[$page] ?? [];

        return is_array($layout) ? $layout : [];
    }

    public function forget(): void
    {
        $this->published = null;
        $this->preview = null;
    }

    /**
     * @param  list<string>  $keys  every text of the page, so that a text reset in the draft shows its default
     * @param  array<string, mixed>  $payload
     */
    public function preview(string $page, array $keys, array $payload): void
    {
        $this->preview = ['page' => $page, 'keys' => $keys, 'payload' => $payload];
    }

    public function isPreview(): bool
    {
        return $this->preview !== null;
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    public function previewTexts(string $locale, array $overrides): array
    {
        if ($this->preview === null) {
            return $overrides;
        }

        return array_merge(array_diff_key($overrides, array_flip($this->preview['keys'])), $this->preview['payload']['texts'][$locale] ?? []);
    }

    public function start(string $name): void
    {
        $this->open[] = $name;
        ob_start();
    }

    public function stop(): void
    {
        [$page, $block] = $this->split((string) array_pop($this->open));
        $this->blocks[$page][$block] = (string) ob_get_clean();
    }

    public function render(string $page): string
    {
        $blocks = $this->blocks[$page] ?? [];
        unset($this->blocks[$page]);
        $layout = $this->layout($page);

        return implode('', array_diff_key(self::arrange($blocks, $layout['order'] ?? []), array_flip($layout['hidden'] ?? [])));
    }

    /**
     * Sections in the order that staff saved. A section that is newer than the saved order
     * keeps its built-in place: right after the section that comes before it.
     *
     * @template T
     *
     * @param  array<string, T>  $blocks  in the built-in order
     * @param  list<string>  $order
     * @return array<string, T>
     */
    public static function arrange(array $blocks, array $order): array
    {
        $keys = array_values(array_intersect($order, array_keys($blocks)));
        if ($keys === []) {
            return $blocks;
        }
        $before = null;
        foreach (array_keys($blocks) as $key) {
            if (! in_array($key, $keys, true)) {
                array_splice($keys, $before === null ? 0 : (int) array_search($before, $keys, true) + 1, 0, [$key]);
            }
            $before = $key;
        }

        return array_replace(array_flip($keys), $blocks);
    }

    public function shows(string $name): bool
    {
        [$page, $block] = $this->split($name);

        return ! in_array($block, $this->layout($page)['hidden'] ?? [], true);
    }

    /**
     * The full address of a photo from {@see PagePhotos}, safe inside a style attribute.
     * The small one is for phones and tiles; "x-mobile" is a separate phone version of "x".
     */
    public function image(string $name, bool $small = false): string
    {
        if ($small && $this->hasOwnImage($name.'-mobile')) {
            return $this->image($name.'-mobile', false);
        }
        $path = $this->ownImage($name);
        if ($path !== null) {
            return PagePhotos::uploadedUrl($path, $small);
        }
        $default = PagePhotos::find(...$this->split($name))['default'] ?? '';

        return PagePhotos::address(asset($small ? PagePhotos::small($default) : $default));
    }

    /** True when staff chose another photo than the built-in one. */
    public function hasOwnImage(string $name): bool
    {
        return $this->ownImage($name) !== null;
    }

    /** What the photo shows. The built-in description never describes a photo that staff chose. */
    public function alt(string $name): string
    {
        [$page, $image] = $this->split($name);
        $alts = $this->layout($page)['alts'][$image] ?? [];
        $alt = $alts[app()->getLocale()] ?? $alts['en'] ?? '';
        if ($alt !== '' || $this->hasOwnImage($name)) {
            return $alt;
        }
        $default = PagePhotos::find($page, $image)['alt'] ?? '';

        return $default === '' ? '' : __($default);
    }

    /** An extra of the page that staff can switch off, for example the flying plane. */
    public function isOn(string $name): bool
    {
        [$page, $option] = $this->split($name);

        return ! in_array($option, $this->layout($page)['off'] ?? [], true);
    }

    private function ownImage(string $name): ?string
    {
        [$page, $image] = $this->split($name);
        $path = $this->layout($page)['images'][$image] ?? null;

        return is_string($path) && $path !== '' ? $path : null;
    }

    public function link(string $name, string $default): string
    {
        [$page, $link] = $this->split($name);
        $url = $this->layout($page)['links'][$link] ?? null;

        return is_string($url) && self::isSafeLink($url) ? $url : $default;
    }

    /** A place on this website (#part or /page) or an https address. */
    public static function isSafeLink(string $url): bool
    {
        return preg_match('~^(#[\w-]+|/(?![/\\\\])[^\s"\'<>\\\\]*|https://[^\s"\'<>\\\\]+)$~i', $url) === 1;
    }

    /** @return array{0: string, 1: string} */
    private function split(string $name): array
    {
        return array_pad(explode('.', $name, 2), 2, '');
    }
}
