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
use App\Services\OrderPaymentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Illuminate\Database\UniqueConstraintViolationException;

class CustomerController extends Controller
{
    private const MAX_CART_QUANTITY = 1000000;
    private const MAX_CHECKOUT_ITEMS = 100;
    private const MAX_ORDER_SEN = 9999999999;
    private const SHIPPING_SEN = 1000;
    private const CHECKOUT_LIFETIME_SECONDS = 1800;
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

        $bookingNow = now('Asia/Kuala_Lumpur');

        $today = $bookingNow->format('Y-m-d');

        $maxBookingDate = $bookingNow
            ->copy()
            ->addDays(365)
            ->format('Y-m-d');

        $validated = $request->validate([

            'service_type' => [
                'bail',
                'required',
                'string',
                'max:50',
                \Illuminate\Validation\Rule::in([
                    'Diagnosis & Repair',
                    'Hardware Repair / Upgrade',
                    'Software / System Support',
                    'Data Recovery',
                    'Network / Wi-Fi Support',
                    'Business IT Support',
                    'Other Technical Support'
                ])
            ],

            'service_option' => [
                'bail',
                'required',
                'string',
                'in:walk-in,door-to-door'
            ],

            'device_type' => [
                'bail',
                'required',
                'string',
                'max:50',
                \Illuminate\Validation\Rule::in([
                    'Desktop Computer',
                    'Laptop',
                    'Smartphone',
                    'Tablet',
                    'Printer',
                    'Monitor',
                    'Server',
                    'Network Device',
                    'Other Electronic Device'
                ])
            ],

            'device_brand' => [
                'bail',
                'required',
                'string',
                'max:50',
                \Illuminate\Validation\Rule::in([
                    'Apple',
                    'Acer',
                    'ASUS',
                    'Dell',
                    'HP',
                    'Lenovo',
                    'MSI',
                    'Samsung',
                    'Huawei',
                    'Others'
                ])
            ],

            'device_model' => [
                'bail',
                'nullable',
                'string',
                'max:100',
                'regex:/[^\s\p{Z}\p{C}]/u',
                'not_regex:/\x00/'
            ],

            'problem_description' => [
                'bail',
                'required',
                'string',
                'max:2000',
                'regex:/[^\s\p{Z}\p{C}]/u',
                'not_regex:/\x00/'
            ],

            'store_id' => [
                'exclude_unless:service_option,walk-in',
                'bail',
                'required',
                'integer',
                'min:1',
                'max:'.PHP_INT_MAX,
                'regex:/\A[1-9][0-9]*\z/',
                'exists:tbl_store,store_id'
            ],

            'address' => [
                'exclude_unless:service_option,door-to-door',
                'bail',
                'required',
                'string',
                'max:500',
                'regex:/[^\s\p{Z}\p{C}]/u',
                'not_regex:/\x00/'
            ],

            'preferred_date' => [
                'bail',
                'required',
                'string',
                'date_format:Y-m-d',
                'after_or_equal:'.$today,
                'before_or_equal:'.$maxBookingDate
            ],

            'preferred_time' => [
                'bail',
                'required',
                'string',
                'date_format:H:i',
                'regex:/\A(?:[01][0-9]|2[0-3]):(?:00|30)\z/'
            ]

        ]);

        $store = null;

        $appointment = \Carbon\Carbon::createFromFormat(
            '!Y-m-d H:i',
            $validated['preferred_date'].' '.$validated['preferred_time'],
            'Asia/Kuala_Lumpur'
        );

        if($appointment->lessThanOrEqualTo(now('Asia/Kuala_Lumpur'))) {
            return redirect()->back()->withInput()->withErrors([
                'preferred_time' => 'Please select a future appointment time.'
            ]);
        }

        $lockedCustomer = tbl_user::where(
            'user_id',
            $customer->user_id
        )
            ->where('email', session('LoggedCustomer'))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->lockForUpdate()
            ->first();

        abort_unless($lockedCustomer, 403);

        if (
            $appointment->lessThanOrEqualTo(
                now('Asia/Kuala_Lumpur')
            )
        ) {

            throw ValidationException::withMessages([
                'preferred_time' =>
                    'Please select a future appointment time.'
            ]);

        }

        return \Illuminate\Support\Facades\DB::transaction(function() use ($validated, $customer, $appointment) {
            $lockedCustomer = tbl_user::where(
                'user_id',
                $customer->user_id
            )
                ->where('email', session('LoggedCustomer'))
                ->where('role', 'customer')
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            abort_unless($lockedCustomer, 403);
            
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

            $duplicateRequest = tbl_service_request::where(
                'customer_id',
                $lockedCustomer->user_id
            )
                ->where('service_type', $validated['service_type'])
                ->where('service_option', $validated['service_option'])
                ->where('device_type', $validated['device_type'])
                ->where('device_brand', $validated['device_brand'])
                ->where('device_model', $validated['device_model'] ?? null)
                ->where('problem_description', $validated['problem_description'])
                ->where('preferred_date', $validated['preferred_date'])
                ->where('preferred_time', $validated['preferred_time'])
                ->where('store_id', $store?->store_id)
                ->where(
                    'address',
                    $store ? null : $validated['address']
                )
                ->whereIn('status', [
                    'pending',
                    'confirmed',
                    'in-progress'
                ])
                ->where('created_at', '>=', now()->subMinute())
                ->lockForUpdate()
                ->first(['request_id']);

            if ($duplicateRequest) {

                throw ValidationException::withMessages([
                    'booking' =>
                        'An identical service request has just been submitted. Please check My Service Requests before submitting again.'
                ]);

            }

            $service = new tbl_service_request();
            $service->customer_id = $lockedCustomer->user_id;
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
            'to_pay',
            'to_ship',
            'to_receive',
            'payment_review',
            'on_hold',
            'completed',
            'cancelled'
        ];

        if (
            !is_string($status) ||
            !in_array($status, $allowedStatuses, true)
        ) {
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
        abort_unless(
            filter_var(
                $id,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1
                    ]
                ]
            ) !== false,
            404
        );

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

    private function lockCartCustomer(int $customerId)
    {
        return tbl_user::where('user_id', $customerId)
            ->where('email', session('LoggedCustomer'))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->lockForUpdate()
            ->first();
    }

    public function addToCart(Request $request)
    {
        $customerId = session('LoggedUserId');

        if(!is_int($customerId) || $customerId <= 0) {

            return redirect('/login')->with(
                'error',
                'Please login to add items to cart.'
            );

        }

        $validated = $request->validate([

            'product_id' => [
                'bail',
                'required',
                'integer',
                'min:1'
            ],

            'quantity' => [
                'bail',
                'required',
                'integer',
                'min:1',
                'max:'.self::MAX_CART_QUANTITY
            ]

        ]);

        return DB::transaction(function() use (
            $customerId,
            $validated
        ) {

            $customer = $this->lockCartCustomer(
                $customerId
            );

            if(!$customer) {
                return redirect('/login');
            }

            $cartItem = tbl_cart::where(
                    'user_id',
                    $customer->user_id
                )
                ->where(
                    'product_id',
                    $validated['product_id']
                )
                ->lockForUpdate()
                ->first();

            $product = tbl_product::where(
                    'product_id',
                    $validated['product_id']
                )
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if(!$product) {

                return back()->with(
                    'error',
                    'This product is no longer available.'
                );

            }

            $currentQuantity = $cartItem
                ? (int) $cartItem->quantity
                : 0;

            $requestedQuantity =
                (int) $validated['quantity'];

            $newQuantity =
                $currentQuantity + $requestedQuantity;

            if(
                $currentQuantity < 0 ||
                ($cartItem && $currentQuantity < 1) ||
                $newQuantity > self::MAX_CART_QUANTITY ||
                $newQuantity > $product->stock_quantity
            ) {

                return back()->with(
                    'error',
                    'Total cart quantity exceeds available stock or the allowed limit.'
                );

            }

            if(!$cartItem) {

                $cartItem = new tbl_cart();

                $cartItem->user_id =
                    $customer->user_id;

                $cartItem->product_id =
                    $product->product_id;

            }

            $cartItem->quantity = $newQuantity;

            $cartItem->save();

            return back()->with(
                'success',
                'Product added to cart!'
            );

        }, 3);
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

        if(!is_int($customerId) || $customerId <= 0) {

            return response()->json([
                'success' => false,
                'error' => 'Please log in again.'
            ], 401);

        }

        $validated = $request->validate([

            'cart_id' => [
                'bail',
                'required',
                'integer',
                'min:1'
            ],

            'quantity' => [
                'bail',
                'required',
                'integer',
                'min:1',
                'max:'.self::MAX_CART_QUANTITY
            ]

        ]);

        return DB::transaction(function() use (
            $customerId,
            $validated
        ) {

            $customer = $this->lockCartCustomer(
                $customerId
            );

            if(!$customer) {

                return response()->json([
                    'success' => false,
                    'error' => 'Please log in again.'
                ], 401);

            }

            $cart = tbl_cart::where(
                    'cart_id',
                    $validated['cart_id']
                )
                ->where(
                    'user_id',
                    $customer->user_id
                )
                ->lockForUpdate()
                ->first();

            if(!$cart) {

                return response()->json([
                    'success' => false,
                    'error' => 'Cart item not found.'
                ], 404);

            }

            $product = tbl_product::where(
                    'product_id',
                    $cart->product_id
                )
                ->lockForUpdate()
                ->first();

            if(!$product || $product->status !== 'active') {

                return response()->json([
                    'success' => false,
                    'error' => 'This product is no longer available.'
                ], 422);

            }

            $quantity = (int) $validated['quantity'];

            if($quantity > $product->stock_quantity) {

                return response()->json([
                    'success' => false,
                    'error' => 'Requested quantity exceeds available stock.'
                ], 422);

            }

            $cart->quantity = $quantity;

            $cart->save();

            $subtotal =
                $product->price * $cart->quantity;

            return response()->json([
                'success' => true,
                'subtotal' => number_format(
                    $subtotal,
                    2
                )
            ]);

        }, 3);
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

    public function checkout(Request $request)
    {
        if (!session()->has('LoggedCustomer')) {
            return redirect('/login');
        }

        $customer = tbl_user::where(
                'user_id',
                session('LoggedUserId')
            )
            ->where('email', session('LoggedCustomer'))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->first();

        if (!$customer) {
            return redirect('/login');
        }

        $request->validate([
            'action' => 'nullable|in:cart,buy'
        ]);

        $isBuyNow = $request->input('action') === 'buy';

        $checkoutSource = $isBuyNow
            ? 'buy_now'
            : 'cart';

        $buyNowData = null;

        if ($isBuyNow) {

            $validated = $request->validate([
                'product_id' => [
                    'bail',
                    'required',
                    'integer',
                    'min:1'
                ],

                'quantity' => [
                    'bail',
                    'required',
                    'integer',
                    'min:1',
                    'max:'.self::MAX_CART_QUANTITY
                ]
            ]);

            $product = tbl_product::where(
                    'product_id',
                    $validated['product_id']
                )
                ->where('status', 'active')
                ->first();

            if (!$product) {
                return back()->with(
                    'error',
                    'This product is no longer available.'
                );
            }

            $quantity = (int) $validated['quantity'];

            if ($quantity > $product->stock_quantity) {
                return back()->with(
                    'error',
                    'Requested quantity exceeds available stock.'
                );
            }

            $buyNowData = [
                'product_id' => (int) $product->product_id,
                'quantity' => $quantity
            ];

            $selectedIds = [
                (string) $product->product_id
            ];

            $cartItems = $this->buildBuyNowItems(
                (int) $product->product_id,
                $quantity,
                $product
            );

        } else {

            $validated = $request->validate([
                'selected_ids' => [
                    'bail',
                    'required',
                    'string',
                    'max:2000',
                    'regex:/\A[1-9][0-9]*(?:,[1-9][0-9]*)*\z/'
                ]
            ]);

            $selectedIds = $this->parseCheckoutIds(
                $validated['selected_ids']
            );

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
        }

        $returnUrl = $isBuyNow
            ? '/customer/product/'.$buyNowData['product_id']
            : '/customer/cart';

        try {

            $amounts = $this->buildCheckoutTotals(
                $cartItems
            );

        } catch (ValidationException $e) {

            return redirect($returnUrl)
                ->withErrors($e->errors())
                ->with('error', $e->getMessage());

        }

        $subtotal = $amounts['subtotal_sen'] / 100;
        $shipping = $amounts['shipping_sen'] / 100;
        $total = $amounts['total_sen'] / 100;

        $checkoutToken = (string) Str::uuid();

        session()->put([
            'checkout_token' => $checkoutToken,

            'checkout_source' => $checkoutSource,

            'checkout_buy_now' => $buyNowData,

            'checkout_customer_id' =>
                (int) $customer->user_id,

            'checkout_selected_ids' => $selectedIds,

            'checkout_total_sen' => $amounts['total_sen'],

            'checkout_snapshot' => $amounts['snapshot'],

            'checkout_expires_at' =>
                now()->timestamp +
                self::CHECKOUT_LIFETIME_SECONDS
        ]);

        return view(
            'customer.checkoutPage.checkoutPage',
            [
                'cartItems' => $cartItems,
                'subtotal' => $subtotal,
                'shipping' => $shipping,
                'total' => $total,
                'selectedIds' => implode(',', $selectedIds),
                'checkoutToken' => $checkoutToken,
                'customer' => $customer,
                'isBuyNow' => $isBuyNow,
                'returnUrl' => $returnUrl
            ]
        );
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
                'bail',
                'required',
                'string',
                'max:2000',
                'regex:/\A[1-9][0-9]*(?:,[1-9][0-9]*)*\z/'
            ],

            'payment_method' => [
                'bail',
                'required',
                'string',
                'in:fpx'
            ],

            'shipping_address' => [
                'bail',
                'required',
                'string',
                'max:1000'
            ],

            'checkout_token' => [
                'bail',
                'required',
                'string',
                'uuid'
            ]

        ]);

        $selectedIds = $this->parseCheckoutIds(
            $validated['selected_ids']
        );

        $checkoutSource = session('checkout_source');

        $checkoutBuyNow = session('checkout_buy_now');

        if (
            !in_array(
                $checkoutSource,
                ['cart', 'buy_now'],
                true
            ) ||
            session('checkout_customer_id') !==
                (int) $customer->user_id
        ) {
            return redirect('/customer/cart')->with(
                'error',
                'Invalid checkout session. Please try again.'
            );
        }

        $isBuyNow = $checkoutSource === 'buy_now';

        if ($isBuyNow) {

            if (
                !is_array($checkoutBuyNow) ||
                !is_int($checkoutBuyNow['product_id'] ?? null) ||
                !is_int($checkoutBuyNow['quantity'] ?? null) ||
                $checkoutBuyNow['product_id'] < 1 ||
                $checkoutBuyNow['quantity'] < 1 ||
                $checkoutBuyNow['quantity'] > self::MAX_CART_QUANTITY ||
                $selectedIds !== [
                    (string) $checkoutBuyNow['product_id']
                ]
            ) {
                return redirect('/customer/cart')->with(
                    'error',
                    'Invalid Buy Now session.'
                );
            }
        }

        $sessionIds = session(
            'checkout_selected_ids',
            []
        );

        $checkoutSnapshot = session(
            'checkout_snapshot'
        );

        $checkoutTotalSen = session(
            'checkout_total_sen'
        );

        $checkoutExpiresAt = session(
            'checkout_expires_at'
        );

        if(
            $validated['checkout_token'] !==
                session('checkout_token') ||

            !is_array($sessionIds) ||

            $selectedIds !== $sessionIds ||

            !is_array($checkoutSnapshot) ||

            !is_int($checkoutTotalSen) ||

            !is_int($checkoutExpiresAt) ||

            now()->timestamp >= $checkoutExpiresAt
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
                $billplz,
                $checkoutSnapshot,
                $checkoutTotalSen,
                $checkoutExpiresAt,
                $isBuyNow,
                $checkoutBuyNow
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

                if(now()->timestamp >= $checkoutExpiresAt) {

                    throw ValidationException::withMessages([
                        'checkout' =>
                            'Checkout session has expired.'
                    ]);

                }

                $shippingAddress = trim(
                    (string) $lockedCustomer->address
                );

                if(
                    $shippingAddress === '' ||

                    $shippingAddress !==
                        trim($validated['shipping_address'])
                ) {

                    throw ValidationException::withMessages([
                        'shipping_address' =>
                            'Your shipping address has changed. Please review your profile and checkout again.'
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

                // Load items from the appropriate checkout source
                if ($isBuyNow) {

                    $cartItems = $this->buildBuyNowItems(
                        $checkoutBuyNow['product_id'],
                        $checkoutBuyNow['quantity']
                    );

                } else {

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
                            'cart' =>
                                'Selected cart items are no longer available.'
                        ]);
                    }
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

                $amounts = $this->buildCheckoutTotals(
                    $cartItems,
                    $products
                );

                $totalSen = $amounts['total_sen'];

                $orderData = $amounts['order_data'];

                if(

                    $amounts['snapshot'] !==
                        $checkoutSnapshot ||

                    $totalSen !== $checkoutTotalSen

                ) {

                    throw ValidationException::withMessages([
                        'checkout' =>
                            'Your cart has changed. Please review your cart and checkout again.'
                    ]);

                }

                // Reserve inventory only after all checks pass.
                foreach($cartItems as $item) {

                    $product = $products->get(
                        $item->product_id
                    );

                    $product->stock_quantity -=
                        (int) $item->quantity;

                    $product->save();

                }

                // Create unpaid order
                $order = new tbl_order();

                $order->user_id = $customer->user_id;
                $order->order_date = now();
                $order->total_price = $totalSen / 100;
                $order->status = 'pending';
                $order->payment_status = 'unpaid';
                $order->payment_method = 'fpx';
                $order->shipping_address = $shippingAddress;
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

                // Remove items only for normal cart checkout
                if (!$isBuyNow) {

                    tbl_cart::where(
                        'user_id',
                        $customer->user_id
                    )->whereIn('cart_id', $selectedIds)->delete();

                }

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
                'checkout_total_sen',
                'checkout_snapshot',
                'checkout_expires_at',
                'checkout_source',
                'checkout_buy_now',
                'checkout_customer_id'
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
                'checkout_total_sen',
                'checkout_snapshot',
                'checkout_expires_at'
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

        $customer = tbl_user::where(
                'user_id',
                session('LoggedUserId')
            )
            ->where('email', session('LoggedCustomer'))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->first();

        if(!$customer) {
            return redirect('/login');
        }

        return view(
            'customer.profilePage.profilePage',
            [
                'customer' => $customer
            ]
        );
    }

    public function updateProfile(Request $request){

        if(!session()->has('LoggedCustomer')) {
            return redirect('/login');
        }

        $customer = tbl_user::where(
                'user_id',
                session('LoggedUserId')
            )
            ->where('email', session('LoggedCustomer'))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->first();

        if(!$customer) {
            return redirect('/login');
        }

        $validated = $request->validate([

            'name' => [
                'bail',
                'required',
                'string',
                'max:100'
            ],

            'email' => [
                'bail',
                'required',
                'string',
                'email',
                'max:100',

                Rule::unique('tbl_user', 'email')
                    ->ignore(
                        $customer->user_id,
                        'user_id'
                    )
            ],

            'phone_number' => [
                'bail',
                'nullable',
                'string',
                'max:20',
                'regex:/\A(?=(?:[^0-9]*[0-9]){7,15}[^0-9]*\z)\+?[0-9() -]+\z/'
            ],

            'address' => [
                'bail',
                'nullable',
                'string',
                'max:1000'
            ]

        ], [

            'name.required' =>
                'Please enter your full name.',

            'name.max' =>
                'Full name must not exceed 100 characters.',

            'email.required' =>
                'Please enter your email address.',

            'email.email' =>
                'Please enter a valid email address.',

            'email.unique' =>
                'This email address is already registered.',

            'email.max' =>
                'Email address must not exceed 100 characters.',

            'phone_number.max' =>
                'Phone number must not exceed 20 characters.',

            'phone_number.regex' =>
                'Please enter a valid phone number.',

            'address.max' =>
                'Address must not exceed 1000 characters.'

        ]);

        $customer->name = $validated['name'];
        $customer->email = $validated['email'];

        $customer->phone_number =
            $validated['phone_number'] ?? null;

        $customer->address =
            $validated['address'] ?? null;

        try {

            $customer->save();

        } catch(UniqueConstraintViolationException $e) {

            throw ValidationException::withMessages([
                'email' =>
                    'This email address is already registered.'
            ]);

        }

        // Keep the session email synchronized.
        session()->put(
            'LoggedCustomer',
            $customer->email
        );

        return redirect()->back()->with(
            'success',
            'Profile updated successfully!'
        );
    }

    public function order(Request $request)
    {
        if (!session()->has('LoggedCustomer')) {
            return redirect('/login');
        }

        $customer = tbl_user::where(
                'user_id',
                session('LoggedUserId')
            )
            ->where('email', session('LoggedCustomer'))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->first();

        if (!$customer) {
            return redirect('/login');
        }

        $status = $request->query('status', 'all');

        // Support existing Refunded page links
        if ($status === 'refunded') {
            $status = 'refunds';
        }

        $allowedStatuses = [
            'all',
            'to_pay',
            'to_ship',
            'to_receive',
            'completed',
            'cancelled',
            'refunds',

            // Internal review filters
            'payment_review',
            'on_hold'
        ];

        if (
            !is_string($status) ||
            !in_array($status, $allowedStatuses, true)
        ) {
            $status = 'all';
        }

        $checkedAt = now();

        // Identify locally recorded payment availability
        $payablePayment = function ($payment) use ($checkedAt) {

            $payment->where('status', 'pending')
                ->where('gateway_status', 'due')
                ->whereNotNull('payment_url')
                ->where('payment_url', '<>', '')
                ->where(function ($expiry) use ($checkedAt) {

                    $expiry->whereNull('expires_at')
                        ->orWhere('expires_at', '>', $checkedAt);

                });
        };

        // Shared filter for both order list and tab counts
        $applyOrderFilter = function ($query, $filter) use (
            $payablePayment
        ) {

            switch ($filter) {

                case 'to_pay':

                    $query->where('status', 'pending')
                        ->whereIn('payment_status', [
                            'unpaid',
                            'failed'
                        ])
                        ->whereNull('stock_released_at')
                        ->whereHas(
                            'latestPayment',
                            $payablePayment
                        );

                    break;

                case 'to_ship':

                    $query->whereIn('status', [
                            'pending',
                            'processing'
                        ])
                        ->where('payment_status', 'paid')
                        ->whereNull('stock_released_at')
                        ->whereNotIn(
                            'order_id',
                            OrderPaymentService::reviewOrderIds()
                        )
                        ->whereDoesntHave(
                            'refunds',
                            function ($refund) {

                                $refund->whereIn(
                                    'tbl_refund.status',
                                    [
                                        'requested',
                                        'approved',
                                        'processing',
                                        'failed',
                                        'completed'
                                    ]
                                );

                            }
                        );

                    break;

                case 'on_hold':

                    $query->whereIn('status', [
                            'pending',
                            'processing'
                        ])
                        ->where('payment_status', 'paid')
                        ->where(function ($hold) {

                            $hold->whereNotNull('stock_released_at')

                                ->orWhereIn(
                                    'order_id',
                                    OrderPaymentService::reviewOrderIds()
                                )

                                ->orWhereHas(
                                    'refunds',
                                    function ($refund) {

                                        $refund->whereIn(
                                            'tbl_refund.status',
                                            [
                                                'requested',
                                                'approved',
                                                'processing',
                                                'failed',
                                                'completed'
                                            ]
                                        );

                                    }
                                );

                        });

                    break;

                case 'to_receive':

                    $query->whereIn('status', [
                            'shipped',
                            'delivered'
                        ])
                        ->where('payment_status', 'paid');

                    break;

                case 'payment_review':

                    $query->where('status', 'pending')
                        ->whereIn('payment_status', [
                            'unpaid',
                            'failed'
                        ])
                        ->where(function ($review) use (
                            $payablePayment
                        ) {

                            $review->whereNotNull(
                                    'stock_released_at'
                                )
                                ->orWhereDoesntHave(
                                    'latestPayment',
                                    $payablePayment
                                );

                        });

                    break;

                case 'completed':

                    $query->where('status', 'completed')
                        ->where('payment_status', 'paid');

                    break;

                case 'cancelled':

                    $query->where('status', 'cancelled')
                        ->withoutRecordedRefund();

                    break;
                
                case 'refunds':

                    $query->where(function ($refundOrders) {

                        $refundOrders
                            ->where('payment_status', 'refunded')
                            ->orWhereHas('refunds');

                    });

                    break;

                case 'all':
                default:
                    break;
            }

            return $query;
        };

        $baseQuery = tbl_order::where(
            'user_id',
            $customer->user_id
        );

        // Generate matching counts for each tab
        $counts = [];

        foreach ($allowedStatuses as $orderStatus) {

            $counts[$orderStatus] = $applyOrderFilter(
                clone $baseQuery,
                $orderStatus
            )->count();

        }

        // Load orders for the selected tab
        $orders = $applyOrderFilter(
                clone $baseQuery,
                $status
            )
            ->with([
                'payments',
                'latestPayment',
                'refunds'
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('order_id')
            ->paginate(10)
            ->appends([
                'status' => $status
            ]);
        
        $reviewOrderIds = OrderPaymentService::reviewOrderIds()
            ->whereIn(
                'tbl_order.order_id',
                $orders->pluck('order_id')
            )
            ->pluck('tbl_order.order_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        foreach ($orders as $order) {

            $order->requires_fulfilment_review = in_array(
                (int) $order->order_id,
                $reviewOrderIds,
                true
            );

        }

        return view(
            'customer.viewOrderPage.viewOrderPage',
            [
                'customer' => $customer,
                'orders' => $orders,
                'current_status' => $status,
                'counts' => $counts,
                'orderStatusCheckedAt' => $checkedAt
            ]
        );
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

    private function parseCheckoutIds(string $value): array
    {
        $ids = explode(',', $value);

        if(
            count($ids) < 1 ||
            count($ids) > self::MAX_CHECKOUT_ITEMS
        ) {

            throw ValidationException::withMessages([
                'selected_ids' =>
                    'You may select a maximum of 100 cart items.'
            ]);

        }

        foreach($ids as $id) {

            if(
                !preg_match('/\A[1-9][0-9]*\z/', $id) ||
                filter_var(
                    $id,
                    FILTER_VALIDATE_INT,
                    [
                        'options' => [
                            'min_range' => 1
                        ]
                    ]
                ) === false
            ) {

                throw ValidationException::withMessages([
                    'selected_ids' =>
                        'Invalid cart item ID.'
                ]);

            }

        }

        if(count($ids) !== count(array_unique($ids))) {

            throw ValidationException::withMessages([
                'selected_ids' =>
                    'Duplicate cart items are not allowed.'
            ]);

        }

        sort($ids, SORT_STRING);

        return array_values($ids);
    }

    private function priceToSen($price): int
    {
        $value = (string) $price;

        if(!preg_match(
            '/\A[0-9]{1,8}(?:\.[0-9]{1,2})?\z/',
            $value
        )) {

            throw ValidationException::withMessages([
                'checkout' =>
                    'Invalid product price.'
            ]);

        }

        $parts = explode('.', $value, 2);

        $ringgit = (int) $parts[0];

        $sen = (int) str_pad(
            $parts[1] ?? '',
            2,
            '0',
            STR_PAD_RIGHT
        );

        return ($ringgit * 100) + $sen;
    }

    private function buildBuyNowItems(
        int $productId,
        int $quantity,
        ?tbl_product $product = null
    ) {
        return collect([
            (object) [
                'cart_id' => $productId,
                'product_id' => $productId,
                'quantity' => $quantity,
                'product' => $product
            ]
        ]);
    }

    private function buildCheckoutTotals(
        $cartItems,
        $products = null
    ): array {

        $subtotalSen = 0;

        $snapshot = [];

        $orderData = [];

        $seenProductIds = [];

        $maxSubtotalSen =
            self::MAX_ORDER_SEN - self::SHIPPING_SEN;

        foreach($cartItems as $item) {

            $product = $products === null
                ? $item->product
                : $products->get($item->product_id);

            $quantity = (int) $item->quantity;

            if(
                !$product ||
                $product->status !== 'active' ||
                $quantity < 1 ||
                $quantity > self::MAX_CART_QUANTITY ||
                $quantity > $product->stock_quantity
            ) {

                throw ValidationException::withMessages([
                    'stock' =>
                        'Insufficient stock or unavailable product.'
                ]);

            }

            if(isset(
                $seenProductIds[$product->product_id]
            )) {

                throw ValidationException::withMessages([
                    'cart' =>
                        'Duplicate product records were detected.'
                ]);

            }

            $seenProductIds[$product->product_id] = true;

            $unitPriceSen = $this->priceToSen(
                $product->price
            );

            // Check the amount before multiplication.
            if(
                $unitPriceSen > intdiv(
                    $maxSubtotalSen - $subtotalSen,
                    $quantity
                )
            ) {

                throw ValidationException::withMessages([
                    'checkout' =>
                        'The order exceeds the maximum allowed amount.'
                ]);

            }

            $itemTotalSen =
                $unitPriceSen * $quantity;

            $subtotalSen += $itemTotalSen;

            $snapshot[(string) $item->cart_id] = [

                'product_id' =>
                    (string) $product->product_id,

                'quantity' =>
                    $quantity,

                'unit_price_sen' =>
                    $unitPriceSen

            ];

            $orderData[] = [

                'product_id' =>
                    $product->product_id,

                'product_name' =>
                    $product->name,

                'quantity' =>
                    $quantity,

                'unit_price' =>
                    $unitPriceSen / 100,

                'subtotal' =>
                    $itemTotalSen / 100

            ];

        }

        $totalSen = $subtotalSen + self::SHIPPING_SEN;

        // Validate Billplz transaction amount limit.
        if (!BillplzService::isAllowedNewAmount($totalSen)) {

            throw ValidationException::withMessages([
                'checkout' =>
                    'The order total must be between RM1.00 and RM30,000.00.'
            ]);

        }

        ksort($snapshot, SORT_STRING);

        return [
            'subtotal_sen' => $subtotalSen,
            'shipping_sen' => self::SHIPPING_SEN,
            'total_sen' => $totalSen,
            'snapshot' => $snapshot,
            'order_data' => $orderData
        ];
    }
}