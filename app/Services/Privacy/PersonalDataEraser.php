<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Models\Consent;
use App\Models\ContactMessage;
use App\Models\DataRequest;
use App\Models\Donation;
use App\Models\InternalNote;
use App\Models\Member;
use App\Models\MembershipApplication;
use App\Models\NewsletterSubscriber;
use App\Models\OutboundEmail;
use App\Models\User;
use App\Support\Hash;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\DB;

/**
 * Effacement d'une personne (MBR-2 « Effacer les données de cette personne », droit à l'effacement) : toutes les fiches qui portent la
 * même empreinte d'e-mail sont ANONYMISÉES (identité vidée, statuts et dates conservés pour les statistiques), les notes internes et les
 * corps d'e-mails de ces fiches sont supprimés, les empreintes d'IP des consentements sont effacées. Les dons sont anonymisés (le
 * montant et la date restent : obligation comptable). Le journal reçoit des COMPTEURS, jamais d'identité.
 */
final class PersonalDataEraser
{
    /** @var list<class-string<Model>> */
    private const MODELS = [MembershipApplication::class, Member::class, ContactMessage::class, NewsletterSubscriber::class, Donation::class];

    /** @return array<string, int> compteurs par table */
    public function eraseByEmail(string $email, User $by, ?DataRequest $request = null): array
    {
        $hash = Hash::email($email);
        $counts = [];
        DB::transaction(function () use ($hash, &$counts): void {
            foreach (self::MODELS as $class) {
                $probe = new $class;
                $column = (new \ReflectionMethod($probe, 'emailHashColumn'))->invoke($probe);
                $query = $class::query();
                if (in_array(SoftDeletes::class, class_uses_recursive($class), true)) {
                    $query->withoutGlobalScope(SoftDeletingScope::class);
                }
                $n = 0;
                foreach ($query->where($column, $hash)->get() as $record) {
                    if ($record->isAnonymized()) {
                        continue;
                    }
                    $this->clearAttachments($record);
                    $record->anonymize();
                    $n++;
                }
                if ($n > 0) {
                    $counts[$probe->getTable()] = $n;
                }
            }
            // Les demandes de droits conservent leur trace : seule l'adresse est remplacée.
            foreach (DataRequest::query()->where('requester_email_hash', $hash)->get() as $dr) {
                if (! $dr->isAnonymized()) {
                    $dr->anonymize();
                    $counts['data_requests'] = ($counts['data_requests'] ?? 0) + 1;
                }
            }
        });
        activity('privacy')->causedBy($by)->event('erased')->withProperties(['tables' => $counts, 'demande' => $request?->reference])->log('Données d’une personne effacées');

        return $counts;
    }

    /** Supprime notes, corps d'e-mails et empreintes d'IP des consentements rattachés à la fiche. */
    public function clearAttachments(Model $record): void
    {
        InternalNote::query()->where('notable_type', $record->getMorphClass())->where('notable_id', $record->getKey())->delete();
        OutboundEmail::query()->where('mailable_type', $record->getMorphClass())->where('mailable_id', $record->getKey())->update(['body' => null, 'subject' => '[effacé]']);
        Consent::query()->where('consentable_type', $record->getMorphClass())->where('consentable_id', $record->getKey())->update(['ip_hash' => null]);
    }
}
