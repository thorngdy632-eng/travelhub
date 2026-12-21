<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('places', function (Blueprint $t) {
            $t->id();
            $t->string('type', 20)->index();
            $t->string('name', 150);
            $t->string('province', 60)->index();
            $t->text('description')->nullable();
            $t->string('phone', 30)->nullable();
            $t->decimal('price_usd', 8, 2)->nullable();
            $t->timestamps();
        });
        Schema::create('favorites', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('place_id')->constrained()->cascadeOnDelete();
            $t->primary(['user_id', 'place_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
        Schema::dropIfExists('places');
    }
};
