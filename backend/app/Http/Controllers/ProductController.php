<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class ProductController extends Controller
{
    #[OA\Get(
        path: '/products',
        operationId: 'getProducts',
        description: 'Retrieve a paginated list of products with optional search and sorting.',
        summary: 'Get products',
        security: [['jwt' => []]],
        tags: ['Products'],
        parameters: [
            new OA\Parameter(name: 'search', in: 'query', description: 'Search term for product name or description', required: false, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'sort_by', in: 'query', description: 'Field to sort by', required: false, schema: new OA\Schema(type: 'string', default: 'id', enum: ['id', 'name', 'price', 'created_at'])),
            new OA\Parameter(name: 'sort_direction', in: 'query', description: 'Sort direction', required: false, schema: new OA\Schema(type: 'string', default: 'asc', enum: ['asc', 'desc'])),
            new OA\Parameter(name: 'page', in: 'query', description: 'Pagination page number', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, default: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', description: 'Number of products per page', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100, default: 10)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Products retrieved successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(
                            property: 'products',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Product')),
                                new OA\Property(property: 'current_page', type: 'integer'),
                                new OA\Property(property: 'per_page', type: 'integer'),
                                new OA\Property(property: 'total', type: 'integer'),
                            ]
                        ),
                        new OA\Property(property: 'categories', type: 'array', items: new OA\Items(ref: '#/components/schemas/Category')),
                    ]
                )
            ),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['categories', 'discounts']);

        // Search
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'id');
        $sortDirection = $request->get('sort_direction', 'asc');
        $allowedSorts = ['id', 'name', 'price', 'created_at'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortDirection);
        }

        $perPage = min(max((int) $request->get('per_page', 10), 1), 100);
        $products = $query->paginate($perPage);

        // Add categories to response
        $categories = \App\Models\Category::with('children')->whereNull('parent_id')->get();

        return response()->json([
            'products' => $products,
            'categories' => $categories,
        ]);
    }

    #[OA\Post(
        path: '/products',
        operationId: 'createProduct',
        description: 'Create a new product with the provided data.',
        summary: 'Create product',
        security: [['jwt' => []]],
        tags: ['Products'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'price'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Laptop'),
                    new OA\Property(property: 'description', type: 'string', nullable: true, example: 'A powerful laptop'),
                    new OA\Property(property: 'price', type: 'number', format: 'float', minimum: 0, example: 999.99),
                ],
                type: 'object'
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Product created successfully', content: new OA\JsonContent(ref: '#/components/schemas/Product')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
        ]);

        $product = Product::create($validated);

        return response()->json($product, 201);
    }

    #[OA\Get(
        path: '/products/{product}',
        operationId: 'getProduct',
        description: 'Retrieve a single product with categories, discounts, and calculated pricing.',
        summary: 'Get product',
        security: [['jwt' => []]],
        tags: ['Products'],
        parameters: [
            new OA\Parameter(name: 'product', in: 'path', description: 'Product ID', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Product retrieved successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'product', ref: '#/components/schemas/Product'),
                        new OA\Property(
                            property: 'pricing',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'original_price', type: 'number', format: 'float'),
                                new OA\Property(property: 'total_discount', type: 'number', format: 'float'),
                                new OA\Property(property: 'final_price', type: 'number', format: 'float'),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(response: 404, description: 'Product not found', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        ]
    )]
    public function show(Product $product): JsonResponse
    {
        $product->load(['categories', 'discounts']);

        // Calculate discounts
        $originalPrice = $product->price;
        $discounts = $product->discounts;
        $totalDiscount = 0;

        foreach ($discounts as $discount) {
            if ($discount->type->value === 'percentage') {
                $totalDiscount += $originalPrice * ($discount->value / 100);
            } else {
                $totalDiscount += $discount->value;
            }
        }

        $finalPrice = max(0, $originalPrice - $totalDiscount);

        return response()->json([
            'product' => $product,
            'pricing' => [
                'original_price' => $originalPrice,
                'total_discount' => $totalDiscount,
                'final_price' => $finalPrice,
            ],
        ]);
    }

    #[OA\Put(
        path: '/products/{product}',
        operationId: 'updateProduct',
        description: 'Update an existing product with the provided data.',
        summary: 'Update product',
        security: [['jwt' => []]],
        tags: ['Products'],
        parameters: [
            new OA\Parameter(name: 'product', in: 'path', description: 'Product ID', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'price'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Updated Laptop'),
                    new OA\Property(property: 'description', type: 'string', nullable: true, example: 'An updated powerful laptop'),
                    new OA\Property(property: 'price', type: 'number', format: 'float', minimum: 0, example: 1299.99),
                ],
                type: 'object'
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Product updated successfully', content: new OA\JsonContent(ref: '#/components/schemas/Product')),
            new OA\Response(response: 404, description: 'Product not found', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ]
    )]
    public function update(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'category_ids' => 'sometimes|array',
            'category_ids.*' => 'integer|exists:categories,id',
        ]);

        $categoryIds = $validated['category_ids'] ?? null;
        unset($validated['category_ids']);

        $product->update($validated);

        if ($categoryIds !== null) {
            $product->categories()->sync($categoryIds);
        }

        return response()->json($product->load(['categories', 'discounts']));
    }

    public function syncCategories(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'category_ids' => 'array',
            'category_ids.*' => 'integer|exists:categories,id',
        ]);

        $product->categories()->sync($validated['category_ids'] ?? []);

        return response()->json($product->load(['categories', 'discounts']));
    }

    #[OA\Delete(
        path: '/products/{product}',
        operationId: 'deleteProduct',
        description: 'Delete an existing product.',
        summary: 'Delete product',
        security: [['jwt' => []]],
        tags: ['Products'],
        parameters: [
            new OA\Parameter(name: 'product', in: 'path', description: 'Product ID', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Product deleted successfully', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
            new OA\Response(response: 404, description: 'Product not found', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        ]
    )]
    public function destroy(Product $product): JsonResponse
    {
        $product->delete();

        return response()->json(['message' => 'Product deleted']);
    }
}
