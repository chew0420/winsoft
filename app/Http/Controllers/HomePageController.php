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
use App\Models\tbl_website_page;
use App\Models\tbl_page_section;
use App\Services\OrderPaymentService;

class HomePageController extends Controller
{
    //
    function index(Request $request){
        session()->start();
        
        if(session()->has('LoggedCustomer')){
            return $this->customerHomePage();

        } else if(session()->has('LoggedSuperadmin')){
            return $this->superadminDashboard($request);

        } else if(session()->has('LoggedStaff')){
            return $this->staffOrderDashboard($request);

        } else if(session()->has('LoggedTechnician')){
            $technicianSession = session()->get('LoggedTechnician');

            $technician = tbl_user::where('user_id', session('LoggedUserId'))
                ->where('email', $technicianSession)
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

        $admin = tbl_user::where('user_id', session('LoggedUserId'))
            ->where('email', $adminSession)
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

        $completedOrders = (clone $periodOrders)
            ->where('status', 'completed')
            ->withoutRecordedRefund();

        $businessStats = [
            'sales' => (clone $completedOrders)->sum('total_price'),
            'orders' => (clone $periodOrders)->count(),
            'completed_orders' => (clone $completedOrders)->count(),
            'cancelled_orders' => (clone $periodOrders)
                ->where('status', 'cancelled')
                ->withoutRecordedRefund()
                ->count(),

            'refunded_orders' => (clone $periodOrders)
                ->refundedOrders()
                ->count(),
            'customers' => tbl_user::where('role', 'customer')->count(),
            'products' => tbl_product::where('status', 'active')->count()
        ];

        // Order status
        $nonRefundedOrders = tbl_order::query()
            ->withoutRecordedRefund();

        $orderStats = [

            'pending' => (clone $nonRefundedOrders)
                ->where('status', 'pending')
                ->count(),

            'processing' => (clone $nonRefundedOrders)
                ->where('status', 'processing')
                ->count(),

            'shipped' => (clone $nonRefundedOrders)
                ->where('status', 'shipped')
                ->count(),

            'delivered' => (clone $nonRefundedOrders)
                ->where('status', 'delivered')
                ->count(),

            'completed' => (clone $nonRefundedOrders)
                ->where('status', 'completed')
                ->count(),

            'cancelled' => (clone $nonRefundedOrders)
                ->where('status', 'cancelled')
                ->count(),

            'refunded' => tbl_order::refundedOrders()
                ->count()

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
            $chartSales[] = (float)(clone $bucketQuery)
                ->where('status', 'completed')
                ->withoutRecordedRefund()
                ->sum('total_price');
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

    private function staffOrderDashboard(Request $request){
        if(!session()->has('LoggedStaff')) {
            return redirect('/login');
        }

        $search = $request->query('search', '');
        $search = is_string($search) ? trim($search) : '';

        $status = $request->query('status', 'all');
        $paymentMethod = $request->query('payment_method', 'all');
        $paymentStatus = $request->query('payment_status', 'all');

        $statusAliases = [
            'pending' => 'to_pay',
            'processing' => 'to_ship',
            'shipped' => 'to_receive',
            'delivered' => 'to_receive'
        ];

        $status = is_string($status) ? $status : 'all';
        $status = $statusAliases[$status] ?? $status;

        $allowedStatuses = [
            'all',
            'to_pay',
            'to_ship',
            'to_receive',
            'completed',
            'cancelled',
            'refunded',
            'refunds',
            'refund_pending',
            'payment_review'
        ];

        if(!in_array($status, $allowedStatuses, true)) {
            $status = 'all';
        }

        $paymentMethods = tbl_order::whereNotNull('payment_method')
            ->distinct()
            ->orderBy('payment_method')
            ->pluck('payment_method');

        $paymentStatuses = tbl_order::whereNotNull('payment_status')
            ->distinct()
            ->orderBy('payment_status')
            ->pluck('payment_status');

        if($paymentMethod !== 'all' && !$paymentMethods->containsStrict($paymentMethod)) {
            $paymentMethod = 'all';
        }

        if($paymentStatus !== 'all' && !$paymentStatuses->containsStrict($paymentStatus)) {
            $paymentStatus = 'all';
        }

        $applyOrderFilter = function($query, $filter) {
            switch($filter) {
                case 'to_pay':
                    $query->whereIn('payment_status', ['unpaid', 'failed'])
                        ->where('status', 'pending');
                    break;

                case 'to_ship':
                    $query->whereIn('status', ['pending', 'processing'])
                        ->where('payment_status', 'paid')
                        ->whereNull('stock_released_at')
                        ->whereNotIn('order_id', OrderPaymentService::reviewOrderIds())
                        ->whereDoesntHave('refunds', function($refund) {
                            $refund->whereIn('tbl_refund.status', [
                                'requested',
                                'approved',
                                'processing',
                                'failed',
                                'completed'
                            ]);
                        });
                    break;

                case 'to_receive':

                    $query->whereIn('status', ['shipped', 'delivered'])
                        ->withoutRecordedRefund();

                    break;

                case 'completed':

                    $query->where('status', 'completed')
                        ->withoutRecordedRefund();

                    break;

                case 'cancelled':

                    $query->where('status', 'cancelled')
                        ->withoutRecordedRefund();

                    break;

                case 'refunded':

                    $query->refundedOrders();

                    break;

                case 'refunds':
                    $query->whereHas('refunds');
                    break;

                case 'refund_pending':
                    $query->pendingRefundReview();
                    break;

                case 'payment_review':
                    $query->whereIn('order_id', OrderPaymentService::reviewOrderIds());
                    break;

                case 'all':
                default:
                    break;
            }

            return $query;
        };

        $counts = [];

        foreach($allowedStatuses as $orderStatus) {
            $counts[$orderStatus] = $applyOrderFilter(
                tbl_order::query(),
                $orderStatus
            )->count();
        }

        $query = tbl_order::with([
            'payments',
            'refunds.reviewer',
            'refunds.completedBy'
        ]);

        $applyOrderFilter($query, $status);

        if($paymentMethod !== 'all') {
            $query->where('payment_method', $paymentMethod);
        }

        if($paymentStatus !== 'all') {
            $query->where('payment_status', $paymentStatus);
        }

        if($search !== '') {
            $orderIdSearch = ltrim($search, '#');

            $query->where(function($q) use ($search, $orderIdSearch) {
                $q->where('tracking_number', 'like', '%'.$search.'%')
                    ->orWhereIn('user_id', tbl_user::select('user_id')->where(function($customerQuery) use ($search) {
                        $customerQuery->where('name', 'like', '%'.$search.'%')
                            ->orWhere('email', 'like', '%'.$search.'%')
                            ->orWhere('phone_number', 'like', '%'.$search.'%');
                    }));

                if(ctype_digit($orderIdSearch)) {
                    $q->orWhere('order_id', $orderIdSearch);
                }

                $q->orWhereHas(
                    'payments',
                    function ($paymentQuery) use ($search) {

                        $paymentQuery->where(
                            'transaction_id',
                            'like',
                            '%'.$search.'%'
                        )
                        ->orWhere(
                            'gateway_bill_id',
                            'like',
                            '%'.$search.'%'
                        );
                    }
                );
            });
        }

        if (
            in_array(
                $status,
                [
                    'all',
                    'refunds',
                    'refund_pending'
                ],
                true
            )
        ) {

            $query->withMax(
                [
                    'refunds as pending_refund_requested_at' =>
                        function ($refund) {

                            $refund->where(
                                'tbl_refund.status',
                                'requested'
                            );

                        }
                ],
                'tbl_refund.created_at'
            );

            $query->orderByDesc(
                'pending_refund_requested_at'
            );
        }

        $orders = $query
            ->orderByDesc('created_at')
            ->orderByDesc('order_id')
            ->paginate(15)
            ->withQueryString();
        
        $reviewOrderIds = OrderPaymentService::reviewOrderIds()
            ->whereIn(
                'tbl_order.order_id',
                $orders->pluck('order_id')
            )
            ->pluck('tbl_order.order_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $customers = tbl_user::whereIn('user_id', $orders->pluck('user_id')->unique())
            ->get(['user_id', 'name', 'email', 'phone_number'])
            ->keyBy('user_id');

        foreach($orders as $order) {
            $customer = $customers->get($order->user_id);

            $order->requires_fulfilment_review = in_array(
                (int) $order->order_id,
                $reviewOrderIds,
                true
            );

            $order->customer_name = $customer->name ?? 'Unknown Customer';
            $order->customer_email = $customer->email ?? null;
            $order->customer_phone = $customer->phone_number ?? null;

            $items = is_array($order->order_items)
                ? $order->order_items
                : json_decode($order->order_items ?? '[]', true);

            $order->display_items = is_array($items)
                ? array_values(array_filter($items, 'is_array'))
                : [];
        }

        return view('staff.homePage.homePage', [
            'staffSession' => session()->get('LoggedStaff'),
            'orders' => $orders,
            'counts' => $counts,
            'current_status' => $status,
            'search' => $search,
            'paymentMethods' => $paymentMethods,
            'paymentStatuses' => $paymentStatuses,
            'currentPaymentMethod' => $paymentMethod,
            'currentPaymentStatus' => $paymentStatus,
            'paymentStats' => OrderPaymentService::statistics(),
        ]);
    }

    private function customerHomePage(){
        $userSession = session()->get('LoggedCustomer');

        $page = tbl_website_page::where('page_name', 'Customer Home Page')->first();

        $sections = collect();
        $products = collect();
        $categories = collect();

        if($page) {
            $sections = tbl_page_section::where('page_id', $page->page_id)
                ->where('is_active', true)
                ->orderBy('order')
                ->orderBy('section_id')
                ->get();
        } else {
            $products = tbl_product::where('status', 'active')
                ->orderByDesc('created_at')
                ->limit(8)
                ->get();

            $categories = tbl_category::where('status', 'active')
                ->orderBy('name')
                ->limit(8)
                ->get();
        }

        return view('customer.homePage.homePage', [
            'userSession' => $userSession,
            'page' => $page,
            'sections' => $sections,
            'products' => $products,
            'categories' => $categories
        ]);
    }
}
