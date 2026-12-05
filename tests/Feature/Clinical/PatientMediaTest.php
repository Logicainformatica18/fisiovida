<?php

namespace Tests\Feature\Clinical;

use App\Jobs\GenerateMediaThumbnail;
use App\Models\AuditLog;
use App\Models\ClinicalRecord;
use App\Models\Patient;
use App\Models\PatientMedia;
use App\Models\User;
use App\Support\PrivateFiles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PatientMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('clinic');
        Queue::fake();
    }

    private function upload(Patient $patient, array $files, array $extra = [], ?User $user = null)
    {
        return $this->actingAs($user ?? User::factory()->fisioterapeuta()->create())
            ->post(route('patients.media.store', $patient), [
                'files' => $files,
                'taken_on' => today()->toDateString(),
                'description' => 'Postura lateral',
                ...$extra,
            ]);
    }

    /** Crea un archivo real en el disco falso y su registro. */
    private function storedMedia(array $attributes = []): PatientMedia
    {
        $media = PatientMedia::factory()->create($attributes);
        Storage::disk('clinic')->put($media->path, str_repeat('x', 2048));

        return $media;
    }

    public function test_reception_cannot_see_or_upload_media(): void
    {
        $media = $this->storedMedia();
        $reception = User::factory()->recepcion()->create();

        $this->actingAs($reception)->get(route('patients.media.index', $media->patient))->assertForbidden();
        $this->upload($media->patient, [UploadedFile::fake()->image('a.jpg')], user: $reception)->assertForbidden();
        $this->actingAs($reception)
            ->get(PrivateFiles::signedUrl('patients.media.file', ['patient' => $media->patient_id, 'medium' => $media->id]))
            ->assertForbidden();
    }

    public function test_upload_is_blocked_without_media_consent(): void
    {
        $noConsent = Patient::factory()->create();
        $noMedia = Patient::factory()->withConsent(media: false)->create();

        $this->upload($noConsent, [UploadedFile::fake()->image('a.jpg')])->assertForbidden();
        $this->upload($noMedia, [UploadedFile::fake()->image('a.jpg')])->assertForbidden();
        $this->assertSame(0, PatientMedia::count());

        $this->actingAs(User::factory()->fisioterapeuta()->create())->get(route('patients.media.index', $noMedia))
            ->assertInertia(fn (Assert $page) => $page->where('can.upload', false)->where('can.hasMediaConsent', false));
    }

    public function test_photos_are_stored_privately_and_queue_a_thumbnail(): void
    {
        $patient = Patient::factory()->withConsent()->create();
        $record = ClinicalRecord::factory()->create(['patient_id' => $patient->id]);

        $this->upload($patient, [UploadedFile::fake()->image('IMG_1.jpg', 800, 600), UploadedFile::fake()->image('IMG_2.png', 300, 300)], [
            'clinical_record_id' => $record->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, PatientMedia::count());
        $media = PatientMedia::first();
        Storage::disk('clinic')->assertExists($media->path);
        $this->assertStringStartsWith("patients/{$patient->id}/media/", $media->path);
        $this->assertStringNotContainsString('IMG_1', $media->path);
        $this->assertSame('IMG_1.jpg', $media->original_name);
        $this->assertSame($record->id, $media->clinical_record_id);
        $this->assertSame(PatientMedia::THUMB_PENDING, $media->thumbnail_status);
        Queue::assertPushed(GenerateMediaThumbnail::class, 2);
    }

    public function test_videos_get_no_thumbnail_job(): void
    {
        $patient = Patient::factory()->withConsent()->create();

        $this->upload($patient, [UploadedFile::fake()->create('marcha.mp4', 3000, 'video/mp4')])->assertSessionHasNoErrors();

        $media = PatientMedia::sole();
        $this->assertSame('video', $media->kind->value);
        $this->assertSame(PatientMedia::THUMB_NONE, $media->thumbnail_status);
        Queue::assertNothingPushed();
    }

    public function test_size_limits_differ_for_photos_and_videos(): void
    {
        config(['fisiovida.media.max_image_mb' => 1, 'fisiovida.media.max_video_mb' => 3]);
        $patient = Patient::factory()->withConsent()->create();

        $this->upload($patient, [UploadedFile::fake()->create('big.jpg', 2048, 'image/jpeg')])->assertSessionHasErrors('files.0');
        $this->upload($patient, [UploadedFile::fake()->create('ok.mp4', 2048, 'video/mp4')])->assertSessionHasNoErrors();
        $this->upload($patient, [UploadedFile::fake()->create('big.mp4', 4096, 'video/mp4')])->assertSessionHasErrors('files.0');
    }

    public function test_unsupported_formats_and_foreign_episodes_are_rejected(): void
    {
        $patient = Patient::factory()->withConsent()->create();
        $foreign = ClinicalRecord::factory()->create();

        $this->upload($patient, [UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')])->assertSessionHasErrors('files.0');
        $this->upload($patient, [UploadedFile::fake()->image('a.jpg')], ['clinical_record_id' => $foreign->id])->assertSessionHasErrors('clinical_record_id');
        $this->upload($patient, array_fill(0, 11, UploadedFile::fake()->image('a.jpg')))->assertSessionHasErrors('files');
    }

    public function test_thumbnail_job_creates_a_webp(): void
    {
        $patient = Patient::factory()->withConsent()->create();
        $file = UploadedFile::fake()->image('foto.jpg', 1600, 1200);
        $media = PatientMedia::factory()->create(['patient_id' => $patient->id, 'path' => PrivateFiles::store($file, 'patients/1/media'), 'thumbnail_status' => 'pending']);

        (new GenerateMediaThumbnail($media->id))->handle();

        $media->refresh();
        $this->assertSame(PatientMedia::THUMB_READY, $media->thumbnail_status);
        $this->assertSame(1600, $media->width);
        Storage::disk('clinic')->assertExists($media->thumbnail_path);
        [$w, $h] = getimagesizefromstring(Storage::disk('clinic')->get($media->thumbnail_path));
        $this->assertSame([480, 360], [$w, $h]);
    }

    public function test_thumbnail_job_skips_huge_or_broken_images(): void
    {
        config(['fisiovida.media.thumbnail_max_megapixels' => 1]);
        $big = PatientMedia::factory()->create(['path' => PrivateFiles::store(UploadedFile::fake()->image('b.jpg', 1500, 1000), 'x'), 'thumbnail_status' => 'pending']);
        $broken = $this->storedMedia(['thumbnail_status' => 'pending']);

        (new GenerateMediaThumbnail($big->id))->handle();
        (new GenerateMediaThumbnail($broken->id))->handle();

        $this->assertSame(PatientMedia::THUMB_FAILED, $big->fresh()->thumbnail_status);
        $this->assertSame(PatientMedia::THUMB_FAILED, $broken->fresh()->thumbnail_status);
    }

    public function test_files_need_a_signature_and_are_audited(): void
    {
        $media = $this->storedMedia();
        $user = User::factory()->fisioterapeuta()->create();
        $params = ['patient' => $media->patient_id, 'medium' => $media->id];

        $this->actingAs($user)->get(route('patients.media.file', $params))->assertForbidden();

        $response = $this->actingAs($user)->get(PrivateFiles::signedUrl('patients.media.file', $params));
        $response->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition'));
        $this->assertStringNotContainsString('IMG_0001', $response->headers->get('Content-Disposition'));

        $download = $this->actingAs($user)->get(PrivateFiles::signedUrl('patients.media.file', [...$params, 'download' => 1]));
        $this->assertStringContainsString('attachment', $download->headers->get('Content-Disposition'));

        // Fragmento intermedio de un video: no se vuelve a auditar.
        $this->actingAs($user)->withHeader('Range', 'bytes=1000-1999')
            ->get(PrivateFiles::signedUrl('patients.media.file', $params))
            ->assertStatus(206);

        $this->assertSame(1, AuditLog::where('event', 'viewed')->where('auditable_type', 'patient_media')->count());
        $this->assertSame(1, AuditLog::where('event', 'downloaded')->where('auditable_type', 'patient_media')->count());
    }

    public function test_media_of_another_patient_is_not_served(): void
    {
        $media = $this->storedMedia();
        $other = Patient::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(PrivateFiles::signedUrl('patients.media.file', ['patient' => $other->id, 'medium' => $media->id]))
            ->assertNotFound();
    }

    public function test_gallery_lists_media_with_signed_urls_and_space_used(): void
    {
        $media = $this->storedMedia(['size' => 2_500_000]);

        $this->actingAs(User::factory()->fisioterapeuta()->create())->get(route('patients.media.index', $media->patient))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('patients/media')
                ->has('media.data', 1)
                ->where('usedBytes', 2_500_000)
                ->where('media.data.0.description', 'Postura en bipedestación, vista lateral.')
                ->where('media.data.0.url', fn ($url) => str_contains($url, 'signature=')));

        $this->assertTrue(AuditLog::where('event', 'viewed')->where('auditable_type', 'patient')->exists());
    }

    public function test_uploader_and_admin_edit_only_admin_deletes(): void
    {
        $uploader = User::factory()->fisioterapeuta()->create();
        $media = $this->actingAs($uploader)->storedMedia();
        $url = route('patients.media.update', [$media->patient, $media]);
        $data = ['taken_on' => today()->toDateString(), 'description' => 'Nueva'];

        $this->actingAs(User::factory()->fisioterapeuta()->create())->put($url, $data)->assertForbidden();
        $this->actingAs($uploader)->put($url, $data)->assertSessionHasNoErrors();
        $this->assertSame('Nueva', $media->fresh()->description);

        $this->actingAs($uploader)->delete(route('patients.media.destroy', [$media->patient, $media]), ['reason' => 'x'])->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->delete(route('patients.media.destroy', [$media->patient, $media]), ['reason' => 'Foto equivocada'])->assertRedirect();
        $this->assertSoftDeleted($media);
        Storage::disk('clinic')->assertExists($media->path);
    }
}
