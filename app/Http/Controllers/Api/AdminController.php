<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Order;
use App\Models\Product;
use App\Models\Category;
use App\Models\Payment;
use App\Models\Delivery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    /**
     * Constructor - Apply middleware
     */
    public function __construct()
    {
        // Middleware will be applied in routes, but we keep this for additional logic
    }

    /**
     * Check if user is admin
     */
    protected function isAdmin($user)
    {
        return $user && $user->isAdminPanelUser();
    }

    /**
     * Dashboard statistics
     */
    public function dashboardStats(Request $request)
    {
        // Check if user is admin
        if (!$request->user() || !$request->user()->isAdminPanelUser()) {
            return response()->json([
                'message' => 'Unauthorized. Admin access required.',
                'authenticated' => $request->user() ? true : false,
                'role' => $request->user() ? $request->user()->role : 'none'
            ], 403);
        }

        try {
            // Today's stats
            $today = now()->format('Y-m-d');
            $yesterday = now()->subDay()->format('Y-m-d');
            $thisWeekStart = now()->startOfWeek()->format('Y-m-d');
            $thisMonthStart = now()->startOfMonth()->format('Y-m-d');
            
            // Total revenue (only paid orders)
            $totalRevenue = Order::where('payment_status', 'paid')->sum('total');
            $todayRevenue = Order::whereDate('created_at', $today)
                ->where('payment_status', 'paid')
                ->sum('total');
            $yesterdayRevenue = Order::whereDate('created_at', $yesterday)
                ->where('payment_status', 'paid')
                ->sum('total');
            
            // Revenue change percentage
            $revenueChange = $yesterdayRevenue > 0 
                ? (($todayRevenue - $yesterdayRevenue) / $yesterdayRevenue) * 100 
                : 0;

            // Order statistics
            $totalOrders = Order::count();
            $todayOrders = Order::whereDate('created_at', $today)->count();
            $yesterdayOrders = Order::whereDate('created_at', $yesterday)->count();
            
            $orderChange = $yesterdayOrders > 0 
                ? (($todayOrders - $yesterdayOrders) / $yesterdayOrders) * 100 
                : 0;

            // Customer statistics
            $totalCustomers = User::where('role', 'customer')->count();
            $newCustomersToday = User::whereDate('created_at', $today)
                ->where('role', 'customer')
                ->count();
            $activeCustomers = User::where('role', 'customer')
                ->where('last_login_at', '>=', now()->subDays(30))
                ->count();

            // Product statistics
            $totalProducts = Product::count();
            $lowStockProducts = Product::where('stock_quantity', '<', 10)->count();
            $outOfStockProducts = Product::where('stock_quantity', 0)->count();

            // Delivery statistics
            $activeDeliveries = Delivery::whereIn('status', ['assigned', 'picked_up', 'in_transit'])->count();
            $completedDeliveries = Delivery::where('status', 'delivered')
                ->whereDate('actual_delivery_time', $today)
                ->count();

            // Recent data
            $recentOrders = Order::with(['user:id,name,email', 'items.product:id,name'])
                ->orderBy('created_at', 'desc')
                ->take(5)
                ->get(['id', 'order_number', 'total', 'status', 'payment_status', 'user_id', 'created_at']);

            $recentPayments = Payment::with('order:id,order_number')
                ->orderBy('created_at', 'desc')
                ->take(5)
                ->get();

            $recentCustomers = User::where('role', 'customer')
                ->orderBy('created_at', 'desc')
                ->take(5)
                ->get(['id', 'name', 'email', 'phone', 'created_at', 'last_login_at']);

            // Sales by category
            $salesByCategory = DB::table('order_items')
                ->join('products', 'order_items.product_id', '=', 'products.id')
                ->join('categories', 'products.category_id', '=', 'categories.id')
                ->select(
                    'categories.name as category',
                    DB::raw('SUM(order_items.quantity * order_items.price) as revenue'),
                    DB::raw('COUNT(DISTINCT order_items.order_id) as order_count')
                )
                ->groupBy('categories.id', 'categories.name')
                ->orderBy('revenue', 'desc')
                ->take(5)
                ->get();

            // Monthly revenue for chart
            $monthlyRevenue = Order::select(
                    DB::raw('YEAR(created_at) as year'),
                    DB::raw('MONTH(created_at) as month'),
                    DB::raw('SUM(total) as revenue'),
                    DB::raw('COUNT(*) as order_count')
                )
                ->where('payment_status', 'paid')
                ->where('created_at', '>=', now()->subMonths(6))
                ->groupBy('year', 'month')
                ->orderBy('year', 'desc')
                ->orderBy('month', 'desc')
                ->get()
                ->map(function ($item) {
                    return [
                        'month' => date('M Y', mktime(0, 0, 0, $item->month, 1, $item->year)),
                        'revenue' => (float) $item->revenue,
                        'orders' => $item->order_count
                    ];
                })
                ->reverse()
                ->values();

            $stats = [
                'overview' => [
                    'total_revenue' => round($totalRevenue, 2),
                    'total_orders' => $totalOrders,
                    'total_customers' => $totalCustomers,
                    'total_products' => $totalProducts,
                    'active_deliveries' => $activeDeliveries,
                    'active_customers' => $activeCustomers
                ],
                'today' => [
                    'revenue' => round($todayRevenue, 2),
                    'orders' => $todayOrders,
                    'new_customers' => $newCustomersToday,
                    'deliveries_completed' => $completedDeliveries,
                    'revenue_change' => round($revenueChange, 2),
                    'order_change' => round($orderChange, 2)
                ],
                'products' => [
                    'total' => $totalProducts,
                    'low_stock' => $lowStockProducts,
                    'out_of_stock' => $outOfStockProducts
                ],
                'recent' => [
                    'orders' => $recentOrders,
                    'payments' => $recentPayments,
                    'customers' => $recentCustomers
                ],
                'analytics' => [
                    'sales_by_category' => $salesByCategory,
                    'monthly_revenue' => $monthlyRevenue
                ]
            ];

            return response()->json($stats);

        } catch (\Exception $e) {
            \Log::error('Dashboard stats error:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Failed to load dashboard statistics',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Get all users with pagination
     */
    public function getCustomers(Request $request)
    {
        $request->merge(['role' => 'customer']);
        return $this->getUsers($request);
    }

    public function getUsers(Request $request)
    {
        // Check if user is admin
        if (!$request->user() || !$request->user()->isAdminPanelUser()) {
            return response()->json(['message' => 'Unauthorized. Admin access required.'], 403);
        }

        $perPage = $request->get('per_page', 15);
        if (in_array($request->user()->role, ['superadmin', 'super_admin'], true)) {
            $queryRoleScope = null;
        } elseif ($request->user()->role === 'admin') {
            $queryRoleScope = ['staff', 'delivery_staff', 'customer'];
        } elseif ($request->user()->hasAdminPermission('customers.manage')) {
            $queryRoleScope = ['customer'];
        } else {
            $queryRoleScope = ['staff', 'delivery_staff'];
        }
        $search = $request->get('search', '');
        $role = $request->get('role', '');
        $status = $request->get('status', '');

        $query = User::query();
        if ($queryRoleScope !== null) $query->whereIn('role', $queryRoleScope);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($role) {
            $query->where('role', $role);
        }

        if ($status !== '') {
            $query->where('is_active', $status === 'active');
        }

        $users = $query->orderBy('created_at', 'desc')
            ->paginate($perPage)
            ->through(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => $user->role,
                    'admin_permissions' => $user->admin_permissions,
                    'admin_store_ids' => $user->admin_store_ids,
                    'is_active' => $user->is_active,
                    'email_verified_at' => $user->email_verified_at,
                    'last_login_at' => $user->last_login_at,
                    'created_at' => $user->created_at->format('Y-m-d H:i:s'),
                    'updated_at' => $user->updated_at->format('Y-m-d H:i:s')
                ];
            });

        return response()->json([
            'users' => $users,
            'stats' => [
                'total' => User::count(),
                'active' => User::where('is_active', true)->count(),
                'customers' => User::where('role', 'customer')->count(),
                'admins' => User::where('role', 'admin')->count(),
                'vendors' => User::where('role', 'vendor')->count(),
                'delivery_staff' => User::where('role', 'delivery_staff')->count()
            ]
        ]);
    }

    /**
     * Create a new user (admin only)
     */
    public function createUser(Request $request)
    {
        // Check if user is admin
        if (!$request->user() || !$request->user()->isAdminPanelUser()) {
            return response()->json(['message' => 'Unauthorized. Admin access required.'], 403);
        }

        $allowedRoles = $request->user()->role === 'superadmin' ? 'superadmin,admin,staff,customer,vendor,delivery_staff' : 'staff,delivery_staff';
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'phone' => 'required|string|max:20|unique:users',
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/'
            ],
            'role' => 'required|in:' . $allowedRoles,
            'admin_permissions' => 'nullable|array',
            'admin_permissions.*' => 'string',
            'admin_store_ids' => 'nullable|array',
            'admin_store_ids.*' => 'integer|exists:lando_stores,id',
            'is_active' => 'boolean'
        ], [
            'password.regex' => 'Password must contain at least one uppercase letter, one lowercase letter, one number and one special character.',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $cleanPhone = preg_replace('/[^0-9]/', '', $request->phone);
            
            $user = User::create([
                'name' => trim($request->name),
                'email' => strtolower(trim($request->email)),
                'phone' => $cleanPhone,
                'password' => Hash::make($request->password),
                'role' => $request->role,
                'admin_permissions' => $request->input('admin_permissions'),
                'admin_store_ids' => $request->input('admin_store_ids'),
                'is_active' => $request->boolean('is_active', true),
                'email_verified_at' => now() // Admin-created users are automatically verified
            ]);

            // Create cart for customers
            if ($request->role === 'customer') {
                $user->cart()->create();
            }

            \Log::info('Admin created user:', [
                'admin_id' => $request->user()->id,
                'created_user_id' => $user->id,
                'role' => $user->role
            ]);

            return response()->json([
                'message' => 'User created successfully',
                'user' => $user->only(['id', 'name', 'email', 'phone', 'role', 'is_active'])
            ], 201);

        } catch (\Exception $e) {
            \Log::error('Create user error:', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to create user'], 500);
        }
    }

    /**
     * Update user
     */
    public function updateUser(Request $request, $id)
    {
        // Check if user is admin
        if (!$request->user() || !$request->user()->isAdminPanelUser()) {
            return response()->json(['message' => 'Unauthorized. Admin access required.'], 403);
        }

        $user = User::find($id);
        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        if ($user->isAdmin() && $request->user()->role !== 'superadmin') {
            return response()->json(['message' => 'Only a superadmin can modify admin accounts.'], 403);
        }
        $allowedRoles = $request->user()->role === 'superadmin' ? 'superadmin,admin,staff,customer,vendor,delivery_staff' : 'staff,delivery_staff';
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|max:255|unique:users,email,' . $id,
            'phone' => 'sometimes|string|max:20|unique:users,phone,' . $id,
            'role' => 'sometimes|in:' . $allowedRoles,
            'admin_permissions' => 'sometimes|nullable|array',
            'admin_permissions.*' => 'string',
            'admin_store_ids' => 'sometimes|nullable|array',
            'admin_store_ids.*' => 'integer|exists:lando_stores,id',
            'is_active' => 'sometimes|boolean'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $data = $request->only(['name', 'email', 'role', 'is_active', 'admin_permissions', 'admin_store_ids']);
            
            if ($request->filled('phone')) {
                $data['phone'] = preg_replace('/[^0-9]/', '', $request->phone);
            }

            $user->update($data);

            \Log::info('Admin updated user:', [
                'admin_id' => $request->user()->id,
                'updated_user_id' => $user->id,
                'changes' => $data
            ]);

            return response()->json([
                'message' => 'User updated successfully',
                'user' => $user->only(['id', 'name', 'email', 'phone', 'role', 'is_active'])
            ]);

        } catch (\Exception $e) {
            \Log::error('Update user error:', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to update user'], 500);
        }
    }

    /**
     * Delete user
     */
    public function deleteUser(Request $request, $id)
    {
        // Check if user is admin
        if (!$request->user() || !$request->user()->isAdminPanelUser()) {
            return response()->json(['message' => 'Unauthorized. Admin access required.'], 403);
        }

        $user = User::find($id);
        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        if ($user->isAdmin() && $request->user()->role !== 'superadmin') {
            return response()->json(['message' => 'Only a superadmin can delete admin accounts.'], 403);
        }
        // Prevent self-deletion
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'You cannot delete your own account'], 400);
        }

        try {
            // Delete user's tokens
            $user->tokens()->delete();
            
            // Delete user
            $user->delete();

            \Log::info('Admin deleted user:', [
                'admin_id' => $request->user()->id,
                'deleted_user_id' => $id
            ]);

            return response()->json(['message' => 'User deleted successfully']);

        } catch (\Exception $e) {
            \Log::error('Delete user error:', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to delete user'], 500);
        }
    }

    /**
     * Toggle user active status
     */
    public function toggleUserStatus(Request $request, $id)
    {
        // Check if user is admin
        if (!$request->user() || !$request->user()->isAdminPanelUser()) {
            return response()->json(['message' => 'Unauthorized. Admin access required.'], 403);
        }

        $user = User::find($id);
        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        // Prevent self-deactivation
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'You cannot deactivate your own account'], 400);
        }

        try {
            $user->is_active = !$user->is_active;
            $user->save();

            // If deactivating, revoke all tokens
            if (!$user->is_active) {
                $user->tokens()->delete();
            }

            \Log::info('Admin toggled user status:', [
                'admin_id' => $request->user()->id,
                'user_id' => $user->id,
                'new_status' => $user->is_active ? 'active' : 'inactive'
            ]);

            return response()->json([
                'message' => 'User status updated successfully',
                'user' => [
                    'id' => $user->id,
                    'is_active' => $user->is_active
                ]
            ]);

        } catch (\Exception $e) {
            \Log::error('Toggle user status error:', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to update user status'], 500);
        }
    }
    
    
    /**
 * Get all orders with pagination
 */
public function getOrders(Request $request)
{
    // Check if user is admin
    if (!$request->user() || !$request->user()->isAdminPanelUser()) {
        return response()->json(['message' => 'Unauthorized. Admin access required.'], 403);
    }

    $perPage = $request->get('per_page', 15);
    $search = $request->get('search', '');
    $status = $request->get('status', '');
    $paymentStatus = $request->get('payment_status', '');
    $startDate = $request->get('start_date', '');
    $endDate = $request->get('end_date', '');

    // FIX: Use 'thumbnail' instead of 'image'
    $query = Order::with([
        'user:id,name,email', 
        'items.product:id,name,thumbnail'  // Changed from 'image' to 'thumbnail'
    ]);

    if ($search) {
        $query->where(function ($q) use ($search) {
            $q->where('order_number', 'like', "%{$search}%")
              ->orWhereHas('user', function ($q) use ($search) {
                  $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
              });
        });
    }

    if ($status) {
        $query->where('status', $status);
    }

    if ($paymentStatus) {
        $query->where('payment_status', $paymentStatus);
    }

    if ($startDate) {
        $query->whereDate('created_at', '>=', $startDate);
    }

    if ($endDate) {
        $query->whereDate('created_at', '<=', $endDate);
    }

    $orders = $query->orderBy('created_at', 'desc')->paginate($perPage);

    return response()->json([
        'orders' => $orders,
        'stats' => [
            'total' => Order::count(),
            'pending' => Order::where('status', 'pending')->count(),
            'confirmed' => Order::where('status', 'confirmed')->count(),
            'processing' => Order::where('status', 'processing')->count(),
            'shipped' => Order::where('status', 'shipped')->count(),
            'delivered' => Order::where('status', 'delivered')->count(),
            'cancelled' => Order::where('status', 'cancelled')->count(),
            'total_revenue' => Order::where('payment_status', 'paid')->sum('total')
        ]
    ]);
}



    // /**
    //  * Get all orders with pagination
    //  */
    // public function getOrders(Request $request)
    // {
    //     // Check if user is admin
    //     if (!$request->user() || !$request->user()->isAdminPanelUser()) {
    //         return response()->json(['message' => 'Unauthorized. Admin access required.'], 403);
    //     }

    //     $perPage = $request->get('per_page', 15);
    //     $search = $request->get('search', '');
    //     $status = $request->get('status', '');
    //     $paymentStatus = $request->get('payment_status', '');
    //     $startDate = $request->get('start_date', '');
    //     $endDate = $request->get('end_date', '');

    //     $query = Order::with(['user:id,name,email', 'items.product:id,name,image']);

    //     if ($search) {
    //         $query->where(function ($q) use ($search) {
    //             $q->where('order_number', 'like', "%{$search}%")
    //               ->orWhereHas('user', function ($q) use ($search) {
    //                   $q->where('name', 'like', "%{$search}%")
    //                     ->orWhere('email', 'like', "%{$search}%");
    //               });
    //         });
    //     }

    //     if ($status) {
    //         $query->where('status', $status);
    //     }

    //     if ($paymentStatus) {
    //         $query->where('payment_status', $paymentStatus);
    //     }

    //     if ($startDate) {
    //         $query->whereDate('created_at', '>=', $startDate);
    //     }

    //     if ($endDate) {
    //         $query->whereDate('created_at', '<=', $endDate);
    //     }

    //     $orders = $query->orderBy('created_at', 'desc')->paginate($perPage);

    //     return response()->json([
    //         'orders' => $orders,
    //         'stats' => [
    //             'total' => Order::count(),
    //             'pending' => Order::where('status', 'pending')->count(),
    //             'processing' => Order::where('status', 'processing')->count(),
    //             'shipped' => Order::where('status', 'shipped')->count(),
    //             'delivered' => Order::where('status', 'delivered')->count(),
    //             'cancelled' => Order::where('status', 'cancelled')->count(),
    //             'total_revenue' => Order::where('payment_status', 'paid')->sum('total')
    //         ]
    //     ]);
    // }

    /**
     * Update order status
     */
    public function updateOrderStatus(Request $request, $id)
    {
        // Check if user is admin
        if (!$request->user() || !$request->user()->isAdminPanelUser()) {
            return response()->json(['message' => 'Unauthorized. Admin access required.'], 403);
        }

        $order = Order::find($id);
        if (!$order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:pending,confirmed,processing,shipped,delivered,cancelled',
            'notes' => 'sometimes|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $oldStatus = $order->status;
            $order->status = $request->status;
            
            if ($request->filled('notes')) {
                $order->admin_notes = $request->notes;
            }

            // Update delivery time if delivered
            if ($request->status === 'delivered' && !$order->delivered_at) {
                $order->delivered_at = now();
            }

            // Update cancellation time if cancelled
            if ($request->status === 'cancelled' && !$order->cancelled_at) {
                $order->cancelled_at = now();
            }

            $order->save();

            \Log::info('Admin updated order status:', [
                'admin_id' => $request->user()->id,
                'order_id' => $order->id,
                'old_status' => $oldStatus,
                'new_status' => $order->status
            ]);

            // TODO: Send notification to user about order status change

            return response()->json([
                'message' => 'Order status updated successfully',
                'order' => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'status' => $order->status,
                    'admin_notes' => $order->admin_notes
                ]
            ]);

        } catch (\Exception $e) {
            \Log::error('Update order status error:', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to update order status'], 500);
        }
    }

    /**
     * Get order details
     */
   /**
 * Get order details
 */
public function getOrderDetails(Request $request, $id)
{
    // Check if user is admin
    if (!$request->user() || !$request->user()->isAdminPanelUser()) {
        return response()->json(['message' => 'Unauthorized. Admin access required.'], 403);
    }

    try {
        // Load order with all necessary relationships
        $order = Order::with([
            'user:id,name,email,phone',
            'items.product:id,name,sku,thumbnail,price,stock_quantity',
            'delivery.deliveryStaff:id,name,phone,vehicle_type,vehicle_number,delivery_rating'
        ])->find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found'
            ], 404);
        }

        // Get address if exists
        $address = null;
        if ($order->address_id) {
            $address = \App\Models\Address::find($order->address_id);
        }

        // Format the response
        $response = [
            'success' => true,
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'tracking_number' => $order->tracking_number ?? 'N/A',
                'status' => $order->status ?? 'pending',
                'payment_method' => $order->payment_method ?? 'unknown',
                'payment_status' => $order->payment_status ?? 'pending',
                'total' => (float) ($order->total ?? 0),
                'subtotal' => (float) ($order->subtotal ?? 0),
                'tax' => (float) ($order->tax ?? 0),
                'shipping_fee' => (float) ($order->shipping_fee ?? 0),
                'discount' => (float) ($order->discount ?? 0),
                'notes' => $order->notes,
                'shipping_method' => $order->shipping_method,
                'carrier' => $order->carrier,
                'created_at' => $order->created_at ? $order->created_at->toISOString() : null,
                'confirmed_at' => $order->confirmed_at,
                'processing_at' => $order->processing_at,
                'shipped_at' => $order->shipped_at,
                'out_for_delivery_at' => $order->out_for_delivery_at,
                'delivered_at' => $order->delivered_at,
                'estimated_delivery' => $order->estimated_delivery,
                'actual_delivery' => $order->actual_delivery,
                
                // User data
                'user' => $order->user ? [
                    'id' => $order->user->id,
                    'name' => $order->user->name,
                    'email' => $order->user->email,
                    'phone' => $order->user->phone ?? 'N/A'
                ] : null,
                
                // Address data
                'address' => $address ? [
                    'contact_name' => $address->contact_name,
                    'address_line_1' => $address->address_line_1,
                    'address_line_2' => $address->address_line_2,
                    'city' => $address->city,
                    'state' => $address->state,
                    'postal_code' => $address->postal_code,
                    'country' => $address->country,
                    'phone' => $address->phone
                ] : null,
                
                // Items data
                'items' => $order->items ? $order->items->map(function($item) {
                    return [
                        'id' => $item->id,
                        'quantity' => (int) $item->quantity,
                        'price' => (float) $item->price,
                        'total' => (float) $item->total,
                        'product' => $item->product ? [
                            'id' => $item->product->id,
                            'name' => $item->product->name,
                            'sku' => $item->product->sku,
                            'thumbnail' => $item->product->thumbnail ? $this->getFullImageUrl($item->product->thumbnail) : null,
                            'price' => (float) $item->product->price
                        ] : null
                    ];
                }) : [],
                
                // Delivery data
                'delivery' => $order->delivery ? [
                    'id' => $order->delivery->id,
                    'status' => $order->delivery->status,
                    'delivery_address' => $order->delivery->delivery_address,
                    'estimated_delivery_time' => $order->delivery->estimated_delivery_time,
                    'actual_delivery_time' => $order->delivery->actual_delivery_time,
                    'delivery_staff_id' => $order->delivery->delivery_staff_id,
                    'driver_name' => $order->delivery->driver_name,
                    'driver_phone' => $order->delivery->driver_phone,
                    'vehicle_type' => $order->delivery->vehicle_type,
                    'vehicle_number' => $order->delivery->vehicle_number,
                    'delivery_fee' => (float) ($order->delivery->delivery_fee ?? 0),
                    'delivery_notes' => $order->delivery->delivery_notes,
                    'current_latitude' => $order->delivery->current_latitude ? (float) $order->delivery->current_latitude : null,
                    'current_longitude' => $order->delivery->current_longitude ? (float) $order->delivery->current_longitude : null,
                    'location_updated_at' => $order->delivery->location_updated_at,
                    'deliveryStaff' => $order->delivery->deliveryStaff ? [
                        'name' => $order->delivery->deliveryStaff->name,
                        'phone' => $order->delivery->deliveryStaff->phone,
                        'rating' => (float) ($order->delivery->deliveryStaff->delivery_rating ?? 0)
                    ] : null
                ] : null,
                
                // Tracking history
                'tracking_history' => $this->buildTrackingHistory($order)
            ]
        ];

        return response()->json($response);

    } catch (\Exception $e) {
        \Log::error('Get order details error for ID ' . $id . ': ' . $e->getMessage());
        \Log::error('Stack trace: ' . $e->getTraceAsString());
        
        return response()->json([
            'success' => false,
            'message' => 'Failed to fetch order details: ' . $e->getMessage(),
            'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
        ], 500);
    }
}

/**
 * Build tracking history from order status timestamps
 */
private function buildTrackingHistory($order)
{
    $history = [];
    $statusMap = [
        'created_at' => ['status' => 'pending', 'title' => 'Order Placed', 'icon' => 'package'],
        'confirmed_at' => ['status' => 'confirmed', 'title' => 'Order Confirmed', 'icon' => 'check-circle'],
        'processing_at' => ['status' => 'processing', 'title' => 'Processing', 'icon' => 'activity'],
        'shipped_at' => ['status' => 'shipped', 'title' => 'Shipped', 'icon' => 'truck'],
        'out_for_delivery_at' => ['status' => 'out_for_delivery', 'title' => 'Out for Delivery', 'icon' => 'navigation'],
        'delivered_at' => ['status' => 'delivered', 'title' => 'Delivered', 'icon' => 'check-circle']
    ];
    
    $index = 1;
    foreach ($statusMap as $field => $info) {
        if (!empty($order->$field)) {
            $history[] = (object) [
                'id' => $index++,
                'status' => $info['status'],
                'title' => $info['title'],
                'description' => $this->getStatusDescription($info['status']),
                'location' => null,
                'icon' => $info['icon'],
                'actual_date' => $order->$field,
                'user' => null
            ];
        }
    }
    
    return $history;
}

/**
 * Get description for status
 */
private function getStatusDescription($status)
{
    $descriptions = [
        'pending' => 'Your order has been placed successfully.',
        'confirmed' => 'Your order has been confirmed and is being processed.',
        'processing' => 'Your order is being prepared for shipping.',
        'shipped' => 'Your order has been shipped and is on its way.',
        'out_for_delivery' => 'Your order is out for delivery.',
        'delivered' => 'Your order has been delivered successfully.'
    ];
    
    return $descriptions[$status] ?? 'Status updated';
}

/**
 * Get full URL for image
 */
private function getFullImageUrl($path)
{
    if (!$path) return null;
    
    // If already has http, return as is
    if (str_starts_with($path, 'http')) {
        return $path;
    }
    
    // Otherwise, prepend storage URL
    $baseUrl = config('app.url');
    return $baseUrl . '/storage/' . $path;
}


    /**
     * Get all products with pagination
     */
   /**
 * Get all products with pagination
 */
public function getProducts(Request $request)
{
    // Check if user is admin
    if (!$request->user() || !$request->user()->isAdminPanelUser()) {
        return response()->json(['message' => 'Unauthorized. Admin access required.'], 403);
    }

    $perPage = $request->get('per_page', 15);
    $search = $request->get('search', '');
    $category = $request->get('category', '');
    $status = $request->get('status', '');

    $query = Product::with(['category:id,name']);

    if ($search) {
        $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('description', 'like', "%{$search}%")
              ->orWhere('sku', 'like', "%{$search}%");
        });
    }

    if ($category) {
        $query->where('category_id', $category);
    }

    // FIXED: Use is_active instead of status column
    if ($status === 'active') {
        $query->where('is_active', true);
    } elseif ($status === 'inactive') {
        $query->where('is_active', false);
    }

    $products = $query->orderBy('created_at', 'desc')->paginate($perPage);

    return response()->json([
        'products' => $products,
        'stats' => [
            'total' => Product::count(),
            'active' => Product::where('is_active', true)->count(), // FIXED
            'inactive' => Product::where('is_active', false)->count(), // FIXED
            'low_stock' => Product::where('stock_quantity', '<', 10)->count(),
            'out_of_stock' => Product::where('stock_quantity', 0)->count()
        ]
    ]);
}

    /**
 * Create product
 */
public function createProduct(Request $request)
{
    // Check if user is admin
    if (!$request->user() || !$request->user()->isAdminPanelUser()) {
        return response()->json(['message' => 'Unauthorized. Admin access required.'], 403);
    }

    $validator = Validator::make($request->all(), [
        'name' => 'required|string|max:255',
        'description' => 'required|string',
        'price' => 'required|numeric|min:0',
        'compare_price' => 'nullable|numeric|min:0',
        'cost' => 'nullable|numeric|min:0',
        'sku' => 'nullable|string|max:100|unique:products',
        'barcode' => 'nullable|string|max:100|unique:products',
        'stock_quantity' => 'required|integer|min:0',
        'category_id' => 'required|exists:categories,id',
        'brand' => 'nullable|string|max:100',
        'weight' => 'nullable|numeric|min:0',
        'weight_unit' => 'nullable|in:g,kg,lb,oz',
        'is_active' => 'required|boolean', // CHANGED: status to is_active
        'featured' => 'boolean',
        'images' => 'nullable|array',
        'images.*' => 'image|max:5120' // 5MB max per image
    ]);

    if ($validator->fails()) {
        return response()->json(['errors' => $validator->errors()], 422);
    }

    try {
        $productData = $request->only([
            'name', 'description', 'price', 'compare_price', 'cost',
            'sku', 'barcode', 'stock_quantity', 'category_id', 'brand',
            'weight', 'weight_unit', 'is_active', 'featured' // CHANGED
        ]);

        $productData['slug'] = Str::slug($request->name . '-' . Str::random(6));

        // Handle images
        $imagePaths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $filename = 'product_' . Str::random(10) . '_' . time() . '.' . $image->extension();
                $path = $image->storeAs('products', $filename, 'public');
                $imagePaths[] = $path;
            }
            $productData['images'] = json_encode($imagePaths);
        }

        $product = Product::create($productData);

        \Log::info('Admin created product:', [
            'admin_id' => $request->user()->id,
            'product_id' => $product->id,
            'name' => $product->name
        ]);

        return response()->json([
            'message' => 'Product created successfully',
            'product' => $product
        ], 201);

    } catch (\Exception $e) {
        \Log::error('Create product error:', ['error' => $e->getMessage()]);
        return response()->json(['message' => 'Failed to create product'], 500);
    }
}

    /**
 * Update product
 */
public function updateProduct(Request $request, $id)
{
    // Check if user is admin
    if (!$request->user() || !$request->user()->isAdminPanelUser()) {
        return response()->json(['message' => 'Unauthorized. Admin access required.'], 403);
    }

    $product = Product::find($id);
    if (!$product) {
        return response()->json(['message' => 'Product not found'], 404);
    }

    $validator = Validator::make($request->all(), [
        'name' => 'sometimes|string|max:255',
        'description' => 'sometimes|string',
        'price' => 'sometimes|numeric|min:0',
        'compare_price' => 'nullable|numeric|min:0',
        'cost' => 'nullable|numeric|min:0',
        'sku' => 'sometimes|string|max:100|unique:products,sku,' . $id,
        'barcode' => 'nullable|string|max:100|unique:products,barcode,' . $id,
        'stock_quantity' => 'sometimes|integer|min:0',
        'category_id' => 'sometimes|exists:categories,id',
        'brand' => 'nullable|string|max:100',
        'weight' => 'nullable|numeric|min:0',
        'weight_unit' => 'nullable|in:g,kg,lb,oz',
        'is_active' => 'sometimes|boolean', // CHANGED: status to is_active
        'featured' => 'boolean',
        'images' => 'nullable|array',
        'images.*' => 'image|max:5120'
    ]);

    if ($validator->fails()) {
        return response()->json(['errors' => $validator->errors()], 422);
    }

    try {
        $productData = $request->only([
            'name', 'description', 'price', 'compare_price', 'cost',
            'sku', 'barcode', 'stock_quantity', 'category_id', 'brand',
            'weight', 'weight_unit', 'is_active', 'featured' // CHANGED
        ]);

        // Handle images
        if ($request->hasFile('images')) {
            $imagePaths = [];
            foreach ($request->file('images') as $image) {
                $filename = 'product_' . Str::random(10) . '_' . time() . '.' . $image->extension();
                $path = $image->storeAs('products', $filename, 'public');
                $imagePaths[] = $path;
            }
            
            // Merge with existing images
            $existingImages = json_decode($product->images ?? '[]', true);
            $productData['images'] = json_encode(array_merge($existingImages, $imagePaths));
        }

        $product->update($productData);

        \Log::info('Admin updated product:', [
            'admin_id' => $request->user()->id,
            'product_id' => $product->id,
            'changes' => $productData
        ]);

        return response()->json([
            'message' => 'Product updated successfully',
            'product' => $product
        ]);

    } catch (\Exception $e) {
        \Log::error('Update product error:', ['error' => $e->getMessage()]);
        return response()->json(['message' => 'Failed to update product'], 500);
    }
}


    /**
     * Delete product
     */
    public function deleteProduct(Request $request, $id)
    {
        // Check if user is admin
        if (!$request->user() || !$request->user()->isAdminPanelUser()) {
            return response()->json(['message' => 'Unauthorized. Admin access required.'], 403);
        }

        $product = Product::find($id);
        if (!$product) {
            return response()->json(['message' => 'Product not found'], 404);
        }

        try {
            // Check if product has orders
            $hasOrders = $product->orderItems()->exists();
            if ($hasOrders) {
                return response()->json([
                    'message' => 'Cannot delete product with existing orders',
                    'hint' => 'Consider changing status to inactive instead'
                ], 400);
            }

            $product->delete();

            \Log::info('Admin deleted product:', [
                'admin_id' => $request->user()->id,
                'product_id' => $id
            ]);

            return response()->json(['message' => 'Product deleted successfully']);

        } catch (\Exception $e) {
            \Log::error('Delete product error:', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to delete product'], 500);
        }
    }

    /**
     * Bulk update product stock
     */
    public function bulkUpdateStock(Request $request)
    {
        // Check if user is admin
        if (!$request->user() || !$request->user()->isAdminPanelUser()) {
            return response()->json(['message' => 'Unauthorized. Admin access required.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'products' => 'required|array',
            'products.*.id' => 'required|exists:products,id',
            'products.*.stock_quantity' => 'required|integer|min:0',
            'products.*.action' => 'required|in:set,increment,decrement'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $updated = 0;
            $failed = 0;
            $results = [];

            DB::beginTransaction();

            foreach ($request->products as $productData) {
                try {
                    $product = Product::find($productData['id']);
                    
                    switch ($productData['action']) {
                        case 'set':
                            $product->stock_quantity = $productData['stock_quantity'];
                            break;
                        case 'increment':
                            $product->stock_quantity += $productData['stock_quantity'];
                            break;
                        case 'decrement':
                            $product->stock_quantity = max(0, $product->stock_quantity - $productData['stock_quantity']);
                            break;
                    }

                    $product->save();
                    $updated++;
                    
                    $results[] = [
                        'id' => $product->id,
                        'name' => $product->name,
                        'new_stock' => $product->stock_quantity,
                        'status' => 'success'
                    ];

                } catch (\Exception $e) {
                    $failed++;
                    $results[] = [
                        'id' => $productData['id'],
                        'status' => 'failed',
                        'error' => $e->getMessage()
                    ];
                }
            }

            DB::commit();

            \Log::info('Admin bulk updated stock:', [
                'admin_id' => $request->user()->id,
                'updated' => $updated,
                'failed' => $failed
            ]);

            return response()->json([
                'message' => 'Stock updated successfully',
                'results' => $results,
                'summary' => [
                    'total' => count($request->products),
                    'updated' => $updated,
                    'failed' => $failed
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Bulk update stock error:', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to update stock'], 500);
        }
    }

    /**
     * Sales report
     */
    public function salesReport(Request $request)
    {
        // Check if user is admin
        if (!$request->user() || !$request->user()->isAdminPanelUser()) {
            return response()->json(['message' => 'Unauthorized. Admin access required.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'period' => 'required|in:daily,weekly,monthly,yearly,custom',
            'start_date' => 'required_if:period,custom|date',
            'end_date' => 'required_if:period,custom|date|after_or_equal:start_date'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $period = $request->period;
            $now = now();

            switch ($period) {
                case 'daily':
                    $startDate = $now->copy()->startOfDay();
                    $endDate = $now->copy()->endOfDay();
                    $groupBy = 'hour';
                    break;
                case 'weekly':
                    $startDate = $now->copy()->startOfWeek();
                    $endDate = $now->copy()->endOfWeek();
                    $groupBy = 'day';
                    break;
                case 'monthly':
                    $startDate = $now->copy()->startOfMonth();
                    $endDate = $now->copy()->endOfMonth();
                    $groupBy = 'day';
                    break;
                case 'yearly':
                    $startDate = $now->copy()->startOfYear();
                    $endDate = $now->copy()->endOfYear();
                    $groupBy = 'month';
                    break;
                case 'custom':
                    $startDate = $request->start_date;
                    $endDate = $request->end_date;
                    $groupBy = 'day';
                    break;
            }

            // Get sales data
            $salesData = Order::whereBetween('created_at', [$startDate, $endDate])
                ->where('payment_status', 'paid')
                ->selectRaw("
                    DATE_FORMAT(created_at, 
                        CASE WHEN ? = 'hour' THEN '%Y-%m-%d %H:00'
                             WHEN ? = 'day' THEN '%Y-%m-%d'
                             WHEN ? = 'month' THEN '%Y-%m'
                             ELSE '%Y-%m-%d'
                        END
                    ) as period,
                    COUNT(*) as order_count,
                    SUM(total) as revenue,
                    AVG(total) as avg_order_value
                ", [$groupBy, $groupBy, $groupBy])
                ->groupBy('period')
                ->orderBy('period')
                ->get();

            // Get top products
            $topProducts = DB::table('order_items')
                ->join('products', 'order_items.product_id', '=', 'products.id')
                ->join('orders', 'order_items.order_id', '=', 'orders.id')
                ->whereBetween('orders.created_at', [$startDate, $endDate])
                ->where('orders.payment_status', 'paid')
                ->select(
                    'products.id',
                    'products.name',
                    'products.sku',
                    DB::raw('SUM(order_items.quantity) as total_quantity'),
                    DB::raw('SUM(order_items.quantity * order_items.price) as total_revenue')
                )
                ->groupBy('products.id', 'products.name', 'products.sku')
                ->orderBy('total_quantity', 'desc')
                ->take(10)
                ->get();

            // Get top categories
            $topCategories = DB::table('order_items')
                ->join('products', 'order_items.product_id', '=', 'products.id')
                ->join('categories', 'products.category_id', '=', 'categories.id')
                ->join('orders', 'order_items.order_id', '=', 'orders.id')
                ->whereBetween('orders.created_at', [$startDate, $endDate])
                ->where('orders.payment_status', 'paid')
                ->select(
                    'categories.id',
                    'categories.name',
                    DB::raw('COUNT(DISTINCT orders.id) as order_count'),
                    DB::raw('SUM(order_items.quantity * order_items.price) as total_revenue')
                )
                ->groupBy('categories.id', 'categories.name')
                ->orderBy('total_revenue', 'desc')
                ->take(5)
                ->get();

            // Summary statistics
            $summary = [
                'total_orders' => Order::whereBetween('created_at', [$startDate, $endDate])
                    ->where('payment_status', 'paid')
                    ->count(),
                'total_revenue' => Order::whereBetween('created_at', [$startDate, $endDate])
                    ->where('payment_status', 'paid')
                    ->sum('total'),
                'avg_order_value' => Order::whereBetween('created_at', [$startDate, $endDate])
                    ->where('payment_status', 'paid')
                    ->avg('total'),
                'new_customers' => User::whereBetween('created_at', [$startDate, $endDate])
                    ->where('role', 'customer')
                    ->count()
            ];

            return response()->json([
                'period' => $period,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'summary' => $summary,
                'sales_data' => $salesData,
                'top_products' => $topProducts,
                'top_categories' => $topCategories
            ]);

        } catch (\Exception $e) {
            \Log::error('Sales report error:', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to generate sales report'], 500);
        }
    }

    /**
     * Upload products in bulk via CSV
     */
    public function uploadProductsBulk(Request $request)
{
    // Check if user is admin
    if (!$request->user() || !$request->user()->isAdminPanelUser()) {
        return response()->json(['message' => 'Unauthorized. Admin access required.'], 403);
    }

    $validator = Validator::make($request->all(), [
        'file' => 'required|file|mimes:csv,txt|max:10240' // 10MB max
    ]);

    if ($validator->fails()) {
        return response()->json(['errors' => $validator->errors()], 422);
    }

    try {
        $file = $request->file('file');
        $csvData = array_map('str_getcsv', file($file->getRealPath()));
        
        $headers = $csvData[0];
        $rows = array_slice($csvData, 1);
        
        $processed = 0;
        $failed = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            try {
                if (count($row) !== count($headers)) {
                    throw new \Exception('Row column count mismatch');
                }

                $data = array_combine($headers, $row);
                
                // Validate required fields
                $required = ['name', 'description', 'price', 'stock_quantity'];
                foreach ($required as $field) {
                    if (empty($data[$field] ?? null)) {
                        throw new \Exception("Missing required field: {$field}");
                    }
                }

                // Get or create category
                $categoryId = null;
                if (!empty($data['category'])) {
                    $category = Category::firstOrCreate(
                        ['name' => trim($data['category'])],
                        ['slug' => Str::slug($data['category'])]
                    );
                    $categoryId = $category->id;
                }

                // Handle status field - convert to is_active
                $isActive = true; // Default to active
                
                // Check if CSV has 'status' column
                if (isset($data['status'])) {
                    $status = strtolower(trim($data['status']));
                    $isActive = ($status === 'active' || $status === '1' || $status === 'true' || $status === 'yes');
                }
                // Check if CSV has 'is_active' column
                elseif (isset($data['is_active'])) {
                    $isActive = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN);
                }

                // Handle featured field
                $isFeatured = false;
                if (isset($data['featured'])) {
                    $featured = strtolower(trim($data['featured']));
                    $isFeatured = ($featured === 'true' || $featured === '1' || $featured === 'yes');
                }

                // Create product
                $product = Product::create([
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'price' => floatval($data['price']),
                    'compare_price' => !empty($data['compare_price']) ? floatval($data['compare_price']) : null,
                    'cost' => !empty($data['cost']) ? floatval($data['cost']) : null,
                    'sku' => $data['sku'] ?? null,
                    'barcode' => $data['barcode'] ?? null,
                    'stock_quantity' => intval($data['stock_quantity']),
                    'category_id' => $categoryId,
                    'brand' => $data['brand'] ?? null,
                    'weight' => !empty($data['weight']) ? floatval($data['weight']) : null,
                    'weight_unit' => $data['weight_unit'] ?? 'kg',
                    'is_active' => $isActive, // CHANGED: status to is_active
                    'is_featured' => $isFeatured, // Using is_featured instead of featured
                    'slug' => Str::slug($data['name'] . '-' . Str::random(6))
                ]);

                $processed++;
            } catch (\Exception $e) {
                $failed++;
                $errors[] = [
                    'row' => $index + 2, // +2 for header row and 1-based indexing
                    'error' => $e->getMessage(),
                    'data' => $row
                ];
            }
        }

        \Log::info('Bulk product upload completed:', [
            'admin_id' => $request->user()->id,
            'processed' => $processed,
            'failed' => $failed
        ]);

        return response()->json([
            'message' => 'Bulk upload completed',
            'total' => count($rows),
            'successful' => $processed,
            'failed' => $failed,
            'errors' => $errors
        ]);

    } catch (\Exception $e) {
        \Log::error('Bulk upload error:', ['error' => $e->getMessage()]);
        return response()->json(['message' => 'Failed to process bulk upload'], 500);
    }
}
   

    /**
     * Export products to CSV
     */
    public function exportProducts(Request $request)
    {
        // Check if user is admin
        if (!$request->user() || !$request->user()->isAdminPanelUser()) {
            return response()->json(['message' => 'Unauthorized. Admin access required.'], 403);
        }

        try {
            $products = Product::with('category')->get();
            
            $csvHeaders = [
                'ID', 'Name', 'Description', 'Price', 'Compare Price', 'Cost', 
                'SKU', 'Barcode', 'Quantity', 'Category', 'Brand', 'Status',
                'Weight', 'Weight Unit', 'Featured', 'Created At'
            ];
            
            $csvContent = implode(',', $csvHeaders) . "\n";
            
            foreach ($products as $product) {
                $csvContent .= implode(',', [
                    $product->id,
                    '"' . str_replace('"', '""', $product->name) . '"',
                    '"' . str_replace('"', '""', $product->description) . '"',
                    $product->price,
                    $product->compare_price,
                    $product->cost,
                    $product->sku,
                    $product->barcode,
                    $product->stock_quantity,
                    $product->category ? $product->category->name : '',
                    $product->brand,
                    $product->status,
                    $product->weight,
                    $product->weight_unit,
                    $product->featured ? 'Yes' : 'No',
                    $product->created_at->format('Y-m-d H:i:s')
                ]) . "\n";
            }

            return response($csvContent, 200, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="products_export_' . date('Y-m-d') . '.csv"',
            ]);

        } catch (\Exception $e) {
            \Log::error('Export products error:', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to export products'], 500);
        }
    }





public function getDeliveryStaff(Request $request)
{
    try {
        $query = User::where('role', 'delivery_staff')
            ->orWhere('role', 'delivery_manager')
            ->orderBy('created_at', 'desc');

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->has('status')) {
            if ($request->status === 'online') {
                $query->where('is_online', true);
            } elseif ($request->status === 'offline') {
                $query->where('is_online', false);
            } else {
                $query->where('status', $request->status);
            }
        }

        $staff = $query->paginate($request->per_page ?? 20);

        return response()->json([
            'success' => true,
            'data' => $staff
        ]);

    } catch (\Exception $e) {
        \Log::error('Get delivery staff error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to get delivery staff',
            'error' => $e->getMessage()
        ], 500);
    }
}

public function createDeliveryStaff(Request $request)
{
    $validator = Validator::make($request->all(), [
        'name' => 'required|string|max:255',
        'email' => 'required|string|email|max:255|unique:users',
        'phone' => 'required|string|max:20|unique:users',
        'password' => 'required|string|min:8',
        'vehicle_type' => 'nullable|string|in:bike,scooter,motorcycle,car,van,truck',
        'vehicle_number' => 'nullable|string|max:20',
        'address' => 'nullable|string|max:500',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'message' => 'Validation error',
            'errors' => $validator->errors()
        ], 422);
    }

    try {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'role' => 'delivery_staff',
            'vehicle_type' => $request->vehicle_type,
            'vehicle_number' => $request->vehicle_number,
            'address' => $request->address,
            'is_online' => false,
            'email_verified_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Delivery staff created successfully',
            'data' => $user
        ], 201);

    } catch (\Exception $e) {
        \Log::error('Create delivery staff error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to create delivery staff',
            'error' => $e->getMessage()
        ], 500);
    }
}

public function updateDeliveryStaff(Request $request, $id)
{
    $user = User::where('id', $id)
        ->whereIn('role', ['delivery_staff', 'delivery_manager'])
        ->firstOrFail();

    $validator = Validator::make($request->all(), [
        'name' => 'sometimes|string|max:255',
        'email' => 'sometimes|string|email|max:255|unique:users,email,' . $id,
        'phone' => 'sometimes|string|max:20|unique:users,phone,' . $id,
        'vehicle_type' => 'nullable|string|in:bike,scooter,motorcycle,car,van,truck',
        'vehicle_number' => 'nullable|string|max:20',
        'address' => 'nullable|string|max:500',
        'status' => 'sometimes|in:active,inactive,suspended,on_leave',
        'is_online' => 'sometimes|boolean',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'message' => 'Validation error',
            'errors' => $validator->errors()
        ], 422);
    }

    try {
        $user->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Delivery staff updated successfully',
            'data' => $user
        ]);

    } catch (\Exception $e) {
        \Log::error('Update delivery staff error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to update delivery staff',
            'error' => $e->getMessage()
        ], 500);
    }
}

public function toggleDeliveryOnlineStatus(Request $request, $id)
{
    $validator = Validator::make($request->all(), [
        'is_online' => 'required|boolean'
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'message' => 'Validation error',
            'errors' => $validator->errors()
        ], 422);
    }

    $user = User::where('id', $id)
        ->whereIn('role', ['delivery_staff', 'delivery_manager'])
        ->firstOrFail();

    try {
        $user->is_online = $request->is_online;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Online status updated',
            'data' => [
                'is_online' => $user->is_online
            ]
        ]);

    } catch (\Exception $e) {
        \Log::error('Toggle online status error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to update online status',
            'error' => $e->getMessage()
        ], 500);
    }
}

public function getDeliveryStaffDetails($id)
{
    try {
        $user = User::where('id', $id)
            ->whereIn('role', ['delivery_staff', 'delivery_manager'])
            ->withCount(['deliveries'])
            ->with(['deliveries' => function($query) {
                $query->orderBy('created_at', 'desc')->limit(10);
            }])
            ->firstOrFail();

        // Calculate stats
        $stats = [
            'total_deliveries' => $user->deliveries_count,
            'completed_deliveries' => $user->deliveries()->where('status', 'delivered')->count(),
            'pending_deliveries' => $user->deliveries()
                ->whereIn('status', ['assigned', 'in_transit', 'out_for_delivery'])
                ->count(),
            'total_earnings' => $user->deliveries()->where('status', 'delivered')->sum('delivery_fee'),
            'average_rating' => $user->deliveries()->whereNotNull('rating')->avg('rating') ?? 0,
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $user,
                'stats' => $stats
            ]
        ]);

    } catch (\Exception $e) {
        \Log::error('Get delivery staff details error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to get delivery staff details',
            'error' => $e->getMessage()
        ], 500);
    }
}


    /**
     * Get system information
     */
    public function systemInfo(Request $request)
    {
        // Check if user is admin
        if (!$request->user() || !$request->user()->isAdminPanelUser()) {
            return response()->json(['message' => 'Unauthorized. Admin access required.'], 403);
        }

        try {
            $info = [
                'app' => [
                    'name' => config('app.name'),
                    'env' => config('app.env'),
                    'debug' => config('app.debug'),
                    'url' => config('app.url'),
                    'timezone' => config('app.timezone'),
                    'locale' => config('app.locale')
                ],
                'server' => [
                    'php_version' => PHP_VERSION,
                    'laravel_version' => app()->version(),
                    'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
                    'server_name' => $_SERVER['SERVER_NAME'] ?? 'Unknown',
                    'server_addr' => $_SERVER['SERVER_ADDR'] ?? 'Unknown'
                ],
                'database' => [
                    'connection' => config('database.default'),
                    'name' => config("database.connections." . config('database.default') . ".database")
                ],
                'storage' => [
                    'total_space' => disk_total_space('/'),
                    'free_space' => disk_free_space('/'),
                    'used_space' => disk_total_space('/') - disk_free_space('/')
                ],
                'statistics' => [
                    'users' => User::count(),
                    'orders' => Order::count(),
                    'products' => Product::count(),
                    'categories' => Category::count(),
                    'payments' => Payment::count()
                ]
            ];

            return response()->json($info);

        } catch (\Exception $e) {
            \Log::error('System info error:', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to get system information'], 500);
        }
    }

    /**
     * Clear application cache
     */
    public function clearCache(Request $request)
    {
        // Check if user is admin
        if (!$request->user() || !$request->user()->isAdminPanelUser()) {
            return response()->json(['message' => 'Unauthorized. Admin access required.'], 403);
        }

        try {
            \Artisan::call('cache:clear');
            \Artisan::call('config:clear');
            \Artisan::call('view:clear');
            \Artisan::call('route:clear');

            \Log::info('Admin cleared cache:', ['admin_id' => $request->user()->id]);

            return response()->json([
                'message' => 'Application cache cleared successfully',
                'commands' => [
                    'cache:clear',
                    'config:clear',
                    'view:clear',
                    'route:clear'
                ]
            ]);

        } catch (\Exception $e) {
            \Log::error('Clear cache error:', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to clear cache'], 500);
        }
    }
}