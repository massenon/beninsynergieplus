<?php

declare(strict_types=1);

namespace Tests\Feature\Phase9;

use App\Database\RetryMySqlConnector;
use Illuminate\Support\Facades\Route;
use PDO;
use PDOException;
use Tests\TestCase;

/** Tâche 9.5 : connexion avec reprise (R-05) et page 503 « site très sollicité ». */
class ConnectionRetryTest extends TestCase
{
    private function pdoError(int $code): PDOException
    {
        $e = new PDOException("SQLSTATE[HY000] [{$code}] erreur simulée");
        $e->errorInfo = ['HY000', $code, 'erreur simulée'];

        return $e;
    }

    /** Connecteur dont les `$fail` premières tentatives échouent. */
    private function connector(int $fail, int $code): object
    {
        return new class($fail, $this->pdoError($code)) extends RetryMySqlConnector
        {
            public int $calls = 0;

            /** @var list<int> */
            public array $pauses = [];

            public function __construct(private readonly int $fail, private readonly PDOException $error) {}

            protected function pause(int $milliseconds): void
            {
                $this->pauses[] = $milliseconds;
            }

            public function createPdoConnection($dsn, $username, $password, $options): PDO
            {
                if (++$this->calls <= $this->fail) {
                    throw $this->error;
                }

                return new PDO('sqlite::memory:');
            }
        };
    }

    public function test_reprend_apres_trop_de_connexions_puis_reussit(): void
    {
        foreach ([1040, 1203, 1226, 2006] as $code) {
            $c = $this->connector(2, $code);
            $this->assertInstanceOf(PDO::class, $c->createConnection('sqlite::memory:', [], []));
            $this->assertSame(3, $c->calls, "code {$code}");
            $this->assertCount(2, $c->pauses);
            $this->assertLessThanOrEqual(1500, array_sum($c->pauses), 'patience totale ≤ 1,5 s');
        }
    }

    public function test_abandonne_apres_trois_essais_en_relancant_l_exception_d_origine(): void
    {
        $c = $this->connector(10, 1040);
        $this->expectException(PDOException::class);
        try {
            $c->createConnection('sqlite::memory:', [], []);
        } finally {
            $this->assertSame(3, $c->calls);
        }
    }

    public function test_ne_reprend_pas_sur_une_erreur_definitive(): void
    {
        $c = $this->connector(5, 1045); // accès refusé : inutile de réessayer
        try {
            $c->createConnection('sqlite::memory:', [], []);
            $this->fail('exception attendue');
        } catch (PDOException) {
            $this->assertSame(1, $c->calls);
            $this->assertSame([], $c->pauses);
        }
    }

    public function test_le_connecteur_est_branche_sur_la_fabrique_de_laravel(): void
    {
        $this->assertInstanceOf(RetryMySqlConnector::class, app('db.connector.mysql'));
    }

    public function test_saturation_repond_503_avec_retry_after_sans_fuite(): void
    {
        Route::middleware('public')->get('/__saturee', fn () => throw $this->pdoError(1040));
        Route::middleware('public')->get('/__autre-erreur', fn () => throw $this->pdoError(1064));

        $r = $this->get('/__saturee');
        $r->assertStatus(503)->assertHeader('Retry-After', '15')->assertSee('très sollicité');
        $this->assertStringNotContainsString('SQLSTATE', (string) $r->getContent());
        $this->assertStringContainsString('no-store', (string) $r->headers->get('Cache-Control'));

        $this->getJson('/__saturee')->assertStatus(503)->assertHeader('Retry-After', '15');
        // Une autre erreur SQL n'est pas prise pour une saturation
        $this->get('/__autre-erreur')->assertStatus(500);
    }
}
