<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Article;
use App\Models\Redirect;
use App\Services\Site\ContentReader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Redirections et normalisation des adresses publiques (SRS-SEO-12 et -19, plan 5.4) :
 * barre finale, `.html`, majuscules et `//` sont redirigés en 301 vers la forme canonique ; la table `redirects` est
 * consultée d'abord (301/302/307/308, ou 410 « disparue »), les chaînes sont suivies jusqu'à leur cible finale (sans boucle).
 */
final class RedirectResolver
{
    public const STATUSES = [301, 302, 307, 308, 410];

    private const MAX_HOPS = 5;

    /** Forme canonique d'un chemin : minuscules, sans barre finale ni `//`, sans `index.php`. L'accueil reste « / ». */
    public static function normalize(string $path): string
    {
        $path = (string) preg_replace('~^/index\.php(?=/|$)~i', '', '/'.ltrim($path, '/'));
        $path = (string) preg_replace('~/+~', '/', mb_strtolower($path));
        $path = rtrim($path, '/');

        return $path === '' ? '/' : $path;
    }

    /** Chemin sans l'extension `.html` du statique (la table `redirects` garde les règles avec `.html`). */
    public static function withoutHtml(string $path): string
    {
        $path = (string) preg_replace('~/index\.html?$~i', '', $path);
        $path = (string) preg_replace('~\.html?$~i', '', $path);

        return $path === '' ? '/' : $path;
    }

    /**
     * Décide quoi faire d'une requête GET : null (rien), ['status' => 301, 'to' => '/…'] ou ['status' => 410, 'to' => null].
     *
     * @return array{status: int, to: ?string}|null
     */
    public function resolve(Request $request): ?array
    {
        $original = $request->getPathInfo();
        $normal = self::normalize($original);
        $query = $request->getQueryString();

        $rule = $this->find($normal);
        if ($rule !== null) {
            $final = $this->follow($rule);
            if ($final['status'] === 410) {
                return ['status' => 410, 'to' => null];
            }

            return ['status' => $final['status'], 'to' => $final['to'].($query ? '?'.$query : '')];
        }

        $clean = self::withoutHtml($normal);
        if ($clean === $original || ($clean === '/' && $original === '/')) {
            return null;
        }
        // Forme non canonique : redirigée seulement si la forme canonique existe (sinon 404 normale).
        if (! $this->canonicalExists($clean)) {
            return null;
        }

        return ['status' => 301, 'to' => $clean.($query ? '?'.$query : '')];
    }

    /** Valide une règle à l'enregistrement : statut autorisé, chemins absolus, pas de boucle ni de chaîne circulaire. */
    public static function assertValid(string $from, string $to, int $status, ?int $ignoreId = null): void
    {
        $errors = [];
        if (! in_array($status, self::STATUSES, true)) {
            $errors['status_code'] = 'Statut non autorisé (301, 302, 307, 308 ou 410).';
        }
        if (! str_starts_with($from, '/') || str_contains($from, '?')) {
            $errors['from_path'] = 'L’adresse de départ doit commencer par « / » et ne pas contenir de paramètre.';
        }
        if ($status !== 410 && ! str_starts_with($to, '/') && ! preg_match('~^https?://~i', $to)) {
            $errors['to_path'] = 'La destination doit être une adresse interne (« /… ») ou une URL absolue.';
        }
        if ($errors === [] && $status !== 410) {
            $seen = [self::normalize($from) => true];
            $next = $to;
            for ($i = 0; $i < self::MAX_HOPS * 2; $i++) {
                $key = self::normalize(self::withoutHtml((string) parse_url($next, PHP_URL_PATH)));
                if (isset($seen[$key]) && ! preg_match('~^https?://~i', $next)) {
                    $errors['to_path'] = 'Cette redirection crée une boucle.';
                    break;
                }
                $rule = Redirect::query()->where('is_active', true)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->where('from_path', $key)->first();
                if ($rule === null || $rule->status_code === 410) {
                    break;
                }
                $seen[$key] = true;
                $next = $rule->to_path;
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** Compte le passage (sans déclencher les observateurs, donc sans vider le cache de contenu). Incrément en base : le cache ne porte pas le compteur. */
    public function hit(int $id): void
    {
        Redirect::query()->whereKey($id)->update(['hits' => DB::raw('hits + 1'), 'last_hit_at' => now()]);
    }

    /** Règles actives lues dans le cache de contenu : une requête SQL seulement après une modification (phase 9). */
    private function rules(): array
    {
        return app(ContentReader::class)->redirectRules();
    }

    /** @return array{id: int, status: int, to: string}|null */
    private function find(string $normal): ?array
    {
        return $this->rules()[$normal] ?? null;
    }

    /**
     * @param  array{id: int, status: int, to: string}  $first
     * @return array{status: int, to: string}
     */
    private function follow(array $first): array
    {
        $this->hit($first['id']);
        $status = $first['status'];
        $to = $first['to'];
        for ($i = 0; $i < self::MAX_HOPS; $i++) {
            if ($status === 410 || preg_match('~^https?://~i', $to)) {
                break;
            }
            $next = $this->find(self::normalize($to));
            if ($next === null || $next['to'] === $to) {
                break;
            }
            $status = $next['status'] === 410 ? 410 : $status;
            $to = $next['to'];
        }

        return ['status' => $status, 'to' => $to];
    }

    /** La forme canonique répond-elle autrement que par une 404 ? (`/{slug}` accepte tout slug : on vérifie le contenu.) */
    private function canonicalExists(string $path): bool
    {
        $reader = app(ContentReader::class);
        if (preg_match('~^/evenements/([a-z0-9-]+)$~', $path, $m) === 1) {
            return $reader->event($m[1]) !== null;
        }
        if (preg_match('~^/actualites/([a-z0-9-]+)$~', $path, $m) === 1) {
            return Article::query()->published()->where('slug', $m[1])->exists();
        }
        if (preg_match('~^/([a-z0-9-]+)$~', $path, $m) === 1 && ! in_array($m[1], ['contact', 'actualites'], true)) {
            return $reader->page($m[1]) !== null || $reader->legal($m[1]) !== null;
        }

        return $this->routeExists($path);
    }

    private function routeExists(string $path): bool
    {
        try {
            app('router')->getRoutes()->match(Request::create($path));

            return true;
        } catch (HttpExceptionInterface) {
            return false;
        }
    }
}
