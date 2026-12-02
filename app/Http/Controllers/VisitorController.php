<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\tbl_product;
use App\Models\tbl_category;

class VisitorController extends Controller
{
    //
    public function shop(Request $request){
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
            return redirect('/shop')->with('error', 'Maximum price must be greater than or equal to minimum price.');
        }

        $categories = tbl_category::where('status', 'active')
            ->orderBy('name')
            ->get();

        $query = tbl_product::with('category')->where('status', 'active');

        if($selected_category) {
            $category = $categories->firstWhere('name', $selected_category);

            if(!$category) {
                return redirect('/shop')->with('error', 'This category is no longer available.');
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

        return view('visitor.shopPage.shopPage', [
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

    public function contactUs(){
        return view('visitor.contactUsPage.contactUsPage');
    }

    public function storeLocation(){
        return view('visitor.storeLocationPage.storeLocationPage');
    }

    public function productDetail($id){
        $product = tbl_product::with('category')
            ->where('product_id', $id)
            ->where('status', 'active')
            ->first();

        if(!$product) {
            return redirect('/shop')->with('error', 'This product is no longer available.');
        }

        $relatedProducts = tbl_product::with('category')
            ->where('status', 'active')
            ->where('category_id', $product->category_id)
            ->where('product_id', '!=', $product->product_id)
            ->orderByRaw('CASE WHEN stock_quantity > 0 THEN 0 ELSE 1 END')
            ->orderByDesc('created_at')
            ->limit(4)
            ->get();

        return view('visitor.productDetailPage.productDetailPage', [
            'product' => $product,
            'relatedProducts' => $relatedProducts
        ]);
    }
}
