import { Head, Link, usePoll } from '@inertiajs/react';
import {
    ChevronLeft,
    ChevronRight,
    Download,
    Pencil,
    Trash2,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import BackupPlanController from '@/actions/App/Http/Controllers/BackupPlanController';
import BackupRunController from '@/actions/App/Http/Controllers/BackupRunController';
import { ConfirmDelete } from '@/components/backup/confirm-delete';
import { PageHeader } from '@/components/backup/page-header';
import { RunNowButton } from '@/components/backup/run-now-button';
import { RunStatusBadge } from '@/components/backup/run-status-badge';
import { Button } from '@/components/ui/button';
import {
    formatBytes,
    formatDateTime,
    formatDuration,
    formatRelative,
} from '@/lib/format';
import { cn } from '@/lib/utils';
import { index as plansIndex } from '@/routes/backup-plans';
import type { BackupPlan, BackupRun, Paginated } from '@/types/backup';

function Stat({
    label,
    value,
    hint,
}: {
    label: string;
    value: React.ReactNode;
    hint?: React.ReactNode;
}) {
    return (
        <div className="rounded-xl border bg-card p-4">
            <p className="text-xs text-muted-foreground">{label}</p>
            <div className="mt-1 text-lg font-semibold">{value}</div>
            {hint && (
                <p className="mt-0.5 text-xs text-muted-foreground">{hint}</p>
            )}
        </div>
    );
}

function RunRow({ run }: { run: BackupRun }) {
    const [open, setOpen] = useState(false);

    return (
        <>
            <tr
                className={cn(
                    'border-t align-top',
                    run.pruned_at && 'text-muted-foreground',
                )}
            >
                <td className="px-4 py-3">
                    <RunStatusBadge
                        status={run.status}
                        label={run.status_label}
                    />
                    {run.pruned_at && (
                        <p className="mt-1 text-xs">Removed by cleanup</p>
                    )}
                </td>
                <td className="px-4 py-3 whitespace-nowrap">
                    <span
                        title={formatDateTime(run.started_at ?? run.created_at)}
                    >
                        {formatRelative(run.started_at ?? run.created_at)}
                    </span>
                    <p className="text-xs text-muted-foreground capitalize">
                        {run.trigger}
                    </p>
                </td>
                <td className="hidden px-4 py-3 whitespace-nowrap sm:table-cell">
                    {formatDuration(run.duration_seconds)}
                </td>
                <td className="px-4 py-3 whitespace-nowrap">
                    {formatBytes(run.file_size)}
                </td>
                <td className="hidden max-w-xs px-4 py-3 md:table-cell">
                    {run.file_name ? (
                        <span
                            className="block truncate font-mono text-xs"
                            title={run.file_path ?? ''}
                        >
                            {run.file_name}
                        </span>
                    ) : (
                        '—'
                    )}
                    {run.error && (
                        <button
                            type="button"
                            className="mt-1 text-left text-xs text-red-600 underline-offset-2 hover:underline dark:text-red-400"
                            onClick={() => setOpen(!open)}
                        >
                            {open ? 'Hide error' : 'Show error'}
                        </button>
                    )}
                </td>
                <td className="px-4 py-3 text-right">
                    {run.is_downloadable && (
                        <Button variant="ghost" size="sm" asChild>
                            <a href={BackupRunController.download.url(run.id)}>
                                <Download className="size-4" />{' '}
                                <span className="hidden sm:inline">
                                    Download
                                </span>
                            </a>
                        </Button>
                    )}
                    {run.error && (
                        <Button
                            variant="ghost"
                            size="sm"
                            className="md:hidden"
                            onClick={() => setOpen(!open)}
                        >
                            Error
                        </Button>
                    )}
                </td>
            </tr>
            {open && run.error && (
                <tr>
                    <td colSpan={6} className="px-4 pb-4">
                        <pre className="overflow-x-auto rounded-md bg-red-50 p-3 text-xs whitespace-pre-wrap text-red-800 dark:bg-red-500/10 dark:text-red-300">
                            {run.error}
                        </pre>
                    </td>
                </tr>
            )}
        </>
    );
}

export default function BackupPlanShow({
    plan,
    runs,
    hasUnfinishedRun,
}: {
    plan: BackupPlan;
    runs: Paginated<BackupRun>;
    hasUnfinishedRun: boolean;
}) {
    const { start, stop } = usePoll(
        3000,
        { only: ['plan', 'runs', 'hasUnfinishedRun'] },
        { autoStart: false },
    );

    useEffect(() => {
        if (hasUnfinishedRun) {
            start();
        } else {
            stop();
        }

        return () => stop();
    }, [hasUnfinishedRun, start, stop]);

    const latest = plan.latest_run ?? null;

    return (
        <>
            <Head title={plan.name} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={plan.name}
                    description={
                        <>
                            <span className="font-mono">
                                {plan.database_name}
                            </span>{' '}
                            on {plan.database_server?.name} →{' '}
                            {plan.backup_destination?.name}
                            {!plan.is_active && (
                                <span className="ml-2 rounded-full px-2 py-0.5 text-xs ring-1 ring-border">
                                    Paused
                                </span>
                            )}
                        </>
                    }
                    actions={
                        <>
                            <RunNowButton
                                planId={plan.id}
                                disabled={hasUnfinishedRun}
                                size="default"
                                variant="default"
                            />
                            <Button variant="outline" asChild>
                                <Link href={BackupPlanController.edit(plan.id)}>
                                    <Pencil className="size-4" /> Edit
                                </Link>
                            </Button>
                            <ConfirmDelete
                                title={`Delete ${plan.name}?`}
                                description="The plan and its history are removed. Backup files already in storage are kept, and you can delete them from the bucket yourself."
                                target={BackupPlanController.destroy(plan.id)}
                                trigger={
                                    <Button
                                        variant="outline"
                                        size="icon"
                                        aria-label="Delete plan"
                                    >
                                        <Trash2 className="size-4" />
                                    </Button>
                                }
                            />
                        </>
                    }
                />

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Stat
                        label="Last backup"
                        value={
                            latest ? (
                                <RunStatusBadge
                                    status={latest.status}
                                    label={latest.status_label}
                                    className="text-sm"
                                />
                            ) : (
                                'Never'
                            )
                        }
                        hint={
                            latest
                                ? formatDateTime(
                                      latest.finished_at ?? latest.created_at,
                                  )
                                : 'Run it once to check everything works.'
                        }
                    />
                    <Stat
                        label="Next run"
                        value={
                            plan.next_run_at
                                ? formatRelative(plan.next_run_at)
                                : plan.is_active
                                  ? '—'
                                  : 'Paused'
                        }
                        hint={plan.schedule_description}
                    />
                    <Stat
                        label="Stored backups"
                        value={`${plan.stored_backups_count ?? 0} of ${plan.keep_last}`}
                        hint={`${formatBytes(plan.stored_backups_size ?? 0)} in storage`}
                    />
                    <Stat
                        label="Format"
                        value={
                            <span className="font-mono">.{plan.format}</span>
                        }
                        hint={plan.format_label}
                    />
                </div>

                <div className="rounded-xl border">
                    <div className="flex items-center justify-between border-b px-4 py-3">
                        <h2 className="font-medium">Backup history</h2>
                        <p className="font-mono text-xs text-muted-foreground">
                            {plan.backup_destination?.bucket}/
                            {plan.storage_directory}
                        </p>
                    </div>
                    {runs.data.length === 0 ? (
                        <p className="px-4 py-10 text-center text-sm text-muted-foreground">
                            No backups yet. Click “Run now” to make the first
                            one.
                        </p>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead className="text-left text-xs text-muted-foreground">
                                    <tr>
                                        <th className="px-4 py-2 font-medium">
                                            Status
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Started
                                        </th>
                                        <th className="hidden px-4 py-2 font-medium sm:table-cell">
                                            Duration
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Size
                                        </th>
                                        <th className="hidden px-4 py-2 font-medium md:table-cell">
                                            File
                                        </th>
                                        <th className="px-4 py-2" />
                                    </tr>
                                </thead>
                                <tbody>
                                    {runs.data.map((run) => (
                                        <RunRow key={run.id} run={run} />
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                    {runs.meta.last_page > 1 && (
                        <div className="flex items-center justify-between border-t px-4 py-3 text-sm">
                            <span className="text-muted-foreground">
                                {runs.meta.from}–{runs.meta.to} of{' '}
                                {runs.meta.total}
                            </span>
                            <div className="flex gap-2">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    asChild
                                    disabled={!runs.links.prev}
                                >
                                    {runs.links.prev ? (
                                        <Link
                                            href={runs.links.prev}
                                            preserveScroll
                                        >
                                            <ChevronLeft className="size-4" />{' '}
                                            Newer
                                        </Link>
                                    ) : (
                                        <span>
                                            <ChevronLeft className="size-4" />{' '}
                                            Newer
                                        </span>
                                    )}
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    asChild
                                    disabled={!runs.links.next}
                                >
                                    {runs.links.next ? (
                                        <Link
                                            href={runs.links.next}
                                            preserveScroll
                                        >
                                            Older{' '}
                                            <ChevronRight className="size-4" />
                                        </Link>
                                    ) : (
                                        <span>
                                            Older{' '}
                                            <ChevronRight className="size-4" />
                                        </span>
                                    )}
                                </Button>
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </>
    );
}

BackupPlanShow.layout = {
    breadcrumbs: [{ title: 'Backup plans', href: plansIndex() }],
};
