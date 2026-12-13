<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Booking window per branch for a service or a category (e.g. Massage only at night in
     * one branch). Kept apart from service_branches because that pivot is deleted and
     * recreated whenever branches/services are re-assigned.
     * Exactly one of service_id / category_id is set on each row.
     */
    public function up(): void
    {
        if (Schema::hasTable('branch_booking_hours')) {
            return;
        }

        Schema::create('branch_booking_hours', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('service_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->time('booking_start_time');
            $table->time('booking_end_time');
            $table->timestamps();

            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
            $table->foreign('service_id')->references('id')->on('services')->onDelete('cascade');
            $table->foreign('category_id')->references('id')->on('categories')->onDelete('cascade');

            $table->unique(['branch_id', 'service_id']);
            $table->unique(['branch_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_booking_hours');
    }
};
