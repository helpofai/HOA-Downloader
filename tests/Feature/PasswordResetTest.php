<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_page_renders_with_brand_logo_and_login_link(): void
    {
        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('Forgot password?')
            ->assertSee('/forgot-password', false);

        $this->get('/forgot-password')
            ->assertStatus(200)
            ->assertSee('Forgot Password')
            ->assertSee('brand/hoa-downloader-logo.svg', false)
            ->assertSee('brand/hoa-downloader-favicon.svg', false);
    }

    public function test_reset_link_sends_notification_without_email_enumeration(): void
    {
        Notification::fake();

        $user = User::query()->create([
            'name' => 'Reset Tester',
            'email' => 'reset@example.com',
            'password' => Hash::make('OldPass123'),
            'role' => User::ROLE_USER,
            'status' => User::STATUS_ACTIVE,
            'approved_at' => now(),
        ]);

        // Existing email -> sends ResetPassword notification
        $known = $this->post('/forgot-password', ['email' => 'reset@example.com'])
            ->assertRedirect()
            ->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);

        // Unknown email -> same generic message, no notification sent
        $unknown = $this->post('/forgot-password', ['email' => 'nobody@example.com'])
            ->assertRedirect()
            ->assertSessionHas('status');
        Notification::assertNothingSentTo(new User(['email' => 'nobody@example.com']));
        $this->assertSame(
            $known->getSession()->get('status'),
            $unknown->getSession()->get('status')
        );
    }

    public function test_valid_token_resets_password_and_invalid_token_fails(): void
    {
        $user = User::query()->create([
            'name' => 'Reset Complete',
            'email' => 'done@example.com',
            'password' => Hash::make('OldPass123'),
            'role' => User::ROLE_USER,
            'status' => User::STATUS_ACTIVE,
            'approved_at' => now(),
        ]);

        $token = Password::createToken($user);

        // Reset form renders cleanly with logo & prefilled email
        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertStatus(200)
            ->assertSee('Reset Password')
            ->assertSee('brand/hoa-downloader-logo.svg', false)
            ->assertSee('done@example.com');

        // Invalid token rejected
        $this->post('/reset-password', [
            'token' => 'invalid-token-xyz',
            'email' => $user->email,
            'password' => 'NewPass456',
            'password_confirmation' => 'NewPass456',
        ])->assertSessionHasErrors('email');

        // Valid token resets password cleanly
        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPass456',
            'password_confirmation' => 'NewPass456',
        ])->assertRedirect(route('auth.login'))
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertFalse(Hash::check('OldPass123', $user->password));
        $this->assertTrue(Hash::check('NewPass456', $user->password));
    }
}
