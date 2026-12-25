<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Services\CustomHtmlSanitizer;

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

    public static function additionalSectionTypes(): array
    {
        return [
            'services' => 'Services Showcase',
            'benefits' => 'Why Choose Us',
            'image_text' => 'Image & Text',
            'brands' => 'Brand Showcase',
            'stores' => 'Store Showcase',
            'faq' => 'FAQ Section',
            'cta' => 'Call to Action',
        ];
    }

    public static function supportedSectionTypes(): array
    {
        return array_merge([
            'hero' => 'Hero Banner',
            'products' => 'Products Grid',
            'categories' => 'Categories',
            'banner' => 'Banner',
            'featured' => 'Featured Products',
            'custom_html' => 'Custom HTML',
        ], self::additionalSectionTypes());
    }

    public static function newAdditionalItem(string $type): array
    {
        $id = (string) \Illuminate\Support\Str::uuid();

        return match($type) {
            'services' => [
                'id' => $id,
                'title' => 'New Service',
                'description' => 'Enter your service description.',
                'image' => null,
                'button_text' => 'Book Service',
                'button_url' => '/service',
            ],

            'benefits' => [
                'id' => $id,
                'title' => 'New Benefit',
                'description' => 'Enter your benefit description.',
                'icon' => 'check',
            ],

            'brands' => [
                'id' => $id,
                'name' => 'New Brand',
                'image' => null,
                'link' => null,
            ],

            'faq' => [
                'id' => $id,
                'question' => 'New Question',
                'answer' => 'Enter your answer here.',
            ],

            default => throw new \InvalidArgumentException('Unsupported section type.'),
        };
    }

    public function additionalSettingsRevision(): string
    {
        return hash(
            'sha256',
            json_encode(
                $this->content ?? [],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            )
        );
    }

    public static function additionalSectionDefaults(string $type): array
    {
        return match($type) {
            'services' => [
                'subtitle' => 'Explore our range of computer and technical services.',
                'items' => [
                    [
                        'id' => 'item_1',
                        'title' => 'Laptop Repair',
                        'description' => 'Diagnosis and repair services for laptops.',
                        'image' => null,
                        'button_text' => 'Book Service',
                        'button_url' => '/service',
                    ],
                    [
                        'id' => 'item_2',
                        'title' => 'Desktop Repair',
                        'description' => 'Troubleshooting and maintenance for desktop computers.',
                        'image' => null,
                        'button_text' => 'Book Service',
                        'button_url' => '/service',
                    ],
                    [
                        'id' => 'item_3',
                        'title' => 'Technical Support',
                        'description' => 'Get assistance with your computer and technology needs.',
                        'image' => null,
                        'button_text' => 'Contact Us',
                        'button_url' => '/contactUs',
                    ],
                ],
            ],

            'benefits' => [
                'subtitle' => 'Discover what Winsoft Solutions has to offer.',
                'items' => [
                    [
                        'id' => 'item_1',
                        'title' => 'Quality Products',
                        'description' => 'Explore our selection of computer products and accessories.',
                        'icon' => 'box',
                    ],
                    [
                        'id' => 'item_2',
                        'title' => 'Technical Support',
                        'description' => 'Get assistance from our technical team.',
                        'icon' => 'headset',
                    ],
                    [
                        'id' => 'item_3',
                        'title' => 'Secure Payment',
                        'description' => 'Convenient online payment through FPX.',
                        'icon' => 'shield',
                    ],
                    [
                        'id' => 'item_4',
                        'title' => 'Customer Service',
                        'description' => 'Contact our team for assistance and enquiries.',
                        'icon' => 'chat',
                    ],
                ],
            ],

            'image_text' => [
                'description' => 'Discover computer products, professional services and technology solutions at Winsoft Solutions.',
                'image' => null,
                'image_alt' => 'Winsoft Solutions',
                'image_position' => 'left',
                'button_text' => 'Explore Products',
                'button_url' => '/shop',
            ],

            'brands' => [
                'subtitle' => 'Explore our available brands.',
                'items' => [],
            ],

            'stores' => [
                'subtitle' => 'Find a Winsoft Solutions store near you.',
                'store_ids' => [],
                'limit' => 3,
                'show_all' => true,
            ],

            'faq' => [
                'subtitle' => 'Find answers to frequently asked questions.',
                'items' => [
                    [
                        'id' => 'item_1',
                        'question' => 'What payment method is available?',
                        'answer' => 'Customers can pay online using FPX online banking.',
                    ],
                    [
                        'id' => 'item_2',
                        'question' => 'How can I book a repair service?',
                        'answer' => 'Log in to your customer account and visit the Service Booking page.',
                    ],
                    [
                        'id' => 'item_3',
                        'question' => 'How can I track my order?',
                        'answer' => 'Visit My Purchase to view your order status and tracking information.',
                    ],
                ],
            ],

            'cta' => [
                'description' => 'Explore our products or contact us for assistance with your technology needs.',
                'button_text' => 'Shop Now',
                'button_url' => '/shop',
                'secondary_button_text' => 'Contact Us',
                'secondary_button_url' => '/contactUs',
                'image' => null,
                'background_style' => 'primary',
            ],

            default => [],
        };
    }

    public function heroImages(): array
    {
        $content = $this->content ?? [];

        $images = $content['images'] ?? [];

        if(!is_array($images)) {
            $images = [];
        }

        $images = array_filter($images, function($image) {
            return is_string($image) && trim($image) !== '';
        });

        $images = array_values(array_unique($images));

        if(empty($images)) {
            $image = $content['image'] ?? 'img/banner.jpg';

            $images = [
                is_string($image) && trim($image) !== ''
                    ? $image
                    : 'img/banner.jpg'
            ];
        }

        return array_slice($images, 0, 6);
    }

    public function heroCarouselInterval(): int
    {
        $content = $this->content ?? [];

        return max(
            3000,
            min((int) ($content['interval'] ?? 5000), 15000)
        );
    }

    public function heroCarouselAutoplay(): bool
    {
        return (bool) (($this->content ?? [])['autoplay'] ?? true);
    }
    

    public function render($userType = 'visitor', $theme = 'classic_tech'){
        if(array_key_exists($this->section_type, self::additionalSectionTypes())) {
            return $this->renderAdditionalSection($userType, $theme);
        }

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

    private function renderAdditionalSection($userType, $theme)
    {
        $type = $this->section_type;

        $theme = in_array($theme, ['classic_tech', 'corporate', 'minimalist'], true)
            ? $theme
            : 'classic_tech';

        $content = array_replace(
            self::additionalSectionDefaults($type),
            $this->content ?? []
        );

        $sectionTitle = trim($this->title ?? '');

        if($sectionTitle === '') {
            $sectionTitle = self::additionalSectionTypes()[$type];
        }

        $items = $content['items'] ?? [];

        if(!is_array($items)) {
            $items = [];
        }

        $items = array_values(array_filter($items, function($item) {
            return is_array($item)
                && isset($item['id'])
                && is_string($item['id'])
                && preg_match('/^[a-zA-Z0-9_-]{1,100}$/', $item['id']);
        }));

        $items = array_slice($items, 0, 20);

        $stores = collect();

        if($type === 'stores') {
            $query = tbl_store::where('status', 'active')
                ->orderBy('display_order')
                ->orderBy('store_id');

            if(empty($content['show_all'])) {
                $storeIds = $content['store_ids'] ?? [];

                if(!is_array($storeIds)) {
                    $storeIds = [];
                }

                $storeIds = array_values(array_filter(
                    array_map('intval', $storeIds),
                    fn($id) => $id > 0
                ));

                $query->whereIn('store_id', $storeIds);
            }

            $limit = max(1, min((int) ($content['limit'] ?? 3), 12));

            $stores = $query->limit($limit)->get();
        }

        return view('shared.additionalSections.section', [
            'type' => $type,
            'theme' => $theme,
            'sectionId' => $this->section_id,
            'sectionTitle' => $sectionTitle,
            'content' => $content,
            'items' => $items,
            'stores' => $stores,
            'isBuilder' => request()->routeIs('superadmin.pageBuilder'),
            'resolveUrl' => fn($path) => $this->resolveThemeUrl($path, $userType),
            'imageUrl' => fn($path) => $this->resolveSectionImage($path),
        ])->render();
    }

    private function resolveSectionImage($path): ?string
    {
        if(!is_string($path) || trim($path) === '') {
            return null;
        }

        $path = trim($path);

        if(!str_starts_with($path, 'img/')) {
            return null;
        }

        if(!preg_match('/\Aimg\/[a-zA-Z0-9_ .\/-]+\z/', $path)) {
            return null;
        }

        if(in_array('..', explode('/', $path), true)) {
            return null;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if(!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return null;
        }

        $imageRoot = realpath(public_path('img'));
        $realPath = realpath(public_path($path));

        if(
            $imageRoot === false ||
            $realPath === false ||
            !is_file($realPath) ||
            !str_starts_with($realPath, $imageRoot.DIRECTORY_SEPARATOR)
        ) {
            return null;
        }

        return asset($path);
    }

    private function renderProductsSection($userType = 'visitor'){
        $limit = max(1, min((int)(($this->content ?? [])['limit'] ?? 8), 40));
        $products = tbl_product::where('status', 'active')->orderByDesc('created_at')->limit($limit)->get();
        return $this->renderClassicProductGrid($products, $userType, false);
    }

    private function renderCategoriesSection($userType = 'visitor'){
        $limit = max(1, min((int)(($this->content ?? [])['limit'] ?? 6), 20));
        $categories = tbl_category::where('status', 'active')->orderBy('name')->limit($limit)->get();
        $shopUrl = $userType === 'customer' ? '/customer/shop' : '/shop';
        $html = '<div class="section-wrapper section-categories ctb-section" data-section-id="'.e($this->section_id).'"><div class="container ctb-container">';
        $html .= '<div class="ctb-heading"><h2>'.e($this->title ?? 'Shop by Category').'</h2><a class="ctb-view-all" href="'.e(url($shopUrl)).'">All categories <span aria-hidden="true">→</span></a></div>';
        $html .= '<div class="ctb-category-grid">';
        foreach($categories as $category) {
            $categoryUrl = $shopUrl.'?category='.urlencode($category->name);
            $html .= '<a class="ctb-category-tile" href="'.e(url($categoryUrl)).'"><span class="ctb-category-name">'.e($category->name).'</span><span class="ctb-category-arrow" aria-hidden="true">→</span></a>';
        }
        if($categories->isEmpty()) {
            $html .= '<p class="ctb-empty">No categories available yet.</p>';
        }
        return $html.'</div></div></div>';
    }

    private function renderHeroSection($userType = 'visitor')
    {
        $content = $this->content ?? [];

        return view('themes.classic_tech.sections.hero', [
            'sectionId' => $this->section_id,

            'userType' => $userType,

            'heroTitle' =>
                $content['title'] ?? 'Welcome to Winsoft Solutions',

            'heroSubtitle' =>
                $content['subtitle'] ?? 'Your Trusted Tech Partner',

            'heroImages' =>
                $this->heroImages(),

            'heroAutoplay' =>
                $this->heroCarouselAutoplay(),

            'heroInterval' =>
                $this->heroCarouselInterval(),

            'buttonText' =>
                $content['button_text'] ?? 'Shop Now',

            'buttonUrl' =>
                $this->resolveThemeUrl(
                    $content['button_url'] ?? '/shop',
                    $userType
                )

        ])->render();
    }

    private function renderBannerSection($userType = 'visitor'){
        $content = $this->content ?? [];
        $image = $content['image'] ?? 'img/banner.jpg';
        $link = $this->resolveThemeUrl($content['link'] ?? '#', $userType);
        $alt = $content['alt'] ?? 'Banner';
        $html = '<div class="section-wrapper section-banner ctb-section" data-section-id="'.e($this->section_id).'"><div class="container ctb-container">';
        $html .= '<a class="ctb-banner-link" href="'.e($link).'"><img src="'.e(asset($image)).'" alt="'.e($alt).'" class="ctb-banner-image" loading="lazy"></a>';
        return $html.'</div></div>';
    }

    private function renderFeaturedSection($userType = 'visitor'){
        $productIds = ($this->content ?? [])['product_ids'] ?? [];
        $products = tbl_product::whereIn('product_id', $productIds)->where('status', 'active')->get();
        return $this->renderClassicProductGrid($products, $userType, true);
    }

    private function renderClassicProductGrid($products, $userType, $featured){
        $type = $featured ? 'section-featured' : 'section-products';
        $title = $this->title ?? ($featured ? 'Featured Products' : 'Top Products');
        $shopUrl = $userType === 'customer' ? '/customer/shop' : '/shop';
        $productBase = $userType === 'customer' ? '/customer/product/' : '/product/';
        $html = '<div class="section-wrapper '.$type.' ctb-section" data-section-id="'.e($this->section_id).'"><div class="container ctb-container">';
        $html .= '<div class="ctb-heading"><h2>'.e($title).'</h2><a class="ctb-view-all" href="'.e(url($shopUrl)).'">View all products <span aria-hidden="true">→</span></a></div>';
        $html .= '<div class="ctb-product-grid">';
        foreach($products as $product) {
            $html .= '<a class="ctb-product-card" href="'.e(url($productBase.$product->product_id)).'"><div class="ctb-product-image">';
            if($product->image && (!$featured || is_file(public_path($product->image)))) {
                $html .= '<img src="'.e(asset($product->image)).'" alt="'.e($product->name).'" loading="lazy">';
            } else {
                $html .= '<span class="ctb-no-image">Image unavailable</span>';
            }
            $html .= '</div><div class="ctb-product-info"><h3>'.e($product->name).'</h3>';
            if(!$featured && !empty($product->description)) {
                $html .= '<p class="ctb-product-description">'.e(\Illuminate\Support\Str::limit(strip_tags($product->description), 85)).'</p>';
            }
            $html .= '<div class="ctb-product-bottom"><strong>RM '.number_format($product->price, 2).'</strong><span class="ctb-product-arrow" aria-hidden="true">→</span></div></div></a>';
        }
        if($products->isEmpty()) {
            $html .= '<p class="ctb-empty">No products available in this section.</p>';
        }
        return $html.'</div></div></div>';
    }

    private function renderCustomHtmlSection()
    {
        $content = $this->content ?? [];

        $html_content = CustomHtmlSanitizer::clean(
            $content['html'] ?? ''
        );

        $html = '<div class="section-wrapper section-custom"
            data-section-id="'.e($this->section_id).'">';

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

                    'heroTitle' =>
                        $content['title'] ?? 'Technology for everyday excellence.',

                    'heroSubtitle' =>
                        $content['subtitle'] ?? 'Discover quality products and professional services.',

                    'heroImage' =>
                        $this->heroImages()[0],

                    'heroImages' =>
                        $this->heroImages(),

                    'heroAutoplay' =>
                        $this->heroCarouselAutoplay(),

                    'heroInterval' =>
                        $this->heroCarouselInterval(),

                    'buttonText' =>
                        $content['button_text'] ?? 'Explore Products',

                    'buttonUrl' =>
                        $this->resolveThemeUrl(
                            $content['button_url'] ?? '/shop',
                            $userType
                        )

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
