<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Newsletter;

use App\Actions\Forms\SubscribeToNewsletter;
use App\Enums\NewsletterStatus;
use App\Livewire\Admin\RelationList;
use App\Models\NewsletterSubscriber;
use App\Support\Hash;
use App\Support\Mask;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * NL : inscrits à la lettre d'information. Lecture `newsletter.view` ; renvoyer la confirmation, désinscrire, supprimer : `newsletter.update` ;
 * export des CONFIRMÉS seulement : `newsletter.export`. Un abonné non confirmé n'est jamais inclus dans un envoi. Adresses masquées sans `members.view_pii`.
 */
class Index extends RelationList
{
    public static function kind(): string
    {
        return 'subscribers';
    }

    protected function title(): string
    {
        return 'Lettre d’information';
    }

    protected function viewPermission(): string
    {
        return 'newsletter.view';
    }

    protected function exportPermission(): ?string
    {
        return 'newsletter.export';
    }

    protected function intro(): string
    {
        return 'Inscrits par le pied de page du site (double opt-in : l’inscription n’est effective qu’au clic de confirmation). L’export ne contient que les inscrits confirmés.';
    }

    /** @param  array<string, string>  $filters */
    public static function newQuery(array $filters, string $search): Builder
    {
        $query = NewsletterSubscriber::query();
        $status = NewsletterStatus::tryFrom((string) ($filters['status'] ?? ''));
        $query->when($status, fn ($q) => $q->where('status', $status->value));
        $term = trim($search);
        if ($term !== '') {
            $query->where('email_hash', Hash::email($term));
        }

        return $query;
    }

    public static function exportQuery(array $filters, string $search): Builder
    {
        return static::newQuery($filters, $search)->where('status', NewsletterStatus::Confirmed->value);
    }

    protected function filterDefs(): array
    {
        return ['status' => ['label' => 'Statut', 'options' => collect(NewsletterStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()]];
    }

    protected function indicators(): array
    {
        return [
            ['label' => 'Confirmés', 'value' => NewsletterSubscriber::query()->where('status', 'confirmed')->count(), 'filter' => ['status' => 'confirmed']],
            ['label' => 'Non confirmés', 'value' => NewsletterSubscriber::query()->where('status', 'pending')->count(), 'filter' => ['status' => 'pending']],
            ['label' => 'Désinscrits', 'value' => NewsletterSubscriber::query()->where('status', 'unsubscribed')->count(), 'filter' => ['status' => 'unsubscribed']],
            ['label' => 'Rejetés', 'value' => NewsletterSubscriber::query()->where('status', 'bounced')->count(), 'filter' => ['status' => 'bounced']],
        ];
    }

    protected function defaultSort(): string
    {
        return 'created_at';
    }

    protected function bulkActions(): array
    {
        return [
            'unsubscribe' => ['label' => 'Désinscrire', 'permission' => 'newsletter.update', 'confirm' => 'Les adresses ne recevront plus aucun envoi.'],
        ];
    }

    /** @param  Collection<int, Model>  $models */
    protected function bulkUnsubscribe($models): int
    {
        $n = 0;
        foreach ($models as $s) {
            if ($s->status !== NewsletterStatus::Unsubscribed) {
                $s->forceFill(['status' => NewsletterStatus::Unsubscribed, 'unsubscribed_at' => now()])->save();
                $n++;
            }
        }

        return $n;
    }

    protected function rowActions(): array
    {
        return [
            'resend' => ['label' => 'Renvoyer la confirmation', 'permission' => 'newsletter.update'],
            'unsubscribe' => ['label' => 'Désinscrire', 'permission' => 'newsletter.update', 'confirm' => 'Cette adresse ne recevra plus aucun envoi.'],
            'remove' => ['label' => 'Supprimer', 'permission' => 'newsletter.update', 'confirm' => 'La fiche de l’abonné est supprimée définitivement.', 'danger' => true],
        ];
    }

    protected function rowActionVisible(string $key, Model $model): bool
    {
        return match ($key) {
            'resend' => $model->status === NewsletterStatus::Pending && ! $model->isAnonymized(),
            'unsubscribe' => $model->status !== NewsletterStatus::Unsubscribed,
            default => true,
        };
    }

    protected function rowResend(Model $model): void
    {
        /** @var NewsletterSubscriber $model */
        app(SubscribeToNewsletter::class)->handle((string) $model->email, (string) ($model->source ?: 'admin'), null);
        $this->success('Confirmation renvoyée', 'Si le plafond quotidien de cette adresse n’est pas atteint.');
    }

    protected function rowUnsubscribe(Model $model): void
    {
        $model->forceFill(['status' => NewsletterStatus::Unsubscribed, 'unsubscribed_at' => now()])->save();
        $this->success('Abonné désinscrit');
    }

    protected function rowRemove(Model $model): void
    {
        $model->delete();
        $this->success('Abonné supprimé');
    }

    protected function columns(): array
    {
        return [
            'email' => ['label' => 'E-mail', 'value' => fn (NewsletterSubscriber $s, bool $pii) => $s->isAnonymized() ? 'Personne effacée' : ($pii ? (string) $s->email : Mask::email((string) $s->email))],
            'status' => ['label' => 'Statut', 'sort' => 'status', 'badge' => fn (NewsletterSubscriber $s) => [$s->status->label(), match ($s->status) {
                NewsletterStatus::Confirmed => 'badge-ok', NewsletterStatus::Pending => 'badge-warn', NewsletterStatus::Bounced => 'badge-danger', default => 'badge-neutral'
            }]],
            'created_at' => ['label' => 'Inscription', 'sort' => 'created_at', 'value' => fn (NewsletterSubscriber $s) => $s->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? ''],
            'confirmed_at' => ['label' => 'Confirmé le', 'value' => fn (NewsletterSubscriber $s) => $s->confirmed_at?->timezone(config('app.timezone'))->format('d/m/Y') ?? '—'],
            'source' => ['label' => 'Source', 'value' => fn (NewsletterSubscriber $s) => (string) ($s->source ?: '—')],
        ];
    }

    public static function exportHeaders(): array
    {
        return ['E-mail', 'Confirmé le', 'Source'];
    }

    /** L'export ne contient que les inscrits confirmés : la requête est restreinte ici (jamais de non confirmé). */
    public static function exportRow(Model $model, bool $pii): array
    {
        /** @var NewsletterSubscriber $s */
        $s = $model;

        return [$pii ? $s->email : Mask::email((string) $s->email), $s->confirmed_at?->format('Y-m-d'), (string) $s->source];
    }
}
