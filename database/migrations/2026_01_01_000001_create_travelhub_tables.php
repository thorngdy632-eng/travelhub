<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->string('role', 20)->default('traveler'));
        Schema::create('provinces', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('name_km');
        });
        Schema::create('fuel_prices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('province_id')->constrained()->cascadeOnDelete();
            $t->string('fuel_type', 20);
            $t->unsignedInteger('price'); // riel per litre
            $t->date('price_date');
            $t->timestamps();
            $t->unique(['province_id', 'fuel_type', 'price_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_prices');
        Schema::dropIfExists('provinces');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('role'));
    }
};
