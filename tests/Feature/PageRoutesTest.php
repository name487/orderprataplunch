<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PageRoutesTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function publicPages(): array
    {
        return [
            'home' => ['/', 'Mangalorean Seafood, Fresh from the Coast'],
            'menu' => ['/menu', 'Welcome to Pratap Lunch Home'],
            'staff login choice' => ['/login', 'Waiter login'],
            'admin login' => ['/login-admin', 'Admin Login'],
            'bar login' => ['/login-bar', 'data-role="bar"'],
        ];
    }

    #[DataProvider('publicPages')]
    public function test_public_pages_render(string $uri, string $expected): void
    {
        $this->get($uri)
            ->assertOk()
            ->assertSee($expected, escape: false)
            ->assertSee('assets/css/style.css');
    }

    public function test_unknown_login_role_is_not_found(): void
    {
        $this->get('/login-chef')->assertNotFound();
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function staffPages(): array
    {
        return [
            'dashboard' => ['/admin', '/login-admin'],
            'admin screen' => ['/admin-tables', '/login-admin'],
            'waiter' => ['/waiter', '/login-waiter'],
            'kitchen' => ['/kitchen', '/login-kitchen'],
            'bar' => ['/bar', '/login-bar'],
        ];
    }

    #[DataProvider('staffPages')]
    public function test_staff_pages_send_signed_out_visitors_to_their_login(string $uri, string $login): void
    {
        $this->get($uri)->assertRedirect($login);
    }

    public function test_old_php_addresses_redirect_and_keep_the_table_token(): void
    {
        $this->get('/menu.php?t=abc123')->assertRedirect('/menu?t=abc123')->assertStatus(301);
        $this->get('/admin-menu.php')->assertRedirect('/admin-menu');
        $this->get('/login-waiter.php')->assertRedirect('/login-waiter');
    }
}
