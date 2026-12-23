<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\tbl_order;
use App\Models\tbl_product;
use App\Models\tbl_category;
use App\Models\tbl_refund;

class StaffController extends Controller
{
    //
    public function updateOrderStatus(Request $request, $id){
        if(!session()->has('LoggedStaff')) {
            return redirect('/login');
        }

        $validated = $request->validate([
            'status' => 'required|in:processing,shipped,delivered',
            'expected_status' => 'required|in:pending,processing,shipped,delivered',
            'tracking_number' => 'nullable|string|max:100'
        ]);

        return \Illuminate\Support\Facades\DB::transaction(function() use ($validated, $id) {
            $order = tbl_order::where('order_id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            $hasActiveRefund = tbl_refund::whereIn(
                'payment_id',
                $order->payments()->select('payment_id')
            )
                ->whereIn('status', [
                    'requested',
                    'approved',
                    'processing',
                    'failed',
                    'completed'
                ])
                ->exists();

            if ($hasActiveRefund) {
                return back()->with(
                    'error',
                    'This order has a refund record that prevents fulfilment.'
                );
            }

            if($order->status !== $validated['expected_status']) {
                return back()->with('error', 'This order has been updated by another user. Please review its latest status.');
            }

            $verifiedPayment = $order->payments()
                ->where('gateway', 'billplz')
                ->where(
                    'gateway_environment',
                    config('billplz.sandbox')
                        ? 'sandbox'
                        : 'production'
                )
                ->where('status', 'completed')
                ->where('gateway_status', 'paid')
                ->where('amount', $order->total_price)
                ->whereNotNull('verified_at')
                ->lockForUpdate()
                ->first();

            if (
                $order->payment_status !== 'paid' ||
                !$verifiedPayment ||
                $order->stock_released_at !== null
            ) {
                return back()->with(
                    'error',
                    'A verified payment is required before processing this order.'
                );
            }

            $allowedTransitions = [
                'pending' => ['processing'],
                'processing' => ['shipped'],
                'shipped' => ['shipped', 'delivered'],
                'delivered' => ['delivered']
            ];

            $newStatus = $validated['status'];
            $allowedStatuses = $allowedTransitions[$order->status] ?? [];

            if(!in_array($newStatus, $allowedStatuses, true)) {
                return back()->with('error', 'This order status transition is not allowed.');
            }

            $trackingNumber = trim($validated['tracking_number'] ?? '');

            if(in_array($newStatus, ['shipped', 'delivered'], true)) {
                if($trackingNumber === '') {
                    $trackingNumber = trim($order->tracking_number ?? '');
                }

                if($trackingNumber === '') {
                    return back()->with('error', 'A tracking number is required before shipping or marking an order as delivered.');
                }

                $order->tracking_number = $trackingNumber;
            }

            $order->status = $newStatus;
            $order->save();

            return back()->with('success', 'Order updated successfully.');
        });
    }

    public function productList(Request $request){
        if(!session()->has('LoggedStaff')) {
            return redirect('/login');
        }

        $search = $request->query('search', '');
        $search = is_string($search) ? trim($search) : '';
        $category = $request->query('category', 'all');
        $status = $request->query('status', 'all');
        $stock = $request->query('stock', 'all');

        if(!in_array($status, ['all', 'active', 'inactive'], true)) {
            $status = 'all';
        }

        if(!in_array($stock, ['all', 'normal', 'low', 'out'], true)) {
            $stock = 'all';
        }

        if(!is_string($category) || (!in_array($category, ['all', 'uncategorized'], true) && !ctype_digit($category))) {
            $category = 'all';
        }

        $activeProducts = tbl_product::where('status', 'active');

        $stats = [
            'total' => tbl_product::count(),
            'active' => (clone $activeProducts)->count(),
            'inactive' => tbl_product::where('status', 'inactive')->count(),
            'low_stock' => (clone $activeProducts)->where('stock_quantity', '>', 0)->whereColumn('stock_quantity', '<=', 'min_stock_level')->count(),
            'out_of_stock' => (clone $activeProducts)->where('stock_quantity', '<=', 0)->count()
        ];

        $query = tbl_product::with('category');

        if($search !== '') {
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%');
            });
        }

        if($category === 'uncategorized') {
            $query->whereNull('category_id');
        } else if($category !== 'all') {
            $query->where('category_id', $category);
        }

        if($status !== 'all') {
            $query->where('status', $status);
        }

        switch($stock) {
            case 'normal':
                $query->where('stock_quantity', '>', 0)->whereColumn('stock_quantity', '>', 'min_stock_level');
                break;

            case 'low':
                $query->where('stock_quantity', '>', 0)->whereColumn('stock_quantity', '<=', 'min_stock_level');
                break;

            case 'out':
                $query->where('stock_quantity', '<=', 0);
                break;
        }

        $products = $query->orderByDesc('created_at')
            ->orderByDesc('product_id')
            ->paginate(12)
            ->withQueryString();

        $categories = tbl_category::orderBy('name')->get();

        return view('staff.productListPage.productListPage', [
            'products' => $products,
            'categories' => $categories,
            'stats' => $stats,
            'search' => $search,
            'currentCategory' => $category,
            'currentStatus' => $status,
            'currentStock' => $stock
        ]);
    }

    public function addProduct(){
        if(!session()->has('LoggedStaff')) {
            return redirect('/login');
        }

        $categories = tbl_category::where('status', 'active')->orderBy('name')->get();

        return view('staff.addProductPage.addProductPage', [
            'categories' => $categories
        ]);
    }

    public function storeProduct(Request $request){
        if(!session()->has('LoggedStaff')) {
            return redirect('/login');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:200',
            'price' => 'required|numeric|min:0|decimal:0,2',
            'description' => 'required|string',
            'stock_quantity' => 'required|integer|min:0',
            'min_stock_level' => 'required|integer|min:0',
            'category_id' => 'nullable|exists:tbl_category,category_id',
            'status' => 'required|in:active,inactive',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|extensions:jpg,jpeg,png,webp,gif|max:2048|dimensions:max_width=6000,max_height=6000'
        ]);

        if(!empty($validated['category_id']) && !tbl_category::where('category_id', $validated['category_id'])->where('status', 'active')->exists()) {
            return back()->withInput()->withErrors(['category_id' => 'Please select an active category.']);
        }

        $product = new tbl_product();
        $product->name = $validated['name'];
        $product->description = $validated['description'];
        $product->price = $validated['price'];
        $product->stock_quantity = $validated['stock_quantity'];
        $product->min_stock_level = $validated['min_stock_level'];
        $product->category_id = $validated['category_id'] ?? null;
        $product->status = $validated['status'];

        $newImagePath = null;

        try {
            if($request->hasFile('image')) {
                $image = $request->file('image');
                $imageName = 'product_'.\Illuminate\Support\Str::uuid().'.'.$image->extension();

                \Illuminate\Support\Facades\File::ensureDirectoryExists(public_path('img/products'));

                $image->move(public_path('img/products'), $imageName);

                $newImagePath = 'img/products/'.$imageName;
                $product->image = $newImagePath;
            }

            $product->save();

        } catch(\Throwable $e) {
            if($newImagePath && file_exists(public_path($newImagePath))) {
                unlink(public_path($newImagePath));
            }

            report($e);

            return back()->withInput()->with('error', 'Unable to save product. Please try again.');
        }

        return redirect('/staff/productList')->with('success', 'Product added successfully.');
    }

    public function updateProductStatus(Request $request, $id){
        if(!session()->has('LoggedStaff')) {
            return redirect('/login');
        }

        $validated = $request->validate([
            'status' => 'required|in:active,inactive'
        ]);

        $product = tbl_product::findOrFail($id);
        $product->status = $validated['status'];
        $product->save();

        $message = $product->status === 'active'
            ? 'Product activated successfully.'
            : 'Product deactivated successfully.';

        return redirect('/staff/productList')->with('success', $message);
    }

    public function editProduct($id){
        if(!session()->has('LoggedStaff')) {
            return redirect('/login');
        }

        $product = tbl_product::findOrFail($id);

        $categories = tbl_category::where(function($query) use ($product) {
            $query->where('status', 'active');

            if($product->category_id) {
                $query->orWhere('category_id', $product->category_id);
            }
        })->orderBy('name')->get();

        return view('staff.editProductPage.editProductPage', [
            'product' => $product,
            'categories' => $categories
        ]);
    }

    public function updateProduct(Request $request, $id){
        if(!session()->has('LoggedStaff')) {
            return redirect('/login');
        }

        $product = tbl_product::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:200',
            'price' => 'required|numeric|min:0|decimal:0,2',
            'description' => 'required|string',
            'stock_quantity' => 'required|integer|min:0',
            'min_stock_level' => 'required|integer|min:0',
            'category_id' => 'nullable|exists:tbl_category,category_id',
            'status' => 'required|in:active,inactive',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|extensions:jpg,jpeg,png,webp,gif|max:2048|dimensions:max_width=6000,max_height=6000'
        ]);

        $categoryId = $validated['category_id'] ?? null;

        if($categoryId && (string)$categoryId !== (string)$product->category_id && !tbl_category::where('category_id', $categoryId)->where('status', 'active')->exists()) {
            return back()->withInput()->withErrors(['category_id' => 'Please select an active category.']);
        }

        $oldImage = $product->image;
        $newImagePath = null;

        $product->name = $validated['name'];
        $product->description = $validated['description'];
        $product->price = $validated['price'];
        $product->stock_quantity = $validated['stock_quantity'];
        $product->min_stock_level = $validated['min_stock_level'];
        $product->category_id = $categoryId;
        $product->status = $validated['status'];

        try {
            if($request->hasFile('image')) {
                $image = $request->file('image');
                $imageName = 'product_'.\Illuminate\Support\Str::uuid().'.'.$image->extension();

                \Illuminate\Support\Facades\File::ensureDirectoryExists(public_path('img/products'));

                $image->move(public_path('img/products'), $imageName);

                $newImagePath = 'img/products/'.$imageName;
                $product->image = $newImagePath;
            }

            $product->save();

        } catch(\Throwable $e) {
            if($newImagePath && file_exists(public_path($newImagePath))) {
                unlink(public_path($newImagePath));
            }

            report($e);

            return back()->withInput()->with('error', 'Unable to update product. Please try again.');
        }

        if($newImagePath && $oldImage && preg_match('/^img\/products\/product_[a-f0-9-]{36}\.(jpg|jpeg|png|webp|gif)$/', $oldImage)) {
            if(!tbl_product::where('image', $oldImage)->exists() && is_file(public_path($oldImage))) {
                \Illuminate\Support\Facades\File::delete(public_path($oldImage));
            }
        }

        return redirect('/staff/productList')->with('success', 'Product updated successfully.');
    }

    public function categoryList(Request $request){
        if(!session()->has('LoggedStaff')) {
            return redirect('/login');
        }

        $search = $request->query('search', '');
        $search = is_string($search) ? trim($search) : '';
        $status = $request->query('status', 'all');

        if(!in_array($status, ['all', 'active', 'inactive'], true)) {
            $status = 'all';
        }

        $stats = [
            'total' => tbl_category::count(),
            'active' => tbl_category::where('status', 'active')->count(),
            'inactive' => tbl_category::where('status', 'inactive')->count(),
            'uncategorized' => tbl_product::whereNull('category_id')->count()
        ];

        $query = tbl_category::withCount([
            'products',
            'products as active_products_count' => function($q) {
                $q->where('status', 'active');
            }
        ]);

        if($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }

        if($status !== 'all') {
            $query->where('status', $status);
        }

        $categories = $query->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('staff.categoryListPage.categoryListPage', [
            'categories' => $categories,
            'stats' => $stats,
            'search' => $search,
            'currentStatus' => $status
        ]);
    }

    public function addCategory(){
        if(!session()->has('LoggedStaff')) {
            return redirect('/login');
        }

        return view('staff.addCategoryPage.addCategoryPage');
    }

    public function storeCategory(Request $request){
        if(!session()->has('LoggedStaff')) {
            return redirect('/login');
        }

        $request->merge([
            'name' => is_string($request->name) ? trim($request->name) : $request->name
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:tbl_category,name',
            'status' => 'required|in:active,inactive'
        ]);

        $category = new tbl_category();
        $category->name = $validated['name'];
        $category->status = $validated['status'];
        $category->save();

        return redirect('/staff/categoryList')->with('success', 'Category created successfully.');
    }

    public function updateCategoryStatus(Request $request, $id){
        if(!session()->has('LoggedStaff')) {
            return redirect('/login');
        }

        $validated = $request->validate([
            'status' => 'required|in:active,inactive'
        ]);

        $category = tbl_category::findOrFail($id);
        $category->status = $validated['status'];
        $category->save();

        $message = $category->status === 'active'
            ? 'Category activated successfully.'
            : 'Category deactivated successfully.';

        return redirect('/staff/categoryList')->with('success', $message);
    }

    public function editCategory(Request $request, $id){
        if(!session()->has('LoggedStaff')) {
            return redirect('/login');
        }

        $category = tbl_category::withCount('products')->findOrFail($id);

        $productSearch = $request->query('product_search', '');
        $productSearch = is_string($productSearch) ? trim($productSearch) : '';

        $productQuery = tbl_product::where('category_id', $id);

        $productCount = (clone $productQuery)->count();

        $categoryStats = [
            'total' => $productCount,
            'active' => (clone $productQuery)->where('status', 'active')->count(),
            'inactive' => (clone $productQuery)->where('status', 'inactive')->count(),
            'low_stock' => (clone $productQuery)->where('status', 'active')->where('stock_quantity', '>', 0)->whereColumn('stock_quantity', '<=', 'min_stock_level')->count(),
            'out_of_stock' => (clone $productQuery)->where('status', 'active')->where('stock_quantity', '<=', 0)->count()
        ];

        if($productSearch !== '') {
            $productQuery->where('name', 'like', '%'.$productSearch.'%');
        }

        $products = $productQuery->orderBy('name')
            ->paginate(10, ['*'], 'products_page')
            ->withQueryString();

        $availableProducts = tbl_product::whereNull('category_id')
            ->orderBy('name')
            ->get();

        return view('staff.editCategoryPage.editCategoryPage', [
            'category' => $category,
            'productCount' => $productCount,
            'products' => $products,
            'categoryStats' => $categoryStats,
            'availableProducts' => $availableProducts,
            'productSearch' => $productSearch
        ]);
    }

    public function updateCategory(Request $request, $id){
        if(!session()->has('LoggedStaff')) {
            return redirect('/login');
        }

        $category = tbl_category::findOrFail($id);

        $request->merge([
            'name' => is_string($request->name) ? trim($request->name) : $request->name
        ]);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                \Illuminate\Validation\Rule::unique('tbl_category', 'name')->ignore($category->category_id, 'category_id')
            ],
            'status' => 'required|in:active,inactive'
        ]);

        $category->name = $validated['name'];
        $category->status = $validated['status'];
        $category->save();

        return redirect('/staff/categoryList/edit/'.$id)->with('success', 'Category information updated successfully.');
    }

    public function removeProductFromCategory($categoryId, $productId){
        if(!session()->has('LoggedStaff')) {
            return redirect('/login');
        }

        $category = tbl_category::findOrFail($categoryId);

        $updated = tbl_product::where('product_id', $productId)
            ->where('category_id', $category->category_id)
            ->update([
                'category_id' => null
            ]);

        if(!$updated) {
            return redirect('/staff/categoryList/edit/'.$categoryId)->with('error', 'This product does not belong to the selected category.');
        }

        return redirect('/staff/categoryList/edit/'.$categoryId)->with('success', 'Product removed from category successfully.');
    }

    public function assignProductsToCategory(Request $request, $id){
        if(!session()->has('LoggedStaff')) {
            return redirect('/login');
        }

        $validated = $request->validate([
            'product_ids' => 'required|array|min:1|max:100',
            'product_ids.*' => 'required|integer|distinct|exists:tbl_product,product_id'
        ]);

        return \Illuminate\Support\Facades\DB::transaction(function() use ($validated, $id) {
            $category = tbl_category::where('category_id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if($category->status !== 'active') {
                return redirect('/staff/categoryList/edit/'.$id)->with('error', 'Please activate this category before assigning products.');
            }

            $products = tbl_product::whereIn('product_id', $validated['product_ids'])
                ->orderBy('product_id')
                ->lockForUpdate()
                ->get();

            if($products->count() !== count($validated['product_ids']) || $products->contains(function($product) {
                return $product->category_id !== null;
            })) {
                return redirect('/staff/categoryList/edit/'.$id)->with('error', 'Some selected products are no longer uncategorized. Please review your selection.');
            }

            tbl_product::whereIn('product_id', $validated['product_ids'])
                ->whereNull('category_id')
                ->update([
                    'category_id' => $category->category_id
                ]);

            return redirect('/staff/categoryList/edit/'.$id)->with('success', $products->count().' product(s) assigned successfully.');
        });
    }
}
