<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class PingController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['data' => [
            'statut' => 'ok',
            'application' => config('app.name').' API',
            'version' => '1.0.0',
            'heure_serveur' => now()->utc()->toIso8601ZuluString(),
        ]]);
    }
}
