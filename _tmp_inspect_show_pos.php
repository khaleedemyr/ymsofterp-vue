<?php

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

foreach (DB::select("SHOW COLUMNS FROM categories LIKE 'show_pos'") as $c) {
    print_r($c);
}

echo "\ncounts by show_pos:\n";
foreach (DB::table('categories')->selectRaw('show_pos, COUNT(*) as c')->groupBy('show_pos')->get() as $r) {
    echo '  value=' . var_export($r->show_pos, true) . " type=" . gettype($r->show_pos) . " count={$r->c}\n";
}

echo "\nsample categories:\n";
foreach (DB::table('categories')->orderBy('id')->limit(15)->get(['id', 'name', 'show_pos']) as $r) {
    echo "  #{$r->id} {$r->name} show_pos=" . var_export($r->show_pos, true) . "\n";
}
