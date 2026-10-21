<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ordenes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null'); // La orden se conserva si el usuario borra su cuenta
            $table->decimal('total', 10, 2);
            $table->enum('tipo_entrega', ['domicilio', 'tienda'])->default('domicilio');
            $table->string('direccion_envio')->nullable();
            $table->string('telefono_contacto', 20);
            $table->enum('estado', ['pendiente', 'preparando', 'enviado', 'listo_para_recoger', 'entregado', 'cancelado'])->default('pendiente');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ordenes');
    }
};
