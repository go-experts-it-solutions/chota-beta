<?php
include __DIR__ . '/vendor/autoload.php';
$app = include __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Services\DeliveryZoneService;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Enums\CategoryStatusEnum;
use App\Enums\Product\ProductStatusEnum;
use App\Enums\Product\ProductVarificationStatusEnum;

$lat = 14.1969204;
$lng = 79.1554591;

echo "Debug for Lat: $lat, Lng: $lng\n";

$zoneInfo = DeliveryZoneService::getZonesAtPoint($lat, $lng);
echo "Zone Info: " . json_encode($zoneInfo, JSON_PRETTY_PRINT) . "\n";

if (!$zoneInfo['exists']) {
    echo "NO ZONE FOUND for these coordinates.\n";
    exit;
}

$storeIds = Product::getStoreIdsInZone($zoneInfo);
echo "Store IDs in Zone: " . implode(', ', $storeIds) . "\n";

if (empty($storeIds)) {
    echo "NO STORES FOUND in this zone.\n";
    exit;
}

$stores = Store::whereIn('id', $storeIds)->get(['id', 'name']);
echo "Stores in Zone:\n";
foreach ($stores as $store) {
    echo " - ID: {$store->id}, Name: {$store->name}\n";
}

$activeCategories = Category::whereNull('parent_id')
    ->where('status', CategoryStatusEnum::ACTIVE())
    ->get();

echo "Checking Root Categories:\n";
foreach ($activeCategories as $cat) {
    $subIds = Category::where('parent_id', $cat->id)->pluck('id')->prepend($cat->id)->toArray();
    
    $productCount = Product::whereIn('category_id', $subIds)
        ->where('verification_status', ProductVarificationStatusEnum::APPROVED())
        ->where('status', ProductStatusEnum::ACTIVE())
        ->whereHas('variants.storeProductVariants', function ($sq) use ($storeIds) {
            $sq->whereIn('store_id', $storeIds);
        })
        ->count();
    
    echo " - Category: {$cat->title} (ID: {$cat->id}), Product Count in Zone: $productCount\n";
}
