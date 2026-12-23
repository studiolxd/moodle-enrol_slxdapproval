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
 * Backup of the enrolment requests of enrol_slxdapproval.
 *
 * @package    enrol_slxdapproval
 * @category   backup
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Adds the requests of each enrolment instance, and their history, to course backups that include users.
 *
 * @package    enrol_slxdapproval
 * @category   backup
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_enrol_slxdapproval_plugin extends backup_enrol_plugin {
    /**
     * Defines the requests and their history under the enrolment instance.
     *
     * @return backup_plugin_element
     */
    protected function define_enrol_plugin_structure() {
        $plugin = $this->get_plugin_element();
        $wrapper = new backup_nested_element($this->get_recommended_name());
        $plugin->add_child($wrapper);

        // Requests are user data: only in backups that include users.
        if (!$this->get_setting_value('users')) {
            return $plugin;
        }

        $requests = new backup_nested_element('requests');
        $request = new backup_nested_element('request', ['id'], [
            'userid', 'status', 'comment', 'reason', 'decidedby', 'timedecided', 'timecreated', 'timemodified',
        ]);
        $logs = new backup_nested_element('logs');
        $log = new backup_nested_element('log', ['id'], [
            'oldstatus', 'newstatus', 'userid', 'reason', 'timecreated',
        ]);

        $wrapper->add_child($requests);
        $requests->add_child($request);
        $request->add_child($logs);
        $logs->add_child($log);

        $request->set_source_table('enrol_slxdapproval_req', ['enrolid' => backup::VAR_PARENTID], 'id ASC');
        $log->set_source_table('enrol_slxdapproval_log', ['requestid' => backup::VAR_PARENTID], 'id ASC');

        $request->annotate_ids('user', 'userid');
        $request->annotate_ids('user', 'decidedby');
        $log->annotate_ids('user', 'userid');

        return $plugin;
    }
}
