<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\tbl_product;
use App\Models\tbl_user;
use App\Models\tbl_service_request;
use App\Models\tbl_order;
use App\Models\tbl_category;
use App\Models\tbl_contact_message;
use App\Models\tbl_store;
use Carbon\Carbon;

class HomePageController extends Controller
{
    //
    function index(Request $request){
        session()->start();
        
        if(session()->has('LoggedCustomer')){
            $userSession = session()->get('LoggedCustomer');
            $products = tbl_product::take(4)->get();
            $categories = tbl_category::all();
            return view('customer.homePage.homePage', ['userSession' => $userSession, 'products' => $products, 'categories' => $categories]);

        } else if(session()->has('LoggedSuperadmin')){
            return $this->superadminDashboard($request);

        } else if(session()->has('LoggedStaff')){
            $staffSession = session()->get('LoggedStaff');

            $status = $request->get('status', 'all');
            $query = tbl_order::orderBy('created_at', 'desc');

            switch($status) {
                case 'to_pay':
                    $query->where('payment_status', 'unpaid');
                    break;
                case 'to_ship':
                    $query->whereIn('status', ['pending', 'processing']);
                    break;
                case 'to_receive':
                    $query->whereIn('status', ['shipped', 'delivered']);
                    break;
                case 'completed':
                    $query->where('status', 'completed');
                    break;
                case 'cancelled':
                    $query->where('status', 'cancelled');
                    break;
                default:
                    break;
            }

            $orders = $query->paginate(15);

            foreach($orders as $order) {
                $customer = tbl_user::find($order->user_id);
                $order->customer_name = $customer ? $customer->name : 'Unknown';

                $order->order_items = json_decode($order->order_items, true);
            }

            $counts = [
                'all' => tbl_order::count(),
                'to_pay' => tbl_order::where('payment_status', 'unpaid')->count(),
                'to_ship' => tbl_order::whereIn('status', ['pending', 'processing'])->count(),
                'to_receive' => tbl_order::whereIn('status', ['shipped', 'delivered'])->count(),
                'completed' => tbl_order::where('status', 'completed')->count(),
                'cancelled' => tbl_order::where('status', 'cancelled')->count(),
            ];
            return view('staff.homePage.homePage', [
                'staffSession' => $staffSession,
                'orders' => $orders,
                'current_status' => $status,
                'counts' => $counts
            ]);

        } else if(session()->has('LoggedTechnician')){
            $technicianSession = session()->get('LoggedTechnician');

            $technician = tbl_user::where('email', $technicianSession)
                ->where('role', 'technician')
                ->where('status', 'active')
                ->first();

            if(!$technician) {
                session()->forget('LoggedTechnician');
                return redirect('/login');
            }

            $assignedJobs = tbl_service_request::where('technician_id', $technician->user_id)
                ->whereIn('status', ['pending', 'confirmed', 'in-progress'])
                ->with('user')
                ->orderBy('preferred_date', 'asc')
                ->orderBy('preferred_time', 'asc')
                ->get();

            $counts = [
                'all' => $assignedJobs->count(),
                'pending' => $assignedJobs->where('status', 'pending')->count(),
                'confirmed' => $assignedJobs->where('status', 'confirmed')->count(),
                'in-progress' => $assignedJobs->where('status', 'in-progress')->count(),
                'completed' => tbl_service_request::where('technician_id', $technician->user_id)->where('status', 'completed')->count()
            ];

            return view('technician.homePage.homePage', [
                'assignedJobs' => $assignedJobs,
                'technician' => $technician,
                'counts' => $counts
            ]);

        } else {
            return view('login')->with('fail', 'Login expired, Please Login Again');
        }
        
    }

    private function superadminDashboard(Request $request){
        $adminSession = session()->get('LoggedSuperadmin');

        $admin = tbl_user::where('email', $adminSession)
            ->where('role', 'admin')
            ->where('status', 'active')
            ->first();

        if(!$admin) {
            return redirect('/login');
        }

        $now = Carbon::now('Asia/Kuala_Lumpur');
        $period = $request->query('period', 'month');

        if(!in_array($period, ['today', 'week', 'month', 'year'], true)) {
            $period = 'month';
        }

        switch($period) {
            case 'today':
                $startDate = $now->copy()->startOfDay();
                $periodLabel = 'Today';
                break;

            case 'week':
                $startDate = $now->copy()->startOfWeek(Carbon::MONDAY);
                $periodLabel = 'This Week';
                break;

            case 'year':
                $startDate = $now->copy()->startOfYear();
                $periodLabel = 'This Year';
                break;

            default:
                $startDate = $now->copy()->startOfMonth();
                $periodLabel = 'This Month';
                break;
        }

        $dbTimezone = config('app.timezone', 'UTC');
        $databaseStart = $startDate->copy()->setTimezone($dbTimezone);
        $databaseEnd = $now->copy()->setTimezone($dbTimezone);

        // Business performance
        $periodOrders = tbl_order::whereBetween('created_at', [$databaseStart, $databaseEnd]);

        $completedOrders = (clone $periodOrders)->where('status', 'completed');

        $businessStats = [
            'sales' => (clone $completedOrders)->sum('total_price'),
            'orders' => (clone $periodOrders)->count(),
            'completed_orders' => (clone $completedOrders)->count(),
            'cancelled_orders' => (clone $periodOrders)->where('status', 'cancelled')->count(),
            'customers' => tbl_user::where('role', 'customer')->count(),
            'products' => tbl_product::where('status', 'active')->count()
        ];

        // Order status
        $orderStats = [
            'pending' => tbl_order::where('status', 'pending')->count(),
            'processing' => tbl_order::where('status', 'processing')->count(),
            'shipped' => tbl_order::where('status', 'shipped')->count(),
            'delivered' => tbl_order::where('status', 'delivered')->count(),
            'completed' => tbl_order::where('status', 'completed')->count(),
            'cancelled' => tbl_order::where('status', 'cancelled')->count()
        ];

        // Service requests
        $serviceStats = [
            'pending' => tbl_service_request::where('status', 'pending')->count(),
            'confirmed' => tbl_service_request::where('status', 'confirmed')->count(),
            'in-progress' => tbl_service_request::where('status', 'in-progress')->count(),
            'completed' => tbl_service_request::where('status', 'completed')->count(),
            'cancelled' => tbl_service_request::where('status', 'cancelled')->count()
        ];

        // Customer messages
        $messageStats = [
            'total' => tbl_contact_message::count(),
            'unread' => tbl_contact_message::where('status', 'unread')->count(),
            'read' => tbl_contact_message::where('status', 'read')->count(),
            'resolved' => tbl_contact_message::where('status', 'resolved')->count()
        ];

        // Staff and store information
        $operationStats = [
            'staff' => tbl_user::where('role', 'staff')->where('status', 'active')->count(),
            'technicians' => tbl_user::where('role', 'technician')->where('status', 'active')->count(),
            'stores' => tbl_store::active()->count(),
            'categories' => tbl_category::count(),
            'low_stock' => tbl_product::where('status', 'active')
                ->where('stock_quantity', '>', 0)
                ->whereColumn('stock_quantity', '<=', 'min_stock_level')
                ->count(),
            'out_of_stock' => tbl_product::where('status', 'active')->where('stock_quantity', '<=', 0)->count()
        ];

        // Sales and order chart
        $chartLabels = [];
        $chartSales = [];
        $chartOrders = [];

        $cursor = $startDate->copy();

        while($cursor->lessThanOrEqualTo($now)) {
            $bucketStart = $cursor->copy();

            if($period === 'today') {
                $nextBucket = $cursor->copy()->addHour();
                $label = $cursor->format('H:i');
            } else if($period === 'year') {
                $nextBucket = $cursor->copy()->addMonth();
                $label = $cursor->format('M');
            } else {
                $nextBucket = $cursor->copy()->addDay();
                $label = $cursor->format('d M');
            }

            $bucketQuery = tbl_order::where('created_at', '>=', $bucketStart->copy()->setTimezone($dbTimezone))
                ->where('created_at', '<', $nextBucket->copy()->setTimezone($dbTimezone))
                ->where('created_at', '<=', $databaseEnd);

            $chartLabels[] = $label;
            $chartSales[] = (float)(clone $bucketQuery)->where('status', 'completed')->sum('total_price');
            $chartOrders[] = (clone $bucketQuery)->count();

            $cursor = $nextBucket;
        }

        // Recent orders
        $recentOrders = tbl_order::orderByDesc('created_at')
            ->orderByDesc('order_id')
            ->limit(5)
            ->get();

        $orderCustomers = tbl_user::whereIn('user_id', $recentOrders->pluck('user_id')->filter()->unique())
            ->pluck('name', 'user_id');

        foreach($recentOrders as $order) {
            $order->customer_name = $orderCustomers->get($order->user_id, 'Unknown Customer');
        }

        // Recent service requests
        $recentServices = tbl_service_request::with(['user', 'technician'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        // Recent customer messages
        $recentMessages = tbl_contact_message::orderByDesc('created_at')
            ->limit(4)
            ->get();

        // Inventory alerts
        $lowStockProducts = tbl_product::where('status', 'active')
            ->where(function($query) {
                $query->where('stock_quantity', '<=', 0)
                    ->orWhereColumn('stock_quantity', '<=', 'min_stock_level');
            })
            ->orderBy('stock_quantity')
            ->limit(5)
            ->get();

        return view('superadmin.homePage.homePage', [
            'adminSession' => $adminSession,
            'admin' => $admin,
            'now' => $now,
            'period' => $period,
            'periodLabel' => $periodLabel,
            'startDate' => $startDate,
            'businessStats' => $businessStats,
            'orderStats' => $orderStats,
            'serviceStats' => $serviceStats,
            'messageStats' => $messageStats,
            'operationStats' => $operationStats,
            'chartLabels' => $chartLabels,
            'chartSales' => $chartSales,
            'chartOrders' => $chartOrders,
            'recentOrders' => $recentOrders,
            'recentServices' => $recentServices,
            'recentMessages' => $recentMessages,
            'lowStockProducts' => $lowStockProducts
        ]);
    }
}
