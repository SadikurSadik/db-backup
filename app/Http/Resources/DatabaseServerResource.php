<?php

namespace App\Http\Resources;

use App\Models\DatabaseServer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DatabaseServer
 */
class DatabaseServerResource extends JsonResource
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
            'driver' => $this->driver->value,
            'driver_label' => $this->driver->label(),
            'host' => $this->host,
            'port' => $this->port,
            'username' => $this->username,
            'backup_plans_count' => $this->whenCounted('backupPlans'),
        ];
    }
}
