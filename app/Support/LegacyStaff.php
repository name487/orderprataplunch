<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Bridge to the staff sign-in of the original PHP ordering system (resources/legacy/api).
 *
 * Staff sign in through the JSON API, which keeps the login in a native PHP session
 * named "plh_staff". Laravel pages read that same session so both stay in step.
 */
class LegacyStaff
{
    public const SESSION_COOKIE = 'plh_staff';

    /**
     * Sidebar links of the staff area: page => [Bootstrap icon, label].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const PAGES = [
        'admin' => ['speedometer2', 'Dashboard'],
        'waiter' => ['person-badge', 'Waiter'],
        'kitchen' => ['fire', 'Kitchen'],
        'bar' => ['cup-straw', 'Bar'],
        'admin-menu' => ['journal-richtext', 'Menu'],
        'admin-categories' => ['tags', 'Categories'],
        'admin-tables' => ['qr-code', 'Tables & QR'],
        'admin-orders' => ['receipt', 'Orders'],
        'admin-staff' => ['people', 'Staff'],
        'admin-reports' => ['bar-chart', 'Reports'],
        'admin-settings' => ['gear', 'Settings'],
    ];

    /** @var list<string> */
    public const ROLES = ['admin', 'manager', 'waiter', 'kitchen', 'bar'];

    /**
     * The staff member signed in for this page, or null.
     *
     * @return array{id: string, name: string, username: string, role: string}|null
     */
    public static function signedIn(Request $request, string $page): ?array
    {
        if (! $request->cookie(self::SESSION_COOKIE)) {
            return null;
        }

        self::load();
        \Legacy\start_session();
        $user = \Legacy\current_staff('', $page);
        session_write_close();

        return $user;
    }

    /**
     * Sidebar links this role may open.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function sidebarFor(string $role): array
    {
        self::load();

        return array_filter(
            self::PAGES,
            fn (string $page): bool => \Legacy\can_open($role, $page),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * The login page for a staff page: admin pages share the admin login.
     */
    public static function loginRoleFor(string $page): string
    {
        return str_starts_with($page, 'admin') ? 'admin' : $page;
    }

    private static function load(): void
    {
        require_once resource_path('legacy/api/lib.php');
    }
}
