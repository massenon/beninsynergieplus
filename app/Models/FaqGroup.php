<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\FaqGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Modèle FaqGroup (voir docs/BASE_DE_DONNEES.md). */
#[Fillable(['key', 'label'])]
class FaqGroup extends Model
{
    /** @use HasFactory<FaqGroupFactory> */
    use HasFactory;

    public function items(): HasMany
    {
        return $this->hasMany(FaqItem::class, 'faq_group_id')->orderBy('position');
    }
}
