<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCourierRequest;
use App\Http\Requests\UpdateCourierRequest;
use App\Models\Courier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CourierController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'level' => ['sometimes', 'nullable', 'string', 'regex:/^\s*[1-5](\s*,\s*[1-5])*\s*$/'],
            'sort' => ['sometimes', Rule::in(['name', 'registered_at'])],
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Courier::query();

        if (! empty($filters['search'])) {
            $terms = preg_split('/\s+/', trim($filters['search']), -1, PREG_SPLIT_NO_EMPTY);

            foreach ($terms as $term) {
                $query->where('name', 'like', "%{$term}%");
            }
        }

        if (! empty($filters['level'])) {
            $levels = array_map('intval', preg_split('/\s*,\s*/', trim($filters['level'])));
            $query->whereIn('level', $levels);
        }

        $sortColumn = ($filters['sort'] ?? 'name') === 'registered_at' ? 'created_at' : 'name';
        $direction = $filters['direction'] ?? 'asc';

        $couriers = $query
            ->orderBy($sortColumn, $direction)
            ->orderBy('id')
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString();

        return response()->json($couriers);
    }

    public function store(StoreCourierRequest $request): JsonResponse
    {
        $courier = Courier::create($request->validated());

        return response()->json($courier, 201);
    }

    public function show(Courier $courier): JsonResponse
    {
        return response()->json($courier);
    }

    public function update(UpdateCourierRequest $request, Courier $courier): JsonResponse
    {
        $courier->update($request->validated());

        return response()->json($courier->refresh());
    }

    public function destroy(Courier $courier): JsonResponse
    {
        $courier->delete();

        return response()->json(null, 204);
    }
}
