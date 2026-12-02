import { CircleAlert, CircleCheck, Clock, LoaderCircle } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { BackupRunStatus } from '@/types/backup';

const styles: Record<
    BackupRunStatus,
    { className: string; icon: typeof CircleCheck; spin?: boolean }
> = {
    succeeded: {
        className:
            'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-400 dark:ring-emerald-500/20',
        icon: CircleCheck,
    },
    failed: {
        className:
            'bg-red-50 text-red-700 ring-red-600/20 dark:bg-red-500/10 dark:text-red-400 dark:ring-red-500/20',
        icon: CircleAlert,
    },
    running: {
        className:
            'bg-sky-50 text-sky-700 ring-sky-600/20 dark:bg-sky-500/10 dark:text-sky-400 dark:ring-sky-500/20',
        icon: LoaderCircle,
        spin: true,
    },
    queued: {
        className:
            'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-500/20',
        icon: Clock,
    },
};

export function RunStatusBadge({
    status,
    label,
    className,
}: {
    status: BackupRunStatus | null;
    label?: string;
    className?: string;
}) {
    if (status === null) {
        return (
            <span
                className={cn(
                    'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium text-muted-foreground ring-1 ring-border ring-inset',
                    className,
                )}
            >
                Never run
            </span>
        );
    }

    const { className: tone, icon: Icon, spin } = styles[status];

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset',
                tone,
                className,
            )}
        >
            <Icon className={cn('size-3.5', spin && 'animate-spin')} />
            {label ?? status}
        </span>
    );
}
