<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create roles table
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        // 2. Create permissions table
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('module');
            $table->timestamps();
        });

        // 3. Create role_permission pivot table
        Schema::create('role_permission', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        // 4. Create user_permission pivot table
        Schema::create('user_permission', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->primary(['user_id', 'permission_id']);
        });

        // 5. Seed Predefined Permissions
        $permissions = [
            // POS & Orders
            ['name' => 'View POS', 'slug' => 'pos.view', 'module' => 'POS & Orders'],
            ['name' => 'Create Order', 'slug' => 'pos.create_order', 'module' => 'POS & Orders'],
            ['name' => 'Apply Discount', 'slug' => 'pos.apply_discount', 'module' => 'POS & Orders'],
            ['name' => 'Cancel Order', 'slug' => 'pos.cancel_order', 'module' => 'POS & Orders'],
            ['name' => 'Process Refund', 'slug' => 'pos.refund', 'module' => 'POS & Orders'],

            // Dining & Tables
            ['name' => 'View Tables', 'slug' => 'tables.view', 'module' => 'Dining & Tables'],
            ['name' => 'Manage Tables', 'slug' => 'tables.manage', 'module' => 'Dining & Tables'],
            ['name' => 'Transfer Tables', 'slug' => 'tables.transfer', 'module' => 'Dining & Tables'],

            // Kitchen Display
            ['name' => 'View Kitchen Display', 'slug' => 'kitchen.view', 'module' => 'Kitchen Display'],
            ['name' => 'Update Kitchen Status', 'slug' => 'kitchen.update_status', 'module' => 'Kitchen Display'],

            // Inventory & BOM
            ['name' => 'View Inventory', 'slug' => 'inventory.view', 'module' => 'Inventory & BOM'],
            ['name' => 'Manage Raw Materials', 'slug' => 'inventory.manage_raw', 'module' => 'Inventory & BOM'],
            ['name' => 'Manage Recipes (BOM)', 'slug' => 'inventory.recipes', 'module' => 'Inventory & BOM'],
            ['name' => 'Log Waste', 'slug' => 'inventory.waste', 'module' => 'Inventory & BOM'],

            // Suppliers & Purchases
            ['name' => 'View Suppliers', 'slug' => 'suppliers.view', 'module' => 'Suppliers & Purchases'],
            ['name' => 'Manage Purchases', 'slug' => 'suppliers.purchases', 'module' => 'Suppliers & Purchases'],

            // Shifts & Cash
            ['name' => 'Open/Close Shifts', 'slug' => 'shifts.open_close', 'module' => 'Shifts & Cash'],
            ['name' => 'Log Shift Expenses', 'slug' => 'shifts.expenses', 'module' => 'Shifts & Cash'],
            ['name' => 'View Shift Reports', 'slug' => 'shifts.view_reports', 'module' => 'Shifts & Cash'],

            // CRM & Customers
            ['name' => 'View CRM', 'slug' => 'crm.view', 'module' => 'CRM & Customers'],
            ['name' => 'Manage Customers', 'slug' => 'crm.manage', 'module' => 'CRM & Customers'],

            // Reports & P&L
            ['name' => 'View Financial Reports', 'slug' => 'reports.financial_view', 'module' => 'Reports & P&L'],
            ['name' => 'Export Financials', 'slug' => 'reports.export', 'module' => 'Reports & P&L'],

            // Staff & Roles
            ['name' => 'Manage Users', 'slug' => 'users.manage', 'module' => 'Staff & Roles'],
            ['name' => 'Manage Roles & Permissions', 'slug' => 'roles.manage', 'module' => 'Staff & Roles'],
        ];

        $now = now();
        foreach ($permissions as &$perm) {
            $perm['created_at'] = $now;
            $perm['updated_at'] = $now;
        }
        DB::table('permissions')->insert($permissions);

        // 6. Seed Predefined Roles
        $roles = [
            ['name' => 'Super Admin', 'slug' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Branch Manager', 'slug' => 'manager', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Cashier', 'slug' => 'cashier', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Kitchen Chef', 'slug' => 'kitchen', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Waiter / Captain', 'slug' => 'captain', 'created_at' => $now, 'updated_at' => $now],
        ];
        DB::table('roles')->insert($roles);

        // Fetch DB IDs
        $dbPermissions = DB::table('permissions')->pluck('id', 'slug')->toArray();
        $dbRoles = DB::table('roles')->pluck('id', 'slug')->toArray();

        // 7. Map Role Permissions
        $rolePermissionsMapping = [
            'admin' => array_keys($dbPermissions), // all
            'manager' => array_keys($dbPermissions), // all
            'cashier' => [
                'pos.view', 'pos.create_order', 'pos.apply_discount',
                'tables.view', 'tables.transfer',
                'shifts.open_close', 'shifts.expenses', 'shifts.view_reports'
            ],
            'kitchen' => [
                'kitchen.view', 'kitchen.update_status'
            ],
            'captain' => [
                'pos.view', 'pos.create_order', 'tables.view', 'tables.transfer'
            ]
        ];

        $rolePermissionInserts = [];
        foreach ($rolePermissionsMapping as $roleSlug => $permSlugs) {
            $roleId = $dbRoles[$roleSlug] ?? null;
            if ($roleId) {
                foreach ($permSlugs as $slug) {
                    $permId = $dbPermissions[$slug] ?? null;
                    if ($permId) {
                        $rolePermissionInserts[] = [
                            'role_id' => $roleId,
                            'permission_id' => $permId,
                        ];
                    }
                }
            }
        }
        DB::table('role_permission')->insert($rolePermissionInserts);
    }

    public function down(): void
    {
        Schema::dropIfExists('user_permission');
        Schema::dropIfExists('role_permission');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
