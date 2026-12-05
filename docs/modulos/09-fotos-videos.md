# Módulo 9 · Fotos y videos

## Objetivo

Guardar fotos y videos del paciente (postura, marcha, ejercicios, evolución) de
forma privada, asociados al paciente y, opcionalmente, a un episodio clínico
(y a una cita cuando exista la agenda, Módulo 6).

## Reglas aprobadas

- Disco privado `clinic` (`storage/app/clinic/patients/{id}/media`), nombres ULID.
- Se sirven solo por URL firmada de 30 min **+ sesión + Policy**; streaming con
  `Range` (adelantar videos) y `Cache-Control: private, no-store`.
- Imagen hasta `MEDIA_MAX_IMAGE_MB` (10) y video hasta `MEDIA_MAX_VIDEO_MB` (100).
- Formatos: JPG, PNG, WebP; MP4, MOV, WebM.
- Miniaturas WebP con GD generadas por la cola (cron `schedule:run`). Los videos
  muestran un ícono genérico (sin ffmpeg en Hostinger).
- Nota en la pantalla de subida: *En iPhone, usa Ajustes > Cámara > Formatos >
  Más compatible para que los videos se vean en cualquier navegador.*
- Subida **bloqueada** si el paciente no tiene consentimiento vigente con
  `accepts_media`.
- Recepción: 403. Admin y fisioterapeutas ven todo; editan la descripción quien
  subió el archivo y el admin; eliminar (lógico, con motivo) solo el admin.
- Auditoría: `viewed` al abrir la galería y al ver cada archivo; `downloaded` al
  descargar.

## Tabla `patient_media`

`patient_id`, `clinical_record_id` (opcional), `kind` (image|video), `path`,
`mime`, `size`, `original_name` 🔒, `description` 🔒, `taken_on`, `width`,
`height`, `thumbnail_path`, `thumbnail_status` (pending|ready|failed|none),
columnas de auditoría, borrado lógico con `deleted_by` y `deletion_reason`.

## Pantallas

Pestaña *Fotos y videos* en la ficha: galería por fecha, filtro por episodio,
espacio usado, subida múltiple (hasta 10 archivos), visor (imagen o video) con
botón de descarga, edición de descripción/fecha/episodio.
