<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Contraintes CHECK des valeurs fermées (MySQL 8 ; ignorées sur les autres moteurs). */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach ($this->checks() as $table => $columns) {
            foreach ($columns as $column => $values) {
                $list = implode(', ', array_map(fn ($v) => is_int($v) ? (string) $v : "'{$v}'", $values));
                DB::statement("ALTER TABLE `{$table}` ADD CONSTRAINT `chk_{$table}_{$column}` CHECK (`{$column}` IN ({$list}))");
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach ($this->checks() as $table => $columns) {
            foreach (array_keys($columns) as $column) {
                DB::statement("ALTER TABLE `{$table}` DROP CHECK `chk_{$table}_{$column}`");
            }
        }
    }

    /** @return array<string, array<string, list<string|int>>> */
    private function checks(): array
    {
        return [
            'pages' => ['status' => ['draft', 'scheduled', 'published', 'archived']],
            'articles' => ['status' => ['draft', 'scheduled', 'published', 'archived']],
            'events' => ['status' => ['draft', 'scheduled', 'published', 'archived'], 'category' => ['advocacy', 'culture', 'health'], 'date_precision' => ['none', 'year', 'day']],
            'media' => ['license_status' => ['verified', 'to_check', 'reserved']],
            'programs' => ['kind' => ['axis', 'flagship', 'tool', 'domain', 'mission']],
            'partners' => ['category' => ['technical', 'financial', 'institutional']],
            'donations' => ['status' => ['pending', 'confirmed', 'failed', 'refunded', 'voided'], 'gateway' => ['record_only', 'kkiapay', 'fedapay', 'paypal']],
            'membership_applications' => ['status' => ['new', 'in_review', 'accepted', 'rejected', 'archived']],
            'members' => ['status' => ['active', 'suspended', 'ended']],
            'membership_subscriptions' => ['status' => ['pending', 'paid', 'expired', 'waived', 'cancelled']],
            'contact_messages' => ['status' => ['new', 'read', 'replied', 'spam', 'archived']],
            'newsletter_subscribers' => ['status' => ['pending', 'confirmed', 'unsubscribed', 'bounced']],
            'legal_document_versions' => ['status' => ['draft', 'published', 'superseded']],
            'data_requests' => ['type' => ['access', 'rectification', 'erasure', 'objection'], 'status' => ['received', 'in_progress', 'closed']],
            'redirects' => ['status_code' => [301, 302]],
        ];
    }
};
