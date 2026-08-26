<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();

        // 1. Clean up old temporary permissions
        $oldSlugs = ['menu.manage', 'menu.qr_manage'];
        $oldPermIds = DB::table('permissions')->whereIn('slug', $oldSlugs)->pluck('id')->toArray();
        DB::table('role_permission')->whereIn('permission_id', $oldPermIds)->delete();
        DB::table('permissions')->whereIn('slug', $oldSlugs)->delete();

        // 2. Define the new separate permissions
        $permissions = [
            [
                'name' => 'Manage Categories',
                'slug' => 'menu.categories',
                'module' => 'Menu & QR',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Manage Dishes',
                'slug' => 'menu.items',
                'module' => 'Menu & QR',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Manage Offers & Discounts',
                'slug' => 'menu.offers',
                'module' => 'Menu & QR',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Manage QR Codes',
                'slug' => 'menu.qr_manage',
                'module' => 'Menu & QR',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        // Insert new permissions
        DB::table('permissions')->insert($permissions);

        // Fetch new permission IDs
        $newPermSlugs = ['menu.categories', 'menu.items', 'menu.offers', 'menu.qr_manage'];
        $newPermIds = DB::table('permissions')
            ->whereIn('slug', $newPermSlugs)
            ->pluck('id')
            ->toArray();

        // Assign to 'admin' and 'manager' roles
        $roles = DB::table('roles')
            ->whereIn('slug', ['admin', 'manager'])
            ->pluck('id')
            ->toArray();

        $rolePermissionInserts = [];
        foreach ($roles as $roleId) {
            foreach ($newPermIds as $permId) {
                $rolePermissionInserts[] = [
                    'role_id' => $roleId,
                    'permission_id' => $permId,
                ];
            }
        }

        DB::table('role_permission')->insert($rolePermissionInserts);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $newPermSlugs = ['menu.categories', 'menu.items', 'menu.offers', 'menu.qr_manage'];
        $permIds = DB::table('permissions')->whereIn('slug', $newPermSlugs)->pluck('id')->toArray();

        DB::table('role_permission')->whereIn('permission_id', $permIds)->delete();
        DB::table('permissions')->whereIn('slug', $newPermSlugs)->delete();
    }
};
