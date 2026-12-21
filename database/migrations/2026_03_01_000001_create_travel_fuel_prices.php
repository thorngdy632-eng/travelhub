<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', fn (Blueprint $t) => $t->string('role', 20)->default('traveler'));
        }
        // Keep the module 1 table (province_id) as a backup and copy its rows
        if (Schema::hasTable('fuel_prices') && ! Schema::hasColumn('fuel_prices', 'province')) {
            Schema::rename('fuel_prices', 'fuel_prices_old');
        }
        if (! Schema::hasTable('fuel_prices')) {
            Schema::create('fuel_prices', function (Blueprint $t) {
                $t->id();
                $t->string('province', 60);
                $t->string('fuel_type', 20);
                $t->unsignedInteger('price');
                $t->date('record_date');
                $t->timestamp('created_at')->useCurrent();
                $t->unique(['province', 'fuel_type', 'record_date']);
            });
        }
        if (Schema::hasTable('fuel_prices_old')) {
            DB::table('fuel_prices')->insertUsing(['province', 'fuel_type', 'price', 'record_date'],
                DB::table('fuel_prices_old as o')->join('provinces as p', 'p.id', '=', 'o.province_id')
                    ->select('p.name', 'o.fuel_type', 'o.price', 'o.price_date'));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_prices');
        if (Schema::hasTable('fuel_prices_old')) Schema::rename('fuel_prices_old', 'fuel_prices');
    }
};
