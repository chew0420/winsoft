<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\tbl_user;
use Illuminate\Support\Facades\Hash;
use App\Models\tbl_product;
use App\Models\tbl_category;
use App\Models\tbl_website_page;
use Illuminate\Support\Facades\File;
use App\Models\tbl_service_request;
use App\Models\tbl_order;
use App\Models\tbl_page_section;
use App\Models\tbl_website_setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\tbl_store;
use App\Services\OrderPaymentService;
use App\Models\tbl_refund;
use App\Services\SecureImageUploadService;
use App\Services\SecureImageDeletionService;
use App\Services\CustomHtmlSanitizer;
use App\Rules\BcryptPassword;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\UniqueConstraintViolationException;


class SuperAdminController extends Controller
{
    public function staffList(Request $request){
        if(!$this->canManageStaff()) {
            return redirect('/login');
        }

        $role = $request->query('role', 'all');
        $status = $request->query('status', 'all');
        $search = $request->query('search', '');
        $search = is_string($search) ? trim($search) : '';

        if(!in_array($role, ['all', 'staff', 'technician'], true)) {
            $role = 'all';
        }

        if(!in_array($status, ['all', 'active', 'inactive'], true)) {
            $status = 'all';
        }

        $employees = tbl_user::whereIn('role', ['staff', 'technician']);

        $stats = [
            'total' => (clone $employees)->count(),
            'active' => (clone $employees)->where('status', 'active')->count(),
            'inactive' => (clone $employees)->where('status', 'inactive')->count(),
            'technicians' => (clone $employees)->where('role', 'technician')->count()
        ];

        $query = clone $employees;

        if($role !== 'all') {
            $query->where('role', $role);
        }

        if($status !== 'all') {
            $query->where('status', $status);
        }

        if($search !== '') {
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('phone_number', 'like', '%'.$search.'%');
            });
        }

        $users = $query->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->orderByDesc('user_id')
            ->paginate(10)
            ->withQueryString();

        return view('superadmin.staffListPage.staffListPage', [
            'users' => $users,
            'stats' => $stats,
            'currentRole' => $role,
            'currentStatus' => $status,
            'search' => $search
        ]);
    }

    public function addStaff(){
        if(!$this->canManageStaff()) {
            return redirect('/login');
        }

        $employee = new tbl_user();
        $employee->role = 'staff';
        $employee->status = 'active';

        return view('superadmin.addStaffPage.addStaffPage', [
            'employee' => $employee,
            'isEdit' => false
        ]);
    }

    public function storeStaff(Request $request){

        if(!$this->canManageStaff()) {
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
            ],

            'phone_number' => [
                'bail',
                'nullable',
                'string',
                'max:20',
                'regex:/\A(?=(?:[^0-9]*[0-9]){7,15}[^0-9]*\z)\+?[0-9() -]+\z/'
            ],

            'role' => [
                'required',
                Rule::in(['staff', 'technician'])
            ],

            'password' => [
                'bail',
                'required',
                'string',
                'min:15',
                new BcryptPassword(),
                'confirmed'
            ],

            'password_confirmation' => [
                'required',
                'string',
                new BcryptPassword()
            ]

        ], [

            'phone_number.regex' =>
                'Please enter a valid phone number.'

        ]);

        $user = new tbl_user();

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        $user->phone_number =
            $validated['phone_number'] ?? null;

        $user->role = $validated['role'];

        $user->password =
            Hash::make($validated['password']);

        $user->status = 'active';

        try {

            $user->save();

        } catch(UniqueConstraintViolationException $e) {

            throw ValidationException::withMessages([
                'email' =>
                    'This email address is already registered.'
            ]);

        }

        return redirect('/superadmin/staffList')
            ->with(
                'success',
                'Employee account created successfully.'
            );
    }

    public function editStaff($id){
        if(!$this->canManageStaff()) {
            return redirect('/login');
        }

        $employee = tbl_user::whereIn('role', ['staff', 'technician'])->findOrFail($id);

        return view('superadmin.addStaffPage.addStaffPage', [
            'employee' => $employee,
            'isEdit' => true
        ]);
    }

    public function updateStaff(Request $request, $id){

        if(!$this->canManageStaff()) {
            return redirect('/login');
        }

        $employee = tbl_user::whereIn(
                'role',
                ['staff', 'technician']
            )
            ->findOrFail($id);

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
                        $employee->user_id,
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

            'password' => [
                'bail',
                'nullable',
                'required_with:password_confirmation',
                'string',
                'min:15',
                new BcryptPassword(),
                'confirmed'
            ],

            'password_confirmation' => [
                'nullable',
                'required_with:password',
                'string',
                new BcryptPassword()
            ]

        ], [

            'phone_number.regex' =>
                'Please enter a valid phone number.'

        ]);

        $employee->name = $validated['name'];
        $employee->email = $validated['email'];

        $employee->phone_number =
            $validated['phone_number'] ?? null;

        if(!empty($validated['password'])) {

            $employee->password =
                Hash::make($validated['password']);

        }

        try {

            $employee->save();

        } catch(UniqueConstraintViolationException $e) {

            throw ValidationException::withMessages([
                'email' =>
                    'This email address is already registered.'
            ]);

        }

        return redirect('/superadmin/staffList')
            ->with(
                'success',
                'Employee information updated successfully.'
            );
    }

    public function updateStaffStatus(Request $request, $id){
        if(!$this->canManageStaff()) {
            return redirect('/login');
        }

        $validated = $request->validate([
            'status' => 'required|in:active,inactive'
        ]);

        return \Illuminate\Support\Facades\DB::transaction(function() use ($validated, $id) {
            $employee = tbl_user::whereIn('role', ['staff', 'technician'])
                ->where('user_id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if($validated['status'] === 'inactive' && $employee->role === 'technician') {
                $hasActiveJobs = tbl_service_request::where('technician_id', $employee->user_id)
                    ->whereIn('status', ['pending', 'confirmed', 'in-progress'])
                    ->exists();

                if($hasActiveJobs) {
                    return redirect('/superadmin/staffList')->with('error', 'This technician still has active service requests. Please complete or reassign the jobs before deactivating this account.');
                }
            }

            $employee->status = $validated['status'];
            $employee->save();

            $message = $employee->status === 'active'
                ? 'Employee account activated successfully.'
                : 'Employee account deactivated successfully.';

            return redirect('/superadmin/staffList')->with('success', $message);
        });
    }

    public function productList(Request $request){
        if(!$this->canManageStaff()) {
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

        return view('superadmin.productListPage.productListPage', [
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
        if(!$this->canManageStaff()) {
            return redirect('/login');
        }

        $categories = tbl_category::where('status', 'active')->orderBy('name')->get();

        return view('superadmin.addProductPage.addProductPage', [
            'categories' => $categories
        ]);
    }

    public function storeProduct(Request $request){
        if(!$this->canManageStaff()) {
            return redirect('/login');
        }

        $validated = $request->validate([

            'name' => [
                'bail',
                'required',
                'string',
                'max:200'
            ],

            'price' => [
                'bail',
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:99999999.99'
            ],

            'description' => [
                'bail',
                'required',
                'string',
                'max:10000'
            ],

            'stock_quantity' => [
                'bail',
                'required',
                'integer',
                'min:0',
                'max:1000000'
            ],

            'min_stock_level' => [
                'bail',
                'required',
                'integer',
                'min:0',
                'max:1000000'
            ],

            'category_id' => [
                'bail',
                'nullable',
                'integer',
                'min:1',
                Rule::exists(
                    'tbl_category',
                    'category_id'
                )
            ],

            'status' => [
                'bail',
                'required',
                'string',
                Rule::in(['active', 'inactive'])
            ],

            'image' =>
                'nullable|'.SecureImageUploadService::PRODUCT_RULES

        ], [

            'price.max' =>
                'The product price must not exceed RM99,999,999.99.',

            'price.decimal' =>
                'The product price must contain no more than 2 decimal places.',

            'description.max' =>
                'The product description must not exceed 10000 characters.',

            'stock_quantity.max' =>
                'Stock quantity must not exceed 1000000 units.',

            'min_stock_level.max' =>
                'Minimum stock level must not exceed 1000000 units.',

            'category_id.exists' =>
                'The selected category does not exist.'

        ]);

        $categoryId = $validated['category_id'] ?? null;

        if($categoryId !== null) {

            $categoryExists = tbl_category::where(
                    'category_id',
                    $categoryId
                )
                ->where('status', 'active')
                ->exists();

            if(!$categoryExists) {

                return back()
                    ->withInput()
                    ->withErrors([
                        'category_id' =>
                            'Please select an active category.'
                    ]);

            }
        }

        $product = new tbl_product();
        $product->name = $validated['name'];
        $product->description = $validated['description'];
        $product->price = $validated['price'];
        $product->stock_quantity = $validated['stock_quantity'];
        $product->min_stock_level = $validated['min_stock_level'];
        $product->category_id = $categoryId;
        $product->status = $validated['status'];

        $newImagePath = null;

        try {
            if($request->hasFile('image')) {
                $newImagePath = app(SecureImageUploadService::class)->storeProductImage($request->file('image'));
                $product->image = $newImagePath;
            }

            $product->save();

        } catch(\Throwable $e) {
            if($newImagePath) {
                app(SecureImageDeletionService::class)
                    ->deleteIfUnreferenced($newImagePath);
            }

            report($e);

            return back()->withInput()->with('error', 'Unable to save product. Please try again.');
        }

        return redirect('/superadmin/productList')->with('success', 'Product added successfully.');
    }

    public function updateProductStatus(Request $request, $id){
        if(!$this->canManageStaff()) {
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

        return redirect('/superadmin/productList')->with('success', $message);
    }

    public function editProduct($id){
        if(!$this->canManageStaff()) {
            return redirect('/login');
        }

        $product = tbl_product::findOrFail($id);

        $categories = tbl_category::where(function($query) use ($product) {
            $query->where('status', 'active');

            if($product->category_id) {
                $query->orWhere('category_id', $product->category_id);
            }
        })->orderBy('name')->get();

        return view('superadmin.editProductPage.editProductPage', [
            'product' => $product,
            'categories' => $categories
        ]);
    }

    public function updateProduct(Request $request, $id){
        if(!$this->canManageStaff()) {
            return redirect('/login');
        }

        $product = tbl_product::findOrFail($id);

        $validated = $request->validate([

            'name' => [
                'bail',
                'required',
                'string',
                'max:200'
            ],

            'price' => [
                'bail',
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:99999999.99'
            ],

            'description' => [
                'bail',
                'required',
                'string',
                'max:10000'
            ],

            'stock_quantity' => [
                'bail',
                'required',
                'integer',
                'min:0',
                'max:1000000'
            ],

            'min_stock_level' => [
                'bail',
                'required',
                'integer',
                'min:0',
                'max:1000000'
            ],

            'category_id' => [
                'bail',
                'nullable',
                'integer',
                'min:1',
                Rule::exists(
                    'tbl_category',
                    'category_id'
                )
            ],

            'status' => [
                'bail',
                'required',
                'string',
                Rule::in(['active', 'inactive'])
            ],

            'image' =>
                'nullable|'.SecureImageUploadService::PRODUCT_RULES

        ], [

            'price.max' =>
                'The product price must not exceed RM99,999,999.99.',

            'price.decimal' =>
                'The product price must contain no more than 2 decimal places.',

            'description.max' =>
                'The product description must not exceed 10000 characters.',

            'stock_quantity.max' =>
                'Stock quantity must not exceed 1000000 units.',

            'min_stock_level.max' =>
                'Minimum stock level must not exceed 1000000 units.',

            'category_id.exists' =>
                'The selected category does not exist.'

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
                $newImagePath = app(SecureImageUploadService::class)->storeProductImage($request->file('image'));
                $product->image = $newImagePath;
            }

            $product->save();

        } catch(\Throwable $e) {
            if($newImagePath) {
                app(SecureImageDeletionService::class)
                    ->deleteIfUnreferenced($newImagePath);
            }

            report($e);

            return back()->withInput()->with('error', 'Unable to update product. Please try again.');
        }

        if($newImagePath && $oldImage) {
            app(SecureImageDeletionService::class)
                ->deleteIfUnreferenced($oldImage);
        }

        return redirect('/superadmin/productList')->with('success', 'Product updated successfully.');
    }

    public function categoryList(Request $request){
        if(!$this->canManageStaff()) {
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

        return view('superadmin.categoryListPage.categoryListPage', [
            'categories' => $categories,
            'stats' => $stats,
            'search' => $search,
            'currentStatus' => $status
        ]);
    }

    public function addCategory(){
        if(!$this->canManageStaff()) {
            return redirect('/login');
        }

        return view('superadmin.addCategoryPage.addCategoryPage');
    }

    public function storeCategory(Request $request){
        if(!$this->canManageStaff()) {
            return redirect('/login');
        }

        $request->merge([
            'name' => is_string($request->name) ? trim($request->name) : $request->name
        ]);

        $validated = $request->validate([

            'name' => [
                'bail',
                'required',
                'string',
                'max:100',
                Rule::unique('tbl_category', 'name')
            ],

            'status' => [
                'bail',
                'required',
                'string',
                Rule::in(['active', 'inactive'])
            ]

        ]);

        $category = new tbl_category();

        $category->name = $validated['name'];
        $category->status = $validated['status'];

        try {

            $category->save();

        } catch(UniqueConstraintViolationException $e) {

            throw ValidationException::withMessages([
                'name' =>
                    'This category name already exists.'
            ]);

        }

        return redirect('/superadmin/categoryList')->with('success', 'Category created successfully.');
    }

    public function updateCategoryStatus(Request $request, $id){
        if(!$this->canManageStaff()) {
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

        return redirect('/superadmin/categoryList')->with('success', $message);
    }

    public function editCategory(Request $request, $id){
        if(!$this->canManageStaff()) {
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

        return view('superadmin.editCategoryPage.editCategoryPage', [
            'category' => $category,
            'productCount' => $productCount,
            'products' => $products,
            'categoryStats' => $categoryStats,
            'availableProducts' => $availableProducts,
            'productSearch' => $productSearch
        ]);
    }

    public function updateCategory(Request $request, $id){
        if(!$this->canManageStaff()) {
            return redirect('/login');
        }

        $category = tbl_category::findOrFail($id);

        $request->merge([
            'name' => is_string($request->name) ? trim($request->name) : $request->name
        ]);

        $validated = $request->validate([

            'name' => [
                'bail',
                'required',
                'string',
                'max:100',

                Rule::unique('tbl_category', 'name')
                    ->ignore(
                        $category->category_id,
                        'category_id'
                    )
            ],

            'status' => [
                'bail',
                'required',
                'string',
                Rule::in(['active', 'inactive'])
            ]

        ]);

        $category->name = $validated['name'];
        $category->status = $validated['status'];

        try {

            $category->save();

        } catch(UniqueConstraintViolationException $e) {

            throw ValidationException::withMessages([
                'name' =>
                    'This category name already exists.'
            ]);

        }

        return redirect('/superadmin/categoryList/edit/'.$id)->with('success', 'Category information updated successfully.');
    }

    public function removeProductFromCategory($categoryId, $productId){
        if(!$this->canManageStaff()) {
            return redirect('/login');
        }

        $category = tbl_category::findOrFail($categoryId);

        $updated = tbl_product::where('product_id', $productId)
            ->where('category_id', $category->category_id)
            ->update([
                'category_id' => null
            ]);

        if(!$updated) {
            return redirect('/superadmin/categoryList/edit/'.$categoryId)->with('error', 'This product does not belong to the selected category.');
        }

        return redirect('/superadmin/categoryList/edit/'.$categoryId)->with('success', 'Product removed from category successfully.');
    }

    public function assignProductsToCategory(Request $request, $id){
        if(!$this->canManageStaff()) {
            return redirect('/login');
        }

        $validated = $request->validate([

            'product_ids' => [
                'bail',
                'required',
                'array',
                'list',
                'min:1',
                'max:100'
            ]

        ]);

        $request->validate([

            'product_ids.*' => [
                'bail',
                'required',
                'integer',
                'min:1',
                'distinct',

                Rule::exists(
                    'tbl_product',
                    'product_id'
                )
            ]

        ]);

        return \Illuminate\Support\Facades\DB::transaction(function() use ($validated, $id) {
            $category = tbl_category::where('category_id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if($category->status !== 'active') {
                return redirect('/superadmin/categoryList/edit/'.$id)->with('error', 'Please activate this category before assigning products.');
            }

            $products = tbl_product::whereIn('product_id', $validated['product_ids'])
                ->orderBy('product_id')
                ->lockForUpdate()
                ->get();

            if($products->count() !== count($validated['product_ids']) || $products->contains(function($product) {
                return $product->category_id !== null;
            })) {
                return redirect('/superadmin/categoryList/edit/'.$id)->with('error', 'Some selected products are no longer uncategorized. Please review your selection.');
            }

            tbl_product::whereIn('product_id', $validated['product_ids'])
                ->whereNull('category_id')
                ->update([
                    'category_id' => $category->category_id
                ]);

            return redirect('/superadmin/categoryList/edit/'.$id)->with('success', $products->count().' product(s) assigned successfully.');
        });
    }

    public function pageList(){
        if(!session()->has('LoggedSuperadmin')) {
            return redirect('/login');
        }

        $pages = tbl_website_page::whereIn('page_name', [
            'Visitor Home Page',
            'Customer Home Page'
        ])->orderBy('page_id')->get();

        return view('superadmin.pageListPage.pageListPage', ['pages' => $pages]);
    }

    public function websiteSettings(Request $request){
        if(!session()->has('LoggedSuperadmin')) {
            return redirect('/login');
        }

        $activeTab = $request->query('tab', 'branding');

        if(!in_array($activeTab, ['branding', 'footer', 'contact'], true)) {
            $activeTab = 'branding';
        }

        return view('superadmin.websiteSettingsPage.websiteSettingsPage', [
            'activeTab' => $activeTab
        ]);
    }

    public function updateWebsiteSettings(Request $request){
        if(!session()->has('LoggedSuperadmin')) {
            return redirect('/login');
        }

        $request->validate([
            'type' => 'required|in:website_name,website_logo,favicon'
        ]);

        $type = $request->input('type');

        if($type === 'website_name') {
            $validated = $request->validate([
                'website_name' => 'required|string|max:100'
            ]);

            $settings = tbl_website_setting::findOrFail(1);
            $settings->website_name = $validated['website_name'];
            $settings->save();

            return redirect('/superadmin/websiteSettings')->with('success', 'Website name updated successfully.');
        }

        if($type === 'website_logo') {
            $request->validate([
                'website_logo' => 'required|'.SecureImageUploadService::LOGO_RULES
            ]);
        } else {
            $request->validate([
                'favicon' => 'required|'.SecureImageUploadService::FAVICON_RULES
            ]);
        }

        $image = $request->file($type);
        $newPath = null;

        try {
            $imageService = app(SecureImageUploadService::class);

            if($type === 'website_logo') {
                $newPath = $imageService->storeLogo($image);
            } else {
                $newPath = $imageService->storeFavicon($image);
            }

            $oldPath = DB::transaction(function() use ($type, $newPath) {
                $settings = tbl_website_setting::where('setting_id', 1)->lockForUpdate()->firstOrFail();
                $oldPath = $settings->{$type};

                $settings->{$type} = $newPath;
                $settings->save();

                return $oldPath;
            });
        } catch(\Throwable $e) {
            $this->deleteOldBrandingImage($newPath);
            report($e);

            return redirect('/superadmin/websiteSettings')->with('error', 'Unable to update website image. Please try again.');
        }

        $this->deleteOldBrandingImage($oldPath);

        $message = $type === 'website_logo' ? 'Website logo' : 'Website favicon';

        return redirect('/superadmin/websiteSettings')->with('success', $message.' updated successfully.');
    }

    public function resetWebsiteSettings($type){
        if(!session()->has('LoggedSuperadmin')) {
            return redirect('/login');
        }

        $defaults = [
            'website_name' => tbl_website_setting::DEFAULT_NAME,
            'website_logo' => tbl_website_setting::DEFAULT_LOGO,
            'favicon' => null
        ];

        if(!array_key_exists($type, $defaults)) {
            return redirect()->back()->with('error', 'Invalid website setting.');
        }

        $oldPath = DB::transaction(function() use ($type, $defaults) {
            $settings = tbl_website_setting::where('setting_id', 1)->lockForUpdate()->firstOrFail();
            $oldPath = $settings->{$type};

            $settings->{$type} = $defaults[$type];
            $settings->save();

            return $oldPath;
        });

        if($type !== 'website_name') {
            $this->deleteOldBrandingImage($oldPath);
        }

        return redirect('/superadmin/websiteSettings')->with('success', 'Website setting restored successfully.');
    }

    private function deleteOldBrandingImage($path){
        app(SecureImageDeletionService::class)
            ->deleteIfUnreferenced($path);
    }

    public function updateFooterSettings(Request $request){
        if(!session()->has('LoggedSuperadmin')) {
            return redirect('/login');
        }

        $validated = $request->validate([
            'footer_description' => 'nullable|string|max:1000',
            'copyright_text' => 'required|string|max:255',
            'show_footer_brand' => 'required|boolean',
            'show_footer_links' => 'required|boolean',
            'show_footer_contact' => 'required|boolean',
            'show_footer_social' => 'required|boolean'
        ]);

        $settings = tbl_website_setting::findOrFail(1);

        $settings->footer_description = $validated['footer_description'] ?? null;
        $settings->copyright_text = $validated['copyright_text'];
        $settings->show_footer_brand = $request->boolean('show_footer_brand');
        $settings->show_footer_links = $request->boolean('show_footer_links');
        $settings->show_footer_contact = $request->boolean('show_footer_contact');
        $settings->show_footer_social = $request->boolean('show_footer_social');

        $settings->save();

        return redirect('/superadmin/websiteSettings?tab=footer')->with('success', 'Footer settings updated successfully.');
    }

    public function updateContactSettings(Request $request){
        if(!session()->has('LoggedSuperadmin')) {
            return redirect('/login');
        }

        $validated = $request->validate([
            'contact_address' => 'nullable|string|max:1000',
            'contact_phone' => 'nullable|string|max:30|regex:/^\+?[0-9 ()-]+$/',
            'contact_email' => 'nullable|email|max:255',
            'facebook_url' => 'nullable|url:https|max:500',
            'instagram_url' => 'nullable|url:https|max:500',
            'whatsapp_number' => 'nullable|string|regex:/^[1-9][0-9]{7,14}$/'
        ]);

        $settings = tbl_website_setting::findOrFail(1);

        $settings->contact_address = $validated['contact_address'] ?? null;
        $settings->contact_phone = $validated['contact_phone'] ?? null;
        $settings->contact_email = $validated['contact_email'] ?? null;
        $settings->facebook_url = $validated['facebook_url'] ?? null;
        $settings->instagram_url = $validated['instagram_url'] ?? null;
        $settings->whatsapp_number = $validated['whatsapp_number'] ?? null;

        $settings->save();

        return redirect('/superadmin/websiteSettings?tab=contact')->with('success', 'Contact and social settings updated successfully.');
    }

    public function webEditor($id){
        if(!session()->has('LoggedSuperadmin')) {
            return redirect('/login');
        }

        $page = tbl_website_page::where('page_id', $id)
            ->whereIn('page_name', [
                'Visitor Home Page',
                'Customer Home Page'
            ])->first();

        if(!$page) {
            return redirect('/superadmin/pageList')
                ->with('error', 'This page is not available for editing.');
        }

        $sections = tbl_page_section::where('page_id', $page->page_id)
            ->orderBy('order')
            ->orderBy('section_id')
            ->get();

        return view('superadmin.pageBuilder.pageBuilder', [
            'page' => $page,
            'sections' => $sections
        ]);
    }

    public function previewHomepage($id, $theme){
        if(!session()->has('LoggedSuperadmin')) {
            abort(403);
        }

        if(!in_array($theme, ['classic_tech', 'corporate', 'minimalist'], true)) {
            abort(404);
        }

        $page = tbl_website_page::where('page_id', $id)
            ->whereIn('page_name', [
                'Visitor Home Page',
                'Customer Home Page'
            ])
            ->firstOrFail();

        $userType = $page->page_name === 'Customer Home Page'
            ? 'customer'
            : 'visitor';

        $sections = tbl_page_section::where('page_id', $page->page_id)
            ->where('is_active', true)
            ->orderBy('order')
            ->orderBy('section_id')
            ->get();

        return response()->view('superadmin.pageBuilder.themePreview', [
            'page' => $page,
            'sections' => $sections,
            'theme' => $theme,
            'userType' => $userType
        ])->header('Cache-Control', 'no-store, private')
        ->header('Content-Security-Policy', "sandbox; script-src 'none'; form-action 'none'; base-uri 'none'; frame-ancestors 'self'");
    }

    public function addSection(Request $request, $pageId)
    {
        if(!session()->has('LoggedSuperadmin')) {
            return redirect('/login');
        }

        $page = tbl_website_page::where('page_id', $pageId)
            ->whereIn('page_name', [
                'Visitor Home Page',
                'Customer Home Page'
            ])
            ->firstOrFail();

        $validated = $request->validate([
            'section_type' => [
                'required',
                'string',
                \Illuminate\Validation\Rule::in(
                    array_keys(tbl_page_section::supportedSectionTypes())
                )
            ],
            'title' => 'nullable|string|max:255',
        ]);

        $type = $validated['section_type'];

        $maxOrder = tbl_page_section::where('page_id', $page->page_id)
            ->max('order') ?? 0;

        $section = new tbl_page_section();
        $section->page_id = $page->page_id;
        $section->section_type = $type;
        $section->title = $validated['title'] ?? null;
        $section->order = $maxOrder + 1;
        $section->is_active = true;
        $section->content = $this->getDefaultContent($type);
        $section->settings = [];
        $section->save();

        return redirect()->back()->with(
            'success',
            'Section added successfully!'
        );
    }

    private function getDefaultContent($type){
        if(array_key_exists($type, tbl_page_section::additionalSectionTypes())) {
            return tbl_page_section::additionalSectionDefaults($type);
        }
        
        switch($type) {
            case 'hero':
                return [
                    'title' => 'Welcome to Winsoft Solutions',
                    'subtitle' => 'Your Trusted Tech Partner',
                    'image' => 'img/banner.jpg',
                    'button_text' => 'Shop Now',
                    'button_url' => '/shop',
                    'autoplay' => true,
                    'interval' => 5000
                ];
            case 'products':
                return ['limit' => 8];
            case 'categories':
                return [
                    'limit' => 6
                ];
            case 'banner':
                return [
                    'image' => 'img/banner.jpg',
                    'link' => '#',
                    'alt' => 'Banner'
                ];
            case 'featured':
                return ['product_ids' => []];
            case 'custom_html':
                return ['html' => '<div class="custom-content"><h3>Custom Content</h3><p>Add your custom HTML here</p></div>'];
            default:
                return [];
        }
    }

    public function updateSection(Request $request, $sectionId)
    {
        if(!session()->has('LoggedSuperadmin')) {
            abort(403);
        }

        return DB::transaction(function() use ($request, $sectionId) {

            $section = tbl_page_section::where('section_id', $sectionId)
                ->whereHas('page', function($query) {
                    $query->whereIn('page_name', [
                        'Visitor Home Page',
                        'Customer Home Page'
                    ]);
                })
                ->lockForUpdate()
                ->firstOrFail();

            $content = $section->content ?? [];

            switch($section->section_type) {

                case 'products':

                    $validated = $request->validate([
                        'content' => 'required|array:limit',
                        'content.limit' => 'required|integer|min:1|max:40'
                    ]);

                    $content['limit'] =
                        (int) $validated['content']['limit'];

                    break;

                case 'categories':

                    $validated = $request->validate([
                        'content' => 'required|array:limit',
                        'content.limit' => 'required|integer|min:1|max:20'
                    ]);

                    $content['limit'] =
                        (int) $validated['content']['limit'];

                    break;

                case 'featured':

                    $validated = $request->validate([
                        'content' => 'required|array:product_ids',
                        'content.product_ids' => 'present|array|max:40',

                        'content.product_ids.*' => [
                            'required',
                            'integer',
                            'distinct',
                            \Illuminate\Validation\Rule::exists(
                                'tbl_product',
                                'product_id'
                            )->where('status', 'active')
                        ]
                    ]);

                    $content['product_ids'] = array_values(
                        $validated['content']['product_ids']
                    );

                    break;

                case 'banner':

                    $validated = $request->validate([
                        'content' => 'required|array:link,alt',
                        'content.link' => 'required|string|max:500',
                        'content.alt' => 'nullable|string|max:255'
                    ]);

                    $link = trim($validated['content']['link']);

                    $isLocalUrl =
                        str_starts_with($link, '/') &&
                        !str_starts_with($link, '//');

                    $isExternalUrl =
                        filter_var($link, FILTER_VALIDATE_URL) &&
                        in_array(
                            strtolower(parse_url($link, PHP_URL_SCHEME) ?? ''),
                            ['http', 'https'],
                            true
                        );

                    if(
                        str_contains($link, '\\') ||
                        preg_match('/[\x00-\x20\x7F]/', $link) ||
                        (!$isLocalUrl && !$isExternalUrl && $link !== '#')
                    ) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'content.link' => 'Please enter a valid banner URL.'
                        ]);
                    }

                    $content['link'] = $link;

                    $content['alt'] =
                        $validated['content']['alt'] ?? '';

                    break;

                case 'custom_html':

                    $validated = $request->validate([
                        'content' => 'required|array:html',
                        'content.html' => 'present|nullable|string|max:200000'
                    ]);

                    $content['html'] = CustomHtmlSanitizer::clean(
                        $validated['content']['html'] ?? ''
                    );

                    break;

                case 'hero':

                    return response()->json([
                        'message' => 'Please use Hero Carousel Settings.'
                    ], 422);

                default:

                    return response()->json([
                        'message' => 'Unsupported section type.'
                    ], 422);
            }

            $section->content = $content;

            $section->save();

            return response()->json([
                'success' => true,
                'message' => 'Section settings updated successfully.'
            ]);
        });
    }

    private function additionalSettingsRules(string $type): array
    {
        $rules = match($type) {
            'services' => [
                'settings' => 'required|array:items',
                'settings.items' => 'present|array|list|max:12',
                'settings.items.*' => 'required|array:id,button_url,remove_image',
                'settings.items.*.button_url' => 'required|string|max:500',
                'settings.items.*.remove_image' => 'required|boolean',
            ],

            'benefits' => [
                'settings' => 'required|array:items',
                'settings.items' => 'present|array|list|max:12',
                'settings.items.*' => 'required|array:id,icon',
                'settings.items.*.icon' => 'required|in:box,headset,shield,chat,truck,tools,check,clock',
            ],

            'brands' => [
                'settings' => 'required|array:items',
                'settings.items' => 'present|array|list|max:12',
                'settings.items.*' => 'required|array:id,link,remove_image',
                'settings.items.*.link' => 'nullable|string|max:500',
                'settings.items.*.remove_image' => 'required|boolean',
            ],

            'faq' => [
                'settings' => 'required|array:items',
                'settings.items' => 'present|array|list|max:12',
                'settings.items.*' => 'required|array:id',
            ],

            'image_text' => [
                'settings' => 'required|array:image_position,image_alt,button_url,remove_image',
                'settings.image_position' => 'required|in:left,right',
                'settings.image_alt' => 'nullable|string|max:255',
                'settings.button_url' => 'required|string|max:500',
                'settings.remove_image' => 'required|boolean',
            ],

            'stores' => [
                'settings' => 'required|array:show_all,store_ids,limit',
                'settings.show_all' => 'required|boolean',
                'settings.store_ids' => 'present|array|list|max:12',
                'settings.store_ids.*' => [
                    'required',
                    'integer',
                    'distinct',
                    \Illuminate\Validation\Rule::exists(
                        'tbl_store',
                        'store_id'
                    )->where('status', 'active')
                ],
                'settings.limit' => 'required|integer|min:1|max:12',
            ],

            'cta' => [
                'settings' => 'required|array:background_style,button_url,secondary_button_url,remove_image',
                'settings.background_style' => 'required|in:primary,dark,light',
                'settings.button_url' => 'required|string|max:500',
                'settings.secondary_button_url' => 'required|string|max:500',
                'settings.remove_image' => 'required|boolean',
            ],

            default => throw new \InvalidArgumentException('Unsupported section type.'),
        };

        if(in_array($type, ['services', 'benefits', 'brands', 'faq'], true)) {
            $rules['settings.items.*.id'] =
                'present|nullable|string|max:100|regex:/^[a-zA-Z0-9_-]+$/';
        }

        return $rules;
    }

    private function validateAdditionalSectionUrl(
        ?string $url,
        bool $optional = false
    ): ?string {
        $url = trim($url ?? '');

        if($optional && $url === '') {
            return null;
        }

        $isLocalUrl =
            str_starts_with($url, '/') &&
            !str_starts_with($url, '//');

        $isExternalUrl =
            filter_var($url, FILTER_VALIDATE_URL) &&
            in_array(
                strtolower(parse_url($url, PHP_URL_SCHEME) ?? ''),
                ['http', 'https'],
                true
            );

        if(
            str_contains($url, '\\') ||
            preg_match('/[\x00-\x20\x7F]/', $url) ||
            (!$isLocalUrl && !$isExternalUrl && $url !== '#')
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'settings' => 'Please enter a valid URL.'
            ]);
        }

        return $url;
    }

    private function uploadAdditionalSectionImage(
        \Illuminate\Http\UploadedFile $image,
        int $sectionId,
        array &$newImagePaths
    ): string {
        return app(SecureImageUploadService::class)
            ->storeAdditionalSectionImage(
                $image,
                $sectionId,
                $newImagePaths
            );
    }

    private function applyAdditionalImageSettings(
        ?string $existingImage,
        bool $removeImage,
        ?\Illuminate\Http\UploadedFile $upload,
        int $sectionId,
        array &$newImagePaths
    ): ?string {
        if($removeImage && $upload) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'image' => 'An image cannot be removed and replaced at the same time.'
            ]);
        }

        if($upload) {
            return $this->uploadAdditionalSectionImage(
                $upload,
                $sectionId,
                $newImagePaths
            );
        }

        if($removeImage) {
            return null;
        }

        return $existingImage;
    }

    private function updateAdditionalItems(
        tbl_page_section $section,
        array $content,
        array $settings,
        array $uploads,
        array &$newImagePaths
    ): array {
        $type = $section->section_type;

        $existingItems = [];

        foreach(($content['items'] ?? []) as $item) {

            $itemId = $item['id'] ?? null;

            if(!is_string($itemId) || $itemId === '') {
                continue;
            }

            if(isset($existingItems[$itemId])) {
                abort(409, 'Duplicate existing item ID detected.');
            }

            $existingItems[$itemId] = $item;
        }

        foreach($uploads as $index => $upload) {

            if(
                !in_array($type, ['services', 'brands'], true) ||
                !array_key_exists($index, $settings['items'])
            ) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'item_images' => 'Invalid item image upload.'
                ]);
            }
        }

        $items = [];
        $usedIds = [];

        foreach($settings['items'] as $index => $row) {

            $itemId = $row['id'] ?? null;

            if($itemId !== null) {

                if(
                    !isset($existingItems[$itemId]) ||
                    isset($usedIds[$itemId])
                ) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'settings' => 'Invalid or duplicate item ID.'
                    ]);
                }

                $item = $existingItems[$itemId];

                $usedIds[$itemId] = true;

            } else {

                $item = tbl_page_section::newAdditionalItem($type);
            }

            switch($type) {

                case 'services':

                    $item['button_url'] =
                        $this->validateAdditionalSectionUrl(
                            $row['button_url']
                        );

                    $item['image'] =
                        $this->applyAdditionalImageSettings(
                            $item['image'] ?? null,
                            (bool) $row['remove_image'],
                            $uploads[$index] ?? null,
                            $section->section_id,
                            $newImagePaths
                        );

                    break;

                case 'benefits':

                    $item['icon'] = $row['icon'];

                    break;

                case 'brands':

                    $item['link'] =
                        $this->validateAdditionalSectionUrl(
                            $row['link'] ?? null,
                            true
                        );

                    $item['image'] =
                        $this->applyAdditionalImageSettings(
                            $item['image'] ?? null,
                            (bool) $row['remove_image'],
                            $uploads[$index] ?? null,
                            $section->section_id,
                            $newImagePaths
                        );

                    break;

                case 'faq':

                    break;
            }

            $items[] = $item;
        }

        return $items;
    }

    public function updateAdditionalSettings(
        Request $request,
        $sectionId
    ) {
        if(!session()->has('LoggedSuperadmin')) {
            abort(403);
        }

        $validated = $request->validate([
            'revision' => 'required|string|regex:/^[a-f0-9]{64}$/',
            'settings' => 'required|string|json|max:30000',

            'image' => 'nullable|'.SecureImageUploadService::SECTION_RULES,

            'item_images' => 'sometimes|array|max:12',

            'item_images.*' => 'required|'.SecureImageUploadService::SECTION_RULES,
        ]);

        $settings = json_decode(
            $validated['settings'],
            true
        );

        $newImagePaths = [];

        try {

            return DB::transaction(function() use (
                $request,
                $sectionId,
                $validated,
                $settings,
                &$newImagePaths
            ) {

                $section = tbl_page_section::where(
                    'section_id',
                    $sectionId
                )
                    ->whereIn(
                        'section_type',
                        array_keys(
                            tbl_page_section::additionalSectionTypes()
                        )
                    )
                    ->whereHas('page', function($query) {
                        $query->whereIn('page_name', [
                            'Visitor Home Page',
                            'Customer Home Page'
                        ]);
                    })
                    ->lockForUpdate()
                    ->firstOrFail();

                if(!hash_equals(
                    $section->additionalSettingsRevision(),
                    $validated['revision']
                )) {
                    abort(
                        409,
                        'Section content has changed. Please reopen the editor.'
                    );
                }

                $type = $section->section_type;

                $validatedSettings =
                    \Illuminate\Support\Facades\Validator::make(
                        ['settings' => $settings],
                        $this->additionalSettingsRules($type)
                    )->validate();

                $settings = $validatedSettings['settings'];

                $oldContent = $section->content ?? [];

                $content = array_replace(
                    tbl_page_section::additionalSectionDefaults($type),
                    $oldContent
                );

                $image = $request->file('image');
                $itemImages = $request->file('item_images', []);

                if(
                    $image &&
                    !in_array($type, ['image_text', 'cta'], true)
                ) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'image' => 'This section does not support a single image upload.'
                    ]);
                }

                if(
                    !empty($itemImages) &&
                    !in_array($type, ['services', 'brands'], true)
                ) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'item_images' => 'This section does not support item image uploads.'
                    ]);
                }

                switch($type) {

                    case 'services':
                    case 'benefits':
                    case 'brands':
                    case 'faq':

                        $content['items'] =
                            $this->updateAdditionalItems(
                                $section,
                                $content,
                                $settings,
                                $itemImages,
                                $newImagePaths
                            );

                        break;

                    case 'image_text':

                        $content['image_position'] =
                            $settings['image_position'];

                        $content['image_alt'] =
                            $settings['image_alt'] ?? '';

                        $content['button_url'] =
                            $this->validateAdditionalSectionUrl(
                                $settings['button_url']
                            );

                        $content['image'] =
                            $this->applyAdditionalImageSettings(
                                $content['image'] ?? null,
                                (bool) $settings['remove_image'],
                                $image,
                                $section->section_id,
                                $newImagePaths
                            );

                        break;

                    case 'stores':

                        $content['show_all'] =
                            (bool) $settings['show_all'];

                        $content['store_ids'] =
                            $content['show_all']
                                ? []
                                : array_values(
                                    array_map('intval', $settings['store_ids'])
                                );

                        $content['limit'] =
                            (int) $settings['limit'];

                        break;

                    case 'cta':

                        $content['background_style'] =
                            $settings['background_style'];

                        $content['button_url'] =
                            $this->validateAdditionalSectionUrl(
                                $settings['button_url']
                            );

                        $content['secondary_button_url'] =
                            $this->validateAdditionalSectionUrl(
                                $settings['secondary_button_url']
                            );

                        $content['image'] =
                            $this->applyAdditionalImageSettings(
                                $content['image'] ?? null,
                                (bool) $settings['remove_image'],
                                $image,
                                $section->section_id,
                                $newImagePaths
                            );

                        break;
                }

                $section->content = $content;

                $section->save();

                app(SecureImageDeletionService::class)
                    ->scheduleSectionCleanup(
                        $section->section_id,
                        $oldContent,
                        $content
                    );

                return response()->json([
                    'success' => true,
                    'message' => 'Section settings updated successfully.',
                    'revision' => $section->additionalSettingsRevision(),
                ]);
            });

        } catch(\Throwable $e) {

            foreach($newImagePaths as $path) {
                app(SecureImageDeletionService::class)
                    ->deleteIfUnreferenced($path);
            }

            throw $e;
        }
    }

    public function updateHeroCarousel(Request $request, $sectionId)
    {
        if(!session()->has('LoggedSuperadmin')) {
            abort(403);
        }

        $validated = $request->validate([
            'current_images' => 'required|array|min:1|max:6',
            'current_images.*' => 'required|string|max:255',

            'slides' => 'required|array|min:1|max:6',
            'slides.*' => [
                'required',
                'string',
                'distinct:strict',
                'regex:/^(existing|upload):[0-5]$/'
            ],

            'uploads' => 'sometimes|array|max:6',
            'uploads.*' => 'required|'.SecureImageUploadService::SECTION_RULES,

            'button_url' => 'required|string|max:500',
            'autoplay' => 'required|boolean',
            'interval' => 'required|integer|min:3000|max:15000'
        ]);

        $buttonUrl = trim($validated['button_url']);

        $isLocalUrl =
            str_starts_with($buttonUrl, '/') &&
            !str_starts_with($buttonUrl, '//');

        $isExternalUrl =
            filter_var($buttonUrl, FILTER_VALIDATE_URL) &&
            in_array(
                strtolower(parse_url($buttonUrl, PHP_URL_SCHEME) ?? ''),
                ['http', 'https'],
                true
            );

        if(
            str_contains($buttonUrl, '\\') ||
            preg_match('/[\x00-\x20\x7F]/', $buttonUrl) ||
            (!$isLocalUrl && !$isExternalUrl && $buttonUrl !== '#')
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'button_url' => 'Please enter a valid button URL.'
            ]);
        }

        $uploads = array_values($request->file('uploads', []));

        $newImagePaths = [];

        try {
            return DB::transaction(function() use (
                $request,
                $validated,
                $sectionId,
                $buttonUrl,
                $uploads,
                &$newImagePaths
            ) {
                $section = tbl_page_section::where('section_id', $sectionId)
                    ->where('section_type', 'hero')
                    ->whereHas('page', function($query) {
                        $query->whereIn('page_name', [
                            'Visitor Home Page',
                            'Customer Home Page'
                        ]);
                    })
                    ->lockForUpdate()
                    ->firstOrFail();

                $existingImages = $section->heroImages();

                if(array_values($validated['current_images']) !== $existingImages) {
                    abort(409, 'Banner images have changed. Please refresh the editor.');
                }

                $images = [];
                $usedUploads = [];

                foreach($validated['slides'] as $slide) {
                    [$type, $index] = explode(':', $slide);

                    $index = (int) $index;

                    if($type === 'existing') {
                        if(!isset($existingImages[$index])) {
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                'slides' => 'Invalid existing banner image.'
                            ]);
                        }

                        $images[] = $existingImages[$index];

                        continue;
                    }

                    if(!isset($uploads[$index])) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'slides' => 'Invalid uploaded banner image.'
                        ]);
                    }

                    $imagePath = app(SecureImageUploadService::class)
                        ->storeHeroBannerImage(
                            $uploads[$index],
                            $section->section_id,
                            $newImagePaths
                        );

                    $images[] = $imagePath;

                    $usedUploads[] = $index;
                }

                if(count($usedUploads) !== count($uploads)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'uploads' => 'Uploaded images must be included in the slide list.'
                    ]);
                }

                $oldContent = $section->content ?? [];

                $content = $oldContent;

                $content['images'] = array_values($images);

                $content['image'] = $images[0];

                $content['button_url'] = $buttonUrl;

                $content['autoplay'] = $request->boolean('autoplay');

                $content['interval'] = (int) $validated['interval'];

                $section->content = $content;

                $section->save();

                app(SecureImageDeletionService::class)
                    ->scheduleSectionCleanup(
                        $section->section_id,
                        $oldContent,
                        $content
                    );

                return response()->json([
                    'success' => true,
                    'message' => 'Hero carousel updated successfully.',
                    'images' => $content['images']
                ]);
            });
        } catch(\Throwable $e) {
            foreach($newImagePaths as $path) {
                app(SecureImageDeletionService::class)
                    ->deleteIfUnreferenced($path);
            }

            throw $e;
        }
    }

    public function updateInlineImage(Request $request, $sectionId){
        if(!session()->has('LoggedSuperadmin')) {
            abort(403);
        }

        $request->validate([
            'image' => 'required|'.SecureImageUploadService::SECTION_RULES
        ]);

        $image = $request->file('image');

        $newImagePath = null;
        $newImagePaths = [];

        try {
            DB::transaction(function () use ($sectionId, $image, &$newImagePath, &$newImagePaths) {
                $section = tbl_page_section::where('section_id', $sectionId)
                    ->whereIn('section_type', ['hero', 'banner'])
                    ->where('is_active', true)
                    ->whereHas('page', function ($query) {
                        $query->whereIn('page_name', [
                            'Visitor Home Page',
                            'Customer Home Page'
                        ]);
                    })
                    ->lockForUpdate()
                    ->firstOrFail();

                $newImagePath = app(SecureImageUploadService::class)
                    ->storeHeroBannerImage(
                        $image,
                        $section->section_id,
                        $newImagePaths
                    );

                $oldContent = $section->content ?? [];

                $content = $oldContent;

                if($section->section_type === 'hero') {
                    $images = $section->heroImages();

                    $images[0] = $newImagePath;

                    $content['images'] = array_values(array_unique($images));
                    $content['image'] = $newImagePath;
                } else {
                    $content['image'] = $newImagePath;
                }

                $section->content = $content;
                $section->save();
                app(SecureImageDeletionService::class)
                    ->scheduleSectionCleanup(
                        $section->section_id,
                        $oldContent,
                        $content
                    );
            });
        } catch(\Throwable $e) {
            foreach($newImagePaths as $path) {
                app(SecureImageDeletionService::class)
                    ->deleteIfUnreferenced($path);
            }

            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => 'Section image updated successfully.',
            'image_path' => $newImagePath,
            'image_url' => asset($newImagePath)
        ]);
    }

    public function updateInlineSection(Request $request, $sectionId){
        if(!session()->has('LoggedSuperadmin')) {
            abort(403);
        }

        return DB::transaction(function () use ($request, $sectionId) {
            $section = tbl_page_section::where('section_id', $sectionId)
                ->whereHas('page', function ($query) {
                    $query->whereIn('page_name', [
                        'Visitor Home Page',
                        'Customer Home Page'
                    ]);
                })
                ->lockForUpdate()
                ->firstOrFail();

            if(array_key_exists(
                $section->section_type,
                tbl_page_section::additionalSectionTypes()
            )) {
                return $this->updateAdditionalInlineSection($request, $section);
            }

            $allowedFields = match($section->section_type) {
                'hero' => ['title', 'subtitle', 'button_text'],
                'products', 'categories', 'featured' => ['heading'],
                default => [],
            };

            if(empty($allowedFields)) {
                return response()->json([
                    'message' => 'This section does not support inline text editing.'
                ], 422);
            }

            $rules = [
                'fields' => 'required|array:'.implode(',', $allowedFields).'|min:1',
            ];

            foreach($allowedFields as $field) {
                $rules['fields.'.$field] = match($field) {
                    'subtitle' => 'sometimes|nullable|string|max:1000',
                    'button_text' => 'sometimes|required|string|max:100',
                    default => 'sometimes|required|string|max:255',
                };
            }

            $validated = $request->validate($rules);
            $content = $section->content ?? [];
            $savedFields = [];

            foreach($validated['fields'] as $field => $value) {
                $value = trim($value ?? '');

                if($field === 'heading') {
                    $section->title = $value;
                } else {
                    $content[$field] = $value;
                }

                $savedFields[$field] = $value;
            }

            $section->content = $content;
            $section->save();

            return response()->json([
                'success' => true,
                'message' => 'Section text updated successfully.',
                'fields' => $savedFields,
            ]);
        });
    }

    private function updateAdditionalInlineSection(
        Request $request,
        tbl_page_section $section
    ) {
        if(!$section->is_active) {
            return response()->json([
                'message' => 'Hidden sections cannot be edited.'
            ], 422);
        }

        $validated = $request->validate([
            'fields' => 'required|array|min:1|max:100',
        ]);

        $type = $section->section_type;

        $content = array_replace(
            tbl_page_section::additionalSectionDefaults($type),
            $section->content ?? []
        );

        $allowedFields = match($type) {
            'services', 'benefits', 'brands', 'stores', 'faq' => [
                'heading' => 255,
                'subtitle' => 1000,
            ],

            'image_text' => [
                'heading' => 255,
                'description' => 2000,
                'button_text' => 100,
            ],

            'cta' => [
                'heading' => 255,
                'description' => 2000,
                'button_text' => 100,
                'secondary_button_text' => 100,
            ],

            default => [],
        };

        $itemFields = match($type) {
            'services' => [
                'title' => 255,
                'description' => 1000,
                'button_text' => 100,
            ],

            'benefits' => [
                'title' => 255,
                'description' => 1000,
            ],

            'brands' => [
                'name' => 150,
            ],

            'faq' => [
                'question' => 255,
                'answer' => 2000,
            ],

            default => [],
        };

        $itemTargets = [];
        $seenIds = [];

        foreach(($content['items'] ?? []) as $index => $item) {

            $itemId = $item['id'] ?? null;

            if(
                !is_string($itemId) ||
                !preg_match('/^[a-zA-Z0-9_-]{1,100}$/', $itemId)
            ) {
                continue;
            }

            if(isset($seenIds[$itemId])) {
                return response()->json([
                    'message' => 'Duplicate item ID detected.'
                ], 422);
            }

            $seenIds[$itemId] = true;

            foreach($itemFields as $fieldName => $maxLength) {
                $field = 'items.'.$itemId.'.'.$fieldName;

                $allowedFields[$field] = $maxLength;

                $itemTargets[$field] = [
                    'index' => $index,
                    'key' => $fieldName,
                ];
            }
        }

        $savedFields = [];

        foreach($validated['fields'] as $field => $value) {

            if(!is_string($field) || !array_key_exists($field, $allowedFields)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'fields' => ['An unsupported field was submitted.']
                ]);
            }

            if(!is_string($value)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'fields' => ['All editable values must be text.']
                ]);
            }

            $value = trim($value);

            if(
                $value === '' ||
                mb_strlen($value) > $allowedFields[$field]
            ) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'fields' => ['The text is empty or exceeds the allowed length.']
                ]);
            }

            if($field === 'heading') {

                $section->title = $value;

            } elseif(isset($itemTargets[$field])) {

                $target = $itemTargets[$field];

                $content['items'][$target['index']][$target['key']] = $value;

            } else {

                $content[$field] = $value;
            }

            $savedFields[$field] = $value;
        }

        $section->content = $content;
        $section->save();

        return response()->json([
            'success' => true,
            'message' => 'Section text updated successfully.',
            'fields' => $savedFields,
        ]);
    }

    public function reorderSections(Request $request)
    {
        if (!$this->canManageStaff()) {
            abort(403);
        }

        $validated = $request->validate([
            'page_id' => 'required|integer|min:1',
            'order' => 'required|array|list|min:1',
            'order.*' => 'required|integer|min:1|distinct'
        ]);

        return DB::transaction(function () use ($validated) {

            $page = tbl_website_page::where(
                'page_id',
                $validated['page_id']
            )
                ->whereIn('page_name', [
                    'Visitor Home Page',
                    'Customer Home Page'
                ])
                ->lockForUpdate()
                ->firstOrFail();

            $existingIds = tbl_page_section::where(
                'page_id',
                $page->page_id
            )
                ->lockForUpdate()
                ->pluck('section_id')
                ->map(fn ($id) => (string) $id)
                ->all();

            $submittedIds = array_map(
                'strval',
                $validated['order']
            );

            $sortedExisting = $existingIds;
            $sortedSubmitted = $submittedIds;

            sort($sortedExisting, SORT_STRING);
            sort($sortedSubmitted, SORT_STRING);

            if ($sortedExisting !== $sortedSubmitted) {

                return response()->json([
                    'message' =>
                        'The page sections have changed. Please refresh the page.'
                ], 409);
            }

            foreach ($submittedIds as $position => $sectionId) {

                tbl_page_section::where('section_id', $sectionId)
                    ->where('page_id', $page->page_id)
                    ->update([
                        'order' => $position + 1
                    ]);
            }

            return response()->json([
                'success' => 'Sections reordered successfully!'
            ]);
        });
    }

    public function deleteSection($sectionId){
        if(!session()->has('LoggedSuperadmin')) {
            return redirect('/login');
        }

        return DB::transaction(function() use ($sectionId) {
            $section = tbl_page_section::where('section_id', $sectionId)
                ->whereHas('page', function($query) {
                    $query->whereIn('page_name', [
                        'Visitor Home Page',
                        'Customer Home Page'
                    ]);
                })
                ->lockForUpdate()
                ->first();

            if(!$section) {
                return response()->json([
                    'error' => 'Section not found'
                ], 404);
            }

            $oldContent = $section->content ?? [];

            $section->delete();

            app(SecureImageDeletionService::class)
                ->scheduleSectionCleanup(
                    (int) $sectionId,
                    $oldContent
                );

            return response()->json([
                'success' => 'Section deleted successfully!'
            ]);
        });
    }

    public function getSectionEditor($sectionId)
    {
        if(!session()->has('LoggedSuperadmin')) {
            abort(403);
        }

        $section = tbl_page_section::where('section_id', $sectionId)
            ->whereHas('page', function($query) {
                $query->whereIn('page_name', [
                    'Visitor Home Page',
                    'Customer Home Page'
                ]);
            })
            ->firstOrFail();
        
        if(array_key_exists(
            $section->section_type,
            tbl_page_section::additionalSectionTypes()
        )) {

            $stores = collect();

            if($section->section_type === 'stores') {
                $stores = tbl_store::where('status', 'active')
                    ->orderBy('display_order')
                    ->orderBy('store_id')
                    ->get([
                        'store_id',
                        'store_name',
                        'city',
                        'state'
                    ]);
            }

            return view(
                'superadmin.pageBuilder.partials.additional_section_editor',
                [
                    'section' => $section,
                    'stores' => $stores,
                ]
            );
        }

        $products = collect();

        if($section->section_type === 'featured') {
            $products = tbl_product::where('status', 'active')
                ->orderBy('name')
                ->get([
                    'product_id',
                    'name',
                    'price'
                ]);
        }

        return view('superadmin.pageBuilder.partials.section_editor', [
            'section' => $section,
            'products' => $products
        ]);
    }

    public function toggleSection($sectionId){
        if(!session()->has('LoggedSuperadmin')) {
            return redirect('/login');
        }

        $section = tbl_page_section::find($sectionId);
        if($section) {
            $section->is_active = !$section->is_active;
            $section->save();
            return response()->json(['success' => 'Section toggled successfully!']);
        }

        return response()->json(['error' => 'Section not found'], 404);
    }

    public function generateEditableHTML($content){
        // Match all HTML opening tags
        $pattern = '/<(h[1-5]|p|label|a|span|td|[a-zA-Z]+[^>]*\bword\b[^>]*)([^>]*)>/';
    
        // Replace each opening tag with the same tag and the contenteditable attribute added
        $editableContent = preg_replace($pattern, '<$1$2 contenteditable="true">', $content);
    
        // Replace <a><img> tags with <img> tags only
        $editableContent = preg_replace('/<a[^>]*><img([^>]*)><\/a>/', '<img$1>', $editableContent);

        // Remove the "fixed-top" class from the generated HTML
        $editableContent = str_replace('fixed-top', '', $editableContent);

        $search = '/(<table[^>]*id="acceptancLetterDetailsTable"[^>]*)([^>]*contenteditable="true"[^>]*)(>.*?<\/table>)/s';

        $editableContent = preg_replace_callback($search, function($matches) {
            $tableHtml = $matches[1] . str_replace(' contenteditable="true"', '', $matches[2]) . $matches[3];
            $tableHtml = str_replace(' contenteditable="true"', '', $tableHtml);
            return $tableHtml;
        }, $editableContent);

        $search = '/(<div[^>]*class="acceptanceLetter"[^>]*)([^>]*)contenteditable="true"([^>]*>.*?<\/div>)/s';

        $editableContent = preg_replace_callback($search, function($matches) {
            $divHtml = $matches[1] . $matches[2] . $matches[3];
            return $divHtml;
        }, $editableContent);

        $search = '/(<div[^>]*id="editContainer"[^>]*)([^>]*)contenteditable="true"([^>]*>.*?<\/div>)/s';

        $editableContent = preg_replace_callback($search, function($matches) {
            $divHtml = $matches[1] . $matches[2] . $matches[3];
            return $divHtml;
        }, $editableContent);

        $search = '/(<div[^>]*)([^>]*)contenteditable="true"([^>]*>.*?<\/div>)/s';

        $editableContent = preg_replace_callback($search, function($matches) {
            $divHtml = $matches[1] . $matches[2] . $matches[3];
            return $divHtml;
        }, $editableContent);

        $search = '/(<div[^>]*)([^>]*)style="[^"]*"[^>]*contenteditable="true"([^>]*>.*?<\/div>)/s';

        $editableContent = preg_replace_callback($search, function($matches) {
            $divHtml = $matches[1] . $matches[2] . $matches[3];
            return $divHtml;
        }, $editableContent);

        $search = '/(<main[^>]*)([^>]*)contenteditable="true"([^>]*>.*?<\/main>)/s';

        $editableContent = preg_replace_callback($search, function($matches) {
            $divHtml = $matches[1] . $matches[2] . $matches[3];
            return $divHtml;
        }, $editableContent);
    
        return $editableContent;
    }

    private function removeContentEditable($content){
        // Remove the contenteditable attribute from all elements
        $pattern = '/\s*contenteditable="true"/';
        $updatedContent = preg_replace($pattern, '', $content);
    
        return $updatedContent;
    }

    public function serviceRequestList(Request $request){
        if(!$this->canManageStaff()) {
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

        if (
            !is_string($status) ||
            !in_array($status, $allowedStatuses, true)
        ) {
            $status = 'all';
        }

        $query = tbl_service_request::with('user', 'technician');

        if($status !== 'all') {
            $query->where('status', $status);
        }

        $requests = $query->orderBy('created_at', 'desc')->get();
        $technicians = tbl_user::where('role', 'technician')->where('status', 'active')->orderBy('name')->get();

        $counts = [
            'all' => tbl_service_request::count(),
            'pending' => tbl_service_request::where('status', 'pending')->count(),
            'confirmed' => tbl_service_request::where('status', 'confirmed')->count(),
            'in-progress' => tbl_service_request::where('status', 'in-progress')->count(),
            'completed' => tbl_service_request::where('status', 'completed')->count(),
            'cancelled' => tbl_service_request::where('status', 'cancelled')->count()
        ];

        return view('superadmin.serviceRequestListPage.serviceRequestListPage', [
            'requests' => $requests,
            'technicians' => $technicians,
            'current_status' => $status,
            'counts' => $counts
        ]);
    }

    public function assignTechnician(Request $request, $id){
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

        if(!$this->canManageStaff()) {
            return redirect('/login');
        }

        $validated = $request->validate([
            'expected_status' => [
                'required',
                'string',
                'in:pending,confirmed,in-progress'
            ],

            'technician_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                'max:'.PHP_INT_MAX,
                'regex:/\A[1-9][0-9]*\z/',
                'exists:tbl_user,user_id'
            ],

            'quotation' => [
                'bail',
                'nullable',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:99999999.99'
            ]

        ]);

        return DB::transaction(function() use ($validated, $id) {

            $technician = tbl_user::where(
                    'user_id',
                    $validated['technician_id']
                )
                ->where('role', 'technician')
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if(!$technician) {
                return redirect()->back()->with(
                    'error',
                    'Invalid technician selected.'
                );
            }

            $serviceRequest = tbl_service_request::where('request_id', $id)
                ->lockForUpdate()
                ->first();

            if(!$serviceRequest) {
                return redirect()->back()->with(
                    'error',
                    'Service request not found.'
                );
            }

            if ($serviceRequest->status !== $validated['expected_status']) {
                return redirect()->back()->with(
                    'error',
                    'This service request has changed. Please review its latest status.'
                );
            }

            if (!in_array(
                $serviceRequest->status,
                ['pending', 'confirmed', 'in-progress'],
                true
            )) {
                return redirect()->back()->with(
                    'error',
                    'This service request cannot be reassigned.'
                );
            }

            $serviceRequest->technician_id = $technician->user_id;

            if ($serviceRequest->status !== 'in-progress') {

                if (isset($validated['quotation'])) {
                    $serviceRequest->quotation = $validated['quotation'];
                }

                $serviceRequest->status = 'confirmed';
            }

            $serviceRequest->save();

            return redirect()->back()->with(
                'success',
                'Technician assigned successfully!'
            );
        });
    }

    public function cancelServiceRequest($id)
    {
        if (!$this->canManageStaff()) {
            return redirect('/login');
        }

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

        $updated = tbl_service_request::where(
            'request_id',
            $id
        )
            ->whereIn('status', [
                'pending',
                'confirmed'
            ])
            ->update([
                'status' => 'cancelled'
            ]);

        if (!$updated) {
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

    public function orderList(Request $request){
        if(!$this->canManageStaff()) {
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

        return view('superadmin.orderListPage.orderListPage', [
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

    public function updateOrderStatus(Request $request, $id){
        if(!$this->canManageStaff()) {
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

            // Prevent fulfilment while an order requires review
            $requiresPaymentReview =
                OrderPaymentService::reviewOrderIds()
                    ->where(
                        'tbl_order.order_id',
                        $order->order_id
                    )
                    ->exists();

            if ($requiresPaymentReview) {

                return back()->with(
                    'error',
                    'This order requires payment review and cannot be processed.'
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

    public function storeList(){
        if(!session()->has('LoggedSuperadmin')) {
            return redirect('/login');
        }

        $stores = tbl_store::withCount('serviceRequests')
            ->orderBy('display_order')
            ->orderBy('store_id')
            ->get();

        $stats = [
            'total' => $stores->count(),
            'active' => $stores->where('status', 'active')->count(),
            'inactive' => $stores->where('status', 'inactive')->count(),
            'bookable' => $stores->where('status', 'active')->where('accept_service_booking', true)->count()
        ];

        return view('superadmin.storeListPage.storeListPage', [
            'stores' => $stores,
            'stats' => $stats
        ]);
    }

    public function addStore(){
        if(!session()->has('LoggedSuperadmin')) {
            return redirect('/login');
        }

        $store = new tbl_store([
            'store_type' => 'branch',
            'state' => 'Johor',
            'opening_time' => '09:15:00',
            'closing_time' => '18:00:00',
            'operating_days' => [1, 2, 3, 4, 5, 6],
            'accept_service_booking' => true,
            'status' => 'active',
            'display_order' => (tbl_store::max('display_order') ?? 0) + 1
        ]);

        return view('superadmin.storeFormPage.storeFormPage', [
            'store' => $store,
            'isEdit' => false
        ]);
    }

    public function editStore($id){
        if(!session()->has('LoggedSuperadmin')) {
            return redirect('/login');
        }

        $store = tbl_store::findOrFail($id);

        return view('superadmin.storeFormPage.storeFormPage', [
            'store' => $store,
            'isEdit' => true
        ]);
    }

    private function validateStore(Request $request){
        $validated = $request->validate([
            'store_name' => 'required|string|max:150',
            'store_type' => 'required|in:headquarters,branch',
            'image' => 'nullable|'.SecureImageUploadService::STORE_RULES,
            'address' => 'required|string|max:1000',
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'postcode' => 'required|digits:5',
            'phone_number' => 'nullable|string|max:30|regex:/^\+?[0-9 ()-]+$/',
            'email' => 'nullable|email|max:255',
            'opening_time' => 'required|date_format:H:i',
            'closing_time' => 'required|date_format:H:i|after:opening_time',
            'operating_days' => 'required|array|min:1|max:7',
            'operating_days.*' => 'required|integer|between:1,7|distinct',
            'map_url' => 'nullable|url:https|max:500',
            'accept_service_booking' => 'required|boolean',
            'status' => 'required|in:active,inactive',
            'display_order' => 'required|integer|min:0|max:999999'
        ]);

        $validated['operating_days'] = array_map('intval', $validated['operating_days']);
        sort($validated['operating_days']);

        $validated['accept_service_booking'] = $request->boolean('accept_service_booking');

        unset($validated['image']);

        return $validated;
    }

    public function saveStore(Request $request){
        if(!session()->has('LoggedSuperadmin')) {
            return redirect('/login');
        }

        $validated = $this->validateStore($request);
        $imagePath = null;

        try {
            if($request->hasFile('image')) {
                $imagePath = $this->uploadStoreImage($request->file('image'));
            }

            $validated['image'] = $imagePath;

            tbl_store::create($validated);
        } catch(\Throwable $e) {
            $this->deleteStoreImage($imagePath);
            report($e);

            return redirect()->back()->withInput()->with('error', 'Unable to create store. Please try again.');
        }

        return redirect('/superadmin/storeList')->with('success', 'New store added successfully.');
    }

    public function updateStore(Request $request, $id){
        if(!session()->has('LoggedSuperadmin')) {
            return redirect('/login');
        }

        $store = tbl_store::findOrFail($id);
        $validated = $this->validateStore($request);
        $newImage = null;

        try {
            if($request->hasFile('image')) {
                $newImage = $this->uploadStoreImage($request->file('image'));
            }

            $oldImage = DB::transaction(function() use ($id, $validated, $newImage) {
                $store = tbl_store::where('store_id', $id)->lockForUpdate()->firstOrFail();
                $oldImage = $store->image;

                $store->fill($validated);

                if($newImage) {
                    $store->image = $newImage;
                }

                $store->save();

                return $oldImage;
            });
        } catch(\Throwable $e) {
            $this->deleteStoreImage($newImage);
            report($e);

            return redirect()->back()->withInput()->with('error', 'Unable to update store. Please try again.');
        }

        if($newImage) {
            $this->deleteStoreImage($oldImage);
        }

        return redirect('/superadmin/storeList')->with('success', 'Store information updated successfully.');
    }

    public function updateStoreStatus(Request $request, $id){
        if(!session()->has('LoggedSuperadmin')) {
            return redirect('/login');
        }

        $validated = $request->validate([
            'status' => 'required|in:active,inactive'
        ]);

        $store = tbl_store::findOrFail($id);
        $store->status = $validated['status'];
        $store->save();

        $message = $store->status === 'active' ? 'Store activated successfully.' : 'Store deactivated successfully.';

        return redirect('/superadmin/storeList')->with('success', $message);
    }

    private function uploadStoreImage($image){
        return app(SecureImageUploadService::class)->storeLocationImage($image);
    }

    private function deleteStoreImage($path){
        app(SecureImageDeletionService::class)
            ->deleteIfUnreferenced($path);
    }

    private function canManageStaff(){
        if(!session()->has('LoggedSuperadmin')) {
            return false;
        }

        return tbl_user::where('user_id', session('LoggedUserId'))
            ->where('email', session('LoggedSuperadmin'))
            ->where('role', 'admin')
            ->where('status', 'active')
            ->exists();
    }

    public function themeManagement(){
        if(!$this->canManageStaff()) {
            return redirect('/login');
        }

        $settings = tbl_website_setting::findOrFail(1);
        $themes = config('themes.templates', []);

        return view('superadmin.themePage.themePage', [
            'themes' => $themes,
            'currentTheme' => $settings->theme_key
        ]);
    }

    public function updateTheme(Request $request){
        if(!$this->canManageStaff()) {
            return redirect('/login');
        }

        $themes = config('themes.templates', []);

        $validated = $request->validate([
            'theme' => [
                'required',
                'string',
                \Illuminate\Validation\Rule::in(array_keys($themes))
            ]
        ]);

        $theme = $validated['theme'];

        if(empty($themes[$theme]['ready'])) {
            return redirect('/superadmin/themeManagement')
                ->with('error', 'This template is not ready to be published.');
        }

        $settings = tbl_website_setting::findOrFail(1);
        $settings->active_theme = $theme;
        $settings->save();

        return redirect('/superadmin/themeManagement')
            ->with('success', $themes[$theme]['name'].' has been applied successfully.');
    }
}