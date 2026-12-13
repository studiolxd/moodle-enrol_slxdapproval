<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Spanish strings for enrol_slxdapproval.
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['accesstypefield'] = 'Campo de perfil adicional';
$string['accesstypefield_desc'] = 'Nombre corto de otro campo de perfil personalizado que se muestra a las personas validadoras, por ejemplo cómo accede la persona a la plataforma. Déjalo vacío para ocultar la columna.';
$string['action_approve'] = 'Aprobar';
$string['action_deny'] = 'Denegar';
$string['action_review'] = 'Marcar «En revisión»';
$string['action_suspend'] = 'Suspender';
$string['actionnotallowed'] = 'No se puede aplicar la acción «{$a->action}» a una solicitud en estado «{$a->status}».';
$string['allcourses'] = 'Todos los cursos';
$string['allcoursesheading'] = 'Todos los cursos';
$string['allstatuses'] = 'Todas';
$string['alreadyenrolled'] = 'Ya estás matriculado/a en este curso.';
$string['alreadyrequested'] = 'Ya has solicitado plaza en este curso.';
$string['applicantcomment'] = 'Comentario (opcional)';
$string['applicantcomment_help'] = 'Cualquier información que quieras que la organización tenga en cuenta sobre tu solicitud.';
$string['applicantmessage'] = 'Mensaje para las personas solicitantes';
$string['applicantmessage_help'] = 'Texto opcional que se muestra encima del formulario de solicitud (requisitos, qué se comprobará, plazos...).';
$string['applyaction'] = 'Aplicar a las solicitudes seleccionadas';
$string['applyfilters'] = 'Filtrar';
$string['autoapproved'] = 'Aceptada automáticamente (este curso no requiere validación).';
$string['bulkactions'] = 'Decisión sobre las solicitudes seleccionadas';
$string['bulkactions_help'] = 'Marca una o varias solicitudes en la tabla, elige la acción y escribe el motivo (obligatorio para denegar; se envía a la persona solicitante). Las solicitudes cuyo estado no permite la acción se omiten.';
$string['bulkdone'] = 'Solicitudes actualizadas: {$a}.';
$string['chooseaction'] = 'Elige...';
$string['cli_alreadyenabled'] = 'El plugin de matriculación enrol_slxdapproval ya estaba activado.';
$string['cli_capremoved'] = '  quitado {$a}';
$string['cli_contextlevels'] = 'Niveles de contexto: {$a}';
$string['cli_enabled'] = 'Plugin de matriculación enrol_slxdapproval activado.';
$string['cli_help'] = 'Crea o actualiza el rol de sistema de las personas validadoras de matrículas.

Opciones:
  --shortname=NOMBRECORTO  Nombre corto del rol (por defecto: validator).
  --name=NOMBRE            Nombre del rol al crearlo (por defecto: la cadena validatorrole,
                           "Validador de matrículas").
  --description=TEXTO      Descripción del rol al crearlo (por defecto: la cadena validatorrole_desc).
  -e, --enable             Activa también el plugin de matriculación enrol_slxdapproval.
  -a, --assign=USUARIO     Asigna también el rol a este usuario en el contexto de sistema.
  -h, --help               Muestra esta ayuda.

Ejemplo:
  php enrol/slxdapproval/cli/setup_role.php --enable --assign=jsmith
  php enrol/slxdapproval/cli/setup_role.php --shortname=enrolvalidator --name="Validador de matrículas"';
$string['cli_invalidshortname'] = '--shortname no válido: usa letras, números, guiones y guiones bajos.';
$string['cli_mfarecommended'] = 'Recomendado: exige autenticación multifactor para este rol (tool_mfa) antes de ponerlo en producción
(Administración del sitio > Extensiones > Herramientas de administración > Autenticación multifactor).';
$string['cli_permissions'] = 'Permisos de \'{$a}\' (contexto de sistema):';
$string['cli_roleassigned'] = 'Rol asignado a {$a} en el contexto de sistema.';
$string['cli_rolecreated'] = 'Rol \'{$a->shortname}\' creado (id {$a->id}).';
$string['cli_roleexists'] = 'El rol \'{$a->shortname}\' ya existe (id {$a->id}): se actualizan sus permisos.';
$string['cli_usercount'] = 'Usuarios con el rol: {$a}';
$string['cli_usernotfound'] = 'No se encuentra el usuario \'{$a}\'.';
$string['closed'] = 'El plazo de solicitud de este curso terminó el {$a}.';
$string['col_actor'] = 'Realizado por';
$string['col_applicantcomment'] = 'Comentario de la persona solicitante';
$string['col_course'] = 'Curso';
$string['col_courseshortname'] = 'Nombre corto del curso';
$string['col_daystodecide'] = 'Días hasta la decisión';
$string['col_decidedby'] = 'Decidido por';
$string['col_email'] = 'Correo electrónico';
$string['col_fullname'] = 'Persona solicitante';
$string['col_id'] = 'N.º de solicitud';
$string['col_newstatus'] = 'Estado nuevo';
$string['col_note'] = 'Motivo / nota';
$string['col_oldstatus'] = 'Estado anterior';
$string['col_reason'] = 'Motivo';
$string['col_staff'] = 'Personal de la organización';
$string['col_status'] = 'Estado';
$string['col_timecreated'] = 'Fecha de solicitud';
$string['col_timedecided'] = 'Fecha de decisión';
$string['datasource_requests'] = 'Solicitudes de matrícula';
$string['datefrom'] = 'Solicitadas desde';
$string['dateto'] = 'Solicitadas hasta';
$string['decisionbody_approved'] = 'Hola, {$a->user}:

Tu solicitud de plaza en el curso «{$a->course}» ha sido aprobada. Ya puedes acceder al curso.';
$string['decisionbody_denied'] = 'Hola, {$a->user}:

Tu solicitud de plaza en el curso «{$a->course}» ha sido denegada.

Motivo: {$a->reason}

Puedes consultar el estado de tu solicitud en la página de matriculación del curso.';
$string['decisionbody_suspended'] = 'Hola, {$a->user}:

Tu matrícula en el curso «{$a->course}» ha sido suspendida.

Motivo: {$a->reason}';
$string['decisionsubject_approved'] = 'Solicitud aprobada: {$a->course}';
$string['decisionsubject_denied'] = 'Solicitud denegada: {$a->course}';
$string['decisionsubject_suspended'] = 'Matrícula suspendida: {$a->course}';
$string['defaultrole_desc'] = 'Rol que se asigna en el curso a las personas cuya solicitud se aprueba (valor por defecto de las nuevas instancias).';
$string['deleteduser'] = 'Usuario eliminado';
$string['downloadlist'] = 'Descargar el listado de solicitudes';
$string['downloadreport'] = 'Descargar el informe';
$string['emailbutton_approved'] = 'Ir al curso';
$string['emailbutton_denied'] = 'Consultar mi solicitud';
$string['emailbutton_newrequest'] = 'Revisar la solicitud';
$string['emailbutton_suspended'] = 'Ver el curso';
$string['emailcolor'] = 'Color del correo';
$string['emailcolor_desc'] = 'Color institucional de la cabecera, el título y el botón de los correos de aviso.';
$string['emailfooter_applicant'] = 'Has recibido este mensaje porque has solicitado plaza en «{$a->coursename}» en {$a->sitename}. Es un aviso automático: no respondas a este correo. Puedes gestionar estos avisos en tus <a href="{$a->preferencesurl}">preferencias de notificaciones</a>.';
$string['emailfooter_validator'] = 'Has recibido este mensaje porque puedes validar las solicitudes de matrícula de «{$a->coursename}» en {$a->sitename}. Es un aviso automático: no respondas a este correo. Puedes gestionar estos avisos en tus <a href="{$a->preferencesurl}">preferencias de notificaciones</a>.';
$string['emailheading_approved'] = 'Solicitud aprobada';
$string['emailheading_denied'] = 'Solicitud denegada';
$string['emailheading_newrequest'] = 'Nueva solicitud de matrícula';
$string['emailheading_suspended'] = 'Matrícula suspendida';
$string['emailsettings'] = 'Correos de aviso';
$string['enddateerror'] = 'La fecha de fin no puede ser anterior a la de inicio.';
$string['enrolenddate'] = 'Solicitudes hasta';
$string['enrolenddate_help'] = 'Si se activa, solo se puede solicitar plaza hasta esta fecha.';
$string['enrolperiod'] = 'Duración de la matrícula';
$string['enrolperiod_help'] = 'Tiempo durante el que la matrícula es válida, contado desde la aprobación. Si se desactiva, la matrícula no caduca.';
$string['enrolstartdate'] = 'Solicitudes desde';
$string['enrolstartdate_help'] = 'Si se activa, solo se puede solicitar plaza a partir de esta fecha.';
$string['entityrequest'] = 'Solicitud de matrícula';
$string['event_request_approved'] = 'Solicitud de matrícula aprobada';
$string['event_request_cancelled'] = 'Matrícula de una solicitud dada de baja';
$string['event_request_created'] = 'Solicitud de matrícula creada';
$string['event_request_denied'] = 'Solicitud de matrícula denegada';
$string['event_request_reviewed'] = 'Solicitud de matrícula marcada «En revisión»';
$string['event_request_suspended'] = 'Solicitud de matrícula suspendida';
$string['exportfilename'] = 'solicitudes';
$string['externalchange'] = 'Cambiado desde la página de participantes del curso.';
$string['externalunenrol'] = 'La matrícula se eliminó fuera del flujo de solicitudes.';
$string['filters'] = 'Filtros';
$string['history'] = 'Historial';
$string['historyof'] = 'Solicitud de {$a->user} en {$a->course}';
$string['invalidaction'] = 'Acción no válida: {$a}';
$string['lastdecision'] = 'Última decisión';
$string['loginrequired'] = 'Accede (o crea tu cuenta) para solicitar plaza en este curso.';
$string['managerequests'] = 'Solicitudes de matrícula';
$string['maxplaces'] = 'Número máximo de plazas';
$string['maxplaces_help'] = 'Número máximo de personas matriculadas con este método. 0 significa sin límite. Al llegar al límite no se aceptan nuevas solicitudes.';
$string['maxplaceserror'] = 'El número de plazas no puede ser negativo.';
$string['messageprovider:newrequest'] = 'Nueva solicitud de matrícula pendiente de validar';
$string['messageprovider:requestdecision'] = 'Decisión sobre mi solicitud de matrícula';
$string['nationalidfield'] = 'Campo de perfil de identificación';
$string['nationalidfield_desc'] = 'Nombre corto de un campo de perfil personalizado que se muestra a las personas validadoras junto a cada solicitud y que entra en la búsqueda, por ejemplo el DNI/NIE. Déjalo vacío para ocultar la columna.';
$string['newrequestbody'] = '{$a->user} ha solicitado plaza en el curso «{$a->course}».

Comentario: {$a->comment}';
$string['newrequestsubject'] = 'Nueva solicitud de matrícula: {$a->course}';
$string['nopermission'] = 'No puedes solicitar plaza en este curso.';
$string['nopermissiontomanage'] = 'No tienes permiso para decidir alguna de las solicitudes seleccionadas.';
$string['noplacesleft'] = 'No quedan plazas en este curso.';
$string['norequests'] = 'No hay solicitudes que cumplan los filtros.';
$string['noselection'] = 'Selecciona al menos una solicitud.';
$string['notavailable'] = 'Este curso no admite solicitudes en este momento.';
$string['notifyvalidators'] = 'Avisar a las personas validadoras';
$string['notifyvalidators_desc'] = 'Valor por defecto para las nuevas instancias.';
$string['notifyvalidators_help'] = 'Envía una notificación a quienes pueden decidir las solicitudes (personas validadoras) cada vez que llega una solicitud nueva.';
$string['notyetopen'] = 'El plazo de solicitud de este curso empieza el {$a}.';
$string['pluginname'] = 'Matrícula con solicitud y validación';
$string['pluginname_desc'] = 'Las personas usuarias solicitan plaza en un curso y la organización aprueba, deniega, suspende o revisa cada solicitud. Cada cambio queda registrado con fecha, autor y motivo.';
$string['privacy:metadata:core_message'] = 'El plugin envía notificaciones sobre las solicitudes nuevas y sobre las decisiones tomadas.';
$string['privacy:metadata:log'] = 'Historial de los cambios de estado de cada solicitud de matrícula.';
$string['privacy:metadata:log:newstatus'] = 'El estado nuevo.';
$string['privacy:metadata:log:oldstatus'] = 'El estado anterior.';
$string['privacy:metadata:log:reason'] = 'El motivo, comentario o nota del cambio.';
$string['privacy:metadata:log:requestid'] = 'La solicitud a la que pertenece el cambio (la persona solicitante consta en la solicitud).';
$string['privacy:metadata:log:timecreated'] = 'Cuándo se hizo el cambio.';
$string['privacy:metadata:log:userid'] = 'La persona que hizo el cambio (vacío si fue automático).';
$string['privacy:metadata:req'] = 'Solicitudes de matrícula.';
$string['privacy:metadata:req:comment'] = 'Comentario escrito por la persona solicitante.';
$string['privacy:metadata:req:courseid'] = 'El curso solicitado.';
$string['privacy:metadata:req:decidedby'] = 'La persona que tomó la última decisión.';
$string['privacy:metadata:req:reason'] = 'Motivo de la última decisión.';
$string['privacy:metadata:req:status'] = 'Estado de la solicitud.';
$string['privacy:metadata:req:timecreated'] = 'Cuándo se hizo la solicitud.';
$string['privacy:metadata:req:timedecided'] = 'Cuándo se tomó la última decisión.';
$string['privacy:metadata:req:timemodified'] = 'Cuándo se modificó la solicitud por última vez.';
$string['privacy:metadata:req:userid'] = 'La persona solicitante.';
$string['privacy:path:decisions'] = 'Decisiones tomadas sobre solicitudes de matrícula';
$string['privacy:path:requests'] = 'Solicitudes de matrícula';
$string['reason'] = 'Motivo / nota';
$string['reasonrequired'] = 'Para denegar una solicitud hay que indicar el motivo.';
$string['report'] = 'Informe de solicitudes de matrícula';
$string['report_desc'] = 'Número de solicitudes (preinscripciones) por curso y estado: pendientes, en revisión, aprobadas (matrículas validadas), denegadas, suspendidas y dadas de baja. Pulsa una cifra para ver el listado.';
$string['reportfilename'] = 'informe_solicitudes';
$string['requestautoapproved'] = 'Ya estás matriculado/a en el curso.';
$string['requestintro'] = 'La organización validará tu solicitud. Recibirás una notificación con la decisión.';
$string['requestintro_auto'] = 'Tu plaza se confirmará al momento.';
$string['requestplace'] = 'Solicitar plaza';
$string['requests'] = 'Solicitudes de matrícula';
$string['requestsent'] = 'Tu solicitud se ha enviado. Recibirás una notificación cuando se valide.';
$string['requeststatus'] = 'Estado';
$string['requireapproval'] = 'Requiere validación';
$string['requireapproval_desc'] = 'Valor por defecto para las nuevas instancias.';
$string['requireapproval_help'] = 'Si se activa, cada solicitud debe aprobarla una persona validadora antes de matricular. Si se desactiva, las solicitudes se aceptan automáticamente (y quedan registradas igualmente).';
$string['resetfilters'] = 'Quitar filtros';
$string['search'] = 'Nombre, correo o DNI/NIE';
$string['slxdapproval:config'] = 'Configurar la matrícula con solicitud y validación';
$string['slxdapproval:manage'] = 'Decidir solicitudes de matrícula (aprobar, denegar, suspender, revisar)';
$string['slxdapproval:request'] = 'Solicitar plaza en un curso';
$string['slxdapproval:unenrol'] = 'Dar de baja a usuarios del curso';
$string['slxdapproval:unenrolself'] = 'Darse de baja del curso';
$string['slxdapproval:viewrequests'] = 'Ver las solicitudes de matrícula y sus informes';
$string['staffcohort'] = 'Cohorte del personal de la organización';
$string['staffcohort_desc'] = 'Número ID (idnumber) de la cohorte que identifica al personal de la organización (por ejemplo, usuarios con correo corporativo). Si se indica, las personas validadoras ven si quien solicita pertenece a ella; si se deja vacío, no se muestra esa columna.';
$string['status'] = 'Permitir solicitudes';
$string['status_approved'] = 'Aprobada';
$string['status_cancelled'] = 'Baja';
$string['status_denied'] = 'Denegada';
$string['status_desc'] = 'Valor por defecto para las nuevas instancias.';
$string['status_help'] = 'Si se desactiva, no se puede solicitar plaza en el curso.';
$string['status_pending'] = 'Pendiente';
$string['status_review'] = 'En revisión';
$string['status_suspended'] = 'Suspendida';
$string['statushistory'] = 'Historial de estados';
$string['system'] = 'Sistema';
$string['unenrolselfconfirm'] = '¿Seguro que quieres darte de baja del curso «{$a}»?';
$string['validationdata'] = 'Datos para la validación';
$string['validationdata_desc'] = 'Datos del perfil que se muestran a las personas validadoras junto a cada solicitud.';
$string['validatorrole'] = 'Validador de matrículas';
$string['validatorrole_desc'] = 'Personal de la organización que valida las solicitudes de matrícula de todos los cursos: puede verlas, aprobarlas, denegarlas, suspenderlas o marcarlas en revisión, y consultar los informes. No tiene otros permisos. Se recomienda exigirle autenticación multifactor (tool_mfa).';
$string['yourrequest_approved'] = 'Tu solicitud (enviada el {$a->date}) se aprobó el {$a->decided}.';
$string['yourrequest_cancelled'] = 'Tu matrícula en este curso se dio de baja el {$a->decided}. Puedes volver a solicitar plaza.';
$string['yourrequest_denied'] = 'Tu solicitud (enviada el {$a->date}) se denegó el {$a->decided}. Motivo: {$a->reason}';
$string['yourrequest_pending'] = 'Enviaste tu solicitud el {$a->date}. Está pendiente de validación por la organización.';
$string['yourrequest_review'] = 'Tu solicitud (enviada el {$a->date}) está en revisión por la organización.';
$string['yourrequest_suspended'] = 'Tu matrícula en este curso se suspendió el {$a->decided}. Motivo: {$a->reason}';
