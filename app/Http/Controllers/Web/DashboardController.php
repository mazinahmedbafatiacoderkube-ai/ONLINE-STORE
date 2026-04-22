<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        $data = match ($user->role) {
            'admin' => [
                'stats' => [
                    'Products' => Product::count(),
                    'Categories' => \App\Models\Category::count(),
                    'Orders' => Order::count(),
                    'Staff Members' => User::whereIn('role', ['warehouse_manager', 'shipping_manager', 'delivery_agent'])->count(),
                    'Open Returns' => ReturnRequest::whereNotIn('status', ['rejected', 'delivered_to_warehouse'])->count(),
                ],
                'actions' => [
                    ['label' => 'Manage Staff', 'route' => 'admin.staff'],
                    ['label' => 'Warehouse Returns', 'route' => 'warehouse.returns'],
                    ['label' => 'Warehouse Orders', 'route' => 'warehouse.orders.index'],
                    ['label' => 'Order Reports', 'route' => 'admin.reports.orders'],
                    ['label' => 'Inventory Reports', 'route' => 'admin.reports.inventory'],
                    ['label' => 'Sales Reports', 'route' => 'admin.reports.sales'],
                ],
                'recentOrders' => Order::with(['customer', 'shipment'])->latest()->take(6)->get(),
            ],
            'warehouse_manager' => [
                'stats' => [
                    'Products' => Product::count(),
                    'Low Stock' => Inventory::where('available_stock', '<=', 5)->count(),
                    'Pending Orders' => Order::where('status', 'pending')->count(),
                    'Open Returns' => ReturnRequest::whereNotIn('status', ['rejected', 'delivered_to_warehouse'])->count(),
                ],
                'actions' => [
                    ['label' => 'Manage Products', 'route' => 'warehouse.products'],
                    ['label' => 'Manage Categories', 'route' => 'warehouse.categories'],
                    ['label' => 'Update Inventory', 'route' => 'warehouse.inventory'],
                    ['label' => 'All Orders', 'route' => 'warehouse.orders.index'],
                    ['label' => 'Return Requests', 'route' => 'warehouse.returns'],
                    ['label' => 'Pending Orders', 'route' => 'warehouse.orders.pending'],
                    ['label' => 'Low Stock', 'route' => 'warehouse.inventory.low-stock']
                ],
                'recentOrders' => Order::with(['customer', 'shipment'])->whereIn('status', ['pending', 'confirmed', 'packed', 'assigned', 'out_for_delivery', 'delivered'])->latest()->take(6)->get(),
            ],
            'shipping_manager' => [
                'stats' => [
                    'Packed Orders' => Order::where('status', 'packed')->count(),
                    'Shipped Orders' => Order::where('status', 'shipped')->count(),
                    'Shipments' => Shipment::count(),
                    'Returns' => ReturnRequest::whereNotIn('status', ['rejected', 'delivered_to_warehouse'])->count(),
                ],
                'actions' => [
                    ['label' => 'Packed Orders', 'route' => 'shipping.orders.packed'],
                    ['label' => 'Shipments', 'route' => 'shipping.shipments'],
                    ['label' => 'Delivery Agents', 'route' => 'shipping.delivery-agents'],
                    ['label' => 'Returns', 'route' => 'shipping.returns'],
                ],
                'recentOrders' => Order::with(['customer', 'shipment'])->whereIn('status', ['packed', 'shipped', 'assigned', 'out_for_delivery', 'delivered'])->latest()->take(6)->get(),
            ],
            'delivery_agent' => [
                'stats' => [
                    'Assigned Deliveries' => Shipment::where('delivery_agent_id', $user->id)->where('status', 'assigned')->count(),
                    'In Progress' => Shipment::where('delivery_agent_id', $user->id)->where('status', 'out_for_delivery')->count(),
                    'Completed' => Shipment::where('delivery_agent_id', $user->id)->where('status', 'delivered')->count(),
                    'Return Pickups' => ReturnRequest::where('assigned_delivery_agent_id', $user->id)->whereIn('status', ['pickup_assigned', 'picked_up'])->count(),
                ],
                'actions' => [
                    ['label' => 'Assigned Deliveries', 'route' => 'delivery.assigned'],
                    ['label' => 'In Progress', 'route' => 'delivery.in-progress'],
                    ['label' => 'Completed', 'route' => 'delivery.completed'],
                    ['label' => 'Return Pickups', 'route' => 'delivery.returns'],
                ],
                'recentOrders' => Shipment::with('order.customer')->where('delivery_agent_id', $user->id)->latest()->take(6)->get(),
            ],
            default => [
                'stats' => [
                    'Products' => Product::where('is_active', true)->count(),
                    'Items in Cart' => $user->cartItems()->count(),
                    'My Orders' => Order::where('customer_id', $user->id)->count(),
                    'Delivered' => Order::where('customer_id', $user->id)->where('status', 'delivered')->count(),
                ],
                'actions' => [
                    ['label' => 'Browse Products', 'route' => 'products.index'],
                    ['label' => 'View Cart', 'route' => 'cart.index'],
                    ['label' => 'My Orders', 'route' => 'orders.index'],
                ],
                'recentOrders' => Order::with('items.product')->where('customer_id', $user->id)->latest()->take(6)->get(),
            ],
        };

        return view('dashboard', [
            'dashboardRole' => $user->role,
            'stats' => $data['stats'],
            'actions' => $data['actions'],
            'recentOrders' => $data['recentOrders'],
        ]);
    }
}
