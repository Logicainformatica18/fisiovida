<?php

namespace Tests\Feature\Patients;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientValidationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return [
            'first_name' => 'Jorge',
            'last_name' => 'Huamán',
            'document_type' => 'dni',
            'document_number' => '40404040',
            'birth_date' => now()->subYears(40)->toDateString(),
            'sex' => 'M',
            'phone' => '987654321',
            ...$overrides,
        ];
    }

    private function submit(array $data)
    {
        return $this->actingAs(User::factory()->create())->post(route('patients.store'), $data);
    }

    public function test_required_fields(): void
    {
        $this->submit([])->assertSessionHasErrors(['first_name', 'last_name', 'document_type', 'document_number', 'birth_date', 'sex', 'phone']);
    }

    public function test_document_format_depends_on_type(): void
    {
        $this->submit($this->payload(['document_number' => '1234567']))->assertSessionHasErrors(['document_number' => 'El DNI debe tener exactamente 8 dígitos.']);
        $this->submit($this->payload(['document_number' => 'ABC12345']))->assertSessionHasErrors('document_number');
        $this->submit($this->payload(['document_type' => 'ce', 'document_number' => '12345']))->assertSessionHasErrors('document_number');
        $this->submit($this->payload(['document_type' => 'pasaporte', 'document_number' => 'x1']))->assertSessionHasErrors('document_number');

        $this->submit($this->payload(['document_type' => 'ce', 'document_number' => '001234567']))->assertSessionHasNoErrors();
        $this->submit($this->payload(['document_type' => 'pasaporte', 'document_number' => 'ab 123-456']))->assertSessionHasNoErrors();
        $this->assertSame('AB123456', Patient::where('document_type', 'pasaporte')->value('document_number'));
    }

    public function test_document_must_be_unique_also_against_deleted_patients(): void
    {
        $this->submit($this->payload())->assertSessionHasNoErrors();
        $this->submit($this->payload(['first_name' => 'Otro']))->assertSessionHasErrors('document_number');

        Patient::first()->delete();

        $this->submit($this->payload(['first_name' => 'Otro']))
            ->assertSessionHasErrors(['document_number' => 'Ese documento pertenece al paciente eliminado HC-000001. Un administrador puede restaurarlo.']);

        // Mismo número con otro tipo de documento: permitido.
        $this->submit($this->payload(['document_type' => 'ce', 'document_number' => '040404040']))->assertSessionHasNoErrors();
    }

    public function test_editing_keeps_its_own_document(): void
    {
        $patient = Patient::factory()->create(['document_number' => '40404040']);

        $this->actingAs(User::factory()->create())
            ->put(route('patients.update', $patient), $this->payload())
            ->assertSessionHasNoErrors();
    }

    public function test_birth_date_cannot_be_future_or_absurd(): void
    {
        $this->submit($this->payload(['birth_date' => now()->addDay()->toDateString()]))->assertSessionHasErrors('birth_date');
        $this->submit($this->payload(['birth_date' => '1890-01-01']))->assertSessionHasErrors('birth_date');
        $this->submit($this->payload(['birth_date' => '05/12/1990']))->assertSessionHasErrors('birth_date');
    }

    public function test_minors_require_a_guardian_and_patient_phone_is_optional(): void
    {
        $minor = $this->payload(['birth_date' => now()->subYears(10)->toDateString(), 'phone' => null]);

        $this->submit($minor)->assertSessionHasErrors([
            'guardian_name', 'guardian_document_type', 'guardian_document_number', 'guardian_relationship', 'guardian_phone',
        ])->assertSessionDoesntHaveErrors('phone');

        $this->submit([...$minor,
            'guardian_name' => 'Carmen Huamán',
            'guardian_document_type' => 'dni',
            'guardian_document_number' => '12345678',
            'guardian_relationship' => 'madre',
            'guardian_phone' => '912345678',
        ])->assertSessionHasNoErrors();

        $patient = Patient::firstOrFail();
        $this->assertTrue($patient->isMinor());
        $this->assertNull($patient->phone);
        $this->assertSame('Carmen Huamán', $patient->guardian_name);
    }

    public function test_seventeen_and_eighteen_year_boundary(): void
    {
        $this->submit($this->payload(['birth_date' => now()->subYears(18)->addDay()->toDateString(), 'phone' => null]))
            ->assertSessionHasErrors('guardian_name');

        $this->submit($this->payload(['birth_date' => now()->subYears(18)->toDateString(), 'phone' => null]))
            ->assertSessionHasErrors('phone')
            ->assertSessionDoesntHaveErrors('guardian_name');
    }

    public function test_guardian_document_format_is_validated(): void
    {
        $this->submit($this->payload([
            'birth_date' => now()->subYears(8)->toDateString(),
            'guardian_name' => 'Carmen',
            'guardian_document_type' => 'dni',
            'guardian_document_number' => '123',
            'guardian_relationship' => 'madre',
            'guardian_phone' => '912345678',
        ]))->assertSessionHasErrors('guardian_document_number');
    }

    public function test_sex_accepts_other_option(): void
    {
        $this->submit($this->payload(['sex' => 'X']))->assertSessionHasNoErrors();
        $this->submit($this->payload(['sex' => 'Z', 'document_number' => '50505050']))->assertSessionHasErrors('sex');
    }
}
