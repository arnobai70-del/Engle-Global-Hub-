<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\QuickEdit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Price, order, on/off and "duplicate" from the admin lists. */
class QuickEditController extends Controller
{
    /** Where a new copy is opened for editing. */
    private const EDIT_ROUTES = [
        'offer' => 'admin.offers.edit', 'destination' => 'admin.destinations.edit', 'tour-package' => 'admin.tour-packages.edit',
        'content' => 'admin.content.edit', 'course' => 'admin.courses.edit', 'eligibility-rule' => 'admin.eligibility-rules.edit',
    ];

    public function __construct(private QuickEdit $quick) {}

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $record = $this->record($request, $type, $id);
        $changes = $request->validate([
            'price' => ['sometimes', 'nullable', $type === 'course' ? 'integer' : 'decimal:0,2', 'min:1', $type === 'course' ? 'max:10000000' : 'max:99999999.99'],
            'order' => ['sometimes', 'required', 'integer', 'min:0', 'max:65535'],
            'on' => ['sometimes', 'required', 'boolean'],
        ], [], ['price' => __('price'), 'order' => __('order')]);
        if (isset($changes['on'])) {
            $changes['on'] = (bool) $changes['on'];
        }
        $this->quick->update($type, $record, $changes, $request->user());

        return back()->with('status', __('Saved.'));
    }

    public function duplicate(Request $request, string $type, int $id): RedirectResponse
    {
        abort_if((QuickEdit::TYPES[$type]['copy'] ?? null) === null, 404);
        $copy = $this->quick->duplicate($type, $this->record($request, $type, $id), $request->user());

        return redirect()->route(self::EDIT_ROUTES[$type], $copy)->with('status', __('Copied as a draft. Change what is different and save.'));
    }

    private function record(Request $request, string $type, int $id): Model
    {
        abort_unless(isset(QuickEdit::TYPES[$type]), 404);
        abort_unless(QuickEdit::allowed($request->user(), $type), 403);

        return QuickEdit::TYPES[$type]['model']::query()->findOrFail($id);
    }
}
