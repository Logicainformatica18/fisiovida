<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Módulo 3: historia clínica. Todo el texto clínico libre se guarda cifrado
 * (cast "encrypted", columnas text); las mediciones numéricas no.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_backgrounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('personal_history')->nullable();
            $table->text('family_history')->nullable();
            $table->text('surgical_history')->nullable();
            $table->text('allergies')->nullable();
            $table->text('current_medication')->nullable();
            $table->auditColumns();
            $table->timestamps();
        });

        Schema::create('clinical_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('physiotherapist_id')->constrained('users')->restrictOnDelete();
            $table->date('opened_on');
            $table->text('chief_complaint');
            $table->text('medical_diagnosis')->nullable();
            $table->text('referring_doctor')->nullable();
            $table->text('physio_diagnosis')->nullable();
            $table->text('treatment_goals')->nullable();
            $table->text('treatment_plan')->nullable();
            $table->string('status', 12)->default('abierta');
            $table->date('closed_on')->nullable();
            $table->text('discharge_notes')->nullable();
            $table->auditColumns();
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('deletion_reason', 500)->nullable();

            $table->index(['patient_id', 'status']);
        });

        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinical_record_id')->constrained()->cascadeOnDelete();
            $table->string('type', 15);
            $table->date('assessed_on');
            $table->foreignId('assessed_by')->constrained('users')->restrictOnDelete();
            $table->unsignedTinyInteger('pain_score')->nullable(); // EVA 0–10
            $table->text('pain_location')->nullable();
            $table->text('special_tests')->nullable();
            $table->text('observations')->nullable();
            $table->auditColumns();
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('deletion_reason', 500)->nullable();

            $table->index(['clinical_record_id', 'assessed_on']);
        });

        Schema::create('assessment_rom_measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->string('joint', 40);
            $table->string('movement', 40);
            $table->string('side', 10);
            $table->string('mode', 10);
            $table->smallInteger('degrees');
        });

        Schema::create('assessment_strength_measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->string('muscle_group', 40);
            $table->string('side', 10);
            $table->unsignedTinyInteger('grade'); // Daniels 0–5
        });

        // Valor anterior de cada campo clínico editado (cifrado).
        Schema::create('clinical_revisions', function (Blueprint $table) {
            $table->id();
            $table->morphs('revisable');
            $table->string('field', 60);
            $table->longText('old_value')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_revisions');
        Schema::dropIfExists('assessment_strength_measurements');
        Schema::dropIfExists('assessment_rom_measurements');
        Schema::dropIfExists('assessments');
        Schema::dropIfExists('clinical_records');
        Schema::dropIfExists('patient_backgrounds');
    }
};
