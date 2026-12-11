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

/**
 * Table of the requests list, with the bulk decision form when the user can decide them.
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class requests_table implements \renderable, \templatable {
    /** @var array Request rows from request::get_requests(). */
    protected array $requests;

    /** @var bool The user can decide the requests (checkboxes and bulk form). */
    protected bool $canmanage;

    /** @var bool Site mode: shows the course column. */
    protected bool $sitemode;

    /** @var moodle_url Target of the bulk form. */
    protected moodle_url $action;

    /** @var string HTML of the paging bar. */
    protected string $pagingbar;

    /**
     * Constructor.
     *
     * @param array $requests request rows from request::get_requests()
     * @param bool $canmanage the user can decide the requests
     * @param bool $sitemode site mode (all courses)
     * @param moodle_url $action target of the bulk form
     * @param string $pagingbar HTML of the paging bar (rendered by the core)
     */
    public function __construct(array $requests, bool $canmanage, bool $sitemode, moodle_url $action, string $pagingbar = '') {
        $this->requests = $requests;
        $this->canmanage = $canmanage;
        $this->sitemode = $sitemode;
        $this->action = $action;
        $this->pagingbar = $pagingbar;
    }

    /**
     * Data for the template.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $format = get_string('strftimedatetimeshort', 'langconfig');
        $rows = [];
        foreach ($this->requests as $r) {
            $decided = !empty($r->timedecided);
            $rows[] = [
                'id' => (int) $r->id,
                'fullname' => fullname($r, true),
                'email' => $r->email,
                'nationalid' => $r->nationalid ?? '',
                'accesstype' => $r->accesstype ?? '',
                'staff' => !empty($r->staff),
                'courseurl' => (new moodle_url('/enrol/slxdapproval/manage.php', ['courseid' => $r->courseid]))->out(false),
                'coursename' => format_string($r->coursefullname, true, ['context' => context_course::instance($r->courseid)]),
                'timecreated' => userdate($r->timecreated, $format),
                'comment' => $r->comment ? shorten_text($r->comment, 120) : '',
                'status' => (new status_badge($r->status))->export_for_template($output),
                'decided' => $decided,
                'decidedby' => $decided ? request::get_user_name((int) $r->decidedby) : '',
                'timedecided' => $decided ? userdate($r->timedecided, $format) : '',
                'reason' => $decided && $r->reason ? shorten_text($r->reason, 120) : '',
                'historyurl' => (new moodle_url('/enrol/slxdapproval/history.php', ['id' => $r->id]))->out(false),
            ];
        }
        // The profile field columns are shown only when the field is configured, under the field's own name.
        $fieldnames = [];
        foreach (['idfield' => 'nationalidfield', 'accessfield' => 'accesstypefield'] as $key => $setting) {
            $field = request::get_profile_field($setting);
            $fieldnames[$key] = $field ? format_string($field->name, true, ['context' => \context_system::instance()]) : '';
        }
        $actions = [];
        foreach (request::get_action_names() as $value => $name) {
            $actions[] = ['value' => $value, 'name' => $name];
        }
        return [
            'canmanage' => $this->canmanage,
            'sitemode' => $this->sitemode,
            // The staff column is only shown when a staff cohort is configured.
            'showstaff' => request::get_staff_cohort() !== '',
            'idfield' => $fieldnames['idfield'],
            'accessfield' => $fieldnames['accessfield'],
            'action' => $this->action->out(false),
            'sesskey' => sesskey(),
            'rows' => $rows,
            'actions' => $actions,
            'pagingbar' => $this->pagingbar,
        ];
    }
}
