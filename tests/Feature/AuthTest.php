<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\DataProvider;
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

    public function test_login_rejects_an_array_email_without_a_server_error(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => ['manager@example.com'],
            'password' => 'password',
        ]);

        $response->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'The email field must be a string.']);
        $this->assertGuest();
    }

    public function test_registration_rejects_array_identity_fields_without_creating_a_user(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => ['Farm Manager'],
            'email' => ['manager@example.com'],
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect('/register')
            ->assertSessionHasErrors([
                'name' => 'The name field must be a string.',
                'email' => 'The email field must be a string.',
            ]);
        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    #[DataProvider('invalidBcryptPasswords')]
    public function test_registration_rejects_passwords_that_cannot_be_safely_hashed(string $password, string $message): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Farm Manager',
            'email' => 'manager@example.com',
            'password' => $password,
            'password_confirmation' => $password,
        ]);

        $response->assertRedirect('/register')
            ->assertSessionHasErrors(['password' => $message]);
        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidBcryptPasswords(): array
    {
        return [
            'over 72 ASCII bytes' => [str_repeat('a', 73), 'The password must not exceed 72 bytes.'],
            'over 72 multibyte bytes' => [str_repeat('é', 37), 'The password must not exceed 72 bytes.'],
            'null byte' => ["safe\0password", 'The password must not contain null bytes.'],
        ];
    }

    public function test_registration_accepts_and_hashes_a_password_at_the_bcrypt_byte_limit(): void
    {
        $password = str_repeat('é', 36);

        $response = $this->post('/register', [
            'name' => 'Farm Manager',
            'email' => 'manager@example.com',
            'password' => $password,
            'password_confirmation' => $password,
        ]);

        $response->assertRedirect(route('dashboard'));
        $user = User::query()->where('email', 'manager@example.com')->firstOrFail();
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_is_rate_limited_after_five_attempts(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->postJson('/register')->assertUnprocessable();
        }

        $response = $this->postJson('/register', [
            'name' => 'Farm Manager',
            'email' => 'manager@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertTooManyRequests()->assertHeader('Retry-After');
        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_login_normalizes_email_and_returns_to_the_requested_page(): void
    {
        $user = User::factory()->create(['email' => 'manager@example.com']);
        $this->get('/tasks')->assertRedirect(route('login'));

        $response = $this->post('/login', [
            'email' => '  MANAGER@EXAMPLE.COM  ',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('tasks.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_logout_removes_private_data_from_the_session(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withSession(['private_draft' => 'Farm office records'])
            ->post('/logout');

        $response->assertRedirect(route('login'))
            ->assertSessionMissing('private_draft');
        $this->assertGuest();
    }

    public function test_login_lockout_blocks_valid_credentials_until_it_expires(): void
    {
        $user = User::factory()->create(['email' => 'manager@example.com']);
        $this->freezeTime();

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', [
                'email' => 'manager@example.com',
                'password' => 'wrong-password',
            ]);
        }

        $this->post('/login', [
            'email' => 'manager@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->travel(61)->seconds();

        $response = $this->post('/login', [
            'email' => 'manager@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    #[DataProvider('invalidLoginPasswords')]
    public function test_login_rejects_bcrypt_password_aliases(string $password, string $submittedPassword, string $message): void
    {
        User::factory()->create(['email' => 'manager@example.com', 'password' => $password]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'manager@example.com',
            'password' => $submittedPassword,
        ]);

        $response->assertRedirect('/login')
            ->assertSessionHasErrors(['password' => $message]);
        $this->assertGuest();
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function invalidLoginPasswords(): array
    {
        return [
            'ASCII suffix' => [str_repeat('a', 72), str_repeat('a', 72).'suffix', 'The password must not exceed 72 bytes.'],
            'multibyte suffix' => [str_repeat('é', 36), str_repeat('é', 37), 'The password must not exceed 72 bytes.'],
            'null byte suffix' => [str_repeat('a', 72), str_repeat('a', 72)."\0suffix", 'The password must not contain null bytes.'],
        ];
    }

    #[DataProvider('validBcryptPasswords')]
    public function test_login_accepts_a_password_at_the_bcrypt_byte_limit(string $password): void
    {
        $user = User::factory()->create(['email' => 'manager@example.com', 'password' => $password]);

        $response = $this->post('/login', [
            'email' => 'manager@example.com',
            'password' => $password,
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function validBcryptPasswords(): array
    {
        return [
            '72 ASCII bytes' => [str_repeat('a', 72)],
            '72 multibyte bytes' => [str_repeat('é', 36)],
        ];
    }
}
