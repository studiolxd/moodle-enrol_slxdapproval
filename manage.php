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
 * Enrolment requests: list with filters, applicant data, bulk decisions and export.
 *
 * Course mode: manage.php?courseid=X. Site mode (all courses): manage.php or manage.php?site=1&courseid=X.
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
use enrol_slxdapproval\output\page_links;
use enrol_slxdapproval\output\requests_table;
use enrol_slxdapproval\output\status_summary;
use enrol_slxdapproval\request;

$filters = page_helper::get_filters_from_params();
$sitemode = optional_param('site', 0, PARAM_BOOL) || empty($filters['courseid']);
$page = optional_param('page', 0, PARAM_INT);
$perpage = min(max(optional_param('perpage', 50, PARAM_INT), 1), 500);
$download = optional_param('download', '', PARAM_ALPHA);

$urlparams = page_helper::filters_to_params($filters) + ($sitemode && $filters['courseid'] ? ['site' => 1] : []);
$baseurl = new moodle_url('/enrol/slxdapproval/manage.php', $urlparams);
$context = page_helper::setup(
    new moodle_url($baseurl, ['page' => $page]),
    (int) $filters['courseid'],
    $sitemode,
    get_string('managerequests', 'enrol_slxdapproval')
);

// Filter form: on submit, redirect to a clean GET url.
$courses = $sitemode ? request::get_courses_with_instances() : null;
$filterform = new \enrol_slxdapproval\form\filter_form(new moodle_url(
    '/enrol/slxdapproval/manage.php',
    $sitemode ? ['site' => 1] : ['courseid' => $filters['courseid']]
), ['courses' => $courses]);
if ($filterform->is_cancelled()) {
    redirect(new moodle_url('/enrol/slxdapproval/manage.php', $sitemode ? [] : ['courseid' => $filters['courseid']]));
}
if ($data = $filterform->get_data()) {
    $params = page_helper::get_params_from_form($data);
    if ($sitemode) {
        $params['site'] = 1;
    } else {
        $params['courseid'] = $filters['courseid'];
    }
    redirect(new moodle_url('/enrol/slxdapproval/manage.php', $params));
}

// Export of the list.
if ($download !== '') {
    $rows = request::get_requests($filters);
    $filename = clean_filename(get_string('exportfilename', 'enrol_slxdapproval') . '_' .
        ($filters['courseid'] ? $filters['courseid'] . '_' : '') . date('Ymd_His'));
    \core\dataformat::download_data(
        $filename,
        $download,
        page_helper::export_columns(),
        $rows,
        fn($r) => page_helper::export_row($r)
    );
    die();
}

// Bulk decisions.
$action = optional_param('bulkaction', '', PARAM_ALPHA);
if ($action !== '') {
    require_sesskey();
    $ids = optional_param_array('requestids', [], PARAM_INT);
    $reason = optional_param('reason', '', PARAM_TEXT);
    $ok = 0;
    $errors = [];
    if (!$ids) {
        \core\notification::warning(get_string('noselection', 'enrol_slxdapproval'));
    } else if ($action === request::ACTION_DENY && trim($reason) === '') {
        \core\notification::error(get_string('reasonrequired', 'enrol_slxdapproval'));
    } else {
        foreach ($ids as $id) {
            $request = $DB->get_record('enrol_slxdapproval_req', ['id' => $id]);
            if (!$request || (!$sitemode && $request->courseid != $filters['courseid'])) {
                continue;
            }
            $requestcontext = context_course::instance($request->courseid);
            if (!has_capability('enrol/slxdapproval:manage', $requestcontext)) {
                $errors[] = get_string('nopermissiontomanage', 'enrol_slxdapproval');
                continue;
            }
            try {
                request::apply_action($request, $action, $reason);
                $ok++;
            } catch (moodle_exception $e) {
                $user = core_user::get_user($request->userid);
                $errors[] = ($user ? fullname($user) . ': ' : '') . $e->getMessage();
            }
        }
        if ($ok) {
            \core\notification::success(get_string('bulkdone', 'enrol_slxdapproval', $ok));
        }
        foreach (array_unique($errors) as $error) {
            \core\notification::error($error);
        }
    }
    redirect($PAGE->url);
}

$canmanage = has_capability('enrol/slxdapproval:manage', $context);
$total = request::count_requests($filters);
$requests = request::get_requests($filters, $page * $perpage, $perpage);

// Counts per state (ignoring the state filter), with links.
$counts = array_fill_keys(array_keys(request::get_statuses()), 0);
foreach (request::get_counts_by_course($filters) as $row) {
    foreach ($row->counts as $status => $n) {
        $counts[$status] += $n;
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('managerequests', 'enrol_slxdapproval') . ($sitemode ? ' · ' .
    get_string('allcoursesheading', 'enrol_slxdapproval') : ''));

$reporturl = new moodle_url('/enrol/slxdapproval/report.php', $sitemode ? [] : ['courseid' => $filters['courseid']]);
$links = [[$reporturl, get_string('report', 'enrol_slxdapproval')]];
if (!$sitemode && has_capability('enrol/slxdapproval:viewrequests', context_system::instance())) {
    $links[] = [new moodle_url('/enrol/slxdapproval/manage.php'), get_string('allcoursesheading', 'enrol_slxdapproval')];
}
echo $OUTPUT->render(new page_links($links));

// State summary.
echo $OUTPUT->render(new status_summary($counts, (int) $filters['status'], $urlparams));

$filterform->set_data(page_helper::get_form_data($filters));
$filterform->display();

if (!$requests) {
    echo $OUTPUT->notification(get_string('norequests', 'enrol_slxdapproval'), 'info', false);
    echo $OUTPUT->footer();
    die();
}

echo $OUTPUT->download_dataformat_selector(
    get_string('downloadlist', 'enrol_slxdapproval'),
    '/enrol/slxdapproval/manage.php',
    'download',
    $urlparams
);

echo $OUTPUT->render(new requests_table(
    $requests,
    $canmanage,
    $sitemode,
    $PAGE->url,
    $OUTPUT->paging_bar($total, $page, $perpage, $baseurl)
));

echo $OUTPUT->footer();
