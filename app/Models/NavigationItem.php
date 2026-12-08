<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NavigationMenu;
use App\Models\Concerns\HasSource;
use App\Models\Concerns\LogsChanges;
use Database\Factories\NavigationItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Modèle NavigationItem (voir docs/BASE_DE_DONNEES.md). */
#[Fillable(['menu', 'parent_id', 'label', 'page_id', 'url', 'anchor', 'style', 'opens_new_tab', 'position', 'is_visible'])]
class NavigationItem extends Model
{
    /** @use HasFactory<NavigationItemFactory> */
    use HasFactory, HasSource, LogsChanges;

    protected function casts(): array
    {
        return [
            'menu' => NavigationMenu::class,
            'opens_new_tab' => 'boolean',
            'is_visible' => 'boolean',
            'edited_at' => 'datetime',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(NavigationItem::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(NavigationItem::class, 'parent_id')->orderBy('position');
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'page_id');
    }

    /** @param  Builder<static>  $query */
    public function scopeVisible(Builder $query): void
    {
        $query->where('is_visible', true);
    }
}
