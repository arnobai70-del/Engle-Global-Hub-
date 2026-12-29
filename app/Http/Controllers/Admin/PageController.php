<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PageRevision;
use App\Services\Content\FormPhoto;
use App\Services\Content\PageCatalog;
use App\Services\Content\PageEditor;
use App\Services\Content\PageState;
use App\Services\Content\RetiredPageContent;
use App\Services\Localization\OverridableTranslationLoader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Admin › Website pages: the texts, photos, buttons and sections of every public page,
 * with a draft, a preview and earlier versions.
 */
class PageController extends Controller
{
    private const MAX_TEXT = 2000;

    public function __construct(private PageCatalog $catalog, private PageEditor $editor, private FormPhoto $photos, private RetiredPageContent $retired) {}

    public function index(): View
    {
        return view('admin.pages.index', [
            'groups' => collect($this->catalog->pages())->map(fn (array $page, string $key): array => ['key' => $key, 'url' => $this->catalog->url($key), ...$page])->groupBy('group'),
            'drafts' => PageRevision::query()->where('status', PageRevision::DRAFT)->pluck('page')->flip(),
        ]);
    }

    public function edit(string $page): View
    {
        $entry = $this->catalog->find($page) ?? abort(404);
        $draft = $this->editor->draft($page);
        $payload = $draft->payload ?? $this->editor->live($page);
        $blocks = $this->catalog->blocks($page);

        return view('admin.pages.edit', [
            'page' => $page,
            'entry' => $entry,
            'url' => $this->catalog->url($page),
            'waiting' => $this->catalog->isWaitingForContent($page),
            'draft' => $draft,
            'payload' => $payload,
            'groups' => $this->catalog->groups($page),
            'defaults' => $this->defaults(),
            'blocks' => PageState::arrange($blocks, $payload['order']),
            'images' => $this->catalog->images($page),
            'retired' => $this->retired->of($page, $payload),
            'options' => $this->catalog->options($page),
            'links' => $this->catalog->links($page),
            'editors' => $this->catalog->editors($page),
            'catalog' => $this->catalog,
            'versions' => PageRevision::query()->with('user:id,name')->where(['page' => $page, 'status' => PageRevision::PUBLISHED])->latest('id')->get(),
        ]);
    }

    public function update(Request $request, string $page): RedirectResponse
    {
        abort_if($this->catalog->find($page) === null, 404);
        $payload = $this->payload($request, $page);

        if ($request->input('action') === 'publish') {
            $this->editor->publish($page, $payload, $request->user());

            return $this->back($page, __('Saved and published. The website shows the change now.'));
        }

        $this->editor->saveDraft($page, $payload, $request->user());
        $url = $this->catalog->url($page);
        if ($request->input('action') === 'preview' && $url !== null) {
            return redirect()->to($url.(str_contains($url, '?') ? '&' : '?').'page_preview='.$page);
        }

        return $this->back($page, __('Your text is saved as a draft. It is not on the website yet.'));
    }

    public function discard(string $page): RedirectResponse
    {
        abort_if($this->catalog->find($page) === null, 404);
        $this->editor->discardDraft($page);

        return $this->back($page, __('The draft is removed. The website did not change.'));
    }

    public function restore(Request $request, string $page, PageRevision $revision): RedirectResponse
    {
        abort_if($this->catalog->find($page) === null || $revision->page !== $page || $revision->status !== PageRevision::PUBLISHED, 404);
        $this->editor->publish($page, $revision->payload, $request->user());

        return $this->back($page, __('The earlier version is on the website again.'));
    }

    /**
     * Only what differs from the built-in page. An empty field means the built-in text.
     *
     * @return array<string, mixed>
     */
    private function payload(Request $request, string $page): array
    {
        $current = $this->editor->draft($page)->payload ?? $this->editor->live($page);
        $blocks = array_keys($this->catalog->blocks($page));
        $links = $this->catalog->links($page);
        $images = array_keys($this->catalog->images($page));
        $request->validate([
            'texts' => ['nullable', 'array'],
            'texts.*' => ['array'],
            'texts.*.*' => ['nullable', 'string', 'max:'.self::MAX_TEXT],
            'links' => ['nullable', 'array'],
            'links.*' => ['nullable', 'string', 'max:500'],
            'order' => ['nullable', 'array'],
            'order.*' => ['nullable', 'integer', 'min:0', 'max:999'],
            'shown' => ['nullable', 'array'],
            'options' => ['nullable', 'array'],
            'alts' => ['nullable', 'array'],
            'alts.*' => ['array'],
            'alts.*.*' => ['nullable', 'string', 'max:200'],
            ...array_merge(...array_map(fn (string $image): array => FormPhoto::rules('photo_'.$image), $images), ...[[]]),
        ], [], collect($this->catalog->images($page))->mapWithKeys(fn (array $image, string $key): array => ['photo_'.$key => __($image['label'])])->all());

        $errors = [];
        $texts = $this->texts($request, $page, $current['texts'], $errors);

        // Saved links and photos without a place on the page now are kept, so nothing is lost.
        $urls = array_diff_key($current['links'] ?? [], $links);
        foreach ($links as $key => $label) {
            $url = trim((string) $request->input('links.'.$key, ''));
            if ($url !== '' && ! PageState::isSafeLink($url)) {
                $errors['links.'.$key] = __('The link of ":button" must start with #, / or https://.', ['button' => $label]);
            }
            $urls[$key] = $url;
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $paths = array_diff_key($current['images'] ?? [], array_flip($images));
        foreach ($images as $image) {
            $paths[$image] = $request->boolean('remove_photo_'.$image) ? '' : ($this->photos->webPath($request, 'photo_'.$image, 'pages') ?? $current['images'][$image] ?? '');
        }

        $alts = $current['alts'] ?? [];
        foreach ($images as $image) {
            foreach (array_keys((array) config('localization.supported')) as $locale) {
                if ($request->has('alts.'.$image.'.'.$locale)) {
                    $alts[$image][$locale] = trim(strip_tags((string) $request->input('alts.'.$image.'.'.$locale)));
                }
            }
        }
        $off = $request->has('options')
            ? array_values(array_filter(array_keys($this->catalog->options($page)), fn (string $option): bool => ! $request->boolean('options.'.$option)))
            : $current['off'] ?? [];

        $order = $current['order'];
        $hidden = $current['hidden'];
        if ($request->has('order')) {
            $order = collect($blocks)->sortBy(fn (string $block, int $index): array => [$request->integer('order.'.$block, $index + 1), $index])->values()->all();
            $order = $order === $blocks ? [] : $order;
            $hidden = array_values(array_filter($blocks, fn (string $block): bool => ! $request->boolean('shown.'.$block)));
        }

        return ['texts' => $texts, 'hidden' => $hidden, 'order' => $order, 'images' => $paths, 'alts' => $alts, 'links' => $urls, 'off' => $off];
    }

    /**
     * @param  array<string, array<string, string>>  $current
     * @param  array<string, string>  $errors
     * @return array<string, array<string, string>>
     */
    private function texts(Request $request, string $page, array $current, array &$errors): array
    {
        $sent = (array) $request->input('texts', []);
        $defaults = $this->defaults();
        $texts = $current;
        foreach ($this->catalog->sources($page) as $source) {
            $hash = md5($source);
            foreach (array_keys((array) config('localization.supported')) as $locale) {
                if (! array_key_exists($locale, $sent[$hash] ?? [])) {
                    continue;
                }
                $value = trim(strip_tags(str_replace("\r\n", "\n", (string) $sent[$hash][$locale])));
                if ($value === '' || $value === ($locale === 'en' ? $source : ($defaults[$locale][$source] ?? null))) {
                    unset($texts[$locale][$source]);

                    continue;
                }
                $missing = $this->missingParts($source, $value);
                if ($missing !== []) {
                    $errors['texts.'.$hash.'.'.$locale] = __('Keep :parts in the text ":text". The website puts a value there.', ['parts' => implode(', ', $missing), 'text' => str($source)->limit(50)]);
                }
                $texts[$locale][$source] = $value;
            }
        }

        return $texts;
    }

    /**
     * Placeholders such as :phone, and the | between singular and plural, that were lost.
     *
     * @return list<string>
     */
    private function missingParts(string $source, string $value): array
    {
        preg_match_all('/:[a-z_]+/', $source, $matches);
        $missing = array_values(array_filter(array_unique($matches[0]), fn (string $part): bool => ! str_contains($value, $part)));
        if (substr_count($source, '|') !== substr_count($value, '|')) {
            $missing[] = '|';
        }

        return $missing;
    }

    /** @return array<string, array<string, string>> */
    private function defaults(): array
    {
        return collect(array_keys((array) config('localization.supported')))
            ->mapWithKeys(fn (string $locale): array => [$locale => OverridableTranslationLoader::fileLines($locale)])->all();
    }

    private function back(string $page, string $message): RedirectResponse
    {
        return redirect()->route('admin.pages.edit', $page)->with('status', $message);
    }
}
