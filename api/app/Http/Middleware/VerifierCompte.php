<?php

namespace App\Http\Middleware;

use App\Models\Appareil;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Après auth:sanctum, sur toutes les routes protégées :
 * - appareil révoqué (téléphone perdu, agent parti) → 401 SESSION_REVOQUEE, et le jeton est supprimé ;
 * - compte désactivé → 403.
 */
class VerifierCompte
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $jeton = $user?->currentAccessToken();

        if ($jeton instanceof PersonalAccessToken) {
            $appareil = Appareil::where('token_id', $jeton->getKey())->first();
            if ($appareil?->revoque_at) {
                $jeton->delete();
                $appareil->update(['token_id' => null]);

                return response()->json(['message' => __('Session révoquée.'), 'code' => 'SESSION_REVOQUEE'], 401);
            }
        }

        if ($user && ! $user->actif) {
            if ($jeton instanceof PersonalAccessToken) {
                $jeton->delete();
            }

            return response()->json(['message' => __('Ce compte est désactivé.')], 403);
        }

        return $next($request);
    }
}
