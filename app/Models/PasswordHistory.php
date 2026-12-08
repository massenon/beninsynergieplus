<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Empreinte d'un ancien mot de passe (jamais le mot de passe lui-même). */
class PasswordHistory extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'password'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
