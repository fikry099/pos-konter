<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_update_and_deactivate_employee(): void
    {
        $store = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $owner = User::factory()->create(['role' => 'owner', 'store_id' => $store->id]);

        $this->actingAs($owner)
            ->post(route('owner.employees.store'), ['name' => 'Suryadi'])
            ->assertRedirect(route('owner.employees.index'))
            ->assertSessionHas('success');

        $employee = User::where('role', 'karyawan')->where('name', 'Suryadi')->firstOrFail();
        $this->assertTrue($employee->is_active);
        $this->assertNull($employee->store_id);

        $this->actingAs($owner)
            ->put(route('owner.employees.update', $employee), [
                'name' => 'Suryadi Updated',
                'is_active' => true,
            ])
            ->assertRedirect(route('owner.employees.index'))
            ->assertSessionHas('success');

        $employee->refresh();
        $this->assertSame('Suryadi Updated', $employee->name);
        $this->assertTrue($employee->is_active);

        $this->actingAs($owner)
            ->delete(route('owner.employees.destroy', $employee))
            ->assertRedirect();

        $employee->refresh();
        $this->assertFalse($employee->is_active);
    }

    public function test_karyawan_cannot_access_employee_management(): void
    {
        $employee = User::factory()->create(['role' => 'karyawan', 'is_active' => true]);

        $this->actingAs($employee)
            ->get(route('owner.employees.index'))
            ->assertRedirect(route('pos.index'));
    }

    public function test_employee_name_is_required(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'store_id' => null]);

        $this->actingAs($owner)
            ->from(route('owner.employees.create'))
            ->post(route('owner.employees.store'), ['name' => ''])
            ->assertRedirect(route('owner.employees.create'))
            ->assertSessionHasErrors(['name']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_inactive_employees_are_hidden_until_inactive_filter_is_selected(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'store_id' => null]);
        $activeEmployee = User::factory()->create([
            'role' => 'karyawan',
            'store_id' => null,
            'is_active' => true,
            'name' => 'Karyawan Aktif',
        ]);
        $inactiveEmployee = User::factory()->create([
            'role' => 'karyawan',
            'store_id' => null,
            'is_active' => false,
            'name' => 'Karyawan Nonaktif',
        ]);

        $defaultResponse = $this->actingAs($owner)
            ->get(route('owner.employees.index'))
            ->assertOk();

        $defaultNames = collect($defaultResponse->viewData('employees')->items())
            ->pluck('name')
            ->all();

        $this->assertContains('Karyawan Aktif', $defaultNames);
        $this->assertNotContains('Karyawan Nonaktif', $defaultNames);

        $inactiveResponse = $this->actingAs($owner)
            ->get(route('owner.employees.index', ['status' => 'inactive']))
            ->assertOk();

        $inactiveNames = collect($inactiveResponse->viewData('employees')->items())
            ->pluck('name')
            ->all();

        $this->assertContains('Karyawan Nonaktif', $inactiveNames);
        $this->assertNotContains('Karyawan Aktif', $inactiveNames);
    }
}
