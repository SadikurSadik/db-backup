import { Head, Link, router } from '@inertiajs/react';
import { Database, Pencil, Plug, Plus } from 'lucide-react';
import { useState } from 'react';
import DatabaseServerController from '@/actions/App/Http/Controllers/DatabaseServerController';
import { ConfirmDelete } from '@/components/backup/confirm-delete';
import { EmptyState } from '@/components/backup/empty-state';
import { PageHeader } from '@/components/backup/page-header';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { index } from '@/routes/database-servers';
import type { DatabaseServer } from '@/types/backup';

export default function DatabaseServersIndex({
    servers,
}: {
    servers: DatabaseServer[];
}) {
    const [testingId, setTestingId] = useState<number | null>(null);

    const testConnection = (server: DatabaseServer) => {
        router.post(
            DatabaseServerController.test.url(server.id),
            {},
            {
                preserveScroll: true,
                onStart: () => setTestingId(server.id),
                onFinish: () => setTestingId(null),
            },
        );
    };

    return (
        <>
            <Head title="Database servers" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Database servers"
                    description="The MySQL or MariaDB servers to back up. Use a dedicated read-only user: it only needs SELECT, SHOW VIEW, TRIGGER, LOCK TABLES, EVENT and PROCESS."
                    actions={
                        <Button asChild>
                            <Link href={DatabaseServerController.create()}>
                                <Plus className="size-4" /> Add server
                            </Link>
                        </Button>
                    }
                />

                {servers.length === 0 ? (
                    <EmptyState
                        icon={Database}
                        title="No database servers yet"
                        description="Add the server that hosts the databases you want to back up. You can test the connection right after saving."
                        action={
                            <Button asChild>
                                <Link href={DatabaseServerController.create()}>
                                    <Plus className="size-4" /> Add your first
                                    server
                                </Link>
                            </Button>
                        }
                    />
                ) : (
                    <div className="divide-y rounded-xl border">
                        {servers.map((server) => (
                            <div
                                key={server.id}
                                className="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div className="flex min-w-0 items-center gap-3">
                                    <div className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted">
                                        <Database className="size-5 text-muted-foreground" />
                                    </div>
                                    <div className="min-w-0">
                                        <p className="truncate font-medium">
                                            {server.name}
                                        </p>
                                        <p className="truncate text-sm text-muted-foreground">
                                            {server.driver_label} ·{' '}
                                            {server.username}@{server.host}:
                                            {server.port} ·{' '}
                                            {server.backup_plans_count === 1
                                                ? '1 plan'
                                                : `${server.backup_plans_count ?? 0} plans`}
                                        </p>
                                    </div>
                                </div>
                                <div className="flex items-center gap-1">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => testConnection(server)}
                                        disabled={testingId === server.id}
                                    >
                                        {testingId === server.id ? (
                                            <Spinner />
                                        ) : (
                                            <Plug className="size-4" />
                                        )}
                                        Test connection
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        asChild
                                        aria-label="Edit server"
                                    >
                                        <Link
                                            href={DatabaseServerController.edit(
                                                server.id,
                                            )}
                                        >
                                            <Pencil className="size-4" />
                                        </Link>
                                    </Button>
                                    <ConfirmDelete
                                        title={`Delete ${server.name}?`}
                                        description="The saved connection details are removed. Servers used by a backup plan cannot be deleted."
                                        target={DatabaseServerController.destroy(
                                            server.id,
                                        )}
                                    />
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

DatabaseServersIndex.layout = {
    breadcrumbs: [{ title: 'Database servers', href: index() }],
};
