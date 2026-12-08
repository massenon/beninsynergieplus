<?php

namespace App\Livewire\Admin\Notifications;

use App\Livewire\Concerns\WithToasts;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Centre de notifications (NS §4) : toutes / non lues, marquer lu, tout marquer lu. Limité au compte connecté. */
#[Layout('components.layouts.admin', ['title' => 'Notifications'])]
class Index extends Component
{
    use WithPagination, WithToasts;

    #[Url]
    public string $filter = 'all'; // all | unread

    public function updatingFilter(): void
    {
        $this->resetPage();
    }

    public function markRead(string $id): void
    {
        Auth::user()->notifications()->whereKey($id)->first()?->markAsRead();
    }

    public function markUnread(string $id): void
    {
        Auth::user()->notifications()->whereKey($id)->first()?->markAsUnread();
    }

    public function markAllRead(): void
    {
        Auth::user()->unreadNotifications()->update(['read_at' => now()]);
        $this->success('Tout est marqué comme lu.');
    }

    public function render(): View
    {
        $query = $this->filter === 'unread' ? Auth::user()->unreadNotifications() : Auth::user()->notifications();

        return view('livewire.admin.notifications.index', ['items' => $query->paginate(20), 'unread' => Auth::user()->unreadNotifications()->count()]);
    }
}
