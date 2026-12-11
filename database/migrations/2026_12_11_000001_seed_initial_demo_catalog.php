<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One-time initial demo catalog seed.
     *
     * Because this runs as a Laravel migration, it executes once per database.
     * If a store owner deletes any of these demo records later, subsequent
     * updates or `php artisan migrate --force` runs will NOT re-insert them.
     */
    public function up(): void
    {
        $now = now();

        // 1. Banner Categories (IDs match FrontendController expectations)
        if (Schema::hasTable('banner_categories') && DB::table('banner_categories')->count() === 0) {
            DB::table('banner_categories')->insert([
                ['id' => 1, 'name' => 'Slider', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 5, 'name' => 'Slider Bottom Ads', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 9, 'name' => 'Hotdeals Banner', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 10, 'name' => 'Home Ads 1', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 11, 'name' => 'Home Ads 2', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
            ]);

            $this->syncPostgresSequence('banner_categories');
        }

        // 2. Banners / Sliders
        if (Schema::hasTable('banners') && DB::table('banners')->count() === 0) {
            $sliderCatId = DB::table('banner_categories')->where('id', 1)->value('id')
                ?? DB::table('banner_categories')->value('id');

            if ($sliderCatId) {
                $banners = [
                    ['category_id' => $sliderCatId, 'link' => '/hot-deals', 'image' => 'public/uploads/banner/1783268441-6a4a8459344c0-baner1.webp', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
                    ['category_id' => $sliderCatId, 'link' => '/hot-deals', 'image' => 'public/uploads/banner/1783268456-6a4a84683a2f3-baner2.webp', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
                    ['category_id' => $sliderCatId, 'link' => '/hot-deals', 'image' => 'public/uploads/banner/1783268471-6a4a847723575-baner3.webp', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
                ];

                if (DB::table('banner_categories')->where('id', 5)->exists()) {
                    $banners[] = ['category_id' => 5, 'link' => '/hot-deals', 'image' => 'public/uploads/banner/1783268621-6a4a850d8be80-slider-bottom-ads-425x212px.webp', 'status' => 1, 'created_at' => $now, 'updated_at' => $now];
                }
                if (DB::table('banner_categories')->where('id', 9)->exists()) {
                    $banners[] = ['category_id' => 9, 'link' => '/hot-deals', 'image' => 'public/uploads/banner/1783268611-6a4a850385227-hotdeals-baner.webp', 'status' => 1, 'created_at' => $now, 'updated_at' => $now];
                }
                if (DB::table('banner_categories')->where('id', 10)->exists()) {
                    $banners[] = ['category_id' => 10, 'link' => '/hot-deals', 'image' => 'public/uploads/banner/1783268600-6a4a84f827f09-home-ads.webp', 'status' => 1, 'created_at' => $now, 'updated_at' => $now];
                }
                if (DB::table('banner_categories')->where('id', 11)->exists()) {
                    $banners[] = ['category_id' => 11, 'link' => '/hot-deals', 'image' => 'public/uploads/banner/1783268590-6a4a84eeb7b17-home-ads-2.webp', 'status' => 1, 'created_at' => $now, 'updated_at' => $now];
                }

                DB::table('banners')->insert($banners);
            }
        }

        // 3. Categories
        $categoryIds = [];
        if (Schema::hasTable('categories') && DB::table('categories')->count() === 0) {
            $hasIcon = Schema::hasColumn('categories', 'icon');
            $hasFrontView = Schema::hasColumn('categories', 'front_view');

            $demoCategories = [
                [
                    'name' => 'Gadgets & Electronics',
                    'slug' => 'gadgets-electronics',
                    'image' => 'public/uploads/category/1783267866-6a4a821a5d204-1782716875-ja5o3fy4yyz3msdvhwai3d8leq1vxmlkb8xkmwhh.webp',
                    'icon' => 'public/uploads/category/icon-1783267866-6a4a821a648ac-1764785710-icon-2502208.webp',
                ],
                [
                    'name' => 'Beauty & Skincare',
                    'slug' => 'beauty-skincare',
                    'image' => 'public/uploads/category/1783267902-6a4a823e50a7f-1782716817-1zem14znx9rb2kcukjhsipoy9ifxcyknpswro5e0.webp',
                    'icon' => 'public/uploads/category/icon-1783267902-6a4a823e5f917-1764785972-icon-392043.webp',
                ],
                [
                    'name' => 'Fashion & Lifestyle',
                    'slug' => 'fashion-lifestyle',
                    'image' => 'public/uploads/category/1783267934-6a4a825e9cb61-1782716845-7vvfsexax1rasislglizvelob2zl9q9myyth6vd4.webp',
                    'icon' => 'public/uploads/category/icon-1783267934-6a4a825ea35f0-1764786268-icon-130298.webp',
                ],
                [
                    'name' => 'Home & Kitchen',
                    'slug' => 'home-kitchen',
                    'image' => 'public/uploads/category/1783267978-6a4a828abeb74-1782716859-tlfycdwk25hb3znvzi7jna1zvlxyabhiijfxvcwp.webp',
                    'icon' => 'public/uploads/category/icon-1783267978-6a4a828ae6a24-1764786394-icon-1233183.webp',
                ],
                [
                    'name' => 'Grocery & Essentials',
                    'slug' => 'grocery-essentials',
                    'image' => 'public/uploads/category/1783268009-6a4a82a993c14-1782716891-05wqu6t3pmd4xundrcxqjtdbwizejvwl3qamn1pk.webp',
                    'icon' => 'public/uploads/category/icon-1783268009-6a4a82a9a24e8-1764786425-icon-1411253.webp',
                ],
                [
                    'name' => 'Watches & Accessories',
                    'slug' => 'watches-accessories',
                    'image' => 'public/uploads/category/1783268059-6a4a82dbd834f-1782716900-pm4f1yvdhezpaxjikeuuoypokwllszqwmped3qnl.webp',
                    'icon' => 'public/uploads/category/icon-1783268059-6a4a82dbe358b-1764786588-icon-images.webp',
                ],
            ];

            foreach ($demoCategories as $cat) {
                $row = [
                    'name' => $cat['name'],
                    'slug' => $cat['slug'],
                    'parent_id' => 0,
                    'image' => $cat['image'],
                    'status' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                if ($hasIcon) {
                    $row['icon'] = $cat['icon'];
                }
                if ($hasFrontView) {
                    $row['front_view'] = 1;
                }
                $categoryIds[] = DB::table('categories')->insertGetId($row);
            }
        } elseif (Schema::hasTable('categories')) {
            $categoryIds = DB::table('categories')->where('status', 1)->pluck('id')->all();
        }

        // 4. Brands
        $brandIds = [];
        if (Schema::hasTable('brands') && DB::table('brands')->count() === 0) {
            $demoBrands = [
                ['name' => 'TechGear', 'name_bn' => 'টেকগিয়ার', 'slug' => 'techgear', 'image' => 'public/uploads/category/icon-1783267866-6a4a821a648ac-1764785710-icon-2502208.webp'],
                ['name' => 'GlowPure', 'name_bn' => 'গ্লোপিওর', 'slug' => 'glowpure', 'image' => 'public/uploads/category/icon-1783267902-6a4a823e5f917-1764785972-icon-392043.webp'],
                ['name' => 'UrbanStyle', 'name_bn' => 'আরবানস্টাইল', 'slug' => 'urbanstyle', 'image' => 'public/uploads/category/icon-1783267934-6a4a825ea35f0-1764786268-icon-130298.webp'],
                ['name' => 'FreshMart', 'name_bn' => 'ফ্রেশমার্ট', 'slug' => 'freshmart', 'image' => 'public/uploads/category/icon-1783268009-6a4a82a9a24e8-1764786425-icon-1411253.webp'],
            ];

            foreach ($demoBrands as $brand) {
                $brandIds[] = DB::table('brands')->insertGetId([
                    'name' => $brand['name'],
                    'name_bn' => $brand['name_bn'],
                    'slug' => $brand['slug'],
                    'image' => $brand['image'],
                    'status' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        } elseif (Schema::hasTable('brands')) {
            $brandIds = DB::table('brands')->where('status', 1)->pluck('id')->all();
        }

        // 5. Products & Product Images
        if (Schema::hasTable('products') && DB::table('products')->count() === 0 && !empty($categoryIds)) {
            $hasApproval = Schema::hasColumn('products', 'approval_status');

            $demoProducts = [
                [
                    'name' => 'Pro Wireless Earbuds ANC',
                    'slug' => 'pro-wireless-earbuds-anc',
                    'cat_idx' => 0,
                    'brand_idx' => 0,
                    'code' => 'DEMO-1001',
                    'purchase_price' => 950,
                    'old_price' => 1850,
                    'new_price' => 1390,
                    'stock' => 45,
                    'image' => 'public/uploads/product/1783268822-6a4a85d6dd264-1769192911-5c9cf664fcdfd28efbdfb7a7ab0e397bjpg-720x720q80.webp',
                ],
                [
                    'name' => 'Smart Fitness Watch Series 9',
                    'slug' => 'smart-fitness-watch-series-9',
                    'cat_idx' => 5,
                    'brand_idx' => 0,
                    'code' => 'DEMO-1002',
                    'purchase_price' => 1400,
                    'old_price' => 2600,
                    'new_price' => 1990,
                    'stock' => 30,
                    'image' => 'public/uploads/product/1783268823-6a4a85d711951-1769192911-8cf001f7113c8db5554f5563bee70594.webp',
                ],
                [
                    'name' => 'Radiant Glow Vitamin C Serum',
                    'slug' => 'radiant-glow-vitamin-c-serum',
                    'cat_idx' => 1,
                    'brand_idx' => 1,
                    'code' => 'DEMO-1003',
                    'purchase_price' => 380,
                    'old_price' => 750,
                    'new_price' => 550,
                    'stock' => 60,
                    'image' => 'public/uploads/product/1783270760-6a4a8d68dfc26-1762867027-1759503555-1757778250-good-vibes-rosehip-radiant-glow-face-ser-good-vibes-0db57-405414.webp',
                ],
                [
                    'name' => 'Premium Men Casual Polo Shirt',
                    'slug' => 'premium-men-casual-polo-shirt',
                    'cat_idx' => 2,
                    'brand_idx' => 2,
                    'code' => 'DEMO-1004',
                    'purchase_price' => 450,
                    'old_price' => 950,
                    'new_price' => 690,
                    'stock' => 80,
                    'image' => 'public/uploads/product/1783270510-6a4a8c6e3efbf-1769441207-f34d9f24050c32104713693f8c66c1be.webp',
                ],
                [
                    'name' => 'Classic Leather Analog Wristwatch',
                    'slug' => 'classic-leather-analog-wristwatch',
                    'cat_idx' => 5,
                    'brand_idx' => 2,
                    'code' => 'DEMO-1005',
                    'purchase_price' => 800,
                    'old_price' => 1600,
                    'new_price' => 1150,
                    'stock' => 25,
                    'image' => 'public/uploads/product/1783270535-6a4a8c87e18e4-1769440755-659851fd907b0485fe61bc0b621db51e.webp',
                ],
                [
                    'name' => 'Non-Stick Multi-Purpose Electric Kettle',
                    'slug' => 'non-stick-electric-kettle',
                    'cat_idx' => 3,
                    'brand_idx' => 0,
                    'code' => 'DEMO-1006',
                    'purchase_price' => 750,
                    'old_price' => 1450,
                    'new_price' => 1090,
                    'stock' => 40,
                    'image' => 'public/uploads/product/1783270571-6a4a8cabef293-1769440037-63902183a6b2048cf1f67d74a46db75f.webp',
                ],
                [
                    'name' => 'Pure Cold-Pressed Mustard Oil 1L',
                    'slug' => 'pure-cold-pressed-mustard-oil-1l',
                    'cat_idx' => 4,
                    'brand_idx' => 3,
                    'code' => 'DEMO-1007',
                    'purchase_price' => 240,
                    'old_price' => 360,
                    'new_price' => 295,
                    'stock' => 120,
                    'image' => 'public/uploads/product/1783270851-6a4a8dc34ad97-1762866283-aci-pure-mustard-oil-1-ltr.webp',
                ],
                [
                    'name' => 'Compact Bluetooth Portable Speaker',
                    'slug' => 'compact-bluetooth-portable-speaker',
                    'cat_idx' => 0,
                    'brand_idx' => 0,
                    'code' => 'DEMO-1008',
                    'purchase_price' => 620,
                    'old_price' => 1250,
                    'new_price' => 890,
                    'stock' => 50,
                    'image' => 'public/uploads/product/1783270620-6a4a8cdc9de35-1769439539-9ff3e2671613d5b7fc84c6fcd96fd16djpg-720x720q80.webp',
                ],
            ];

            foreach ($demoProducts as $item) {
                $catId = $categoryIds[$item['cat_idx'] % count($categoryIds)];
                $brandId = !empty($brandIds) ? $brandIds[$item['brand_idx'] % count($brandIds)] : null;

                $productRow = [
                    'name' => $item['name'],
                    'slug' => $item['slug'],
                    'category_id' => $catId,
                    'brand_id' => $brandId,
                    'product_code' => $item['code'],
                    'purchase_price' => $item['purchase_price'],
                    'old_price' => $item['old_price'],
                    'new_price' => $item['new_price'],
                    'stock' => $item['stock'],
                    'description' => '<p>' . e($item['name']) . ' — high quality product with fast nationwide delivery.</p>',
                    'topsale' => 1,
                    'feature_product' => 1,
                    'status' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                if ($hasApproval) {
                    $productRow['approval_status'] = 'approved';
                }

                $productId = DB::table('products')->insertGetId($productRow);

                if (Schema::hasTable('productimages')) {
                    DB::table('productimages')->insert([
                        'image' => $item['image'],
                        'product_id' => $productId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // Intentionally left empty so user/store catalog data is never removed on rollback.
    }

    private function syncPostgresSequence(string $table): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        try {
            DB::statement(
                "SELECT setval(pg_get_serial_sequence('{$table}', 'id'), COALESCE((SELECT MAX(id) FROM {$table}), 1), true)"
            );
        } catch (\Throwable $e) {
            // Ignore if sequence does not exist
        }
    }
};
