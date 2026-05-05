<?php

namespace App\Http\Controllers;

use App\Enums\DiscountType;
use App\Models\Discount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class DiscountController extends Controller
{
    #[OA\Get(
        path: '/discounts',
        operationId: 'getDiscounts',
        description: 'Retrieve a paginated list of discounts with optional search and sorting.',
        summary: 'Get discounts',
        security: [['jwt' => []]],
        tags: ['Discounts'],
        parameters: [
            new OA\Parameter(name: 'search', in: 'query', description: 'Search term for discount title', required: false, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'sort_by', in: 'query', description: 'Field to sort by', required: false, schema: new OA\Schema(type: 'string', default: 'id', enum: ['id', 'title', 'type', 'value', 'created_at'])),
            new OA\Parameter(name: 'sort_direction', in: 'query', description: 'Sort direction', required: false, schema: new OA\Schema(type: 'string', default: 'asc', enum: ['asc', 'desc'])),
            new OA\Parameter(name: 'page', in: 'query', description: 'Pagination page number', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, default: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', description: 'Number of discounts per page', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100, default: 10)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Discounts retrieved successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Discount')),
                        new OA\Property(property: 'current_page', type: 'integer'),
                        new OA\Property(property: 'per_page', type: 'integer'),
                        new OA\Property(property: 'total', type: 'integer'),
                    ]
                )
            ),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $query = Discount::query();

        // Search
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where('title', 'like', "%{$search}%");
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'id');
        $sortDirection = $request->get('sort_direction', 'asc');
        $allowedSorts = ['id', 'title', 'type', 'value', 'created_at'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortDirection);
        }

        $perPage = min(max((int) $request->get('per_page', 10), 1), 100);
        $discounts = $query->paginate($perPage);

        return response()->json($discounts);
    }

    #[OA\Post(
        path: '/discounts',
        operationId: 'createDiscount',
        description: 'Create a new discount with the provided data.',
        summary: 'Create discount',
        security: [['jwt' => []]],
        tags: ['Discounts'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['title', 'type', 'value'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', maxLength: 255, example: 'Spring Sale'),
                    new OA\Property(property: 'type', type: 'string', enum: ['percentage', 'fixed'], example: 'percentage'),
                    new OA\Property(property: 'value', type: 'number', format: 'float', minimum: 0, example: 10),
                ],
                type: 'object'
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Discount created successfully', content: new OA\JsonContent(ref: '#/components/schemas/Discount')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|in:percentage,fixed',
            'value' => 'required|numeric|min:0',
        ]);

        $validated['type'] = DiscountType::from($validated['type']);

        $discount = Discount::create($validated);

        return response()->json($discount, 201);
    }

    #[OA\Get(
        path: '/discounts/{discount}',
        operationId: 'getDiscount',
        description: 'Retrieve a single discount.',
        summary: 'Get discount',
        security: [['jwt' => []]],
        tags: ['Discounts'],
        parameters: [
            new OA\Parameter(name: 'discount', in: 'path', description: 'Discount ID', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Discount retrieved successfully', content: new OA\JsonContent(ref: '#/components/schemas/Discount')),
            new OA\Response(response: 404, description: 'Discount not found', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        ]
    )]
    public function show(Discount $discount): JsonResponse
    {
        return response()->json($discount);
    }

    #[OA\Put(
        path: '/discounts/{discount}',
        operationId: 'updateDiscount',
        description: 'Update an existing discount with the provided data.',
        summary: 'Update discount',
        security: [['jwt' => []]],
        tags: ['Discounts'],
        parameters: [
            new OA\Parameter(name: 'discount', in: 'path', description: 'Discount ID', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['title', 'type', 'value'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', maxLength: 255, example: 'Updated Spring Sale'),
                    new OA\Property(property: 'type', type: 'string', enum: ['percentage', 'fixed'], example: 'fixed'),
                    new OA\Property(property: 'value', type: 'number', format: 'float', minimum: 0, example: 25),
                ],
                type: 'object'
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Discount updated successfully', content: new OA\JsonContent(ref: '#/components/schemas/Discount')),
            new OA\Response(response: 404, description: 'Discount not found', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ]
    )]
    public function update(Request $request, Discount $discount): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|in:percentage,fixed',
            'value' => 'required|numeric|min:0',
        ]);

        $validated['type'] = DiscountType::from($validated['type']);

        $discount->update($validated);

        return response()->json($discount);
    }

    #[OA\Delete(
        path: '/discounts/{discount}',
        operationId: 'deleteDiscount',
        description: 'Delete an existing discount.',
        summary: 'Delete discount',
        security: [['jwt' => []]],
        tags: ['Discounts'],
        parameters: [
            new OA\Parameter(name: 'discount', in: 'path', description: 'Discount ID', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Discount deleted successfully', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
            new OA\Response(response: 404, description: 'Discount not found', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        ]
    )]
    public function destroy(Discount $discount): JsonResponse
    {
        $discount->delete();

        return response()->json(['message' => 'Discount deleted']);
    }
}
