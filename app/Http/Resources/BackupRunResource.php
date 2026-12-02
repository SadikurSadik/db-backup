<?php

namespace App\Http\Resources;

use App\Models\BackupRun;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin BackupRun
 */
class BackupRunResource extends JsonResource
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
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'trigger' => $this->trigger->value,
            'file_name' => $this->file_path !== null ? basename($this->file_path) : null,
            'file_path' => $this->file_path,
            'file_size' => $this->file_size,
            'checksum' => $this->checksum,
            'started_at' => $this->started_at?->toIso8601String(),
            'finished_at' => $this->finished_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'duration_seconds' => $this->durationInSeconds(),
            'error' => $this->error,
            'pruned_at' => $this->pruned_at?->toIso8601String(),
            'is_downloadable' => $this->isDownloadable(),
            'plan' => $this->whenLoaded('backupPlan', fn (): array => [
                'id' => $this->backupPlan->id,
                'name' => $this->backupPlan->name,
            ]),
        ];
    }
}
