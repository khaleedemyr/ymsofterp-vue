<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "=== Schema retail_non_food_items ===\n";
$cols = Schema::getColumnListing('retail_non_food_items');
echo implode(', ', $cols)."\n\n";

$type = DB::select("SHOW COLUMNS FROM retail_non_food_items WHERE Field IN ('price','subtotal','qty')");
foreach ($type as $t) {
    echo "{$t->Field}: Type={$t->Type} Null={$t->Null} Default=".var_export($t->Default, true)."\n";
}

echo "\n=== Actual price decimal scale in data ===\n";
$row = DB::selectOne("
    SELECT
        COUNT(*) AS total,
        MAX(LENGTH(SUBSTRING_INDEX(TRIM(TRAILING '0' FROM TRIM(TRAILING '.' FROM CAST(price AS CHAR))), '.', -1))) AS max_scale_trim0,
        MAX(CASE WHEN CAST(price AS CHAR) LIKE '%.%' THEN LENGTH(SUBSTRING_INDEX(CAST(price AS CHAR), '.', -1)) ELSE 0 END) AS max_scale_raw,
        MIN(price) AS min_price,
        MAX(price) AS max_price
    FROM retail_non_food_items
    WHERE price IS NOT NULL
");
print_r($row);

echo "\n=== Sample prices with most decimals (raw CAST) ===\n";
$samples = DB::select("
    SELECT id, item_name, price, qty, subtotal,
           CAST(price AS CHAR) AS price_str,
           CASE WHEN CAST(price AS CHAR) LIKE '%.%'
                THEN LENGTH(SUBSTRING_INDEX(CAST(price AS CHAR), '.', -1))
                ELSE 0 END AS scale_raw
    FROM retail_non_food_items
    WHERE price IS NOT NULL
    ORDER BY scale_raw DESC, id DESC
    LIMIT 15
");
foreach ($samples as $s) {
    echo "#{$s->id} scale={$s->scale_raw} price_str={$s->price_str} name={$s->item_name}\n";
}

echo "\n=== Count by decimal scale (trimmed trailing zeros) ===\n";
$dist = DB::select("
    SELECT scale, COUNT(*) cnt FROM (
        SELECT
            CASE
                WHEN price = FLOOR(price) THEN 0
                ELSE LENGTH(SUBSTRING_INDEX(TRIM(TRAILING '0' FROM TRIM(TRAILING '.' FROM CAST(price AS CHAR))), '.', -1))
            END AS scale
        FROM retail_non_food_items
        WHERE price IS NOT NULL
    ) x
    GROUP BY scale
    ORDER BY scale
");
foreach ($dist as $d) {
    echo "scale={$d->scale} cnt={$d->cnt}\n";
}

// also header totals if any
if (Schema::hasTable('retail_non_foods')) {
    echo "\n=== retail_non_foods money cols ===\n";
    $hcols = Schema::getColumnListing('retail_non_foods');
    echo implode(', ', $hcols)."\n";
    $money = array_values(array_filter($hcols, fn ($c) => preg_match('/price|total|amount|subtotal|grand/i', $c)));
    if ($money) {
        $in = "'" . implode("','", $money) . "'";
        foreach (DB::select("SHOW COLUMNS FROM retail_non_foods WHERE Field IN ($in)") as $t) {
            echo "{$t->Field}: {$t->Type}\n";
        }
    }
}
