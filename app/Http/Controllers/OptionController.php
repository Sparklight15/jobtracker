<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Options\CreateOptionAction;
use App\Actions\Options\DeleteOptionAction;
use App\Actions\Options\UpdateOptionAction;
use App\Enums\OptionType;
use App\Http\Requests\Options\StoreOptionRequest;
use App\Http\Requests\Options\UpdateOptionRequest;
use App\Models\Option;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class OptionController extends Controller
{
    public function store(StoreOptionRequest $request, CreateOptionAction $create): JsonResponse
    {
        $option = $create->execute(
            $request->user(),
            OptionType::from($request->validated('type')),
            $request->validated('value'),
        );

        return response()->json([
            'message' => __('master.option_created'),
            'data' => $this->payload($option),
        ], 201);
    }

    public function update(UpdateOptionRequest $request, Option $option, UpdateOptionAction $update): JsonResponse
    {
        $option = $update->execute($option, $request->validated('value'));

        return response()->json([
            'message' => __('master.option_updated'),
            'data' => $this->payload($option),
        ]);
    }

    public function destroy(Option $option, DeleteOptionAction $delete): JsonResponse
    {
        Gate::authorize('delete', $option);

        $result = $delete->execute($option);

        return response()->json([
            'message' => __("master.option_{$result->value}"), // option_deleted / option_archived
            'data' => ['result' => $result->value],
        ]);
    }

    /**
     * @return array{id: int, type: string, value: string, weight: int|null, sort_order: int}
     */
    private function payload(Option $option): array
    {
        return [
            'id' => $option->id,
            'type' => $option->type->value,
            'value' => $option->value,
            'weight' => $option->weight,
            'sort_order' => $option->sort_order,
        ];
    }
}
