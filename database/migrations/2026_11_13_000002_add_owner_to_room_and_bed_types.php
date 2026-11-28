<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Room types and bed types: the admin's are shared by every hotel (owner_user_id stays empty); a property owner can add their own,
 * which only they see and change. Every row that exists today stays shared.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['room_types', 'bed_types'] as $table) {
            if (!Schema::hasColumn($table, 'owner_user_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->unsignedBigInteger('owner_user_id')->nullable()->index();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['room_types', 'bed_types'] as $table) {
            if (Schema::hasColumn($table, 'owner_user_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn('owner_user_id');
                });
            }
        }
    }
};
