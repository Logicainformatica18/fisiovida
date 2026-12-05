<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Módulo 9: fotos y videos del paciente (archivos en el disco privado "clinic"). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clinical_record_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 10); // image | video
            $table->string('path');
            $table->string('mime', 100);
            $table->unsignedBigInteger('size');
            $table->text('original_name')->nullable(); // cifrado
            $table->text('description')->nullable(); // cifrado
            $table->date('taken_on');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->string('thumbnail_status', 10)->default('pending');
            $table->auditColumns();
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('deletion_reason', 500)->nullable();

            $table->index(['patient_id', 'taken_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_media');
    }
};
