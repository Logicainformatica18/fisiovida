<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Módulo 7: pagos (nunca se borran, se anulan) y su asignación a citas o paquetes. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('number')->unique(); // correlativo del comprobante interno
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->date('paid_on');
            $table->string('method', 15);
            $table->unsignedInteger('amount_cents');
            $table->string('reference', 60)->nullable(); // N.° de operación
            $table->text('notes')->nullable(); // cifrado
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason', 500)->nullable();
            $table->auditColumns();
            $table->timestamps();

            $table->index(['paid_on', 'voided_at']);
            $table->index(['patient_id', 'paid_on']);
        });

        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->morphs('allocatable'); // appointment | patient_package
            $table->unsignedInteger('amount_cents');
            $table->timestamps();
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->unsignedInteger('discount_cents')->default(0)->after('price_cents');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn('discount_cents');
        });
        Schema::dropIfExists('payment_allocations');
        Schema::dropIfExists('payments');
    }
};
