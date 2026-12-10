<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('general_settings') && DB::table('general_settings')->count() === 0) {
            DB::table('general_settings')->insert([
                'name' => config('app.name', 'My Store'),
                'white_logo' => 'public/uploads/settings/logo.png',
                'dark_logo' => 'public/uploads/settings/logo.png',
                'favicon' => 'public/uploads/settings/favicon.png',
                'copyright' => 'Copyright © ' . date('Y') . ' All rights reserved.',
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (Schema::hasTable('contacts') && DB::table('contacts')->count() === 0) {
            DB::table('contacts')->insert([
                'hotline' => '01700000000',
                'phone' => '01700000000',
                'email' => 'info@example.com',
                'address' => 'Dhaka, Bangladesh',
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Do not delete settings on rollback
    }
};
