<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            // Android ID: recognises the same phone after a reinstall
            $table->string('hardware_id', 64)->nullable()->after('device_id');
            $table->index(['user_id', 'hardware_id']);
        });

        Schema::table('location_pings', function (Blueprint $table) {
            $table->float('speed')->nullable()->after('accuracy'); // metres per second
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            // MySQL needs an index on user_id for the foreign key
            $table->index('user_id');
            $table->dropIndex(['user_id', 'hardware_id']);
            $table->dropColumn('hardware_id');
        });

        Schema::table('location_pings', function (Blueprint $table) {
            $table->dropColumn('speed');
        });
    }
};
