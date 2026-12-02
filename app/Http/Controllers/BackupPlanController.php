<?php

namespace App\Http\Controllers;

use App\Enums\BackupFormat;
use App\Enums\BackupTrigger;
use App\Http\Requests\Backup\BackupPlanRequest;
use App\Http\Resources\BackupDestinationResource;
use App\Http\Resources\BackupPlanResource;
use App\Http\Resources\BackupRunResource;
use App\Models\BackupDestination;
use App\Models\BackupPlan;
use App\Models\DatabaseServer;
use App\Services\Backup\BackupPruner;
use App\Services\Backup\BackupStarter;
use App\Services\Backup\DatabaseServerInspector;
use App\Services\Backup\ScheduleDescriber;
use Cron\CronExpression;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class BackupPlanController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('backup-plans/index', [
            'plans' => BackupPlanResource::collection(
                BackupPlan::query()
                    ->with(['latestRun', 'databaseServer', 'backupDestination'])
                    ->withCount('storedBackups')
                    ->withSum('storedBackups', 'file_size')
                    ->orderBy('name')
                    ->get(),
            ),
        ]);
    }

    public function create(Request $request, DatabaseServerInspector $inspector): Response
    {
        return Inertia::render('backup-plans/form', [
            ...$this->formOptions($request, $inspector),
            'plan' => null,
            'storedBackupsCount' => 0,
        ]);
    }

    public function store(BackupPlanRequest $request): RedirectResponse
    {
        $plan = BackupPlan::query()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Backup plan created. Run it once now to check everything works.')]);

        return to_route('backup-plans.show', $plan);
    }

    public function show(BackupPlan $backupPlan): Response
    {
        $backupPlan->load(['latestRun', 'databaseServer', 'backupDestination'])
            ->loadCount('storedBackups')
            ->loadSum('storedBackups', 'file_size');

        return Inertia::render('backup-plans/show', [
            'plan' => BackupPlanResource::make($backupPlan),
            'runs' => BackupRunResource::collection($backupPlan->runs()->latest('id')->paginate(15)),
            'hasUnfinishedRun' => $backupPlan->hasUnfinishedRun(),
        ]);
    }

    public function edit(Request $request, BackupPlan $backupPlan, DatabaseServerInspector $inspector): Response
    {
        return Inertia::render('backup-plans/form', [
            ...$this->formOptions($request, $inspector),
            'plan' => BackupPlanResource::make($backupPlan),
            'storedBackupsCount' => $backupPlan->storedBackups()->count(),
        ]);
    }

    public function update(BackupPlanRequest $request, BackupPlan $backupPlan, BackupPruner $pruner): RedirectResponse
    {
        $backupPlan->update($request->validated());

        $message = __('Backup plan updated.');

        try {
            $removed = $pruner->prune($backupPlan->fresh());

            if ($removed > 0) {
                $message .= ' '.trans_choice(':count old backup was removed.|:count old backups were removed.', $removed, ['count' => $removed]);
            }
        } catch (Throwable $exception) {
            report($exception);
            $message .= ' '.__('Old backups could not be cleaned up yet; this is retried after the next backup.');
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('backup-plans.show', $backupPlan);
    }

    public function destroy(BackupPlan $backupPlan): RedirectResponse
    {
        if ($backupPlan->hasUnfinishedRun()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Wait for the running backup to finish before deleting this plan.')]);

            return back();
        }

        $backupPlan->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Backup plan deleted. Its files in storage were kept.')]);

        return to_route('backup-plans.index');
    }

    /**
     * Queue a backup right now, outside the schedule.
     */
    public function run(BackupPlan $backupPlan, BackupStarter $starter): RedirectResponse
    {
        $run = $starter->start($backupPlan, BackupTrigger::Manual);

        Inertia::flash('toast', $run === null
            ? ['type' => 'info', 'message' => __('A backup for this plan is already queued or running.')]
            : ['type' => 'success', 'message' => __('Backup queued. This page updates when it finishes.')]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    protected function formOptions(Request $request, DatabaseServerInspector $inspector): array
    {
        return [
            'servers' => DatabaseServer::query()->orderBy('name')->get(['id', 'name', 'host'])
                ->map(fn (DatabaseServer $server): array => ['id' => $server->id, 'name' => $server->name, 'host' => $server->host]),
            'destinations' => BackupDestinationResource::collection(BackupDestination::query()->orderBy('name')->get()),
            'formats' => array_map(fn (BackupFormat $format): array => [
                'value' => $format->value,
                'label' => $format->label(),
                'description' => $format->description(),
            ], BackupFormat::cases()),
            'schedulePresets' => ScheduleDescriber::presets(),
            'timezone' => config('app.timezone'),
            'databases' => Inertia::optional(fn (): array => $this->databasesFor($request->integer('server'), $inspector)),
            'schedulePreview' => Inertia::optional(fn (): array => $this->schedulePreview((string) $request->query('schedule'))),
        ];
    }

    /**
     * @return array{server_id: int, names: list<string>, error: string|null}
     */
    protected function databasesFor(int $serverId, DatabaseServerInspector $inspector): array
    {
        $server = DatabaseServer::query()->find($serverId);

        if ($server === null) {
            return ['server_id' => $serverId, 'names' => [], 'error' => null];
        }

        try {
            return ['server_id' => $serverId, 'names' => $inspector->databases($server), 'error' => null];
        } catch (Throwable $exception) {
            return ['server_id' => $serverId, 'names' => [], 'error' => Str::limit($exception->getMessage(), 300)];
        }
    }

    /**
     * @return array{schedule: string, valid: bool, description: string|null, next_runs: list<string>}
     */
    protected function schedulePreview(string $schedule): array
    {
        $schedule = preg_replace('/\s+/', ' ', trim($schedule)) ?? '';

        if (! CronExpression::isValidExpression($schedule)) {
            return ['schedule' => $schedule, 'valid' => false, 'description' => null, 'next_runs' => []];
        }

        $nextRuns = (new CronExpression($schedule))->getMultipleRunDates(5, now()->setTimezone(config('app.timezone')));

        return [
            'schedule' => $schedule,
            'valid' => true,
            'description' => ScheduleDescriber::describe($schedule),
            'next_runs' => array_map(fn (\DateTimeInterface $date): string => $date->format(DATE_ATOM), $nextRuns),
        ];
    }
}
