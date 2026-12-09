<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Members;

use App\Enums\MemberStatus;
use App\Livewire\Concerns\WithToasts;
use App\Models\Member;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** MBR-3 : création manuelle d'un membre (`members.create`). Le numéro est attribué automatiquement. */
#[Layout('components.layouts.admin')]
class MemberCreate extends Component
{
    use WithToasts;

    public string $first_name = '';

    public string $last_name = '';

    public string $email = '';

    public string $phone = '';

    public string $city = '';

    public string $joined_at = '';

    public function mount(): void
    {
        Gate::authorize('create', Member::class);
        $this->joined_at = now()->toDateString();
    }

    public function save(): void
    {
        Gate::authorize('create', Member::class);
        $data = $this->validate([
            'first_name' => ['required', 'string', 'max:120'], 'last_name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'], 'city' => ['nullable', 'string', 'max:120'], 'joined_at' => ['required', 'date', 'before_or_equal:today'],
        ], [], ['first_name' => 'prénom', 'last_name' => 'nom', 'email' => 'e-mail', 'phone' => 'téléphone', 'city' => 'ville', 'joined_at' => 'date d’adhésion']);
        $max = (int) Member::query()->withTrashed()->where('member_number', 'like', 'BESYP-%')->get(['member_number'])->map(fn (Member $m): int => (int) substr($m->member_number, 6))->max();
        $member = new Member;
        $member->forceFill($data + ['member_number' => 'BESYP-'.str_pad((string) ($max + 1), 5, '0', STR_PAD_LEFT), 'status' => MemberStatus::Active, 'created_by' => auth()->id()])->save();
        $this->success('Membre ajouté', $member->member_number);
        $this->redirect(route('admin.members.show', $member), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.admin.members.member-create')->title('Ajouter un membre');
    }
}
