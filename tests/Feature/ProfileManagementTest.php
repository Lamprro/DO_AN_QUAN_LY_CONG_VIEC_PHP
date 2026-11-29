<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_renders_horizontal_tabs_and_guards(): void
    {
        $user = User::factory()->create([
            'name' => 'Nguyen Van A',
            'email' => 'profile-a@example.test',
            'timezone' => 'Asia/Ho_Chi_Minh',
        ]);

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertOk()
            ->assertSee('data-profile-shell', false)
            ->assertSee('data-profile-tab="account"', false)
            ->assertSee('Thông tin tài khoản')
            ->assertSee('data-profile-tab="password"', false)
            ->assertSee('Đổi mật khẩu')
            ->assertSee('Lưu thông tin')
            ->assertSee('type="hidden" id="profile-current-password" name="current_password"', false)
            ->assertSee('id="profile-email-verify-dialog"', false)
            ->assertSee('id="profile-unsaved-dialog"', false)
            ->assertSee('Lưu thay đổi')
            ->assertSee('Bỏ thay đổi')
            ->assertSee('Ở lại tab hiện tại')
            ->assertSee('js/profile-tabs.js', false);
    }

    public function test_updating_name_and_timezone_without_email_change_does_not_require_password(): void
    {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'keep@example.test',
            'timezone' => 'Asia/Ho_Chi_Minh',
        ]);

        $response = $this->actingAs($user)
            ->patchJson(route('profile.update'), [
                'name' => 'New Name',
                'email' => 'keep@example.test',
                'timezone' => 'Asia/Tokyo',
            ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'requires_verification' => false,
                'user' => [
                    'name' => 'New Name',
                    'email' => 'keep@example.test',
                    'timezone' => 'Asia/Tokyo',
                ],
            ]);

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame('Asia/Tokyo', $user->timezone);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_changing_email_requires_valid_current_password(): void
    {
        $user = User::factory()->create([
            'name' => 'Email Changer',
            'email' => 'old-mail@example.test',
            'password' => 'Secret123!',
            'timezone' => 'Asia/Ho_Chi_Minh',
        ]);

        $this->actingAs($user)
            ->patchJson(route('profile.update'), [
                'name' => 'Email Changer',
                'email' => 'new-mail@example.test',
                'timezone' => 'Asia/Ho_Chi_Minh',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('current_password');

        $this->actingAs($user)
            ->patchJson(route('profile.update'), [
                'name' => 'Email Changer',
                'email' => 'new-mail@example.test',
                'timezone' => 'Asia/Ho_Chi_Minh',
                'current_password' => 'WrongPassword1!',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('current_password');

        $ok = $this->actingAs($user)
            ->patchJson(route('profile.update'), [
                'name' => 'Email Changer',
                'email' => 'new-mail@example.test',
                'timezone' => 'Asia/Ho_Chi_Minh',
                'current_password' => 'Secret123!',
            ]);

        $ok->assertOk()
            ->assertJson([
                'success' => true,
                'requires_verification' => true,
                'redirect_url' => route('verification.notice'),
                'user' => [
                    'email' => 'new-mail@example.test',
                ],
            ]);

        $user->refresh();
        $this->assertSame('new-mail@example.test', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_password_tab_updates_password_independently(): void
    {
        $user = User::factory()->create([
            'name' => 'Stay Same',
            'email' => 'stay-same@example.test',
            'password' => 'CurrentPass123!',
        ]);

        $this->actingAs($user)
            ->putJson(route('password.update'), [
                'current_password' => 'WrongPass123!',
                'password' => 'NewSecret123!',
                'password_confirmation' => 'NewSecret123!',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('current_password');

        $this->actingAs($user)
            ->putJson(route('password.update'), [
                'current_password' => 'CurrentPass123!',
                'password' => 'NewSecret123!',
                'password_confirmation' => 'NewSecret123!',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $user->refresh();
        $this->assertTrue(Hash::check('NewSecret123!', $user->password));
        $this->assertSame('Stay Same', $user->name);
        $this->assertSame('stay-same@example.test', $user->email);
    }

    public function test_non_js_password_update_redirects_back_keeping_password_tab(): void
    {
        $user = User::factory()->create([
            'password' => 'OldPass123!',
        ]);

        $response = $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('password.update'), [
                '_profile_tab' => 'password',
                'current_password' => 'OldPass123!',
                'password' => 'BrandNew99!',
                'password_confirmation' => 'BrandNew99!',
            ]);

        $response->assertRedirect(route('profile.edit'))
            ->assertSessionHas('profile_active_tab', 'password');
    }
}
