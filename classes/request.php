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

namespace enrol_slxdapproval;

use context_course;
use core_user;
use enrol_slxdapproval\output\email;
use moodle_exception;
use moodle_url;
use stdClass;

/**
 * Enrolment requests: states, transitions, audit trail, notifications and queries.
 *
 * Shared data contract (used by other plugins, which must detect the tables at runtime):
 *  - enrol_slxdapproval_req: id, enrolid, courseid, userid, status (int, see STATUS_*), comment (applicant),
 *    reason (last decision), decidedby (null = none/system), timedecided (null), timecreated, timemodified.
 *  - enrol_slxdapproval_log: id, requestid, oldstatus (null for a new request), newstatus, userid (who acted,
 *    null = system), reason, timecreated.
 *  - enrol instance: customint1 = max places (0 = unlimited), customint2 = approval required (1/0),
 *    customint3 = role id, customint4 = notify validators (1/0), customtext1 = message to applicants,
 *    enrolstartdate/enrolenddate = request window, enrolperiod = enrolment duration.
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class request {
    /** @var int Request waiting for a decision. */
    const STATUS_PENDING = 0;
    /** @var int Request approved: the user is enrolled. */
    const STATUS_APPROVED = 1;
    /** @var int Request denied (with a reason): the user is not enrolled. */
    const STATUS_DENIED = 2;
    /** @var int Enrolment suspended: the user keeps the enrolment but cannot access the course. */
    const STATUS_SUSPENDED = 3;
    /** @var int Request being checked by the validator ("under review"). */
    const STATUS_REVIEW = 4;
    /**
     * @var int Extension of the contract: the enrolment of an approved/suspended request was removed outside the
     * plugin (participants page, self unenrolment...). Shown as "Baja". The user may request a place again.
     */
    const STATUS_CANCELLED = 5;

    /** @var string Action: approve the request and enrol the user. */
    const ACTION_APPROVE = 'approve';
    /** @var string Action: deny the request. */
    const ACTION_DENY = 'deny';
    /** @var string Action: suspend the enrolment. */
    const ACTION_SUSPEND = 'suspend';
    /** @var string Action: mark the request as under review. */
    const ACTION_REVIEW = 'review';

    /** @var array Language string keys of each state. */
    const STATUS_KEYS = [
        self::STATUS_PENDING => 'pending',
        self::STATUS_REVIEW => 'review',
        self::STATUS_APPROVED => 'approved',
        self::STATUS_DENIED => 'denied',
        self::STATUS_SUSPENDED => 'suspended',
        self::STATUS_CANCELLED => 'cancelled',
    ];

    /** @var bool True while this class changes enrolments itself, so the hook callbacks ignore those changes. */
    protected static bool $internal = false;

    /** @var array Cache of user full names (id => name). */
    protected static array $namecache = [];

    /**
     * Empties the static caches (used by the unit tests, where user ids are reused after each reset).
     */
    public static function reset_caches(): void {
        self::$namecache = [];
    }

    /**
     * Is this class changing enrolments right now?
     *
     * @return bool
     */
    public static function is_internal(): bool {
        return self::$internal;
    }

    /**
     * All request states with their localised names, in workflow order.
     *
     * @return array status => name
     */
    public static function get_statuses(): array {
        $statuses = [];
        foreach (self::STATUS_KEYS as $status => $key) {
            $statuses[$status] = get_string('status_' . $key, 'enrol_slxdapproval');
        }
        return $statuses;
    }

    /**
     * Localised name of a state.
     *
     * @param int|string|null $status
     * @return string
     */
    public static function get_status_name($status): string {
        if ($status === null || $status === '' || !isset(self::STATUS_KEYS[(int) $status])) {
            return '-';
        }
        return get_string('status_' . self::STATUS_KEYS[(int) $status], 'enrol_slxdapproval');
    }

    /**
     * Language key of a state (pending, approved...).
     *
     * @param int $status
     * @return string
     */
    public static function get_status_key(int $status): string {
        return self::STATUS_KEYS[$status] ?? 'pending';
    }

    /**
     * Actions a validator can take, with the target state and the states they can be applied to.
     *
     * @return array action => ['to' => status, 'from' => status[]]
     */
    public static function get_action_rules(): array {
        return [
            self::ACTION_APPROVE => [
                'to' => self::STATUS_APPROVED,
                'from' => [self::STATUS_PENDING, self::STATUS_REVIEW, self::STATUS_DENIED, self::STATUS_SUSPENDED,
                    self::STATUS_CANCELLED],
            ],
            self::ACTION_DENY => [
                'to' => self::STATUS_DENIED,
                'from' => [self::STATUS_PENDING, self::STATUS_REVIEW],
            ],
            self::ACTION_SUSPEND => [
                'to' => self::STATUS_SUSPENDED,
                'from' => [self::STATUS_APPROVED],
            ],
            self::ACTION_REVIEW => [
                'to' => self::STATUS_REVIEW,
                'from' => [self::STATUS_PENDING, self::STATUS_DENIED],
            ],
        ];
    }

    /**
     * Localised action names.
     *
     * @return array action => name
     */
    public static function get_action_names(): array {
        $names = [];
        foreach (array_keys(self::get_action_rules()) as $action) {
            $names[$action] = get_string('action_' . $action, 'enrol_slxdapproval');
        }
        return $names;
    }

    /**
     * Can the action be applied to a request in the given state?
     *
     * @param int $status current state
     * @param string $action
     * @return bool
     */
    public static function can_apply(int $status, string $action): bool {
        $rules = self::get_action_rules();
        return isset($rules[$action]) && in_array($status, $rules[$action]['from'], true);
    }

    /**
     * Normalises the types of a request record read from the database.
     *
     * @param stdClass|false $record
     * @return stdClass|null
     */
    protected static function normalise($record): ?stdClass {
        if (!$record) {
            return null;
        }
        $record->status = (int) $record->status;
        return $record;
    }

    /**
     * Request of a user in an enrolment instance.
     *
     * @param int $enrolid
     * @param int $userid
     * @return stdClass|null
     */
    public static function get_request(int $enrolid, int $userid): ?stdClass {
        global $DB;
        return self::normalise($DB->get_record('enrol_slxdapproval_req', ['enrolid' => $enrolid, 'userid' => $userid]));
    }

    /**
     * Request by id.
     *
     * @param int $id
     * @return stdClass
     */
    public static function get_request_by_id(int $id): stdClass {
        global $DB;
        return self::normalise($DB->get_record('enrol_slxdapproval_req', ['id' => $id], '*', MUST_EXIST));
    }

    /**
     * Enrolment instance of a request.
     *
     * @param stdClass $request
     * @return stdClass
     */
    public static function get_instance(stdClass $request): stdClass {
        global $DB;
        return $DB->get_record('enrol', ['id' => $request->enrolid, 'enrol' => 'slxdapproval'], '*', MUST_EXIST);
    }

    /**
     * Places taken in the instance (every user enrolment, active or suspended).
     *
     * @param stdClass $instance
     * @return int
     */
    public static function count_used_places(stdClass $instance): int {
        global $DB;
        return $DB->count_records('user_enrolments', ['enrolid' => $instance->id]);
    }

    /**
     * Is there a place for this user? Users that already hold an enrolment keep their place.
     *
     * @param stdClass $instance
     * @param int $userid
     * @return bool
     */
    public static function has_free_place(stdClass $instance, int $userid): bool {
        global $DB;
        if (empty($instance->customint1)) {
            return true;
        }
        if ($DB->record_exists('user_enrolments', ['enrolid' => $instance->id, 'userid' => $userid])) {
            return true;
        }
        return self::count_used_places($instance) < $instance->customint1;
    }

    /**
     * Creates (or renews, after a denial or cancellation) the request of a user.
     *
     * When the instance does not require approval the request is approved at once.
     * Availability (dates, places, capability) must be checked by the caller.
     *
     * @param stdClass $instance enrolment instance
     * @param int $userid applicant
     * @param string $comment optional comment of the applicant
     * @return stdClass the request record
     */
    public static function create_request(stdClass $instance, int $userid, string $comment = ''): stdClass {
        global $DB;

        $now = time();
        $comment = trim($comment);
        $existing = self::get_request($instance->id, $userid);
        if ($existing && !in_array($existing->status, [self::STATUS_DENIED, self::STATUS_CANCELLED], true)) {
            throw new moodle_exception('alreadyrequested', 'enrol_slxdapproval');
        }

        $transaction = $DB->start_delegated_transaction();
        try {
            $request = self::save_new_request($instance, $userid, $comment, $existing, $now);
            $transaction->allow_commit();
        } catch (\Throwable $e) {
            $transaction->rollback($e);
        }

        if (empty($instance->customint2)) {
            // Approval not required: accept automatically.
            return self::apply_action(
                $request,
                self::ACTION_APPROVE,
                get_string('autoapproved', 'enrol_slxdapproval'),
                0,
                false
            );
        }

        if (!empty($instance->customint4)) {
            self::notify_validators($instance, $request);
        }
        return $request;
    }

    /**
     * Inserts or renews the request record, logs it and triggers the event.
     *
     * @param stdClass $instance
     * @param int $userid
     * @param string $comment
     * @param stdClass|null $existing previous (denied or cancelled) request
     * @param int $now
     * @return stdClass
     */
    protected static function save_new_request(
        stdClass $instance,
        int $userid,
        string $comment,
        ?stdClass $existing,
        int $now
    ): stdClass {
        global $DB;
        if ($existing) {
            $request = $existing;
            $oldstatus = $request->status;
            $request->status = self::STATUS_PENDING;
            $request->comment = $comment === '' ? null : $comment;
            $request->reason = null;
            $request->decidedby = null;
            $request->timedecided = null;
            $request->timecreated = $now;
            $request->timemodified = $now;
            $DB->update_record('enrol_slxdapproval_req', $request);
        } else {
            $oldstatus = null;
            $request = (object) [
                'enrolid' => $instance->id,
                'courseid' => $instance->courseid,
                'userid' => $userid,
                'status' => self::STATUS_PENDING,
                'comment' => $comment === '' ? null : $comment,
                'reason' => null,
                'decidedby' => null,
                'timedecided' => null,
                'timecreated' => $now,
                'timemodified' => $now,
            ];
            $request->id = $DB->insert_record('enrol_slxdapproval_req', $request);
        }
        self::log($request, $oldstatus, self::STATUS_PENDING, $userid, $comment, $now);
        self::trigger_event('request_created', $request, $userid, $oldstatus);
        return $request;
    }

    /**
     * Applies a validator decision to a request.
     *
     * @param stdClass $request
     * @param string $action one of the ACTION_* constants
     * @param string $reason reason or note (required to deny)
     * @param int|null $actorid user taking the decision (null = current user, 0 = system)
     * @param bool $notify send the decision message to the applicant
     * @return stdClass the updated request
     * @throws moodle_exception when the action is not allowed or there are no places left
     */
    public static function apply_action(
        stdClass $request,
        string $action,
        string $reason = '',
        ?int $actorid = null,
        bool $notify = true
    ): stdClass {
        global $DB, $USER;

        $rules = self::get_action_rules();
        if (!isset($rules[$action])) {
            throw new moodle_exception('invalidaction', 'enrol_slxdapproval', '', $action);
        }
        // Always work with fresh data: the request may have changed since the page was loaded.
        $request = self::get_request_by_id($request->id);
        $reason = trim($reason);
        self::check_action($request, $action, $reason);
        $actorid = $actorid ?? (int) $USER->id;
        $instance = self::get_instance($request);

        if ($action === self::ACTION_APPROVE && !self::has_free_place($instance, $request->userid)) {
            throw new moodle_exception('noplacesleft', 'enrol_slxdapproval');
        }

        $transaction = $DB->start_delegated_transaction();
        self::$internal = true;
        try {
            self::update_enrolment($instance, (int) $request->userid, $action);
            $request = self::set_status($request, $rules[$action]['to'], $reason, $actorid);
            $transaction->allow_commit();
        } catch (\Throwable $e) {
            $transaction->rollback($e);
        } finally {
            self::$internal = false;
        }

        if ($notify && in_array($action, [self::ACTION_APPROVE, self::ACTION_DENY, self::ACTION_SUSPEND])) {
            self::notify_applicant($instance, $request);
        }
        return $request;
    }

    /**
     * Checks that a known action can be applied to the request in its current state.
     *
     * @param stdClass $request fresh request record
     * @param string $action one of the ACTION_* constants
     * @param string $reason trimmed reason
     * @throws moodle_exception when the transition is not allowed or the reason is missing
     */
    protected static function check_action(stdClass $request, string $action, string $reason): void {
        if (!self::can_apply($request->status, $action)) {
            throw new moodle_exception('actionnotallowed', 'enrol_slxdapproval', '', (object) [
                'action' => get_string('action_' . $action, 'enrol_slxdapproval'),
                'status' => self::get_status_name($request->status),
            ]);
        }
        if ($action === self::ACTION_DENY && $reason === '') {
            throw new moodle_exception('reasonrequired', 'enrol_slxdapproval');
        }
    }

    /**
     * Changes the user enrolment as required by a decision (approve: enrol or reactivate; suspend: suspend).
     *
     * @param stdClass $instance
     * @param int $userid
     * @param string $action
     */
    protected static function update_enrolment(stdClass $instance, int $userid, string $action): void {
        global $DB;
        $plugin = enrol_get_plugin('slxdapproval');
        $enrolled = $DB->record_exists('user_enrolments', ['enrolid' => $instance->id, 'userid' => $userid]);
        if ($action === self::ACTION_APPROVE && $enrolled) {
            $plugin->update_user_enrol($instance, $userid, ENROL_USER_ACTIVE);
        } else if ($action === self::ACTION_APPROVE) {
            $timestart = time();
            $timeend = $instance->enrolperiod ? $timestart + $instance->enrolperiod : 0;
            $roleid = !empty($instance->customint3) ? (int) $instance->customint3 : null;
            $plugin->enrol_user($instance, $userid, $roleid, $timestart, $timeend, ENROL_USER_ACTIVE);
        } else if ($action === self::ACTION_SUSPEND && $enrolled) {
            $plugin->update_user_enrol($instance, $userid, ENROL_USER_SUSPENDED);
        }
    }

    /**
     * Records a change that happened outside the plugin (participants page, self unenrolment...).
     *
     * No enrolment is modified and no message is sent; only the state, the audit trail and the event.
     *
     * @param stdClass $request
     * @param int $newstatus
     * @param string $note
     * @return stdClass
     */
    public static function record_external_change(stdClass $request, int $newstatus, string $note): stdClass {
        global $USER;
        return self::set_status($request, $newstatus, $note, (int) ($USER->id ?? 0));
    }

    /**
     * Changes the state of a request, writes the audit trail and triggers the event.
     *
     * @param stdClass $request
     * @param int $newstatus
     * @param string $note
     * @param int $actorid 0 = system
     * @return stdClass updated request
     */
    protected static function set_status(stdClass $request, int $newstatus, string $note, int $actorid): stdClass {
        global $DB;
        $now = time();
        $oldstatus = (int) $request->status;
        $request->status = $newstatus;
        $request->reason = $note === '' ? null : $note;
        $request->decidedby = $actorid > 0 ? $actorid : null;
        $request->timedecided = $now;
        $request->timemodified = $now;
        $DB->update_record('enrol_slxdapproval_req', $request);
        self::log($request, $oldstatus, $newstatus, $actorid, $note, $now);
        $eventnames = [
            self::STATUS_APPROVED => 'request_approved',
            self::STATUS_DENIED => 'request_denied',
            self::STATUS_SUSPENDED => 'request_suspended',
            self::STATUS_REVIEW => 'request_reviewed',
            self::STATUS_CANCELLED => 'request_cancelled',
        ];
        if (isset($eventnames[$newstatus])) {
            self::trigger_event($eventnames[$newstatus], $request, $actorid, $oldstatus);
        }
        return $request;
    }

    /**
     * Writes one row of the audit trail.
     *
     * @param stdClass $request
     * @param int|null $oldstatus null for a new request
     * @param int $newstatus
     * @param int $actorid 0 = system
     * @param string $reason
     * @param int $time
     */
    protected static function log(
        stdClass $request,
        ?int $oldstatus,
        int $newstatus,
        int $actorid,
        string $reason,
        int $time
    ): void {
        global $DB;
        $DB->insert_record('enrol_slxdapproval_log', (object) [
            'requestid' => $request->id,
            'oldstatus' => $oldstatus,
            'newstatus' => $newstatus,
            'userid' => $actorid > 0 ? $actorid : null,
            'reason' => $reason === '' ? null : $reason,
            'timecreated' => $time,
        ]);
    }

    /**
     * Triggers one of the request events.
     *
     * @param string $eventname class name inside \enrol_slxdapproval\event
     * @param stdClass $request
     * @param int $actorid
     * @param int|null $oldstatus
     */
    protected static function trigger_event(string $eventname, stdClass $request, int $actorid, ?int $oldstatus): void {
        $class = '\\enrol_slxdapproval\\event\\' . $eventname;
        $params = [
            'objectid' => $request->id,
            'context' => context_course::instance($request->courseid),
            'courseid' => $request->courseid,
            'relateduserid' => $request->userid,
            'other' => [
                'enrolid' => (int) $request->enrolid,
                'oldstatus' => $oldstatus,
                'newstatus' => (int) $request->status,
            ],
        ];
        if ($actorid > 0) {
            $params['userid'] = $actorid;
        }
        $event = $class::create($params);
        $event->add_record_snapshot('enrol_slxdapproval_req', $request);
        $event->trigger();
    }

    /**
     * Audit trail of a request, oldest first.
     *
     * @param int $requestid
     * @return array
     */
    public static function get_history(int $requestid): array {
        global $DB;
        return $DB->get_records('enrol_slxdapproval_log', ['requestid' => $requestid], 'timecreated ASC, id ASC');
    }

    /**
     * Full name of a user, cached; handles system (null/0) and deleted users.
     *
     * @param int|null $userid
     * @return string
     */
    public static function get_user_name(?int $userid): string {
        if (empty($userid)) {
            return get_string('system', 'enrol_slxdapproval');
        }
        if (!isset(self::$namecache[$userid])) {
            $user = core_user::get_user($userid);
            self::$namecache[$userid] = ($user && !$user->deleted) ? fullname($user, true) :
                get_string('deleteduser', 'enrol_slxdapproval');
        }
        return self::$namecache[$userid];
    }

    /**
     * Sends the "new request" message to the users that can decide requests in the course.
     *
     * @param stdClass $instance
     * @param stdClass $request
     */
    protected static function notify_validators(stdClass $instance, stdClass $request): void {
        $context = context_course::instance($instance->courseid);
        $course = get_course($instance->courseid);
        $applicant = core_user::get_user($request->userid);
        $validators = get_users_by_capability(
            $context,
            'enrol/slxdapproval:manage',
            'u.id',
            'u.id',
            '',
            '',
            '',
            '',
            false
        );
        if (!$validators || !$applicant) {
            return;
        }
        $url = new moodle_url('/enrol/slxdapproval/manage.php', ['courseid' => $course->id,
            'status' => self::STATUS_PENDING]);
        $a = (object) [
            'user' => fullname($applicant, true),
            'course' => format_string($course->fullname, true, ['context' => $context, 'escape' => false]),
            'url' => $url->out(false),
            'comment' => $request->comment ?: '-',
        ];
        $email = new email([
            'type' => 'newrequest',
            'heading' => get_string('emailheading_newrequest', 'enrol_slxdapproval'),
            'body' => get_string('newrequestbody', 'enrol_slxdapproval', $a),
            'buttonurl' => $a->url,
            'buttontext' => get_string('emailbutton_newrequest', 'enrol_slxdapproval'),
            'footer' => get_string('emailfooter_validator', 'enrol_slxdapproval', self::get_email_footer_params($a->course)),
            'request' => (array) $a + ['status' => self::get_status_key(self::STATUS_PENDING)],
        ]);
        foreach ($validators as $validator) {
            if ($validator->id == $request->userid) {
                continue;
            }
            $userto = core_user::get_user($validator->id);
            if (!$userto || $userto->deleted || $userto->suspended) {
                continue;
            }
            self::send_message(
                'newrequest',
                $userto,
                $course,
                get_string('newrequestsubject', 'enrol_slxdapproval', $a),
                $email,
                $url,
                get_string('managerequests', 'enrol_slxdapproval')
            );
        }
    }

    /**
     * Tells the applicant the decision taken on the request.
     *
     * @param stdClass $instance
     * @param stdClass $request
     */
    protected static function notify_applicant(stdClass $instance, stdClass $request): void {
        $userto = core_user::get_user($request->userid);
        if (!$userto || $userto->deleted) {
            return;
        }
        $course = get_course($instance->courseid);
        $context = context_course::instance($course->id);
        $url = $request->status === self::STATUS_APPROVED ?
            new moodle_url('/course/view.php', ['id' => $course->id]) :
            new moodle_url('/enrol/index.php', ['id' => $course->id]);
        $a = (object) [
            'user' => fullname($userto, true),
            'course' => format_string($course->fullname, true, ['context' => $context, 'escape' => false]),
            'url' => $url->out(false),
            'reason' => $request->reason ?: '-',
        ];
        $key = self::get_status_key($request->status);
        $email = new email([
            'type' => $key,
            'heading' => get_string('emailheading_' . $key, 'enrol_slxdapproval'),
            'body' => get_string('decisionbody_' . $key, 'enrol_slxdapproval', $a),
            'buttonurl' => $a->url,
            'buttontext' => get_string('emailbutton_' . $key, 'enrol_slxdapproval'),
            'footer' => get_string('emailfooter_applicant', 'enrol_slxdapproval', self::get_email_footer_params($a->course)),
            'request' => (array) $a + ['status' => $key],
        ]);
        self::send_message(
            'requestdecision',
            $userto,
            $course,
            get_string('decisionsubject_' . $key, 'enrol_slxdapproval', $a),
            $email,
            $url,
            format_string($course->fullname, true, ['context' => $context])
        );
    }

    /**
     * Parameters of the footer strings of the e-mails (escaped: the footer is HTML).
     *
     * @param string $coursename course name (not escaped)
     * @return stdClass
     */
    protected static function get_email_footer_params(string $coursename): stdClass {
        global $SITE;
        return (object) [
            'coursename' => s($coursename),
            'sitename' => s(format_string($SITE->fullname, true, ['context' => \context_system::instance(), 'escape' => false])),
            'preferencesurl' => (new moodle_url('/message/notificationpreferences.php'))->out(false),
        ];
    }

    /**
     * Sends a notification through the Message API, with the HTML and plain text versions rendered from the templates.
     *
     * @param string $name message provider
     * @param stdClass $userto
     * @param stdClass $course
     * @param string $subject
     * @param email $email e-mail (templates enrol_slxdapproval/email_html and email_text)
     * @param moodle_url $url
     * @param string $urlname
     */
    protected static function send_message(
        string $name,
        stdClass $userto,
        stdClass $course,
        string $subject,
        email $email,
        moodle_url $url,
        string $urlname
    ): void {
        global $PAGE;
        $output = $PAGE->get_renderer('core');
        $message = new \core\message\message();
        $message->component = 'enrol_slxdapproval';
        $message->name = $name;
        $message->userfrom = core_user::get_noreply_user();
        $message->userto = $userto;
        $message->subject = $subject;
        $message->fullmessage = $email->render_text($output);
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = $email->render_html($output);
        $message->smallmessage = $subject;
        $message->notification = 1;
        $message->contexturl = $url->out(false);
        $message->contexturlname = $urlname;
        $message->courseid = $course->id;
        message_send($message);
    }

    /**
     * Builds the FROM/WHERE part shared by the list, the count and the reports.
     *
     * Filters: courseid, status (-1 or missing = all), datefrom, dateto (request date) and search
     * (name, email or national id).
     *
     * @param array $filters
     * @return array [from+where sql, params]
     */
    protected static function get_filter_sql(array $filters): array {
        global $DB;
        $where = ['u.deleted = 0'];
        $params = [];
        if (!empty($filters['courseid'])) {
            $where[] = 'r.courseid = :courseid';
            $params['courseid'] = $filters['courseid'];
        }
        if (isset($filters['status']) && (int) $filters['status'] >= 0) {
            $where[] = 'r.status = :status';
            $params['status'] = (int) $filters['status'];
        }
        if (!empty($filters['datefrom'])) {
            $where[] = 'r.timecreated >= :datefrom';
            $params['datefrom'] = $filters['datefrom'];
        }
        if (!empty($filters['dateto'])) {
            $where[] = 'r.timecreated < :dateto';
            $params['dateto'] = $filters['dateto'];
        }
        if (!empty($filters['search'])) {
            $search = '%' . $DB->sql_like_escape(trim($filters['search'])) . '%';
            $fullname = $DB->sql_fullname('u.firstname', 'u.lastname');
            $conditions = [
                $DB->sql_like($fullname, ':s1', false, false),
                $DB->sql_like('u.email', ':s2', false, false),
            ];
            $params += ['s1' => $search, 's2' => $search];
            // The identity profile field is searched too, when one is configured.
            $idfield = self::get_profile_field('nationalidfield');
            if ($idfield) {
                $conditions[] = 'EXISTS (SELECT 1 FROM {user_info_data} sd
                                          WHERE sd.userid = u.id AND sd.fieldid = :s3field AND ' .
                    $DB->sql_like('sd.data', ':s3', false, false) . ')';
                $params += ['s3' => $search, 's3field' => $idfield->id];
            }
            $where[] = '(' . implode(' OR ', $conditions) . ')';
        }
        $sql = "FROM {enrol_slxdapproval_req} r
                JOIN {user} u ON u.id = r.userid
                JOIN {course} c ON c.id = r.courseid
               WHERE " . implode(' AND ', $where);
        return [$sql, $params];
    }

    /**
     * Plugin setting with a default.
     *
     * @param string $setting
     * @param string $default
     * @return string
     */
    protected static function get_setting(string $setting, string $default): string {
        $value = get_config('enrol_slxdapproval', $setting);
        return ($value === false || $value === '') ? $default : $value;
    }

    /**
     * Custom profile field shown to the validators next to each request, named in a plugin setting.
     *
     * @param string $setting nationalidfield (identity field, also searched) or accesstypefield (additional field)
     * @return stdClass|null id, shortname and name of the field; null when the setting is empty or names no field
     */
    public static function get_profile_field(string $setting): ?stdClass {
        global $DB;
        $shortname = trim((string) get_config('enrol_slxdapproval', $setting));
        if ($shortname === '') {
            return null;
        }
        return $DB->get_record('user_info_field', ['shortname' => $shortname], 'id, shortname, name') ?: null;
    }

    /**
     * ID number of the cohort that identifies the staff of the organisation (setting staffcohort).
     *
     * @return string Empty if no staff cohort is configured.
     */
    public static function get_staff_cohort(): string {
        return trim(self::get_setting('staffcohort', ''));
    }

    /**
     * Requests matching the filters, with the applicant data the validator needs.
     *
     * Each row has the request fields plus coursefullname, courseshortname, the user name fields, email,
     * nationalid and accesstype (the configured profile fields, null when not configured) and staff
     * (1 if member of the staff cohort, always 0 if none is configured).
     *
     * @param array $filters
     * @param int $limitfrom
     * @param int $limitnum
     * @return array
     */
    public static function get_requests(array $filters, int $limitfrom = 0, int $limitnum = 0): array {
        global $DB;
        [$from, $params] = self::get_filter_sql($filters);
        $namefields = \core_user\fields::for_name()->get_sql('u', false, '', '', true)->selects;
        $staffcohort = self::get_staff_cohort();
        if ($staffcohort === '') {
            $staffsql = '0 AS staff';
        } else {
            $staffsql = '(SELECT COUNT(1) FROM {cohort_members} cm JOIN {cohort} ch ON ch.id = cm.cohortid
                         WHERE cm.userid = u.id AND ch.idnumber = :cohortidnumber) AS staff';
            $params['cohortidnumber'] = $staffcohort;
        }
        // The profile fields shown to the validators; NULL when the setting is empty.
        $fieldsql = [];
        foreach (['nationalid' => 'nationalidfield', 'accesstype' => 'accesstypefield'] as $alias => $setting) {
            $field = self::get_profile_field($setting);
            if (!$field) {
                $fieldsql[] = "NULL AS $alias";
                continue;
            }
            $fieldsql[] = "(SELECT d_$alias.data FROM {user_info_data} d_$alias
                             WHERE d_$alias.userid = u.id AND d_$alias.fieldid = :field_$alias) AS $alias";
            $params['field_' . $alias] = $field->id;
        }
        $fieldsql = implode(', ', $fieldsql);
        $sql = "SELECT r.*, c.fullname AS coursefullname, c.shortname AS courseshortname, u.email $namefields,
                       $fieldsql,
                       $staffsql
                $from
              ORDER BY r.timecreated DESC, r.id DESC";
        $records = $DB->get_records_sql($sql, $params, $limitfrom, $limitnum);
        return array_map([self::class, 'normalise'], $records);
    }

    /**
     * Number of requests matching the filters.
     *
     * @param array $filters
     * @return int
     */
    public static function count_requests(array $filters): int {
        global $DB;
        [$from, $params] = self::get_filter_sql($filters);
        return $DB->count_records_sql("SELECT COUNT(1) $from", $params);
    }

    /**
     * Number of requests per course and state (the "status" filter is ignored).
     *
     * @param array $filters
     * @return array courseid => (object) [courseid, coursefullname, courseshortname, counts => [status => n], total]
     */
    public static function get_counts_by_course(array $filters): array {
        global $DB;
        unset($filters['status']);
        [$from, $params] = self::get_filter_sql($filters);
        $sql = "SELECT r.courseid, c.fullname AS coursefullname, c.shortname AS courseshortname, r.status,
                       COUNT(1) AS total
                $from
              GROUP BY r.courseid, c.fullname, c.shortname, r.status
              ORDER BY c.fullname, r.courseid";
        $result = [];
        $rs = $DB->get_recordset_sql($sql, $params);
        foreach ($rs as $row) {
            if (!isset($result[$row->courseid])) {
                $result[$row->courseid] = (object) [
                    'courseid' => (int) $row->courseid,
                    'coursefullname' => $row->coursefullname,
                    'courseshortname' => $row->courseshortname,
                    'counts' => array_fill_keys(array_keys(self::STATUS_KEYS), 0),
                    'total' => 0,
                ];
            }
            $result[$row->courseid]->counts[(int) $row->status] = (int) $row->total;
            $result[$row->courseid]->total += (int) $row->total;
        }
        $rs->close();
        return $result;
    }

    /**
     * Courses with an instance of this enrolment method (for the course filter).
     *
     * @return array courseid => name
     */
    public static function get_courses_with_instances(): array {
        global $DB;
        $sql = "SELECT DISTINCT c.id, c.fullname
                  FROM {enrol} e
                  JOIN {course} c ON c.id = e.courseid
                 WHERE e.enrol = :enrol
              ORDER BY c.fullname";
        $courses = [];
        foreach ($DB->get_records_sql($sql, ['enrol' => 'slxdapproval']) as $c) {
            $courses[$c->id] = format_string($c->fullname, true, ['context' => context_course::instance($c->id)]);
        }
        return $courses;
    }

    /**
     * Deletes requests (and their audit trail) matching a condition on the requests table.
     *
     * @param string $select SQL condition on enrol_slxdapproval_req
     * @param array $params
     */
    public static function delete_requests_select(string $select, array $params): void {
        global $DB;
        $DB->delete_records_select(
            'enrol_slxdapproval_log',
            "requestid IN (SELECT id FROM {enrol_slxdapproval_req} WHERE $select)",
            $params
        );
        $DB->delete_records_select('enrol_slxdapproval_req', $select, $params);
    }

    /**
     * Removes a user as author of decisions (the audit trail is kept with "system" as author).
     *
     * @param int $userid
     * @param int|null $courseid limit to one course
     */
    public static function anonymise_actor(int $userid, ?int $courseid = null): void {
        global $DB;
        if ($courseid) {
            $DB->set_field_select(
                'enrol_slxdapproval_log',
                'userid',
                null,
                'userid = :userid AND requestid IN (SELECT id FROM {enrol_slxdapproval_req} WHERE courseid = :courseid)',
                ['userid' => $userid, 'courseid' => $courseid]
            );
            $DB->set_field('enrol_slxdapproval_req', 'decidedby', null, ['decidedby' => $userid, 'courseid' => $courseid]);
        } else {
            $DB->set_field('enrol_slxdapproval_log', 'userid', null, ['userid' => $userid]);
            $DB->set_field('enrol_slxdapproval_req', 'decidedby', null, ['decidedby' => $userid]);
        }
    }

    /**
     * Runs a callback with the hook callbacks disabled (used when deleting instances).
     *
     * @param callable $callback
     * @return mixed
     */
    public static function run_internal(callable $callback) {
        self::$internal = true;
        try {
            return $callback();
        } finally {
            self::$internal = false;
        }
    }
}
