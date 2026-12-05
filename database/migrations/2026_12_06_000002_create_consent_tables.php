<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consent_templates', function (Blueprint $table) {
            $table->id();
            $table->string('version', 20)->unique();
            $table->string('title', 200);
            $table->longText('body');
            $table->boolean('is_current')->default(false)->index();
            $table->dateTime('published_at');
            $table->auditColumns();
            $table->timestamps();
        });

        Schema::create('patient_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('consent_template_id')->constrained()->restrictOnDelete();
            $table->dateTime('accepted_at');

            // Copia de quién firmó en ese momento (aunque luego cambien los datos del paciente).
            $table->string('signed_by', 20); // paciente | apoderado
            $table->string('signer_name', 150);
            $table->string('signer_document_type', 10);
            $table->string('signer_document_number', 20);
            $table->string('signer_relationship', 20)->nullable();

            $table->boolean('accepts_data_processing');
            $table->boolean('accepts_media')->default(false);
            $table->boolean('accepts_reminders')->default(false);

            $table->string('document_path')->nullable();
            $table->string('document_mime', 100)->nullable();
            $table->unsignedInteger('document_size')->nullable();
            $table->text('document_original_name')->nullable(); // cifrado

            $table->dateTime('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('revoked_reason', 500)->nullable();

            $table->auditColumns();
            $table->timestamps();

            $table->index(['patient_id', 'id']);
        });

        // Versión 1.0 aprobada (2026-12-05). Pendiente de revisión por el abogado.
        DB::table('consent_templates')->insert([
            'version' => '1.0',
            'title' => 'Consentimiento para el tratamiento de datos personales y de salud',
            'body' => self::BODY_V1,
            'is_current' => true,
            'published_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_consents');
        Schema::dropIfExists('consent_templates');
    }

    private const BODY_V1 = <<<'TXT'
**1. Responsable.** {{clinica}}, con RUC {{ruc}}, domicilio en {{direccion}}, teléfono {{telefono}} y correo {{email}}, es responsable del tratamiento de sus datos personales conforme a la Ley N.° 29733, Ley de Protección de Datos Personales, y su Reglamento, aprobado por Decreto Supremo N.° 016-2024-JUS.

**2. Datos que tratamos.** Datos de identificación y contacto, del contacto de emergencia y, de ser el caso, del apoderado; y **datos de salud** (datos sensibles): motivo de consulta, antecedentes, diagnósticos, evaluaciones, mediciones, evolución del tratamiento y, solo si usted lo autoriza, fotografías y videos clínicos.

**3. Finalidades.**
a) Brindarle atención fisioterapéutica: evaluación, diagnóstico, tratamiento y seguimiento. (Necesaria)
b) Gestión administrativa: citas, pagos, recibos y comunicaciones sobre su atención. (Necesaria)
c) Tomar fotografías y videos clínicos para el registro y seguimiento de su evolución. (Opcional)
d) Enviarle recordatorios de citas por teléfono, WhatsApp, SMS o correo electrónico. (Opcional)

**4. Almacenamiento y seguridad.** Sus datos se almacenan en el banco de datos "Pacientes" de {{clinica}}, inscrito ante la Autoridad Nacional de Protección de Datos Personales con el N.° {{registro_anpd}}. Solo accede el personal autorizado según su función, y se aplican medidas de seguridad como contraseñas personales, cifrado de la información clínica, archivos privados y registro de accesos. El personal guarda secreto profesional conforme a la Ley General de Salud.

**5. Conservación.** La historia clínica se conserva durante el plazo que exige la normativa sanitaria vigente. Los datos administrativos se conservan mientras dure la relación con usted y durante los plazos legales aplicables.

**6. Proveedores y transferencias.** El sistema está alojado en un proveedor de servicios en la nube cuyos servidores pueden encontrarse fuera del Perú (flujo transfronterizo de datos personales). Dicho proveedor actúa solo por encargo de la clínica y con medidas de seguridad adecuadas. No vendemos ni cedemos sus datos; solo se comunicarán a terceros por obligación legal o mandato de autoridad competente.

**7. Carácter de sus respuestas.** Sin los datos necesarios para las finalidades a) y b) no es posible brindarle la atención. Las finalidades c) y d) son voluntarias y negarlas no afecta su atención.

**8. Sus derechos.** Usted puede ejercer sus derechos de acceso, rectificación, cancelación y oposición, así como revocar este consentimiento en cualquier momento, mediante solicitud dirigida a {{email}} o presentada en {{direccion}}, adjuntando copia de su documento de identidad. La revocación no afecta los tratamientos realizados antes de ella. Si considera que sus derechos no fueron atendidos, puede acudir a la Autoridad Nacional de Protección de Datos Personales del Ministerio de Justicia y Derechos Humanos.

**9. Menores de edad.** Si el paciente es menor de 18 años, este consentimiento es otorgado por su padre, madre o tutor legal.

**Declaración.** Declaro haber leído y comprendido esta información y otorgo mi consentimiento de forma libre, previa, expresa, informada e inequívoca:
☐ Acepto el tratamiento de mis datos personales y de salud para las finalidades a) y b). (Obligatorio)
☐ Autorizo la toma de fotografías y videos clínicos (finalidad c).
☐ Autorizo el envío de recordatorios (finalidad d).
TXT;
};
