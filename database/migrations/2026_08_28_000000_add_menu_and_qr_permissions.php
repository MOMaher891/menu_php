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
        $permissions = [
            [
                'name' => 'Manage Menu & Categories',
                'slug' => 'menu.manage',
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

        // Insert permissions
        DB::table('permissions')->insert($permissions);

        // Fetch new permission IDs
        $newPermIds = DB::table('permissions')
            ->whereIn('slug', ['menu.manage', 'menu.qr_manage'])
            ->pluck('id')
            ->toArray();

        // Assign these permissions to 'admin' and 'manager' roles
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
        $newPermSlugs = ['menu.manage', 'menu.qr_manage'];
        
        $permIds = DB::table('permissions')
            ->whereIn('slug', $newPermSlugs)
            ->pluck('id')
            ->toArray();

        // Delete pivot records
        DB::table('role_permission')->whereIn('permission_id', $permIds)->delete();

        // Delete permissions
        DB::table('permissions')->whereIn('slug', $newPermSlugs)->delete();
    }
};
