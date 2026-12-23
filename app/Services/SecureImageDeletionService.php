<?php

namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class SecureImageDeletionService
{
    public function isManagedPath(?string $path): bool
    {
        if(!$path) {
            return false;
        }

        $uuid = '[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}';

        $patterns = [
            '~\Aimg/products/product_'.$uuid.'\.(jpg|jpeg|png|webp|gif)\z~',
            '~\Aimg/branding/website_logo_'.$uuid.'\.(jpg|jpeg|png|webp)\z~',
            '~\Aimg/branding/favicon_'.$uuid.'\.png\z~',
            '~\Aimg/stores/store_'.$uuid.'\.(jpg|jpeg|png|webp)\z~',
            '~\Aimg/section_[1-9][0-9]*_'.$uuid.'\.(jpg|jpeg|png|webp)\z~',
            '~\Aimg/sections/section_[1-9][0-9]*_'.$uuid.'\.(jpg|jpeg|png|webp)\z~'
        ];

        foreach($patterns as $pattern) {
            if(preg_match($pattern, $path) === 1) {
                return true;
            }
        }

        return false;
    }

    public function resolveManagedFile(?string $path): ?string
    {
        if(!$this->isManagedPath($path)) {
            return null;
        }

        clearstatcache(true);

        $publicRoot = realpath(public_path());

        if($publicRoot === false) {
            return null;
        }

        $candidate = $publicRoot.DIRECTORY_SEPARATOR
            .str_replace('/', DIRECTORY_SEPARATOR, $path);

        if(is_link($candidate) || !is_file($candidate)) {
            return null;
        }

        $resolvedPath = realpath($candidate);

        if($resolvedPath === false || $resolvedPath !== $candidate) {
            return null;
        }

        return $resolvedPath;
    }

    public function isReferenced(string $path): bool
    {
        if(!$this->isManagedPath($path)) {
            return true;
        }

        $filename = strtolower(basename($path));

        $references = [
            'tbl_product' => ['image', 'description'],
            'tbl_store' => ['image'],
            'tbl_website_setting' => [
                'website_logo',
                'favicon',
                'footer_description'
            ],
            'tbl_order' => ['order_items'],
            'tbl_website_page' => ['file_path'],
            'tbl_page_sections' => ['content', 'settings', 'title']
        ];

        foreach($references as $table => $columns) {
            foreach($columns as $column) {
                $exists = DB::table($table)
                    ->whereRaw(
                        'LOCATE(?, LOWER(CAST(`'.$column.'` AS CHAR))) > 0',
                        [$filename]
                    )
                    ->exists();

                if($exists) {
                    return true;
                }
            }
        }

        foreach(DB::table('tbl_page_sections')->select('content', 'settings')->cursor() as $section) {
            foreach([$section->content, $section->settings] as $json) {
                if($json !== null) {
                    $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

                    if($this->containsImageReference($data, $filename)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    private function containsImageReference(mixed $value, string $filename): bool
    {
        if(is_array($value)) {
            foreach($value as $item) {
                if($this->containsImageReference($item, $filename)) {
                    return true;
                }
            }

            return false;
        }

        if(!is_string($value)) {
            return false;
        }

        for($i = 0; $i < 3; $i++) {
            if(str_contains(strtolower($value), $filename)) {
                return true;
            }

            $value = rawurldecode(
                html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8')
            );
        }

        return false;
    }

    public function deleteIfUnreferenced(?string $path): bool
    {
        if(!$this->isManagedPath($path)) {
            return false;
        }

        try {
            if(DB::transactionLevel() > 0) {
                return false;
            }

            if($this->isReferenced($path)) {
                return false;
            }

            $fullPath = $this->resolveManagedFile($path);

            if($fullPath === null) {
                return false;
            }

            return File::delete($fullPath);

        } catch(\Throwable $e) {
            report($e);

            return false;
        }
    }

    private function collectSectionImages(
        int $sectionId,
        array $content
    ): array {
        $images = [];

        if(isset($content['image']) && is_string($content['image'])) {
            $images[] = $content['image'];
        }

        if(isset($content['images']) && is_array($content['images'])) {
            foreach($content['images'] as $image) {
                if(is_string($image)) {
                    $images[] = $image;
                }
            }
        }

        if(isset($content['items']) && is_array($content['items'])) {
            foreach($content['items'] as $item) {
                if(is_array($item) && isset($item['image']) && is_string($item['image'])) {
                    $images[] = $item['image'];
                }
            }
        }

        $images = array_filter($images, function($path) use ($sectionId) {
            if(!$this->isManagedPath($path)) {
                return false;
            }

            return str_starts_with($path, 'img/section_'.$sectionId.'_')
                || str_starts_with($path, 'img/sections/section_'.$sectionId.'_');
        });

        return array_values(array_unique($images));
    }

    public function scheduleSectionCleanup(
        int $sectionId,
        array $oldContent,
        array $newContent = []
    ): void {
        $oldImages = $this->collectSectionImages(
            $sectionId,
            $oldContent
        );

        $newImages = $this->collectSectionImages(
            $sectionId,
            $newContent
        );

        $removedImages = array_values(
            array_diff($oldImages, $newImages)
        );

        if(empty($removedImages)) {
            return;
        }

        DB::afterCommit(function() use ($removedImages) {
            foreach($removedImages as $path) {
                $this->deleteIfUnreferenced($path);
            }
        });
    }
}