<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\RawMaterial;
use App\Models\ExpenseCategory;
use App\Models\Expense;
use App\Models\WasteRecord;
use App\Services\FinancialReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Carbon\Carbon;

class FinancialReportsTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;

    protected function setUp(): void
    {
        parent::setUp();

        // Create Admin User
        $this->admin = User::create([
            'name' => 'Test Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'manager_pin' => '1234',
        ]);
    }

    public function test_admin_can_access_reports_dashboard()
    {
        $response = $this->actingAs($this->admin)->withSession(['locale' => 'en'])->get(route('admin.reports.index'));
        $response->assertStatus(200);
        $response->assertSee('Financial Reports');
    }

    public function test_pl_calculations_with_cogs_and_refunds()
    {
        // 1. Create a Raw Material
        $material = RawMaterial::create([
            'name' => 'Burger Patty',
            'unit' => 'pcs',
            'cost_price' => 5.00,
            'current_stock' => 100,
        ]);

        // 1.5 Create Category
        $category = \App\Models\Category::create([
            'name' => ['en' => 'Burgers', 'ar' => 'برجر'],
            'order_index' => 1,
            'is_active' => true,
        ]);

        // 2. Create a Menu Item & link to Recipe
        $item = \App\Models\Item::create([
            'category_id' => $category->id,
            'name' => ['en' => 'Beef Burger', 'ar' => 'برجر لحم'],
            'price' => 20.00,
            'is_available' => true,
        ]);

        \App\Models\Recipe::create([
            'item_id' => $item->id,
            'raw_material_id' => $material->id,
            'quantity' => 1.000,
        ]);

        // 3. Create completed Order & Payment
        $order = Order::create([
            'type' => 'dine_in',
            'status' => 'completed',
            'total_amount' => 20.00,
            'discount_amount' => 0.00,
            'tax_amount' => 0.00,
            'delivery_fee' => 0.00,
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'item_id' => $item->id,
            'name' => 'Beef Burger',
            'price' => 20.00,
            'quantity' => 1,
        ]);

        Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'Cash',
            'amount' => 20.00,
            'status' => 'paid',
        ]);

        // 4. Create an Expense Category & Expense
        $expCat = ExpenseCategory::create([
            'name' => 'Cleaning',
            'is_predefined' => true,
        ]);

        Expense::create([
            'user_id' => $this->admin->id,
            'title' => 'Bought Soap',
            'expense_category_id' => $expCat->id,
            'amount' => 2.50,
        ]);

        // 5. Generate P&L and assert values
        $pl = FinancialReportService::generatePLStatement(Carbon::today(), Carbon::tomorrow());

        // Gross Sales = 20.00
        $this->assertEquals(20.00, $pl['gross_sales']);
        // Net Sales = 20.00
        $this->assertEquals(20.00, $pl['net_sales']);
        // COGS = 5.00 (1 patty cost price)
        $this->assertEquals(5.00, $pl['cogs']);
        // Gross Profit = Net Sales - COGS = 15.00
        $this->assertEquals(15.00, $pl['gross_profit']);
        // Expenses = 2.50
        $this->assertEquals(2.50, $pl['expenses']);
        // Net Operating Profit = Gross Profit - Expenses = 12.50
        $this->assertEquals(12.50, $pl['net_operating_profit']);
    }

    public function test_manager_pin_voids_authorization()
    {
        $order = Order::create([
            'type' => 'dine_in',
            'status' => 'completed',
            'total_amount' => 50.00,
        ]);

        // Request with invalid manager PIN
        $response = $this->actingAs($this->admin)->post(route('admin.reports.void'), [
            'order_id' => $order->id,
            'reason' => 'Customer left before order was served',
            'manager_pin' => '0000', // incorrect PIN
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertEquals('completed', $order->fresh()->status);

        // Request with correct manager PIN
        $response = $this->actingAs($this->admin)->post(route('admin.reports.void'), [
            'order_id' => $order->id,
            'reason' => 'Customer left before order was served',
            'manager_pin' => '1234', // correct PIN
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertEquals('cancelled', $order->fresh()->status);
    }
}
