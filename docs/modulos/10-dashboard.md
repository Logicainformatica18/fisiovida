# Módulo 10 · Inicio (dashboard)

## Objetivo

Que cada persona vea al entrar lo que necesita para el día, sin datos clínicos.

## Indicadores

| Indicador | Quién lo ve | Cálculo |
|---|---|---|
| Pacientes activos | Todos | Pacientes (no archivados) con una cita no cancelada desde hace N días (Configuración → "Paciente activo", 60 por defecto) en adelante, incluidas las futuras. |
| Sesiones de hoy | Todos | Citas de hoy no canceladas, con desglose: por atender, atendidas, no asistió. Lista de las citas del día (hora, paciente, profesional, estado) con enlace a la agenda. |
| Pagos pendientes | Todos | Suma de saldos de citas atendidas y paquetes vendidos; cantidad de pacientes con deuda y los 8 con mayor deuda (enlace a su pestaña Pagos). |
| Ingresos del mes | **Solo admin** | Pagos vigentes (no anulados) del mes en curso, comparado con el mes anterior completo; por método; gráfico de barras por día. |

- El fisioterapeuta ve resaltadas sus propias citas en la lista de hoy.
- Sin datos clínicos: la lista de citas muestra servicio, no motivo ni notas.
- Los ingresos no se envían al navegador si el usuario no es admin (no solo
  se ocultan).

## Gráfico

Barras por día del mes en curso (una sola serie, `--series-1`), con tooltip
y tabla de datos en `<details>`. Sin doble eje.
