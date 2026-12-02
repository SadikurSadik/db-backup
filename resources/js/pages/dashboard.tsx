import { Head, Link } from '@inertiajs/react';
import {
    Archive,
    CircleAlert,
    CircleCheck,
    HardDrive,
    Plus,
} from 'lucide-react';
import BackupPlanController from '@/actions/App/Http/Controllers/BackupPlanController';
import { EmptyState } from '@/components/backup/empty-state';
import { PageHeader } from '@/components/backup/page-header';
import { PlanCard } from '@/components/backup/plan-card';
import { Button } from '@/components/ui/button';
import { formatBytes, formatRelative } from '@/lib/format';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { create as createDestination } from '@/routes/backup-destinations';
import { create as createServer } from '@/routes/database-servers';
import type { BackupPlan, BackupRun } from '@/types/backup';

type Stats = {
    plans: number;
    active_plans: number;
    succeeded_last_day: number;
    failed_last_day: number;
    stored_size: number;
    stored_count: number;
};

function StatCard({
    icon: Icon,
    label,
    value,
    hint,
    tone,
}: {
    icon: typeof Archive;
    label: string;
    value: React.ReactNode;
    hint: string;
    tone?: 'good' | 'bad';
}) {
    return (
        <div className="flex items-start gap-3 rounded-xl border bg-card p-4">
            <div
                className={cn(
                    'flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground',
                    tone === 'good' &&
                        'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400',
                    tone === 'bad' &&
                        'bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400',
                )}
            >
                <Icon className="size-5" />
            </div>
            <div>
                <p className="text-xs text-muted-foreground">{label}</p>
                <p className="text-xl font-semibold">{value}</p>
                <p className="text-xs text-muted-foreground">{hint}</p>
            </div>
        </div>
    );
}

function SetupStep({
    done,
    title,
    href,
    cta,
}: {
    done: boolean;
    title: string;
    href: ReturnType<typeof createServer>;
    cta: string;
}) {
    return (
        <li className="flex items-center justify-between gap-3 py-3">
            <span className="flex items-center gap-2 text-sm">
                {done ? (
                    <CircleCheck className="size-4 text-emerald-600" />
                ) : (
                    <span className="size-4 rounded-full border-2" />
                )}
                <span
                    className={cn(done && 'text-muted-foreground line-through')}
                >
                    {title}
                </span>
            </span>
            {!done && (
                <Button size="sm" variant="outline" asChild>
                    <Link href={href}>{cta}</Link>
                </Button>
            )}
        </li>
    );
}

export default function Dashboard({
    plans,
    stats,
    recentFailures,
    setup,
}: {
    plans: BackupPlan[];
    stats: Stats;
    recentFailures: BackupRun[];
    setup: { has_servers: boolean; has_destinations: boolean };
}) {
    const isNew = plans.length === 0;

    return (
        <>
            <Head title="Dashboard" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Dashboard"
                    description="The health of every backup at a glance."
                    actions={
                        !isNew && (
                            <Button asChild>
                                <Link href={BackupPlanController.create()}>
                                    <Plus className="size-4" /> New backup plan
                                </Link>
                            </Button>
                        )
                    }
                />

                {isNew ? (
                    <div className="grid gap-6 lg:grid-cols-[2fr_1fr]">
                        <EmptyState
                            icon={Archive}
                            title="Let’s set up your first backup"
                            description="Three short steps: tell the app how to reach your database, where to store backups, then create a plan with a schedule and how many copies to keep."
                            action={
                                setup.has_servers && setup.has_destinations ? (
                                    <Button asChild>
                                        <Link
                                            href={BackupPlanController.create()}
                                        >
                                            <Plus className="size-4" /> Create a
                                            backup plan
                                        </Link>
                                    </Button>
                                ) : undefined
                            }
                        />
                        <div className="rounded-xl border p-5">
                            <h2 className="font-medium">Getting started</h2>
                            <ol className="mt-2 divide-y">
                                <SetupStep
                                    done={setup.has_servers}
                                    title="Add a database server"
                                    href={createServer()}
                                    cta="Add server"
                                />
                                <SetupStep
                                    done={setup.has_destinations}
                                    title="Add storage (S3 / Spaces)"
                                    href={createDestination()}
                                    cta="Add storage"
                                />
                                <SetupStep
                                    done={false}
                                    title="Create a backup plan"
                                    href={BackupPlanController.create()}
                                    cta="Create plan"
                                />
                            </ol>
                        </div>
                    </div>
                ) : (
                    <>
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <StatCard
                                icon={Archive}
                                label="Backup plans"
                                value={stats.plans}
                                hint={`${stats.active_plans} active`}
                            />
                            <StatCard
                                icon={CircleCheck}
                                label="Succeeded (24h)"
                                value={stats.succeeded_last_day}
                                hint="Backups completed"
                                tone="good"
                            />
                            <StatCard
                                icon={CircleAlert}
                                label="Failed (24h)"
                                value={stats.failed_last_day}
                                hint={
                                    stats.failed_last_day
                                        ? 'Needs attention'
                                        : 'All good'
                                }
                                tone={stats.failed_last_day ? 'bad' : undefined}
                            />
                            <StatCard
                                icon={HardDrive}
                                label="In storage"
                                value={formatBytes(stats.stored_size)}
                                hint={`${stats.stored_count} backups kept`}
                            />
                        </div>

                        {recentFailures.length > 0 && (
                            <div className="rounded-xl border border-red-200 bg-red-50/50 p-4 dark:border-red-500/20 dark:bg-red-500/5">
                                <h2 className="flex items-center gap-2 font-medium text-red-800 dark:text-red-300">
                                    <CircleAlert className="size-4" /> Recent
                                    failures
                                </h2>
                                <ul className="mt-2 divide-y divide-red-200/60 dark:divide-red-500/10">
                                    {recentFailures.map((run) => (
                                        <li
                                            key={run.id}
                                            className="flex flex-col gap-1 py-2 text-sm sm:flex-row sm:items-center sm:justify-between"
                                        >
                                            <Link
                                                href={BackupPlanController.show(
                                                    run.plan?.id ?? 0,
                                                )}
                                                className="font-medium hover:underline"
                                            >
                                                {run.plan?.name}
                                            </Link>
                                            <span
                                                className="truncate text-red-700 sm:max-w-xl dark:text-red-400"
                                                title={run.error ?? ''}
                                            >
                                                {formatRelative(
                                                    run.finished_at,
                                                )}{' '}
                                                — {run.error?.split('\n')[0]}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}

                        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                            {plans.map((plan) => (
                                <PlanCard key={plan.id} plan={plan} />
                            ))}
                        </div>
                    </>
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
};
