<?php

declare(strict_types=1);

namespace App\Core\Security;

/**
 * Rôles par défaut et permissions granulaires du CDC §6.
 * Les rôles sont créés PAR TENANT (mode teams de spatie/laravel-permission).
 * « Super Admin SaaS » n'est pas un rôle spatie : users.is_super_admin + Gate::before.
 */
final class DefaultRoles
{
    public const TENANT_OWNER = 'Tenant Owner';

    /** @var list<string> */
    public const PERMISSIONS = [
        'clients.view', 'clients.create', 'clients.update', 'clients.delete',
        'leads.view', 'leads.create', 'leads.update', 'leads.delete', 'leads.convert',
        'opportunities.view', 'opportunities.create', 'opportunities.update',
        'opportunities.delete', 'opportunities.move',
        'events.view', 'events.create', 'events.update', 'events.delete',
        'events.confirm', 'events.cancel',
        'finance.view', 'quotes.create', 'quotes.approve',
        'invoices.create', 'payments.record',
        'team.manage', 'users.invite', 'users.manage',
        'marketing.manage', 'social.publish', 'whatsapp.send',
        'reports.view', 'settings.manage',
    ];

    /**
     * Rôle => permissions. Aucun rôle n'hérite d'un autre (CDC §6).
     *
     * @return array<string, list<string>>
     */
    public static function map(): array
    {
        $all = self::PERMISSIONS;

        $crmSales = [
            'clients.view', 'clients.create', 'clients.update',
            'leads.view', 'leads.create', 'leads.update', 'leads.convert',
            'opportunities.view', 'opportunities.create', 'opportunities.update',
            'opportunities.move',
        ];

        return [
            self::TENANT_OWNER => $all,
            'Directeur' => $all,
            "Administrateur d'agence" => array_values(array_diff($all, ['quotes.approve'])),
            'Commercial' => [
                ...$crmSales,
                'events.view', 'quotes.create', 'finance.view', 'reports.view',
            ],
            'Chef de projet événementiel' => [
                'clients.view', 'opportunities.view',
                'events.view', 'events.create', 'events.update',
                'events.confirm', 'events.cancel', 'reports.view',
            ],
            'Responsable opérationnel' => [
                'events.view', 'events.update', 'team.manage', 'reports.view',
            ],
            'Responsable financier' => [
                'finance.view', 'quotes.create', 'quotes.approve',
                'invoices.create', 'payments.record', 'reports.view', 'clients.view',
            ],
            'Responsable marketing' => [
                'clients.view', 'leads.view', 'marketing.manage', 'social.publish',
                'whatsapp.send', 'reports.view',
            ],
            'Animateur' => ['events.view'],
            'Technicien' => ['events.view'],
            'Collaborateur' => ['events.view', 'clients.view'],
        ];
    }
}
