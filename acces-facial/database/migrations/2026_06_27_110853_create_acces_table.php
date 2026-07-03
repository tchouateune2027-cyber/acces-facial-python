<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personne_id')
                ->nullable()
                ->constrained('personnes')
                ->nullOnDelete();
            $table->enum('statut', ['autorise', 'refuse', 'inconnu']);
            $table->string('photo_passage')->nullable();
            $table->float('confiance')->nullable();
            $table->string('source', 50)->default('ip_webcam');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acces');
    }
};
