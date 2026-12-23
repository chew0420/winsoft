<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SecureImageUploadService
{
    public const PRODUCT_RULES = 'image|mimes:jpg,jpeg,png,webp,gif|extensions:jpg,jpeg,png,webp,gif|max:2048|dimensions:max_width=6000,max_height=6000';

    public const LOGO_RULES = 'image|mimes:jpg,jpeg,png,webp|extensions:jpg,jpeg,png,webp|max:2048|dimensions:max_width=4096,max_height=4096';

    public const FAVICON_RULES = 'image|mimes:png|extensions:png|max:1024|dimensions:min_width=16,min_height=16,max_width=512,max_height=512,ratio=1/1';

    public const STORE_RULES = 'image|mimes:jpg,jpeg,png,webp|extensions:jpg,jpeg,png,webp|max:5120|dimensions:max_width=6000,max_height=6000';

    public const SECTION_RULES = 'image|mimes:jpg,jpeg,png,webp|extensions:jpg,jpeg,png,webp|max:2048|dimensions:max_width=6000,max_height=6000';

    private const PRODUCT_MIME_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif'
    ];

    private const STANDARD_MIME_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp'
    ];

    private const FAVICON_MIME_TYPES = [
        'image/png' => 'png'
    ];

    public function storeProductImage(UploadedFile $image): string
    {
        return $this->storeImage(
            $image,
            'img/products',
            'product',
            self::PRODUCT_RULES,
            self::PRODUCT_MIME_TYPES
        );
    }

    public function storeLogo(UploadedFile $image): string
    {
        return $this->storeImage(
            $image,
            'img/branding',
            'website_logo',
            self::LOGO_RULES,
            self::STANDARD_MIME_TYPES
        );
    }

    public function storeFavicon(UploadedFile $image): string
    {
        return $this->storeImage(
            $image,
            'img/branding',
            'favicon',
            self::FAVICON_RULES,
            self::FAVICON_MIME_TYPES
        );
    }

    public function storeLocationImage(UploadedFile $image): string
    {
        return $this->storeImage(
            $image,
            'img/stores',
            'store',
            self::STORE_RULES,
            self::STANDARD_MIME_TYPES
        );
    }

    public function storeHeroBannerImage(
        UploadedFile $image,
        int $sectionId,
        array &$newImagePaths
    ): string {
        return $this->storeImage(
            $image,
            'img',
            'section_'.$sectionId,
            self::SECTION_RULES,
            self::STANDARD_MIME_TYPES,
            $newImagePaths
        );
    }

    public function storeAdditionalSectionImage(
        UploadedFile $image,
        int $sectionId,
        array &$newImagePaths
    ): string {
        return $this->storeImage(
            $image,
            'img/sections',
            'section_'.$sectionId,
            self::SECTION_RULES,
            self::STANDARD_MIME_TYPES,
            $newImagePaths
        );
    }

    private function storeImage(
        UploadedFile $image,
        string $directory,
        string $prefix,
        string $rules,
        array $allowedMimeTypes,
        ?array &$newImagePaths = null
    ): string {
        Validator::make(
            ['image' => $image],
            ['image' => 'required|'.$rules]
        )->validate();

        $mimeType = $image->getMimeType();

        if(!isset($allowedMimeTypes[$mimeType])) {
            throw ValidationException::withMessages([
                'image' => 'Unsupported image format.'
            ]);
        }

        $extension = $allowedMimeTypes[$mimeType];

        $filename = $prefix.'_'.Str::uuid().'.'.$extension;

        $targetDirectory = public_path($directory);

        File::ensureDirectoryExists($targetDirectory, 0755);

        $relativePath = $directory.'/'.$filename;

        if($newImagePaths !== null) {
            $newImagePaths[] = $relativePath;
        }

        $image->move($targetDirectory, $filename);

        return $relativePath;
    }
}