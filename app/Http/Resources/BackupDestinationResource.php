<?php

namespace App\Http\Resources;

use App\Models\BackupDestination;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin BackupDestination
 */
class BackupDestinationResource extends JsonResource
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
            'endpoint' => $this->endpoint,
            'region' => $this->region,
            'bucket' => $this->bucket,
            'path_prefix' => $this->path_prefix,
            'use_path_style_endpoint' => $this->use_path_style_endpoint,
            'access_key_hint' => '••••'.substr((string) $this->access_key, -4),
            'backup_plans_count' => $this->whenCounted('backupPlans'),
        ];
    }
}
