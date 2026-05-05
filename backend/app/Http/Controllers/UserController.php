<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class UserController extends Controller
{
    #[OA\Get(
        path: '/user',
        operationId: 'getAuthenticatedUser',
        description: 'Retrieve the currently JWT-authenticated user.',
        summary: 'Get authenticated user',
        security: [['jwt' => []]],
        tags: ['Authentication'],
        responses: [
            new OA\Response(response: 200, description: 'Authenticated user retrieved successfully', content: new OA\JsonContent(ref: '#/components/schemas/User')),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        ]
    )]
    public function show(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }
}
