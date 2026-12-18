<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Password the family sets on the website; needed to set up the app on a phone
        // and to unlock a locked phone on the phone itself.
        Schema::table('users', function (Blueprint $table) {
            $table->string('app_password')->nullable()->after('license_key');
        });

        Schema::table('devices', function (Blueprint $table) {
            $table->timestamp('locked_at')->nullable()->after('is_active');
        });

        // Lock, unlock and alarm requests waiting for the phone to collect them
        Schema::create('device_commands', function (Blueprint $table) {
            $table->id();
            $table->uuid('device_id');
            $table->string('type', 20);
            $table->string('message', 200)->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->foreign('device_id')->references('id')->on('devices')->cascadeOnDelete();
            $table->index(['device_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_commands');
        Schema::table('devices', fn (Blueprint $table) => $table->dropColumn('locked_at'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('app_password'));
    }
};
