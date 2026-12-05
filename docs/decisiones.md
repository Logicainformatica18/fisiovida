# Decisiones tomadas durante el desarrollo

Decisiones que no estaban definidas y se resolvieron con la opción más simple y
segura. Cada una indica el módulo.

## Módulo 3 · Historia clínica

1. **Episodio cerrado = solo lectura.** Un episodio de alta o abandono no se edita
   ni recibe evaluaciones nuevas; si hay que corregirlo, el admin lo reabre.
2. **"Suyo" = profesional asignado.** Un episodio es del fisioterapeuta asignado
   (`physiotherapist_id`); una evaluación, de quien la realizó (`assessed_by`).
   El fisioterapeuta que crea un episodio queda asignado a sí mismo; solo el admin
   puede asignar otro profesional.
3. **Evaluaciones en episodios ajenos:** cualquier fisioterapeuta puede agregar una
   evaluación a un episodio abierto (reemplazos); la evaluación es suya.
4. **Historial de cambios de antecedentes:** visible para el admin y para quien
   registró los antecedentes por primera vez.
5. **Fuera de rango (ROM):** se marca en ámbar si los grados difieren del máximo
   normal en más de max(5°, 10 % del máximo). Es solo informativo.
6. **Eliminar** episodios y evaluaciones es borrado lógico con motivo (solo admin);
   no hay papelera ni restauración desde la interfaz (los datos se conservan).
7. **Revisiones:** se guarda el valor anterior aunque estuviera vacío, para que
   quede constancia de cuándo se completó un campo.

## Módulo 9 · Fotos y videos

1. **Formatos admitidos:** JPG, PNG, WebP, MP4, MOV y WebM. HEIC no se admite
   (los navegadores no lo muestran y GD no lo procesa): en iPhone usar "Más
   compatible".
2. **Auditoría de vistas:** se registra al abrir la galería, al abrir cada archivo
   y al descargarlo. Las miniaturas no se auditan, y en videos solo se registra la
   primera petición (no cada fragmento `Range`), para no llenar el registro.
3. **Imágenes muy grandes** (más de 40 megapíxeles) no generan miniatura (se
   muestra un ícono); el original se conserva y se puede ver.
4. **Eliminar** es borrado lógico con motivo (solo admin); el archivo se conserva
   en el disco.
5. Hasta **10 archivos por subida**; todos comparten fecha, episodio y descripción.

## Módulo 8 · Evolución

1. **Nota SOAP obligatoriamente ligada a un episodio** (la evolución siempre
   pertenece a un motivo de consulta). Debe tener al menos uno de S, O, A o P.
2. **EVA en la nota SOAP** (opcional) para que el gráfico de dolor tenga un punto
   por sesión, no solo por evaluación.
3. **Comparación:** "inicial" es la evaluación de tipo inicial (o la primera si no
   existe) y "última" la más reciente distinta de ella.
4. **Gráficos:** uno por medida (sin doble eje); ROM y fuerza muestran izquierdo y
   derecho con colores fijos (azul = izquierdo, naranja = derecho) y leyenda.

## Módulo 4 · Servicios y paquetes

1. **Montos en céntimos (enteros)** en la base de datos para evitar errores de
   redondeo; se muestran como S/ con 2 decimales.
2. **Servicios y planes no se eliminan**, se desactivan (pueden estar en citas o
   paquetes vendidos).
3. **El paquete guarda una copia** del plan (nombre, sesiones, precio) al
   venderse: cambiar el catálogo no altera paquetes ya vendidos.
4. **Un paquete corresponde a un solo servicio.**
5. **Vender paquetes y registrar sesiones:** cualquier rol (es administrativo).
   Revertir un consumo, ampliar el vencimiento y anular: solo el admin, con motivo.
6. **Anular** un paquete no borra nada; los pagos del paquete se gestionan en el
   Módulo 7.

## Módulo 5 · Descuentos

1. **Un solo descuento por venta o cargo** (no se acumulan).
2. **El descuento se fija al aplicarlo:** cambiar o desactivar el descuento
   después no modifica lo ya vendido.
3. **Porcentaje entero** (1–100) y redondeo al céntimo más cercano; el monto fijo
   nunca supera el precio (total mínimo S/ 0.00).
4. **Vigencia por fecha de Lima**: el descuento vale desde `valid_from` hasta
   `valid_until` inclusive.

## Módulo 6 · Agenda

1. **Todos los roles** gestionan citas (crear, reprogramar, confirmar, marcar
   atendida/no asistió, cancelar con motivo). La cita no contiene datos clínicos.
2. **Horario estricto:** no se puede agendar fuera del horario de atención ni en
   feriados/cierres. Para una excepción, el admin ajusta el horario o el cierre.
3. **Solo "cancelada" libera el horario**; "no asistió" lo sigue ocupando (queda
   registro de la hora reservada).
4. **Marcar "atendida"** solo desde el día de la cita; descuenta la sesión del
   paquete si la cita usa uno. Si se revierte el estado, la sesión se devuelve.
5. **Precio de la cita** = precio del servicio al reservar (copia); si usa paquete,
   S/ 0.00 (ya se paga con el paquete).
6. La **nota de la cita** es administrativa, pero se guarda cifrada por si
   contiene información sensible.
7. **Cuadrícula de 15 minutos** para elegir la hora; la duración por defecto es la
   del servicio o la configurada en la clínica.

## Módulo 7 · Pagos

1. **Sin saldo a favor:** todo pago se asigna completo a cargos concretos (citas
   o paquetes). Si el paciente deja dinero adelantado, se asigna a una cita
   futura o a un paquete.
2. **Deuda** = saldo de citas atendidas + saldo de paquetes. Las citas futuras
   se pueden pagar por adelantado pero no figuran como deuda.
3. **Bloqueos para no dejar pagos huérfanos:** una cita con pagos vigentes no se
   puede cancelar, marcar "no asistió" ni cambiar de servicio/paquete; un paquete
   con pagos vigentes no se puede anular. Primero el admin anula el pago.
4. **Numeración correlativa global** (`R-000001`), asignada dentro de la
   transacción; un pago anulado conserva su número.
5. **Caja:** todos los roles ven los pagos de un día (cierre de caja); solo el
   admin consulta rangos de fechas, que equivalen a ingresos del periodo.
6. **Descuento en citas:** se aplica desde la pestaña Pagos, solo mientras la
   cita no tenga pagos y una sola vez.
7. **Fecha del pago:** hoy o anterior (hasta un año atrás); no futura.
8. **El comprobante es interno** e indica "No válido como comprobante de pago
   SUNAT".

## Módulo 10 · Inicio (dashboard)

1. **Paciente activo:** tiene una cita no cancelada desde hace N días
   (configurable) **o una cita futura**; un paciente recién agendado cuenta como
   activo. Los pacientes archivados no cuentan.
2. **Pagos pendientes** usa la misma regla de deuda del Módulo 7 (citas
   atendidas + paquetes), visible para todos los roles: es información
   administrativa necesaria para cobrar.
3. **Ingresos** = pagos vigentes por fecha de pago (no por fecha de la cita).
   Solo se calculan y envían para el admin.
