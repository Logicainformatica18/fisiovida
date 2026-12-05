<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Módulo 8: notas de evolución SOAP (texto cifrado). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('progress_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clinical_record_id')->constrained()->cascadeOnDelete();
            $table->date('noted_on');
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->unsignedTinyInteger('pain_score')->nullable();
            $table->text('subjective')->nullable();
            $table->text('objective')->nullable();
            $table->text('assessment')->nullable();
            $table->text('plan')->nullable();
            $table->auditColumns();
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('deletion_reason', 500)->nullable();

            $table->index(['clinical_record_id', 'noted_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('progress_notes');
    }
};
