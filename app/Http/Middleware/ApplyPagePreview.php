<?php

namespace App\Http\Middleware;

use App\Services\Content\PageCatalog;
use App\Services\Content\PageEditor;
use App\Services\Content\PageState;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * ?page_preview=home shows the waiting draft of that page, to staff who may edit pages only.
 * For everybody else the parameter does nothing.
 */
class ApplyPagePreview
{
    public function __construct(private PageCatalog $catalog, private PageEditor $editor, private PageState $state) {}

    public function handle(Request $request, Closure $next): Response
    {
        $page = $request->query('page_preview');
        if (! is_string($page) || $request->user()?->can('content.manage') !== true || $this->catalog->find($page) === null || ($draft = $this->editor->draft($page)) === null) {
            return $next($request);
        }

        $this->state->preview($page, $this->catalog->sources($page), $draft->payload);
        app('translator')->setLoaded([]);

        $response = $next($request);
        // Only this request: the next one shows the published page again.
        $this->state->forget();
        app('translator')->setLoaded([]);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }
}
