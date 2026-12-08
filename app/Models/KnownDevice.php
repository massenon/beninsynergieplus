<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Appareil (navigateur + système) déjà utilisé pour se connecter à un compte. */
class KnownDevice extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'fingerprint', 'label', 'first_seen_at', 'last_seen_at'];

    protected function casts(): array
    {
        return ['first_seen_at' => 'datetime', 'last_seen_at' => 'datetime'];
    }
}
