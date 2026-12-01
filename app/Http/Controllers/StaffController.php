<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\tbl_order;
use App\Models\tbl_product;
use App\Models\tbl_category;

class StaffController extends Controller
{
    //
    public function updateOrderStatus(Request $request, $id){
        if(!session()->has('LoggedStaff')) {
            return redirect('/login');
        }
        $order = tbl_order::find($id);

        if(!$order) {
            return redirect()->back()->with('error', 'Order not found');
        }

        $newStatus = $request->input('status');
        $trackingNumber = $request->input('tracking_number');
        
        $order->status = $newStatus;
        if($newStatus == 'shipped' && $trackingNumber) {
            $order->tracking_number = $trackingNumber;
        }
        $order->save();
        
        return redirect()->back()->with('success', 'Order status updated successfully!');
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
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048'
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
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048'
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

    public function categoryList(){
        if(!session()->has('LoggedStaff')) {
            return redirect('/login');
        }
        
        $categories = tbl_category::all();
        
        foreach($categories as $category) {
            $category->product_count = tbl_product::where('category_id', $category->category_id)->count();
        }
        
        return view('staff.categoryListPage.categoryListPage', ['categories' => $categories]);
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
    
        $request->validate([
            'name' => 'required|string|max:100|unique:tbl_category,name',
            'status' => 'required|in:active,inactive'
        ]);
        
        $category = new tbl_category();
        $category->name = $request->name;
        $category->status = $request->status;
        $category->save();
        
        return redirect('/staff/categoryList')->with('success', 'Category added successfully!');
    }

    public function deleteCategory($id){
        if(!session()->has('LoggedStaff')) {
            return redirect('/login');
        }

        $category = tbl_category::find($id);

        if(!$category) {
            return redirect('/staff/categories')->with('error', 'Category not found');
        }

        $productCount = tbl_product::where('category_id', $id)->count();
        if($productCount > 0) {
            return redirect('/staff/categoryList')->with('error', 'Cannot delete category. It contains ' . $productCount . ' product(s). Reassign them first.');
        }

        $category->delete();

        return redirect('/staff/categoryList')->with('success','Category deleted successfully!');
    }

    public function editCategory($id){
        if(!session()->has('LoggedStaff')) {
            return redirect('/login');
        }

        $category = tbl_category::find($id);

        if(!$category) {
            return redirect('/staff/categoryList')->with('error', 'Category not found');
        }

        $productCount = tbl_product::where('category_id', $id)->count();
        $products = tbl_product::where('category_id', $id)->get();

        return view('staff.editCategoryPage.editCategoryPage', [
            'category' => $category,
            'productCount' => $productCount,
            'products' => $products
        ]);
    }

    public function updateCategory(Request $request, $id){
        if(!session()->has('LoggedStaff')) {
            return redirect('/login');
        }

        $category = tbl_category::find($id);

        if(!$category) {
            return redirect('/staff/categoryList')->with('error', 'Category not found');
        }

        $request->validate([
            'name' => 'required|string|max:100|unique:tbl_category,name,' . $id . ',category_id',
            'status' => 'required|in:active,inactive'
        ]);

        $category->name = $request->name;
        $category->status = $request->status;
        $category->save();

        return redirect('/staff/categoryList')->with('success', 'Category updated successfully!');
    }

    public function removeProductFromCategory($productId){
        if(!session()->has('LoggedStaff')) {
            return redirect('/login');
        }

        $product = tbl_product::find($productId);

        if($product) {
            $product->category_id = null;
            $product->save();
            return redirect()->back()->with('success', 'Product removed from category successfully!');
        }

        return redirect()->back()->with('error', 'Product not found');
    }
}
