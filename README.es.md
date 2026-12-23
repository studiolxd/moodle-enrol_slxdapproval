# Matrícula con solicitud y validación (`enrol_slxdapproval`)

English: [README.md](README.md)

Método de matriculación para Moodle 5.1 a 5.3 en el que **la persona usuaria solicita plaza** en un curso y **la organización aprueba, deniega, suspende o revisa** la solicitud. Cada cambio queda registrado con fecha, autor y motivo.

Desarrollado por Studio LXD. Es genérico: los datos propios de cada plataforma (cohorte del personal, nombre del rol validador, campos de perfil que ve quien valida) se configuran en los ajustes o con los parámetros de `cli/setup_role.php`.

## Funcionalidades

| Necesidad | Cómo lo cubre el plugin |
|---|---|
| Preinscripción del alumnado **a través de la plataforma** | Botón «Solicitar plaza» (con comentario opcional) en la página de matriculación de cada curso. |
| Validación previa de la matrícula **solo cuando se configure** | Ajuste por curso «Requiere validación». Si se desactiva, la solicitud se acepta al momento (y queda registrada igualmente). |
| La organización puede **aprobar, denegar, suspender o revisar** | Acciones Aprobar, Denegar (con motivo obligatorio), Suspender y Marcar «En revisión», individuales o masivas. |
| **Informes** de preinscripciones, matrículas validadas, rechazadas y estado de cada solicitud | Informe por curso y estado, y listado completo de solicitudes; ambos exportables a CSV, Excel, ODS, JSON, HTML o PDF. |
| Trazabilidad | Historial de cada solicitud (estado anterior → nuevo, quién, cuándo y por qué) y eventos en los registros de Moodle. |
| El plugin **no valida** requisitos externos (residencia, vinculación laboral…) | Solo muestra al validador los datos declarados (DNI/NIE, «Accede como») y, si se configura una cohorte de personal, si la persona pertenece a ella. La comprobación la hace la organización. |
| MFA para los perfiles con acceso a datos personales | Se recomienda exigir MFA (`tool_mfa`) al rol validador. Ver más abajo. |

## Flujo de ejemplo: registro → solicitud → validación → acceso

1. **Registro.** La persona crea su cuenta (por ejemplo, autorregistro por email) con DNI/NIE y «Accedes a la plataforma como…». Si la plataforma tiene una cohorte de personal (por ejemplo, dinámica por dominio de correo corporativo), entra en ella.
2. **Solicitud.** Entra en un curso del catálogo y ve el recuadro «Matrícula con solicitud y validación» con el mensaje del curso, un comentario opcional y el botón **«Solicitar plaza»**. Al enviarla ve «Enviaste tu solicitud el… Está pendiente de validación por la organización». Mientras tanto no puede entrar al curso.
3. **Aviso al validador.** Quien valida recibe una notificación (campana y correo) «Nueva solicitud de matrícula: …» con el enlace al listado.
4. **Validación.** La persona validadora abre **«Solicitudes de matrícula»** en la barra superior (vista global de todos los cursos). Ve, por cada solicitud: nombre y correo, **DNI/NIE**, **«Accede como»**, si es **personal de la organización** (solo si hay cohorte configurada), curso, fecha, comentario y estado. Filtra por curso, estado, fechas o texto; marca una o varias y elige **Aprobar / Denegar / Suspender / Marcar «En revisión»** con el motivo.
5. **Acceso.** Al aprobar, la persona queda matriculada con el rol configurado (Estudiante) y recibe la notificación «Solicitud aprobada» con el enlace al curso. Si se deniega, recibe el motivo y puede volver a solicitar plaza más adelante.
6. **Seguimiento.** «Historial» muestra todos los cambios de una solicitud; «Informe de solicitudes de matrícula» da las cifras por curso y estado y se descarga en CSV/Excel.

## Estados

| Valor | Estado | Significado |
|---|---|---|
| 0 | Pendiente | Solicitud enviada, sin decidir. |
| 1 | Aprobada | Matriculada (matrícula activa). |
| 2 | Denegada | No matriculada. Tiene motivo. Puede volver a solicitar. |
| 3 | Suspendida | Mantiene la matrícula pero no puede acceder al curso. |
| 4 | En revisión | La organización la está comprobando. |
| 5 | Baja | La matrícula se eliminó **fuera** del plugin (página de participantes, baja voluntaria). Puede volver a solicitar. |

Transiciones permitidas: **Aprobar** desde Pendiente, En revisión, Denegada, Suspendida o Baja · **Denegar** desde Pendiente o En revisión · **Suspender** desde Aprobada · **En revisión** desde Pendiente o Denegada.

Si alguien suspende, reactiva o da de baja una matrícula desde la página de participantes del curso, el estado de la solicitud se actualiza solo y queda en el historial («Cambiado desde la página de participantes del curso»).

## Requisitos

- Moodle 5.1 a 5.3 (`requires = 2025100600`, `supported = [501, 503]`).
- PHP 8.2 o superior (el mínimo que exija la versión de Moodle).
- Sin dependencias de otros plugins. Opcionalmente, hasta dos campos de perfil personalizados que se muestran a quien valida (por ejemplo, DNI/NIE y «Accede como»; si no se configuran, esas columnas no aparecen) y una cohorte del personal de la organización (su número ID se configura; si se deja vacío, no se muestra la columna «Personal de la organización»).

## Instalación

1. Copiar la carpeta en `enrol/slxdapproval` (en Moodle 5.1 o superior, `public/enrol/slxdapproval`).
2. Actualizar: `php admin/cli/upgrade.php --non-interactive` (en una RC, añadir `--allow-unstable`).
3. Activar el método y crear el rol de validador:

   ```sh
   php public/enrol/slxdapproval/cli/setup_role.php --enable [--assign=usuario]
   # Con otro nombre corto y nombre visible (solo se usan al crear el rol):
   php public/enrol/slxdapproval/cli/setup_role.php --shortname=validadorcursos --name="Validador de cursos" \
       [--description="…"]
   ```

## Configuración

**Global** (Administración del sitio › Extensiones › Matriculaciones › Matrícula con solicitud y validación):

- Datos para la validación: nombre corto del campo de perfil de identificación (`nationalidfield`, por ejemplo el DNI/NIE; también entra en la búsqueda), del campo de perfil adicional (`accesstypefield`, por ejemplo «Accede como»), ambos vacíos por defecto (sin campo no se muestra ni se exporta su columna), y número ID de la cohorte del personal de la organización (`staffcohort`, vacío por defecto: sin cohorte no se muestra ni se exporta la columna «Personal de la organización»).
- Correos de aviso: color de la cabecera, el título y el botón (`emailcolor`, por defecto `#0f6cbf`).
- Valores por defecto de las nuevas instancias y opción de añadirla a los cursos nuevos.

**Por curso** (Participantes › Métodos de matriculación › Añadir método › Matrícula con solicitud y validación), una instancia por curso:

| Ajuste | Campo en `enrol` |
|---|---|
| Permitir solicitudes (activar/desactivar) | `status` |
| Número máximo de plazas (0 = sin límite) | `customint1` |
| Requiere validación (sí/no) | `customint2` |
| Rol al aprobar (Estudiante) | `customint3` (copiado también en `roleid`) |
| Avisar a las personas validadoras | `customint4` |
| Solicitudes desde / hasta | `enrolstartdate` / `enrolenddate` |
| Duración de la matrícula desde la aprobación | `enrolperiod` |
| Mensaje para las personas solicitantes | `customtext1` |

Las plazas cuentan las matrículas del método (activas o suspendidas). Al llegar al límite no se admiten solicitudes nuevas ni aprobaciones.

## Rol validador (por defecto `validator`, «Validador de matrículas»)

Rol de **sistema** creado por `cli/setup_role.php` (no por la instalación, para que cada sitio decida). El nombre corto se elige con `--shortname` (por defecto `validator`) y el nombre visible y la descripción con `--name` y `--description` (por defecto, las cadenas `validatorrole` y `validatorrole_desc`; solo se usan al crearlo). El script es idempotente: si el rol existe, conserva su nombre y deja sus permisos exactamente en:

| Capacidad | Para qué |
|---|---|
| `enrol/slxdapproval:viewrequests` | Ver las solicitudes de todos los cursos, el historial y los informes (incluye los campos de perfil configurados, que pueden ser datos personales). |
| `enrol/slxdapproval:manage` | Aprobar, denegar, suspender y marcar en revisión. |

No tiene ningún otro permiso: no puede editar cursos, ver contenidos ni administrar usuarios. Se asigna en Administración del sitio › Usuarios › Permisos › Asignar roles globales, o con `--assign=usuario`.

**MFA:** se recomienda exigir autenticación multifactor a este rol, porque ve datos personales. Antes de producción hay que activar `tool_mfa` (Administración del sitio › Extensiones › Herramientas de administración › Autenticación multifactor) y configurar sus factores para que las personas con este rol tengan que usar un segundo factor. El plugin no lo configura.

### Otras capacidades

| Capacidad | Por defecto |
|---|---|
| `enrol/slxdapproval:config` | Gestor, Profesor (configurar la instancia del curso) |
| `enrol/slxdapproval:manage` | Gestor |
| `enrol/slxdapproval:viewrequests` | Gestor |
| `enrol/slxdapproval:request` | Usuario autenticado (solicitar plaza) |
| `enrol/slxdapproval:unenrol` | Gestor |
| `enrol/slxdapproval:unenrolself` | Estudiante |

## Páginas

| URL | Qué es | Permiso |
|---|---|---|
| `/enrol/slxdapproval/manage.php` | Todas las solicitudes de todos los cursos (enlace en la barra superior para quien tenga el permiso en el sistema) | `viewrequests` en el sistema |
| `/enrol/slxdapproval/manage.php?courseid=N` | Solicitudes de un curso (menú «Más» del curso y icono en «Métodos de matriculación») | `viewrequests` en el curso |
| `/enrol/slxdapproval/history.php?id=N` | Historial de una solicitud | `viewrequests` |
| `/enrol/slxdapproval/report.php[?courseid=N]` | Informe por curso y estado, exportable | `viewrequests` |

Las decisiones requieren además `manage`.

## Generador de informes

Fuente de datos **«Solicitudes de matrícula»** (`classes/reportbuilder/datasource/requests.php`) para los informes personalizados del núcleo (Informes › Generador de informes): cada fila es una solicitud, con las entidades

- **Solicitud de matrícula**: estado, fecha de solicitud, fecha de decisión, días hasta la decisión, comentario de la persona solicitante y motivo de la última decisión (columnas, filtros y condiciones);
- **Curso** y **Categoría del curso** (con los campos personalizados del curso);
- **Usuario**: la persona solicitante, con sus campos de perfil (por ejemplo, para filtrar o agrupar por colectivo);
- **Decidido por**: la persona que tomó la última decisión (vacío si está pendiente o la decidió el sistema).

Solo incluye las solicitudes de los cursos en los que quien ve el informe tiene `viewrequests` (todas si lo tiene en el sistema), igual que el listado del plugin; las personas eliminadas no salen. Quién ve cada informe lo deciden, como siempre, sus audiencias.

## Notificaciones (Message API)

- `newrequest`: a quienes tienen `enrol/slxdapproval:manage` en el curso, cuando llega una solicitud que requiere validación (si el curso tiene activado «Avisar a las personas validadoras»).
- `requestdecision`: a la persona solicitante cuando su solicitud se aprueba, se deniega (con el motivo) o se suspende.

Cada persona puede elegir canal (web, correo) en sus preferencias de notificación.

## Plantillas

Toda la salida para las personas usuarias (páginas, bloque de la página de matriculación y correos) sale de plantillas Mustache, que cualquier tema puede sobrescribir en `theme/<tema>/templates/enrol_slxdapproval/` sin tocar el plugin. Los datos de cada plantilla los preparan las clases de `classes/output/` (`export_for_template()`).

| Plantilla | Dónde se usa |
|---|---|
| `enrol_slxdapproval/page_links` | Descripción y enlaces de cabecera del listado y del informe. |
| `enrol_slxdapproval/status_summary` | Botones con el número de solicitudes por estado (filtran el listado). |
| `enrol_slxdapproval/requests_table` | Tabla del listado de solicitudes y formulario de decisión masiva. |
| `enrol_slxdapproval/status_badge` | Insignia del estado (parcial de las demás). |
| `enrol_slxdapproval/request_history` | Resumen e historial de una solicitud, con el botón «Atrás». |
| `enrol_slxdapproval/counts_report` | Tabla del informe por curso y estado. |
| `enrol_slxdapproval/request_widget` | Mensaje del curso, introducción y formulario «Solicitar plaza» de la página de matriculación. |
| `enrol_slxdapproval/email_html` | Versión HTML de los correos (`newrequest` y `requestdecision`). |
| `enrol_slxdapproval/email_text` | Versión de texto de los mismos correos. |

Los correos tienen el mismo diseño que los de `local_slxdreminders`: cabecera con el nombre del sitio, título, cuerpo, botón a la acción (gestión de solicitudes, curso o página de matriculación) y pie. El color sale del ajuste `emailcolor` (por defecto `#0f6cbf`). Las dos plantillas reciben el mismo contexto (`type`, `lang`, `color`, `sitename`, `heading`, `body`, `paragraphs`, `buttonurl`, `buttontext`, `footer`, `footertext` y `request` con los datos de la solicitud), así que un tema puede maquetarlos de otra forma. Los textos (título, cuerpo, botón y pie) son cadenas de idioma (`emailheading_*`, `newrequestbody`, `decisionbody_*`, `emailbutton_*`, `emailfooter_*`), personalizables con el personalizador de idioma.

## Eventos

`request_created`, `request_approved`, `request_denied`, `request_suspended`, `request_reviewed` y `request_cancelled` (espacio de nombres `\enrol_slxdapproval\event`). Contexto del curso, `relateduserid` = solicitante, `other` = `enrolid`, `oldstatus`, `newstatus`.

## Modelo de datos (para integraciones)

- `enrol_slxdapproval_req`: `id`, `enrolid`, `courseid`, `userid`, `status` (0–5), `comment` (de la persona solicitante), `reason` (de la última decisión), `decidedby` (null = nadie o sistema), `timedecided`, `timecreated`, `timemodified`. Única por (`enrolid`, `userid`).
- `enrol_slxdapproval_log`: `id`, `requestid`, `oldstatus` (null en la solicitud inicial), `newstatus`, `userid` (quién hizo el cambio; null = sistema), `reason`, `timecreated`.
- Constantes de estado en `\enrol_slxdapproval\request::STATUS_*`.

Otros plugins que lean estas tablas deben comprobar que las tablas existen (`$DB->get_manager()->table_exists()`) y no depender de este plugin.

## Privacidad (RGPD)

Implementa la Privacy API: exporta las solicitudes de la persona con su historial y, si actuó como validadora, las decisiones que tomó. Al borrar los datos de una persona se eliminan sus solicitudes e historial; en las solicitudes de otras personas que decidió, su identificador se sustituye por «Sistema» para conservar la trazabilidad. Al **eliminar un usuario** se borran sus solicitudes e historial (minimización de datos); al eliminar un curso o la instancia, sus solicitudes.

## Copias de seguridad

Las copias de seguridad de un curso que incluyen usuarios llevan cada solicitud con su historial; al restaurarlas, las solicitudes pasan a la instancia restaurada, con las personas solicitantes y validadoras restauradas con el curso (quien validó y no lo está queda como «Sistema»). Al restaurar en un curso existente se conservan las solicitudes que ya tiene. Las copias sin usuarios llevan solo la instancia.

## Pruebas

**PHPUnit** (`tests/`, suite `enrol_slxdapproval_testsuite`; generador en `tests/generator/lib.php`):

| Fichero | Qué cubre |
|---|---|
| `request_test.php` | Flujo completo (solicitar, aprobar, denegar, suspender, revisar, volver a solicitar), notificaciones, aprobación automática y duración, transiciones no permitidas, plazas, filtros/listados/recuentos con DNI/NIE y cohorte, borrado y anonimización. |
| `lib_test.php` | Clase `enrol_slxdapproval_plugin`: una instancia por curso, rol en `customint3`/`roleid`, valores por defecto, disponibilidad (estado, fechas, plazas), `can_self_enrol`, borrado de instancia, validación del formulario, página de matriculación y navegación. |
| `hook_callbacks_test.php` | Suspensión, reactivación y baja desde fuera del plugin; cambios ignorados; enlace en la navegación principal. |
| `observer_test.php` | Borrado de usuarios y cursos. |
| `backup_test.php` | Copia y restauración de las solicitudes y su historial, con y sin usuarios. |
| `events_test.php` | Los seis eventos y sus datos. |
| `privacy/provider_test.php` | Privacy API: metadatos, contextos, usuarios, exportación y borrados. |
| `local/page_helper_test.php` | Filtros, parámetros, insignias de estado, exportaciones y control de acceso de las páginas. |
| `reportbuilder/datasource/requests_test.php` | Fuente «Solicitudes de matrícula»: columnas por defecto, estado y fechas, solicitante y quien decide, filtro de estado y restricción por `viewrequests`. |

**Behat** (`tests/behat/request_approval.feature`, etiqueta `@enrol_slxdapproval`): solicitud de plaza → aprobación por el validador → acceso al curso, y denegación con motivo visible para la persona.

**Integración continua**: `.github/workflows/ci.yml` ejecuta con [moodle-plugin-ci](https://moodlehq.github.io/moodle-plugin-ci/) phplint, phpmd, phpcs y phpdoc (0 avisos), validate, savepoints, mustache, grunt, PHPUnit y Behat contra Moodle 5.1, 5.2 y 5.3 (PHP 8.2 a 8.4, PostgreSQL 17 y MariaDB 11.4).

En local (Studio LXD): `slxd-plugin-ci <ruta del plugin> [--behat]`.

## Limitaciones conocidas

- Una instancia por curso.
- No se puede pedir documentación adjunta en la solicitud (se deja el comentario libre).

## Licencia

GPL v3 o posterior. © 2026 Studio LXD.
