import { Head, Link } from '@inertiajs/react';
import { Archive, Plus } from 'lucide-react';
import BackupPlanController from '@/actions/App/Http/Controllers/BackupPlanController';
import { EmptyState } from '@/components/backup/empty-state';
import { PageHeader } from '@/components/backup/page-header';
import { PlanCard } from '@/components/backup/plan-card';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/backup-plans';
import type { BackupPlan } from '@/types/backup';

export default function BackupPlansIndex({ plans }: { plans: BackupPlan[] }) {
    return (
        <>
            <Head title="Backup plans" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Backup plans"
                    description="Each plan backs up one database on its own schedule and keeps only as many copies as you choose."
                    actions={
                        <Button asChild>
                            <Link href={BackupPlanController.create()}>
                                <Plus className="size-4" /> New backup plan
                            </Link>
                        </Button>
                    }
                />

                {plans.length === 0 ? (
                    <EmptyState
                        icon={Archive}
                        title="No backup plans yet"
                        description="Create a plan to start backing up a database: pick it, choose where to store it, how often to run and how many copies to keep."
                        action={
                            <Button asChild>
                                <Link href={BackupPlanController.create()}>
                                    <Plus className="size-4" /> Create your
                                    first plan
                                </Link>
                            </Button>
                        }
                    />
                ) : (
                    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {plans.map((plan) => (
                            <PlanCard key={plan.id} plan={plan} />
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

BackupPlansIndex.layout = {
    breadcrumbs: [{ title: 'Backup plans', href: index() }],
};
