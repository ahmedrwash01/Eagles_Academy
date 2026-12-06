<?php

declare(strict_types=1);

use App\Modules\Access\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$owner = User::query()->where('is_owner', true)->first();
if ($owner === null) {
    fwrite(STDERR, "No owner user found.\n");
    exit(1);
}

$uris = ['/', '/players', '/coaches', '/schedule', '/private-bookings', '/attendance', '/subscriptions', '/pos', '/finance', '/content', '/academy-pages', '/banners', '/notifications', '/users', '/settings'];

foreach ($uris as $uri) {
    $request = Request::create($uri, 'GET');
    $app->instance('request', $request);
    auth()->login($owner);

    DB::flushQueryLog();
    DB::enableQueryLog();
    $start = microtime(true);
    $response = $kernel->handle($request);
    $ms = round((microtime(true) - $start) * 1000, 1);
    $queries = count(DB::getQueryLog());
    echo sprintf("%-22s  HTTP %d  %3d queries  %6.1f ms\n", $uri, $response->getStatusCode(), $queries, $ms);
}
