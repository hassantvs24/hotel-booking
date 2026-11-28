<?php

use App\Http\Controllers\API\Admin\ACL\PermissionController;
use App\Http\Controllers\API\Admin\ACL\RoleController;
use App\Http\Controllers\API\Admin\ACL\UserController;
use App\Http\Controllers\API\Admin\Booking\BookingController;
use App\Http\Controllers\API\Admin\Booking\BookingRequestController;
use App\Http\Controllers\API\Admin\Booking\RefundController;
use App\Http\Controllers\API\Admin\Booking\RoomRequestController;
use App\Http\Controllers\API\Admin\Dashboard\DashboardController;
use App\Http\Controllers\API\Admin\Location\CityController;
use App\Http\Controllers\API\Admin\Location\CountryController;
use App\Http\Controllers\API\Admin\Location\LocationBrowseController;
use App\Http\Controllers\API\Admin\Location\LocationManageController;
use App\Http\Controllers\API\Admin\Location\PlaceController;
use App\Http\Controllers\API\Admin\Location\StateController;
use App\Http\Controllers\API\Admin\Property\Facility\FacilityController;
use App\Http\Controllers\API\Admin\Property\Facility\SubFacilityController;
use App\Http\Controllers\API\Admin\Property\PropertyCategoryController;
use App\Http\Controllers\API\Admin\Property\PropertyController;
use App\Http\Controllers\API\Admin\Property\PropertyRequestController;
use App\Http\Controllers\API\Admin\Property\PropertyRuleController;
use App\Http\Controllers\API\Admin\Property\PropertySettingController;
use App\Http\Controllers\API\Admin\Property\Room\BedTypeController;
use App\Http\Controllers\API\Admin\Property\Room\PriceTypeController;
use App\Http\Controllers\API\Admin\Property\Room\RoomController;
use App\Http\Controllers\API\Admin\Property\Room\RoomTypeController;
use App\Http\Controllers\API\Admin\Review\ReviewCategoryController;
use App\Http\Controllers\API\Admin\Review\ReviewController;
use App\Http\Controllers\API\Admin\Surrounding\SurroundingController;
use App\Http\Controllers\API\Admin\Surrounding\SurroundingPlaceController;
use App\Http\Controllers\API\Admin\Profile\AdminProfileController;
use App\Http\Controllers\API\Admin\Notification\NotificationController;
use App\Http\Controllers\API\Admin\Notification\NotificationPreferenceController;
use App\Http\Controllers\API\ChatController;
use Illuminate\Support\Facades\Route;

// 'staff': only the admin and property owners get in at all; a guest account (anyone can sign up) gets a 403 on every route here
Route::middleware(['auth:sanctum', 'staff'])->prefix('admin')->group(function () {

    Route::prefix('chat')->controller(ChatController::class)->group(function () {
        Route::get('/conversations', 'index');
        Route::get('/conversations/{conversation}/messages', 'messages');
        Route::post('/conversations/{conversation}/messages', 'send')->middleware('throttle:30,1');
        Route::post('/conversations/{conversation}/read', 'read');
        Route::get('/conversations/{conversation}/requests', 'specialRequests');
        Route::post('/conversations/{conversation}/internal-notes', 'internalNote');
        Route::post('/conversations/{conversation}/status', 'setStatus');
        Route::post('/conversations/{conversation}/requests/{specialRequest}/respond', 'respondSpecialRequest');
    });

    /*----------------------------------------------------------
    | ACL
    ----------------------------------------------------------*/
    Route::prefix('acl')->middleware('admin.only')->group(function () {
        Route::apiResource('users',       UserController::class      )->except(['create', 'show', 'edit']);
        Route::apiResource('roles',       RoleController::class      )->except(['create', 'show', 'edit']);
        Route::apiResource('permissions', PermissionController::class)->except(['create', 'show', 'edit']);

        Route::get('permissions/all', [PermissionController::class, 'all']);
        Route::get('roles/all',       [RoleController::class,       'all']);
    });

    /*----------------------------------------------------------
    | Location
    ----------------------------------------------------------*/
    Route::prefix('location')->middleware('admin.write')->group(function () {
        Route::get('browse',        [LocationBrowseController::class, 'index']);
        Route::get('browse/search', [LocationBrowseController::class, 'search']);

        Route::post('world/{level}',          [LocationManageController::class, 'store']);
        Route::put('world/{level}/{id}',      [LocationManageController::class, 'update'])->whereNumber('id');
        Route::delete('world/{level}/{id}',   [LocationManageController::class, 'destroy'])->whereNumber('id');

        Route::apiResource('countries', CountryController::class)->except(['create', 'show', 'edit']);
        Route::apiResource('states',    StateController::class  )->except(['create', 'show', 'edit']);
        Route::apiResource('cities',    CityController::class   )->except(['create', 'show', 'edit']);
        Route::apiResource('places',    PlaceController::class  )->except(['create', 'show', 'edit']);

        Route::get('countries/all', [CountryController::class, 'all']);
        Route::get('states/all',    [StateController::class,   'all']);
        Route::get('cities/all',    [CityController::class,    'all']);
        Route::get('places/all',    [PlaceController::class,   'all']);
    });

    /*----------------------------------------------------------
    | Surroundings
    ----------------------------------------------------------*/
    // Shared lists: property owners can read them (to pick from), only the platform admin changes them
    Route::apiResource('surroundings', SurroundingController::class)->except(['create', 'show', 'edit'])->middleware('admin.write');
    Route::get('surroundings/all', [SurroundingController::class, 'all']);

    Route::apiResource('surrounding-places', SurroundingPlaceController::class)->except(['create', 'show', 'edit'])->middleware('admin.write');
    Route::get('surrounding-places/all', [SurroundingPlaceController::class, 'all']);

    /*----------------------------------------------------------
    | Facilities
    ----------------------------------------------------------*/
    // Facilities and sub facilities: the admin keeps the lists, property owners only pick from them
    Route::apiResource('facilities', FacilityController::class)->except(['create', 'show', 'edit'])->middleware('admin.write');
    Route::get('facilities/all', [FacilityController::class, 'all']);

    Route::apiResource('sub-facilities', SubFacilityController::class)->except(['create', 'show', 'edit'])->middleware('admin.write');
    Route::get('sub-facilities/all', [SubFacilityController::class, 'all']);

    // A facility an owner misses: the owner asks (and sees / takes back their own requests), the platform admin answers
    Route::prefix('facility-requests')->controller(\App\Http\Controllers\API\Admin\Property\Facility\FacilityRequestController::class)->group(function () {
        Route::post('/',      'store')->middleware('throttle:20,1');
        Route::get('/mine',   'mine');
        Route::delete('/{id}', 'cancel')->whereNumber('id');

        Route::middleware('admin.only')->group(function () {
            Route::get('/',                'index');
            Route::post('/{id}/approve',   'approve')->whereNumber('id');
            Route::post('/{id}/reject',    'reject')->whereNumber('id');
        });
    });

    /*----------------------------------------------------------
    | Reviews
    ----------------------------------------------------------*/
    Route::apiResource('review-categories', ReviewCategoryController::class)->except(['create', 'show', 'edit'])->middleware('admin.write');
    Route::get('review-categories/all', [ReviewCategoryController::class, 'all']);

    Route::apiResource('reviews', ReviewController::class)->except(['create', 'show', 'edit'])->middleware('admin.write');
    Route::get('reviews/all', [ReviewController::class, 'all']);

    Route::prefix('review-submissions')
        ->controller(\App\Http\Controllers\API\Admin\Review\ReviewSubmissionController::class)
        ->group(function () {
            Route::get('/', 'index');
            Route::get('/stats', 'stats');
            Route::get('/{submission}', 'show');
            Route::post('/{submission}/reply', 'reply');
            Route::put('/{submission}/status', 'updateStatus');
        });

    /*----------------------------------------------------------
    | Property rules
    ----------------------------------------------------------*/
    Route::apiResource('property-rules', PropertyRuleController::class)->except(['create', 'show', 'edit'])->middleware('admin.write');
    Route::get('property-rules/all', [PropertyRuleController::class, 'all']);

    /*----------------------------------------------------------
    | Properties
    ----------------------------------------------------------*/
    // Listing, adding, editing and deleting properties here is the admin's job; an owner manages their own property under property settings
    Route::apiResource('properties', PropertyController::class)->except(['create', 'show', 'edit'])->middleware('admin.only');
    Route::get('properties/all',                          [PropertyController::class, 'all']);
    Route::get('property/attributes',                     [PropertyController::class, 'propertyAttributes']);
    Route::put('properties/{property}/status',            [PropertyController::class, 'propertyAction'])->middleware('admin.only');
    Route::put('properties/{property}/verified',          [PropertyController::class, 'setVerified']);
    Route::get('property/{property}/details',             [PropertyController::class, 'details']);

    Route::get('property/requests',                       [PropertyRequestController::class, 'index']);
    Route::put('property/requests/{id}/update',           [PropertyRequestController::class, 'updateStatus']);
    Route::get('property/requests/{id}/verification',      [PropertyRequestController::class, 'verification']);
    Route::get('property/requests/{id}/verification/file/{kind}', [PropertyRequestController::class, 'verificationFile']);
    Route::put('property/requests/{id}/verification/{target}', [PropertyRequestController::class, 'verificationDecision']);

    Route::apiResource('property-categories', PropertyCategoryController::class)->except(['create', 'show', 'edit'])->middleware('admin.write');
    Route::get('property-categories/all', [PropertyCategoryController::class, 'all']);

    Route::put('properties/{property}/properties-setting', [PropertySettingController::class, 'update']);

    // A new property name waits for the admin; the owner can see and take back their own request
    Route::get('properties/{property}/name-request',    [\App\Http\Controllers\API\Admin\Property\PropertyChangeController::class, 'ownRequest']);
    Route::delete('properties/{property}/name-request', [\App\Http\Controllers\API\Admin\Property\PropertyChangeController::class, 'cancelOwnRequest']);

    // Platform admin: name requests, the log of every change (with undo), reports from guests and hiding photos / properties
    Route::prefix('property-changes')->middleware('admin.only')->group(function () {
        $changes = \App\Http\Controllers\API\Admin\Property\PropertyChangeController::class;
        $moderation = \App\Http\Controllers\API\Admin\Property\PropertyModerationController::class;

        Route::get('name-requests',               [$changes, 'nameRequests']);
        Route::put('name-requests/{id}/approve',  [$changes, 'approveName'])->whereNumber('id');
        Route::put('name-requests/{id}/reject',   [$changes, 'rejectName'])->whereNumber('id');
        Route::get('log',                         [$changes, 'log']);
        Route::post('log/{id}/revert',            [$changes, 'revert'])->whereNumber('id');

        Route::get('reports',                     [$moderation, 'reports']);
        Route::get('properties/{property}/photos', [$moderation, 'photos']);
        Route::post('reports/{id}/dismiss',       [$moderation, 'dismiss'])->whereNumber('id');
        Route::post('reports/{id}/hide-photo',    [$moderation, 'hidePhoto'])->whereNumber('id');
        Route::post('reports/{id}/hide-property', [$moderation, 'hideProperty'])->whereNumber('id');
        Route::post('properties/{property}/unhide', [$moderation, 'unhideProperty']);
        Route::post('photos/{media}/unhide',      [$moderation, 'unhidePhoto'])->whereNumber('media');
    });

    // VAT and service charge: platform rates (admin) and each property's own default (owner or admin)
    Route::get('settings/tax',  [\App\Http\Controllers\API\Admin\Property\TaxRateController::class, 'platform']);
    Route::put('settings/tax',  [\App\Http\Controllers\API\Admin\Property\TaxRateController::class, 'updatePlatform']);

    // money: commission and payout rules (platform admin only)
    Route::prefix('money')->controller(\App\Http\Controllers\API\Admin\Money\MoneySettingsController::class)->group(function () {
        Route::get('settings',               'show');
        Route::put('settings',               'update');
        Route::post('settings/confirm',      'confirm');
        Route::get('properties/{property}',  'property');
        Route::put('properties/{property}',  'updateProperty');
    });
    Route::prefix('money')->controller(\App\Http\Controllers\API\Admin\Money\MoneyReportController::class)->group(function () {
        Route::get('overview',                'overview');
        Route::get('vendors',                 'vendors');
        Route::get('vendors/{vendor}',        'vendor')->where('vendor', '[0-9]{1,18}');
        Route::get('bookings/{number}',       'booking')->where('number', '[0-9]{1,18}');
        Route::post('bookings/{number}/review', 'review')->where('number', '[0-9]{1,18}');
        Route::get('lines',                   'lines');
    });
    // money: payouts to vendors (platform admin only)
    Route::prefix('money')->middleware('admin.only')->controller(\App\Http\Controllers\API\Admin\Money\PayoutController::class)->group(function () {
        Route::get('payouts',                        'index');
        Route::post('payouts/generate',              'generate')->middleware('throttle:20,1');
        Route::get('payouts/{statement}',            'show')->where('statement', '[0-9]{1,18}');
        Route::get('payouts/{statement}/csv',        'csv')->where('statement', '[0-9]{1,18}');
        Route::post('payouts/{statement}/hold',      'hold')->where('statement', '[0-9]{1,18}');
        Route::post('payouts/{statement}/cancel',    'cancel')->where('statement', '[0-9]{1,18}');
        Route::post('payouts/{statement}/paid',      'paid')->where('statement', '[0-9]{1,18}')->middleware('throttle:20,1');
        Route::post('payouts/{statement}/reverse',   'reverse')->where('statement', '[0-9]{1,18}')->middleware('throttle:20,1');
        Route::post('bookings/{number}/hold',        'holdBooking')->where('number', '[0-9]{1,18}');
        Route::delete('bookings/{number}/hold',      'unholdBooking')->where('number', '[0-9]{1,18}');
    });
    // money: does SSLCommerz agree with our records, and did the bank receive what it should (platform admin only)
    Route::prefix('money/reconcile')->middleware('admin.only')->controller(\App\Http\Controllers\API\Admin\Money\ReconcileController::class)->group(function () {
        Route::get('/',                         'index');
        Route::get('expected',                  'expected');
        Route::post('run',                      'run')->middleware('throttle:10,1');
        Route::post('problems/{check}/resolve', 'resolve')->where('check', '[0-9]{1,18}');
        Route::post('deposits',                 'record')->middleware('throttle:20,1');
        Route::post('deposits/{deposit}/void',  'void')->where('deposit', '[0-9]{1,18}')->middleware('throttle:20,1');
    });
    // where a vendor wants to be paid: the vendor's own account (the admin names the vendor)
    Route::get('payout-account', [\App\Http\Controllers\API\Admin\Money\PayoutAccountController::class, 'show']);
    Route::put('payout-account', [\App\Http\Controllers\API\Admin\Money\PayoutAccountController::class, 'update'])->middleware('throttle:20,1');

    // a vendor's own money: what has been paid, what comes next, their own paid statements (always the signed-in user's own)
    Route::prefix('my-money')->middleware('throttle:60,1')->controller(\App\Http\Controllers\API\Admin\Money\MyMoneyController::class)->group(function () {
        Route::get('/',                          'summary');
        Route::get('statements',                 'statements');
        Route::get('statements/{statement}',     'statement')->where('statement', '[0-9]{1,18}');
        Route::get('statements/{statement}/csv', 'csv')->where('statement', '[0-9]{1,18}');
    });

    // the legal pages the admin edits
    Route::get('legal',         [\App\Http\Controllers\API\Admin\Legal\LegalDocumentController::class, 'index']);
    Route::get('legal/{slug}',  [\App\Http\Controllers\API\Admin\Legal\LegalDocumentController::class, 'show']);
    Route::put('legal/{slug}',  [\App\Http\Controllers\API\Admin\Legal\LegalDocumentController::class, 'update']);
    Route::get('properties/{property}/tax-rates', [\App\Http\Controllers\API\Admin\Property\TaxRateController::class, 'property']);
    Route::put('properties/{property}/tax-rates', [\App\Http\Controllers\API\Admin\Property\TaxRateController::class, 'updateProperty']);

    // Refund policy: set by the property owner only (admin can view)
    Route::get('properties/{property}/refund-policy', [\App\Http\Controllers\API\Admin\Property\PropertyRefundPolicyController::class, 'show']);
    Route::put('properties/{property}/refund-policy', [\App\Http\Controllers\API\Admin\Property\PropertyRefundPolicyController::class, 'update']);

    /*----------------------------------------------------------
    | Rooms
    ----------------------------------------------------------*/
    Route::apiResource('rooms', RoomController::class)->except(['create', 'show', 'edit']);
    Route::get('rooms/all',              [RoomController::class, 'all']);
    Route::get('rooms/{room}/details',   [RoomController::class, 'showDetails']);
    Route::post('rooms/{room}/duplicate', [RoomController::class, 'duplicate']);
    Route::get('rooms/usage',            [RoomController::class, 'usage']);
    Route::post('rooms/bulk-delete',     [RoomController::class, 'bulkDestroy']);
    Route::post('rooms/bulk-update',     [RoomController::class, 'bulkUpdate']);

    Route::apiResource('room-types',  RoomTypeController::class )->except(['create', 'show', 'edit']);
    Route::get('room-types/all',  [RoomTypeController::class,  'all']);

    Route::apiResource('bed-types',   BedTypeController::class  )->except(['create', 'show', 'edit']);
    Route::get('bed-types/all',   [BedTypeController::class,   'all']);

    Route::apiResource('price-types', PriceTypeController::class)->except(['create', 'show', 'edit'])->middleware('admin.write');
    Route::get('price-types/all', [PriceTypeController::class, 'all']);

    /*----------------------------------------------------------
    | Bookings
    ----------------------------------------------------------*/
    Route::get('bookings/stats',        [BookingController::class, 'stats']);
    Route::get('booking-check',         [BookingController::class, 'bookingCheck']);
    Route::apiResource('bookings', BookingController::class)->except(['create', 'show', 'edit']);
    Route::get('bookings/{id}/show',    [BookingController::class, 'show']);
    Route::get('bookings/{id}/guest-id', [BookingController::class, 'guestId']);
    Route::put('bookings/{id}/update',  [BookingController::class, 'updateStatus']);

    // ── Transactions ──────────────────────────────────────────────
    Route::get('transactions',        [\App\Http\Controllers\API\Admin\Booking\TransactionController::class, 'index']);
    Route::get('transactions/stats',  [\App\Http\Controllers\API\Admin\Booking\TransactionController::class, 'stats']);

    /*
|--------------------------------------------------------------------------
| Refund requests
|--------------------------------------------------------------------------
*/

    Route::get('refunds', [RefundController::class, 'index',]);
    Route::get('refunds/stats', [RefundController::class, 'stats',]);
    Route::get('refunds/{refund:refund_number}', [RefundController::class, 'show',]);
    Route::post('refunds/{refund:refund_number}/approve', [RefundController::class, 'approve',]);
    Route::post('refunds/{refund:refund_number}/check-status', [RefundController::class, 'checkStatus',]);
    Route::post('refunds/{refund:refund_number}/mark-refunded', [RefundController::class, 'markRefunded',]);
    Route::post('refunds/{refund:refund_number}/reject', [RefundController::class, 'reject',]);

    /*----------------------------------------------------------
    | Booking requests
    ----------------------------------------------------------*/
    Route::get('booking-request/all',           [BookingRequestController::class, 'all']);
    Route::put('booking-request/{id}/update',   [BookingRequestController::class, 'updateStatus']);
    Route::apiResource('booking-request', BookingRequestController::class)->except(['create', 'show', 'edit']);

    /*----------------------------------------------------------
    | Room requests (Bids)
    ----------------------------------------------------------*/
    Route::get('room-request/stats',            [RoomRequestController::class, 'stats']);
    Route::get('room-request/{id}/show',        [RoomRequestController::class, 'show']);
    Route::put('room-request/update/{id}',      [RoomRequestController::class, 'updateStatus']);
    Route::apiResource('room-request', RoomRequestController::class)->except(['create', 'show', 'edit']);

    /*----------------------------------------------------------
    | My profile: the signed-in person's own name, phone and password (admin and hotel owners)
    ----------------------------------------------------------*/
    Route::prefix('profile')->group(function () {
        Route::get('/',         [AdminProfileController::class, 'show']);
        Route::put('/',         [AdminProfileController::class, 'update']);
        Route::put('password',  [AdminProfileController::class, 'changePassword'])->middleware('throttle:6,1');
    });

    /*----------------------------------------------------------
    | Notifications
    ----------------------------------------------------------*/
    Route::prefix('notifications')->group(function () {
        Route::get('/',           [NotificationController::class, 'index']);
        Route::get('preferences', [NotificationPreferenceController::class, 'show']);
        Route::put('preferences', [NotificationPreferenceController::class, 'update']);
        Route::put('{id}/read',   [NotificationController::class, 'markRead']);
        Route::put('read-all',    [NotificationController::class, 'markAllRead']);
        Route::put('category/{category}/read', [NotificationController::class, 'markCategoryRead']);
    });

    /*----------------------------------------------------------
    | Dashboard
    ----------------------------------------------------------*/
    Route::prefix('dashboard')->group(function () {
        Route::get('/', [DashboardController::class, 'index']);
    });
});
