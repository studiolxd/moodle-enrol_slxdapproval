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
 * Tests of the backup and restore of the enrolment requests.
 *
 * @package    enrol_slxdapproval
 * @category   test
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \backup_enrol_slxdapproval_plugin
 * @covers     \restore_enrol_slxdapproval_plugin
 */
final class backup_test extends \advanced_testcase {
    #[\Override]
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
    }

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        request::reset_caches();
    }

    /**
     * Backs a course up and restores it into a new course.
     *
     * @param \stdClass $course
     * @param bool $users whether the backup includes users
     * @return int id of the new course
     */
    protected function backup_and_restore(\stdClass $course, bool $users): int {
        global $CFG, $USER;
        // Restore reads the backup's temporary directory, which a general backup removes once zipped.
        $CFG->keeptempdirectoriesonbackup = true;
        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id
        );
        $bc->get_plan()->get_setting('users')->set_value($users);
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();

        $newcourseid = \restore_dbops::create_new_course($course->fullname, $course->shortname . '_copy', $course->category);
        $rc = new \restore_controller(
            $backupid,
            $newcourseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();
        return $newcourseid;
    }

    /**
     * Requests and their history are restored into the new course, with users.
     */
    public function test_restore_with_users(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $instance = $this->getDataGenerator()->get_plugin_generator('enrol_slxdapproval')->create_instance($course);
        $ana = $this->getDataGenerator()->create_user();
        $luis = $this->getDataGenerator()->create_user();

        $r1 = request::create_request($instance, $ana->id, 'Please');
        request::apply_action($r1, request::ACTION_APPROVE, 'Welcome', null, false);
        request::create_request($instance, $luis->id);

        $newcourseid = $this->backup_and_restore($course, true);

        $newinstance = $DB->get_record('enrol', ['courseid' => $newcourseid, 'enrol' => 'slxdapproval'], '*', MUST_EXIST);
        $requests = $DB->get_records('enrol_slxdapproval_req', ['enrolid' => $newinstance->id], 'userid');
        $this->assertCount(2, $requests);
        $byuser = array_column($requests, null, 'userid');

        $restored = $byuser[$ana->id];
        $this->assertEquals($newcourseid, $restored->courseid);
        $this->assertEquals(request::STATUS_APPROVED, $restored->status);
        $this->assertEquals('Please', $restored->comment);
        $this->assertEquals('Welcome', $restored->reason);
        $this->assertEquals(get_admin()->id, $restored->decidedby);
        $this->assertEquals(request::STATUS_PENDING, $byuser[$luis->id]->status);

        // The history comes with each request, in its order.
        $original = $DB->get_records('enrol_slxdapproval_log', ['requestid' => $r1->id], 'id', 'newstatus, oldstatus, reason');
        $copied = $DB->get_records('enrol_slxdapproval_log', ['requestid' => $restored->id], 'id', 'newstatus, oldstatus, reason');
        $this->assertNotEmpty($copied);
        $this->assertEquals(array_values($original), array_values($copied));

        // The approved applicant is enrolled in the new course, the pending one is not.
        $context = \context_course::instance($newcourseid);
        $this->assertTrue(is_enrolled($context, $ana->id));
        $this->assertFalse(is_enrolled($context, $luis->id));

        // The original course keeps its requests.
        $this->assertEquals(2, $DB->count_records('enrol_slxdapproval_req', ['enrolid' => $instance->id]));
    }

    /**
     * A backup without users carries no requests.
     */
    public function test_restore_without_users(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $instance = $this->getDataGenerator()->get_plugin_generator('enrol_slxdapproval')->create_instance($course);
        $ana = $this->getDataGenerator()->create_user();
        request::create_request($instance, $ana->id);

        $newcourseid = $this->backup_and_restore($course, false);

        $this->assertEquals(0, $DB->count_records('enrol_slxdapproval_req', ['courseid' => $newcourseid]));
    }
}
