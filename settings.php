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
 * Settings of enrol_slxdapproval.
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $links = html_writer::link(
        new moodle_url('/enrol/slxdapproval/manage.php'),
        get_string('managerequests', 'enrol_slxdapproval')
    ) . ' · ' .
        html_writer::link(new moodle_url('/enrol/slxdapproval/report.php'), get_string('report', 'enrol_slxdapproval'));
    $settings->add(new admin_setting_heading(
        'enrol_slxdapproval_settings',
        '',
        get_string('pluginname_desc', 'enrol_slxdapproval') . html_writer::tag('p', $links)
    ));

    // Data shown to the validators.
    $settings->add(new admin_setting_heading(
        'enrol_slxdapproval_validation',
        get_string('validationdata', 'enrol_slxdapproval'),
        get_string('validationdata_desc', 'enrol_slxdapproval')
    ));
    $settings->add(new admin_setting_configtext(
        'enrol_slxdapproval/nationalidfield',
        get_string('nationalidfield', 'enrol_slxdapproval'),
        get_string('nationalidfield_desc', 'enrol_slxdapproval'),
        'nationalid',
        PARAM_ALPHANUMEXT
    ));
    $settings->add(new admin_setting_configtext(
        'enrol_slxdapproval/accesstypefield',
        get_string('accesstypefield', 'enrol_slxdapproval'),
        get_string('accesstypefield_desc', 'enrol_slxdapproval'),
        'accesstype',
        PARAM_ALPHANUMEXT
    ));
    $settings->add(new admin_setting_configtext(
        'enrol_slxdapproval/staffcohort',
        get_string('staffcohort', 'enrol_slxdapproval'),
        get_string('staffcohort_desc', 'enrol_slxdapproval'),
        '',
        PARAM_RAW_TRIMMED
    ));

    // Notification e-mails.
    $settings->add(new admin_setting_heading(
        'enrol_slxdapproval_email',
        get_string('emailsettings', 'enrol_slxdapproval'),
        ''
    ));
    $settings->add(new admin_setting_configcolourpicker(
        'enrol_slxdapproval/emailcolor',
        get_string('emailcolor', 'enrol_slxdapproval'),
        get_string('emailcolor_desc', 'enrol_slxdapproval'),
        \enrol_slxdapproval\output\email::DEFAULT_COLOR
    ));

    // Defaults of new instances.
    $settings->add(new admin_setting_heading(
        'enrol_slxdapproval_defaults',
        get_string('enrolinstancedefaults', 'admin'),
        get_string('enrolinstancedefaults_desc', 'admin')
    ));

    $settings->add(new admin_setting_configcheckbox(
        'enrol_slxdapproval/defaultenrol',
        get_string('defaultenrol', 'enrol'),
        get_string('defaultenrol_desc', 'enrol'),
        0
    ));

    $yesno = [1 => get_string('yes'), 0 => get_string('no')];
    $options = [ENROL_INSTANCE_ENABLED => get_string('yes'), ENROL_INSTANCE_DISABLED => get_string('no')];
    $settings->add(new admin_setting_configselect(
        'enrol_slxdapproval/status',
        get_string('status', 'enrol_slxdapproval'),
        get_string('status_desc', 'enrol_slxdapproval'),
        ENROL_INSTANCE_ENABLED,
        $options
    ));
    $settings->add(new admin_setting_configselect(
        'enrol_slxdapproval/requireapproval',
        get_string('requireapproval', 'enrol_slxdapproval'),
        get_string('requireapproval_desc', 'enrol_slxdapproval'),
        1,
        $yesno
    ));
    $settings->add(new admin_setting_configselect(
        'enrol_slxdapproval/notifyvalidators',
        get_string('notifyvalidators', 'enrol_slxdapproval'),
        get_string('notifyvalidators_desc', 'enrol_slxdapproval'),
        1,
        $yesno
    ));
    $settings->add(new admin_setting_configtext(
        'enrol_slxdapproval/maxplaces',
        get_string('maxplaces', 'enrol_slxdapproval'),
        get_string('maxplaces_help', 'enrol_slxdapproval'),
        0,
        PARAM_INT
    ));
    $settings->add(new admin_setting_configduration(
        'enrol_slxdapproval/enrolperiod',
        get_string('enrolperiod', 'enrol_slxdapproval'),
        get_string('enrolperiod_help', 'enrol_slxdapproval'),
        0
    ));

    if (!during_initial_install()) {
        $options = get_default_enrol_roles(context_system::instance());
        $student = get_archetype_roles('student');
        $student = reset($student);
        $settings->add(new admin_setting_configselect(
            'enrol_slxdapproval/roleid',
            get_string('defaultrole', 'role'),
            get_string('defaultrole_desc', 'enrol_slxdapproval'),
            $student ? $student->id : null,
            $options
        ));
    }
}
