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
 * Enrolment upon request and approval: plugin class and callbacks.
 *
 * Instance fields:
 *  - customint1: maximum number of places (0 = unlimited).
 *  - customint2: approval required (1) or automatic acceptance (0).
 *  - customint3: role assigned on approval (kept in sync with the roleid column).
 *  - customint4: notify validators of new requests (1/0).
 *  - customtext1: message shown to the applicants.
 *  - enrolstartdate / enrolenddate: period in which requests are accepted.
 *  - enrolperiod: duration of the enrolment once approved (0 = unlimited).
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core\output\single_button;
use core_enrol\output\enrol_page;
use enrol_slxdapproval\output\request_widget;
use enrol_slxdapproval\request;

/**
 * Enrolment upon request and approval plugin.
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class enrol_slxdapproval_plugin extends enrol_plugin {
    /**
     * Icons shown in the course list.
     *
     * @param array $instances all instances of this type in one course
     * @return array of pix_icon
     */
    public function get_info_icons(array $instances) {
        foreach ($instances as $instance) {
            if ($this->is_self_enrol_available($instance) === true) {
                return [new pix_icon('icon', get_string('pluginname', 'enrol_slxdapproval'), 'enrol_slxdapproval')];
            }
        }
        return [];
    }

    /**
     * Localised name of the instance.
     *
     * @param stdClass|null $instance
     * @return string
     */
    public function get_instance_name($instance) {
        if (!empty($instance->name)) {
            return format_string($instance->name, true, ['context' => context_course::instance($instance->courseid)]);
        }
        return get_string('pluginname', 'enrol_slxdapproval');
    }

    /**
     * Users may tweak the roles later.
     *
     * @return bool
     */
    public function roles_protected() {
        return false;
    }

    /**
     * Users with the unenrol capability may unenrol other users manually.
     *
     * @param stdClass $instance
     * @return bool
     */
    public function allow_unenrol(stdClass $instance) {
        return true;
    }

    /**
     * Users with the manage capability may change the period and status of the enrolments.
     *
     * @param stdClass $instance
     * @return bool
     */
    public function allow_manage(stdClass $instance) {
        return true;
    }

    /**
     * Show the "enrol me" link in the course navigation?
     *
     * @param stdClass $instance
     * @return bool
     */
    public function show_enrolme_link(stdClass $instance) {
        return $this->can_self_enrol($instance, false) === true;
    }

    /**
     * Only one instance per course.
     *
     * @param int $courseid
     * @return bool
     */
    public function can_add_instance($courseid) {
        global $DB;
        $context = context_course::instance($courseid, MUST_EXIST);
        if (!has_capability('moodle/course:enrolconfig', $context) || !has_capability('enrol/slxdapproval:config', $context)) {
            return false;
        }
        return !$DB->record_exists('enrol', ['courseid' => $courseid, 'enrol' => 'slxdapproval']);
    }

    /**
     * Can the instance be deleted?
     *
     * @param stdClass $instance
     * @return bool
     */
    public function can_delete_instance($instance) {
        return has_capability('enrol/slxdapproval:config', context_course::instance($instance->courseid));
    }

    /**
     * Can the instance be enabled or disabled?
     *
     * @param stdClass $instance
     * @return bool
     */
    public function can_hide_show_instance($instance) {
        return has_capability('enrol/slxdapproval:config', context_course::instance($instance->courseid));
    }

    /**
     * We use the standard instance editing UI.
     *
     * @return bool
     */
    public function use_standard_editing_ui() {
        return true;
    }

    /**
     * Icons on the enrolment methods page: edit and requests.
     *
     * @param stdClass $instance
     * @return array
     */
    public function get_action_icons(stdClass $instance) {
        global $OUTPUT;
        $icons = parent::get_action_icons($instance);
        $context = context_course::instance($instance->courseid);
        if (has_capability('enrol/slxdapproval:viewrequests', $context)) {
            $url = new moodle_url('/enrol/slxdapproval/manage.php', ['courseid' => $instance->courseid]);
            $icons[] = $OUTPUT->action_icon($url, new pix_icon(
                'i/enrolusers',
                get_string('managerequests', 'enrol_slxdapproval'),
                'core',
                ['class' => 'iconsmall']
            ));
        }
        return $icons;
    }

    /**
     * Adds the requests page under the instance in the course administration.
     *
     * @param navigation_node $instancesnode
     * @param stdClass $instance
     */
    public function add_course_navigation($instancesnode, stdClass $instance) {
        parent::add_course_navigation($instancesnode, $instance);
        $context = context_course::instance($instance->courseid);
        if (has_capability('enrol/slxdapproval:viewrequests', $context)) {
            $url = new moodle_url('/enrol/slxdapproval/manage.php', ['courseid' => $instance->courseid]);
            $instancesnode->add(get_string('managerequests', 'enrol_slxdapproval'), $url, navigation_node::TYPE_SETTING);
        }
    }

    /**
     * Deletes the instance together with its requests and audit trail.
     *
     * @param stdClass $instance
     */
    public function delete_instance($instance) {
        request::run_internal(fn() => parent::delete_instance($instance));
        request::delete_requests_select('enrolid = :enrolid', ['enrolid' => $instance->id]);
    }

    /**
     * Is the instance accepting requests now? (does not check the user)
     *
     * @param stdClass $instance
     * @return bool|string true or the reason why not
     */
    public function is_self_enrol_available(stdClass $instance) {
        if ($instance->status != ENROL_INSTANCE_ENABLED) {
            return get_string('notavailable', 'enrol_slxdapproval');
        }
        if ($instance->enrolstartdate != 0 && $instance->enrolstartdate > time()) {
            return get_string('notyetopen', 'enrol_slxdapproval', userdate($instance->enrolstartdate));
        }
        if ($instance->enrolenddate != 0 && $instance->enrolenddate < time()) {
            return get_string('closed', 'enrol_slxdapproval', userdate($instance->enrolenddate));
        }
        if (!empty($instance->customint1) && request::count_used_places($instance) >= $instance->customint1) {
            return get_string('noplacesleft', 'enrol_slxdapproval');
        }
        return true;
    }

    /**
     * Can the current user request a place?
     *
     * @param stdClass $instance
     * @param bool $checkuserenrolment check the guest user and existing enrolments/requests
     * @return bool|string true or the reason why not
     */
    public function can_self_enrol(stdClass $instance, $checkuserenrolment = true) {
        global $DB, $USER;
        if ($checkuserenrolment) {
            if (isguestuser() || !isloggedin()) {
                return get_string('noguestaccess', 'enrol');
            }
            if ($DB->record_exists('user_enrolments', ['userid' => $USER->id, 'enrolid' => $instance->id])) {
                return get_string('alreadyenrolled', 'enrol_slxdapproval');
            }
            $request = request::get_request($instance->id, $USER->id);
            if ($request && !in_array($request->status, [request::STATUS_DENIED, request::STATUS_CANCELLED])) {
                return get_string('alreadyrequested', 'enrol_slxdapproval');
            }
        }
        $available = $this->is_self_enrol_available($instance);
        if ($available !== true) {
            return $available;
        }
        if (!has_capability('enrol/slxdapproval:request', context_course::instance($instance->courseid))) {
            return get_string('nopermission', 'enrol_slxdapproval');
        }
        return true;
    }

    /**
     * Information for the enrolment web services.
     *
     * @param stdClass $instance
     * @return stdClass
     */
    public function get_enrol_info(stdClass $instance) {
        $info = new stdClass();
        $info->id = $instance->id;
        $info->courseid = $instance->courseid;
        $info->type = $this->get_name();
        $info->name = $this->get_instance_name($instance);
        $info->status = $this->can_self_enrol($instance);
        return $info;
    }

    /**
     * Widget of the course enrolment page: the request form or the state of the user's request.
     *
     * @param stdClass $instance
     * @return string html
     */
    public function enrol_page_hook(stdClass $instance) {
        global $OUTPUT, $USER;

        $title = $this->get_instance_name($instance);

        if (isguestuser() || !isloggedin()) {
            return $this->render_login_invitation($instance, $title);
        }

        $request = request::get_request($instance->id, $USER->id);
        $body = '';
        if ($request) {
            $body .= $this->render_request_status($request);
        }

        $canrequest = $this->can_self_enrol($instance);
        if ($canrequest === true) {
            $body .= $this->render_request_form($instance);
        } else if (!$request && is_string($canrequest)) {
            $body .= $OUTPUT->notification($canrequest, 'info', false);
        }

        if ($body === '') {
            return '';
        }
        return $OUTPUT->render(new enrol_page($instance, $title, $body));
    }

    /**
     * Widget shown to guests and users not logged in: an invitation to log in.
     *
     * @param stdClass $instance
     * @param string $title
     * @return string html
     */
    protected function render_login_invitation(stdClass $instance, string $title): string {
        global $OUTPUT;
        $body = $OUTPUT->notification(get_string('loginrequired', 'enrol_slxdapproval'), 'info', false);
        $button = new single_button(new moodle_url(get_login_url()), get_string('login'), 'get', single_button::BUTTON_PRIMARY);
        return $OUTPUT->render(new enrol_page($instance, $title, $body, [$button]));
    }

    /**
     * Request form of the enrolment page with the message and the introduction; processes it when submitted.
     *
     * @param stdClass $instance
     * @return string html
     */
    protected function render_request_form(stdClass $instance): string {
        global $OUTPUT;
        $courseurl = new moodle_url('/enrol/index.php', ['id' => $instance->courseid]);
        $form = new \enrol_slxdapproval\form\request_form(
            $courseurl,
            ['instance' => $instance],
            'post',
            '',
            ['id' => 'enrol_slxdapproval_form_' . $instance->id]
        );
        $data = $form->get_data();
        if ($data && (int) $data->instance === (int) $instance->id) {
            $this->process_request_form($instance, $data, $courseurl);
        }
        $message = '';
        if (!empty($instance->customtext1)) {
            $message = format_text(
                $instance->customtext1,
                FORMAT_MOODLE,
                ['context' => context_course::instance($instance->courseid)]
            );
        }
        $intro = empty($instance->customint2) ? 'requestintro_auto' : 'requestintro';
        return $OUTPUT->render(new request_widget($message, get_string($intro, 'enrol_slxdapproval'), $form->render()));
    }

    /**
     * Creates the request submitted from the enrolment page and redirects with the result.
     *
     * @param stdClass $instance
     * @param stdClass $data submitted data of the request form
     * @param moodle_url $courseurl course enrolment page
     */
    protected function process_request_form(stdClass $instance, stdClass $data, moodle_url $courseurl): void {
        global $USER;
        $request = request::create_request($instance, $USER->id, (string) ($data->applicantcomment ?? ''));
        if ($request->status === request::STATUS_APPROVED) {
            redirect(
                new moodle_url('/course/view.php', ['id' => $instance->courseid]),
                get_string('requestautoapproved', 'enrol_slxdapproval'),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
        }
        redirect($courseurl, get_string('requestsent', 'enrol_slxdapproval'), null, \core\output\notification::NOTIFY_SUCCESS);
    }

    /**
     * State of a request as shown to the applicant.
     *
     * @param stdClass $request
     * @return string html
     */
    protected function render_request_status(stdClass $request): string {
        global $OUTPUT;
        $a = (object) [
            'date' => userdate($request->timecreated),
            'decided' => $request->timedecided ? userdate($request->timedecided) : '',
            'reason' => $request->reason ? s($request->reason) : '-',
        ];
        $types = [
            request::STATUS_PENDING => 'info',
            request::STATUS_REVIEW => 'info',
            request::STATUS_APPROVED => 'success',
            request::STATUS_DENIED => 'error',
            request::STATUS_SUSPENDED => 'warning',
            request::STATUS_CANCELLED => 'info',
        ];
        $message = get_string('yourrequest_' . request::get_status_key($request->status), 'enrol_slxdapproval', $a);
        return $OUTPUT->notification($message, $types[$request->status] ?? 'info', false);
    }

    /**
     * Defaults for new instances.
     *
     * @return array
     */
    public function get_instance_defaults() {
        return [
            'status' => $this->get_config('status', ENROL_INSTANCE_ENABLED),
            'roleid' => $this->get_config('roleid', 0),
            'enrolperiod' => $this->get_config('enrolperiod', 0),
            'customint1' => $this->get_config('maxplaces', 0),
            'customint2' => $this->get_config('requireapproval', 1),
            'customint3' => $this->get_config('roleid', 0),
            'customint4' => $this->get_config('notifyvalidators', 1),
        ];
    }

    /**
     * Adds an instance; the role is stored in customint3 and mirrored in roleid.
     *
     * @param stdClass $course
     * @param array|null $fields
     * @return int|null
     */
    public function add_instance($course, ?array $fields = null) {
        $fields = (array) $fields;
        if (!empty($fields['customint3'])) {
            $fields['roleid'] = $fields['customint3'];
        } else if (!empty($fields['roleid'])) {
            $fields['customint3'] = $fields['roleid'];
        }
        return parent::add_instance($course, $fields);
    }

    /**
     * Updates an instance; the role is stored in customint3 and mirrored in roleid.
     *
     * @param stdClass $instance
     * @param stdClass $data
     * @return bool
     */
    public function update_instance($instance, $data) {
        if (isset($data->customint3)) {
            $data->roleid = $data->customint3;
        }
        return parent::update_instance($instance, $data);
    }

    /**
     * Adds a default instance to new courses when configured.
     *
     * @param stdClass $course
     * @return int|null
     */
    public function add_default_instance($course) {
        return $this->add_instance($course, $this->get_instance_defaults());
    }

    /**
     * Adds an instance with custom fields (course creation from tools and web services).
     *
     * @param stdClass $course
     * @param array|null $fields
     * @return int|null
     */
    public function add_custom_instance(stdClass $course, ?array $fields = null): ?int {
        return $this->add_instance($course, $fields);
    }

    /**
     * Options yes/no.
     *
     * @return array
     */
    protected function get_yesno_options(): array {
        return [1 => get_string('yes'), 0 => get_string('no')];
    }

    /**
     * Instance settings form.
     *
     * @param stdClass $instance
     * @param MoodleQuickForm $mform
     * @param context $context
     */
    public function edit_instance_form($instance, MoodleQuickForm $mform, $context) {
        $mform->addElement('text', 'name', get_string('custominstancename', 'enrol'), ['size' => 40, 'maxlength' => 255]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'server');

        $options = [ENROL_INSTANCE_ENABLED => get_string('yes'), ENROL_INSTANCE_DISABLED => get_string('no')];
        $mform->addElement('select', 'status', get_string('status', 'enrol_slxdapproval'), $options);
        $mform->addHelpButton('status', 'status', 'enrol_slxdapproval');

        $mform->addElement(
            'select',
            'customint2',
            get_string('requireapproval', 'enrol_slxdapproval'),
            $this->get_yesno_options()
        );
        $mform->addHelpButton('customint2', 'requireapproval', 'enrol_slxdapproval');

        $mform->addElement(
            'select',
            'customint4',
            get_string('notifyvalidators', 'enrol_slxdapproval'),
            $this->get_yesno_options()
        );
        $mform->addHelpButton('customint4', 'notifyvalidators', 'enrol_slxdapproval');
        $mform->hideIf('customint4', 'customint2', 'eq', 0);

        $mform->addElement('text', 'customint1', get_string('maxplaces', 'enrol_slxdapproval'), ['size' => 6]);
        $mform->setType('customint1', PARAM_INT);
        $mform->addHelpButton('customint1', 'maxplaces', 'enrol_slxdapproval');

        $roles = get_default_enrol_roles($context, $instance->customint3 ?? null);
        $mform->addElement('select', 'customint3', get_string('defaultrole', 'role'), $roles);

        $mform->addElement(
            'duration',
            'enrolperiod',
            get_string('enrolperiod', 'enrol_slxdapproval'),
            ['optional' => true, 'defaultunit' => DAYSECS]
        );
        $mform->addHelpButton('enrolperiod', 'enrolperiod', 'enrol_slxdapproval');

        $mform->addElement(
            'date_time_selector',
            'enrolstartdate',
            get_string('enrolstartdate', 'enrol_slxdapproval'),
            ['optional' => true]
        );
        $mform->setDefault('enrolstartdate', 0);
        $mform->addHelpButton('enrolstartdate', 'enrolstartdate', 'enrol_slxdapproval');

        $mform->addElement(
            'date_time_selector',
            'enrolenddate',
            get_string('enrolenddate', 'enrol_slxdapproval'),
            ['optional' => true]
        );
        $mform->setDefault('enrolenddate', 0);
        $mform->addHelpButton('enrolenddate', 'enrolenddate', 'enrol_slxdapproval');

        $mform->addElement(
            'textarea',
            'customtext1',
            get_string('applicantmessage', 'enrol_slxdapproval'),
            ['cols' => 60, 'rows' => 5]
        );
        $mform->setType('customtext1', PARAM_TEXT);
        $mform->addHelpButton('customtext1', 'applicantmessage', 'enrol_slxdapproval');

        if (enrol_accessing_via_instance($instance)) {
            $mform->addElement(
                'static',
                'selfwarn',
                get_string('instanceeditselfwarning', 'core_enrol'),
                get_string('instanceeditselfwarningtext', 'core_enrol')
            );
        }
    }

    /**
     * Validation of the instance settings.
     *
     * @param array $data
     * @param array $files
     * @param stdClass $instance
     * @param context $context
     * @return array errors
     */
    public function edit_instance_validation($data, $files, $instance, $context) {
        $errors = [];
        if (!empty($data['enrolenddate']) && !empty($data['enrolstartdate']) && $data['enrolenddate'] < $data['enrolstartdate']) {
            $errors['enrolenddate'] = get_string('enddateerror', 'enrol_slxdapproval');
        }
        if (isset($data['customint1']) && (int) $data['customint1'] < 0) {
            $errors['customint1'] = get_string('maxplaceserror', 'enrol_slxdapproval');
        }
        if (array_key_exists('name', $data) && core_text::strlen($data['name']) > 255) {
            $errors['name'] = get_string('err_maxlength', 'form', 255);
        }
        $validroles = array_keys(get_default_enrol_roles($context, $instance->customint3 ?? null));
        $tovalidate = [
            'name' => PARAM_TEXT,
            'status' => [ENROL_INSTANCE_ENABLED, ENROL_INSTANCE_DISABLED],
            'customint1' => PARAM_INT,
            'customint2' => [0, 1],
            'customint3' => $validroles,
            'customint4' => [0, 1],
            'enrolperiod' => PARAM_INT,
            'enrolstartdate' => PARAM_INT,
            'enrolenddate' => PARAM_INT,
        ];
        return array_merge($errors, $this->validate_param_types($data, $tovalidate));
    }

    /**
     * Restore an instance (merge with an existing one in the same course).
     *
     * @param restore_enrolments_structure_step $step
     * @param stdClass $data
     * @param stdClass $course
     * @param int $oldid
     */
    public function restore_instance(restore_enrolments_structure_step $step, stdClass $data, $course, $oldid) {
        global $DB;
        if ($instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => $this->get_name()])) {
            $instanceid = $instance->id;
        } else {
            $instanceid = $this->add_instance($course, (array) $data);
        }
        $step->set_mapping('enrol', $oldid, $instanceid);
    }

    /**
     * Restore a user enrolment.
     *
     * @param restore_enrolments_structure_step $step
     * @param stdClass $data
     * @param stdClass $instance
     * @param int $userid
     * @param int $oldinstancestatus
     */
    public function restore_user_enrolment(
        restore_enrolments_structure_step $step,
        $data,
        $instance,
        $userid,
        $oldinstancestatus
    ) {
        $this->enrol_user($instance, $userid, null, $data->timestart, $data->timeend, $data->status);
    }

    /**
     * Restore a role assignment.
     *
     * @param stdClass $instance
     * @param int $roleid
     * @param int $userid
     * @param int $contextid
     */
    public function restore_role_assignment($instance, $roleid, $userid, $contextid) {
        role_assign($roleid, $userid, $contextid, 'enrol_' . $this->get_name(), $instance->id);
    }
}

/**
 * Adds the "Enrolment requests" link to the course administration (More menu).
 *
 * @param navigation_node $navigation
 * @param stdClass $course
 * @param context $context
 */
function enrol_slxdapproval_extend_navigation_course($navigation, $course, $context) {
    global $DB;
    if (!enrol_is_enabled('slxdapproval') || !has_capability('enrol/slxdapproval:viewrequests', $context)) {
        return;
    }
    if (!$DB->record_exists('enrol', ['courseid' => $course->id, 'enrol' => 'slxdapproval'])) {
        return;
    }
    $url = new moodle_url('/enrol/slxdapproval/manage.php', ['courseid' => $course->id]);
    $navigation->add(
        get_string('managerequests', 'enrol_slxdapproval'),
        $url,
        navigation_node::TYPE_SETTING,
        null,
        'enrol_slxdapproval_requests',
        new pix_icon('i/enrolusers', '')
    );
}
