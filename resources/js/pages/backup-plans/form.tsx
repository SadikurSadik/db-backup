import { Form, Head, Link, router } from '@inertiajs/react';
import {
    CalendarClock,
    Database,
    FileArchive,
    HardDrive,
    History,
    Settings2,
    TriangleAlert,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import BackupPlanController from '@/actions/App/Http/Controllers/BackupPlanController';
import { PageHeader } from '@/components/backup/page-header';
import InputError from '@/components/input-error';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { formatDateTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index as plansIndex } from '@/routes/backup-plans';
import { create as createDestination } from '@/routes/backup-destinations';
import { create as createServer } from '@/routes/database-servers';
import type { BackupDestination, BackupPlan, Option } from '@/types/backup';

type ServerOption = { id: number; name: string; host: string };
type DatabaseList = {
    server_id: number;
    names: string[];
    error: string | null;
};
type SchedulePreview = {
    schedule: string;
    valid: boolean;
    description: string | null;
    next_runs: string[];
};

type Props = {
    plan: BackupPlan | null;
    servers: ServerOption[];
    destinations: BackupDestination[];
    formats: Option[];
    schedulePresets: { label: string; value: string }[];
    timezone: string;
    storedBackupsCount: number;
    databases?: DatabaseList;
    schedulePreview?: SchedulePreview;
};

function Section({
    icon: Icon,
    title,
    description,
    children,
}: {
    icon: typeof Database;
    title: string;
    description: ReactNode;
    children: ReactNode;
}) {
    return (
        <Card>
            <CardHeader className="flex flex-row items-start gap-3 space-y-0">
                <div className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-muted">
                    <Icon className="size-4.5 text-muted-foreground" />
                </div>
                <div className="space-y-1">
                    <CardTitle>{title}</CardTitle>
                    <CardDescription>{description}</CardDescription>
                </div>
            </CardHeader>
            <CardContent className="grid gap-5">{children}</CardContent>
        </Card>
    );
}

export default function BackupPlanForm({
    plan,
    servers,
    destinations,
    formats,
    schedulePresets,
    timezone,
    storedBackupsCount,
    databases,
    schedulePreview,
}: Props) {
    const isEditing = plan !== null;
    const action = isEditing
        ? BackupPlanController.update.form(plan.id)
        : BackupPlanController.store.form();

    const [serverId, setServerId] = useState<string>(
        String(
            plan?.database_server_id ??
                (servers.length === 1 ? servers[0].id : ''),
        ),
    );
    const [databaseName, setDatabaseName] = useState(plan?.database_name ?? '');
    const [name, setName] = useState(plan?.name ?? '');
    const [destinationId, setDestinationId] = useState<string>(
        String(
            plan?.backup_destination_id ??
                (destinations.length === 1 ? destinations[0].id : ''),
        ),
    );
    const [folder, setFolder] = useState(plan?.folder ?? '');
    const [format, setFormat] = useState(plan?.format ?? 'sql.gz');
    const [schedule, setSchedule] = useState(plan?.schedule ?? '0 2 * * *');
    const [keepLast, setKeepLast] = useState(plan?.keep_last ?? 7);
    const [loadingDatabases, setLoadingDatabases] = useState(false);
    const nameTouched = useRef(isEditing);

    useEffect(() => {
        if (!serverId) {
            return;
        }

        router.reload({
            only: ['databases'],
            data: { server: serverId },
            async: true,
            onStart: () => setLoadingDatabases(true),
            onFinish: () => setLoadingDatabases(false),
        });
    }, [serverId]);

    useEffect(() => {
        const timer = setTimeout(() => {
            router.reload({
                only: ['schedulePreview'],
                data: { schedule },
                async: true,
            });
        }, 350);

        return () => clearTimeout(timer);
    }, [schedule]);

    const databaseOptions =
        databases && String(databases.server_id) === serverId
            ? databases
            : null;
    const showDatabaseSelect =
        databaseOptions !== null &&
        databaseOptions.error === null &&
        databaseOptions.names.length > 0;
    const destination = destinations.find(
        (item) => String(item.id) === destinationId,
    );
    const previewPath =
        [
            destination?.bucket,
            destination?.path_prefix,
            folder || databaseName || '<database>',
        ]
            .filter(Boolean)
            .join('/') +
        `/${databaseName || 'database'}_YYYY-MM-DD_HHMMSS.${format}`;
    const willRemove = isEditing
        ? Math.max(storedBackupsCount - Math.max(keepLast, 1), 0)
        : 0;
    const preview =
        schedulePreview?.schedule === schedule.trim().replace(/\s+/g, ' ')
            ? schedulePreview
            : null;

    const chooseDatabase = (value: string) => {
        setDatabaseName(value);

        if (!nameTouched.current) {
            setName(value);
        }
    };

    if (servers.length === 0 || destinations.length === 0) {
        return (
            <>
                <Head title="New backup plan" />
                <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                    <PageHeader title="New backup plan" />
                    <Alert className="max-w-2xl">
                        <TriangleAlert className="size-4" />
                        <AlertTitle>A little setup first</AlertTitle>
                        <AlertDescription>
                            <p>
                                A backup plan needs a database server to read
                                from and a storage bucket to write to.
                            </p>
                            <div className="mt-3 flex flex-wrap gap-2">
                                {servers.length === 0 && (
                                    <Button size="sm" asChild>
                                        <Link href={createServer()}>
                                            Add a database server
                                        </Link>
                                    </Button>
                                )}
                                {destinations.length === 0 && (
                                    <Button
                                        size="sm"
                                        variant={
                                            servers.length === 0
                                                ? 'outline'
                                                : 'default'
                                        }
                                        asChild
                                    >
                                        <Link href={createDestination()}>
                                            Add storage
                                        </Link>
                                    </Button>
                                )}
                            </div>
                        </AlertDescription>
                    </Alert>
                </div>
            </>
        );
    }

    return (
        <>
            <Head title={isEditing ? `Edit ${plan.name}` : 'New backup plan'} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={isEditing ? `Edit ${plan.name}` : 'New backup plan'}
                    description="A plan backs up one database on a schedule, stores it in your bucket and removes old copies automatically."
                />

                <Form
                    {...action}
                    options={{ preserveScroll: true }}
                    className="grid max-w-3xl gap-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <Section
                                icon={Database}
                                title="1. What to back up"
                                description="Choose the server, then the database."
                            >
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="database_server_id">
                                            Database server
                                        </Label>
                                        <Select
                                            name="database_server_id"
                                            value={serverId}
                                            onValueChange={setServerId}
                                        >
                                            <SelectTrigger
                                                id="database_server_id"
                                                className="w-full"
                                            >
                                                <SelectValue placeholder="Choose a server" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {servers.map((server) => (
                                                    <SelectItem
                                                        key={server.id}
                                                        value={String(
                                                            server.id,
                                                        )}
                                                    >
                                                        {server.name}{' '}
                                                        <span className="text-muted-foreground">
                                                            ({server.host})
                                                        </span>
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        <InputError
                                            message={errors.database_server_id}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label
                                            htmlFor="database_name"
                                            className="flex items-center gap-2"
                                        >
                                            Database{' '}
                                            {loadingDatabases && (
                                                <Spinner className="size-3.5" />
                                            )}
                                        </Label>
                                        {showDatabaseSelect ? (
                                            <Select
                                                name="database_name"
                                                value={databaseName}
                                                onValueChange={chooseDatabase}
                                            >
                                                <SelectTrigger
                                                    id="database_name"
                                                    className="w-full"
                                                >
                                                    <SelectValue placeholder="Choose a database" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {[
                                                        ...new Set([
                                                            ...databaseOptions.names,
                                                            ...(databaseName
                                                                ? [databaseName]
                                                                : []),
                                                        ]),
                                                    ].map((database) => (
                                                        <SelectItem
                                                            key={database}
                                                            value={database}
                                                        >
                                                            {database}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        ) : (
                                            <Input
                                                id="database_name"
                                                name="database_name"
                                                value={databaseName}
                                                onChange={(event) =>
                                                    chooseDatabase(
                                                        event.target.value,
                                                    )
                                                }
                                                placeholder={
                                                    serverId
                                                        ? 'Type the database name'
                                                        : 'Choose a server first'
                                                }
                                                disabled={!serverId}
                                            />
                                        )}
                                        {databaseOptions?.error && (
                                            <p className="text-xs text-amber-700 dark:text-amber-400">
                                                Couldn’t list databases (
                                                {databaseOptions.error}). You
                                                can still type the name.
                                            </p>
                                        )}
                                        <InputError
                                            message={errors.database_name}
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="name">Plan name</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        value={name}
                                        onChange={(event) => {
                                            nameTouched.current = true;
                                            setName(event.target.value);
                                        }}
                                        placeholder="Shipping production"
                                        required
                                    />
                                    <InputError message={errors.name} />
                                </div>
                            </Section>

                            <Section
                                icon={HardDrive}
                                title="2. Where to store it"
                                description="The bucket and folder the backup files go to."
                            >
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="backup_destination_id">
                                            Storage
                                        </Label>
                                        <Select
                                            name="backup_destination_id"
                                            value={destinationId}
                                            onValueChange={setDestinationId}
                                        >
                                            <SelectTrigger
                                                id="backup_destination_id"
                                                className="w-full"
                                            >
                                                <SelectValue placeholder="Choose storage" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {destinations.map((item) => (
                                                    <SelectItem
                                                        key={item.id}
                                                        value={String(item.id)}
                                                    >
                                                        {item.name}{' '}
                                                        <span className="text-muted-foreground">
                                                            ({item.bucket})
                                                        </span>
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        <InputError
                                            message={
                                                errors.backup_destination_id
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="folder">
                                            Folder{' '}
                                            <span className="font-normal text-muted-foreground">
                                                (optional)
                                            </span>
                                        </Label>
                                        <Input
                                            id="folder"
                                            name="folder"
                                            value={folder}
                                            onChange={(event) =>
                                                setFolder(event.target.value)
                                            }
                                            placeholder={
                                                databaseName ||
                                                'Defaults to the database name'
                                            }
                                        />
                                        <InputError message={errors.folder} />
                                    </div>
                                </div>
                                <p className="rounded-md bg-muted px-3 py-2 font-mono text-xs break-all text-muted-foreground">
                                    {previewPath}
                                </p>
                            </Section>

                            <Section
                                icon={FileArchive}
                                title="3. File format"
                                description="Compressed backups upload faster and cost less to store."
                            >
                                <input
                                    type="hidden"
                                    name="format"
                                    value={format}
                                />
                                <div
                                    className="grid gap-3 sm:grid-cols-3"
                                    role="radiogroup"
                                    aria-label="File format"
                                >
                                    {formats.map((option) => (
                                        <button
                                            key={option.value}
                                            type="button"
                                            role="radio"
                                            aria-checked={
                                                format === option.value
                                            }
                                            onClick={() =>
                                                setFormat(option.value)
                                            }
                                            className={cn(
                                                'flex flex-col gap-1 rounded-lg border p-3 text-left transition-colors hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none',
                                                format === option.value &&
                                                    'border-primary bg-accent ring-1 ring-primary',
                                            )}
                                        >
                                            <span className="font-mono text-sm font-semibold">
                                                .{option.value}
                                            </span>
                                            <span className="text-sm">
                                                {option.label.replace(
                                                    /\s*\(.*\)$/,
                                                    '',
                                                )}
                                            </span>
                                            <span className="text-xs text-muted-foreground">
                                                {option.description}
                                            </span>
                                        </button>
                                    ))}
                                </div>
                                <InputError message={errors.format} />
                            </Section>

                            <Section
                                icon={CalendarClock}
                                title="4. Schedule"
                                description={`When the backup runs. Times are in ${timezone}.`}
                            >
                                <div className="flex flex-wrap gap-2">
                                    {schedulePresets.map((preset) => (
                                        <Button
                                            key={preset.value}
                                            type="button"
                                            size="sm"
                                            variant={
                                                schedule === preset.value
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                            onClick={() =>
                                                setSchedule(preset.value)
                                            }
                                        >
                                            {preset.label}
                                        </Button>
                                    ))}
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="schedule">
                                        Cron schedule
                                    </Label>
                                    <Input
                                        id="schedule"
                                        name="schedule"
                                        value={schedule}
                                        onChange={(event) =>
                                            setSchedule(event.target.value)
                                        }
                                        className="font-mono"
                                        required
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        minute · hour · day of month · month ·
                                        day of week — for example 30 1 * * *
                                        runs every day at 01:30.
                                    </p>
                                    <InputError message={errors.schedule} />
                                </div>
                                {preview && (
                                    <div
                                        className={cn(
                                            'rounded-md px-3 py-2 text-sm',
                                            preview.valid
                                                ? 'bg-muted'
                                                : 'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-400',
                                        )}
                                    >
                                        {preview.valid ? (
                                            <>
                                                <p className="font-medium">
                                                    {preview.description}
                                                </p>
                                                <p className="mt-1 text-xs text-muted-foreground">
                                                    Next runs:{' '}
                                                    {preview.next_runs
                                                        .map((run) =>
                                                            formatDateTime(run),
                                                        )
                                                        .join(' · ')}
                                                </p>
                                            </>
                                        ) : (
                                            'This is not a valid cron schedule yet.'
                                        )}
                                    </div>
                                )}
                            </Section>

                            <Section
                                icon={History}
                                title="5. How many backups to keep"
                                description="After each successful backup, older ones beyond this number are deleted from storage."
                            >
                                <div className="flex items-center gap-3">
                                    <Input
                                        id="keep_last"
                                        name="keep_last"
                                        type="number"
                                        min={1}
                                        max={1000}
                                        value={keepLast}
                                        onChange={(event) =>
                                            setKeepLast(
                                                Number(event.target.value),
                                            )
                                        }
                                        className="w-28"
                                        required
                                    />
                                    <Label
                                        htmlFor="keep_last"
                                        className="font-normal text-muted-foreground"
                                    >
                                        most recent backups
                                        {preview?.valid && preview.description
                                            ? ` (${preview.description.toLowerCase()})`
                                            : ''}
                                    </Label>
                                </div>
                                <InputError message={errors.keep_last} />
                                {willRemove > 0 && (
                                    <Alert variant="destructive">
                                        <TriangleAlert className="size-4" />
                                        <AlertTitle>
                                            Saving will delete{' '}
                                            {willRemove === 1
                                                ? '1 backup'
                                                : `${willRemove} backups`}
                                        </AlertTitle>
                                        <AlertDescription>
                                            This plan has {storedBackupsCount}{' '}
                                            stored backups. Keeping {keepLast}{' '}
                                            removes the {willRemove} oldest from
                                            storage. This cannot be undone.
                                        </AlertDescription>
                                    </Alert>
                                )}
                            </Section>

                            <Section
                                icon={Settings2}
                                title="6. Options"
                                description="The defaults suit most databases."
                            >
                                <label className="flex items-start gap-3 text-sm">
                                    <Checkbox
                                        name="single_transaction"
                                        value="1"
                                        defaultChecked={
                                            plan?.single_transaction ?? true
                                        }
                                        className="mt-0.5"
                                    />
                                    <span>
                                        <span className="font-medium">
                                            Consistent snapshot without locking
                                        </span>
                                        <span className="block text-muted-foreground">
                                            Uses --single-transaction so the app
                                            keeps working during the backup.
                                            Best for InnoDB tables.
                                        </span>
                                    </span>
                                </label>
                                <label className="flex items-start gap-3 text-sm">
                                    <Checkbox
                                        name="include_routines"
                                        value="1"
                                        defaultChecked={
                                            plan?.include_routines ?? true
                                        }
                                        className="mt-0.5"
                                    />
                                    <span>
                                        <span className="font-medium">
                                            Include stored procedures, functions
                                            and events
                                        </span>
                                        <span className="block text-muted-foreground">
                                            Triggers are always included.
                                        </span>
                                    </span>
                                </label>
                                <TableListField
                                    name="excluded_tables"
                                    label="Tables to skip"
                                    description="Left out completely: no structure and no rows. They won’t exist after a restore."
                                    tables={plan?.excluded_tables}
                                    placeholder={'old_imports\ntemp_reports'}
                                    errors={errors}
                                />
                                <TableListField
                                    name="excluded_table_data"
                                    label="Tables to skip data for"
                                    description="The table is created on restore but left empty. Good for sessions, cache, jobs and logs."
                                    tables={plan?.excluded_table_data}
                                    placeholder={'sessions\ncache\njobs'}
                                    errors={errors}
                                />
                                <label className="flex items-start gap-3 border-t pt-4 text-sm">
                                    <Checkbox
                                        name="is_active"
                                        value="1"
                                        defaultChecked={plan?.is_active ?? true}
                                        className="mt-0.5"
                                    />
                                    <span>
                                        <span className="font-medium">
                                            Plan is active
                                        </span>
                                        <span className="block text-muted-foreground">
                                            Turn off to pause scheduled backups.
                                            You can still run it manually.
                                        </span>
                                    </span>
                                </label>
                            </Section>

                            <div className="flex items-center gap-3">
                                <Button disabled={processing}>
                                    {processing && <Spinner />}
                                    {isEditing
                                        ? 'Save changes'
                                        : 'Create backup plan'}
                                </Button>
                                <Button variant="ghost" asChild>
                                    <Link
                                        href={
                                            isEditing
                                                ? BackupPlanController.show(
                                                      plan.id,
                                                  )
                                                : plansIndex()
                                        }
                                    >
                                        Cancel
                                    </Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

BackupPlanForm.layout = {
    breadcrumbs: [{ title: 'Backup plans', href: plansIndex() }],
};

function TableListField({
    name,
    label,
    description,
    tables,
    placeholder,
    errors,
}: {
    name: string;
    label: string;
    description: string;
    tables?: string[];
    placeholder: string;
    errors: Record<string, string>;
}) {
    const error =
        errors[name] ??
        Object.entries(errors).find(([key]) => key.startsWith(`${name}.`))?.[1];

    return (
        <div className="grid gap-2">
            <Label htmlFor={name}>
                {label}{' '}
                <span className="font-normal text-muted-foreground">
                    (optional, one per line)
                </span>
            </Label>
            <Textarea
                id={name}
                name={name}
                defaultValue={(tables ?? []).join('\n')}
                placeholder={placeholder}
                className="font-mono"
                rows={3}
            />
            <p className="text-xs text-muted-foreground">{description}</p>
            <InputError message={error} />
        </div>
    );
}
