<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_account_pages(): void
    {
        $this->get(route('account.edit'))->assertRedirect(route('login'));
        $this->patch(route('account.update'))->assertRedirect(route('login'));
        $this->put(route('account.password.update'))->assertRedirect(route('login'));
        $this->delete(route('account.destroy'))->assertRedirect(route('login'));
    }

    public function test_account_page_renders_the_signed_in_user(): void
    {
        $user = User::factory()->create([
            'name' => 'Grace Achieng',
            'email' => 'grace.achieng@gmail.com',
        ]);

        $response = $this->actingAs($user)->get(route('account.edit'));

        $response->assertOk()
            ->assertSee('Grace Achieng')
            ->assertSee('grace.achieng@gmail.com')
            ->assertSee('Change password')
            ->assertSee('Delete account');
    }

    public function test_user_can_update_their_name(): void
    {
        $user = User::factory()->create(['name' => 'Grace Achieng']);

        $response = $this->actingAs($user)->patch(route('account.update'), [
            'name' => '  Amina   Wanjiku ',
        ]);

        $response->assertRedirect(route('account.edit'))
            ->assertSessionHas('success', 'Your account details have been updated.');

        $this->assertSame('Amina Wanjiku', $user->refresh()->name);
        $this->assertAuthenticatedAs($user);
    }

    public function test_name_update_requires_a_name(): void
    {
        $user = User::factory()->create(['name' => 'Grace Achieng']);

        $response = $this->actingAs($user)->patch(route('account.update'), [
            'name' => '   ',
        ]);

        $response->assertSessionHasErrors('name');

        $this->assertSame('Grace Achieng', $user->refresh()->name);
    }

    public function test_invalid_array_name_shows_validation_without_breaking_the_account_page(): void
    {
        $user = User::factory()->create(['name' => 'Grace Achieng']);

        $response = $this->actingAs($user)
            ->from(route('account.edit'))
            ->patch(route('account.update'), ['name' => ['unexpected']]);

        $response->assertRedirect(route('account.edit'))->assertSessionHasErrors('name');
        $this->withCookie(config('session.cookie'), session()->getId())->get(route('account.edit'))
            ->assertOk()
            ->assertSee('The name field must be a string.')
            ->assertSee('aria-describedby="name-error"', false);
        $this->assertSame('Grace Achieng', $user->refresh()->name);
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_update_their_password(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $response = $this->actingAs($user)->put(route('account.password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

        $response->assertRedirect(route('account.edit'))
            ->assertSessionHas('success', 'Your password has been updated.');

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
        $this->assertFalse(Hash::check('password', $user->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_password_update_requires_the_current_password(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $response = $this->actingAs($user)->put(route('account.password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

        $response->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_password_update_requires_a_confirmed_password(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $response = $this->actingAs($user)->put(route('account.password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'different-password',
        ]);

        $response->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $response = $this->actingAs($user)->delete(route('account.destroy'), [
            'delete_password' => 'password',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHas('success', 'Your account has been deleted.');

        $this->assertGuest();
        $this->assertModelMissing($user);
    }

    public function test_account_deletion_requires_the_current_password(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $response = $this->actingAs($user)->delete(route('account.destroy'), [
            'delete_password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('delete_password');

        $this->assertModelExists($user);
        $this->assertAuthenticatedAs($user);
    }
}
