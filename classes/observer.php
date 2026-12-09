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

/**
 * Event observers for enrol_slxdapproval.
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * A user was deleted: delete their requests and anonymise the decisions they took.
     *
     * @param \core\event\user_deleted $event
     */
    public static function user_deleted(\core\event\user_deleted $event): void {
        // Data minimisation: the requests of a deleted user and their history are removed, not kept as "cancelled".
        request::delete_requests_select('userid = :userid', ['userid' => $event->objectid]);
        // Decisions taken by the user stay in the history of other applicants, with "system" as author.
        request::anonymise_actor((int) $event->objectid);
    }

    /**
     * A course was deleted: delete the requests left behind.
     *
     * @param \core\event\course_deleted $event
     */
    public static function course_deleted(\core\event\course_deleted $event): void {
        request::delete_requests_select('courseid = :courseid', ['courseid' => $event->objectid]);
    }
}
