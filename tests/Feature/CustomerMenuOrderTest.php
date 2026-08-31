<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Item;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerMenuOrderTest extends TestCase
{
    use RefreshDatabase;

    protected Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $category = Category::create([
            'name' => ['en' => 'Burgers', 'ar' => 'برجر'],
            'is_active' => true,
            'order_index' => 1,
        ]);

        $this->item = Item::create([
            'category_id' => $category->id,
            'name' => ['en' => 'Cheeseburger', 'ar' => 'تشيز برجر'],
            'price' => 100.00,
            'is_available' => true,
        ]);
    }

    /**
     * Test validation rules for customer order submission.
     */
    public function test_submit_order_requires_customer_details(): void
    {
        $response = $this->postJson(route('menu.order.submit'), [
            'type' => 'dine_in',
            'payment_method' => 'cash',
            'items' => [
                [
                    'item_id' => $this->item->id,
                    'name' => 'Cheeseburger',
                    'price' => 100.00,
                    'quantity' => 1,
                ]
            ]
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['customer_name', 'customer_phone']);
    }

    /**
     * Test that address is required only for delivery orders.
     */
    public function test_submit_order_requires_address_for_delivery_only(): void
    {
        // 1. Submit delivery without address -> should fail validation
        $response = $this->postJson(route('menu.order.submit'), [
            'type' => 'delivery',
            'customer_name' => 'John Doe',
            'customer_phone' => '1234567890',
            'payment_method' => 'cash',
            'items' => [
                [
                    'item_id' => $this->item->id,
                    'name' => 'Cheeseburger',
                    'price' => 100.00,
                    'quantity' => 1,
                ]
            ]
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['delivery_address']);

        // 2. Submit dine-in without address -> should succeed
        $responseDineIn = $this->postJson(route('menu.order.submit'), [
            'type' => 'dine_in',
            'customer_name' => 'John Doe',
            'customer_phone' => '1234567890',
            'payment_method' => 'cash',
            'items' => [
                [
                    'item_id' => $this->item->id,
                    'name' => 'Cheeseburger',
                    'price' => 100.00,
                    'quantity' => 1,
                ]
            ]
        ]);

        $responseDineIn->assertStatus(200);
        $responseDineIn->assertJson([
            'success' => true
        ]);
    }

    /**
     * Test that order correctly looks up or creates customer by phone.
     */
    public function test_submit_order_links_customer_correctly(): void
    {
        // 1. Submit order for new customer
        $response1 = $this->postJson(route('menu.order.submit'), [
            'type' => 'takeaway',
            'customer_name' => 'Alice',
            'customer_phone' => '0555555555',
            'payment_method' => 'cash',
            'items' => [
                [
                    'item_id' => $this->item->id,
                    'name' => 'Cheeseburger',
                    'price' => 100.00,
                    'quantity' => 1,
                ]
            ]
        ]);

        $response1->assertStatus(200);
        $this->assertDatabaseHas('customers', [
            'name' => 'Alice',
            'phone' => '0555555555',
        ]);

        $customer = Customer::where('phone', '0555555555')->first();
        $this->assertNotNull($customer);

        $order1 = Order::latest('id')->first();
        $this->assertEquals($customer->id, $order1->customer_id);

        // 2. Submit order for existing customer with updated name
        $response2 = $this->postJson(route('menu.order.submit'), [
            'type' => 'takeaway',
            'customer_name' => 'Alice Smith',
            'customer_phone' => '0555555555',
            'payment_method' => 'cash',
            'items' => [
                [
                    'item_id' => $this->item->id,
                    'name' => 'Cheeseburger',
                    'price' => 100.00,
                    'quantity' => 1,
                ]
            ]
        ]);

        $response2->assertStatus(200);
        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'name' => 'Alice Smith',
            'phone' => '0555555555',
        ]);

        $order2 = Order::latest('id')->first();
        $this->assertEquals($customer->id, $order2->customer_id);
    }

    /**
     * Test passwordless phone login validation.
     */
    public function test_customer_login_with_phone_behavior(): void
    {
        // 1. Unregistered phone login fails
        $response = $this->postJson(route('customer.login_phone'), [
            'phone' => '0999999999'
        ]);
        $response->assertStatus(404);

        // 2. Register customer first
        $customer = Customer::create([
            'name' => 'Bob Marley',
            'phone' => '0999999999'
        ]);

        // 3. Login with registered phone succeeds and stores in session
        $responseSuccess = $this->postJson(route('customer.login_phone'), [
            'phone' => '0999999999'
        ]);
        $responseSuccess->assertStatus(200);
        $this->assertEquals(session('customer_id'), $customer->id);
    }

    /**
     * Test viewing customer orders list.
     */
    public function test_customer_view_orders_list(): void
    {
        // 1. View orders when logged out shows login screen (loggedIn => false)
        $responseOut = $this->get(route('customer.orders'));
        $responseOut->assertStatus(200);
        $responseOut->assertViewHas('loggedIn', false);

        // 2. Register customer and log them in manually to session
        $customer = Customer::create([
            'name' => 'Charlie Chaplin',
            'phone' => '0777777777'
        ]);

        // 3. View orders when logged in shows orders (loggedIn => true)
        $responseIn = $this->withSession([
            'customer_id' => $customer->id,
            'customer_phone' => $customer->phone,
            'customer_name' => $customer->name,
        ])->get(route('customer.orders'));

        $responseIn->assertStatus(200);
        $responseIn->assertViewHas('loggedIn', true);
        $responseIn->assertViewHas('orders');
    }

    /**
     * Test customer logout.
     */
    public function test_customer_logout(): void
    {
        $response = $this->withSession([
            'customer_id' => 1,
            'customer_phone' => '0555555555',
            'customer_name' => 'Test',
        ])->post(route('customer.logout'));

        $response->assertRedirect(route('menu.index'));
        $this->assertNull(session('customer_id'));
    }

    /**
     * Test submitting feedback for an order.
     */
    public function test_customer_can_submit_feedback_for_order(): void
    {
        $customer = Customer::create([
            'name' => 'Reviewer Customer',
            'phone' => '0111111111'
        ]);

        $order = Order::create([
            'customer_id' => $customer->id,
            'type' => 'dine_in',
            'status' => 'completed',
            'total_amount' => 120.00
        ]);

        // 1. Submit valid feedback
        $response = $this->postJson(route('menu.order.feedback', $order->id), [
            'rating_food_quality' => 5,
            'rating_service' => 4,
            'rating_cleanliness' => 5,
            'rating_atmosphere' => 4,
            'category' => 'compliment',
            'comment' => 'Excellent burgers!'
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true
        ]);

        $this->assertDatabaseHas('feedbacks', [
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'rating_food_quality' => 5,
            'category' => 'compliment',
            'comment' => 'Excellent burgers!'
        ]);

        // 2. Submit duplicate feedback -> should fail
        $responseDuplicate = $this->postJson(route('menu.order.feedback', $order->id), [
            'rating_food_quality' => 3,
            'rating_service' => 3,
            'rating_cleanliness' => 3,
            'rating_atmosphere' => 3,
            'category' => 'complaint',
            'comment' => 'Duplicate submit'
        ]);

        $responseDuplicate->assertStatus(400);
    }

    /**
     * Test that dynamic tax_rate setting is used when submitting customer orders.
     */
    public function test_tax_rate_setting_applies_dynamically_to_orders(): void
    {
        // 1. Set custom tax rate setting to 20%
        \App\Models\Setting::updateOrCreate(
            ['key' => 'tax_rate'],
            ['value' => '20']
        );

        // 2. Submit order for item of price 100 EGP
        $response = $this->postJson(route('menu.order.submit'), [
            'type' => 'dine_in',
            'customer_name' => 'Tax Tester',
            'customer_phone' => '0123456789',
            'payment_method' => 'cash',
            'items' => [
                [
                    'item_id' => $this->item->id,
                    'name' => 'Cheeseburger',
                    'price' => 100.00,
                    'quantity' => 1,
                ]
            ]
        ]);

        $response->assertStatus(200);

        // Subtotal = 100.00, Tax (20%) = 20.00, Total = 120.00
        $order = Order::latest('id')->first();
        $this->assertEquals(20.00, (float)$order->tax_amount);
        $this->assertEquals(120.00, (float)$order->total_amount);
    }
}
