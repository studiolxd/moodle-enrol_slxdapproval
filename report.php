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
 * Report of the enrolment requests: number of requests per course and state, exportable.
 *
 * Course mode: report.php?courseid=X. Site mode: report.php.
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Load Moodle config. __DIR__ resolves symlinks, so the standard
// '../../config.php' breaks when this plugin dir is symlinked into
// Moodle for development. Resolve config.php via the web document root
// (the Moodle web root in both the legacy and 5.x `public/` layouts);
// fall back to the relative path for CLI / non-symlinked installs.
require(
    (!empty($_SERVER['DOCUMENT_ROOT'])
        && is_file(rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/config.php'))
        ? rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/config.php'
        : __DIR__ . '/../../config.php'
);

require_login(null, false);

use enrol_slxdapproval\local\page_helper;
use enrol_slxdapproval\output\counts_report;
use enrol_slxdapproval\output\page_links;
use enrol_slxdapproval\request;

$filters = page_helper::get_filters_from_params();
unset($filters['status']);
$sitemode = optional_param('site', 0, PARAM_BOOL) || empty($filters['courseid']);
$download = optional_param('download', '', PARAM_ALPHA);

$urlparams = page_helper::filters_to_params($filters) + ($sitemode && $filters['courseid'] ? ['site' => 1] : []);
$baseurl = new moodle_url('/enrol/slxdapproval/report.php', $urlparams);
page_helper::setup($baseurl, (int) $filters['courseid'], $sitemode, get_string('report', 'enrol_slxdapproval'));

$courses = $sitemode ? request::get_courses_with_instances() : null;
$formurl = new moodle_url('/enrol/slxdapproval/report.php', $sitemode ? ['site' => 1] : ['courseid' => $filters['courseid']]);
$filterform = new \enrol_slxdapproval\form\filter_form($formurl, ['courses' => $courses, 'showstatus' => false]);
if ($filterform->is_cancelled()) {
    redirect(new moodle_url('/enrol/slxdapproval/report.php', $sitemode ? [] : ['courseid' => $filters['courseid']]));
}
if ($data = $filterform->get_data()) {
    $params = page_helper::get_params_from_form($data);
    unset($params['status']);
    if ($sitemode) {
        $params['site'] = 1;
    } else {
        $params['courseid'] = $filters['courseid'];
    }
    redirect(new moodle_url('/enrol/slxdapproval/report.php', $params));
}

$statuses = request::get_statuses();
$rows = request::get_counts_by_course($filters);
$totals = array_fill_keys(array_keys($statuses), 0);
foreach ($rows as $row) {
    foreach ($row->counts as $status => $n) {
        $totals[$status] += $n;
    }
}

if ($download !== '') {
    $columns = ['course' => get_string('course'), 'courseshortname' => get_string('col_courseshortname', 'enrol_slxdapproval')]
        + $statuses + ['total' => get_string('total')];
    $exportrows = [];
    foreach ($rows as $row) {
        $exportrows[] = ['course' => format_string(
            $row->coursefullname,
            true,
            ['context' => context_course::instance($row->courseid)]
        ), 'courseshortname' => $row->courseshortname]
            + $row->counts + ['total' => $row->total];
    }
    $exportrows[] = ['course' => get_string('total'), 'courseshortname' => ''] + $totals + ['total' => array_sum($totals)];
    $filename = clean_filename(get_string('reportfilename', 'enrol_slxdapproval') . '_' . date('Ymd_His'));
    \core\dataformat::download_data($filename, $download, $columns, $exportrows);
    die();
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('report', 'enrol_slxdapproval') . ($sitemode ? ' · ' .
    get_string('allcoursesheading', 'enrol_slxdapproval') : ''));
echo $OUTPUT->render(new page_links(
    [[new moodle_url('/enrol/slxdapproval/manage.php', $sitemode ? [] : ['courseid' => $filters['courseid']]),
        get_string('managerequests', 'enrol_slxdapproval')]],
    get_string('report_desc', 'enrol_slxdapproval')
));

$filterform->set_data(page_helper::get_form_data($filters));
$filterform->display();

if (!$rows) {
    echo $OUTPUT->notification(get_string('norequests', 'enrol_slxdapproval'), 'info', false);
    echo $OUTPUT->footer();
    die();
}

echo $OUTPUT->download_dataformat_selector(
    get_string('downloadreport', 'enrol_slxdapproval'),
    '/enrol/slxdapproval/report.php',
    'download',
    $urlparams
);

echo $OUTPUT->render(new counts_report($rows, $filters, $sitemode));

echo $OUTPUT->footer();
