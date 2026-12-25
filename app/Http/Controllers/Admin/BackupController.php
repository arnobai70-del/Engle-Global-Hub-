<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BackupRun;
use App\Services\Backup\BackupCenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BackupController extends Controller
{
    public function index(BackupCenter $backups): View
    {
        $last = $backups->lastSuccess();

        return view('admin.backups.index', [
            'last' => $last,
            'fresh' => $backups->isFresh($last),
            'current' => $backups->current(),
            'missing' => $backups->missing(),
            'offsite' => $backups->isOffsite(),
            'lastRestore' => BackupRun::query()->whereNotNull('restore_tested_at')->latest('restore_tested_at')->first(),
            'runs' => BackupRun::query()->with('requester:id,name')->latest('id')->paginate(20),
        ]);
    }

    public function store(Request $request, BackupCenter $backups): RedirectResponse
    {
        $backups->request($request->user());

        return back()->with('status', __('The backup is in the queue. Refresh this page in a few minutes.'));
    }
}
