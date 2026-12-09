<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Donations;

use App\Enums\DonationStatus;
use App\Livewire\Concerns\WithToasts;
use App\Models\Donation;
use App\Models\DonationCertificate;
use App\Models\DonationFund;
use App\Models\DonationLedgerEntry;
use App\Services\Donations\CertificateService;
use App\Services\Donations\DonationService;
use App\Services\Donations\GatewayManager;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Gestion des fonds de donation (D-06) : dons et statuts, rapprochement manuel, attestations, fonds, journal, état des passerelles.
 * Droits : lecture `donations.view` ; confirmer / échec / attestation `donations.confirm` ; rapprocher `donations.reconcile` ;
 * annuler, rembourser, fonds, annuler une attestation `donations.correct` ; export `donations.export` ; passerelles `donations.gateways`.
 * Noms et e-mails masqués sans `members.view_pii`. Un don ne change d'état que par ces actions ou un webhook signé.
 */
#[Layout('components.layouts.admin', ['title' => 'Fonds de donation'])]
class Index extends Component
{
    use WithPagination;
    use WithToasts;

    #[Url(as: 'onglet')]
    public string $tab = 'dons';

    #[Url(as: 'statut')]
    public string $status = '';

    #[Url(as: 'fonds')]
    public string $fundFilter = '';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'du')]
    public string $reportFrom = '';

    #[Url(as: 'au')]
    public string $reportTo = '';

    // Motif (annulation, remboursement, annulation d'attestation)
    public ?int $reasonId = null;

    public string $reasonAction = '';

    public string $reason = '';

    // Fonds
    public ?int $fundId = null;

    public string $fundName = '';

    public string $fundDescription = '';

    public string $fundTarget = '';

    public bool $fundActive = true;

    public bool $fundDefault = false;

    public function mount(): void
    {
        Gate::authorize('donations.view');
        if (! in_array($this->tab, ['dons', 'fonds', 'journal', 'rapport', 'passerelles'], true)) {
            $this->tab = 'dons';
        }
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingFundFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['dons', 'fonds', 'journal', 'rapport', 'passerelles'], true) ? $tab : 'dons';
        $this->resetPage();
    }

    public function confirmDonation(int $id, DonationService $service): void
    {
        Gate::authorize('donations.confirm');
        $this->run(fn () => $service->confirm(Donation::query()->findOrFail($id), Auth::user()), 'Don confirmé', 'Le montant est inscrit au journal.');
    }

    public function failDonation(int $id, DonationService $service): void
    {
        Gate::authorize('donations.confirm');
        $this->run(fn () => $service->fail(Donation::query()->findOrFail($id), Auth::user()), 'Don marqué échoué');
    }

    public function reconcileDonation(int $id, DonationService $service): void
    {
        Gate::authorize('donations.reconcile');
        $this->run(fn () => $service->reconcile(Donation::query()->findOrFail($id), Auth::user()), 'Don rapproché', 'Il figure maintenant comme vérifié sur le relevé.');
    }

    public function askReason(string $action, int $id): void
    {
        Gate::authorize('donations.correct');
        abort_unless(in_array($action, ['void', 'refund', 'void-certificate'], true), 422);
        $this->reasonAction = $action;
        $this->reasonId = $id;
        $this->reason = '';
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'donation-reason');
    }

    public function submitReason(DonationService $service, CertificateService $certificates): void
    {
        Gate::authorize('donations.correct');
        $this->validate(['reason' => ['required', 'string', 'min:3', 'max:120']], ['reason.required' => 'Le motif est obligatoire.', 'reason.min' => 'Le motif est trop court.', 'reason.max' => 'Le motif est trop long (120 caractères au plus).'], ['reason' => 'motif']);
        $id = (int) $this->reasonId;
        $ok = match ($this->reasonAction) {
            'void' => $this->run(fn () => $service->void(Donation::query()->findOrFail($id), Auth::user(), $this->reason), 'Don annulé'),
            'refund' => $this->run(fn () => $service->refund(Donation::query()->findOrFail($id), Auth::user(), $this->reason), 'Don remboursé', 'Une écriture négative est ajoutée au journal.'),
            'void-certificate' => $this->run(fn () => $certificates->void(DonationCertificate::query()->findOrFail($id), $this->reason), 'Attestation annulée'),
            default => false,
        };
        if ($ok) {
            $this->dispatch('close-modal', name: 'donation-reason');
        }
    }

    public function issueCertificate(int $id, CertificateService $service): void
    {
        Gate::authorize('donations.confirm');
        $this->run(fn () => $service->issue(Donation::query()->findOrFail($id), Auth::user()), 'Attestation émise', 'Vous pouvez la télécharger en PDF.');
    }

    public function newFund(): void
    {
        Gate::authorize('donations.correct');
        $this->reset(['fundId', 'fundName', 'fundDescription', 'fundTarget', 'fundDefault']);
        $this->fundActive = true;
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'fund-edit');
    }

    public function editFund(int $id): void
    {
        Gate::authorize('donations.correct');
        $fund = DonationFund::query()->findOrFail($id);
        $this->fundId = $fund->id;
        $this->fundName = $fund->name;
        $this->fundDescription = (string) $fund->description;
        $this->fundTarget = $fund->target_amount === null ? '' : (string) $fund->target_amount;
        $this->fundActive = $fund->is_active;
        $this->fundDefault = $fund->is_default;
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'fund-edit');
    }

    public function saveFund(): void
    {
        Gate::authorize('donations.correct');
        $this->validate([
            'fundName' => ['required', 'string', 'min:2', 'max:190'],
            'fundDescription' => ['nullable', 'string', 'max:2000'],
            'fundTarget' => ['nullable', 'regex:/^[0-9]{1,12}$/'],
        ], ['fundName.required' => 'Le nom est obligatoire.', 'fundTarget.regex' => 'L’objectif est un montant entier en XOF.'], ['fundName' => 'nom', 'fundDescription' => 'description']);

        $fund = $this->fundId ? DonationFund::query()->findOrFail($this->fundId) : new DonationFund(['currency' => 'XOF', 'position' => (int) DonationFund::query()->max('position') + 1]);
        if (! $fund->exists) {
            $fund->slug = $this->uniqueSlug($this->fundName);
            $fund->created_by = Auth::id();
        }
        $fund->name = $this->fundName;
        $fund->description = $this->fundDescription ?: null;
        $fund->target_amount = $this->fundTarget === '' ? null : (int) $this->fundTarget;
        $fund->is_active = $this->fundActive;
        $fund->updated_by = Auth::id();
        if ($this->fundDefault) {
            DonationFund::query()->where('is_default', true)->update(['is_default' => false]);
            $fund->is_default = true;
        }
        $fund->save();
        $this->dispatch('close-modal', name: 'fund-edit');
        $this->success('Fonds enregistré');
    }

    public function deleteFund(int $id): void
    {
        Gate::authorize('donations.correct');
        $fund = DonationFund::query()->findOrFail($id);
        if ($fund->donations()->exists()) {
            $this->failure('Suppression impossible', 'Ce fonds a des dons : désactivez-le plutôt.');

            return;
        }
        $fund->delete();
        $this->success('Fonds supprimé');
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'fonds';
        $slug = $base;
        for ($i = 2; DonationFund::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    /** @param  callable(): mixed  $callback */
    private function run(callable $callback, string $success, string $message = ''): bool
    {
        try {
            $callback();
        } catch (ValidationException $e) {
            $this->failure('Action impossible', (string) collect($e->errors())->flatten()->first());

            return false;
        }
        $this->success($success, $message);

        return true;
    }

    /**
     * DON-3 : synthèse par période (nombre, montants CONFIRMÉS, répartition par mode et par mois), sans aucune coordonnée de donateur.
     *
     * @return array{from: string, to: string, count: int, total: int, by_method: list<array{label: string, n: int, total: int}>, by_month: list<array{month: string, n: int, total: int}>}
     */
    public static function reportData(string $from, string $to): array
    {
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) === 1 ? $from : now()->startOfYear()->toDateString();
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) === 1 ? $to : now()->toDateString();
        $q = fn () => Donation::query()->where('status', DonationStatus::Confirmed->value)->whereDate('confirmed_at', '>=', $from)->whereDate('confirmed_at', '<=', $to);
        $methods = $q()->selectRaw('payment_method, count(*) as n, coalesce(sum(amount),0) as total')->groupBy('payment_method')->get();
        $months = $q()->get(['confirmed_at', 'amount'])->groupBy(fn ($d) => $d->confirmed_at->format('Y-m'))->sortKeys();

        return [
            'from' => $from, 'to' => $to, 'count' => (int) $q()->count(), 'total' => (int) $q()->sum('amount'),
            'by_method' => $methods->map(fn ($r) => ['label' => $r->payment_method?->label() ?? 'Non précisé', 'n' => (int) $r->n, 'total' => (int) $r->total])->values()->all(),
            'by_month' => $months->map(fn ($rows, $month) => ['month' => (string) $month, 'n' => $rows->count(), 'total' => (int) $rows->sum('amount')])->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function report(): array
    {
        return self::reportData($this->reportFrom, $this->reportTo);
    }

    public function render(GatewayManager $gateways): View
    {
        Gate::authorize('donations.view');

        $base = Donation::query()
            ->when($this->status !== '' && DonationStatus::tryFrom($this->status), fn ($q) => $q->where('status', $this->status))
            ->when($this->fundFilter !== '', fn ($q) => $q->where('donation_fund_id', (int) $this->fundFilter))
            ->when($this->search !== '', fn ($q) => $q->where('reference', 'like', '%'.str_replace(['%', '_'], ['\\%', '\\_'], trim($this->search)).'%'));

        $totals = Donation::query()->selectRaw('status, count(*) as n, coalesce(sum(amount),0) as total')->groupBy('status')->get()->keyBy(fn ($r) => $r->status->value);

        return view('livewire.admin.donations.index', [
            'report' => $this->tab === 'rapport' ? $this->report() : null,
            'donations' => $this->tab === 'dons' ? (clone $base)->with(['fund', 'certificates'])->latest('id')->paginate(15) : null,
            'funds' => DonationFund::query()->withCount('donations')->withSum(['donations as confirmed_total' => fn ($q) => $q->where('status', DonationStatus::Confirmed->value)], 'amount')->orderBy('position')->get(),
            'fundOptions' => DonationFund::query()->orderBy('position')->get(['id', 'name']),
            'ledger' => $this->tab === 'journal' ? DonationLedgerEntry::query()->with('donation:id,reference')->latest('occurred_at')->latest('id')->paginate(20) : null,
            'totals' => $totals,
            'gateways' => $this->tab === 'passerelles' && Gate::allows('donations.gateways') ? $gateways->all() : [],
            'pii' => Gate::allows('members.view_pii'),
            'can' => ['confirm' => Gate::allows('donations.confirm'), 'reconcile' => Gate::allows('donations.reconcile'), 'correct' => Gate::allows('donations.correct'), 'export' => Gate::allows('donations.export'), 'gateways' => Gate::allows('donations.gateways')],
        ]);
    }
}
