<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Support\SessionKey;
use Tests\TestCase;
use Yuan\AdminCore\Http\HomeController;
use Yuan\AdminCore\Permissions\Level;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered()
    {
        $response = $this->get(route('login'));

        $response->assertOk();
    }

    public function test_users_can_authenticate_using_the_login_screen()
    {
        $user = User::factory()->create();

        $response = $this->post(route('login.store'), [
            'username' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('admin-core.home', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password()
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), [
            'username' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas(SessionKey::CLEAR_HISTORY, true);

        $this->assertGuest();
    }

    public function test_signing_in_returns_to_the_page_that_sent_to_the_login_page(): void
    {
        $user = User::factory()->create();
        $user->assignLevel(Level::superAdmin());

        $this->get('/admin/invoices?page=2')->assertRedirect(route('login'));

        $this->post(route('login.store'), ['username' => $user->email, 'password' => 'password'])
            ->assertRedirect('/admin/invoices?page=2');
    }

    public function test_after_signing_out_every_inner_page_sends_to_the_login_page(): void
    {
        $user = User::factory()->create();
        $this->post(route('login.store'), ['username' => $user->email, 'password' => 'password']);
        $this->assertAuthenticated();

        $this->post(route('logout'));

        foreach ([HomeController::url(), '/admin/dashboard', '/admin/invoices', '/account/profile'] as $page) {
            $this->get($page)->assertRedirect(route('login'));
        }
    }

    public function test_users_are_rate_limited()
    {
        $user = User::factory()->create();

        RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);

        $response = $this->post(route('login.store'), [
            'username' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertTooManyRequests();
    }
}
