<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Módulo 6: agenda de citas + appointment_id opcional en SOAP, fotos/videos y sesiones de paquete. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('professional_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('patient_package_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 12)->default('programada');
            $table->unsignedInteger('price_cents')->default(0);
            $table->text('notes')->nullable(); // cifrado
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason', 500)->nullable();
            $table->auditColumns();
            $table->timestamps();

            $table->index(['professional_id', 'starts_at']);
            $table->index(['patient_id', 'starts_at']);
            $table->index(['starts_at', 'status']);
        });

        Schema::table('progress_notes', function (Blueprint $table) {
            $table->foreignId('appointment_id')->nullable()->after('clinical_record_id')->constrained()->nullOnDelete();
        });
        Schema::table('patient_media', function (Blueprint $table) {
            $table->foreignId('appointment_id')->nullable()->after('clinical_record_id')->constrained()->nullOnDelete();
        });
        Schema::table('package_usages', function (Blueprint $table) {
            $table->foreignId('appointment_id')->nullable()->after('patient_package_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        foreach (['package_usages', 'patient_media', 'progress_notes'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('appointment_id');
            });
        }
        Schema::dropIfExists('appointments');
    }
};
