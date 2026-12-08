<?php

namespace App\Http\Controllers;

use App\Support\LegacyStaff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class StaffPageController extends Controller
{
    /**
     * Show a staff page (dashboard, waiter, kitchen, bar, admin screens) to a signed-in staff member.
     */
    public function __invoke(Request $request, string $page): Response|RedirectResponse
    {
        $user = LegacyStaff::signedIn($request, $page);

        if ($user === null) {
            return redirect()->route('staff.login', LegacyStaff::loginRoleFor($page));
        }

        return response()
            ->view($page, [
                'user' => $user,
                'staffPage' => $page,
                'sidebar' => LegacyStaff::sidebarFor($user['role']),
            ])
            ->header('Cache-Control', 'no-store');
    }
}
