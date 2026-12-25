<?php

namespace App\Services\Content;

use App\Models\PageRevision;
use App\Models\TranslationOverride;
use App\Models\User;
use App\Services\ActivityRecorder;
use App\Services\Localization\OverridableTranslationLoader;
use App\Services\SettingService;
use Illuminate\Support\Facades\DB;

/**
 * Drafts, publishing and earlier versions of the public pages. Texts are published as
 * ordinary translation overrides (the same ones Admin › Translations edits); sections,
 * photos and links go to the "pages" settings. A payload holds only differences from the
 * built-in page, so an empty payload is the page as built.
 */
class PageEditor
{
    private const KEEP_VERSIONS = 20;

    public function __construct(
        private PageCatalog $catalog,
        private PageState $state,
        private SettingService $settings,
        private ActivityRecorder $activity,
    ) {}

    /** @return array<string, mixed> */
    public function live(string $page): array
    {
        $keys = array_flip($this->catalog->sources($page));
        $texts = [];
        foreach ($this->locales() as $locale) {
            $texts[$locale] = array_intersect_key(OverridableTranslationLoader::overrides($locale), $keys);
        }
        $layout = $this->settings->get(PageState::GROUP, $page, []);

        return $this->clean(['texts' => $texts, ...(is_array($layout) ? $layout : [])]);
    }

    public function draft(string $page): ?PageRevision
    {
        return PageRevision::query()->where(['page' => $page, 'status' => PageRevision::DRAFT])->latest('id')->first();
    }

    /** @param array<string, mixed> $payload */
    public function saveDraft(string $page, array $payload, User $actor): PageRevision
    {
        return PageRevision::query()->updateOrCreate(
            ['page' => $page, 'status' => PageRevision::DRAFT],
            ['payload' => $this->clean($payload), 'user_id' => $actor->getKey()],
        );
    }

    public function discardDraft(string $page): void
    {
        PageRevision::query()->where(['page' => $page, 'status' => PageRevision::DRAFT])->delete();
    }

    /** @param array<string, mixed> $payload */
    public function publish(string $page, array $payload, User $actor): void
    {
        $payload = $this->clean($payload);
        DB::transaction(function () use ($page, $payload, $actor): void {
            // The state before this change is kept too, also when it was edited elsewhere.
            $live = $this->live($page);
            $last = PageRevision::query()->where(['page' => $page, 'status' => PageRevision::PUBLISHED])->latest('id')->first();
            if ($last === null || $last->payload != $live) {
                PageRevision::query()->create(['page' => $page, 'status' => PageRevision::PUBLISHED, 'payload' => $live]);
            }

            $this->saveTexts($page, $payload['texts'], $actor);
            $layout = array_diff_key($payload, ['texts' => true]);
            if (array_filter($layout) === []) {
                $this->settings->delete(PageState::GROUP, $page);
            } else {
                $this->settings->set(PageState::GROUP, $page, $layout, 'json');
            }

            PageRevision::query()->create(['page' => $page, 'status' => PageRevision::PUBLISHED, 'payload' => $payload, 'user_id' => $actor->getKey()]);
            $this->discardDraft($page);
            $old = PageRevision::query()->where(['page' => $page, 'status' => PageRevision::PUBLISHED])->latest('id')->skip(self::KEEP_VERSIONS)->take(100)->pluck('id');
            PageRevision::query()->whereKey($old)->delete();
        });

        foreach ($this->locales() as $locale) {
            OverridableTranslationLoader::forget($locale);
        }
        app('translator')->setLoaded([]);
        $this->state->forget();
        $this->activity->record($actor, 'page.published', null, ['page' => $page]);
    }

    /** @param array<string, array<string, string>> $texts */
    private function saveTexts(string $page, array $texts, User $actor): void
    {
        foreach ($this->locales() as $locale) {
            $wanted = $texts[$locale];
            $now = OverridableTranslationLoader::overrides($locale);
            foreach ($this->catalog->sources($page) as $source) {
                $where = ['locale' => $locale, 'source_hash' => hash('sha256', $source)];
                if (! isset($wanted[$source])) {
                    if (isset($now[$source])) {
                        TranslationOverride::query()->where($where)->delete();
                    }
                } elseif (($now[$source] ?? null) !== $wanted[$source]) {
                    TranslationOverride::query()->updateOrCreate($where, ['source' => $source, 'value' => $wanted[$source], 'updated_by_user_id' => $actor->getKey()]);
                }
            }
        }
    }

    /**
     * One shape for every payload, so two states can be compared.
     *
     * @param  array<string, mixed>  $payload
     * @return array{texts: array<string, array<string, string>>, hidden: list<string>, order: list<string>, images: array<string, string>, alts: array<string, array<string, string>>, links: array<string, string>, off: list<string>}
     */
    private function clean(array $payload): array
    {
        $texts = [];
        foreach ($this->locales() as $locale) {
            $texts[$locale] = $payload['texts'][$locale] ?? [];
            ksort($texts[$locale]);
        }
        $images = array_filter($payload['images'] ?? []);
        $links = array_filter($payload['links'] ?? []);
        $alts = array_filter(array_map(array_filter(...), $payload['alts'] ?? []));
        ksort($images);
        ksort($alts);
        ksort($links);

        return ['texts' => $texts, 'hidden' => array_values($payload['hidden'] ?? []), 'order' => array_values($payload['order'] ?? []), 'images' => $images, 'alts' => $alts, 'links' => $links, 'off' => array_values($payload['off'] ?? [])];
    }

    /** @return list<string> */
    private function locales(): array
    {
        return array_keys((array) config('localization.supported'));
    }
}
