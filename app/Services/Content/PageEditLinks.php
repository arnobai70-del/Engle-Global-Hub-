<?php

namespace App\Services\Content;

use App\Models\ContentEntry;
use App\Models\Destination;
use App\Models\StudyDestination;
use App\Models\TourPackage;
use App\Services\Admin\AdminAccess;
use Illuminate\Http\Request;

/**
 * "Edit this page" on the public website: the form of the record that is shown, and the
 * editor of the page around it. Empty for everybody who may not edit them.
 */
class PageEditLinks
{
    /** Routes that show the same page as another key of the catalogue. */
    private const SAME_PAGE = [
        'consultancy.guides.index' => 'guides', 'study-destinations.guides.index' => 'guides',
        'consultancy.institutions.index' => 'institutions', 'study-destinations.institutions.index' => 'institutions',
        'forums.category' => 'forums', 'forums.thread' => 'forums',
        'company.show' => 'articles', 'success-stories.show' => 'articles', 'restaurants.index' => 'articles', 'restaurants.show' => 'articles',
        'inspiration.index' => 'articles', 'inspiration.show' => 'articles', 'business-services.index' => 'articles', 'business-services.show' => 'articles', 'business-services.projects.show' => 'articles',
        'consultancy.guides.show' => 'articles', 'consultancy.malaysia.guides.show' => 'articles', 'study-destinations.guides.show' => 'articles',
        'work-visa.apply' => 'enquiry',
    ];

    public function __construct(private PageCatalog $catalog, private AdminAccess $access) {}

    /**
     * @param  array<string, mixed>  $data  what the page's view was given
     * @return list<array{label: string, url: string}>
     */
    public function for(Request $request, array $data = []): array
    {
        $user = $request->user();
        $route = $request->route()?->getName();
        if ($user === null || $route === null) {
            return [];
        }

        $links = [];
        foreach ($data as $record) {
            [$editor, $label] = match (true) {
                $record instanceof TourPackage => ['admin.tour-packages.edit', 'Edit this package'],
                $record instanceof Destination => ['admin.destinations.edit', 'Edit this place'],
                $record instanceof StudyDestination => ['admin.study-destinations.edit', 'Edit this country'],
                $record instanceof ContentEntry => ['admin.content.edit', 'Edit this text'],
                default => [null, null],
            };
            if ($editor !== null && $record->exists && $this->access->allows($user, $editor)) {
                $links[] = ['label' => __($label), 'url' => route($editor, $record)];
                break;
            }
        }

        $page = $this->page($route, $request);
        if ($page !== null && $this->access->allows($user, 'admin.pages.edit')) {
            $links[] = ['label' => __('Edit this page'), 'url' => route('admin.pages.edit', $page)];
        }

        return $links;
    }

    private function page(string $route, Request $request): ?string
    {
        $slug = $request->route('slug');
        if ($route === 'services.show' && is_string($slug) && $this->catalog->find('service-'.$slug) !== null) {
            return 'service-'.$slug;
        }
        foreach ($this->catalog->pages() as $key => $page) {
            if ($page['route'] === $route && $page['route'] !== 'services.show') {
                return $key;
            }
        }

        return self::SAME_PAGE[$route] ?? null;
    }
}
