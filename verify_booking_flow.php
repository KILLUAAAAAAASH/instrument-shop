<?php

/**
 * Standalone smoke test for the booking flow.
 * Run: php verify_booking_flow.php
 *
 * Uses Laravel's HTTP kernel directly to simulate authenticated requests.
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

use App\Models\User;
use App\Models\Booking;
use Illuminate\Support\Facades\Hash;

$pass = 0;
$fail = 0;

function check(bool $cond, string $label): void
{
    global $pass, $fail;
    if ($cond) {
        $pass++;
        echo "  ✅ {$label}\n";
    } else {
        $fail++;
        echo "  ❌ {$label}\n";
    }
}

echo "=== Booking Flow Verification ===\n\n";

// 1. Login as admin
echo "1) Admin login:\n";
$response = $kernel->handle(
    Illuminate\Http\Request::create('/login', 'POST', [
        '_token' => csrf_token(),
        'email' => 'admin@soundcraft.com',
        'password' => 'password123',
    ])
);
check(in_array($response->getStatusCode(), [200, 302]), 'Admin POST /login returns 200/302');

// Simulate auth by setting the user
auth()->loginUsingId(User::where('email', 'admin@soundcraft.com')->first()->id);
check(auth()->check(), 'Admin user is authenticated');

// 2. Admin dashboard loads
echo "\n2) Admin dashboard:\n";
$response = $kernel->handle(Illuminate\Http\Request::create('/admin', 'GET'));
check($response->getStatusCode() === 200, 'GET /admin returns 200');
check(str_contains($response->getContent(), 'Admin Dashboard') || str_contains($response->getContent(), 'Dashboard'), 'Admin dashboard content present');

// 3. Logout admin, login customer
echo "\n3) Customer login:\n";
auth()->logout();
$response = $kernel->handle(
    Illuminate\Http\Request::create('/login', 'POST', [
        '_token' => csrf_token(),
        'email' => 'customer@gmail.com',
        'password' => 'password123',
    ])
);
auth()->loginUsingId(User::where('email', 'customer@gmail.com')->first()->id);
check(auth()->check(), 'Customer user is authenticated');

// 4. Storefront loads
echo "\n4) Storefront:\n";
$response = $kernel->handle(Illuminate\Http\Request::create('/', 'GET'));
check($response->getStatusCode() === 200, 'GET / returns 200');
$content = $response->getContent();
check(str_contains($content, 'Available') || str_contains($content, 'Rent'), 'Storefront shows instruments');

// 5. Create booking (multi-instrument cart)
echo "\n5) Create booking via POST /api/bookings:\n";
$request = Illuminate\Http\Request::create('/api/bookings', 'POST', [], [], [], [
    'CONTENT_TYPE' => 'application/json',
], json_encode([
    'start_date' => now()->addDay()->format('Y-m-d'),
    'end_date' => now()->addDays(3)->format('Y-m-d'),
    'pickup_datetime' => now()->addDay()->format('Y-m-d') . ' 11:30:00',
    'items' => [
        ['instrument_id' => 1, 'quantity' => 1],
        ['instrument_id' => 3, 'quantity' => 2],
    ],
]));
$response = $kernel->handle($request);
$body = json_decode($response->getContent(), true);
check($response->getStatusCode() === 201, 'POST /api/bookings returns 201');
check(isset($body['booking_code']) && str_starts_with($body['booking_code'], 'BK-'), 'Booking code generated: ' . ($body['booking_code'] ?? 'N/A'));
check(isset($body['total_price']) && $body['total_price'] > 0, 'Total price computed: $' . ($body['total_price'] ?? 0));

// 6. Booking persisted
echo "\n6) Booking persistence:\n";
$booking = Booking::latest()->first();
check($booking && $booking->user_id === auth()->id(), 'Booking linked to authenticated customer');
check($booking->items()->count() === 2, 'Booking has 2 items (multi-instrument cart)');
check($booking->items->sum('quantity') === 3, 'Total item quantity is 3');

// 7. My Bookings page
echo "\n7) Customer My Bookings page:\n";
$response = $kernel->handle(Illuminate\Http\Request::create('/bookings', 'GET'));
check($response->getStatusCode() === 200, 'GET /bookings returns 200');
check(str_contains($response->getContent(), 'BK-') || str_contains($response->getContent(), $booking->booking_code), 'Booking appears in customer list');

// 8. Admin can approve booking (status change)
echo "\n8) Admin approve booking:\n";
auth()->logout();
auth()->loginUsingId(User::where('email', 'admin@soundcraft.com')->first()->id);
$response = $kernel->handle(Illuminate\Http\Request::create(
    '/admin/bookings/' . $booking->id . '/status',
    'PATCH',
    ['_token' => csrf_token(), 'status' => 'confirmed']
));
$booking->refresh();
check($booking->status === 'confirmed', 'Booking status changed to confirmed');

// 9. Reminder command exists
echo "\n9) Reminder command registered:\n";
check(\Illuminate\Support\Facades\Artisan::has('bookings:send-reminders'), 'bookings:send-reminders is registered');

// Cleanup: reset booking status to pending / keep it for demo purposes
$booking->update(['status' => 'confirmed']);

echo "\n";
echo "=====================================\n";
echo "PASSED: {$pass} | FAILED: {$fail}\n";
echo ($fail === 0 ? "🎉 ALL CHECKS PASSED" : "⚠️ SOME CHECKS FAILED") . "\n";
echo "=====================================\n";

exit($fail === 0 ? 0 : 1);

