<?php

namespace App\Http\Controllers;

use App\Models\BackupRun;
use App\Services\Backup\DestinationDisk;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class BackupRunController extends Controller
{
    /**
     * Send the browser to a short-lived signed link for the backup file.
     */
    public function download(BackupRun $backupRun, DestinationDisk $destinationDisk): RedirectResponse|Response
    {
        if (! $backupRun->isDownloadable()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('This backup is no longer stored, so it cannot be downloaded.')]);

            return back();
        }

        $url = $destinationDisk->for($backupRun->backupPlan->backupDestination)->temporaryUrl(
            $backupRun->file_path,
            now()->addMinutes((int) config('backup.download_link_minutes')),
            ['ResponseContentDisposition' => 'attachment; filename="'.basename($backupRun->file_path).'"'],
        );

        return Inertia::location($url);
    }
}
