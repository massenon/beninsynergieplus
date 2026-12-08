<div>
    <x-admin.account-tabs current="notifications" />
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div class="tabs" role="group" aria-label="Filtrer les notifications">
            <button type="button" aria-pressed="{{ $filter === 'all' ? 'true' : 'false' }}" wire:click="$set('filter', 'all')">Toutes</button>
            <button type="button" aria-pressed="{{ $filter === 'unread' ? 'true' : 'false' }}" wire:click="$set('filter', 'unread')">Non lues ({{ $unread }})</button>
        </div>
        @if ($unread > 0)<button type="button" class="btn btn-sm btn-line" wire:click="markAllRead">Tout marquer comme lu</button>@endif
    </div>
    <div class="card !p-0">
        @forelse ($items as $n)
            @php($d = $n->data)
            <article class="notif {{ $n->read_at ? '' : 'notif--unread' }}" wire:key="n-{{ $n->id }}">
                <div class="min-w-0 flex-1">
                    <h2 class="text-base font-bold">{{ $d['title'] ?? 'Notification' }} @unless ($n->read_at)<span class="badge badge-info">Non lu</span>@endunless</h2>
                    <p class="text-sm text-muted">{{ $d['body'] ?? '' }}</p>
                    <p class="mt-1 text-xs text-muted">{{ $n->created_at->timezone(config('app.timezone'))->translatedFormat('d/m/Y à H\hi') }}</p>
                </div>
                <div class="row-actions">
                    @if (! empty($d['url']))<form method="POST" action="{{ route('admin.notifications.open', $n->id) }}">@csrf<button type="submit" class="btn btn-sm btn-line">Ouvrir</button></form>@endif
                    @if ($n->read_at)
                        <button type="button" class="btn btn-sm btn-line" wire:click="markUnread('{{ $n->id }}')">Marquer non lu</button>
                    @else
                        <button type="button" class="btn btn-sm btn-line" wire:click="markRead('{{ $n->id }}')">Marquer lu</button>
                    @endif
                </div>
            </article>
        @empty
            <p class="p-8 text-center text-muted">Vous êtes à jour.</p>
        @endforelse
    </div>
    <x-admin.pager :paginator="$items" />
</div>
