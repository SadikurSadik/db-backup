<?php

namespace App\Http\Controllers;

use App\Enums\BackupRunStatus;
use App\Http\Resources\BackupPlanResource;
use App\Http\Resources\BackupRunResource;
use App\Models\BackupDestination;
use App\Models\BackupPlan;
use App\Models\BackupRun;
use App\Models\DatabaseServer;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show an overview of every plan and recent backup health.
     */
    public function __invoke(): Response
    {
        $since = now()->subDay();

        $plans = BackupPlan::query()
            ->with(['latestRun', 'databaseServer', 'backupDestination'])
            ->withCount('storedBackups')
            ->withSum('storedBackups', 'file_size')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return Inertia::render('dashboard', [
            'plans' => BackupPlanResource::collection($plans),
            'stats' => [
                'plans' => $plans->count(),
                'active_plans' => $plans->where('is_active', true)->count(),
                'succeeded_last_day' => BackupRun::query()->where('status', BackupRunStatus::Succeeded)->where('finished_at', '>=', $since)->count(),
                'failed_last_day' => BackupRun::query()->where('status', BackupRunStatus::Failed)->where('finished_at', '>=', $since)->count(),
                'stored_size' => (int) BackupRun::query()->where('status', BackupRunStatus::Succeeded)->whereNull('pruned_at')->sum('file_size'),
                'stored_count' => BackupRun::query()->where('status', BackupRunStatus::Succeeded)->whereNull('pruned_at')->count(),
            ],
            'recentFailures' => BackupRunResource::collection(
                BackupRun::query()
                    ->with('backupPlan')
                    ->where('status', BackupRunStatus::Failed)
                    ->where('finished_at', '>=', now()->subDays(7))
                    ->latest('finished_at')
                    ->limit(5)
                    ->get(),
            ),
            'setup' => [
                'has_servers' => DatabaseServer::query()->exists(),
                'has_destinations' => BackupDestination::query()->exists(),
            ],
        ]);
    }
}
