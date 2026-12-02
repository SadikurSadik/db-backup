import { Head, Link, router } from '@inertiajs/react';
import { CloudUpload, HardDrive, Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import BackupDestinationController from '@/actions/App/Http/Controllers/BackupDestinationController';
import { ConfirmDelete } from '@/components/backup/confirm-delete';
import { EmptyState } from '@/components/backup/empty-state';
import { PageHeader } from '@/components/backup/page-header';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { index } from '@/routes/backup-destinations';
import type { BackupDestination } from '@/types/backup';

export default function BackupDestinationsIndex({
    destinations,
}: {
    destinations: BackupDestination[];
}) {
    const [testingId, setTestingId] = useState<number | null>(null);

    const testDestination = (destination: BackupDestination) => {
        router.post(
            BackupDestinationController.test.url(destination.id),
            {},
            {
                preserveScroll: true,
                onStart: () => setTestingId(destination.id),
                onFinish: () => setTestingId(null),
            },
        );
    };

    return (
        <>
            <Head title="Storage" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Storage"
                    description="S3-compatible buckets where backups are kept, such as DigitalOcean Spaces, Cloudflare R2, Backblaze B2 or AWS S3. Keep the bucket private."
                    actions={
                        <Button asChild>
                            <Link href={BackupDestinationController.create()}>
                                <Plus className="size-4" /> Add storage
                            </Link>
                        </Button>
                    }
                />

                {destinations.length === 0 ? (
                    <EmptyState
                        icon={HardDrive}
                        title="No storage yet"
                        description="Add a bucket with an access key that can read, write and delete in it. You can test it right after saving."
                        action={
                            <Button asChild>
                                <Link
                                    href={BackupDestinationController.create()}
                                >
                                    <Plus className="size-4" /> Add storage
                                </Link>
                            </Button>
                        }
                    />
                ) : (
                    <div className="divide-y rounded-xl border">
                        {destinations.map((destination) => (
                            <div
                                key={destination.id}
                                className="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div className="flex min-w-0 items-center gap-3">
                                    <div className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted">
                                        <HardDrive className="size-5 text-muted-foreground" />
                                    </div>
                                    <div className="min-w-0">
                                        <p className="truncate font-medium">
                                            {destination.name}
                                        </p>
                                        <p className="truncate text-sm text-muted-foreground">
                                            {destination.bucket}
                                            {destination.path_prefix
                                                ? `/${destination.path_prefix}`
                                                : ''}{' '}
                                            ·{' '}
                                            {new URL(destination.endpoint).host}{' '}
                                            · key {destination.access_key_hint}
                                        </p>
                                    </div>
                                </div>
                                <div className="flex items-center gap-1">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            testDestination(destination)
                                        }
                                        disabled={testingId === destination.id}
                                    >
                                        {testingId === destination.id ? (
                                            <Spinner />
                                        ) : (
                                            <CloudUpload className="size-4" />
                                        )}
                                        Test upload
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        asChild
                                        aria-label="Edit storage"
                                    >
                                        <Link
                                            href={BackupDestinationController.edit(
                                                destination.id,
                                            )}
                                        >
                                            <Pencil className="size-4" />
                                        </Link>
                                    </Button>
                                    <ConfirmDelete
                                        title={`Delete ${destination.name}?`}
                                        description="Only the saved keys are removed; files already in the bucket stay. Storage used by a backup plan cannot be deleted."
                                        target={BackupDestinationController.destroy(
                                            destination.id,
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

BackupDestinationsIndex.layout = {
    breadcrumbs: [{ title: 'Storage', href: index() }],
};
