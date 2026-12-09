<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Enums\DonationGateway;
use App\Http\Controllers\Controller;
use App\Services\Donations\DonationService;
use App\Services\Donations\GatewayManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Webhooks des passerelles (SQUELETTE, passerelles non actives). 404 si la passerelle n'est pas activée ET configurée ;
 * 401 si la signature est invalide (vérifiée sur le CORPS BRUT) ; un don ne change d'état qu'après cette vérification.
 * Aucune donnée personnelle n'est journalisée.
 */
class DonationWebhookController extends Controller
{
    public function __invoke(Request $request, GatewayManager $gateways, DonationService $donations, string $gateway): JsonResponse
    {
        $key = DonationGateway::tryFrom($gateway);
        abort_if($key === null || $key === DonationGateway::RecordOnly, 404);
        $adapter = $gateways->get($key);
        abort_unless($adapter->isEnabled(), 404);

        $headers = array_map(fn (array $v): string => (string) ($v[0] ?? ''), $request->headers->all());
        if (! $adapter->verifySignature($request->getContent(), $headers)) {
            Log::warning('Webhook de don refusé : signature invalide', ['gateway' => $key->value]);

            return response()->json(['message' => 'Signature invalide.'], 401);
        }

        try {
            $donations->applyGatewayResult($key, $adapter->handleNotification((array) $request->json()->all(), $headers));
        } catch (Throwable $e) {
            Log::warning('Webhook de don : traitement impossible', ['gateway' => $key->value, 'exception' => $e::class]);

            return response()->json(['message' => 'Traitement impossible.'], 500);
        }

        return response()->json(['ok' => true]);
    }
}
