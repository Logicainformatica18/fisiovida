<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('recepcion')->after('password')->index();
            $table->boolean('attends_patients')->default(false)->after('role');
            $table->string('agenda_color', 7)->nullable()->after('attends_patients');
            $table->string('phone', 20)->nullable()->after('email');
            $table->boolean('is_active')->default(true)->after('agenda_color');
            $table->boolean('must_change_password')->default(false)->after('is_active');
            $table->auditColumns();
        });

        // Antes de este módulo todos los usuarios tenían acceso completo:
        // se conservan como administradores.
        DB::table('users')->update(['role' => 'admin', 'attends_patients' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            $table->dropIndex(['role']);
            $table->dropColumn([
                'role', 'attends_patients', 'agenda_color', 'phone', 'is_active',
                'must_change_password', 'created_by', 'updated_by',
            ]);
        });
    }
};
