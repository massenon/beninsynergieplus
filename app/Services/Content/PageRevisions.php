<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Models\Page;
use App\Models\PageRevision;
use App\Services\Site\ContentReader;
use Illuminate\Support\Facades\DB;

/**
 * Révisions de page (plan 7.3, TP-ADM-03) : un instantané (champs de la page + sections) est pris à chaque enregistrement ;
 * la restauration réapplique les champs et les sections existantes (contenu, ordre, visibilité). Les sections ajoutées après
 * l'instantané sont conservées mais masquées, jamais supprimées. Aucune donnée personnelle n'y figure.
 */
final class PageRevisions
{
    private const PAGE_FIELDS = ['title', 'h1', 'lead', 'breadcrumb_label', 'status', 'published_at', 'hero_media_id'];

    public const KEEP = 30;

    public function snapshot(Page $page, string $summary, ?int $userId): PageRevision
    {
        $page->unsetRelation('sections');
        $data = [
            'page' => collect(self::PAGE_FIELDS)->mapWithKeys(fn ($f) => [$f => $f === 'status' ? $page->status->value : ($f === 'published_at' ? $page->published_at?->toIso8601String() : $page->{$f})])->all(),
            'sections' => $page->sections()->orderBy('position')->get()->map(fn ($s) => ['id' => $s->id, 'type' => $s->type->value, 'anchor' => $s->anchor, 'variant' => $s->variant, 'position' => $s->position, 'is_visible' => $s->is_visible, 'data' => $s->data])->all(),
        ];
        $revision = new PageRevision(['page_id' => $page->id, 'snapshot' => $data, 'summary' => mb_substr($summary, 0, 190), 'created_by' => $userId]);
        $revision->created_at = now();
        $revision->save();
        // Conserve les 30 dernières
        $old = $page->revisions()->orderByDesc('id')->offset(self::KEEP)->limit(1000)->pluck('id');
        if ($old->isNotEmpty()) {
            PageRevision::query()->whereIn('id', $old)->delete();
        }

        return $revision;
    }

    public function restore(PageRevision $revision): void
    {
        $page = Page::query()->findOrFail($revision->page_id);
        $snap = $revision->snapshot;
        DB::transaction(function () use ($page, $snap): void {
            $fields = (array) ($snap['page'] ?? []);
            $page->fill(array_intersect_key($fields, array_flip(self::PAGE_FIELDS)))->save();
            $ids = [];
            foreach ((array) ($snap['sections'] ?? []) as $s) {
                $section = $page->sections()->whereKey($s['id'])->first();
                if ($section === null) {
                    continue;
                }
                $ids[] = $section->id;
                $section->forceFill(['anchor' => $s['anchor'], 'variant' => $s['variant'], 'is_visible' => (bool) $s['is_visible'], 'data' => $s['data']])->save();
            }
            // Ordre : renumérotation en deux temps (contrainte d'unicité page + position)
            $order = collect((array) ($snap['sections'] ?? []))->sortBy('position')->pluck('id')->filter(fn ($id) => in_array($id, $ids, true))->values();
            $others = $page->sections()->whereNotIn('id', $ids)->orderBy('position')->pluck('id');
            foreach ($others as $id) {
                $page->sections()->whereKey($id)->update(['is_visible' => false]);
            }
            $all = $order->concat($others)->values();
            $page->sections()->update(['position' => DB::raw('position + 1000')]);
            foreach ($all as $i => $id) {
                $page->sections()->whereKey($id)->update(['position' => $i + 1]);
            }
        });
        ContentReader::flush();
    }
}
