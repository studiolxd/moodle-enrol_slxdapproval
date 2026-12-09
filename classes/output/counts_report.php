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
use enrol_slxdapproval\local\page_helper;
use enrol_slxdapproval\request;
use moodle_url;
use renderer_base;

/**
 * Table of the report: number of requests by course and state, each figure linked to the filtered list.
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class counts_report implements \renderable, \templatable {
    /** @var array Rows from request::get_counts_by_course(). */
    protected array $rows;

    /** @var array Active filters. */
    protected array $filters;

    /** @var bool Site mode. */
    protected bool $sitemode;

    /**
     * Constructor.
     *
     * @param array $rows rows from request::get_counts_by_course()
     * @param array $filters active filters (datefrom, dateto, search)
     * @param bool $sitemode site mode (all courses)
     */
    public function __construct(array $rows, array $filters, bool $sitemode) {
        $this->rows = $rows;
        $this->filters = $filters;
        $this->sitemode = $sitemode;
    }

    /**
     * Figure with the link to the requests list filtered by course and state (no link for 0).
     *
     * @param int $courseid
     * @param int $status state (-1 = all)
     * @param int $n number of requests
     * @return array
     */
    protected function figure(int $courseid, int $status, int $n): array {
        $url = null;
        if ($n) {
            $params = page_helper::filters_to_params(['courseid' => $courseid, 'status' => $status,
                'datefrom' => $this->filters['datefrom'] ?? 0, 'dateto' => $this->filters['dateto'] ?? 0,
                'search' => $this->filters['search'] ?? '', 'site' => (int) $this->sitemode]);
            $url = (new moodle_url('/enrol/slxdapproval/manage.php', $params))->out(false);
        }
        return ['n' => $n, 'url' => $url];
    }

    /**
     * Data for the template.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $statuses = request::get_statuses();
        $totals = array_fill_keys(array_keys($statuses), 0);
        $rows = [];
        foreach ($this->rows as $row) {
            $figures = [];
            foreach ($row->counts as $status => $n) {
                $totals[$status] += $n;
                $figures[] = $this->figure((int) $row->courseid, (int) $status, (int) $n);
            }
            $rows[] = [
                'coursename' => format_string(
                    $row->coursefullname,
                    true,
                    ['context' => context_course::instance($row->courseid)]
                ),
                'figures' => $figures,
                'total' => $this->figure((int) $row->courseid, -1, (int) $row->total),
            ];
        }
        return [
            'statuses' => array_map(fn($name) => ['name' => $name], array_values($statuses)),
            'rows' => $rows,
            'totals' => array_map(fn($n) => ['n' => $n], array_values($totals)),
            'total' => array_sum($totals),
        ];
    }
}
