<?php

namespace Database\Factories;

use App\Enums\MediaKind;
use App\Models\Patient;
use App\Models\PatientMedia;
use Illuminate\Database\Eloquent\Factories\Factory;

/** Registro de foto/video FICTICIO (el archivo debe crearse aparte si se necesita). @extends Factory<PatientMedia> */
class PatientMediaFactory extends Factory
{
    protected $model = PatientMedia::class;

    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory()->withConsent(),
            'kind' => MediaKind::Image,
            'path' => 'patients/0/media/'.strtolower((string) str()->ulid()).'.jpg',
            'mime' => 'image/jpeg',
            'size' => 150_000,
            'original_name' => 'IMG_0001.jpg',
            'description' => 'Postura en bipedestación, vista lateral.',
            'taken_on' => today()->toDateString(),
            'thumbnail_status' => PatientMedia::THUMB_NONE,
        ];
    }

    public function video(): static
    {
        return $this->state([
            'kind' => MediaKind::Video,
            'path' => 'patients/0/media/'.strtolower((string) str()->ulid()).'.mp4',
            'mime' => 'video/mp4',
            'size' => 5_000_000,
            'original_name' => 'marcha.mp4',
        ]);
    }
}
