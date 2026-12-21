<?php

namespace App\Support;

use App\Models\PlotRental;
use App\Models\User;
use App\Services\EducationService;

/**
 * The portal menu: the pages a user may open, grouped as shown in the header.
 */
class PortalNavigation
{
    /**
     * @return array<int, array{label: string, active: bool, items: array<int, array{label: string, href: string, icon: string, active: bool}>}>
     */
    public static function for(User $user): array
    {
        // can() also checks the permission's feature, see AppServiceProvider.
        $can = fn (string $permission) => $user->can($permission);

        $canApplyForCompany = $can('use-companies') && app(EducationService::class)->canCreateCompany($user);

        // A running rental can always be seen and ended, also with the makelaar off.
        $seesRentals = $can('use-broker') || PlotRental::active()
            ->where(fn ($query) => $query->where('renter_id', $user->id)->orWhere('landlord_id', $user->id))
            ->exists();

        $groups = [
            'Overzicht' => [
                self::item(true, 'Overzicht', 'dashboard', 'home', 'dashboard'),
            ],
            'Persoonlijk' => [
                self::item($can('use-bank'), 'Mijn bankrekeningen', 'portal.bank-accounts.index', 'credit-card', 'portal.bank-accounts.*'),
                self::item($can('use-education'), 'Opleidingen', 'portal.education.index', 'academic-cap', 'portal.education.*'),
                self::item($can('view-criminal-record'), 'Mijn strafblad', 'portal.criminal-records.index', 'document-text', 'portal.criminal-records.*'),
            ],
            'Wonen' => [
                self::item($can('use-plots'), 'Mijn plots', 'portal.plots.index', 'map', 'portal.plots.index', 'portal.plots.show'),
                self::item($can('use-broker'), 'Makelaar', 'portal.plots.listings.index', 'currency-dollar', 'portal.plots.listings.*', 'portal.plots.rentals.rent.*'),
                self::item($seesRentals, 'Mijn huur', 'portal.plots.rentals.index', 'key', 'portal.plots.rentals.index'),
            ],
            'Bedrijven & vergunningen' => [
                self::item($can('request-permits'), 'Mijn vergunningen', 'portal.permits.index', 'document-check', 'portal.permits.index', 'portal.permits.request', 'portal.permits.show'),
                self::item($canApplyForCompany, 'Mijn bedrijven', 'portal.companies.index', 'building-office', 'portal.companies.index', 'portal.companies.request', 'portal.companies.show', 'portal.companies.register'),
                self::item($can('view-company-registry'), 'Bedrijvenregister', 'portal.companies.registry', 'magnifying-glass', 'portal.companies.registry*'),
            ],
            'Kamer van Koophandel' => [
                self::item($can('manage-companies'), 'Bedrijfsaanvragen', 'portal.companies.manage.index', 'inbox-stack', 'portal.companies.manage.*'),
                self::item($can('manage-companies'), 'Opheffingsaanvragen', 'portal.companies.dissolutions.index', 'archive-box-x-mark', 'portal.companies.dissolutions.*'),
                self::item($can('manage-company-types'), 'Type bedrijven', 'portal.admin.companies.types.index', 'building-library', 'portal.admin.companies.*'),
            ],
            'Vergunningen' => [
                self::item($can('manage-permits'), 'Alle aanvragen', 'portal.permits.manage.index', 'inbox-stack', 'portal.permits.manage.*'),
                self::item($can('manage-permit-types'), 'Type vergunningen', 'portal.admin.permits.types.index', 'building-library', 'portal.admin.permits.types.*'),
            ],
            'Politie' => [
                self::item($can('manage-police'), 'Spelersdatabase', 'portal.police.players.index', 'users', 'portal.police.players.*'),
                self::item($can('manage-police'), 'VOG aanvragen', 'portal.police.vogs.index', 'document-check', 'portal.police.vogs.*'),
            ],
            'Beheer' => [
                self::item($can('manage-users'), 'Gebruikers', 'portal.admin.users.index', 'users', 'portal.admin.users.*'),
                self::item($can('manage-plots'), 'Plots', 'portal.admin.plots.index', 'map', 'portal.admin.plots.*'),
                self::item($can('manage-roles'), 'Rollen', 'portal.admin.roles.index', 'key', 'portal.admin.roles.*'),
                self::item($can('manage-education'), 'Opleidingen beheren', 'portal.admin.education.index', 'academic-cap', 'portal.admin.education.*'),
                self::item($can('manage-settings'), 'Instellingen', 'portal.admin.settings.index', 'cog-6-tooth', 'portal.admin.settings.*'),
                self::item($can('manage-appearance'), 'Uiterlijk & logo', 'portal.admin.branding.edit', 'paint-brush', 'portal.admin.branding.*'),
                self::item($can('manage-live-chat'), 'Livechat', 'portal.admin.live-chat.index', 'chat-bubble-left-right', 'portal.admin.live-chat.*'),
            ],
        ];

        $menu = [];
        foreach ($groups as $label => $items) {
            $items = array_values(array_filter($items));
            if ($items !== []) {
                $menu[] = [
                    'label' => $label,
                    'active' => in_array(true, array_column($items, 'active'), true),
                    'items' => $items,
                ];
            }
        }

        return $menu;
    }

    private static function item(bool $visible, string $label, string $route, string $icon, string ...$activeRoutes): ?array
    {
        return $visible ? [
            'label' => $label,
            'href' => route($route),
            'icon' => $icon,
            'active' => request()->routeIs(...$activeRoutes),
        ] : null;
    }
}
