import { Link } from '@inertiajs/react';
import { CalendarClock, Database, HardDrive, PauseCircle } from 'lucide-react';
import BackupPlanController from '@/actions/App/Http/Controllers/BackupPlanController';
import { RunNowButton } from '@/components/backup/run-now-button';
import { RunStatusBadge } from '@/components/backup/run-status-badge';
import { formatBytes, formatRelative } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { BackupPlan } from '@/types/backup';

export function PlanCard({ plan }: { plan: BackupPlan }) {
    const latest = plan.latest_run ?? null;
    const isBusy = latest?.status === 'queued' || latest?.status === 'running';

    return (
        <Link
            href={BackupPlanController.show(plan.id)}
            className={cn(
                'group flex flex-col gap-4 rounded-xl border bg-card p-5 transition-colors hover:border-foreground/20 hover:bg-accent/40',
                !plan.is_active && 'opacity-70',
            )}
        >
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0 space-y-1">
                    <h3 className="truncate font-semibold group-hover:underline">
                        {plan.name}
                    </h3>
                    <p className="flex items-center gap-1.5 truncate text-sm text-muted-foreground">
                        <Database className="size-3.5 shrink-0" />
                        {plan.database_name} on {plan.database_server?.name}
                    </p>
                </div>
                {plan.is_active ? (
                    <RunStatusBadge
                        status={latest?.status ?? null}
                        label={latest?.status_label}
                    />
                ) : (
                    <span className="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium text-muted-foreground ring-1 ring-border ring-inset">
                        <PauseCircle className="size-3.5" /> Paused
                    </span>
                )}
            </div>

            <dl className="grid grid-cols-2 gap-3 text-sm">
                <div>
                    <dt className="text-xs text-muted-foreground">
                        Last backup
                    </dt>
                    <dd className="font-medium">
                        {latest
                            ? formatRelative(
                                  latest.finished_at ?? latest.created_at,
                              )
                            : 'Never'}
                    </dd>
                </div>
                <div>
                    <dt className="text-xs text-muted-foreground">Next run</dt>
                    <dd className="font-medium">
                        {plan.next_run_at
                            ? formatRelative(plan.next_run_at)
                            : '—'}
                    </dd>
                </div>
                <div>
                    <dt className="text-xs text-muted-foreground">Stored</dt>
                    <dd className="font-medium">
                        {plan.stored_backups_count ?? 0} of {plan.keep_last} ·{' '}
                        {formatBytes(plan.stored_backups_size ?? 0)}
                    </dd>
                </div>
                <div>
                    <dt className="text-xs text-muted-foreground">Format</dt>
                    <dd className="font-mono font-medium">.{plan.format}</dd>
                </div>
            </dl>

            <div className="flex items-center justify-between gap-3 border-t pt-3">
                <div className="min-w-0 space-y-0.5 text-xs text-muted-foreground">
                    <p className="flex items-center gap-1.5 truncate">
                        <CalendarClock className="size-3.5 shrink-0" />{' '}
                        {plan.schedule_description}
                    </p>
                    <p className="flex items-center gap-1.5 truncate">
                        <HardDrive className="size-3.5 shrink-0" />{' '}
                        {plan.backup_destination?.name}
                    </p>
                </div>
                <RunNowButton planId={plan.id} disabled={isBusy} />
            </div>
        </Link>
    );
}
