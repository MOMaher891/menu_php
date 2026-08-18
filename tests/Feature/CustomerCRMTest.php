<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Feedback;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerCRMTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        // Create an admin user to bypass the 'admin' middleware
        $this->adminUser = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);
    }

    /**
     * Test that guest users are redirected to login.
     */
    public function test_guests_cannot_access_crm_routes(): void
    {
        $response = $this->get(route('admin.crm.index'));
        $response->assertRedirect(route('admin.login'));

        $responseSearch = $this->get(route('admin.crm.search'));
        $responseSearch->assertRedirect(route('admin.login'));
    }

    /**
     * Test that admin can access the CRM dashboard index page.
     */
    public function test_admin_can_access_crm_dashboard(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.crm.index'));
        $response->assertStatus(200);
        $response->assertViewIs('admin.crm.index');
    }

    /**
     * Test the search API endpoint logic.
     */
    public function test_crm_search_by_phone_or_name(): void
    {
        // 1. Create a customer, addresses, orders, order items, payments, and feedback
        $customer = Customer::create([
            'name' => 'Ali Mansour',
            'phone' => '0501234567',
            'customer_tier' => 'Gold',
            'loyalty_points' => 300,
        ]);

        CustomerAddress::create([
            'customer_id' => $customer->id,
            'address_line' => '123 King Rd',
            'city' => 'Jeddah',
            'is_default' => true,
        ]);

        $order = Order::create([
            'customer_id' => $customer->id,
            'type' => 'delivery',
            'status' => 'completed',
            'total_amount' => 150.00,
            'delivery_address' => '123 King Rd, Jeddah',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'name' => 'Classic Beef Burger',
            'price' => 50.00,
            'quantity' => 3,
        ]);

        Payment::create([
            'order_id' => $order->id,
            'amount' => 150.00,
            'payment_method' => 'card',
            'status' => 'paid',
        ]);

        Feedback::create([
            'customer_id' => $customer->id,
            'order_id' => $order->id,
            'rating_food_quality' => 5,
            'rating_service' => 5,
            'rating_cleanliness' => 5,
            'rating_atmosphere' => 5,
            'category' => 'compliment',
            'comment' => 'Delicious!',
            'resolution_status' => 'resolved',
        ]);

        // 2. Perform search by phone number
        $response = $this->actingAs($this->adminUser)
            ->getJson(route('admin.crm.search', ['query' => '0501234567']));

        $response->assertStatus(200);
        $response->assertJsonCount(1);
        $response->assertJsonFragment([
            'name' => 'Ali Mansour',
            'phone' => '0501234567',
        ]);

        // Verify eager-loaded relationships are returned in single query structure
        $response->assertJsonStructure([
            '*' => [
                'addresses',
                'orders' => [
                    '*' => [
                        'items',
                        'payments',
                    ],
                ],
                'feedbacks',
                'kpis' => [
                    'lifetime_spend',
                    'total_orders_count',
                    'completed_orders_count',
                    'average_order_value',
                    'compliments_count',
                    'complaints_count',
                    'suggestions_count',
                    'satisfaction_ratio',
                ],
            ],
        ]);

        // Verify correct KPI computations
        $data = $response->json()[0];
        $this->assertEquals(150.00, $data['kpis']['lifetime_spend']);
        $this->assertEquals(1, $data['kpis']['total_orders_count']);
        $this->assertEquals(150.00, $data['kpis']['average_order_value']);
        $this->assertEquals(100, $data['kpis']['satisfaction_ratio']);

        // 3. Perform search by name
        $responseName = $this->actingAs($this->adminUser)
            ->getJson(route('admin.crm.search', ['query' => 'Mansour']));

        $responseName->assertStatus(200);
        $responseName->assertJsonCount(1);
    }
}
