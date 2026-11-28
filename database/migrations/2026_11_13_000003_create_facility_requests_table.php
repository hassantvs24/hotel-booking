<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A property owner asks for a facility that is not in the list yet. The admin keeps the list, so the admin decides: the facility
 * is added to the list (and ticked for the owner's hotel when it is a hotel facility), or the request is turned down with a reason.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('facility_requests')) {
            return;
        }

        Schema::create('facility_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 80);
            $table->enum('facility_for', ['Property', 'Room'])->default('Property');   // for the whole hotel, or for a room
            $table->string('group_hint', 80)->nullable();                             // the group the owner thinks it belongs to (free text)
            $table->text('why')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
            $table->unsignedBigInteger('facility_id')->nullable();                    // the group the admin put it in
            $table->unsignedBigInteger('sub_facility_id')->nullable();                // the facility that was added (or already existed)
            $table->text('reason')->nullable();                                       // why it was turned down
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'id']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facility_requests');
    }
};
