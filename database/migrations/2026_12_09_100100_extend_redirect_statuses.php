<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Redirections : 307, 308 et 410 (« disparue ») s'ajoutent à 301 et 302 (SRS-SEO-12, plan 5.4). */
    public function up(): void
    {
        $this->replace('301, 302, 307, 308, 410');
    }

    public function down(): void
    {
        $this->replace('301, 302');
    }

    private function replace(string $list): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }
        DB::statement('ALTER TABLE `redirects` DROP CHECK `chk_redirects_status_code`');
        DB::statement("ALTER TABLE `redirects` ADD CONSTRAINT `chk_redirects_status_code` CHECK (`status_code` IN ({$list}))");
    }
};
