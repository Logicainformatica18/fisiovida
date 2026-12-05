# Módulo 3 · Historia clínica

Estado: **aprobado** (con las 4 recomendaciones, varios episodios abiertos, solo el
admin reabre y vista imprimible).

## Estructura

```
Paciente
 ├─ Antecedentes (1 por paciente)
 └─ Episodios clínicos (abierta | alta | abandono)
      ├─ Evaluaciones (inicial | reevaluación | alta)
      │    ├─ Mediciones ROM (articulación, movimiento, lado, activo/pasivo, grados)
      │    └─ Mediciones de fuerza (grupo muscular, lado, Daniels 0–5 enteros)
      ├─ Fotos/videos (Módulo 9)  → clinical_record_id opcional
      └─ Notas SOAP (Módulo 8)    → por fecha + episodio, appointment_id opcional (Módulo 6)
```

## Tablas

| Tabla | Contenido | Cifrado |
|---|---|---|
| `patient_backgrounds` | antecedentes personales, familiares, quirúrgicos, alergias, medicación | todo el texto |
| `clinical_records` | episodio: fisioterapeuta, fecha de apertura, motivo, diagnósticos, médico derivante, objetivos, plan, estado, cierre | todo el texto |
| `assessments` | evaluación: tipo, fecha, evaluador, EVA 0–10, localización del dolor, pruebas especiales, observaciones | texto (EVA no) |
| `assessment_rom_measurements` | ROM | no (numérico) |
| `assessment_strength_measurements` | fuerza Daniels | no (numérico) |
| `clinical_revisions` | valor anterior de cada campo clínico editado y copia de las mediciones | `old_value` |

Episodios y evaluaciones usan borrado lógico con motivo (solo admin).

## Catálogo

`config/clinic.php`: articulaciones → movimientos con rango normal (AAOS) y si se
mide por lado; ~28 grupos musculares (lista cerrada). Se guardan claves estables
(`rodilla` + `flexion`) para poder graficar en el Módulo 8.

## Permisos

| Acción | Admin | Fisioterapeuta | Recepción |
|---|---|---|---|
| Ver historia (pestaña, URL, impresión) | ✅ | ✅ | 403 |
| Editar antecedentes | ✅ | ✅ cualquiera | 403 |
| Crear episodio | ✅ (elige profesional) | ✅ (queda a su nombre) | 403 |
| Editar / cerrar episodio abierto | ✅ | solo los suyos | 403 |
| Reabrir episodio | ✅ | ❌ | 403 |
| Crear evaluación (episodio abierto) | ✅ | ✅ | 403 |
| Editar evaluación | ✅ | solo las suyas | 403 |
| Eliminar episodio / evaluación (con motivo) | ✅ | ❌ | 403 |
| Historial de cambios | ✅ | autor del registro | 403 |

## Auditoría

`viewed` al abrir la pestaña, un episodio o una evaluación; `printed` al abrir la
vista imprimible; altas/cambios/bajas por `Auditable` (solo nombres de campos).

## Pantallas

Pestaña *Historia clínica* (antecedentes + episodios), formulario y detalle de
episodio, formulario (EVA con botones, filas dinámicas de ROM y fuerza) y detalle
de evaluación (valores fuera de rango en ámbar), diálogo *Historial de cambios*,
vista imprimible de toda la historia.
