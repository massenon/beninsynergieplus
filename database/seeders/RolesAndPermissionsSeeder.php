<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Rôles et permissions : source = docs/instructions/ROLES_ET_PERMISSIONS.md §3 (un test compare les deux).
 * Idempotent (firstOrCreate + syncPermissions). Lettres : S super-admin, A admin, E éditeur,
 * G gestionnaire membres/dons, L lecteur (données personnelles masquées par Support\Mask).
 */
class RolesAndPermissionsSeeder extends Seeder
{
    /** @var array<string, string> permission => lettres des rôles qui la reçoivent */
    public const MATRIX = [
        'dashboard.view' => 'SAEGL',
        'dashboard.kpi_finance' => 'SAG',
        'applications.view' => 'SAGL',
        'applications.review' => 'SAG',
        'applications.accept' => 'SAG',
        'applications.reject' => 'SAG',
        'applications.export' => 'SAG',
        'applications.override' => 'SA',
        'applications.delete' => 'SA',
        'members.view' => 'SAGL',
        'members.view_pii' => 'SAG',
        'members.create' => 'SAG',
        'members.update' => 'SAG',
        'members.export' => 'SAG',
        'members.delete' => 'SA',
        'donations.view' => 'SAGL',
        'donations.confirm' => 'SAG',
        'donations.reconcile' => 'SAG',
        'donations.correct' => 'SA',
        'donations.export' => 'SAG',
        'donations.gateways' => 'SA',
        'donations.delete' => 'SA',
        'messages.view' => 'SAGL',
        'messages.reply' => 'SAG',
        'messages.archive' => 'SAG',
        'messages.delete' => 'SA',
        'newsletter.view' => 'SAG',
        'newsletter.export' => 'SAG',
        'newsletter.update' => 'SAG',
        'events.view' => 'SAEGL',
        'events.create' => 'SAE',
        'events.update' => 'SAE',
        'events.publish' => 'SAE',
        'events.delete' => 'SA',
        'articles.view' => 'SAEL',
        'articles.create' => 'SAE',
        'articles.update' => 'SAE',
        'articles.publish' => 'SAE',
        'articles.delete' => 'SA',
        'content.view' => 'SAEL',
        'content.update' => 'SAE',
        'pages.view' => 'SAEL',
        'pages.create' => 'SA',
        'pages.update' => 'SAE',
        'pages.publish' => 'SA',
        'media.view' => 'SAEGL',
        'media.upload' => 'SAE',
        'media.delete' => 'SAE',
        'users.view' => 'SA',
        'users.create' => 'SA',
        'users.update' => 'SA',
        'users.disable' => 'SA',
        'users.reset_2fa' => 'S',
        'users.delete' => 'S',
        'roles.view' => 'SA',
        'roles.assign' => 'S',
        'roles.manage' => 'S',
        'activity.view' => 'SA',
        'activity.export' => 'S',
        'settings.view' => 'SA',
        'settings.update' => 'SA',
        'settings.security' => 'S',
        'privacy.view' => 'SA',
        'privacy.manage' => 'SA',
        'platform.health' => 'S',
        'system.force_delete' => 'S',
    ];

    /** Rôles d'administration : lettre => nom. */
    public const ROLES = [
        'S' => 'super-admin',
        'A' => 'admin',
        'E' => 'editor',
        'G' => 'member-manager',
        'L' => 'viewer',
    ];

    /** Rôle « membre » (espace membre) : aucun accès à l'administration. */
    public const MEMBER_PERMISSIONS = ['member_area.access', 'member_area.profile'];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_keys(self::MATRIX) as $name) {
            Permission::findOrCreate($name, 'web');
        }
        foreach (self::MEMBER_PERMISSIONS as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (self::ROLES as $letter => $roleName) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions(array_keys(array_filter(self::MATRIX, fn ($letters) => str_contains($letters, $letter))));
        }

        Role::findOrCreate(config('besyp.member_role'), 'web')->syncPermissions(self::MEMBER_PERMISSIONS);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
