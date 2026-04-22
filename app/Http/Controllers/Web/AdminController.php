<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Throwable;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        return view('roles.admin.dashboard', [
            'staffCount' => User::whereIn('role', ['warehouse_manager', 'shipping_manager', 'delivery_agent'])->count(),
            'orderCount' => Order::count(),
            'productCount' => Product::count(),
            'categoryCount' => Category::count(),
        ]);
    }

    public function staffList(): View
    {
        return view('roles.admin.staff.index', [
            'staff' => User::whereIn('role', ['warehouse_manager', 'shipping_manager', 'delivery_agent'])->latest()->get(),
        ]);
    }

    public function createStaff(): View
    {
        return view('roles.admin.staff.form', ['staffMember' => null]);
    }

    public function storeStaff(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:warehouse_manager,shipping_manager,delivery_agent'],
        ], [
            'name.required' => 'Staff name is required.',
            'email.required' => 'Email is required.',
            'email.email' => 'Enter a valid email address.',
            'email.unique' => 'Email already used.',
            'password.required' => 'Password is required.',
            'password.min' => 'Password must be at least 8 characters.',
            'role.required' => 'Role is required.',
        ]);

        try {
            $validated['password'] = Hash::make($validated['password']);

            User::create($validated);

            return redirect()->route('admin.staff')->with('status', 'Staff added successfully.');
        } catch (Throwable $exception) {
            return back()
                ->withInput()
                ->withErrors(['form' => 'Unable to add staff. '.$exception->getMessage()]);
        }
    }

    public function editStaff(int $id): View
    {
        return view('roles.admin.staff.form', [
            'staffMember' => User::whereIn('role', ['warehouse_manager', 'shipping_manager', 'delivery_agent'])->findOrFail($id),
        ]);
    }

    public function updateStaff(Request $request, int $id): RedirectResponse
    {
        $staff = User::whereIn('role', ['warehouse_manager', 'shipping_manager', 'delivery_agent'])->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$staff->id],
            'role' => ['required', 'in:warehouse_manager,shipping_manager,delivery_agent'],
            'password' => ['nullable', 'string', 'min:8'],
        ], [
            'name.required' => 'Staff name is required.',
            'email.required' => 'Email is required.',
            'email.email' => 'Enter a valid email address.',
            'email.unique' => 'Email already used.',
            'password.min' => 'Password must be at least 8 characters.',
            'role.required' => 'Role is required.',
        ]);

        try {
            if (! empty($validated['password'])) {
                $validated['password'] = Hash::make($validated['password']);
            } else {
                unset($validated['password']);
            }

            $staff->update($validated);

            return redirect()->route('admin.staff')->with('status', 'Staff updated successfully.');
        } catch (Throwable $exception) {
            return back()
                ->withInput()
                ->withErrors(['form' => 'Unable to update staff. '.$exception->getMessage()]);
        }
    }

    public function deleteStaff(int $id): RedirectResponse
    {
        User::whereIn('role', ['warehouse_manager', 'shipping_manager', 'delivery_agent'])->findOrFail($id)->delete();

        return back()->with('status', 'Staff member removed.');
    }

    public function orderReports(): View
    {
        return view('roles.admin.reports.orders', [
            'orders' => Order::with(['customer', 'shipment'])->latest()->get(),
        ]);
    }

    public function inventoryReports(): View
    {
        return view('roles.admin.reports.inventory', [
            'products' => Product::with('inventory')->get(),
        ]);
    }

    public function salesReports(): View
    {
        $paidOrders = Order::where('payment_status', 'paid')->latest()->get();
        $refundedOrders = Order::where('payment_status', 'refunded')->latest()->get();

        return view('roles.admin.reports.sales', [
            'orders' => $paidOrders,
            'refundedOrders' => $refundedOrders,
            'totalRevenue' => $paidOrders->sum('total_amount'),
            'refundedRevenue' => $refundedOrders->sum('total_amount'),
        ]);
    }
}
