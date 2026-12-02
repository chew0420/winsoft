<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\tbl_product;
use App\Models\tbl_category;
use App\Models\tbl_website_page;
use App\Models\tbl_page_section;

class PageController extends Controller
{
    public function index(){
        if(session()->has('LoggedCustomer')) {
            return redirect('/customerHomePage');
        }

        if(session()->has('LoggedSuperadmin')) {
            return redirect('/superadminHomePage');
        }

        if(session()->has('LoggedStaff')) {
            return redirect('/staffHomePage');
        }

        if(session()->has('LoggedTechnician')) {
            return redirect('/technicianHomePage');
        }

        $page = tbl_website_page::where('page_name', 'Visitor Home Page')->first();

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

        return view('visitor.homePage.homePage', [
            'page' => $page,
            'sections' => $sections,
            'products' => $products,
            'categories' => $categories
        ]);
    }
}