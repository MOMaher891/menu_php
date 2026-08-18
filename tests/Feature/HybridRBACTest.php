<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HybridRBACTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_bypasses_all_checks()
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin);
        
        $this->assertTrue($admin->hasPermission('reports.financial_view'));
        $this->assertTrue($admin->hasPermission('random.permission.slug'));
    }

    public function test_role_based_permissions_allow_access()
    {
        $cashier = User::factory()->create([
            'role' => 'cashier',
        ]);

        $this->actingAs($cashier);

        $this->assertTrue($cashier->hasPermission('pos.view'));
        $this->assertTrue($cashier->hasPermission('tables.view'));
        $this->assertFalse($cashier->hasPermission('reports.financial_view'));
    }

    public function test_direct_user_permission_overrides()
    {
        $cashier = User::factory()->create([
            'role' => 'cashier',
        ]);

        $financialReportPermission = Permission::where('slug', 'reports.financial_view')->first();

        $this->assertFalse($cashier->hasPermission('reports.financial_view'));

        $cashier->permissions()->sync([$financialReportPermission->id]);

        $this->assertTrue($cashier->hasPermission('reports.financial_view'));
    }

    public function test_middleware_blocks_unauthorized_routes()
    {
        $cashier = User::factory()->create([
            'role' => 'cashier',
        ]);

        $this->actingAs($cashier);

        $response = $this->get(route('admin.reports.index'));

        $response->assertStatus(403);
    }

    public function test_middleware_allows_authorized_routes()
    {
        $cashier = User::factory()->create([
            'role' => 'cashier',
        ]);

        $this->actingAs($cashier);

        $response = $this->get(route('admin.pos.index'));

        $response->assertStatus(200);
    }
}
