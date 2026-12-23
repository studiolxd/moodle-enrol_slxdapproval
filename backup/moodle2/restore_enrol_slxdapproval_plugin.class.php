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
 * Restore of the enrolment requests of enrol_slxdapproval.
 *
 * @package    enrol_slxdapproval
 * @category   backup
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Restores the requests of each enrolment instance, and their history, from course backups that include users.
 *
 * @package    enrol_slxdapproval
 * @category   backup
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_enrol_slxdapproval_plugin extends restore_enrol_plugin {
    /**
     * Declares the paths of the requests and their history under the enrolment instance.
     *
     * @return restore_path_element[]
     */
    protected function define_enrol_plugin_structure() {
        if (!$this->get_setting_value('users')) {
            return [];
        }
        return [
            new restore_path_element($this->get_namefor('request'), $this->get_pathfor('/requests/request')),
            new restore_path_element($this->get_namefor('log'), $this->get_pathfor('/requests/request/logs/log')),
        ];
    }

    /**
     * Restores a request into the restored enrolment instance.
     *
     * Skipped when the instance was not restored, the applicant is not in the restored users or, restoring into
     * an existing course, the applicant already has a request there (the current one is kept).
     *
     * @param array|stdClass $data
     */
    public function process_enrol_slxdapproval_request($data) {
        global $DB;
        $data = (object) $data;
        $oldid = $data->id;

        $enrolid = $this->get_new_parentid('enrol');
        $userid = $this->get_mappingid('user', $data->userid);
        if (!$enrolid || !$userid) {
            return;
        }
        if ($DB->record_exists('enrol_slxdapproval_req', ['enrolid' => $enrolid, 'userid' => $userid])) {
            return;
        }

        $data->enrolid = $enrolid;
        $data->courseid = $this->get_task()->get_courseid();
        $data->userid = $userid;
        $data->decidedby = $this->map_actor($data->decidedby ?? null);
        $newid = $DB->insert_record('enrol_slxdapproval_req', $data);
        $this->set_mapping($this->get_namefor('request'), $oldid, $newid);
    }

    /**
     * Restores an entry of the history of a restored request.
     *
     * @param array|stdClass $data
     */
    public function process_enrol_slxdapproval_log($data) {
        global $DB;
        $data = (object) $data;

        $requestid = $this->get_new_parentid($this->get_namefor('request'));
        if (!$requestid) {
            return;
        }
        $data->requestid = $requestid;
        $data->userid = $this->map_actor($data->userid ?? null);
        $DB->insert_record('enrol_slxdapproval_log', $data);
    }

    /**
     * Maps the author of a decision; someone not in the restored users is recorded as the system (null).
     *
     * @param int|string|null $olduserid
     * @return int|null
     */
    protected function map_actor($olduserid): ?int {
        if (empty($olduserid)) {
            return null;
        }
        $userid = $this->get_mappingid('user', $olduserid);
        return $userid ? (int) $userid : null;
    }
}
