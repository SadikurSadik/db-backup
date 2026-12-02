<?php

namespace App\Http\Resources;

use App\Models\BackupPlan;
use App\Services\Backup\ScheduleDescriber;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin BackupPlan
 */
class BackupPlanResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'database_server_id' => $this->database_server_id,
            'backup_destination_id' => $this->backup_destination_id,
            'database_name' => $this->database_name,
            'folder' => $this->folder,
            'format' => $this->format->value,
            'format_label' => $this->format->label(),
            'schedule' => $this->schedule,
            'schedule_description' => ScheduleDescriber::describe($this->schedule),
            'next_run_at' => $this->nextRunAt()?->toIso8601String(),
            'keep_last' => $this->keep_last,
            'single_transaction' => $this->single_transaction,
            'include_routines' => $this->include_routines,
            'excluded_tables' => $this->excluded_tables ?? [],
            'excluded_table_data' => $this->excluded_table_data ?? [],
            'is_active' => $this->is_active,
            'storage_directory' => $this->whenLoaded('backupDestination', fn (): string => $this->storageDirectory()),
            'database_server' => $this->whenLoaded('databaseServer', fn (): array => [
                'id' => $this->databaseServer->id,
                'name' => $this->databaseServer->name,
                'host' => $this->databaseServer->host,
            ]),
            'backup_destination' => $this->whenLoaded('backupDestination', fn (): array => [
                'id' => $this->backupDestination->id,
                'name' => $this->backupDestination->name,
                'bucket' => $this->backupDestination->bucket,
            ]),
            'latest_run' => BackupRunResource::make($this->whenLoaded('latestRun')),
            'stored_backups_count' => $this->whenCounted('storedBackups'),
            'stored_backups_size' => $this->whenAggregated('storedBackups', 'file_size', 'sum', fn ($sum): int => (int) $sum, 0),
        ];
    }
}
