<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

// We want to simulate a request to /tax-rates as user 11
// Manually boot app and login
$app->boot();

// Mock request
$request = Illuminate\Http\Request::create('/tax-rates', 'GET');

// Login
$user = App\Models\User::find(11);
if (!$user) {
    die("User 11 not found\n");
}
Illuminate\Support\Facades\Auth::login($user);

// Handle request through kernel to hit middleware etc
try {
    $response = $kernel->handle($request);
    echo "Status: " . $response->getStatusCode() . "\n";
    echo substr($response->getContent(), 0, 1000);
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}
