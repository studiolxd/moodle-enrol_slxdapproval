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

namespace enrol_slxdapproval;

/**
 * Tests of the event observers.
 *
 * @package    enrol_slxdapproval
 * @category   test
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_slxdapproval\observer
 */
final class observer_test extends \advanced_testcase {
    /**
     * Deleting a user deletes their requests and keeps their decisions with "system" as author.
     */
    public function test_user_deleted(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $instance = $this->getDataGenerator()->get_plugin_generator('enrol_slxdapproval')->create_instance($course);
        $applicant = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $validator = $this->getDataGenerator()->create_user();
        $mine = request::create_request($instance, $applicant->id);
        $theirs = request::create_request($instance, $other->id);
        request::apply_action($mine, request::ACTION_APPROVE, '', $validator->id, false);
        request::apply_action($theirs, request::ACTION_REVIEW, 'Revisar', $validator->id, false);

        delete_user($applicant);
        $this->assertFalse($DB->record_exists('enrol_slxdapproval_req', ['id' => $mine->id]));
        $this->assertFalse($DB->record_exists('enrol_slxdapproval_log', ['requestid' => $mine->id]));
        $this->assertTrue($DB->record_exists('enrol_slxdapproval_req', ['id' => $theirs->id]));

        delete_user($validator);
        $theirs = request::get_request_by_id($theirs->id);
        $this->assertNull($theirs->decidedby);
        $this->assertSame(request::STATUS_REVIEW, $theirs->status);
        $this->assertCount(2, request::get_history($theirs->id));
        $this->assertFalse($DB->record_exists('enrol_slxdapproval_log', ['userid' => $validator->id]));
    }

    /**
     * Deleting a course deletes its requests.
     */
    public function test_course_deleted(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator()->get_plugin_generator('enrol_slxdapproval');
        $course = $this->getDataGenerator()->create_course();
        $other = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user();
        $request = request::create_request($generator->create_instance($course), $user->id);
        $kept = request::create_request($generator->create_instance($other), $user->id);

        delete_course($course, false);
        $this->assertFalse($DB->record_exists('enrol_slxdapproval_req', ['id' => $request->id]));
        $this->assertFalse($DB->record_exists('enrol_slxdapproval_log', ['requestid' => $request->id]));
        $this->assertTrue($DB->record_exists('enrol_slxdapproval_req', ['id' => $kept->id]));

        // The observer also cleans requests left behind by other means.
        $DB->insert_record('enrol_slxdapproval_req', (object) ['enrolid' => 0, 'courseid' => $other->id, 'userid' => 0,
            'status' => request::STATUS_PENDING, 'timecreated' => time(), 'timemodified' => time()]);
        $event = \core\event\course_deleted::create([
            'objectid' => $other->id,
            'context' => \context_system::instance(),
            'other' => ['shortname' => $other->shortname, 'fullname' => $other->fullname, 'idnumber' => ''],
        ]);
        observer::course_deleted($event);
        $this->assertFalse($DB->record_exists('enrol_slxdapproval_req', ['courseid' => $other->id]));
    }
}
