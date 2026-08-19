<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_profile_edit_page()
    {
        $response = $this->get(route('admin.profile.edit'));
        $response->assertRedirect(route('admin.login'));
    }

    public function test_authenticated_staff_can_view_profile_edit_page()
    {
        $user = User::factory()->create([
            'role' => 'manager',
        ]);

        $response = $this->actingAs($user)->get(route('admin.profile.edit'));
        $response->assertStatus(200);
        $response->assertSee($user->name);
        $response->assertSee($user->email);
    }

    public function test_staff_can_update_profile_without_changing_password()
    {
        $user = User::factory()->create([
            'name' => 'Original Name',
            'email' => 'original@example.com',
            'role' => 'manager',
        ]);

        $response = $this->actingAs($user)->from(route('admin.profile.edit'))->put(route('admin.profile.update'), [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
        ]);

        $response->assertRedirect(route('admin.profile.edit'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
        ]);
    }

    public function test_staff_cannot_update_profile_to_duplicate_email()
    {
        $otherUser = User::factory()->create([
            'email' => 'duplicate@example.com',
        ]);

        $user = User::factory()->create([
            'name' => 'My Name',
            'email' => 'my@example.com',
            'role' => 'manager',
        ]);

        $response = $this->actingAs($user)->put(route('admin.profile.update'), [
            'name' => 'My Name',
            'email' => 'duplicate@example.com',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_staff_must_provide_correct_current_password_to_update_password()
    {
        $user = User::factory()->create([
            'password' => Hash::make('oldpassword'),
            'role' => 'manager',
        ]);

        // Wrong current password
        $response = $this->actingAs($user)->put(route('admin.profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'current_password' => 'wrongpassword',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('oldpassword', $user->fresh()->password));
    }

    public function test_staff_can_update_password_with_valid_current_password()
    {
        $user = User::factory()->create([
            'password' => Hash::make('oldpassword'),
            'role' => 'manager',
        ]);

        $response = $this->actingAs($user)->from(route('admin.profile.edit'))->put(route('admin.profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'current_password' => 'oldpassword',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertRedirect(route('admin.profile.edit'));
        $response->assertSessionHas('success');
        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
    }
}
