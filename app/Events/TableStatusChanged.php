<?php

namespace App\Events;

use App\Enums\TableStatus;
use App\Models\Table;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TableStatusChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Table $table,
        public readonly TableStatus $newStatus,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("hall.{$this->table->hall_id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'table.status.changed';
    }

    public function broadcastWith(): array
    {
        return [
            'table_id'   => $this->table->id,
            'table_name' => $this->table->name,
            'status'     => $this->newStatus->value,
        ];
    }
}
