<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Role;
use App\Enums\TypeAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\AppareilResource;
use App\Models\Appareil;
use App\Services\Journal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class AppareilController extends Controller
{
    /** Admin : tous ; délégué : les téléphones de ses agents ; autres : les siens. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $q = Appareil::with('user')->latest('updated_at');

        match ($user->role) {
            Role::Admin => null,
            Role::Delegue => $q->whereHas('user', fn ($u) => $u->where('role', Role::Agent)->where('arrondissement_id', $user->arrondissement_id)),
            default => $q->where('user_id', $user->id),
        };
        if ($request->filled('user_uuid')) {
            $q->whereHas('user', fn ($u) => $u->where('uuid', $request->input('user_uuid')));
        }
        $request->boolean('revoques') ? $q->whereNotNull('revoque_at') : $q->whereNull('revoque_at');

        return AppareilResource::collection($q->paginate(min((int) $request->input('per_page', 20), 100)));
    }

    /** Révocation : le téléphone reçoit 401 SESSION_REVOQUEE à son prochain appel et efface ses données. */
    public function destroy(Appareil $appareil): Response
    {
        Gate::authorize('revoquer', $appareil);
        $appareil->update(['revoque_at' => now()]);
        Journal::ecrire(TypeAction::Revocation, $appareil, ['user_id' => $appareil->user_id]);

        return response()->noContent();
    }

    public function fcmToken(Request $request): Response
    {
        $donnees = $request->validate([
            'appareil_uuid' => ['required', 'uuid'],
            'fcm_token' => ['required', 'string', 'max:255'],
        ]);
        $appareil = Appareil::where('uuid', $donnees['appareil_uuid'])->firstOrFail();
        Gate::authorize('update', $appareil);
        $appareil->update(['fcm_token' => $donnees['fcm_token']]);

        return response()->noContent();
    }
}
