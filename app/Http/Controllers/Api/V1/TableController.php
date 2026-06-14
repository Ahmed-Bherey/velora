<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\TableStatus;
use App\Events\TableStatusChanged;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Table\BulkUpdateLayoutRequest;
use App\Http\Requests\Table\StoreTableRequest;
use App\Http\Requests\Table\UpdateTablePositionRequest;
use App\Http\Resources\Table\TableResource;
use App\Models\Hall;
use App\Models\Table;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TableController extends Controller
{
    public function index(Hall $hall): JsonResponse
    {
        $tables = $hall->tables()->get();

        return ApiResponse::success(TableResource::collection($tables), 'Tables retrieved.');
    }

    public function show(Hall $hall, Table $table): JsonResponse
    {
        if ($table->hall_id !== $hall->id) {
            return ApiResponse::notFound('Table not found in this hall.');
        }

        return ApiResponse::success(new TableResource($table), 'Table retrieved.');
    }

    public function store(StoreTableRequest $request, Hall $hall): JsonResponse
    {
        $this->authorize('update', $hall->branch->restaurant);

        $table = $hall->tables()->create($request->validated());

        return ApiResponse::created(new TableResource($table->fresh()), 'Table created successfully.');
    }

    public function update(Request $request, Hall $hall, Table $table): JsonResponse
    {
        $this->authorize('update', $hall->branch->restaurant);

        if ($table->hall_id !== $hall->id) {
            return ApiResponse::notFound('Table not found in this hall.');
        }

        $validated = $request->validate([
            'name'       => ['sometimes', 'string', 'max:100'],
            'capacity'   => ['sometimes', 'integer', 'min:1', 'max:100'],
            'shape'      => ['sometimes', Rule::enum(\App\Enums\TableShape::class)],
            'x_position' => ['nullable', 'numeric'],
            'y_position' => ['nullable', 'numeric'],
            'width'      => ['nullable', 'numeric', 'min:10'],
            'height'     => ['nullable', 'numeric', 'min:10'],
            'rotation'   => ['nullable', 'numeric', 'between:0,360'],
            'is_vip'     => ['nullable', 'boolean'],
        ]);

        $table->update($validated);

        return ApiResponse::success(new TableResource($table->fresh()), 'Table updated successfully.');
    }

    public function destroy(Request $request, Hall $hall, Table $table): JsonResponse
    {
        $this->authorize('delete', $hall->branch->restaurant);

        if ($table->hall_id !== $hall->id) {
            return ApiResponse::notFound('Table not found in this hall.');
        }

        $table->delete();

        return ApiResponse::noContent('Table deleted successfully.');
    }

    /**
     * Update only the visual position/size/rotation of a single table.
     */
    public function updatePosition(UpdateTablePositionRequest $request, Hall $hall, Table $table): JsonResponse
    {
        $this->authorize('update', $hall->branch->restaurant);

        if ($table->hall_id !== $hall->id) {
            return ApiResponse::notFound('Table not found in this hall.');
        }

        $table->update($request->validated());

        return ApiResponse::success(new TableResource($table->fresh()), 'Table position updated.');
    }

    /**
     * Bulk update positions/sizes for all tables in a hall (drag-and-drop layout save).
     */
    public function bulkUpdateLayout(BulkUpdateLayoutRequest $request, Hall $hall): JsonResponse
    {
        $this->authorize('update', $hall->branch->restaurant);

        DB::transaction(function () use ($request, $hall) {
            foreach ($request->tables as $item) {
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

        return ApiResponse::success(
            TableResource::collection($hall->tables()->get()),
            'Layout updated successfully.'
        );
    }

    /**
     * Update the operational status of a table.
     */
    public function updateStatus(Request $request, Hall $hall, Table $table): JsonResponse
    {
        $this->authorize('update', $hall->branch->restaurant);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(TableStatus::class)],
        ]);

        $newStatus = TableStatus::from($validated['status']);
        $table->update(['status' => $newStatus]);

        event(new TableStatusChanged($table, $newStatus));

        return ApiResponse::success(new TableResource($table->fresh()), 'Table status updated.');
    }
}
