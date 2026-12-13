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
 * Creates or updates the system role of the enrolment validators (by default "validator").
 *
 * The role can only view and decide enrolment requests of every course (site-wide), nothing else.
 * The script is idempotent: running it again resets the role permissions to the expected set.
 * The name and description are only used when the role is created; an existing role keeps its own.
 *
 * Usage:
 *   php enrol/slxdapproval/cli/setup_role.php [--shortname=S] [--name=N] [--description=D] [--enable] [--assign=username]
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

// Load Moodle config. __DIR__ resolves symlinks, so the standard
// '../../../config.php' breaks when this plugin dir is symlinked into
// Moodle for development. Go up from the script path as it was invoked
// (a relative one from the logical working directory, $PWD, which keeps
// the symlinks); fall back to the relative path for non-symlinked installs.
require((static function (): string {
    $path = $_SERVER['SCRIPT_FILENAME'];
    if ($path[0] !== '/' && getenv('PWD') && realpath(getenv('PWD')) === getcwd()) {
        $path = getenv('PWD') . '/' . $path;
    }
    $dirs = [];
    foreach (explode('/', $path) as $part) {
        if ($part === '..') {
            array_pop($dirs);
        } else if ($part !== '.' && $part !== '') {
            $dirs[] = $part;
        }
    }
    $config = ($path[0] === '/' ? '/' : '') . implode('/', array_slice($dirs, 0, -4)) . '/config.php';
    return is_file($config) ? $config : __DIR__ . '/../../../config.php';
})());
require_once($CFG->libdir . '/clilib.php');

[$options, $unrecognized] = cli_get_params(
    ['help' => false, 'enable' => false, 'assign' => '', 'shortname' => 'validator', 'name' => '', 'description' => ''],
    ['h' => 'help', 'e' => 'enable', 'a' => 'assign']
);
if ($unrecognized) {
    cli_error(get_string('cliunknowoption', 'admin', implode("\n  ", $unrecognized)));
}
if ($options['help']) {
    cli_writeln(get_string('cli_help', 'enrol_slxdapproval'));
    exit(0);
}

$shortname = clean_param(trim($options['shortname']), PARAM_ALPHANUMEXT);
if ($shortname === '') {
    cli_error(get_string('cli_invalidshortname', 'enrol_slxdapproval'));
}
$name = trim($options['name']) !== '' ? trim($options['name']) : get_string('validatorrole', 'enrol_slxdapproval');
$description = trim($options['description']) !== '' ? trim($options['description'])
    : get_string('validatorrole_desc', 'enrol_slxdapproval');
/** @var string[] The only capabilities of the role. */
const CAPABILITIES = [
    'enrol/slxdapproval:viewrequests',
    'enrol/slxdapproval:manage',
];

$systemcontext = context_system::instance();
\core\session\manager::set_user(get_admin());

$role = $DB->get_record('role', ['shortname' => $shortname]);
if ($role) {
    cli_writeln(get_string('cli_roleexists', 'enrol_slxdapproval', (object) ['shortname' => $shortname, 'id' => $role->id]));
    $roleid = (int) $role->id;
} else {
    $roleid = create_role($name, $shortname, $description);
    cli_writeln(get_string('cli_rolecreated', 'enrol_slxdapproval', (object) ['shortname' => $shortname, 'id' => $roleid]));
}

// Only assignable in the system context.
set_role_contextlevels($roleid, [CONTEXT_SYSTEM]);

// Remove any other permission so the role has exactly the expected ones.
foreach ($DB->get_records('role_capabilities', ['roleid' => $roleid, 'contextid' => $systemcontext->id]) as $rc) {
    if (!in_array($rc->capability, CAPABILITIES)) {
        unassign_capability($rc->capability, $roleid, $systemcontext->id);
        cli_writeln(get_string('cli_capremoved', 'enrol_slxdapproval', $rc->capability));
    }
}
foreach (CAPABILITIES as $capability) {
    assign_capability($capability, CAP_ALLOW, $roleid, $systemcontext->id, true);
}
$systemcontext->mark_dirty();

if ($options['enable']) {
    if (!enrol_is_enabled('slxdapproval')) {
        \core\plugininfo\enrol::enable_plugin('slxdapproval', 1);
        cli_writeln(get_string('cli_enabled', 'enrol_slxdapproval'));
    } else {
        cli_writeln(get_string('cli_alreadyenabled', 'enrol_slxdapproval'));
    }
}

if ($options['assign'] !== '') {
    $user = $DB->get_record('user', ['username' => core_text::strtolower($options['assign']), 'deleted' => 0,
        'mnethostid' => $CFG->mnet_localhost_id]);
    if (!$user) {
        cli_error(get_string('cli_usernotfound', 'enrol_slxdapproval', $options['assign']));
    }
    role_assign($roleid, $user->id, $systemcontext->id);
    cli_writeln(get_string('cli_roleassigned', 'enrol_slxdapproval', $user->username));
}

cli_writeln('');
cli_writeln(get_string('cli_permissions', 'enrol_slxdapproval', $shortname));
foreach ($DB->get_records('role_capabilities', ['roleid' => $roleid, 'contextid' => $systemcontext->id], 'capability') as $rc) {
    $permission = $rc->permission == CAP_ALLOW ? get_string('allow', 'core_role') : $rc->permission;
    cli_writeln(sprintf('  %-40s %s', $rc->capability, $permission));
}
cli_writeln(get_string('cli_contextlevels', 'enrol_slxdapproval', implode(', ', array_map(
    fn($l) => context_helper::get_level_name($l),
    get_role_contextlevels($roleid)
))));
cli_writeln(get_string('cli_usercount', 'enrol_slxdapproval', $DB->count_records('role_assignments', ['roleid' => $roleid])));
cli_writeln('');
cli_writeln(get_string('cli_mfarecommended', 'enrol_slxdapproval'));
