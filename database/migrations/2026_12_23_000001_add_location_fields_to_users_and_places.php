<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('latitude', 10, 6)->nullable();
            $table->decimal('longitude', 10, 6)->nullable();
            $table->decimal('location_accuracy', 8, 2)->nullable();
            $table->timestamp('location_updated_at')->nullable();
        });

        Schema::table('places', function (Blueprint $table) {
            $table->decimal('latitude', 10, 6)->nullable();
            $table->decimal('longitude', 10, 6)->nullable();
        });

        $coordinates = [
            'Angkor Wat' => ['latitude' => 13.4125, 'longitude' => 103.8670],
            'Royal Palace' => ['latitude' => 11.5636, 'longitude' => 104.9312],
            'Bokor National Park' => ['latitude' => 10.6271, 'longitude' => 104.0264],
        ];

        foreach ($coordinates as $name => $values) {
            DB::table('places')->where('name', $name)->update($values);
        }

        DB::table('places')
            ->where('province', 'Phnom Penh')
            ->whereIn('type', ['emergency'])
            ->whereNull('latitude')
            ->update(['latitude' => 11.5564, 'longitude' => 104.9282]);
    }

    public function down(): void
    {
        Schema::table('places', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'location_accuracy', 'location_updated_at']);
        });
    }
};
