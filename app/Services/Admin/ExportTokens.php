<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Exports CSV sécurisés (plan 8.9, MBR-4) : la demande (permission + mot de passe récent, vérifiés par l'écran qui l'appelle)
 * dépose un jeton à usage unique ; le téléchargement se fait par une adresse SIGNÉE valable 10 minutes, réservée à l'utilisateur
 * qui l'a demandée. Le jeton est consommé au premier téléchargement.
 */
final class ExportTokens
{
    public const MINUTES = 10;

    /** @param  array<string, mixed>  $context  filtres de la liste (jamais de texte de recherche journalisé) */
    public function issue(User $user, string $kind, array $context = []): string
    {
        $token = Str::random(40);
        Cache::put('export.'.$token, ['user' => $user->id, 'kind' => $kind, 'context' => $context], now()->addMinutes(self::MINUTES));

        return URL::temporarySignedRoute('admin.exports.download', now()->addMinutes(self::MINUTES), ['token' => $token]);
    }

    /** @return array{user: int, kind: string, context: array<string, mixed>}|null */
    public function consume(string $token): ?array
    {
        /** @var array{user: int, kind: string, context: array<string, mixed>}|null $payload */
        $payload = Cache::pull('export.'.$token);

        return $payload;
    }
}
