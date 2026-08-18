<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Http\Request;

class CustomerCRMController extends Controller
{
    /**
     * Display the CRM dashboard index page.
     */
    public function index()
    {
        $allOrders = Order::with([
            'customer',
            'items',
            'payments'
        ])->orderBy('created_at', 'desc')->get();

        return view('admin.crm.index', compact('allOrders'));
    }

    /**
     * Search for customers by phone or name with eager-loaded details and pre-calculated KPIs.
     */
    public function searchByPhone(Request $request)
    {
        $query = $request->input('query');

        if (empty($query) || strlen($query) < 2) {
            return response()->json([]);
        }

        $customers = Customer::where('phone', 'like', "%{$query}%")
            ->orWhere('name', 'like', "%{$query}%")
            ->with([
                'addresses',
                'orders' => function ($q) {
                    $q->orderBy('created_at', 'desc');
                },
                'orders.items',
                'orders.payments',
                'feedbacks' => function ($q) {
                    $q->orderBy('created_at', 'desc');
                }
            ])
            ->get();

        foreach ($customers as $customer) {
            $this->attachCustomerKPIs($customer);
        }

        return response()->json($customers);
    }

    /**
     * Get details of a single customer with eager-loaded relations and KPIs.
     */
    public function show(Request $request, Customer $customer)
    {
        $customer->load([
            'addresses',
            'orders' => function ($q) {
                $q->orderBy('created_at', 'desc');
            },
            'orders.items',
            'orders.payments',
            'feedbacks' => function ($q) {
                $q->orderBy('created_at', 'desc');
            }
        ]);

        $this->attachCustomerKPIs($customer);

        if ($request->wantsJson()) {
            return response()->json($customer);
        }

        return view('admin.crm.show', compact('customer'));
    }

    private function attachCustomerKPIs(Customer $customer): void
    {
        $completedOrders = $customer->orders->where('status', 'completed');
        $lifetimeSpend = $completedOrders->sum('total_amount');
        $completedCount = $completedOrders->count();
        $totalCount = $customer->orders->count();
        
        $aov = $completedCount > 0 ? $lifetimeSpend / $completedCount : 0;

        $compliments = $customer->feedbacks->where('category', 'compliment')->count();
        $complaints = $customer->feedbacks->where('category', 'complaint')->count();
        $suggestions = $customer->feedbacks->where('category', 'suggestion')->count();
        
        $relevantFeedbackCount = $compliments + $complaints;
        $satisfactionRatio = $relevantFeedbackCount > 0 
            ? round(($compliments / $relevantFeedbackCount) * 100) 
            : 100;

        $customer->kpis = [
            'lifetime_spend' => (float) $lifetimeSpend,
            'total_orders_count' => (int) $totalCount,
            'completed_orders_count' => (int) $completedCount,
            'average_order_value' => (float) $aov,
            'compliments_count' => (int) $compliments,
            'complaints_count' => (int) $complaints,
            'suggestions_count' => (int) $suggestions,
            'satisfaction_ratio' => (int) $satisfactionRatio,
        ];
    }
}
