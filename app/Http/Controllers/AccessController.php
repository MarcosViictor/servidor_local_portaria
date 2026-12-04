<?php

namespace App\Http\Controllers;

use App\Enums\AccessDecision;
use App\Services\Access\AccessGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccessController extends Controller
{
    public function __construct(private AccessGatewayService $gateway) {}

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['tag_code' => 'required|string']);

        $portariaId = (int) config('central.portaria_id');
        $result = $this->gateway->handle($data['tag_code'], $portariaId);

        $response = [
            'decision' => $result->decision->value,
            'open' => $result->decision === AccessDecision::Allowed,
        ];

        if ($result->denyReason !== null) {
            $response['reason'] = $result->denyReason;
        }

        return response()->json($response);
    }
}
