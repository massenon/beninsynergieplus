<?php

declare(strict_types=1);

namespace App\Services\Members;

use App\Enums\ApplicationStatus;
use App\Enums\MemberStatus;
use App\Models\Member;
use App\Models\MembershipApplication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Instruction d'une demande d'adhésion (plan 8.1) : machine à états (ApplicationStatus::next), refus avec motif obligatoire,
 * création automatique de la fiche membre à l'acceptation. Les permissions sont vérifiées par l'appelant ; ici seules les
 * transitions valides sont acceptées (MBR-AC-01). Le journal ne reçoit que des clés non personnelles (statut, dates, auteur).
 */
final class ApplicationWorkflow
{
    public function takeCharge(MembershipApplication $a, User $by): MembershipApplication
    {
        $this->guard($a, ApplicationStatus::InReview, false);
        $a->forceFill(['status' => ApplicationStatus::InReview, 'assigned_to' => $a->assigned_to ?? $by->id])->save();

        return $a;
    }

    /** Accepte la demande et crée la fiche membre (une seule par demande). */
    public function accept(MembershipApplication $a, User $by, bool $override = false): Member
    {
        $this->guard($a, ApplicationStatus::Accepted, $override);

        return DB::transaction(function () use ($a, $by): Member {
            $a->forceFill(['status' => ApplicationStatus::Accepted, 'decided_at' => now(), 'decided_by' => $by->id, 'decision_reason' => null, 'retention_until' => null])->save();
            $member = Member::query()->withTrashed()->where('application_id', $a->id)->first();
            if ($member === null) {
                $member = new Member;
                $member->forceFill([
                    'member_number' => $this->nextNumber(), 'application_id' => $a->id, 'first_name' => $a->first_name, 'last_name' => $a->last_name,
                    'email' => $a->email, 'phone' => $a->phone, 'city' => $a->city, 'status' => MemberStatus::Active, 'joined_at' => now()->toDateString(), 'created_by' => $by->id,
                ])->save();
            } elseif ($member->trashed()) {
                $member->restore();
            }

            return $member;
        });
    }

    /** Refuse la demande : le motif est obligatoire (MBR-AC-02). L'échéance de conservation est (re)calculée. */
    public function reject(MembershipApplication $a, User $by, string $reason, bool $override = false): MembershipApplication
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw ValidationException::withMessages(['reason' => 'Indiquez le motif du refus (5 caractères au moins).']);
        }
        $this->guard($a, ApplicationStatus::Rejected, $override);
        $a->forceFill(['status' => ApplicationStatus::Rejected, 'decided_at' => now(), 'decided_by' => $by->id, 'decision_reason' => $reason]);
        $a->refreshRetention();
        $a->save();

        return $a;
    }

    public function archive(MembershipApplication $a, User $by): MembershipApplication
    {
        $this->guard($a, ApplicationStatus::Archived, false);
        $a->forceFill(['status' => ApplicationStatus::Archived]);
        if ($a->retention_until === null) {
            $a->refreshRetention();
        }
        $a->save();

        return $a;
    }

    /** Rouvre une décision (permission `applications.override`). */
    public function reopen(MembershipApplication $a, User $by): MembershipApplication
    {
        $this->guard($a, ApplicationStatus::InReview, true);
        $a->forceFill(['status' => ApplicationStatus::InReview, 'decided_at' => null, 'decided_by' => null, 'retention_until' => null])->save();

        return $a;
    }

    private function guard(MembershipApplication $a, ApplicationStatus $to, bool $override): void
    {
        if (! $a->status->canMoveTo($to, $override)) {
            throw ValidationException::withMessages(['status' => 'Cette transition n’est pas possible : '.$a->status->label().' vers '.$to->label().'.']);
        }
    }

    private function nextNumber(): string
    {
        $max = (int) Member::query()->withTrashed()->where('member_number', 'like', 'BESYP-%')->get(['member_number'])
            ->map(fn (Member $m): int => (int) substr($m->member_number, 6))->max();

        return 'BESYP-'.str_pad((string) ($max + 1), 5, '0', STR_PAD_LEFT);
    }
}
