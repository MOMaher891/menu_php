<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create work_shifts table
        Schema::create('work_shifts', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Morning, Evening, Full Day
            $table->time('start_time');
            $table->time('end_time');
            $table->integer('grace_period_minutes')->default(15);
            $table->timestamps();
        });

        // 2. Create employees table
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('phone');
            $table->string('national_id');
            $table->enum('department', ['kitchen', 'hall', 'cashier', 'delivery', 'management']);
            $table->string('job_title');
            $table->string('pin_code', 4)->unique();
            $table->enum('salary_type', ['monthly', 'shift', 'hourly']);
            $table->decimal('base_salary', 12, 2);
            $table->decimal('delivery_commission', 12, 2)->default(0);
            $table->integer('daily_working_hours')->default(8);
            $table->date('hire_date');
            $table->enum('status', ['active', 'on_leave', 'terminated']);
            $table->timestamps();
        });

        // 3. Create attendances table
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('work_shift_id')->nullable()->constrained('work_shifts')->nullOnDelete();
            $table->date('date');
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->integer('late_minutes')->default(0);
            $table->integer('overtime_minutes')->default(0);
            $table->enum('status', ['present', 'absent', 'late', 'leave', 'rest_day']);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 4. Create salary_advances table
        Schema::create('salary_advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('request_date');
            $table->string('deduction_month', 7); // YYYY-MM
            $table->enum('status', ['pending', 'approved', 'deducted']);
            $table->text('reason')->nullable();
            $table->timestamps();
        });

        // 5. Create employee_adjustments table
        Schema::create('employee_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->enum('type', ['penalty', 'bonus']);
            $table->enum('calculation_type', ['fixed_amount', 'days', 'hours']);
            $table->decimal('value', 12, 2);
            $table->decimal('total_amount', 12, 2);
            $table->date('date');
            $table->text('reason')->nullable();
            $table->timestamps();
        });

        // 6. Create payrolls table
        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('month', 7); // YYYY-MM
            $table->decimal('base_salary', 12, 2);
            $table->integer('attended_days');
            $table->integer('absent_days');
            $table->decimal('overtime_amount', 12, 2);
            $table->decimal('bonuses_amount', 12, 2);
            $table->decimal('deductions_amount', 12, 2);
            $table->decimal('advances_amount', 12, 2);
            $table->decimal('delivery_commissions', 12, 2);
            $table->decimal('net_salary', 12, 2);
            $table->enum('payment_status', ['unpaid', 'paid']);
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        // 7. Seed Predefined Permissions for HR & Payroll
        $permissions = [
            ['name' => 'Manage Employees', 'slug' => 'hr.employees', 'module' => 'HR & Payroll'],
            ['name' => 'Manage Attendance', 'slug' => 'hr.attendance', 'module' => 'HR & Payroll'],
            ['name' => 'Manage Adjustments', 'slug' => 'hr.adjustments', 'module' => 'HR & Payroll'],
            ['name' => 'Manage Payroll', 'slug' => 'hr.payroll', 'module' => 'HR & Payroll'],
        ];

        $now = now();
        foreach ($permissions as &$perm) {
            $perm['created_at'] = $now;
            $perm['updated_at'] = $now;
        }

        DB::table('permissions')->insert($permissions);

        // Fetch inserted permission IDs
        $insertedPermIds = DB::table('permissions')
            ->whereIn('slug', ['hr.employees', 'hr.attendance', 'hr.adjustments', 'hr.payroll'])
            ->pluck('id')
            ->toArray();

        // Assign these permissions to 'admin' and 'manager' roles
        $roles = DB::table('roles')->whereIn('slug', ['admin', 'manager'])->get();
        
        $rolePermissionInserts = [];
        foreach ($roles as $role) {
            foreach ($insertedPermIds as $permId) {
                $rolePermissionInserts[] = [
                    'role_id' => $role->id,
                    'permission_id' => $permId,
                ];
            }
        }
        
        if (!empty($rolePermissionInserts)) {
            DB::table('role_permission')->insertOrIgnore($rolePermissionInserts);
        }

        // 8. Seed Predefined Work Shifts
        DB::table('work_shifts')->insert([
            [
                'name' => 'Morning',
                'start_time' => '08:00:00',
                'end_time' => '16:00:00',
                'grace_period_minutes' => 15,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Evening',
                'start_time' => '16:00:00',
                'end_time' => '00:00:00',
                'grace_period_minutes' => 15,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Full Day',
                'start_time' => '09:00:00',
                'end_time' => '21:00:00',
                'grace_period_minutes' => 15,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('payrolls');
        Schema::dropIfExists('employee_adjustments');
        Schema::dropIfExists('salary_advances');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('work_shifts');

        // Delete HR permissions
        $hrPermSlugs = ['hr.employees', 'hr.attendance', 'hr.adjustments', 'hr.payroll'];
        $permIds = DB::table('permissions')->whereIn('slug', $hrPermSlugs)->pluck('id')->toArray();
        
        DB::table('role_permission')->whereIn('permission_id', $permIds)->delete();
        DB::table('user_permission')->whereIn('permission_id', $permIds)->delete();
        DB::table('permissions')->whereIn('slug', $hrPermSlugs)->delete();
    }
};
