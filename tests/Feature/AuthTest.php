<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get(route('register'))->assertStatus(200);
    }

    public function test_new_users_can_register_and_get_profile_and_verification_email(): void
    {
        Notification::fake();

        $response = $this->post(route('register'), [
            'name' => 'Jordan Lee',
            'username' => 'Jordan_Lee99',
            'email' => 'Jordan@Example.com',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ]);

        $response->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'jordan@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('jordan_lee99', $user->username);
        $this->assertTrue(Hash::check('StrongPass123', $user->password));
        $this->assertAuthenticatedAs($user);

        // Automatic Profile creation
        $this->assertDatabaseHas('profiles', [
            'user_id' => $user->id,
            'is_private' => false,
        ]);

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_registration_rejects_reserved_usernames_and_weak_passwords(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Admin Test',
            'username' => 'login',
            'email' => 'admin@example.com',
            'password' => 'weak',
            'password_confirmation' => 'weak',
        ]);

        $response->assertSessionHasErrors(['username', 'password']);
        $this->assertGuest();
    }

    public function test_unverified_user_is_redirected_from_home_until_verified(): void
    {
        $user = User::factory()->unverified()->create();
        Profile::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertRedirect(route('verification.notice'));

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())]
        );

        $this->actingAs($user)
            ->get($verificationUrl)
            ->assertRedirect(route('home'));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        $this->actingAs($user->fresh())
            ->get(route('home'))
            ->assertStatus(200)
            ->assertSee($user->name);
    }

    public function test_users_can_login_with_email_or_username_and_logout(): void
    {
        $user = User::factory()->create([
            'username' => 'creative_dev',
            'email' => 'creative@example.com',
            'password' => Hash::make('SecretPass123'),
        ]);
        Profile::factory()->create(['user_id' => $user->id]);

        // Login with username + remember me
        $this->post(route('login'), [
            'login' => 'creative_dev',
            'password' => 'SecretPass123',
            'remember' => '1',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->remember_token);

        // Logout
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        // Login with email
        $this->post(route('login'), [
            'login' => 'creative@example.com',
            'password' => 'SecretPass123',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $user = User::factory()->create([
            'email' => 'locked@example.com',
            'password' => Hash::make('CorrectPass123'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), [
                'login' => $user->email,
                'password' => 'WrongPass123',
            ])->assertSessionHasErrors('login');
        }

        // 6th attempt triggers rate limiter
        $response = $this->post(route('login'), [
            'login' => $user->email,
            'password' => 'CorrectPass123',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_forgot_and_reset_password_flow_works(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'reset@example.com',
            'password' => Hash::make('OldPassword123'),
        ]);

        $this->post(route('password.email'), [
            'email' => $user->email,
        ])->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->assertNotNull($token);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewPassword123', $user->fresh()->password));
        $this->assertTrue(Password::tokenExists($user->fresh(), $token) === false);
    }
}
