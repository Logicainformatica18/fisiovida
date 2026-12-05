<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinic_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->text('value')->nullable();
            $table->auditColumns();
            $table->timestamps();
        });

        Schema::create('business_hours', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('day_of_week')->unique(); // 1 = lunes … 7 = domingo (ISO)
            $table->boolean('is_open')->default(false);
            $table->time('opens_at')->nullable();
            $table->time('closes_at')->nullable();
            $table->auditColumns();
            $table->timestamps();
        });

        Schema::create('clinic_closures', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('reason', 150);
            $table->auditColumns();
            $table->timestamps();
        });

        // Horario por defecto: L-V 8:00-20:00, sábado 8:00-13:00, domingo cerrado.
        $now = now();
        DB::table('business_hours')->insert(array_map(fn (int $day) => [
            'day_of_week' => $day,
            'is_open' => $day <= 6,
            'opens_at' => $day <= 6 ? '08:00:00' : null,
            'closes_at' => match (true) {
                $day <= 5 => '20:00:00',
                $day === 6 => '13:00:00',
                default => null,
            },
            'created_at' => $now,
            'updated_at' => $now,
        ], range(1, 7)));
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_closures');
        Schema::dropIfExists('business_hours');
        Schema::dropIfExists('clinic_settings');
    }
};
