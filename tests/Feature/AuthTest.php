<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_the_dashboard(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect(route('login'));
    }

    public function test_login_page_renders(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertSee('Sign in to the')
            ->assertDontSee('fieldwork.manager@gmail.com')
            ->assertDontSee('Demo account');
    }

    public function test_registration_page_renders(): void
    {
        $response = $this->get('/register');

        $response->assertOk()
            ->assertSee('Create your account');
    }

    public function test_valid_credentials_authenticate_the_user_and_redirect_to_the_dashboard(): void
    {
        $user = User::factory()->create([
            'email' => 'fieldwork.manager@gmail.com',
        ]);

        $response = $this->post('/login', [
            'email' => 'fieldwork.manager@gmail.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        User::factory()->create([
            'email' => 'fieldwork.manager@gmail.com',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'fieldwork.manager@gmail.com',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        User::factory()->create([
            'email' => 'fieldwork.manager@gmail.com',
        ]);

        RateLimiter::clear('fieldwork.manager@gmail.com|127.0.0.1');

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', [
                'email' => 'fieldwork.manager@gmail.com',
                'password' => 'wrong-password',
            ]);
        }

        $response = $this->post('/login', [
            'email' => 'fieldwork.manager@gmail.com',
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
        $this->assertGuest();

        RateLimiter::clear('fieldwork.manager@gmail.com|127.0.0.1');
    }

    public function test_registration_creates_and_authenticates_the_user(): void
    {
        $response = $this->post('/register', [
            'name' => '  Grace   Achieng ',
            'email' => 'GRACE.ACHIENG@GMAIL.COM',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'grace.achieng@gmail.com')->firstOrFail();

        $this->assertSame('Grace Achieng', $user->name);
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_rejects_a_duplicate_email_and_mismatched_password(): void
    {
        User::factory()->create(['email' => 'fieldwork.manager@gmail.com']);

        $response = $this->from('/register')->post('/register', [
            'name' => 'Another Manager',
            'email' => 'fieldwork.manager@gmail.com',
            'password' => 'password',
            'password_confirmation' => 'different-password',
        ]);

        $response->assertRedirect('/register')
            ->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_logout_ends_the_authenticated_session(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
