<?php

namespace Tests\Feature;

use App\Models\Floor;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TableCallingTest extends TestCase
{
    use RefreshDatabase;

    protected Table $table;
    protected User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $floor = Floor::create([
            'name' => 'Main Floor',
            'floor_number' => 1,
            'is_active' => true,
        ]);

        $this->table = Table::create([
            'floor_id' => $floor->id,
            'table_number' => '10',
            'capacity' => 4,
            'status' => 'available',
        ]);

        $this->staff = User::factory()->create([
            'role' => 'manager',
        ]);
    }

    public function test_customer_can_call_staff_with_valid_table(): void
    {
        // 1. Post request from customer to call staff
        $response = $this->postJson(route('customer.call_staff'), [
            'table_number' => '10'
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true
        ]);

        // Verify table state in database
        $this->table->refresh();
        $this->assertTrue((bool) $this->table->calling_staff);
    }

    public function test_customer_cannot_call_staff_without_table(): void
    {
        $response = $this->postJson(route('customer.call_staff'));

        $response->assertStatus(400);
    }

    public function test_staff_can_view_active_calls(): void
    {
        // Set calling staff
        $this->table->update(['calling_staff' => true]);

        // Get calls as authenticated staff
        $response = $this->actingAs($this->staff)->getJson(route('admin.tables.active_calls'));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true
        ]);
        $this->assertCount(1, $response->json('tables'));
        $this->assertEquals('10', $response->json('tables.0.table_number'));
    }

    public function test_staff_can_dismiss_active_call(): void
    {
        // Set calling staff
        $this->table->update(['calling_staff' => true]);

        // Dismiss call as authenticated staff
        $response = $this->actingAs($this->staff)->postJson(route('admin.tables.dismiss_call', $this->table->id));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true
        ]);

        // Verify table state in database
        $this->table->refresh();
        $this->assertFalse((bool) $this->table->calling_staff);
    }
}
