<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->nullable()->unique(); // HC-000001, se asigna al crear

            $table->string('first_name', 100);
            $table->string('last_name', 150);
            $table->string('document_type', 10);
            $table->string('document_number', 20);
            $table->date('birth_date');
            $table->string('sex', 1);

            $table->string('phone', 20)->nullable(); // opcional si es menor (basta el del apoderado)
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('district', 80)->nullable();
            $table->string('occupation', 120)->nullable();

            $table->string('emergency_contact_name', 150)->nullable();
            $table->string('emergency_contact_phone', 20)->nullable();
            $table->string('emergency_contact_relationship', 60)->nullable();

            $table->string('referral_source', 30)->nullable();
            $table->string('referral_detail', 150)->nullable();

            $table->text('notes')->nullable(); // cifrado (cast encrypted)

            $table->string('guardian_name', 150)->nullable();
            $table->string('guardian_document_type', 10)->nullable();
            $table->string('guardian_document_number', 20)->nullable();
            $table->string('guardian_relationship', 20)->nullable();
            $table->string('guardian_phone', 20)->nullable();

            $table->auditColumns();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['document_type', 'document_number']);
            $table->index(['last_name', 'first_name']);
            $table->index('phone');
            $table->index('birth_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
