# 3.4 Sprint 3

## 3.4.1 Sprint Planning (Objetivo del Sprint)

El Sprint 3 del Centro de Salud San Juan tiene dos objetivos. El primero es comunicar los cambios en las citas al personal que organiza la atención y recordar al paciente su cita confirmada. El segundo es facilitar que administración interprete la actividad del mes mediante gráficos de citas por estado y por médico.

## 3.4.2 Sprint Backlog (Tareas, responsables, tiempo)

| Historia de usuario | Tareas del sprint | Roles que intervienen |
|---|---|---|
| Notificaciones de citas | Generar avisos al crear, modificar o cancelar una cita. Mostrar los avisos pendientes de lectura y enviar recordatorios a los pacientes. | Médico asignado, administración, recepción y paciente |
| Reportes gráficos | Representar las citas por estado y comparar las citas asignadas y completadas por cada médico durante el mes seleccionado. | Administrador |

Las estimaciones de tiempo y la asignación individual de tareas quedan pendientes de registro.

### Dependencias y restricciones

- Los avisos internos dependen de los cambios registrados en la cita. El recordatorio por correo requiere una cita confirmada, una dirección de correo del paciente y el servicio de envío activo.
- Ambos gráficos utilizan los datos del mismo mes que el resumen institucional y la tabla de actividad médica.

## 3.4.3 Diagramas de clase e interfaces

### Diagrama de clases

El diagrama presenta las entidades que intervienen en las notificaciones y en el reporte mensual.

```mermaid
classDiagram
    Paciente "1" -- "0..*" Cita : tiene
    Medico "1" -- "0..*" Cita : atiende
    Cita "1" -- "0..*" Aviso : origina
    Usuario "1" -- "0..*" Aviso : recibe
    ReporteMensual ..> Cita : agrupa por estado y médico
```

### Diagrama del flujo de notificaciones

```mermaid
flowchart TD
    A[Creación, modificación o cancelación de cita] --> B[Aviso al médico asignado y al personal administrativo]
    B --> C[Consulta del aviso en la bandeja]
    C --> D[El destinatario marca el aviso como leído]
    E[Cita confirmada próxima a cumplir 24 horas para su inicio] --> F[Envío del recordatorio al paciente]
    F --> G[Registro del envío para evitar repeticiones]
```

### Interfaces implementadas

| Interfaz | Función |
|---|---|
| Campana y bandeja de notificaciones | La campana indica cuántos avisos quedan por leer. La bandeja permite revisar los cambios de cita y marcar los avisos propios como leídos. El administrador puede consultar los avisos de todos los destinatarios. |
| Reporte mensual de citas por estado | El gráfico de anillo muestra qué proporción de las citas del mes está pendiente, confirmada, completada o cancelada. |
| Reporte mensual de citas por médico | El gráfico de barras presenta dos cantidades por profesional: citas asignadas y consultas completadas. El administrador puede cotejar ambas con la tabla del período. |

## 3.4.4 Daily Meeting

| Fase de referencia | Tema de seguimiento | Resultado esperado |
|---|---|---|
| Avisos al personal | Revisar los destinatarios de cada cambio de cita. | El médico asignado y el personal administrativo reciben el aviso correspondiente. |
| Recordatorios al paciente | Revisar el momento del envío y la prevención de duplicados. | El paciente recibe un recordatorio aproximadamente 24 horas antes de su cita confirmada. |
| Reportes gráficos | Comparar los gráficos con los totales del período. | Las cifras por estado y por médico coinciden con el resumen mensual. |

## 3.4.5 Scrumboard (ToDo, Doing, Done) - Inicial y final por cada Historia de Usuario

### Scrumboard inicial de referencia

| Historia | ToDo | Doing | Done |
|---|---|---|---|
| Notificaciones de citas | Definir destinatarios, avisos y condiciones del recordatorio. | — | — |
| Reportes gráficos | Definir las categorías por estado y las cantidades que se compararán por médico. | — | — |

### Scrumboard final según el alcance implementado

| Historia | ToDo | Doing | Done |
|---|---|---|---|
| Notificaciones de citas | — | — | Avisos internos, gestión de lectura y recordatorio por correo. |
| Reportes gráficos | — | — | Gráfico de anillo por estado y gráfico de barras por médico con selección de mes. |

## 3.4.6 Product Increment

El personal puede identificar qué citas cambiaron y distinguir los avisos que ya revisó. El paciente recibe un recordatorio antes de su cita. Administración puede observar cómo se distribuyen las citas del mes y cuántas de las asignadas a cada médico se completaron.

### Reglas funcionales y de seguridad

- Cada destinatario puede marcar sus propios avisos como leídos. La vista general de administración permite consultar los avisos de otros usuarios.
- Una vez registrado el envío del recordatorio de una cita, el sistema la excluye de los siguientes envíos.
- Los reportes gráficos están disponibles para el administrador. Las barras representan volúmenes de actividad asistencial.

### Criterios de aceptación

1. Al crear, modificar o cancelar una cita, el médico asignado y el personal administrativo reciben el aviso del cambio. Al marcar un aviso propio como leído, disminuye el contador correspondiente.
2. Dada una cita confirmada con correo de contacto, el paciente recibe un único recordatorio aproximadamente 24 horas antes de la atención.
3. Al seleccionar otro mes, el gráfico de anillo refleja los totales por estado de ese período. Si un médico tiene diez citas asignadas y seis completadas en ese mes, sus barras muestran diez y seis respectivamente.

## 3.4.7 Burndown y Burnup

| Corte de referencia | Historias pendientes (burndown) | Historias implementadas (burnup) |
|---|---:|---:|
| Alcance inicial de referencia | 2 | 0 |
| Cierre según las funcionalidades implementadas | 0 | 2 |

### Interpretación

La tabla cuenta las dos historias del sprint: notificaciones de citas y reportes gráficos. El recordatorio por correo forma parte de la primera. Para representar el avance por jornada en puntos de historia se necesitan las estimaciones y las fechas de cierre de cada historia.
