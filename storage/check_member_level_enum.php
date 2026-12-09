<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$rows = DB::select("SHOW COLUMNS FROM member_apps_members LIKE 'member_level'");
echo json_encode($rows, JSON_PRETTY_PRINT) . PHP_EOL;

$levels = DB::table('member_apps_members')->select('member_level')->distinct()->pluck('member_level');
echo 'distinct=' . json_encode($levels) . PHP_EOL;
