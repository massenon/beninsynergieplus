<?php

namespace App\Livewire\Admin\Account;

use App\Livewire\Concerns\ConfirmsPassword;
use App\Livewire\Concerns\WithToasts;
use App\Support\Device;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Mes sessions : liste (appareil, IP tronquée, dernière activité) et révocation, toujours limitées au compte connecté. */
#[Layout('components.layouts.admin', ['title' => 'Mes sessions'])]
class Sessions extends Component
{
    use ConfirmsPassword, WithToasts;

    /** @return array<int, string> */
    protected function sensitiveActions(): array
    {
        return ['revokeOthers'];
    }

    private function table(): Builder
    {
        // Toujours filtré par l'utilisateur connecté : impossible de lire ou fermer la session de quelqu'un d'autre (IDOR)
        return DB::table(config('session.table', 'sessions'))->where('user_id', Auth::id());
    }

    public function revoke(string $id): void
    {
        if ($id === session()->getId()) {
            $this->failure('Utilisez « Se déconnecter » pour fermer la session en cours.');

            return;
        }
        $deleted = $this->table()->where('id', $id)->delete();
        if ($deleted) {
            activity('security')->causedBy(Auth::user())->event('session_revoked')->log('Session fermée');
            $this->success('Session fermée.');
        }
    }

    public function revokeOthers(): void
    {
        if (! $this->requirePassword('revokeOthers')) {
            return;
        }
        $count = $this->table()->where('id', '!=', session()->getId())->delete();
        activity('security')->causedBy(Auth::user())->event('sessions_revoked')->log('Autres sessions fermées');
        $this->success($count > 0 ? 'Autres sessions fermées.' : 'Aucune autre session ouverte.');
    }

    public function render(): View
    {
        $current = session()->getId();
        $rows = $this->table()->orderByDesc('last_activity')->limit((int) config('besyp.security.sessions_listed_max'))->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'current' => $s->id === $current,
                'device' => Device::label($s->user_agent),
                'ip' => Device::maskIp($s->ip_address),
                'last' => Carbon::createFromTimestamp($s->last_activity)->timezone(config('app.timezone')),
            ]);

        return view('livewire.admin.account.sessions', ['sessions' => $rows]);
    }
}
