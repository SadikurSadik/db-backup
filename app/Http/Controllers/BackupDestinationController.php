<?php

namespace App\Http\Controllers;

use App\Http\Requests\Backup\BackupDestinationRequest;
use App\Http\Resources\BackupDestinationResource;
use App\Models\BackupDestination;
use App\Services\Backup\DestinationTester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class BackupDestinationController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('backup-destinations/index', [
            'destinations' => BackupDestinationResource::collection(
                BackupDestination::query()->withCount('backupPlans')->orderBy('name')->get(),
            ),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('backup-destinations/form', [
            'destination' => null,
        ]);
    }

    public function store(BackupDestinationRequest $request): RedirectResponse
    {
        BackupDestination::query()->create($request->destinationAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Storage added. Run a test to make sure the keys work.')]);

        return to_route('backup-destinations.index');
    }

    public function edit(BackupDestination $backupDestination): Response
    {
        return Inertia::render('backup-destinations/form', [
            'destination' => BackupDestinationResource::make($backupDestination),
        ]);
    }

    public function update(BackupDestinationRequest $request, BackupDestination $backupDestination): RedirectResponse
    {
        $backupDestination->update($request->destinationAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Storage updated.')]);

        return to_route('backup-destinations.index');
    }

    public function destroy(BackupDestination $backupDestination): RedirectResponse
    {
        if ($backupDestination->backupPlans()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Delete or move the backup plans that use this storage first.')]);

            return back();
        }

        $backupDestination->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Storage deleted. Files already in the bucket were not touched.')]);

        return to_route('backup-destinations.index');
    }

    /**
     * Upload, read back and delete a small file to prove the bucket and keys work.
     */
    public function test(BackupDestination $backupDestination, DestinationTester $tester): RedirectResponse
    {
        try {
            $tester->test($backupDestination);

            Inertia::flash('toast', ['type' => 'success', 'message' => __('Storage works: a test file was uploaded, read back and deleted.')]);
        } catch (Throwable $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Storage test failed: :error', ['error' => Str::limit($exception->getMessage(), 300)])]);
        }

        return back();
    }
}
