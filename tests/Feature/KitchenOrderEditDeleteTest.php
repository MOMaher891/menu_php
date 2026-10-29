<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Floor;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KitchenOrderEditDeleteTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create([
            'role' => 'admin',
        ]);
    }

    public function test_kitchen_index_returns_active_orders_items_and_tables(): void
    {
        $floor = Floor::create(['name' => 'Main Hall']);
        $table = Table::create([
            'floor_id' => $floor->id,
            'table_number' => '10',
            'capacity' => 4,
            'status' => 'busy'
        ]);

        $category = Category::create(['name' => 'Burgers']);
        $item = Item::create([
            'category_id' => $category->id,
            'name' => ['en' => 'Burger', 'ar' => 'برجر'],
            'price' => 100,
            'is_available' => true
        ]);

        $order = Order::create([
            'type' => 'dine_in',
            'table_number' => '10',
            'status' => 'in_kitchen',
            'total_amount' => 100
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'item_id' => $item->id,
            'name' => 'Burger',
            'price' => 100,
            'quantity' => 1
        ]);

        $response = $this->actingAs($this->adminUser)
            ->getJson(route('admin.kitchen.index'));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'orders')
            ->assertJsonCount(1, 'available_items')
            ->assertJsonCount(1, 'tables');
    }

    public function test_kitchen_update_order_modifies_items_and_recalculates(): void
    {
        $category = Category::create(['name' => 'Burgers']);
        $item1 = Item::create([
            'category_id' => $category->id,
            'name' => ['en' => 'Burger 1', 'ar' => 'برجر 1'],
            'price' => 100,
            'is_available' => true
        ]);
        $item2 = Item::create([
            'category_id' => $category->id,
            'name' => ['en' => 'Fries', 'ar' => 'بطاطس'],
            'price' => 40,
            'is_available' => true
        ]);

        $order = Order::create([
            'type' => 'takeaway',
            'pickup_token' => 'TK-101',
            'status' => 'pending',
            'total_amount' => 100
        ]);

        $orderItem1 = OrderItem::create([
            'order_id' => $order->id,
            'item_id' => $item1->id,
            'name' => 'Burger 1',
            'price' => 100,
            'quantity' => 1
        ]);

        $response = $this->actingAs($this->adminUser)
            ->putJson(route('admin.kitchen.orders.update', $order), [
                'type' => 'takeaway',
                'pickup_token' => 'TK-999',
                'special_instructions' => 'Extra crispy please',
                'items' => [
                    [
                        'id' => $orderItem1->id,
                        'item_id' => $item1->id,
                        'name' => 'Burger 1',
                        'price' => 100,
                        'quantity' => 2,
                    ],
                    [
                        'item_id' => $item2->id,
                        'name' => 'Fries',
                        'price' => 40,
                        'quantity' => 1,
                    ]
                ]
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $order->refresh();
        $this->assertEquals('TK-999', $order->pickup_token);
        $this->assertEquals('Extra crispy please', $order->special_instructions);
        $this->assertEquals(240, (float) $order->total_amount);
        $this->assertCount(2, $order->items);
    }

    public function test_kitchen_delete_order_cancels_and_frees_table(): void
    {
        $floor = Floor::create(['name' => 'Main Hall']);
        $table = Table::create([
            'floor_id' => $floor->id,
            'table_number' => '5',
            'capacity' => 4,
            'status' => 'busy'
        ]);

        $order = Order::create([
            'type' => 'dine_in',
            'table_number' => '5',
            'status' => 'in_kitchen',
            'total_amount' => 150
        ]);

        $response = $this->actingAs($this->adminUser)
            ->deleteJson(route('admin.kitchen.orders.destroy', $order), [
                'permanent' => 0
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $order->refresh();
        $this->assertEquals('cancelled', $order->status);
        $this->assertNotNull($order->cancelled_at);

        $table->refresh();
        $this->assertEquals('available', $table->status);
    }

    public function test_kitchen_delete_order_permanently_removes_from_database(): void
    {
        $order = Order::create([
            'type' => 'takeaway',
            'pickup_token' => 'TK-55',
            'status' => 'pending',
            'total_amount' => 80
        ]);

        $response = $this->actingAs($this->adminUser)
            ->deleteJson(route('admin.kitchen.orders.destroy', $order), [
                'permanent' => 1
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
    }

    public function test_kitchen_receipt_data_returns_order_receipt_payload(): void
    {
        $order = Order::create([
            'type' => 'dine_in',
            'table_number' => '7',
            'status' => 'in_kitchen',
            'total_amount' => 120
        ]);

        $response = $this->actingAs($this->adminUser)
            ->getJson(route('admin.kitchen.orders.receipt_data', $order));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('receipt.id', $order->id)
            ->assertJsonPath('receipt.table_number', __('Table') . ' 7');
    }
}
