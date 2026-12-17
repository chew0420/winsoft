<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $legacyPages = [
            'Customer Store Location',
            'Visitor Store Location Page',
            'Customer Contact Us Page',
            'Visitor Contact Us Page',
            'Footer',
        ];

        DB::transaction(function () use ($legacyPages) {
            $pageIds = DB::table('tbl_website_page')
                ->whereIn('page_name', $legacyPages)
                ->lockForUpdate()
                ->pluck('page_id');

            if($pageIds->isEmpty()) {
                return;
            }

            if(DB::table('tbl_page_sections')->whereIn('page_id', $pageIds)->exists()) {
                throw new \RuntimeException('Legacy pages still contain section records. Please review them before deletion.');
            }

            DB::table('tbl_website_page')
                ->whereIn('page_id', $pageIds)
                ->delete();
        });
    }

    public function down(): void
    {
        // Legacy records are intentionally removed.
        // Restore from the database backup if required.
    }
};