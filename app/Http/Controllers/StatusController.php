<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Statuses\CreateStatusAction;
use App\Actions\Statuses\DeleteStatusAction;
use App\Actions\Statuses\UpdateStatusAction;
use App\Enums\StageKey;
use App\Http\Requests\Statuses\StoreStatusRequest;
use App\Http\Requests\Statuses\UpdateStatusRequest;
use App\Models\Status;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class StatusController extends Controller
{
    public function store(StoreStatusRequest $request, CreateStatusAction $create): JsonResponse
    {
        $status = $create->execute(
            $request->user(),
            $request->validated('name'),
            StageKey::from($request->validated('stage_key')),
        );

        return response()->json([
            'message' => __('master.status_created'),
            'data' => $this->payload($status),
        ], 201);
    }

    public function update(UpdateStatusRequest $request, Status $status, UpdateStatusAction $update): JsonResponse
    {
        $status = $update->execute($status, $request->validated('name'));

        return response()->json([
            'message' => __('master.status_updated'),
            'data' => $this->payload($status),
        ]);
    }

    public function destroy(Status $status, DeleteStatusAction $delete): JsonResponse
    {
        Gate::authorize('delete', $status);

        $result = $delete->execute($status);

        return response()->json([
            'message' => __("master.status_{$result->value}"), // status_deleted / status_archived
            'data' => ['result' => $result->value],
        ]);
    }

    /**
     * @return array{id: int, name: string, stage_key: string, sort_order: int}
     */
    private function payload(Status $status): array
    {
        return [
            'id' => $status->id,
            'name' => $status->name,
            'stage_key' => $status->stage_key->value,
            'sort_order' => $status->sort_order,
        ];
    }
}
