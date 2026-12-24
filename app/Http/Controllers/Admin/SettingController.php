<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingRequest;
use App\Models\Setting;
use App\Services\ActivityRecorder;
use App\Services\Billing\RefundLimit;
use App\Services\SettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use JsonException;

class SettingController extends Controller
{
    private const RESERVED_GROUPS = ['features'];

    public function __construct(
        private readonly SettingService $settings,
        private readonly ActivityRecorder $activity,
    ) {}

    /**
     * List all application settings.
     *
     * The settings screen itself lives at admin.settings.manage. This endpoint
     * is the JSON listing behind it, so a browser that lands on the bare URL
     * used to get raw JSON with no admin chrome and no way back. A request that
     * is not asking for JSON is sent to the screen instead; JSON clients keep
     * the payload they already expect.
     */
    public function index(Request $request): JsonResponse|RedirectResponse
    {
        if (! $request->expectsJson()) {
            return redirect()->route('admin.settings.manage');
        }

        $settings = Setting::query()
            ->whereNotIn('group', self::RESERVED_GROUPS)
            ->orderBy('group')
            ->orderBy('key')
            ->get()
            ->map(function (Setting $setting): array {
                return [
                    'group' => $setting->group,
                    'key' => $setting->key,
                    'value' => $this->settings->get(
                        $setting->group,
                        $setting->key
                    ),
                    'type' => $setting->type,
                    'is_public' => $setting->is_public,
                ];
            });

        return response()->json([
            'data' => $settings,
        ]);
    }

    /**
     * Create one new application setting.
     */
    public function store(
        UpdateSettingRequest $request,
        string $group,
        string $key
    ): JsonResponse {
        $this->ensureGroupIsManageable($group);

        $alreadyExists = Setting::query()
            ->where('group', $group)
            ->where('key', $key)
            ->exists();

        if ($alreadyExists) {
            throw ValidationException::withMessages([
                'key' => 'A setting with this group and key already exists.',
            ]);
        }

        $validated = $request->validated();

        try {
            $setting = $this->settings->set(
                group: $group,
                key: $key,
                value: $validated['value'] ?? null,
                type: $validated['type'],
                isPublic: (bool) $validated['is_public'],
            );
        } catch (InvalidArgumentException|JsonException $exception) {
            throw ValidationException::withMessages([
                'value' => $exception->getMessage(),
            ]);
        }
        $this->recordFinanceChange($request, $setting);

        return response()->json([
            'message' => 'Setting created successfully.',
            'data' => [
                'group' => $setting->group,
                'key' => $setting->key,
                'value' => $this->settings->get(
                    $setting->group,
                    $setting->key
                ),
                'type' => $setting->type,
                'is_public' => $setting->is_public,
            ],
        ], 201);
    }

    /**
     * Show one application setting.
     */
    public function show(
        string $group,
        string $key
    ): JsonResponse {
        $this->ensureGroupIsManageable($group);

        $setting = Setting::query()
            ->where('group', $group)
            ->where('key', $key)
            ->firstOrFail();

        return response()->json([
            'data' => [
                'group' => $setting->group,
                'key' => $setting->key,
                'value' => $this->settings->get(
                    $setting->group,
                    $setting->key
                ),
                'type' => $setting->type,
                'is_public' => $setting->is_public,
            ],
        ]);
    }

    /**
     * Update one application setting.
     */
    public function update(
        UpdateSettingRequest $request,
        string $group,
        string $key
    ): JsonResponse {
        $this->ensureGroupIsManageable($group);

        $validated = $request->validated();

        try {
            $setting = $this->settings->set(
                group: $group,
                key: $key,
                value: $validated['value'] ?? null,
                type: $validated['type'],
                isPublic: (bool) $validated['is_public'],
            );
        } catch (InvalidArgumentException|JsonException $exception) {
            throw ValidationException::withMessages([
                'value' => $exception->getMessage(),
            ]);
        }
        $this->recordFinanceChange($request, $setting);

        return response()->json([
            'message' => 'Setting saved successfully.',
            'data' => [
                'group' => $setting->group,
                'key' => $setting->key,
                'value' => $this->settings->get(
                    $setting->group,
                    $setting->key
                ),
                'type' => $setting->type,
                'is_public' => $setting->is_public,
            ],
        ]);
    }

    /**
     * Delete one application setting.
     */
    public function destroy(
        Request $request,
        string $group,
        string $key
    ): JsonResponse {
        $this->ensureGroupIsManageable($group);
        abort_if($group === RefundLimit::GROUP && ! $request->user()->hasRole('super-admin'), 403);

        $deleted = $this->settings->delete(
            $group,
            $key
        );

        abort_unless($deleted, 404);

        return response()->json([
            'message' => 'Setting deleted successfully.',
        ]);
    }

    private function ensureGroupIsManageable(string $group): void
    {
        abort_if(in_array($group, self::RESERVED_GROUPS, true), 404);
    }

    private function recordFinanceChange(Request $request, Setting $setting): void
    {
        if ($setting->group === RefundLimit::GROUP) {
            $this->activity->record($request->user(), 'settings.finance_changed', $setting, ['setting' => $setting->key, 'value' => (string) $setting->value]);
        }
    }
}
