# Módulo 8 · Evolución

## Objetivo

Registrar la evolución sesión a sesión (notas SOAP) y ver gráficamente el
progreso del episodio clínico.

## Notas SOAP

- Tabla `progress_notes`: `patient_id`, `clinical_record_id` (obligatorio),
  `noted_on`, `author_id`, `pain_score` (EVA 0–10 opcional, sin cifrar),
  `subjective`, `objective`, `assessment`, `plan` (cifrados), columnas de
  auditoría, borrado lógico con motivo.
- `appointment_id` opcional se agrega en el Módulo 6 (agenda).
- Cada edición guarda el valor anterior cifrado en `clinical_revisions`.
- Permisos: Recepción 403; cualquier fisioterapeuta agrega notas a un episodio
  abierto; edita el autor o el admin (si el episodio está abierto); elimina el
  admin con motivo; historial de cambios: admin y autor.

## Pestaña Evolución

- Selector de episodio (por defecto el abierto más reciente).
- **Comparación** evaluación inicial vs. última: EVA, ROM y fuerza con la
  diferencia (verde si mejora).
- **Gráficos (recharts)**: EVA en el tiempo (evaluaciones + notas SOAP); ROM de
  una articulación/movimiento elegido (izquierdo y derecho, con el máximo normal
  como referencia); fuerza de un grupo muscular elegido. Cada gráfico tiene
  tooltip y una tabla equivalente.
- Lista de notas SOAP con alta, edición, historial y eliminación.
- Auditoría `viewed` al abrir la pestaña.
