<?php

use Illuminate\Support\Facades\Route;

// Guard: endpoint publik tanpa auth wajib punya rate limit (throttle).
// Tanpa ini, /api/guest/* (data karyawan+absensi) dan QR scan bisa di-scrape bot.
test('public route punya throttle middleware', function (string $uri, string $method) {
    $route = collect(Route::getRoutes())->first(
        fn ($route) => $route->uri() === $uri && in_array($method, $route->methods(), true)
    );

    expect($route)->not->toBeNull("Route {$method} /{$uri} tidak ditemukan");

    $throttle = collect($route->gatherMiddleware())
        ->first(fn ($middleware) => is_string($middleware) && str_starts_with($middleware, 'throttle:'));

    expect($throttle)->not->toBeNull("Route {$method} /{$uri} belum punya throttle middleware");
})->with([
    ['api/guest/stats', 'GET'],
    ['api/guest/karyawan', 'GET'],
    ['api/guest/absensi', 'GET'],
    ['api/guest/interview', 'GET'],
    ['api/guest/master-data', 'GET'],
    ['api/v1/photo/{filename}', 'GET'],
    ['interview/scan/{token}', 'GET'],
    ['interview/scan/{token}/checkin', 'POST'],
    ['interview/details/{token}', 'GET'],
    ['join-call/scan/{token}', 'GET'],
    ['join-call/scan/{token}/checkin', 'POST'],
    ['join-call/details/{token}', 'GET'],
]);
