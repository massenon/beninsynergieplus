<?php

declare(strict_types=1);

namespace App\Services\Donations\Gateways;

use App\Services\Donations\PaymentGateway;

/**
 * Base des adaptateurs externes. Une passerelle n'est active que si elle est activée (`enabled_gateways`) ET configurée.
 * Les secrets ne sont lus que dans `config('besyp.donations.gateways.<clé>')` (alimentée par .env) : jamais en dur, jamais journalisés.
 */
abstract class AbstractGateway implements PaymentGateway
{
    /** @return list<string> clés de configuration obligatoires pour considérer la passerelle comme configurée */
    abstract protected function requiredKeys(): array;

    protected function config(string $key): mixed
    {
        return config('besyp.donations.gateways.'.$this->key()->value.'.'.$key);
    }

    public function isConfigured(): bool
    {
        foreach ($this->requiredKeys() as $key) {
            if (! filled($this->config($key))) {
                return false;
            }
        }

        return true;
    }

    public function isEnabled(): bool
    {
        return in_array($this->key()->value, (array) config('besyp.donations.enabled_gateways'), true) && $this->isConfigured();
    }

    protected function baseUrl(): string
    {
        return rtrim((string) ($this->config('sandbox') ? $this->config('sandbox_base_url') : $this->config('base_url')), '/');
    }
}
