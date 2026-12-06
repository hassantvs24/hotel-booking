<?php

use App\Console\Commands\DeleteExpiredHotelRequests;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();


// OFF ON PURPOSE. This old command soft-deletes every bid whose expiry has passed (Done and Declined ones too, which
// wipes the bid history and the 3-offer count), and it currently only survives because RoomRequest has no
// `room_request_accepteds` relation, so it crashes before deleting anything. Bid expiry is handled safely by
// ExpireRoomRequests below (it marks Timeout and never deletes). The booking-request table it also covered is empty.
// Schedule::command(DeleteExpiredHotelRequests::class)->everyFiveSeconds();

Schedule::job(new \App\Jobs\ExpireCartItems)->everyFiveMinutes();
Schedule::job(new \App\Jobs\ExpireUnpaidBookings)->everyFiveMinutes();
// A guest who paid and never came back to the site (closed the tab...) is found by asking SSLCommerz, so a paid booking is never left waiting
Schedule::command('payments:pickup-sandbox --days=1')->everyFiveMinutes()->withoutOverlapping(15)->runInBackground();
Schedule::job(new \App\Jobs\ExpireRoomRequests)->everyFiveMinutes();
// "an offer runs out within the hour" and "guests arrive tomorrow" for the property's people (dispatchSync: no queue worker needed)
// lines the property wrote to a guest while a mail had just gone out are emailed together once the quiet time is over
Schedule::call(fn () => app(\App\Services\Notify\GuestMessageMailer::class)->catchUp())->name('guest-message-catch-up')->everyMinute()->withoutOverlapping(5);
Schedule::call(fn () => \App\Jobs\SendVendorReminders::dispatchSync())->name('vendor-reminders')->everyFiveMinutes()->withoutOverlapping(10);

// "How was your stay?" — one email per booking a day or two after checkout (dispatchSync: no queue worker needed)
Schedule::call(fn () => \App\Jobs\SendReviewRequests::dispatchSync())->name('review-requests')->dailyAt('10:00')->withoutOverlapping(30);

// Outgoing email is queued on the database connection (see App\Support\Mail\DeferMail) so a slow or dead
// mail server can never hold up a request. This drains that mail queue every minute instead of a dedicated
// always-on worker: --stop-when-empty returns at once when there is nothing to send; --max-time caps a run
// so it never overlaps the next minute. Runs in the background so it does not hold up the other tasks.
Schedule::command('queue:work database --stop-when-empty --max-time=50 --tries=1')
    ->name('drain-mail-queue')->everyMinute()->withoutOverlapping()->runInBackground();

// Empty property drafts (nothing typed) left alone for 3 days; a draft with the owner's own content is never removed here
Schedule::job(new \App\Jobs\DeleteEmptyDrafts)->dailyAt('03:30');

// photos an owner removed are kept 30 days (the admin can bring them back), then deleted
Schedule::command('property:purge-removed-photos')->dailyAt('03:45');
// SSLCommerz finishes a refund within minutes (sandbox) — ask often so the page and the email do not lag behind.
// It only calls SSLCommerz when a refund is actually waiting, so running it every minute costs nothing otherwise.
Schedule::job(new \App\Jobs\CheckRefundStatuses)->everyMinute();

// Ask SSLCommerz whether it agrees with our payments (a few at a time, most urgent first). It only reports; see GatewayChecker.
Schedule::call(fn () => app(\App\Services\Money\GatewayChecker::class)->run(40, 40.0, false, true))->name('gateway-check')->everyTenMinutes()->withoutOverlapping(15);

// The money ledger: book every new payment and completed refund (see App\Services\Money\LedgerSync)
// (dispatchSync: it runs right here, so it works even when the site's queue has no worker running)
Schedule::call(fn () => \App\Jobs\SyncLedger::dispatchSync())->name('money-ledger-sync')->everyMinute()->withoutOverlapping(10);
