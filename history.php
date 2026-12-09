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
 * Audit trail of one enrolment request.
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

use enrol_slxdapproval\local\page_helper;
use enrol_slxdapproval\output\request_history;
use enrol_slxdapproval\request;

$id = required_param('id', PARAM_INT);
require_login(null, false);
$request = request::get_request_by_id($id);
$coursecontext = context_course::instance($request->courseid);
// Users with the capability at system level (site-wide validator) use the site mode.
$sitemode = has_capability('enrol/slxdapproval:viewrequests', context_system::instance());

page_helper::setup(
    new moodle_url('/enrol/slxdapproval/history.php', ['id' => $id]),
    (int) $request->courseid,
    $sitemode,
    get_string('history', 'enrol_slxdapproval')
);
require_capability('enrol/slxdapproval:viewrequests', $coursecontext);

$user = core_user::get_user($request->userid, '*', MUST_EXIST);
$course = get_course($request->courseid);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('historyof', 'enrol_slxdapproval', (object) [
    'user' => fullname($user, true),
    'course' => format_string($course->fullname, true, ['context' => $coursecontext]),
]));

$backurl = new moodle_url('/enrol/slxdapproval/manage.php', $sitemode ? [] : ['courseid' => $request->courseid]);
echo $OUTPUT->render(new request_history($request, $user, $course, $backurl));
echo $OUTPUT->footer();
