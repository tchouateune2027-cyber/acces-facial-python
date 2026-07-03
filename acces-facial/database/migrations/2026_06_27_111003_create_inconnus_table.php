<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inconnus', function (Blueprint $table) {
            $table->id();
            $table->string('photo')->nullable();
            $table->json('encoding')->nullable();
            $table->float('confiance')->nullable();
            $table->boolean('traite')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inconnus');
    }
};

