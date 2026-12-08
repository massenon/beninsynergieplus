<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Réglage éditable (clé/valeur JSON). Les valeurs par défaut viennent de config('besyp.defaults').
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value', 'type', 'is_public', 'group', 'label', 'is_open_question'];

    protected function casts(): array
    {
        return ['value' => 'json', 'is_open_question' => 'boolean', 'is_public' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('settings.all'));
        static::deleted(fn () => Cache::forget('settings.all'));
    }

    /** @return array<string, mixed> */
    public static function allValues(): array
    {
        return Cache::remember('settings.all', 3600, fn () => static::query()->pluck('value', 'key')->all());
    }

    public static function forgetCache(): void
    {
        Cache::forget('settings.all');
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = static::allValues();

        return array_key_exists($key, $all)
            ? $all[$key]
            : ($default ?? config("besyp.defaults.$key"));
    }

    public static function put(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /** Années d'existence calculées depuis l'année de création (réglage stats.founded_year). */
    public static function yearsOfExistence(): int
    {
        return max(0, (int) now()->year - (int) static::get('stats.founded_year'));
    }
}
