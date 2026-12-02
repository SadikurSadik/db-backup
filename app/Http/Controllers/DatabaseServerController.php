<?php

namespace App\Http\Controllers;

use App\Enums\DatabaseDriver;
use App\Http\Requests\Backup\DatabaseServerRequest;
use App\Http\Resources\DatabaseServerResource;
use App\Models\DatabaseServer;
use App\Services\Backup\DatabaseServerInspector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class DatabaseServerController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('database-servers/index', [
            'servers' => DatabaseServerResource::collection(
                DatabaseServer::query()->withCount('backupPlans')->orderBy('name')->get(),
            ),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('database-servers/form', [
            'server' => null,
            'drivers' => $this->drivers(),
        ]);
    }

    public function store(DatabaseServerRequest $request): RedirectResponse
    {
        $server = DatabaseServer::query()->create($request->serverAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Database server added. Test the connection to make sure it works.')]);

        return to_route('database-servers.index', ['highlight' => $server->id]);
    }

    public function edit(DatabaseServer $databaseServer): Response
    {
        return Inertia::render('database-servers/form', [
            'server' => DatabaseServerResource::make($databaseServer),
            'drivers' => $this->drivers(),
        ]);
    }

    public function update(DatabaseServerRequest $request, DatabaseServer $databaseServer): RedirectResponse
    {
        $databaseServer->update($request->serverAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Database server updated.')]);

        return to_route('database-servers.index');
    }

    public function destroy(DatabaseServer $databaseServer): RedirectResponse
    {
        if ($databaseServer->backupPlans()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Delete or move the backup plans that use this server first.')]);

            return back();
        }

        $databaseServer->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Database server deleted.')]);

        return to_route('database-servers.index');
    }

    /**
     * Connect to the server and report how many databases the user can see.
     */
    public function test(DatabaseServer $databaseServer, DatabaseServerInspector $inspector): RedirectResponse
    {
        try {
            $databases = $inspector->databases($databaseServer);

            Inertia::flash('toast', [
                'type' => 'success',
                'message' => trans_choice('Connected. :count database is available.|Connected. :count databases are available.', count($databases), ['count' => count($databases)]),
            ]);
        } catch (Throwable $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Connection failed: :error', ['error' => Str::limit($exception->getMessage(), 300)])]);
        }

        return back();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    protected function drivers(): array
    {
        return array_map(
            fn (DatabaseDriver $driver): array => ['value' => $driver->value, 'label' => $driver->label()],
            DatabaseDriver::cases(),
        );
    }
}
