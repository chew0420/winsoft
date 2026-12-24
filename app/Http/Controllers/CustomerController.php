<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\tbl_product;
use App\Models\tbl_category;
use App\Models\tbl_user;
use App\Models\tbl_service_request;
use App\Models\tbl_cart;
use App\Models\tbl_order;
use App\Models\tbl_contact_message;
use App\Models\tbl_store;
use App\Models\tbl_payment;
use App\Services\BillplzService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    //
    public function shop(Request $request){
        if(!session()->has('LoggedCustomer')) {
            return redirect('/shop');
        }

        $customer = tbl_user::where('email', session()->get('LoggedCustomer'))
            ->where('role', 'customer')
            ->first();

        if(!$customer) {
            return redirect('/login');
        }

        $validated = $request->validate([
            'search' => 'nullable|string|max:200',
            'category' => 'nullable|string|max:100',
            'sort' => 'nullable|in:latest,price_asc,price_desc,name_asc,name_desc',
            'min_price' => 'nullable|numeric|min:0',
            'max_price' => 'nullable|numeric|min:0',
            'in_stock' => 'nullable|in:1'
        ]);

        $search = trim($validated['search'] ?? '');
        $selected_category = $validated['category'] ?? null;
        $sort = $validated['sort'] ?? 'latest';
        $minPrice = $validated['min_price'] ?? null;
        $maxPrice = $validated['max_price'] ?? null;
        $inStock = ($validated['in_stock'] ?? null) == '1';

        if($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
            return redirect('/customer/shop')->with('error', 'Maximum price must be greater than or equal to minimum price.');
        }

        $categories = tbl_category::where('status', 'active')->orderBy('name')->get();

        $query = tbl_product::with('category')->where('status', 'active');

        if($selected_category !== null && $selected_category !== '') {
            $category = $categories->firstWhere('name', $selected_category);

            if(!$category) {
                return redirect('/customer/shop')->with('error', 'This category is no longer available.');
            }

            $query->where('category_id', $category->category_id);
        }

        if($search !== '') {
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%');
            });
        }

        if($minPrice !== null) {
            $query->where('price', '>=', $minPrice);
        }

        if($maxPrice !== null) {
            $query->where('price', '<=', $maxPrice);
        }

        if($inStock) {
            $query->where('stock_quantity', '>', 0);
        }

        switch($sort) {
            case 'price_asc':
                $query->orderBy('price', 'asc');
                break;

            case 'price_desc':
                $query->orderBy('price', 'desc');
                break;

            case 'name_asc':
                $query->orderBy('name', 'asc');
                break;

            case 'name_desc':
                $query->orderBy('name', 'desc');
                break;

            default:
                $query->orderByDesc('created_at');
                break;
        }

        $products = $query->orderByDesc('product_id')
            ->paginate(12)
            ->withQueryString();

        return view('customer.shopPage.shopPage', [
            'customer' => $customer,
            'products' => $products,
            'categories' => $categories,
            'selected_category' => $selected_category,
            'search' => $search,
            'sort' => $sort,
            'minPrice' => $minPrice,
            'maxPrice' => $maxPrice,
            'inStock' => $inStock
        ]);
    }

    public function bookService(){
        if(!session()->has('LoggedCustomer')) {
            return redirect('/login');
        }

        $customer = tbl_user::where('user_id', session('LoggedUserId'))
            ->where('email', session('LoggedCustomer'))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->first();

        if(!$customer) {
            return redirect('/login');
        }

        $stores = tbl_store::bookable()
            ->orderBy('display_order')
            ->orderBy('store_id')
            ->get();

        return view('customer.servicePage.servicePage', [
            'customer' => $customer,
            'stores' => $stores,
            'showPopup' => session()->has('service_request_id'),
            'requestId' => session('service_request_id', '')
        ]);
    }

    public function storeService(Request $request){
        if(!session()->has('LoggedCustomer')) {
            return redirect('/login');
        }

        $customer = tbl_user::where('user_id', session('LoggedUserId'))
            ->where('email', session('LoggedCustomer'))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->first();

        if(!$customer) {
            return redirect('/login');
        }

        $today = now('Asia/Kuala_Lumpur')->format('Y-m-d');

        $validated = $request->validate([
            'service_type' => 'required|string|max:50',
            'service_option' => 'required|in:walk-in,door-to-door',
            'device_type' => 'required|string|max:50',
            'device_brand' => 'required|string|max:50',
            'device_model' => 'nullable|string|max:100',
            'problem_description' => 'required|string|max:2000',
            'store_id' => 'exclude_unless:service_option,walk-in|required|integer|exists:tbl_store,store_id',
            'address' => 'exclude_unless:service_option,door-to-door|required|string|max:500',
            'preferred_date' => 'required|date_format:Y-m-d|after_or_equal:'.$today,
            'preferred_time' => ['required', 'date_format:H:i', 'regex:/^(?:[01][0-9]|2[0-3]):(?:00|30)$/']
        ]);

        $store = null;

        $appointment = \Carbon\Carbon::createFromFormat(
            'Y-m-d H:i',
            $validated['preferred_date'].' '.$validated['preferred_time'],
            'Asia/Kuala_Lumpur'
        );

        if($appointment->lessThanOrEqualTo(now('Asia/Kuala_Lumpur'))) {
            return redirect()->back()->withInput()->withErrors([
                'preferred_time' => 'Please select a future appointment time.'
            ]);
        }

        return \Illuminate\Support\Facades\DB::transaction(function() use ($validated, $customer, $appointment) {
            $store = null;

            if($validated['service_option'] === 'walk-in') {
                $store = tbl_store::bookable()
                    ->where('store_id', $validated['store_id'])
                    ->lockForUpdate()
                    ->first();

                if(!$store) {
                    return redirect()->back()->withInput()->withErrors([
                        'store_id' => 'This store is no longer available for service booking.'
                    ]);
                }

                $operatingDays = array_map('intval', $store->operating_days ?? []);

                if(!in_array($appointment->dayOfWeekIso, $operatingDays, true)) {
                    return redirect()->back()->withInput()->withErrors([
                        'preferred_date' => 'The selected store is closed on this day.'
                    ]);
                }

                $openingTime = substr($store->opening_time, 0, 5);
                $closingTime = substr($store->closing_time, 0, 5);
                $preferredTime = $validated['preferred_time'];

                if($preferredTime < $openingTime || $preferredTime >= $closingTime) {
                    return redirect()->back()->withInput()->withErrors([
                        'preferred_time' => 'Please select a time within the store business hours: '.$store->business_hours
                    ]);
                }
            }

            $service = new tbl_service_request();
            $service->customer_id = $customer->user_id;
            $service->service_type = $validated['service_type'];
            $service->service_option = $validated['service_option'];
            $service->device_type = $validated['device_type'];
            $service->device_brand = $validated['device_brand'];
            $service->device_model = $validated['device_model'] ?? null;
            $service->problem_description = $validated['problem_description'];
            $service->preferred_date = $validated['preferred_date'];
            $service->preferred_time = $validated['preferred_time'];
            $service->status = 'pending';

            if($store) {
                $service->store_id = $store->store_id;
                $service->service_location = $store->store_name;
                $service->address = null;
            } else {
                $service->store_id = null;
                $service->service_location = null;
                $service->address = $validated['address'];
            }

            $service->save();

            return redirect('/customer/service')->with('service_request_id', $service->request_id);
        });
    }

    public function serviceRequests(Request $request){
        if(!session()->has('LoggedCustomer')) {
            return redirect('/login');
        }

        $customer = tbl_user::where('user_id', session('LoggedUserId'))
            ->where('email', session('LoggedCustomer'))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->first();

        if(!$customer) {
            return redirect('/login');
        }

        $status = $request->query('status', 'all');

        $allowedStatuses = [
            'all',
            'pending',
            'confirmed',
            'in-progress',
            'completed',
            'cancelled'
        ];

        if(!in_array($status, $allowedStatuses, true)) {
            $status = 'all';
        }

        $query = tbl_service_request::where('customer_id', $customer->user_id)->with('technician');

        if($status !== 'all') {
            $query->where('status', $status);
        }

        $serviceRequests = $query->orderBy('created_at', 'desc')->paginate(8);

        $counts = [
            'pending' => tbl_service_request::where('customer_id', $customer->user_id)->where('status', 'pending')->count(),
            'confirmed' => tbl_service_request::where('customer_id', $customer->user_id)->where('status', 'confirmed')->count(),
            'in-progress' => tbl_service_request::where('customer_id', $customer->user_id)->where('status', 'in-progress')->count(),
            'completed' => tbl_service_request::where('customer_id', $customer->user_id)->where('status', 'completed')->count(),
            'cancelled' => tbl_service_request::where('customer_id', $customer->user_id)->where('status', 'cancelled')->count()
        ];

        return view('customer.serviceRequestPage.serviceRequestPage', [
            'customer' => $customer,
            'serviceRequests' => $serviceRequests,
            'current_status' => $status,
            'counts' => $counts
        ]);
    }

    public function cancelServiceRequest($id){
        if(!session()->has('LoggedCustomer')) {
            return redirect('/login');
        }

        $customer = tbl_user::where('user_id', session('LoggedUserId'))
            ->where('email', session('LoggedCustomer'))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->first();

        if(!$customer) {
            return redirect('/login');
        }

        $updated = tbl_service_request::where('request_id', $id)
            ->where('customer_id', $customer->user_id)
            ->where('status', 'pending')
            ->update([
                'status' => 'cancelled',
                'technician_id' => null
            ]);

        if(!$updated) {
            return redirect()->back()->with(
                'error',
                'This service request cannot be cancelled.'
            );
        }

        return redirect()->back()->with(
            'success',
            'Service request cancelled successfully.'
        );
    }

    public function contactUs(){
        if(!session()->has('LoggedCustomer')) {
            return redirect('/login');
        }

        $customer = tbl_user::where('email', session()->get('LoggedCustomer'))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->first();

        if(!$customer) {
            return redirect('/login');
        }

        return view('customer.contactUsPage.contactUsPage', ['customer' => $customer]);
    }

    public function storeContactMessage(Request $request){
        if(!session()->has('LoggedCustomer')) {
            return redirect('/login');
        }

        $customer = tbl_user::where('email', session()->get('LoggedCustomer'))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->first();

        if(!$customer) {
            return redirect('/login');
        }

        $validated = $request->validate([
            'phone' => 'nullable|string|max:20',
            'subject' => 'required|in:General Inquiry,Product Question,Order Inquiry,Service Booking,Technical Support,Feedback,Others',
            'message' => 'required|string|min:10|max:2000'
        ]);

        $contact = new tbl_contact_message();
        $contact->customer_id = $customer->user_id;
        $contact->name = $customer->name;
        $contact->email = $customer->email;
        $contact->phone = $validated['phone'] ?? null;
        $contact->subject = $validated['subject'];
        $contact->message = $validated['message'];
        $contact->status = 'unread';
        $contact->save();

        return redirect('/customer/contactUs')
            ->with('contact_success', true)
            ->with('message_id', $contact->message_id);
    }

    public function storeLocation(){
        $stores = tbl_store::active()
            ->orderBy('display_order')
            ->orderBy('store_id')
            ->get();

        return view('customer.storeLocationPage.storeLocationPage', [
            'stores' => $stores
        ]);
    }

    public function productDetail($id){
        if(!session()->has('LoggedCustomer')) {
            return redirect('/product/'.$id);
        }

        $customer = tbl_user::where('email', session()->get('LoggedCustomer'))
            ->where('role', 'customer')
            ->first();

        if(!$customer) {
            return redirect('/login');
        }

        $product = tbl_product::with('category')
            ->where('product_id', $id)
            ->where('status', 'active')
            ->first();

        if(!$product) {
            return redirect('/customer/shop')->with('error', 'This product is no longer available.');
        }

        $relatedProducts = tbl_product::with('category')
            ->where('status', 'active')
            ->where('category_id', $product->category_id)
            ->where('product_id', '!=', $product->product_id)
            ->orderByRaw('CASE WHEN stock_quantity > 0 THEN 0 ELSE 1 END')
            ->orderByDesc('created_at')
            ->limit(4)
            ->get();

        return view('customer.productDetailPage.productDetailPage', [
            'customer' => $customer,
            'product' => $product,
            'relatedProducts' => $relatedProducts
        ]);
    }

    public function addToCart(Request $request)
    {
        $customerId = session('LoggedUserId');

        if (!is_int($customerId) || $customerId <= 0) {
            return redirect('/login')->with(
                'error',
                'Please login to add items to cart.'
            );
        }

        $validated = $request->validate([
            'product_id' => 'required|integer|min:1',
            'quantity' => 'required|integer|min:1|max:2147483647',
        ]);

        $product = tbl_product::where(
            'product_id',
            $validated['product_id']
        )
            ->where('status', 'active')
            ->first();

        if (!$product) {
            return redirect()->back()->with(
                'error',
                'This product is no longer available.'
            );
        }

        $cartItem = tbl_cart::where('user_id', $customerId)
            ->where('product_id', $product->product_id)
            ->first();

        $currentQuantity = $cartItem
            ? (int) $cartItem->quantity
            : 0;

        $requestedQuantity = (int) $validated['quantity'];

        $newQuantity = $currentQuantity + $requestedQuantity;

        // Check the total cart quantity, not only the new quantity.
        if ($newQuantity > $product->stock_quantity) {
            return redirect()->back()->with(
                'error',
                'Total cart quantity exceeds available stock.'
            );
        }

        if ($cartItem) {

            $cartItem->quantity = $newQuantity;
            $cartItem->save();

        } else {

            $cart = new tbl_cart();

            $cart->user_id = $customerId;
            $cart->product_id = $product->product_id;
            $cart->quantity = $requestedQuantity;

            $cart->save();
        }

        return redirect()->back()->with(
            'success',
            'Product added to cart!'
        );
    }

    public function viewCart(){
        if(!session()->has('LoggedCustomer')) {
            return redirect('/login');
        }

        $customerEmail = session()->get('LoggedCustomer');
        $customer = tbl_user::where('email', $customerEmail)->first();

        $cartItems = tbl_cart::where('user_id', $customer->user_id)->with('product')->get();

        $subtotal = 0;
        foreach($cartItems as $item) {
            $subtotal += $item->product->price * $item->quantity;
        }

        $shipping = 10.00;
        $total = $subtotal + $shipping;

        return view('customer.cartPage.cartPage', [
            'cartItems' => $cartItems,
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'total' => $total
        ]);
    }

    public function updateCart(Request $request)
    {
        $customerId = session('LoggedUserId');

        if (!is_int($customerId) || $customerId <= 0) {
            return response()->json([
                'success' => false,
                'error' => 'Please log in again.'
            ], 401);
        }

        $validated = $request->validate([
            'cart_id' => 'required|integer|min:1',
            'quantity' => 'required|integer|min:1|max:2147483647',
        ]);

        // Only retrieve cart items owned by the current customer.
        $cart = tbl_cart::where('cart_id', $validated['cart_id'])
            ->where('user_id', $customerId)
            ->with('product')
            ->first();

        if (!$cart) {
            return response()->json([
                'success' => false,
                'error' => 'Cart item not found.'
            ], 404);
        }

        $product = $cart->product;

        if (!$product || $product->status !== 'active') {
            return response()->json([
                'success' => false,
                'error' => 'This product is no longer available.'
            ], 422);
        }

        $quantity = (int) $validated['quantity'];

        if ($quantity > $product->stock_quantity) {
            return response()->json([
                'success' => false,
                'error' => 'Requested quantity exceeds available stock.'
            ], 422);
        }

        $cart->quantity = $quantity;
        $cart->save();

        $subtotal = $product->price * $cart->quantity;

        return response()->json([
            'success' => true,
            'subtotal' => number_format($subtotal, 2)
        ]);
    }

    public function removeFromCart($id){
        if(!session()->has('LoggedCustomer')) {
            return redirect('/login');
        }

        $customer = tbl_user::where('email', session('LoggedCustomer'))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->first();

        if(!$customer) {
            return redirect('/login');
        }

        $deleted = tbl_cart::where('cart_id', $id)
            ->where('user_id', $customer->user_id)
            ->delete();

        if(!$deleted) {
            abort(404, 'Cart item not found.');
        }

        return redirect('/customer/cart')->with('success', 'Item removed from cart');
    }

    public function checkout(Request $request){
        if (!session()->has('LoggedCustomer')) {
            return redirect('/login');
        }

        $customer = tbl_user::where('user_id', session('LoggedUserId'))
            ->where('email', session('LoggedCustomer'))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->first();

        if (!$customer) {
            return redirect('/login');
        }

        $validated = $request->validate([
            'selected_ids' => [
                'required',
                'string',
                'max:2000',
                'regex:/^[0-9]+(,[0-9]+)*$/'
            ],
        ]);

        $selectedIds = array_values(array_unique(
            explode(',', $validated['selected_ids'])
        ));

        $cartItems = tbl_cart::where(
            'user_id',
            $customer->user_id
        )
            ->whereIn('cart_id', $selectedIds)
            ->with('product')
            ->get();

        if (
            $cartItems->isEmpty() ||
            $cartItems->count() !== count($selectedIds)
        ) {
            return redirect('/customer/cart')->with(
                'error',
                'Invalid cart items selected.'
            );
        }

        $subtotal = 0;

        foreach ($cartItems as $item) {

            if (
                !$item->product ||
                $item->product->status !== 'active' ||
                $item->quantity < 1 ||
                $item->quantity > $item->product->stock_quantity
            ) {
                return redirect('/customer/cart')->with(
                    'error',
                    'One or more products are no longer available.'
                );
            }

            $subtotal += $item->product->price * $item->quantity;
        }

        $shipping = 10.00;
        $total = $subtotal + $shipping;

        $checkoutToken = (string) Str::uuid();

        session()->put('checkout_token', $checkoutToken);

        session()->put(
            'checkout_selected_ids',
            $selectedIds
        );

        session()->put(
            'checkout_total_sen',
            (int) round($total * 100)
        );

        return view('customer.checkoutPage.checkoutPage', [
            'cartItems' => $cartItems,
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'total' => $total,
            'selectedIds' => implode(',', $selectedIds),
            'checkoutToken' => $checkoutToken,
            'customer' => $customer
        ]);
    }

    
    public function placeOrder(Request $request,BillplzService $billplz){
        if (!session()->has('LoggedCustomer')) {
            return redirect('/login');
        }

        $customer = tbl_user::where('user_id', session('LoggedUserId'))
            ->where('email', session('LoggedCustomer'))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->first();

        if (!$customer) {
            return redirect('/login');
        }

        // Sandbox only during development
        if ($billplz->environment() !== 'sandbox') {
            abort(503, 'Live payment is not enabled.');
        }

        $validated = $request->validate([
            'selected_ids' => [
                'required',
                'string',
                'max:2000',
                'regex:/^[0-9]+(,[0-9]+)*$/'
            ],
            'payment_method' => 'required|in:fpx',
            'shipping_address' => 'required|string|max:1000',
            'checkout_token' => 'required|uuid',
        ]);

        $selectedIds = array_values(array_unique(
            explode(',', $validated['selected_ids'])
        ));

        $sessionIds = session(
            'checkout_selected_ids',
            []
        );

        sort($selectedIds);
        sort($sessionIds);

        if (
            $validated['checkout_token'] !== session('checkout_token') ||
            $selectedIds !== $sessionIds
        ) {
            return redirect('/customer/cart')->with(
                'error',
                'Checkout session has expired. Please try again.'
            );
        }

        try {
            $result = DB::transaction(function () use (
                $customer,
                $validated,
                $selectedIds,
                $billplz
            ) {
                // Serialize checkouts and revalidate customer identity
                $lockedCustomer = tbl_user::where('user_id', $customer->user_id)
                    ->where('email', $customer->email)
                    ->where('role', 'customer')
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->first();

                if (!$lockedCustomer) {
                    throw ValidationException::withMessages([
                        'checkout' => 'Your account is no longer available. Please log in again.'
                    ]);
                }

                // Prevent duplicate checkout
                $existingOrder = tbl_order::where(
                    'checkout_token',
                    $validated['checkout_token']
                )->first();

                if ($existingOrder) {
                    throw ValidationException::withMessages([
                        'checkout' => 'This checkout has already been submitted. Please check My Purchase.'
                    ]);
                }

                // Lock selected cart items
                $cartItems = tbl_cart::where(
                    'user_id',
                    $customer->user_id
                )
                    ->whereIn('cart_id', $selectedIds)
                    ->orderBy('cart_id')
                    ->lockForUpdate()
                    ->get();

                if (
                    $cartItems->isEmpty() ||
                    $cartItems->count() !== count($selectedIds)
                ) {
                    throw ValidationException::withMessages([
                        'cart' => 'Selected cart items are no longer available.'
                    ]);
                }

                // Lock products in a consistent order
                $products = tbl_product::whereIn(
                    'product_id',
                    $cartItems->pluck('product_id')->unique()
                )
                    ->orderBy('product_id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('product_id');

                $subtotalSen = 0;
                $orderData = [];

                foreach ($cartItems as $item) {

                    $product = $products->get(
                        $item->product_id
                    );

                    if (
                        !$product ||
                        $product->status !== 'active' ||
                        $item->quantity < 1 ||
                        $product->stock_quantity < $item->quantity
                    ) {
                        throw ValidationException::withMessages([
                            'stock' => 'Insufficient stock or unavailable product.'
                        ]);
                    }

                    $unitPriceSen = (int) round(
                        $product->price * 100
                    );

                    $itemTotalSen = $unitPriceSen * $item->quantity;

                    $subtotalSen += $itemTotalSen;

                    $orderData[] = [
                        'product_id' => $product->product_id,
                        'product_name' => $product->name,
                        'quantity' => $item->quantity,
                        'unit_price' => $unitPriceSen / 100,
                        'subtotal' => $itemTotalSen / 100,
                    ];

                    // Reserve stock
                    $product->stock_quantity -= $item->quantity;
                    $product->save();
                }

                // RM10 shipping fee
                $shippingSen = 1000;

                $totalSen = $subtotalSen + $shippingSen;

                if (
                    $totalSen !== (int) session('checkout_total_sen')
                ) {
                    throw ValidationException::withMessages([
                        'checkout' => 'The order price has changed. Please review your cart again.'
                    ]);
                }

                if ($totalSen <= 0 || $totalSen > 9999999999) {
                    throw ValidationException::withMessages([
                        'checkout' => 'Invalid order amount.'
                    ]);
                }

                // Create unpaid order
                $order = new tbl_order();

                $order->user_id = $customer->user_id;
                $order->order_date = now();
                $order->total_price = $totalSen / 100;
                $order->status = 'pending';
                $order->payment_status = 'unpaid';
                $order->payment_method = 'fpx';
                $order->shipping_address = $validated['shipping_address'];
                $order->order_items = json_encode(
                    $orderData,
                    JSON_THROW_ON_ERROR
                );

                $order->checkout_token = $validated['checkout_token'];
                $order->stock_reserved_at = now();

                $order->save();

                // Create pending payment
                $payment = new tbl_payment();

                $payment->order_id = $order->order_id;
                $payment->amount = $totalSen / 100;
                $payment->payment_method = 'fpx';
                $payment->payment_date = null;
                $payment->gateway = 'billplz';

                $payment->transaction_id = 'WS-' . Str::uuid();

                $payment->status = 'pending';
                $payment->gateway_status = 'creating';
                $payment->gateway_environment = $billplz->environment();

                $payment->expires_at = now()->addMinutes(
                    max(1, config('billplz.payment_expiry_minutes', 30))
                );

                $payment->save();

                // Move selected items from cart into order
                tbl_cart::where(
                    'user_id',
                    $customer->user_id
                )->whereIn('cart_id', $selectedIds)->delete();

                return [
                    'order' => $order,
                    'payment' => $payment,
                    'amount_sen' => $totalSen,
                ];
            }, 3);

        } catch (ValidationException $e) {

            return redirect('/customer/cart')
                ->withErrors($e->errors())
                ->with('error', $e->getMessage());

        } catch (\Throwable $e) {

            report($e);

            return redirect('/customer/cart')->with(
                'error',
                'Unable to create order. Please try again.'
            );
        }

        $order = $result['order'];
        $payment = $result['payment'];

        // The database transaction must finish before
        // contacting the external payment gateway.
        try {
            $bill = $billplz->createBill(
                $customer->name,
                $customer->email,
                $result['amount_sen'],
                'Winsoft Order #' . $order->order_id,
                config('billplz.callback_url'),
                config('billplz.redirect_url'),
                $payment->transaction_id
            );

            if (
                empty($bill['id']) ||
                empty($bill['url']) ||
                (int) ($bill['amount'] ?? 0) !== $result['amount_sen'] ||
                ($bill['paid'] ?? null) !== false
            ) {
                throw new \RuntimeException(
                    'Invalid Billplz response.'
                );
            }

            $urlParts = parse_url($bill['url']);

            if (
                ($urlParts['scheme'] ?? '') !== 'https' ||
                ($urlParts['host'] ?? '') !== 'www.billplz-sandbox.com'
            ) {
                throw new \RuntimeException(
                    'Invalid payment URL.'
                );
            }

            $payment->gateway_bill_id = $bill['id'];
            $payment->payment_url = $bill['url'];
            $payment->gateway_status = $bill['state'] ?? 'due';

            $payment->save();

            session()->forget([
                'checkout_token',
                'checkout_selected_ids',
                'checkout_total_sen'
            ]);

            return redirect()->away(
                $payment->payment_url
            );

        } catch (\Throwable $e) {

            report($e);

            $payment->gateway_status = 'creation_unknown';

            $payment->failure_reason =
                'Payment link creation could not be confirmed.';

            $payment->save();

            session()->forget([
                'checkout_token',
                'checkout_selected_ids',
                'checkout_total_sen'
            ]);

            return redirect('/customer/order')->with(
                'error',
                'Your order has been created, but the payment link is unavailable. Please do not submit another order.'
            );
        }
    }


    public function viewProfile(){
        if(!session()->has('LoggedCustomer')) {
            return redirect('/login');
        }

        $customerEmail = session()->get('LoggedCustomer');
        $customer = tbl_user::where('email', $customerEmail)->first();

        return view('customer.profilePage.profilePage', ['customer' => $customer]);
    }

    public function updateProfile(Request $request){
        if(!session()->has('LoggedCustomer')) {
            return redirect('/login');
        }

        $customerEmail = session()->get('LoggedCustomer');
        $customer = tbl_user::where('email', $customerEmail)->first();

        $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:tbl_user,email,' . $customer->user_id . ',user_id',
            'phone_number' => 'nullable|string|max:20',
            'address' => 'nullable|string'
        ], [
            'name.required' => 'Please enter your full name.',
            'name.max' => 'Full name must not exceed 100 characters.',
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email address is already registered. Please use a different email address.',
            'email.max' => 'Email address must not exceed 255 characters.',
            'phone_number.max' => 'Phone number must not exceed 20 characters.',
        ]);

        $isExist = tbl_user::where('email', $request->email)->where('user_id', '!=', $customer->user_id)->first();
        if($isExist != null){
            return redirect()->back()->with('error','Email Already Exist!');
        }else{
            $customer->name = $request->name;
            $customer->email = $request->email;
            $customer->phone_number = $request->phone_number;
            $customer->address = $request->address;
            $customer->save();

            if($request->email != $customerEmail) {
                session()->put('LoggedCustomer', $request->email); 
            }
            return redirect()->back()->with('success', 'Profile updated successfully!');
        }
    }

    public function order(Request $request){
        if(!session()->has('LoggedCustomer')) {
            return redirect('/login');
        }

        $customer = tbl_user::where('user_id', session('LoggedUserId'))
            ->where('email', session('LoggedCustomer'))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->first();

        if (!$customer) {
            return redirect('/login');
        }

        $status = $request->get('status', 'all');

        $query = tbl_order::where('user_id', $customer->user_id)->with(['payments', 'refunds']);
        
        switch($status){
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
                // all orders
                break;
        }

        $orders = $query->orderBy('created_at', 'desc')->paginate(10);

        $counts = [
            'to_pay' => tbl_order::where('user_id', $customer->user_id)->where('payment_status', 'unpaid')->count(),
            'to_ship' => tbl_order::where('user_id', $customer->user_id)->whereIn('status', ['pending', 'processing'])->count(),
            'to_receive' => tbl_order::where('user_id', $customer->user_id)->whereIn('status', ['shipped', 'delivered'])->count(),
            'completed' => tbl_order::where('user_id', $customer->user_id)->where('status', 'completed')->count(),
            'cancelled' => tbl_order::where('user_id', $customer->user_id)->where('status', 'cancelled')->count(),
        ];

        return view('customer.viewOrderPage.viewOrderPage', [
            'customer' => $customer,
            'orders' => $orders,
            'current_status' => $status,
            'counts' => $counts
        ]);
    }

    public function updateOrderStatus(Request $request){
        if(!session()->has('LoggedCustomer')) {
            return response()->json([
                'success' => false,
                'message' => 'Please log in again.'
            ], 401);
        }

        $validated = $request->validate([
            'order_id' => 'required|integer|min:1',
            'action' => 'required|in:received'
        ]);

        $customer = tbl_user::where('user_id', session('LoggedUserId'))
            ->where('email', session('LoggedCustomer'))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->first();

        if(!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer account not found.'
            ], 401);
        }

        $order = tbl_order::where('order_id', $validated['order_id'])
            ->where('user_id', $customer->user_id)
            ->first();

        if(!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found.'
            ], 404);
        }

        $updated = tbl_order::where('order_id', $order->order_id)
            ->where('user_id', $customer->user_id)
            ->whereIn('status', ['shipped', 'delivered'])
            ->update([
                'status' => 'completed'
            ]);

        if(!$updated) {
            return response()->json([
                'success' => false,
                'message' => 'This order cannot be marked as received.'
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Order completed successfully!'
        ]);
    }
}