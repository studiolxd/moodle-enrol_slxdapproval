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
 * Data generator for enrol_slxdapproval.
 *
 * @package    enrol_slxdapproval
 * @category   test
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class enrol_slxdapproval_generator extends component_generator_base {
    /**
     * Enables the enrolment method in the site (needed, for example, to send its notifications).
     */
    public function enable_plugin(): void {
        if (!enrol_is_enabled('slxdapproval')) {
            \core\plugininfo\enrol::enable_plugin('slxdapproval', 1);
        }
    }

    /**
     * Enables the method and adds an instance to a course.
     *
     * By default: unlimited places, approval required, student role and validators notified.
     *
     * @param stdClass $course
     * @param array $fields instance fields that override the defaults
     * @return stdClass the enrol instance record
     */
    public function create_instance(stdClass $course, array $fields = []): stdClass {
        global $DB;
        $this->enable_plugin();
        $studentrole = (int) $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        $fields += [
            'status' => ENROL_INSTANCE_ENABLED,
            'customint1' => 0,
            'customint2' => 1,
            'customint3' => $studentrole,
            'customint4' => 1,
        ];
        $enrolid = enrol_get_plugin('slxdapproval')->add_instance($course, $fields);
        return $DB->get_record('enrol', ['id' => $enrolid], '*', MUST_EXIST);
    }
}
