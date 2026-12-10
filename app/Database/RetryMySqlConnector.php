<?php

declare(strict_types=1);

namespace App\Database;

use Illuminate\Database\Connectors\MySqlConnector;
use PDO;
use PDOException;
use Throwable;

/**
 * Connexion MySQL avec reprise (phase 9, tâche 9.5, risque R-05).
 *
 * Sur un hébergement mutualisé, MySQL limite le nombre de connexions simultanées par compte (erreurs 1040 « Too many connections »,
 * 1203 « max_user_connections », 1226) et peut refuser un instant (2002, 2006, 2013). Le refus est presque toujours bref :
 * quelques essais très rapprochés suffisent, au lieu d'afficher une erreur au visiteur. Au-delà, l'exception d'origine est relancée
 * (le gestionnaire d'exceptions répond alors par une page 503 avec `Retry-After`, voir bootstrap/app.php).
 */
class RetryMySqlConnector extends MySqlConnector
{
    /** Codes MySQL/PDO d'une indisponibilité passagère. */
    public const TRANSIENT_CODES = [1040, 1203, 1226, 2002, 2006, 2013];

    /** Nombre total d'essais et pauses (millisecondes) entre deux essais : 3 essais, 1,5 s au plus de patience. */
    protected int $attempts = 3;

    /** @var list<int> */
    protected array $pausesMs = [400, 1100];

    /**
     * @param  string  $dsn
     * @param  array<string, mixed>  $config
     * @param  array<int, mixed>  $options
     */
    public function createConnection($dsn, array $config, array $options): PDO
    {
        $last = null;
        for ($try = 1; $try <= $this->attempts; $try++) {
            try {
                return parent::createConnection($dsn, $config, $options);
            } catch (PDOException $e) {
                if (! self::isTransient($e) || $try === $this->attempts) {
                    throw $e;
                }
                $last = $e;
                $this->pause($this->pausesMs[$try - 1] ?? 1000);
            }
        }

        throw $last ?? new PDOException('Connexion à la base impossible.');
    }

    protected function pause(int $milliseconds): void
    {
        usleep($milliseconds * 1000);
    }

    /** Le code MySQL se lit dans « SQLSTATE[HY000] [1040] … » ou dans `errorInfo[1]`. */
    public static function isTransient(Throwable $e): bool
    {
        return in_array(self::code($e), self::TRANSIENT_CODES, true);
    }

    public static function code(Throwable $e): ?int
    {
        for ($cur = $e; $cur !== null; $cur = $cur->getPrevious()) {
            if ($cur instanceof PDOException && isset($cur->errorInfo[1])) {
                return (int) $cur->errorInfo[1];
            }
            if (preg_match('/SQLSTATE\[[0-9A-Z]+\]\s*\[(\d+)\]/', $cur->getMessage(), $m) === 1) {
                return (int) $m[1];
            }
        }

        return null;
    }
}
