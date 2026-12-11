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

namespace enrol_slxdapproval\local;

use context_course;
use context_system;
use enrol_slxdapproval\request;
use moodle_url;
use stdClass;

/**
 * Helpers shared by the management pages (requests list, history and report).
 *
 * The pages work in two modes:
 *  - course mode (courseid given, site = 0): needs enrol/slxdapproval:viewrequests in the course;
 *  - site mode: needs enrol/slxdapproval:viewrequests in the system context (site-wide validator).
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class page_helper {
    /**
     * Checks access and sets up $PAGE.
     *
     * @param moodle_url $url page url
     * @param int $courseid course of the course mode (0 for the site mode)
     * @param bool $sitemode
     * @param string $title page title
     * @return \context the context in which the capabilities are checked
     */
    public static function setup(moodle_url $url, int $courseid, bool $sitemode, string $title): \context {
        global $PAGE, $DB;

        require_login(null, false);
        if ($sitemode || !$courseid) {
            $context = context_system::instance();
            require_capability('enrol/slxdapproval:viewrequests', $context);
            $PAGE->set_context($context);
            $PAGE->set_pagelayout('report');
            $PAGE->set_heading(format_string(get_site()->fullname));
        } else {
            $course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
            $context = context_course::instance($course->id);
            require_capability('enrol/slxdapproval:viewrequests', $context);
            if (can_access_course($course)) {
                $PAGE->set_course($course);
                $PAGE->set_pagelayout('report');
            } else {
                // Validators do not need to be enrolled in the course.
                $PAGE->set_context($context);
                $PAGE->set_pagelayout('report');
            }
            $PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));
        }
        $PAGE->set_url($url);
        $PAGE->set_title($title);
        return $context;
    }

    /**
     * Reads the list filters from the request parameters.
     *
     * @return array
     */
    public static function get_filters_from_params(): array {
        return [
            'courseid' => optional_param('courseid', 0, PARAM_INT),
            'status' => optional_param('status', -1, PARAM_INT),
            'datefrom' => optional_param('datefrom', 0, PARAM_INT),
            'dateto' => optional_param('dateto', 0, PARAM_INT),
            'search' => optional_param('search', '', PARAM_TEXT),
        ];
    }

    /**
     * Converts the submitted filter form data into URL parameters.
     *
     * @param stdClass $data
     * @return array
     */
    public static function get_params_from_form(stdClass $data): array {
        $params = [
            'courseid' => (int) ($data->courseid ?? 0),
            'status' => isset($data->status) ? (int) $data->status : -1,
            'datefrom' => (int) ($data->datefrom ?? 0),
            // The "to" date is inclusive: filter until the end of that day.
            'dateto' => !empty($data->dateto) ? (int) $data->dateto + DAYSECS : 0,
            'search' => trim($data->search ?? ''),
        ];
        return self::filters_to_params($params);
    }

    /**
     * URL parameters of the active filters (keeps the state 0 = pending, drops -1 = all and empty values).
     *
     * @param array $filters
     * @return array
     */
    public static function filters_to_params(array $filters): array {
        $params = [];
        foreach ($filters as $key => $value) {
            if ($key === 'status') {
                if ((int) $value >= 0) {
                    $params['status'] = (int) $value;
                }
            } else if (!empty($value)) {
                $params[$key] = $value;
            }
        }
        return $params;
    }

    /**
     * Data for the filter form from the filters (inverse of get_params_from_form()).
     *
     * @param array $filters
     * @return array
     */
    public static function get_form_data(array $filters): array {
        $data = $filters;
        if (!empty($data['dateto'])) {
            $data['dateto'] -= DAYSECS;
        }
        return $data;
    }

    /**
     * Row of a request for the exports.
     *
     * @param stdClass $r request row from request::get_requests()
     * @return array
     */
    public static function export_row(stdClass $r): array {
        $row = [
            'id' => $r->id,
            'course' => format_string($r->coursefullname, true, ['context' => context_course::instance($r->courseid)]),
            'courseshortname' => $r->courseshortname,
            'fullname' => fullname($r, true),
            'email' => $r->email,
            'nationalid' => $r->nationalid ?? '',
            'accesstype' => $r->accesstype ?? '',
            'staff' => $r->staff ? get_string('yes') : get_string('no'),
            'status' => request::get_status_name($r->status),
            'timecreated' => userdate($r->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
            'applicantcomment' => $r->comment ?? '',
            'decidedby' => $r->timedecided ? request::get_user_name($r->decidedby === null ? null : (int) $r->decidedby) : '',
            'timedecided' => $r->timedecided ? userdate($r->timedecided, get_string('strftimedatetimeshort', 'langconfig')) : '',
            'reason' => $r->reason ?? '',
        ];
        return array_intersect_key($row, self::export_columns());
    }

    /**
     * Column headers of the exports.
     *
     * @return array
     */
    public static function export_columns(): array {
        $columns = [];
        foreach (
            ['id', 'course', 'courseshortname', 'fullname', 'email', 'nationalid', 'accesstype', 'staff', 'status',
                'timecreated', 'applicantcomment', 'decidedby', 'timedecided', 'reason'] as $column
        ) {
            // The staff column is only exported when a staff cohort is configured.
            if ($column === 'staff' && request::get_staff_cohort() === '') {
                continue;
            }
            // The profile field columns, only when the field is configured, under the field's own name.
            if ($column === 'nationalid' || $column === 'accesstype') {
                $field = request::get_profile_field($column . 'field');
                if ($field) {
                    $columns[$column] = format_string($field->name, true, ['context' => \context_system::instance()]);
                }
                continue;
            }
            $columns[$column] = get_string('col_' . $column, 'enrol_slxdapproval');
        }
        return $columns;
    }
}
