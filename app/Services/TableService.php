<?php

namespace App\Services;

use App\Enums\TableStatus;
use App\Events\TableStatusChanged;
use App\Models\Hall;
use App\Models\Table;
use Illuminate\Support\Facades\DB;

class TableService
{
    public function create(Hall $hall, array $data): Table
    {
        return $hall->tables()->create(array_merge([
            'status' => TableStatus::AVAILABLE,
            'is_vip' => false,
        ], $data));
    }

    public function update(Table $table, array $data): Table
    {
        $table->update($data);
        return $table->fresh();
    }

    public function delete(Table $table): bool
    {
        // Prevent deleting a table that has active reservations
        $hasActive = $table->reservations()
            ->whereIn('status', ['pending', 'confirmed', 'checked_in'])
            ->exists();

        if ($hasActive) {
            throw new \InvalidArgumentException(
                'Cannot delete table "' . $table->name . '" — it has active reservations.'
            );
        }

        return $table->delete();
    }

    public function updatePosition(Table $table, array $position): Table
    {
        $table->update(array_filter([
            'x_position' => $position['x_position'],
            'y_position' => $position['y_position'],
            'rotation'   => $position['rotation'] ?? $table->rotation,
        ]));

        return $table->fresh();
    }

    public function bulkUpdateLayout(Hall $hall, array $tables): void
    {
        DB::transaction(function () use ($hall, $tables) {
            foreach ($tables as $item) {
                Table::where('id', $item['id'])
                     ->where('hall_id', $hall->id)
                     ->update(array_filter([
                         'x_position' => $item['x_position'],
                         'y_position' => $item['y_position'],
                         'width'      => $item['width']    ?? null,
                         'height'     => $item['height']   ?? null,
                         'rotation'   => $item['rotation'] ?? null,
                     ], fn ($v) => $v !== null));
            }
        });
    }

    public function updateStatus(Table $table, TableStatus $status): Table
    {
        $table->update(['status' => $status]);
        event(new TableStatusChanged($table, $status));
        return $table->fresh();
    }

    public function getHallLayout(Hall $hall): array
    {
        return [
            'hall'   => $hall->load('branch'),
            'tables' => $hall->tables()->get(),
        ];
    }
}
