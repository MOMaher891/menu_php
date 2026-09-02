<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderReceiptTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Order $order;
    protected Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        Setting::updateOrCreate(['key' => 'site_name'], ['value' => 'Gourmet Burger Kitchen']);
        Setting::updateOrCreate(['key' => 'tax_rate'], ['value' => '14']);

        $category = Category::create([
            'name' => ['en' => 'Burgers', 'ar' => 'برجر'],
            'is_active' => true,
        ]);

        $this->item = Item::create([
            'category_id' => $category->id,
            'name' => ['en' => 'Double Truffle Burger', 'ar' => 'دبل ترافل برجر'],
            'price' => 250.00,
            'is_available' => true,
        ]);

        $customer = Customer::create([
            'name' => 'Ahmed Mansour',
            'phone' => '01012345678',
        ]);

        $this->order = Order::create([
            'customer_id' => $customer->id,
            'type' => 'dine_in',
            'status' => 'completed',
            'table_number' => '12',
            'total_amount' => 285.00,
            'tax_amount' => 35.00,
            'discount_amount' => 0.00,
            'delivery_fee' => 0.00,
            'pickup_token' => 'TK-789',
            'serving_captain' => 'Chef Mario',
        ]);

        OrderItem::create([
            'order_id' => $this->order->id,
            'item_id' => $this->item->id,
            'name' => 'Double Truffle Burger',
            'quantity' => 1,
            'price' => 250.00,
            'size' => 'Large',
            'modifiers' => ['Extra Cheese', 'Caramelized Onions'],
        ]);

        Payment::create([
            'order_id' => $this->order->id,
            'amount' => 285.00,
            'payment_method' => 'Visa/Mastercard',
            'status' => 'completed',
        ]);
    }

    public function test_guest_cannot_access_orders_routes()
    {
        $this->get(route('admin.orders.index'))
            ->assertRedirect(route('admin.login'));

        $this->get(route('admin.orders.show', $this->order))
            ->assertRedirect(route('admin.login'));

        $this->get(route('admin.orders.receipt_data', $this->order))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_view_orders_index_with_receipt_actions()
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.orders.index'));

        $response->assertOk();
        $response->assertSee('Ahmed Mansour');
        $response->assertSee('TK-789');
        $response->assertSee('285.00');
        $response->assertSee('receipt-print-area');
    }

    public function test_admin_can_view_single_order_details_and_thermal_receipt()
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.orders.show', $this->order));

        $response->assertOk();
        $response->assertSee('#' . $this->order->id);
        $response->assertSee('TK-789');
        $response->assertSee('Ahmed Mansour');
        $response->assertSee('01012345678');
        $response->assertSee('Chef Mario');
        $response->assertSee('receipt-print-area');
    }

    public function test_order_receipt_data_api_returns_structured_payload()
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.orders.receipt_data', $this->order));

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'receipt' => [
                    'id' => $this->order->id,
                    'pickup_token' => 'TK-789',
                    'customer_name' => 'Ahmed Mansour',
                    'customer_phone' => '01012345678',
                    'total' => 285.00,
                    'cashier_name' => 'Chef Mario',
                ],
            ]);

        $this->assertTrue(!empty($response->json('receipt.items.0.name')));
    }

    public function test_orders_filtering_by_search_and_type()
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.orders.index', ['search' => 'Ahmed Mansour']));

        $response->assertOk();
        $response->assertSee('Ahmed Mansour');

        $responseNonMatching = $this->actingAs($this->admin)
            ->get(route('admin.orders.index', ['search' => 'NonExistentXYZ']));

        $responseNonMatching->assertOk();
        $responseNonMatching->assertDontSee('Ahmed Mansour');
    }
}
