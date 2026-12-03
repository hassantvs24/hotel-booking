<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // when the "your stay starts tomorrow" email was sent, so it is only ever sent once per booking
            $table->timestamp('checkin_reminded_at')->nullable()->after('review_requested_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('checkin_reminded_at');
        });
    }
};
