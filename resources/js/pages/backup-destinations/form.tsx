import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import BackupDestinationController from '@/actions/App/Http/Controllers/BackupDestinationController';
import { PageHeader } from '@/components/backup/page-header';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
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
import { index } from '@/routes/backup-destinations';
import type { BackupDestination } from '@/types/backup';

type Provider = {
    id: string;
    label: string;
    regions?: string[];
    endpoint: (region: string) => string;
    defaultRegion: string;
    pathStyle: boolean;
    hint: string;
};

const providers: Provider[] = [
    {
        id: 'digitalocean',
        label: 'DigitalOcean Spaces',
        regions: [
            'ams3',
            'fra1',
            'lon1',
            'nyc3',
            'sfo2',
            'sfo3',
            'sgp1',
            'syd1',
            'tor1',
            'blr1',
            'atl1',
        ],
        endpoint: (region) => `https://${region}.digitaloceanspaces.com`,
        defaultRegion: 'ams3',
        pathStyle: false,
        hint: 'Create a Spaces access key under API → Spaces Keys, limited to this bucket if possible.',
    },
    {
        id: 'r2',
        label: 'Cloudflare R2',
        endpoint: () => 'https://<account-id>.r2.cloudflarestorage.com',
        defaultRegion: 'auto',
        pathStyle: false,
        hint: 'Replace <account-id> with your Cloudflare account ID, and use an R2 API token with Object Read & Write.',
    },
    {
        id: 'b2',
        label: 'Backblaze B2',
        endpoint: () => 'https://s3.us-west-004.backblazeb2.com',
        defaultRegion: 'us-west-004',
        pathStyle: false,
        hint: 'Copy the S3 endpoint shown on your bucket; the region is the part after "s3.".',
    },
    {
        id: 'aws',
        label: 'Amazon S3',
        endpoint: (region) => `https://s3.${region}.amazonaws.com`,
        defaultRegion: 'eu-central-1',
        pathStyle: false,
        hint: 'Use an IAM user whose policy only allows this bucket.',
    },
    {
        id: 'minio',
        label: 'MinIO / other',
        endpoint: () => 'https://minio.example.com',
        defaultRegion: 'us-east-1',
        pathStyle: true,
        hint: 'Self-hosted storage usually needs “path-style URLs” turned on.',
    },
];

function guessProvider(destination: BackupDestination | null): Provider {
    if (!destination) {
        return providers[0];
    }

    return (
        providers.find((provider) =>
            destination.endpoint.includes(
                provider.id === 'aws'
                    ? 'amazonaws'
                    : provider.id === 'b2'
                      ? 'backblaze'
                      : provider.id === 'r2'
                        ? 'r2.cloudflare'
                        : provider.id,
            ),
        ) ?? providers[providers.length - 1]
    );
}

export default function BackupDestinationForm({
    destination,
}: {
    destination: BackupDestination | null;
}) {
    const isEditing = destination !== null;
    const action = isEditing
        ? BackupDestinationController.update.form(destination.id)
        : BackupDestinationController.store.form();

    const [provider, setProvider] = useState<Provider>(() =>
        guessProvider(destination),
    );
    const [region, setRegion] = useState(
        destination?.region ?? provider.defaultRegion,
    );
    const [endpoint, setEndpoint] = useState(
        destination?.endpoint ?? provider.endpoint(provider.defaultRegion),
    );
    const [pathStyle, setPathStyle] = useState(
        destination?.use_path_style_endpoint ?? provider.pathStyle,
    );

    const chooseProvider = (id: string) => {
        const next = providers.find((item) => item.id === id) ?? providers[0];
        setProvider(next);
        setRegion(next.defaultRegion);
        setEndpoint(next.endpoint(next.defaultRegion));
        setPathStyle(next.pathStyle);
    };

    const chooseRegion = (value: string) => {
        setRegion(value);

        if (provider.regions) {
            setEndpoint(provider.endpoint(value));
        }
    };

    return (
        <>
            <Head
                title={isEditing ? `Edit ${destination.name}` : 'Add storage'}
            />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={
                        isEditing ? `Edit ${destination.name}` : 'Add storage'
                    }
                    description="Keys are stored encrypted. After saving, use “Test upload” to check them."
                />

                <Form
                    {...action}
                    options={{ preserveScroll: true }}
                    className="grid max-w-2xl gap-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <Card>
                                <CardHeader>
                                    <CardTitle>Provider</CardTitle>
                                    <CardDescription>
                                        {provider.hint}
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="grid gap-5">
                                    <div className="grid gap-2">
                                        <Label htmlFor="name">Name</Label>
                                        <Input
                                            id="name"
                                            name="name"
                                            defaultValue={destination?.name}
                                            placeholder="Spaces – Amsterdam"
                                            required
                                            autoFocus
                                        />
                                        <InputError message={errors.name} />
                                    </div>

                                    <div className="grid gap-5 sm:grid-cols-2">
                                        <div className="grid gap-2">
                                            <Label htmlFor="provider">
                                                Provider
                                            </Label>
                                            <Select
                                                value={provider.id}
                                                onValueChange={chooseProvider}
                                            >
                                                <SelectTrigger
                                                    id="provider"
                                                    className="w-full"
                                                >
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {providers.map((item) => (
                                                        <SelectItem
                                                            key={item.id}
                                                            value={item.id}
                                                        >
                                                            {item.label}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="region">
                                                Region
                                            </Label>
                                            {provider.regions ? (
                                                <Select
                                                    name="region"
                                                    value={region}
                                                    onValueChange={chooseRegion}
                                                >
                                                    <SelectTrigger
                                                        id="region"
                                                        className="w-full"
                                                    >
                                                        <SelectValue />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        {provider.regions.map(
                                                            (item) => (
                                                                <SelectItem
                                                                    key={item}
                                                                    value={item}
                                                                >
                                                                    {item}
                                                                </SelectItem>
                                                            ),
                                                        )}
                                                    </SelectContent>
                                                </Select>
                                            ) : (
                                                <Input
                                                    id="region"
                                                    name="region"
                                                    value={region}
                                                    onChange={(event) =>
                                                        setRegion(
                                                            event.target.value,
                                                        )
                                                    }
                                                    required
                                                />
                                            )}
                                            <InputError
                                                message={errors.region}
                                            />
                                        </div>
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="endpoint">
                                            Endpoint URL
                                        </Label>
                                        <Input
                                            id="endpoint"
                                            name="endpoint"
                                            value={endpoint}
                                            onChange={(event) =>
                                                setEndpoint(event.target.value)
                                            }
                                            required
                                        />
                                        <InputError message={errors.endpoint} />
                                    </div>

                                    <div className="grid gap-5 sm:grid-cols-2">
                                        <div className="grid gap-2">
                                            <Label htmlFor="bucket">
                                                Bucket
                                            </Label>
                                            <Input
                                                id="bucket"
                                                name="bucket"
                                                defaultValue={
                                                    destination?.bucket
                                                }
                                                placeholder="my-backups"
                                                required
                                            />
                                            <InputError
                                                message={errors.bucket}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="path_prefix">
                                                Folder in bucket{' '}
                                                <span className="font-normal text-muted-foreground">
                                                    (optional)
                                                </span>
                                            </Label>
                                            <Input
                                                id="path_prefix"
                                                name="path_prefix"
                                                defaultValue={
                                                    destination?.path_prefix ??
                                                    ''
                                                }
                                                placeholder="database-backups"
                                            />
                                            <InputError
                                                message={errors.path_prefix}
                                            />
                                        </div>
                                    </div>

                                    <label className="flex items-start gap-3 text-sm">
                                        <Checkbox
                                            name="use_path_style_endpoint"
                                            value="1"
                                            checked={pathStyle}
                                            onCheckedChange={(checked) =>
                                                setPathStyle(checked === true)
                                            }
                                            className="mt-0.5"
                                        />
                                        <span>
                                            <span className="font-medium">
                                                Use path-style URLs
                                            </span>
                                            <span className="block text-muted-foreground">
                                                Needed for MinIO and some
                                                self-hosted storage. Leave off
                                                for DigitalOcean, R2, B2 and
                                                AWS.
                                            </span>
                                        </span>
                                    </label>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader>
                                    <CardTitle>Access keys</CardTitle>
                                    <CardDescription>
                                        {isEditing
                                            ? `Current key ends in ${destination.access_key_hint.replace('••••', '')}. Leave both empty to keep it.`
                                            : 'The key needs permission to list, read, write and delete objects in the bucket.'}
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="grid gap-5 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="access_key">
                                            Access key
                                        </Label>
                                        <Input
                                            id="access_key"
                                            name="access_key"
                                            autoComplete="off"
                                            required={!isEditing}
                                            placeholder={
                                                isEditing
                                                    ? 'Keep current key'
                                                    : ''
                                            }
                                        />
                                        <InputError
                                            message={errors.access_key}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="secret_key">
                                            Secret key
                                        </Label>
                                        <PasswordInput
                                            id="secret_key"
                                            name="secret_key"
                                            autoComplete="new-password"
                                            required={!isEditing}
                                            placeholder={
                                                isEditing
                                                    ? 'Keep current secret'
                                                    : ''
                                            }
                                        />
                                        <InputError
                                            message={errors.secret_key}
                                        />
                                    </div>
                                </CardContent>
                            </Card>

                            <div className="flex items-center gap-3">
                                <Button disabled={processing}>
                                    {isEditing ? 'Save changes' : 'Add storage'}
                                </Button>
                                <Button variant="ghost" asChild>
                                    <Link href={index()}>Cancel</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

BackupDestinationForm.layout = {
    breadcrumbs: [{ title: 'Storage', href: index() }],
};
