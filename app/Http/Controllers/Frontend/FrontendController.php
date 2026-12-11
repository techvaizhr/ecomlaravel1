<?php

namespace App\Http\Controllers\Frontend;

use shurjopayv2\ShurjopayLaravelPackage8\Http\Controllers\ShurjopayController;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Brian2694\Toastr\Facades\Toastr;
use App\Models\Category;
use App\Models\Subcategory;
use App\Models\Childcategory;
use App\Models\Product;
use App\Models\ProductVariantPrice;
use App\Models\Size;
use App\Models\Color;
use App\Models\District;
use App\Models\CreatePage;
use App\Models\Campaign;
use App\Models\Banner;
use App\Models\BannerCategory;
use App\Models\ShippingCharge;
use App\Models\DeliveryDistrict;
use App\Models\Productcolor;
use App\Models\Productsize;
use App\Models\Customer;
use App\Models\OrderDetails;
use App\Models\Payment;
use App\Models\Order;
use App\Models\Review;
use App\Models\Contact;
use App\Models\GeneralSetting;
use App\Models\IncompleteOrder;
use Session;
use Cart;
use Auth;
use Illuminate\Support\Facades\DB;
use App\Mail\ContactMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Helpers\OrderHelper;
use App\Models\Brand;
use App\Models\Blog;
use App\Models\Vendor;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;


class FrontendController extends Controller
{
    public function index()
    {
        // When logged in as admin or testing with ?refresh or ?nocache, skip cache for instant real-time preview
        if (auth()->guard('admin')->check() || request()->has('refresh') || request()->has('nocache')) {
            $data = $this->getHomepageData();
            return view('frontEnd.layouts.pages.index', $data);
        }

        $cacheKey = 'frontend_homepage_v4';
        $data = Cache::remember($cacheKey, 300, function () {
            return $this->getHomepageData();
        });
        return view('frontEnd.layouts.pages.index', $data);
    }

    /**
     * Homepage data (used for cache)
     */
    protected function getHomepageData()
    {
        // 1. DYNAMICALLY LOAD ACTIVE BANNERS
        $activeCategories = BannerCategory::where('status', 1)->get();

        $sliderCatIds = $activeCategories->filter(function ($c) {
            $name = strtolower($c->name);
            return $c->id == 1 || (str_contains($name, 'slider') && !str_contains($name, 'bottom'));
        })->pluck('id')->toArray();

        $bottomAdsCatIds = $activeCategories->filter(function ($c) {
            $name = strtolower($c->name);
            return $c->id == 5 || str_contains($name, 'bottom');
        })->pluck('id')->toArray();

        $hotdealCatIds = $activeCategories->filter(function ($c) {
            $name = strtolower($c->name);
            return $c->id == 9 || str_contains($name, 'hotdeal') || str_contains($name, 'hot deal');
        })->pluck('id')->toArray();

        $homeAds1CatIds = $activeCategories->filter(function ($c) {
            $name = strtolower($c->name);
            return $c->id == 10 || (str_contains($name, 'home ads') && !str_contains($name, '2')) || (str_contains($name, 'home ad') && !str_contains($name, '2'));
        })->pluck('id')->toArray();

        $homeAds2CatIds = $activeCategories->filter(function ($c) {
            $name = strtolower($c->name);
            return $c->id == 11 || (str_contains($name, 'home ads') && str_contains($name, '2')) || (str_contains($name, 'home ad') && str_contains($name, '2'));
        })->pluck('id')->toArray();

        $allActiveCategoryIds = array_unique(array_merge(
            $sliderCatIds, $bottomAdsCatIds, $hotdealCatIds, $homeAds1CatIds, $homeAds2CatIds
        ));

        $allBanners = !empty($allActiveCategoryIds)
            ? Banner::where('status', 1)
                ->whereIn('category_id', $allActiveCategoryIds)
                ->select('id', 'image', 'link', 'category_id')
                ->orderBy('id', 'ASC')
                ->get()
            : collect();

        $sliders = !empty($sliderCatIds)
            ? $allBanners->whereIn('category_id', $sliderCatIds)->values()
            : collect();

        $sliderbottomads = !empty($bottomAdsCatIds)
            ? $allBanners->whereIn('category_id', $bottomAdsCatIds)->take(3)->values()
            : collect();

        $hitdealsbaner = !empty($hotdealCatIds)
            ? $allBanners->whereIn('category_id', $hotdealCatIds)->take(1)->values()
            : collect();

        $homepageads = !empty($homeAds1CatIds)
            ? $allBanners->whereIn('category_id', $homeAds1CatIds)->take(1)->values()
            : collect();

        $homepageads2 = !empty($homeAds2CatIds)
            ? $allBanners->whereIn('category_id', $homeAds2CatIds)->take(1)->values()
            : collect();

        // 2. BRANDS
        $brands = Brand::where('status', 1)->select('id', 'name', 'slug', 'image')->orderBy('id', 'ASC')->limit(12)->get();

        // 3. BLOGS
        $blogs = Blog::where('status', 1)->latest()->limit(3)->get();

        $generalsetting = GeneralSetting::where('status', 1)->limit(1)->first();

        // 4. HOT DEALS
        $hotdeal_top = Product::where(['status' => 1, 'approval_status' => 'approved', 'topsale' => 1])
            ->orderBy('id', 'DESC')
            ->select('id', 'name', 'slug', 'new_price', 'old_price', 'stock')
            ->with(['prosizes', 'procolors', 'image', 'variantPrices'])
            ->withAvg(['reviews as reviews_avg_ratting' => fn ($q) => $q->where('status', 'active')], 'ratting')
            ->limit(12)->get();

        // 5. CATEGORY-WISE PRODUCTS (Only categories that actually have active products)
        if ($generalsetting && $generalsetting->show_category_wise_products) {
            $homeproducts = Category::where(['front_view' => 1, 'status' => 1])
                ->orderBy('id', 'ASC')
                ->whereHas('products', function ($q) {
                    $q->where('status', 1)->where('approval_status', 'approved');
                })
                ->with(['products' => function ($q) {
                    $q->select('id', 'name', 'slug', 'new_price', 'old_price', 'stock', 'category_id')
                        ->where('status', 1)->where('approval_status', 'approved')
                        ->with(['image', 'prosizes', 'procolors', 'variantPrices'])
                        ->withAvg(['reviews as reviews_avg_ratting' => fn ($r) => $r->where('status', 'active')], 'ratting');
                }])
                ->get()
                ->map(function ($query) {
                    $query->setRelation('products', $query->products->take(12));
                    return $query;
                })
                ->filter(function ($cat) {
                    return $cat->products && $cat->products->count() > 0;
                })
                ->values();
        } else {
            $homeproducts = collect();
        }

        // 6. VENDORS
        $vendors = Vendor::where('status', 1)
            ->select('id', 'shop_name', 'slug', 'logo', 'banner', 'status', 'verification_status')
            ->orderBy('id', 'DESC')->limit(20)->get();

        $vendorIds = $vendors->pluck('id')->toArray();
        if (!empty($vendorIds)) {
            $vendorReviewStats = DB::table('reviews')
                ->join('products', 'reviews.product_id', '=', 'products.id')
                ->whereIn('products.vendor_id', $vendorIds)
                ->where('products.status', 1)->where('products.approval_status', 'approved')
                ->where('reviews.status', 'active')
                ->selectRaw('products.vendor_id, COUNT(*) as total_reviews, AVG(reviews.ratting) as avg_rating')
                ->groupBy('products.vendor_id')->get()->keyBy('vendor_id');

            foreach ($vendors as $vendor) {
                $stats = $vendorReviewStats->get($vendor->id);
                $vendor->total_reviews = $stats ? (int) $stats->total_reviews : 0;
                $vendor->average_rating = $stats && $stats->total_reviews > 0 ? round((float) $stats->avg_rating, 1) : 0;
            }
        }

        // 5b. POPULAR CATEGORIES (Hero banner এর নিচে - front_view = 1)
        $hasFrontView = \Illuminate\Support\Facades\Schema::hasColumn('categories', 'front_view');
        $hasIcon = \Illuminate\Support\Facades\Schema::hasColumn('categories', 'icon');
        $catCols = array_filter(['id', 'name', 'slug', 'status', 'image', $hasIcon ? 'icon' : null, $hasFrontView ? 'front_view' : null]);
        
        $popular_categories = Category::where('status', 1)
            ->when($hasFrontView, function ($q) {
                $q->where('front_view', 1);
            })
            ->select(array_values($catCols))
            ->orderBy('id', 'ASC')
            ->get();

        return compact(
            'sliders', 'brands', 'blogs', 'hotdeal_top', 'homeproducts',
            'sliderbottomads', 'homepageads2', 'hitdealsbaner', 'homepageads', 'vendors',
            'popular_categories'
        );
    }

    // ===========================
    // Add to cart with variant + stock check
    // ===========================
    public function cartStore(Request $request)
    {
        $request->validate([
            'id'            => 'required|integer',
            'qty'           => 'nullable|integer|min:1',
            'product_color' => 'nullable|integer',
            'product_size'  => 'nullable|integer',
        ]);
        
        // =========================================================
        // [START] এডমিন প্যানেল থেকে সেট করা ডাইনামিক লিমিট লজিক
        // =========================================================
        
        // ১. ডাটাবেস থেকে সেটিং লোড করা
        $setting = GeneralSetting::select('order_limit_time', 'order_limit_qty')->first();
        
        // যদি সেটিং না পায় বা ভ্যালু না থাকে, তবে ডিফল্ট হিসেবে ৪৮ ঘন্টা এবং ২ বার ধরবে
        $limitHours = $setting->order_limit_time ?? 48; 
        $limitQty   = $setting->order_limit_qty ?? 2;

        $productId = $request->id;
        // ডাইনামিক সময় ক্যালকুলেশন
        $timeLimit = Carbon::now()->subHours($limitHours); 
        $currentIp = $request->ip();

        // কুয়েরি তৈরি
        $query = DB::table('orders')
            ->join('order_details', 'orders.id', '=', 'order_details.order_id')
            ->where('order_details.product_id', $productId)
            ->where('orders.created_at', '>=', $timeLimit);

        // ইউজার বা আইপি চেক
        if (Auth::guard('customer')->check()) {
            $customerId = Auth::guard('customer')->user()->id;
            $query->where('orders.customer_id', $customerId);
        } else {
            // [সতর্কতা] আপনার ডাটাবেসে কলামের নাম 'ip_address' না 'ip' সেটা নিশ্চিত হয়ে নিবেন
            $query->where('orders.ip_address', $currentIp); 
        }

        // মোট কতবার অর্ডার করেছে তা গণনা
        $orderCount = $query->count();

        // যদি লিমিটের সমান বা বেশি হয়, তবে আটকাবে
        if ($orderCount >= $limitQty) {
           if ($request->ajax() || $request->wantsJson()) {
               return response()->json(['success' => false, 'message' => 'Order limit exceeded']);
           }
           return redirect()->back()->with('show_order_limit_modal', true);
        }
        
        // =========================================================
        // [END] লজিক শেষ
        // =========================================================

        $product = Product::with(['image', 'wholesalePrices', 'variantPrices'])->findOrFail($request->id);

        // ---------------------------------------------------------
        // ভ্যারিয়েন্ট প্রোডাক্টের জন্য কালার ও সাইজ নির্বাচন বাধ্যতামূলক চেক
        // ---------------------------------------------------------
        $hasVariantColors = false;
        $hasVariantSizes  = false;
        if ($product->variantPrices && $product->variantPrices->count() > 0) {
            $hasVariantColors = $product->variantPrices->pluck('color_id')->filter()->isNotEmpty();
            $hasVariantSizes  = $product->variantPrices->pluck('size_id')->filter()->isNotEmpty();
        } else {
            $hasVariantColors = $product->procolors()->exists();
            $hasVariantSizes  = $product->prosizes()->exists();
        }

        if ($hasVariantColors && !$request->filled('product_color')) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'অনুগ্রহ করে রঙের ভ্যারিয়েন্ট সিলেক্ট করুন'
                ], 422);
            }
            Toastr::warning('অনুগ্রহ করে রঙের ভ্যারিয়েন্ট সিলেক্ট করুন', 'ভ্যারিয়েন্ট নির্বাচন');
            return redirect()->back()->withInput();
        }

        if ($hasVariantSizes && !$request->filled('product_size')) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'অনুগ্রহ করে সাইজ ভ্যারিয়েন্ট সিলেক্ট করুন'
                ], 422);
            }
            Toastr::warning('অনুগ্রহ করে সাইজ ভ্যারিয়েন্ট সিলেক্ট করুন', 'ভ্যারিয়েন্ট নির্বাচন');
            return redirect()->back()->withInput();
        }

        // 1) প্রোডাক্টের স্টক বের করি
        $availableStock = $this->getAvailableStock($product);
        $requestedQty   = max(1, (int)($request->qty ?? 1));

        // যদি স্টকের কোন কলামই না থাকে (stock/qty/quantity নেই), তখন স্টক চেক স্কিপ করবে
        if ($availableStock !== null) {

            // স্টক ০ বা কম হলে সরাসরি ব্লক
            if ($availableStock <= 0) {
                Toastr::error('এই পণ্যটি বর্তমানে স্টক আউট, অর্ডার করা যাবে না।', 'স্টক আউট!');
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => 'স্টক আউট']);
                }
                return redirect()->back()->withInput();
            }

            // কার্টে আগে থেকে একই প্রোডাক্ট (একই ভ্যারিয়েন্ট) কত qty আছে, সেটা বের করি
            $alreadyInCart = Cart::instance('shopping')
                ->search(function ($cartItem, $rowId) use ($product, $request) {
                    if ($cartItem->id != $product->id) {
                        return false;
                    }

                    $colorId = $request->product_color ?? null;
                    $sizeId  = $request->product_size ?? null;

                    return ($cartItem->options->color_id ?? null) == $colorId
                        && ($cartItem->options->size_id ?? null) == $sizeId;
                })
                ->sum('qty');

            $totalRequested = $alreadyInCart + $requestedQty;

            // স্টকের চেয়ে বেশি চাইলে error
            if ($totalRequested > $availableStock) {
                Toastr::error(
                    'স্টকে যত আছে তার বেশি অর্ডার করা যাবে না। সর্বোচ্চ ' . $availableStock . ' টি নিতে পারবেন।',
                    'স্টক সীমা!'
                );
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => 'স্টক সীমা']);
                }
                return redirect()->back()->withInput();
            }
        }

        $colorId = $request->filled('product_color') ? (int) $request->product_color : null;
        $sizeId  = $request->filled('product_size') ? (int) $request->product_size : null;

        $finalPrice = $product->resolveSalePrice($requestedQty, $colorId, $sizeId);
        if ($finalPrice <= 0) {
            $finalPrice = (float) ($product->new_price ?? $product->old_price ?? 1);
        }

        $variantPrice = null;
        if ($colorId || $sizeId) {
            $vq = ProductVariantPrice::where('product_id', $product->id);
            if ($colorId && $sizeId) {
                $variantPrice = (clone $vq)->where('color_id', $colorId)->where('size_id', $sizeId)->first();
            } elseif ($colorId) {
                $variantPrice = (clone $vq)->where('color_id', $colorId)->whereNull('size_id')->first();
            } else {
                $variantPrice = (clone $vq)->where('size_id', $sizeId)->whereNull('color_id')->first();
            }
        }

        // সাইজ ও কালারের নাম (চেকআউট ও অর্ডার ডিসপ্লে এর জন্য)
        $sizeName = null;
        $colorName = null;
        if ($request->product_size) {
            $size = Size::find($request->product_size);
            $sizeName = $size ? ($size->sizeName ?? $size->size_name ?? null) : null;
        }
        if ($request->product_color) {
            $color = Color::find($request->product_color);
            $colorName = $color ? ($color->getDisplayName() ?? $color->colorName ?? $color->color_name ?? null) : null;
        }

        $existingRow = Cart::instance('shopping')->content()->first(function ($cartItem) use ($product, $colorId, $sizeId) {
            if ((int) $cartItem->id !== (int) $product->id) {
                return false;
            }
            $cartColor = $cartItem->options->color_id ?? null;
            $cartSize  = $cartItem->options->size_id ?? null;
            return (string) $cartColor === (string) ($colorId ?? '') && (string) $cartSize === (string) ($sizeId ?? '');
        });

        if ($existingRow) {
            $cartQty = $product->is_wholesale
                ? $requestedQty
                : ((int) $existingRow->qty + $requestedQty);
            $finalPrice = $product->resolveSalePrice($cartQty, $colorId, $sizeId);
            if ($finalPrice <= 0) {
                $finalPrice = (float) ($existingRow->price ?? $product->new_price ?? 1);
            }
            Cart::instance('shopping')->update($existingRow->rowId, [
                'qty'   => $cartQty,
                'price' => $finalPrice,
            ]);
        } else {
            Cart::instance('shopping')->add([
                'id'     => $product->id,
                'name'   => $product->name,
                'qty'    => $requestedQty,
                'price'  => $finalPrice,
                'weight' => (float) ($product->weight ?? 0),
                'options' => [
                    'color_id'         => $colorId,
                    'size_id'          => $sizeId,
                    'product_size'     => $sizeName,
                    'product_color'    => $colorName,
                    'variant_price_id' => $variantPrice->id ?? null,
                    'image'            => optional($product->image)->image,
                    'slug'             => $product->slug,
                    'purchase_price'   => $product->purchase_price ?? null,
                    'is_wholesale'     => (int) ($product->is_wholesale ?? 0),
                ],
            ]);
        }

        \App\Http\Controllers\Frontend\ShoppingController::refreshCartWholesalePrices();

        Toastr::success('Product added to cart successfully', 'Success!');

        // AJAX এর জন্য JSON রিটার্ন
        if ($request->ajax() || $request->wantsJson()) {
            $line = $existingRow
                ? Cart::instance('shopping')->get($existingRow->rowId)
                : Cart::instance('shopping')->content()->last();
            return response()->json([
                'success'      => true,
                'qty'          => $line ? (int) $line->qty : $requestedQty,
                'price'        => $line ? (float) $line->price : $finalPrice,
                'product_id'   => (string) $product->id,
                'product_name' => (string) $product->name,
                'category'     => (string) (optional($product->category)->name ?? ''),
            ]);
        }

        // order_now থাকলে checkout এ পাঠাও
        if ($request->has('order_now')) {
            return redirect()->route('customer.checkout');
        }

        return redirect()->back();
    }

    // ===========================
    // Rest of original controller methods
    // ===========================
	
	
	
	
	
	public function brand($slug, Request $request)
{
    $brand = Brand::where('slug', $slug)
        ->where('status', 1)
        ->firstOrFail();

    $products = Product::where('brand_id', $brand->id)
        ->where('status', 1)
        ->where('approval_status', 'approved')
        ->select('id', 'name', 'slug', 'new_price', 'old_price', 'stock');

    // sorting (same pattern as category/shop)
    if ($request->sort == 1) {
        $products = $products->orderBy('created_at', 'desc');
    } elseif ($request->sort == 2) {
        $products = $products->orderBy('created_at', 'asc');
    } elseif ($request->sort == 3) {
        $products = $products->orderBy('new_price', 'desc');
    } elseif ($request->sort == 4) {
        $products = $products->orderBy('new_price', 'asc');
    } elseif ($request->sort == 5) {
        $products = $products->orderBy('name', 'asc');
    } elseif ($request->sort == 6) {
        $products = $products->orderBy('name', 'desc');
    } else {
        $products = $products->latest();
    }

    $min_price = $products->min('new_price');
    $max_price = $products->max('new_price');

    if ($request->min_price && $request->max_price) {
        $products = $products->whereBetween('new_price', [
            $request->min_price,
            $request->max_price
        ]);
    }

        $products = $products
            ->with(['image', 'prosizes', 'procolors', 'variantPrices'])
            ->withAvg(['reviews as reviews_avg_ratting' => fn ($q) => $q->where('status', 'active')], 'ratting')
            ->paginate(24)
            ->withQueryString();

        return view('frontEnd.layouts.pages.brand', compact(
            'brand',
            'products',
            'min_price',
            'max_price'
        ));
    }

    public function vendorShop($slug, Request $request)
    {
        $vendor = Vendor::where('slug', $slug)
            ->where('status', 1)
            ->where('verification_status', 'approved')
            ->firstOrFail();

        // Get vendor products
        $products = Product::where('vendor_id', $vendor->id)
            ->where('status', 1)
            ->where('approval_status', 'approved')
            ->select('id', 'name', 'slug', 'new_price', 'old_price', 'stock', 'sold')
            ->with(['image', 'prosizes', 'procolors', 'variantPrices'])
            ->withAvg(['reviews as reviews_avg_ratting' => fn ($q) => $q->where('status', 'active')], 'ratting');

        // Sorting
        if ($request->sort == 1) {
            $products = $products->orderBy('created_at', 'desc');
        } elseif ($request->sort == 2) {
            $products = $products->orderBy('created_at', 'asc');
        } elseif ($request->sort == 3) {
            $products = $products->orderBy('new_price', 'desc');
        } elseif ($request->sort == 4) {
            $products = $products->orderBy('new_price', 'asc');
        } else {
            $products = $products->latest();
        }

        $products = $products->paginate(24)->withQueryString();

        // Calculate vendor stats with aggregate query instead of loading all models
        $vendorProducts = Product::where('vendor_id', $vendor->id)
            ->where('status', 1)
            ->where('approval_status', 'approved')
            ->pluck('id');

        $vendorStats = DB::table('reviews')
            ->whereIn('product_id', $vendorProducts)
            ->where('status', 'active')
            ->selectRaw('COUNT(*) as total_reviews, AVG(ratting) as avg_rating')
            ->first();

        $vendor->total_reviews = $vendorStats ? (int) $vendorStats->total_reviews : 0;
        $vendor->average_rating = $vendorStats && $vendorStats->total_reviews > 0
            ? round((float) $vendorStats->avg_rating, 1)
            : 0;
        $vendor->total_products = $vendorProducts->count();

        // General setting
        $generalsetting = GeneralSetting::where('status', 1)->limit(1)->first();
        $seo = DB::table('seo_settings')->first();

        return view('frontEnd.layouts.pages.vendor-shop', compact(
            'vendor',
            'products',
            'generalsetting',
            'seo'
        ));
    }
	
    public function storeIncompleteOrder(Request $request)
    {
        try {
            if (\Cart::instance('shopping')->count() <= 0) {
                return response()->json([
                    'status'  => 'ignore',
                    'message' => 'Empty cart',
                ]);
            }

            $validated = $request->validate([
                'name'           => 'nullable|string|max:255',
                'phone'          => 'nullable|string|max:55',
                'address'        => 'nullable|string|max:1000',
                'items'          => 'nullable|array',
                'checkout_meta'  => 'nullable|array',
                'product_image'  => 'nullable|string',
                'product_link'   => 'nullable|string',
                'total_amount'   => 'nullable|numeric',
            ]);

            $phone = \App\Support\IncompleteOrderPayload::normalizePhone($validated['phone'] ?? '');
            if (strlen($phone) < 11) {
                return response()->json([
                    'status'  => 'ignore',
                    'message' => 'Phone incomplete',
                ]);
            }

            $lineItems = \App\Support\IncompleteOrderPayload::lineItems($validated['items'] ?? []);
            if ($lineItems === []) {
                return response()->json([
                    'status'  => 'ignore',
                    'message' => 'No cart items',
                ]);
            }

            $meta = is_array($request->input('checkout_meta')) ? $request->input('checkout_meta') : [];

            $total = isset($validated['total_amount'])
                ? (float) $validated['total_amount']
                : \App\Support\IncompleteOrderPayload::subtotalFromLineItems($lineItems)
                    + (float) ($meta['shipping_charge'] ?? 0)
                    - (float) ($meta['discount'] ?? 0);

            $first = $lineItems[0] ?? [];

            $incomplete = IncompleteOrder::updateOrCreate(
                ['phone' => $phone],
                [
                    'name'          => $validated['name'] ?? null,
                    'address'       => $validated['address'] ?? null,
                    'items'         => \App\Support\IncompleteOrderPayload::pack($lineItems, $meta),
                    'product_image' => $validated['product_image'] ?? ($first['image'] ?? null),
                    'product_link'  => $validated['product_link'] ?? ($first['link'] ?? null),
                    'total_amount'  => max(0, $total),
                ]
            );

            return response()->json([
                'status'  => 'success',
                'message' => 'Incomplete order saved.',
                'data'    => ['id' => $incomplete->id],
            ]);
        } catch (\Throwable $e) {
            \Log::error('Incomplete order save failed: '.$e->getMessage());

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to save incomplete order: '.$e->getMessage(),
            ], 500);
        }
    }

    public function hotdeals(Request $request)
    {
        $products = Product::where(['status' => 1, 'approval_status' => 'approved', 'topsale' => 1])
            ->select('id', 'name', 'slug', 'new_price', 'old_price','stock');

        if ($request->sort == 1) {
            $products = $products->orderBy('created_at', 'desc');
        } elseif ($request->sort == 2) {
            $products = $products->orderBy('created_at', 'asc');
        } elseif ($request->sort == 3) {
            $products = $products->orderBy('new_price', 'desc');
        } elseif ($request->sort == 4) {
            $products = $products->orderBy('new_price', 'asc');
        } elseif ($request->sort == 5) {
            $products = $products->orderBy('name', 'asc');
        } elseif ($request->sort == 6) {
            $products = $products->orderBy('name', 'desc');
        } else {
            $products = $products->latest();
        }

        $min_price = $products->min('new_price');
        $max_price = $products->max('new_price');
        if($request->min_price && $request->max_price){
            $products = $products->where('new_price','>=',$request->min_price);
            $products = $products->where('new_price','<=',$request->max_price);
        }
        $products = $products
            ->with(['image', 'prosizes', 'procolors', 'variantPrices'])
            ->withAvg(['reviews as reviews_avg_ratting' => fn ($q) => $q->where('status', 'active')], 'ratting')
            ->paginate(36)
            ->withQueryString();

        return view('frontEnd.layouts.pages.hotdeals', compact('products'));
    }

    public function sellers(Request $request)
    {
        $generalSetting = GeneralSetting::where('status', 1)->first();
        if (!$generalSetting || ($generalSetting->vendor_enabled ?? 1) != 1) {
            abort(404);
        }

        // Get all active and verified vendors
        $vendors = Vendor::where('status', 1)
            ->where('verification_status', 'approved')
            ->select('id', 'shop_name', 'slug', 'logo', 'banner', 'status', 'verification_status')
            ->whereHas('products', function ($query) {
                $query->where('status', 1)->where('approval_status', 'approved');
            })
            ->withCount(['products' => function ($query) {
                $query->where('status', 1)->where('approval_status', 'approved');
            }])
            ->orderBy('id', 'DESC');

        // Search functionality
        if ($request->keyword) {
            $vendors->where('shop_name', 'like', '%' . $request->keyword . '%');
        }

        $vendors = $vendors->paginate(24);

        // Calculate average rating for each vendor
        foreach ($vendors as $vendor) {
            $vendorProducts = Product::where('vendor_id', $vendor->id)
                ->where('status', 1)
                ->where('approval_status', 'approved')
                ->pluck('id');
            
            $reviews = Review::whereIn('product_id', $vendorProducts)
                ->where('status', 'active')
                ->get();
            
            $vendor->total_reviews = $reviews->count();
            $vendor->average_rating = $reviews->count() > 0 
                ? round($reviews->avg('ratting'), 1) 
                : 0;
        }

        // General setting
        $generalsetting = GeneralSetting::where('status', 1)->limit(1)->first();
        $seo = DB::table('seo_settings')->first();

        return view('frontEnd.layouts.pages.sellers', compact(
            'vendors',
            'generalsetting',
            'seo'
        ));
    }

    public function shop(Request $request)
    {
        $products = Product::where(['status' => 1, 'approval_status' => 'approved'])
            ->select('id', 'name', 'slug', 'new_price', 'old_price', 'stock');

        // Cached catalog min/max price to avoid expensive table scans on every request
        $priceRange = Cache::remember('shop_catalog_price_range', 600, function () {
            return DB::table('products')
                ->where('status', 1)
                ->where('approval_status', 'approved')
                ->selectRaw('MIN(new_price) as min_price, MAX(new_price) as max_price')
                ->first();
        });

        $min_price = $priceRange && $priceRange->min_price !== null ? (float) $priceRange->min_price : 0.0;
        $max_price = $priceRange && $priceRange->max_price !== null ? (float) $priceRange->max_price : max(1.0, $min_price + 1);
        if ($max_price <= $min_price) {
            $max_price = $min_price + 1;
        }

        if ($request->filled('min_price') && $request->filled('max_price')) {
            $products = $products->whereBetween('new_price', [
                (float) $request->min_price,
                (float) $request->max_price,
            ]);
        }

        if ($request->sort == 1) {
            $products = $products->orderBy('created_at', 'desc');
        } elseif ($request->sort == 2) {
            $products = $products->orderBy('created_at', 'asc');
        } elseif ($request->sort == 3) {
            $products = $products->orderBy('new_price', 'desc');
        } elseif ($request->sort == 4) {
            $products = $products->orderBy('new_price', 'asc');
        } elseif ($request->sort == 5) {
            $products = $products->orderBy('name', 'asc');
        } elseif ($request->sort == 6) {
            $products = $products->orderBy('name', 'desc');
        } else {
            $products = $products->latest();
        }

        $products = $products
            ->with(['prosizes', 'procolors', 'image', 'variantPrices'])
            ->withAvg(['reviews as reviews_avg_ratting' => fn ($q) => $q->where('status', 'active')], 'ratting')
            ->paginate(36)
            ->withQueryString();

        return view('frontEnd.layouts.pages.shop', compact('products', 'min_price', 'max_price'));
    }




    public function flashsales(Request $request)
    {
        $products = Product::where(['status' => 1, 'approval_status' => 'approved', 'flashsale' => 1])
            ->select('id', 'name', 'slug', 'new_price', 'old_price','stock');

        if ($request->sort == 1) {
            $products = $products->orderBy('created_at', 'desc');
        } elseif ($request->sort == 2) {
            $products = $products->orderBy('created_at', 'asc');
        } elseif ($request->sort == 3) {
            $products = $products->orderBy('new_price', 'desc');
        } elseif ($request->sort == 4) {
            $products = $products->orderBy('new_price', 'asc');
        } elseif ($request->sort == 5) {
            $products = $products->orderBy('name', 'asc');
        } elseif ($request->sort == 6) {
            $products = $products->orderBy('name', 'desc');
        } else {
            $products = $products->latest();
        }

        $min_price = $products->min('new_price');
        $max_price = $products->max('new_price');
        if($request->min_price && $request->max_price){
            $products = $products->where('new_price','>=',$request->min_price);
            $products = $products->where('new_price','<=',$request->max_price);
        }
        $products = $products
            ->with(['image', 'prosizes', 'procolors', 'variantPrices'])
            ->withAvg(['reviews as reviews_avg_ratting' => fn ($q) => $q->where('status', 'active')], 'ratting')
            ->paginate(36)
            ->withQueryString();

        return view('frontEnd.layouts.pages.flashsales', compact('products'));
    }

    public function category($slug, Request $request)
    {
        $soldShow = $request->sold=='show'?true:false;
        $category = Category::where(['slug' => $slug, 'status' => 1])->firstOrFail();

        $products = Product::where(['status' => 1, 'approval_status' => 'approved', 'category_id' => $category->id])
            ->select('id', 'name', 'slug', 'new_price', 'old_price', 'category_id','sold','stock');
        $subcategories = Subcategory::where('category_id', $category->id)->get();

        if ($request->sort == 1) {
            $products = $products->orderBy('created_at', 'desc');
        } elseif ($request->sort == 2) {
            $products = $products->orderBy('created_at', 'asc');
        } elseif ($request->sort == 3) {
            $products = $products->orderBy('new_price', 'desc');
        } elseif ($request->sort == 4) {
            $products = $products->orderBy('new_price', 'asc');
        } elseif ($request->sort == 5) {
            $products = $products->orderBy('name', 'asc');
        } elseif ($request->sort == 6) {
            $products = $products->orderBy('name', 'desc');
        } else {
            $products = $products->latest();
        }

        $min_price = $products->min('new_price');
        $max_price = $products->max('new_price');
        if($request->min_price && $request->max_price){
            $products = $products->where('new_price','>=',$request->min_price);
            $products = $products->where('new_price','<=',$request->max_price);
        }

        $selectedSubcategories = $request->input('subcategory', []);
        $products = $products->when($selectedSubcategories, function ($query) use ($selectedSubcategories) {
            return $query->whereHas('subcategory', function ($subQuery) use ($selectedSubcategories) {
                $subQuery->whereIn('id', $selectedSubcategories);
            });
        });

        $products = $products
            ->with(['image', 'prosizes', 'procolors', 'variantPrices'])
            ->withAvg(['reviews as reviews_avg_ratting' => fn ($q) => $q->where('status', 'active')], 'ratting')
            ->paginate(24)
            ->withQueryString();

        return view('frontEnd.layouts.pages.category', compact('category', 'products', 'subcategories', 'min_price', 'max_price','soldShow'));
    }

    public function subcategory($slug, Request $request)
    {
        $soldShow = $request->sold=='show'?true:false;
        $subcategory = Subcategory::where(['slug' => $slug, 'status' => 1])->firstOrFail();
        $products = Product::where(['status' => 1, 'approval_status' => 'approved', 'subcategory_id' => $subcategory->id])
            ->select('id', 'name', 'slug', 'new_price', 'old_price', 'category_id', 'subcategory_id','sold','stock');
        $childcategories = Childcategory::where('subcategory_id', $subcategory->id)->get();

        if ($request->sort == 1) {
            $products = $products->orderBy('created_at', 'desc');
        } elseif ($request->sort == 2) {
            $products = $products->orderBy('created_at', 'asc');
        } elseif ($request->sort == 3) {
            $products = $products->orderBy('new_price', 'desc');
        } elseif ($request->sort == 4) {
            $products = $products->orderBy('new_price', 'asc');
        } elseif ($request->sort == 5) {
            $products = $products->orderBy('name', 'asc');
        } elseif ($request->sort == 6) {
            $products = $products->orderBy('name', 'desc');
        } else {
            $products = $products->latest();
        }

        $min_price = $products->min('new_price');
        $max_price = $products->max('new_price');
        if($request->min_price && $request->max_price){
            $products = $products->where('new_price','>=',$request->min_price);
            $products = $products->where('new_price','<=',$request->max_price);
        }

        $selectedChildcategories = $request->input('childcategory', []);
        $products = $products->when($selectedChildcategories, function ($query) use ($selectedChildcategories) {
            return $query->whereHas('childcategory', function ($subQuery) use ($selectedChildcategories) {
                $subQuery->whereIn('id', $selectedChildcategories);
            });
        });

        $products = $products
            ->with(['image', 'prosizes', 'procolors', 'variantPrices'])
            ->withAvg(['reviews as reviews_avg_ratting' => fn ($q) => $q->where('status', 'active')], 'ratting')
            ->paginate(24)
            ->withQueryString();

        $impproducts = Product::where(['status' => 1, 'topsale' => 1])
            ->with('image')
            ->limit(6)
            ->select('id', 'name', 'slug')
            ->get();

        return view('frontEnd.layouts.pages.subcategory', compact('subcategory', 'products', 'impproducts', 'childcategories', 'max_price', 'min_price','soldShow'));
    }

    public function products($slug, Request $request)
    {
        $soldShow = $request->sold=='show'?true:false;
        $childcategory = Childcategory::where(['slug' => $slug, 'status' => 1])->firstOrFail();
        $childcategories = Childcategory::where('subcategory_id', $childcategory->subcategory_id)->get();
        $products = Product::where(['status' => 1, 'approval_status' => 'approved', 'childcategory_id' => $childcategory->id])->with('category')
            ->select('id', 'name', 'slug', 'new_price', 'old_price', 'category_id', 'subcategory_id', 'childcategory_id','sold','stock');

        if ($request->sort == 1) {
            $products = $products->orderBy('created_at', 'desc');
        } elseif ($request->sort == 2) {
            $products = $products->orderBy('created_at', 'asc');
        } elseif ($request->sort == 3) {
            $products = $products->orderBy('new_price', 'desc');
        } elseif ($request->sort == 4) {
            $products = $products->orderBy('new_price', 'asc');
        } elseif ($request->sort == 5) {
            $products = $products->orderBy('name', 'asc');
        } elseif ($request->sort == 6) {
            $products = $products->orderBy('name', 'desc');
        } else {
            $products = $products->latest();
        }

        $min_price = $products->min('new_price');
        $max_price = $products->max('new_price');
        if($request->min_price && $request->max_price){
            $products = $products->where('new_price','>=',$request->min_price);
            $products = $products->where('new_price','<=',$request->max_price);
        }

        $products = $products
            ->with(['image', 'prosizes', 'procolors', 'variantPrices'])
            ->withAvg(['reviews as reviews_avg_ratting' => fn ($q) => $q->where('status', 'active')], 'ratting')
            ->paginate(24)
            ->withQueryString();

        $impproducts = Product::where(['status' => 1, 'approval_status' => 'approved', 'topsale' => 1])
            ->with('image')
            ->limit(6)
            ->select('id', 'name', 'slug','stock')
            ->get();

        return view('frontEnd.layouts.pages.childcategory', compact('childcategory', 'products', 'impproducts', 'min_price', 'max_price', 'childcategories','soldShow'));
    }

    public function details($slug)
    {
        $cacheKey = 'product_details_' . $slug;
        $details = Cache::remember($cacheKey, 600, function () use ($slug) {
            return Product::where(['slug' => $slug, 'status' => 1, 'approval_status' => 'approved'])
                ->with([
                    'image',
                    'images',
                    'category',
                    'subcategory',
                    'childcategory',
                    'brand',
                    'variantPrices.color',
                    'variantPrices.size',
                    'wholesalePrices'
                ])
                ->firstOrFail();
        });

        // Related products: limit 12, exclude current, eager load with cache to avoid N+1
        $relatedCacheKey = "product_related_cat_{$details->category_id}_ex_{$details->id}";
        $products = Cache::remember($relatedCacheKey, 600, function () use ($details) {
            return Product::where('category_id', $details->category_id)
                ->where('id', '!=', $details->id)
                ->where(['status' => 1, 'approval_status' => 'approved'])
                ->with(['image', 'category', 'brand', 'prosizes', 'procolors', 'variantPrices'])
                ->withAvg(['reviews as reviews_avg_ratting' => fn ($q) => $q->where('status', 'active')], 'ratting')
                ->select('id', 'name', 'slug', 'new_price', 'old_price', 'stock', 'category_id', 'brand_id', 'pro_unit')
                ->limit(12)
                ->get();
        });

        $shippingcharge = Cache::remember('shipping_charges_active', 300, fn() => ShippingCharge::where('status', 1)->get());

        // Single query for review count and average
        $reviewStats = Cache::remember("product_reviews_stats_{$details->id}", 300, function () use ($details) {
            return DB::table('reviews')
                ->where('product_id', $details->id)
                ->where('status', 'active')
                ->selectRaw('COUNT(*) as total, AVG(ratting) as average')
                ->first();
        });
        $productReviewsTotal = $reviewStats ? (int) $reviewStats->total : 0;
        $productReviewsAverage = $reviewStats && $reviewStats->average ? (float) $reviewStats->average : 0;

        $productReviews = Cache::remember("product_reviews_top3_{$details->id}", 300, function () use ($details) {
            return Review::where('product_id', $details->id)
                ->where('status', 'active')
                ->latest()
                ->limit(3)
                ->get();
        });

        return view('frontEnd.layouts.pages.details', compact(
            'details',
            'products',
            'shippingcharge',
            'productReviews',
            'productReviewsTotal',
            'productReviewsAverage'
        ));
    }

    public function loadProductReviews(Request $request)
    {
        $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'offset' => 'nullable|integer|min:0',
            'limit' => 'nullable|integer|min:1|max:20',
        ]);

        $productId = (int) $request->product_id;
        $offset = (int) $request->input('offset', 0);
        $limit = (int) $request->input('limit', 3);

        $baseQuery = Review::where('product_id', $productId)->where('status', 'active');
        $total = $baseQuery->count();
        $reviews = Review::where('product_id', $productId)
            ->where('status', 'active')
            ->latest()
            ->skip($offset)
            ->take($limit)
            ->get();

        $loaded = $offset + $reviews->count();

        return response()->json([
            'ok' => true,
            'html' => view('frontEnd.layouts.ajax.product-reviews', compact('reviews'))->render(),
            'loaded' => $loaded,
            'total' => $total,
            'has_more' => $loaded < $total,
        ]);
    }

    public function quickview(Request $request)
    {
        $product = Product::where(['id' => $request->id, 'status' => 1, 'approval_status' => 'approved'])
            ->with([
                'images',
                'image',
                'category',
                'brand',
                'variantPrices.color',
                'variantPrices.size',
                'wholesalePrices',
                'prosizes',
                'procolors'
            ])
            ->withCount('reviews')
            ->first();

        if (!$product) {
            return response()->json(['error' => 'Product not found'], 404);
        }

        $data['data'] = $product;
        $data['defaultAction'] = $request->get('action', 'cart');

        return view('frontEnd.layouts.ajax.quickview', $data);
    }

    public function livesearch(Request $request)
    {
        $products = Product::select('id', 'name', 'slug', 'new_price', 'old_price','stock')
            ->where('status', 1)
            ->where('approval_status', 'approved')
            ->with('image');
        if ($request->keyword) {
            $products = $products->where('name', 'LIKE', '%' . $request->keyword . "%");
        }
        if ($request->category) {
            $products = $products->where('category_id', $request->category);
        }
        $products = $products->get();

        if (empty($request->category) && empty($request->keyword)) {
            $products = [];
        }
        return view('frontEnd.layouts.ajax.search', compact('products'));
    }

    public function search(Request $request)
    {
        $products = Product::select('id', 'name', 'slug', 'new_price', 'old_price','stock')
            ->where('status', 1)
            ->where('approval_status', 'approved')
            ->with('image');
        if ($request->keyword) {
            $products = $products->where('name', 'LIKE', '%' . $request->keyword . "%");
        }
        if ($request->category) {
            $products = $products->where('category_id', $request->category);
        }
        $products = $products
            ->with(['image', 'prosizes', 'procolors'])
            ->withAvg(['reviews as reviews_avg_ratting' => fn ($q) => $q->where('status', 'active')], 'ratting')
            ->paginate(36)
            ->withQueryString();
        $keyword = $request->keyword;
        return view('frontEnd.layouts.pages.search', compact('products', 'keyword'));
    }

    public function shipping_charge(Request $request)
    {
        $divisionId = $request->filled('division_id') ? (int) $request->division_id : null;
        $districtId = $request->filled('district_id') ? (int) $request->district_id : ($request->filled('id') && is_numeric($request->id) ? (int) $request->id : null);
        $upazilaId  = $request->filled('upazila_id') ? (int) $request->upazila_id : null;

        if ($request->id === 'free_delivery') {
            Session::put('shipping', 0);
            Session::put('shipping_district_id', null);
            if ($request->ajax() && $request->wantsJson()) {
                return response()->json(['success' => true, 'charge' => 0, 'is_free' => true]);
            }
            return $request->boolean('campaign')
                ? view('frontEnd.layouts.ajax.campaign-cart-table')
                : view('frontEnd.layouts.ajax.cart');
        }

        // Calculate using central DeliveryChargeService
        $calc = \App\Services\DeliveryChargeService::calculate(null, $divisionId, $districtId, $upazilaId);
        $shippingFee = (float) $calc['charge'];

        Session::put('shipping', $shippingFee);
        Session::put('shipping_district_id', $districtId);

        if ($request->ajax() && $request->wantsJson()) {
            return response()->json([
                'success'       => true,
                'charge'        => $shippingFee,
                'is_free'       => $calc['is_free'],
                'active_method' => $calc['active_method'],
                'total_weight'  => $calc['total_weight'],
            ]);
        }

        return $request->boolean('campaign')
            ? view('frontEnd.layouts.ajax.campaign-cart-table')
            : view('frontEnd.layouts.ajax.cart');
    }

    public function contact()
    {
        $contact = Contact::where('status', 1)->first();
        $cmnmenu = CreatePage::where('status', 1)->get();

        return view('frontEnd.layouts.pages.contact', compact('contact', 'cmnmenu'));
    }

    public function contactStore(Request $request)
    {
        $request->validate([
            'name'    => 'required|string|max:255',
            'phone'   => 'required|numeric',
            'email'   => 'required|email|max:255',
            'subject' => 'required|string|max:255',
            'message' => 'required|string',
        ]);

        \App\Models\Contact::create([
            'name'    => $request->name,
            'mobile'  => $request->phone,
            'email'   => $request->email,
            'subject' => $request->subject,
            'message' => $request->message,
        ]);

        $adminEmail = 'admin@example.com';
        try {
            \Mail::to($adminEmail)->send(new \App\Mail\ContactMail($request->all()));
        } catch (\Exception $e) {
            \Log::error('Email send failed: ' . $e->getMessage());
        }

        Toastr::success('✅ আপনার বার্তাটি সফলভাবে পাঠানো হয়েছে!', 'Success');
        return back();
    }

    public function page($slug)
    {
        $page = CreatePage::where('slug', $slug)->firstOrFail();
        return view('frontEnd.layouts.pages.page', compact('page'));
    }

    public function districts(Request $request)
    {
        $areas = District::where(['district' => $request->id])->pluck('area_name', 'id');
        return response()->json($areas);
    }

    public function campaign($slug)
    {
        $campaign_data = Campaign::where('slug', $slug)->with('images')->firstOrFail();

        $products = Product::query()
            ->where(function ($q) use ($campaign_data) {
                $q->whereIn('id', function ($query) use ($campaign_data) {
                    $query->select('product_id')
                        ->from('campaign_product')
                        ->where('campaign_id', $campaign_data->id);
                })->orWhere('id', $campaign_data->product_id);
            })
            ->where('status', 1)
            ->where('approval_status', 'approved')
            ->with(['image', 'colors', 'sizes', 'variantPrices.color', 'variantPrices.size', 'wholesalePrices'])
            ->get();

        foreach ($products as $p) {
            if (!$p->relationLoaded('variantPrices') || $p->variantPrices->isEmpty()) {
                $p->load(['variantPrices.color', 'variantPrices.size']);
            }
        }

        // প্রোডাক্ট ডিটেইলস পেজের মতোই variantPrices থেকে কালার/সাইজ (ল্যান্ডিং পেজ JS)
        $campaignVariants = [];
        foreach ($products as $p) {
            $productColors = $p->variantPrices->pluck('color')->unique('id')->filter()->values();
            $productSizes  = $p->variantPrices->pluck('size')->unique('id')->filter()->values();

            if ($productColors->isEmpty() && $productSizes->isEmpty()) {
                $productColors = $p->colors;
                $productSizes  = $p->sizes;
            }

            $campaignVariants[(string) $p->id] = [
                'colors' => $productColors->map(function ($c) {
                    $label = $c->getDisplayName() ?? $c->colorName ?? $c->color_name ?? null;
                    if (empty($label) && !empty($c->color)) {
                        $label = $c->color;
                    }
                    return [
                        'id'   => (int) $c->id,
                        'name' => $label ?: ('Color #' . $c->id),
                        'hex'  => $c->color ?? null,
                    ];
                })->filter(fn ($item) => !empty($item['id']))->values()->all(),
                'sizes' => $productSizes->map(function ($s) {
                    $label = $s->sizeName ?? $s->size_name ?? $s->name ?? null;
                    return [
                        'id'   => (int) $s->id,
                        'name' => $label ?: ('Size #' . $s->id),
                    ];
                })->filter(fn ($item) => !empty($item['id']))->values()->all(),
            ];
        }

        Cart::instance('shopping')->destroy();
        $product = $products->first();
        if ($product) {
            ShoppingController::setCampaignCartProduct($product, null, null);
        }

        $calc = \App\Services\DeliveryChargeService::calculate();
        Session::put('shipping', (float) $calc['charge']);
        Session::put('shipping_district_id', null);

        $shippingcharge = collect();

        $divisions = \App\Models\DeliveryDivision::active()->ordered()->get();
        $generalsetting = GeneralSetting::first();

        // Page builder দিয়ে ডিজাইন করা থাকলে আলাদা ভিউ (যদি টেমপ্লেট ফাইল থাকে)
        if (!empty($campaign_data->page_html) && view()->exists('frontEnd.layouts.pages.campaign.campaign-builder')) {
            return view('frontEnd.layouts.pages.campaign.campaign-builder', compact('campaign_data', 'products', 'shippingcharge', 'campaignVariants', 'divisions', 'generalsetting'));
        }

        return view('frontEnd.layouts.pages.campaign.campaign', compact('campaign_data', 'products', 'shippingcharge', 'campaignVariants', 'divisions', 'generalsetting'));
    }

    public function payment_success(Request $request)
    {
        $order_id = $request->order_id;
        $shurjopay_service = new ShurjopayController();
        $json = $shurjopay_service->verify($order_id);
        $data = json_decode($json);

        if ($data[0]->sp_code != 1000) {
            Toastr::error('Your payment failed, try again', 'Oops!');
            return redirect()->route('home');
        }

        if ($data[0]->value1 == 'customer_payment') {
            $customer = Customer::find(Auth::guard('customer')->user()->id);

            $order = new Order();
            $order->invoice_id   = $data[0]->id;
            $order->amount       = $data[0]->amount;
            $order->customer_id  = Auth::guard('customer')->user()->id;
            $order->order_status = $data[0]->bank_status;
            $order->save();

            $payment = new Payment();
            $payment->order_id       = $order->id;
            $payment->customer_id    = Auth::guard('customer')->user()->id;
            $payment->payment_method = 'shurjopay';
            $payment->amount         = $order->amount;
            $payment->trx_id         = $data[0]->bank_trx_id;
            $payment->sender_number  = $data[0]->phone_no;
            $payment->payment_status = 'paid';
            $payment->save();

            // Order details + stock update helper
            OrderHelper::saveOrderDetails($order);

            Cart::instance('shopping')->destroy();
            Toastr::success('Thanks, Your payment send successfully', 'Success!');
            return redirect()->route('home');
        }

        Toastr::error('Something wrong, please try again', 'Error!');
        return redirect()->route('home');
    }

    public function payment_cancel(Request $request)
    {
        $order_id = $request->order_id;
        $shurjopay_service = new ShurjopayController();
        $json = $shurjopay_service->verify($order_id);
        $data = json_decode($json);

        Toastr::error('Your payment cancelled', 'Cancelled!');
        return redirect()->route('home');
    }

    public function offers()
    {
        return view('frontEnd.layouts.pages.offers');
    }

    /**
     * Helper: প্রোডাক্টের stock কলাম থেকে available স্টক বের করবে
     * products টেবিলে stock / qty / quantity – যেটা আছে সেটাই ব্যবহার করবে
     */
    protected function getAvailableStock(Product $product)
    {
        if (isset($product->stock)) {
            return (int) $product->stock;
        }

        if (isset($product->qty)) {
            return (int) $product->qty;
        }

        if (isset($product->quantity)) {
            return (int) $product->quantity;
        }

        // কোনো stock-সংক্রান্ত কলাম না থাকলে null রিটার্ন করবে
        return null;
    }

    // Wholesale Products Page
    public function wholesaleProducts(Request $request)
    {
        $query = Product::where('status', 1)
            ->where('approval_status', 'approved')
            ->where('is_wholesale', 1)
            ->with(['image', 'category', 'brand', 'reviews']);

        // Search
        if ($request->keyword) {
            $query->where('name', 'like', '%' . $request->keyword . '%');
        }

        // Category filter
        if ($request->category) {
            $query->where('category_id', $request->category);
        }

        // Sort
        switch ($request->sort) {
            case '2':
                $query->orderBy('id', 'ASC');
                break;
            case '3':
                $query->orderBy('wholesale_price', 'DESC');
                break;
            case '4':
                $query->orderBy('wholesale_price', 'ASC');
                break;
            case '5':
                $query->orderBy('name', 'ASC');
                break;
            case '6':
                $query->orderBy('name', 'DESC');
                break;
            default:
                $query->orderBy('id', 'DESC');
        }

        $products = $query->paginate(24);
        $categories = Category::where('status', 1)->where('parent_id', 0)->get();

        return view('frontEnd.layouts.pages.wholesale_products', compact('products', 'categories'));
    }

    public function salesNotifications()
    {
        $setting = \App\Models\NotificationSetting::instance();

        if (!$setting->is_enabled) {
            return response()->json(['enabled' => false, 'items' => []]);
        }

        $items = collect();

        if ($setting->show_real_orders) {
            $realNotifs = \App\Models\SaleNotification::where('is_real', 1)
                ->where('is_active', 1)
                ->orderByDesc('id')
                ->limit(50)
                ->get();

            foreach ($realNotifs as $n) {
                $timeText = 'কিছুক্ষণ আগে';
                if ($n->created_at) {
                    if ($n->created_at->diffInHours(now()) <= 12) {
                        $timeText = $n->created_at->diffForHumans();
                    } else {
                        $randomMins = rand(2, 40);
                        $timeText = $randomMins . ' মিনিট আগে';
                    }
                }
                $items->push([
                    'name'         => $n->customer_name,
                    'product_name' => \Str::limit($n->product_name, 55),
                    'product_url'  => $n->product_url ?? '#',
                    'image'        => $n->product_image ? asset($n->product_image) : null,
                    'time'         => $timeText,
                    'is_real'      => true,
                ]);
            }
        }

        if ($setting->show_fake_orders) {
            $customs = \App\Models\SaleNotification::where('is_active', 1)
                ->where('is_real', 0)
                ->orderBy('display_order')
                ->orderBy('id')
                ->get();

            foreach ($customs as $n) {
                $randomMins = rand(3, 48);
                $timeText = $randomMins . ' মিনিট আগে';
                $items->push([
                    'name'         => $n->customer_name,
                    'product_name' => \Str::limit($n->product_name, 55),
                    'product_url'  => $n->product_url ?? '#',
                    'image'        => $n->product_image ? asset($n->product_image) : null,
                    'time'         => $timeText,
                    'is_real'      => false,
                ]);
            }
        }

        return response()->json([
            'enabled'          => true,
            'display_duration' => $setting->display_duration * 1000,
            'interval_min'     => $setting->interval_min     * 1000,
            'interval_max'     => $setting->interval_max     * 1000,
            'items'            => $items->shuffle()->values(),
        ]);
    }
}
