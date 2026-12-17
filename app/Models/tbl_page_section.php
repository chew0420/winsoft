<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class tbl_page_section extends Model
{
    //
    protected $primaryKey = 'section_id';

    protected $casts = [
        'content' => 'array',
        'settings' => 'array',
        'is_active' => 'boolean'
    ];

    public function page(){
        return $this->belongsTo(tbl_website_page::class, 'page_id', 'page_id');
    }

    public function render($userType = 'visitor', $theme = 'classic_tech'){
        if(in_array($theme, ['corporate', 'minimalist'], true)) {
            return $this->renderThemeSection($userType, $theme);
        }

        switch($this->section_type) {
            case 'products':
                return $this->renderProductsSection($userType);
            case 'categories':
                return $this->renderCategoriesSection($userType);
            case 'hero':
                return $this->renderHeroSection($userType);
            case 'banner':
                return $this->renderBannerSection($userType);
            case 'featured':
                return $this->renderFeaturedSection($userType);
            case 'custom_html':
                return $this->renderCustomHtmlSection();
            default:
                return '';
        }
    }

    private function renderProductsSection($userType = 'visitor'){
        $content = $this->content ?? [];
        $limit = max(1, min((int)($content['limit'] ?? 8), 40));

        $products = tbl_product::where('status', 'active')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();

        $html = '<div class="section-wrapper section-products" data-section-id="'.$this->section_id.'">';
        $html .= '<div class="container">';
        $html .= '<h2 class="mb-4">'.e($this->title ?? 'Top Products').'</h2>';
        $html .= '<div class="row">';
        
        foreach($products as $product) {
            if($userType === 'customer') {
                $productUrl = '/customer/product/' . $product->product_id;
            } else {
                $productUrl = '/product/' . $product->product_id;
            }
            $html .= '<div class="col-md-3 col-sm-6 mb-4">';
            $html .= '<a href="'.e(url($productUrl)).'" style="text-decoration: none; color: inherit;">';
            $html .= '<div class="card h-100 product-card">';
            if($product->image) {
                $html .= '<img src="'.asset($product->image).'" class="card-img-top" alt="'.$product->name.'" style="height:200px; object-fit:cover;">';
            } else {
                $html .= '<div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height:200px;">No Image</div>';
            }
            $html .= '<div class="card-body text-center">';
            $html .= '<h5 class="card-title">'.e($product->name).'</h5>';
            $html .= '<p class="card-text text-danger fw-bold">RM '.number_format($product->price, 2).'</p>';
            $html .= '<p class="card-text small">'.e(\Illuminate\Support\Str::limit(strip_tags($product->description ?? ''), 75)).'</p>';
            $html .= '</div>';
            $html .= '</div>';
            $html .= '</a>';
            $html .= '</div>';
        }
        
        $html .= '</div>';
        $html .= '</div>';
        $html .= '</div>';
        
        return $html;
    }

    private function renderCategoriesSection($userType = 'visitor'){
        $content = $this->content ?? [];
        $limit = max(1, min((int)($content['limit'] ?? 6), 20));

        $categories = tbl_category::where('status', 'active')
            ->orderBy('name')
            ->limit($limit)
            ->get();

        $html = '<div class="section-wrapper section-categories" data-section-id="'.$this->section_id.'">';

        $html .= '<div class="container">';

        $html .= '<h2 class="mb-4">'.e($this->title ?? 'Shop By Categories').'</h2>';

        $html .= '<div class="row">';

        foreach($categories as $category) {
            if($userType === 'customer') {
                $categoryUrl = '/customer/shop?category=' . urlencode($category->name);
            } else {
                $categoryUrl = '/shop?category=' . urlencode($category->name);
            }

            $html .= '<div class="col-md-3 col-sm-6 mb-4">';

            $html .= '<div class="card category-card text-center">';

            $html .= '<div class="card-body">';

            $html .= '<div class="category-icon" style="font-size: 48px;">📁</div>';

            $html .= '<a href="'.$categoryUrl.'" class="text-decoration-none">';

            $html .= '<h5 class="card-title mt-2">'.e($category->name).'</h5>';

            $html .= '</a>';

            $html .= '</div>';

            $html .= '</div>';

            $html .= '</div>';
        }

        $html .= '</div>';

        $html .= '</div>';

        $html .= '</div>';

        return $html;
    }

    private function renderHeroSection($userType = 'visitor'){
        $content = $this->content ?? [];
        $title = $content['title'] ?? 'Welcome to Winsoft Solutions';
        $subtitle = $content['subtitle'] ?? 'Your Trusted Tech Partner';
        $image = $content['image'] ?? 'img/banner.jpg';
        $button_text = $content['button_text'] ?? 'Shop Now';
        $button_url = $content['button_url'] ?? '/shop';
        if(
            $userType === 'customer'
            &&
            $button_url === '/shop'
        ) {
            $button_url = '/customer/shop';
        }

        $html = '<div class="section-wrapper section-hero" data-section-id="'.$this->section_id.'">';
        $html .= '<div class="hero-banner" style="background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url(\''.asset($image).'\'); background-size: cover; background-position: center; padding: 100px 0; text-align: center; color: white;">';
        $html .= '<div class="container">';
        $html .= '<h1 style="font-size: 48px; margin-bottom: 20px;">'.e($title).'</h1>';
        $html .= '<p style="font-size: 24px; margin-bottom: 30px;">'.e($subtitle).'</p>';
        if($button_text && $button_url) {
            $html .= '<a href="'.e($this->resolveThemeUrl($button_url, $userType)).'" class="btn btn-light btn-lg">'.e($button_text).'</a>';
        }
        $html .= '</div>';
        $html .= '</div>';
        $html .= '</div>';
        
        return $html;
    }

    private function renderBannerSection($userType = 'visitor'){
        $content = $this->content ?? [];
        $image = $content['image'] ?? 'img/banner.jpg';
        $link = $content['link'] ?? '#';
        if(
            $userType === 'customer'
            &&
            $link === '/shop'
        ) {
            $link = '/customer/shop';
        }
        $alt = $content['alt'] ?? 'Banner';

        $html = '<div class="section-wrapper section-banner" data-section-id="'.$this->section_id.'">';
        $html .= '<div class="container">';
        $html .= '<a href="'.$link.'">';
        $html .= '<img src="'.asset($image).'" alt="'.$alt.'" class="img-fluid rounded">';
        $html .= '</a>';
        $html .= '</div>';
        $html .= '</div>';
        
        return $html;
    }

    private function renderFeaturedSection($userType = 'visitor'){
        $content = $this->content ?? [];
        $productIds = $content['product_ids'] ?? [];

        $products = tbl_product::whereIn('product_id', $productIds)
            ->where('status', 'active')
            ->get();

        $html = '<div class="section-wrapper section-featured" data-section-id="'.$this->section_id.'">';
        $html .= '<div class="container">';
        $html .= '<h2 class="mb-4">'.e($this->title ?? 'Featured Products').'</h2>';
        $html .= '<div class="row">';

        foreach($products as $product) {
            $productUrl = ($userType === 'customer' ? '/customer/product/' : '/product/').$product->product_id;

            $html .= '<div class="col-md-3 col-sm-6 mb-4">';
            $html .= '<a href="'.e(url($productUrl)).'" style="text-decoration:none; color:inherit;">';
            $html .= '<div class="card h-100 product-card">';

            if($product->image && is_file(public_path($product->image))) {
                $html .= '<img src="'.e(asset($product->image)).'" class="card-img-top" alt="'.e($product->name).'" style="height:200px; object-fit:contain;">';
            } else {
                $html .= '<div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height:200px;">No Image</div>';
            }

            $html .= '<div class="card-body text-center">';
            $html .= '<h5 class="card-title">'.e($product->name).'</h5>';
            $html .= '<p class="card-text text-danger fw-bold">RM '.number_format($product->price, 2).'</p>';
            $html .= '<span class="badge bg-warning text-dark">Featured</span>';
            $html .= '</div>';
            $html .= '</div>';
            $html .= '</a>';
            $html .= '</div>';
        }

        $html .= '</div>';
        $html .= '</div>';
        $html .= '</div>';

        return $html;
    }

    private function renderCustomHtmlSection(){
        $content = $this->content ?? [];
        $html_content = $content['html'] ?? '';

        $html = '<div class="section-wrapper section-custom" data-section-id="'.$this->section_id.'">';
        $html .= '<div class="container">';
        $html .= $html_content;
        $html .= '</div>';
        $html .= '</div>';
        
        return $html;
    }

    private function renderThemeSection($userType, $theme){
        $content = $this->content ?? [];
        $viewPrefix = 'themes.'.$theme.'.sections.';

        $data = [
            'userType' => $userType,
            'sectionId' => $this->section_id
        ];

        switch($this->section_type) {
            case 'hero':
                return view($viewPrefix.'hero', array_merge($data, [
                    'heroTitle' => $content['title'] ?? 'Technology for everyday excellence.',
                    'heroSubtitle' => $content['subtitle'] ?? 'Discover quality products and professional services.',
                    'heroImage' => $content['image'] ?? 'img/banner.jpg',
                    'buttonText' => $content['button_text'] ?? 'Explore Products',
                    'buttonUrl' => $this->resolveThemeUrl($content['button_url'] ?? '/shop', $userType)
                ]))->render();

            case 'products':
                $limit = max(1, min((int)($content['limit'] ?? 8), 40));

                $products = tbl_product::where('status', 'active')
                    ->orderByDesc('created_at')
                    ->limit($limit)
                    ->get();

                return view($viewPrefix.'products', array_merge($data, [
                    'sectionTitle' => $this->title ?? 'Latest Products',
                    'sectionProducts' => $products,
                    'isFeatured' => false
                ]))->render();

            case 'featured':
                $productIds = $content['product_ids'] ?? [];

                $products = tbl_product::whereIn('product_id', $productIds)
                    ->where('status', 'active')
                    ->get();

                return view($viewPrefix.'products', array_merge($data, [
                    'sectionTitle' => $this->title ?? 'Featured Products',
                    'sectionProducts' => $products,
                    'isFeatured' => true
                ]))->render();

            case 'categories':
                $limit = max(1, min((int)($content['limit'] ?? 6), 20));

                $categories = tbl_category::where('status', 'active')
                    ->orderBy('name')
                    ->limit($limit)
                    ->get();

                return view($viewPrefix.'categories', array_merge($data, [
                    'sectionTitle' => $this->title ?? 'Explore by Category',
                    'sectionCategories' => $categories
                ]))->render();

            case 'banner':
                return view($viewPrefix.'banner', array_merge($data, [
                    'bannerImage' => $content['image'] ?? 'img/banner.jpg',
                    'bannerUrl' => $this->resolveThemeUrl($content['link'] ?? '#', $userType),
                    'bannerAlt' => $content['alt'] ?? 'Banner'
                ]))->render();

            case 'custom_html':
                $class = $theme === 'corporate' ? 'cp-custom-section' : 'ml-custom-section';
                return '<div class="'.$class.'">'.$this->renderCustomHtmlSection().'</div>';

            default:
                return '';
        }
    }

    private function resolveThemeUrl($path, $userType){
        if(!is_string($path)) {
            return '#';
        }

        $path = trim($path);

        if($path === '' || $path === '#') {
            return '#';
        }

        if(str_starts_with($path, '/') && !str_starts_with($path, '//') && !str_contains($path, '\\')) {
            $routes = [
                '/' => '/customerHomePage',
                '/shop' => '/customer/shop',
                '/contactUs' => '/customer/contactUs',
                '/storeLocation' => '/customer/storeLocation',
                '/service' => '/customer/service'
            ];

            if($userType === 'customer') {
                $parts = explode('?', $path, 2);

                if(isset($routes[$parts[0]])) {
                    return $routes[$parts[0]].(isset($parts[1]) ? '?'.$parts[1] : '');
                }

                if(preg_match('/^\/product\/[0-9]+$/', $parts[0])) {
                    return '/customer'.$path;
                }
            }

            if($userType === 'visitor' && $path === '/service') {
                return '/login';
            }

            return $path;
        }

        if(filter_var($path, FILTER_VALIDATE_URL) && in_array(strtolower(parse_url($path, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true)) {
            return $path;
        }

        return '#';
    }
}
