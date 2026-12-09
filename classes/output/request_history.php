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

namespace enrol_slxdapproval\output;

use context_course;
use enrol_slxdapproval\request;
use moodle_url;
use renderer_base;
use stdClass;

/**
 * Summary of a request and the history of its state changes.
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class request_history implements \renderable, \templatable {
    /** @var stdClass Request record. */
    protected stdClass $request;

    /** @var stdClass Applicant. */
    protected stdClass $user;

    /** @var stdClass Course. */
    protected stdClass $course;

    /** @var moodle_url Page of the "Back" button. */
    protected moodle_url $backurl;

    /**
     * Constructor.
     *
     * @param stdClass $request request record
     * @param stdClass $user applicant
     * @param stdClass $course course of the request
     * @param moodle_url $backurl page of the "Back" button
     */
    public function __construct(stdClass $request, stdClass $user, stdClass $course, moodle_url $backurl) {
        $this->request = $request;
        $this->user = $user;
        $this->course = $course;
        $this->backurl = $backurl;
    }

    /**
     * Data for the template.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $format = get_string('strftimedatetimeshort', 'langconfig');
        $logs = [];
        foreach (request::get_history($this->request->id) as $log) {
            $logs[] = [
                'date' => userdate($log->timecreated, $format),
                'hasoldstatus' => $log->oldstatus !== null,
                'oldstatus' => $log->oldstatus === null ? null : (new status_badge($log->oldstatus))->export_for_template($output),
                'newstatus' => (new status_badge($log->newstatus))->export_for_template($output),
                'actor' => request::get_user_name($log->userid === null ? null : (int) $log->userid),
                'note' => $log->reason ?? '',
            ];
        }
        $back = new \single_button($this->backurl, get_string('back'), 'get');
        return [
            'fullname' => fullname($this->user, true),
            'email' => $this->user->email,
            'coursename' => format_string(
                $this->course->fullname,
                true,
                ['context' => context_course::instance($this->course->id)]
            ),
            'status' => (new status_badge($this->request->status))->export_for_template($output),
            'timecreated' => userdate($this->request->timecreated),
            'comment' => $this->request->comment ?? '',
            'logs' => $logs,
            'backbutton' => $back->export_for_template($output),
        ];
    }
}
