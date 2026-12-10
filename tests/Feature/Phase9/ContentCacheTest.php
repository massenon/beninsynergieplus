<?php

declare(strict_types=1);

namespace Tests\Feature\Phase9;

use App\Models\Redirect;
use App\Services\Site\ContentReader;
use Illuminate\Support\Facades\DB;

/** Cache de contenu (tâche 9.2) : résultats « absent » retenus, redirections lues dans le cache, invalidation à l'écriture. */
class ContentCacheTest extends Phase9TestCase
{
    public function test_un_resultat_null_est_mis_en_cache(): void
    {
        $reader = app(ContentReader::class);
        $calls = 0;
        $this->assertNull($reader->cached('essai.absent', function () use (&$calls) {
            $calls++;

            return null;
        }));
        $this->assertNull($reader->cached('essai.absent', function () use (&$calls) {
            $calls++;

            return null;
        }));
        $this->assertSame(1, $calls);
    }

    public function test_les_redirections_sont_lues_dans_le_cache_et_comptees_en_base(): void
    {
        $rule = Redirect::create(['from_path' => '/ancienne-page', 'to_path' => '/contact', 'status_code' => 301, 'is_active' => true]);
        $this->get('/ancienne-page')->assertStatus(301)->assertRedirect('/contact');

        DB::enableQueryLog();
        $this->get('/ancienne-page')->assertStatus(301);
        $selects = collect(DB::getQueryLog())->filter(fn (array $q): bool => str_starts_with(strtolower($q['query']), 'select'))->count();
        $this->assertSame(0, $selects, 'la règle vient du cache');
        $this->assertSame(2, (int) $rule->fresh()->hits, 'le compteur s’incrémente en base même avec la règle en cache');
    }

    public function test_modifier_une_redirection_vide_le_cache(): void
    {
        $rule = Redirect::create(['from_path' => '/vieille', 'to_path' => '/contact', 'status_code' => 301, 'is_active' => true]);
        $this->get('/vieille')->assertRedirect('/contact');
        $rule->update(['to_path' => '/actualites']);
        $this->get('/vieille')->assertRedirect('/actualites');
        $rule->update(['is_active' => false]);
        $this->get('/vieille')->assertNotFound();
    }
}
