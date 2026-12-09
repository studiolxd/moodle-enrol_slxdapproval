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

namespace enrol_slxdapproval\privacy;

use context;
use context_course;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use enrol_slxdapproval\request;

/**
 * Privacy provider for enrol_slxdapproval.
 *
 * Stores the enrolment requests of the applicants (with their comment, the state and the reason of the
 * decision) and the audit trail. The validators appear as authors of decisions: their data is exported
 * and, on deletion, their id is replaced by 0 so the audit trail of the applicant is kept.
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describes the stored personal data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('enrol_slxdapproval_req', [
            'userid' => 'privacy:metadata:req:userid',
            'courseid' => 'privacy:metadata:req:courseid',
            'status' => 'privacy:metadata:req:status',
            'comment' => 'privacy:metadata:req:comment',
            'reason' => 'privacy:metadata:req:reason',
            'decidedby' => 'privacy:metadata:req:decidedby',
            'timedecided' => 'privacy:metadata:req:timedecided',
            'timecreated' => 'privacy:metadata:req:timecreated',
            'timemodified' => 'privacy:metadata:req:timemodified',
        ], 'privacy:metadata:req');
        $collection->add_database_table('enrol_slxdapproval_log', [
            'requestid' => 'privacy:metadata:log:requestid',
            'oldstatus' => 'privacy:metadata:log:oldstatus',
            'newstatus' => 'privacy:metadata:log:newstatus',
            'userid' => 'privacy:metadata:log:userid',
            'reason' => 'privacy:metadata:log:reason',
            'timecreated' => 'privacy:metadata:log:timecreated',
        ], 'privacy:metadata:log');
        $collection->add_subsystem_link('core_message', [], 'privacy:metadata:core_message');
        return $collection;
    }

    /**
     * Contexts (courses) where the user has requests or took decisions.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                 WHERE ctx.contextlevel = :contextlevel
                   AND ctx.instanceid IN (
                        SELECT r.courseid
                          FROM {enrol_slxdapproval_req} r
                         WHERE r.userid = :userid1 OR r.decidedby = :userid2
                            OR EXISTS (SELECT 1 FROM {enrol_slxdapproval_log} l
                                        WHERE l.requestid = r.id AND l.userid = :userid3))";
        $contextlist->add_from_sql($sql, [
            'contextlevel' => CONTEXT_COURSE,
            'userid1' => $userid,
            'userid2' => $userid,
            'userid3' => $userid,
        ]);
        return $contextlist;
    }

    /**
     * Users with data in a course context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof context_course) {
            return;
        }
        $params = ['courseid' => $context->instanceid];
        $userlist->add_from_sql('userid', "SELECT userid FROM {enrol_slxdapproval_req} WHERE courseid = :courseid", $params);
        $userlist->add_from_sql('decidedby', "SELECT decidedby FROM {enrol_slxdapproval_req}
                                               WHERE courseid = :courseid AND decidedby IS NOT NULL", $params);
        $userlist->add_from_sql('userid', "SELECT l.userid
                                            FROM {enrol_slxdapproval_log} l
                                            JOIN {enrol_slxdapproval_req} r ON r.id = l.requestid
                                           WHERE r.courseid = :courseid AND l.userid IS NOT NULL", $params);
    }

    /**
     * Exports the requests of the user, their history and the decisions the user took.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof context_course) {
                continue;
            }
            $courseid = $context->instanceid;

            // Own requests with their history.
            $requests = [];
            foreach ($DB->get_records('enrol_slxdapproval_req', ['courseid' => $courseid, 'userid' => $userid]) as $r) {
                $history = [];
                foreach (request::get_history($r->id) as $log) {
                    $history[] = [
                        'oldstatus' => request::get_status_name($log->oldstatus),
                        'newstatus' => request::get_status_name($log->newstatus),
                        'byyou' => transform::yesno($log->userid == $userid),
                        'reason' => $log->reason,
                        'time' => transform::datetime($log->timecreated),
                    ];
                }
                $requests[] = [
                    'status' => request::get_status_name($r->status),
                    'comment' => $r->comment,
                    'reason' => $r->reason,
                    'timecreated' => transform::datetime($r->timecreated),
                    'timedecided' => $r->timedecided ? transform::datetime($r->timedecided) : '',
                    'history' => $history,
                ];
            }
            if ($requests) {
                writer::with_context($context)->export_data(
                    [get_string('privacy:path:requests', 'enrol_slxdapproval')],
                    (object) ['requests' => $requests]
                );
            }

            // Decisions taken by the user on requests of other users.
            $sql = "SELECT l.*
                      FROM {enrol_slxdapproval_log} l
                      JOIN {enrol_slxdapproval_req} r ON r.id = l.requestid
                     WHERE r.courseid = :courseid AND l.userid = :actorid AND r.userid <> :userid
                  ORDER BY l.timecreated, l.id";
            $decisions = [];
            foreach ($DB->get_records_sql($sql, ['courseid' => $courseid, 'actorid' => $userid, 'userid' => $userid]) as $log) {
                $decisions[] = [
                    'requestid' => $log->requestid,
                    'oldstatus' => request::get_status_name($log->oldstatus),
                    'newstatus' => request::get_status_name($log->newstatus),
                    'reason' => $log->reason,
                    'time' => transform::datetime($log->timecreated),
                ];
            }
            if ($decisions) {
                writer::with_context($context)->export_data(
                    [get_string('privacy:path:decisions', 'enrol_slxdapproval')],
                    (object) ['decisions' => $decisions]
                );
            }
        }
    }

    /**
     * Deletes all the data of a course context.
     *
     * @param context $context
     */
    public static function delete_data_for_all_users_in_context(context $context) {
        if (!$context instanceof context_course) {
            return;
        }
        request::delete_requests_select('courseid = :courseid', ['courseid' => $context->instanceid]);
    }

    /**
     * Deletes the data of one user in the given contexts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof context_course) {
                self::delete_users_in_course($context->instanceid, [$userid]);
            }
        }
    }

    /**
     * Deletes the data of several users in one context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        $context = $userlist->get_context();
        if ($context instanceof context_course && $userlist->get_userids()) {
            self::delete_users_in_course($context->instanceid, $userlist->get_userids());
        }
    }

    /**
     * Deletes the requests of the users and anonymises the decisions they took, in one course.
     *
     * @param int $courseid
     * @param array $userids
     */
    protected static function delete_users_in_course(int $courseid, array $userids): void {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['courseid'] = $courseid;
        request::delete_requests_select("courseid = :courseid AND userid $insql", $params);
        foreach ($userids as $userid) {
            request::anonymise_actor((int) $userid, $courseid);
        }
    }
}
