<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReceptionistManagementControllerTest extends TestCase
{
    public function test_admin_can_create_a_receptionist_account_with_a_hashed_password(): void
    {
        Storage::fake('local');
        $this->seedStaffAccounts([
            $this->staffAccount('admin', 'manager'),
        ]);

        $response = $this->withSession([
            'staff' => ['username' => 'manager', 'role' => 'admin'],
        ])->post('/admin/receptionists', [
            'username' => 'frontdesk',
            'password' => 'SecurePass123',
            'password_confirmation' => 'SecurePass123',
        ]);

        $response->assertRedirect(route('admin.receptionists.index'));
        $staff = json_decode(
            Storage::disk('local')->get('staff.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $this->assertCount(2, $staff);
        $this->assertSame('receptionist', $staff[1]['role']);
        $this->assertSame('frontdesk', $staff[1]['username']);
        $this->assertNotSame('SecurePass123', $staff[1]['password']);
        $this->assertTrue(Hash::check('SecurePass123', $staff[1]['password']));
    }

    public function test_admin_can_open_the_receptionist_accounts_page(): void
    {
        Storage::fake('local');
        $this->seedStaffAccounts([
            $this->staffAccount('admin', 'manager'),
            $this->staffAccount('receptionist', 'frontdesk'),
        ]);

        $response = $this->withSession([
            'staff' => ['username' => 'manager', 'role' => 'admin'],
        ])->get('/admin/receptionists');

        $response->assertOk()
            ->assertSee('Manage Receptionists')
            ->assertSee('frontdesk')
            ->assertSee('Add Receptionist');
    }

    public function test_admin_cannot_create_a_duplicate_receptionist_username(): void
    {
        Storage::fake('local');
        $this->seedStaffAccounts([
            $this->staffAccount('admin', 'manager'),
            $this->staffAccount('receptionist', 'frontdesk'),
        ]);

        $response = $this->withSession([
            'staff' => ['username' => 'manager', 'role' => 'admin'],
        ])->post('/admin/receptionists', [
            'username' => 'FrontDesk',
            'password' => 'SecurePass123',
            'password_confirmation' => 'SecurePass123',
        ]);

        $response->assertSessionHasErrors('username');
        $staff = json_decode(
            Storage::disk('local')->get('staff.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        $this->assertCount(2, $staff);
    }

    public function test_admin_can_remove_a_receptionist_account(): void
    {
        Storage::fake('local');
        $this->seedStaffAccounts([
            $this->staffAccount('admin', 'manager'),
            $this->staffAccount('receptionist', 'frontdesk'),
        ]);

        $response = $this->withSession([
            'staff' => ['username' => 'manager', 'role' => 'admin'],
        ])->delete('/admin/receptionists/frontdesk');

        $response->assertRedirect(route('admin.receptionists.index'));
        $staff = json_decode(
            Storage::disk('local')->get('staff.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        $this->assertCount(1, $staff);
        $this->assertSame('manager', $staff[0]['username']);
    }

    public function test_receptionist_cannot_manage_staff_accounts(): void
    {
        Storage::fake('local');
        $this->seedStaffAccounts([
            $this->staffAccount('admin', 'manager'),
            $this->staffAccount('receptionist', 'frontdesk'),
        ]);

        $response = $this->withSession([
            'staff' => ['username' => 'frontdesk', 'role' => 'receptionist'],
        ])->post('/admin/receptionists', [
            'username' => 'newdesk',
            'password' => 'SecurePass123',
            'password_confirmation' => 'SecurePass123',
        ]);

        $response->assertForbidden();
        $this->assertCount(2, json_decode(
            Storage::disk('local')->get('staff.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        ));
    }

    public function test_removed_receptionist_session_is_redirected_to_login(): void
    {
        Storage::fake('local');
        $this->seedStaffAccounts([
            $this->staffAccount('admin', 'manager'),
        ]);

        $response = $this->withSession([
            'staff' => ['username' => 'frontdesk', 'role' => 'receptionist'],
        ])->get('/receptionist');

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors('login');
    }

    private function staffAccount(string $role, string $username): array
    {
        return [
            'role' => $role,
            'username' => $username,
            'password' => 'test-hash',
        ];
    }

    private function seedStaffAccounts(array $accounts): void
    {
        Storage::disk('local')->put(
            'staff.json',
            json_encode($accounts, JSON_THROW_ON_ERROR),
        );
    }
}
