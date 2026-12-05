<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Módulo 5: descuentos predefinidos y registro de cada descuento aplicado. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discounts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('type', 12); // porcentaje | monto
            $table->unsignedInteger('value'); // % entero o céntimos
            $table->date('valid_from');
            $table->date('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->auditColumns();
            $table->timestamps();
        });

        Schema::create('discount_applications', function (Blueprint $table) {
            $table->id();
            $table->morphs('discountable');
            $table->foreignId('discount_id')->nullable()->constrained()->nullOnDelete(); // null = manual
            $table->string('name', 120);
            $table->string('type', 12);
            $table->unsignedInteger('value');
            $table->unsignedInteger('base_cents');
            $table->unsignedInteger('amount_cents');
            $table->string('reason', 500)->nullable();
            $table->foreignId('applied_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discount_applications');
        Schema::dropIfExists('discounts');
    }
};
