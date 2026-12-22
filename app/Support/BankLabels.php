<?php

namespace App\Support;

/** Dutch names for the plugin's bank account types and permissions; unknown ones are shown as they come. */
class BankLabels
{
    public static function account(string $type): string
    {
        return [
            'PRIVATE' => 'Privé',
            'SAVINGS' => 'Spaarrekening',
            'COMPANY' => 'Zakelijk',
            'BUSINESS' => 'Zakelijk',
            'GOVERNMENT' => 'Overheid',
        ][$type] ?? $type;
    }

    public static function permission(string $permission): string
    {
        return ['ADMIN' => 'Volledige toegang'][$permission] ?? $permission;
    }
}
