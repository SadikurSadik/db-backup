import { Form, Head, Link } from '@inertiajs/react';
import DatabaseServerController from '@/actions/App/Http/Controllers/DatabaseServerController';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { index } from '@/routes/database-servers';
import type { DatabaseServer, Option } from '@/types/backup';

export default function DatabaseServerForm({
    server,
    drivers,
}: {
    server: DatabaseServer | null;
    drivers: Option[];
}) {
    const isEditing = server !== null;
    const action = isEditing
        ? DatabaseServerController.update.form(server.id)
        : DatabaseServerController.store.form();

    return (
        <>
            <Head
                title={
                    isEditing ? `Edit ${server.name}` : 'Add database server'
                }
            />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={
                        isEditing
                            ? `Edit ${server.name}`
                            : 'Add a database server'
                    }
                    description="Connection details are stored encrypted. After saving, use “Test connection” to check them."
                />

                <Form
                    {...action}
                    options={{ preserveScroll: true }}
                    className="max-w-2xl"
                >
                    {({ processing, errors }) => (
                        <Card>
                            <CardHeader>
                                <CardTitle>Connection</CardTitle>
                                <CardDescription>
                                    How this app reaches the database server.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="grid gap-5">
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Name</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        defaultValue={server?.name}
                                        placeholder="Production MariaDB"
                                        required
                                        autoFocus
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="grid gap-5 sm:grid-cols-[1fr_2fr_1fr]">
                                    <div className="grid gap-2">
                                        <Label htmlFor="driver">Type</Label>
                                        <Select
                                            name="driver"
                                            defaultValue={
                                                server?.driver ??
                                                drivers[0]?.value
                                            }
                                        >
                                            <SelectTrigger
                                                id="driver"
                                                className="w-full"
                                            >
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {drivers.map((driver) => (
                                                    <SelectItem
                                                        key={driver.value}
                                                        value={driver.value}
                                                    >
                                                        {driver.label}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        <InputError message={errors.driver} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="host">Host</Label>
                                        <Input
                                            id="host"
                                            name="host"
                                            defaultValue={
                                                server?.host ?? '127.0.0.1'
                                            }
                                            placeholder="127.0.0.1 or db.example.com"
                                            required
                                        />
                                        <InputError message={errors.host} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="port">Port</Label>
                                        <Input
                                            id="port"
                                            name="port"
                                            type="number"
                                            min={1}
                                            max={65535}
                                            defaultValue={server?.port ?? 3306}
                                            required
                                        />
                                        <InputError message={errors.port} />
                                    </div>
                                </div>

                                <div className="grid gap-5 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="username">
                                            Username
                                        </Label>
                                        <Input
                                            id="username"
                                            name="username"
                                            defaultValue={server?.username}
                                            placeholder="backup"
                                            autoComplete="off"
                                            required
                                        />
                                        <InputError message={errors.username} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="password">
                                            Password
                                        </Label>
                                        <PasswordInput
                                            id="password"
                                            name="password"
                                            autoComplete="new-password"
                                            placeholder={
                                                isEditing
                                                    ? 'Leave empty to keep the current password'
                                                    : ''
                                            }
                                            required={!isEditing}
                                        />
                                        <InputError message={errors.password} />
                                    </div>
                                </div>

                                <div className="flex items-center gap-3 pt-2">
                                    <Button disabled={processing}>
                                        {isEditing
                                            ? 'Save changes'
                                            : 'Add server'}
                                    </Button>
                                    <Button variant="ghost" asChild>
                                        <Link href={index()}>Cancel</Link>
                                    </Button>
                                </div>
                            </CardContent>
                        </Card>
                    )}
                </Form>
            </div>
        </>
    );
}

DatabaseServerForm.layout = {
    breadcrumbs: [{ title: 'Database servers', href: index() }],
};
