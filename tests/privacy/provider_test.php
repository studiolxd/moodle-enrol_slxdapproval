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

namespace enrol_slxdapproval\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use enrol_slxdapproval\request;

/**
 * Tests of the privacy provider.
 *
 * @package    enrol_slxdapproval
 * @category   test
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_slxdapproval\privacy\provider
 */
final class provider_test extends \core_privacy\tests\provider_testcase {
    /** @var \stdClass first course */
    protected \stdClass $course1;
    /** @var \stdClass second course */
    protected \stdClass $course2;
    /** @var \stdClass applicant with requests in both courses */
    protected \stdClass $applicant;
    /** @var \stdClass another applicant of the first course */
    protected \stdClass $other;
    /** @var \stdClass validator who decided requests in the first course */
    protected \stdClass $validator;
    /** @var \stdClass request of the applicant in the first course */
    protected \stdClass $request1;
    /** @var \stdClass request of the other applicant in the first course */
    protected \stdClass $request2;

    /**
     * Course 1: the applicant (approved) and the other user (denied), both decided by the validator.
     * Course 2: the applicant (pending).
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $this->course1 = $generator->create_course();
        $this->course2 = $generator->create_course();
        $instance1 = $generator->get_plugin_generator('enrol_slxdapproval')->create_instance($this->course1);
        $instance2 = $generator->get_plugin_generator('enrol_slxdapproval')->create_instance($this->course2);
        $this->applicant = $generator->create_user();
        $this->other = $generator->create_user();
        $this->validator = $generator->create_user();

        $this->request1 = request::create_request($instance1, $this->applicant->id, 'Me interesa');
        $this->request2 = request::create_request($instance1, $this->other->id);
        request::create_request($instance2, $this->applicant->id);
        $this->request1 = request::apply_action($this->request1, request::ACTION_APPROVE, '', $this->validator->id, false);
        $this->request2 = request::apply_action($this->request2, request::ACTION_DENY, 'Sin plazas', $this->validator->id, false);
    }

    /**
     * Metadata of the stored data.
     */
    public function test_get_metadata(): void {
        $collection = provider::get_metadata(new collection('enrol_slxdapproval'));
        $items = $collection->get_collection();
        $this->assertCount(3, $items);
        $names = array_map(fn($item) => $item->get_name(), $items);
        $this->assertEqualsCanonicalizing(['enrol_slxdapproval_req', 'enrol_slxdapproval_log', 'core_message'], $names);
    }

    /**
     * Contexts of applicants and validators.
     */
    public function test_get_contexts_for_userid(): void {
        $context1 = \context_course::instance($this->course1->id);
        $context2 = \context_course::instance($this->course2->id);

        $contexts = provider::get_contexts_for_userid($this->applicant->id)->get_contextids();
        $this->assertEqualsCanonicalizing([$context1->id, $context2->id], $contexts);
        $this->assertEquals([$context1->id], provider::get_contexts_for_userid($this->validator->id)->get_contextids());
        $this->assertEquals([$context1->id], provider::get_contexts_for_userid($this->other->id)->get_contextids());
        $nobody = $this->getDataGenerator()->create_user();
        $this->assertEmpty(provider::get_contexts_for_userid($nobody->id)->get_contextids());
    }

    /**
     * Users with data in a context.
     */
    public function test_get_users_in_context(): void {
        $userlist = new userlist(\context_course::instance($this->course1->id), 'enrol_slxdapproval');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing(
            [$this->applicant->id, $this->other->id, $this->validator->id],
            $userlist->get_userids()
        );

        $userlist = new userlist(\context_course::instance($this->course2->id), 'enrol_slxdapproval');
        provider::get_users_in_context($userlist);
        $this->assertEquals([$this->applicant->id], $userlist->get_userids());

        $userlist = new userlist(\context_system::instance(), 'enrol_slxdapproval');
        provider::get_users_in_context($userlist);
        $this->assertEmpty($userlist->get_userids());
    }

    /**
     * Export of the requests of an applicant and of the decisions of a validator.
     */
    public function test_export_user_data(): void {
        $context1 = \context_course::instance($this->course1->id);
        $context2 = \context_course::instance($this->course2->id);
        $requestspath = [get_string('privacy:path:requests', 'enrol_slxdapproval')];
        $decisionspath = [get_string('privacy:path:decisions', 'enrol_slxdapproval')];

        $this->export_context_data_for_user($this->applicant->id, $context1, 'enrol_slxdapproval');
        $writer = writer::with_context($context1);
        $this->assertTrue($writer->has_any_data());
        $data = $writer->get_data($requestspath);
        $this->assertCount(1, $data->requests);
        $exported = $data->requests[0];
        $this->assertSame(get_string('status_approved', 'enrol_slxdapproval'), $exported['status']);
        $this->assertSame('Me interesa', $exported['comment']);
        $this->assertCount(2, $exported['history']);
        $this->assertEmpty($writer->get_data($decisionspath));

        $this->export_context_data_for_user($this->applicant->id, $context2, 'enrol_slxdapproval');
        $data = writer::with_context($context2)->get_data($requestspath);
        $this->assertSame(get_string('status_pending', 'enrol_slxdapproval'), $data->requests[0]['status']);

        writer::reset();
        $this->export_context_data_for_user($this->validator->id, $context1, 'enrol_slxdapproval');
        $writer = writer::with_context($context1);
        $this->assertEmpty($writer->get_data($requestspath));
        $data = $writer->get_data($decisionspath);
        $this->assertCount(2, $data->decisions);
        $reasons = array_column($data->decisions, 'reason');
        $this->assertContains('Sin plazas', $reasons);
    }

    /**
     * Deleting all the data of a course.
     */
    public function test_delete_data_for_all_users_in_context(): void {
        global $DB;
        provider::delete_data_for_all_users_in_context(\context_course::instance($this->course1->id));
        $this->assertSame(0, $DB->count_records('enrol_slxdapproval_req', ['courseid' => $this->course1->id]));
        $this->assertSame(1, $DB->count_records('enrol_slxdapproval_req', ['courseid' => $this->course2->id]));
        $this->assertFalse($DB->record_exists('enrol_slxdapproval_log', ['requestid' => $this->request1->id]));

        // Other contexts are ignored.
        provider::delete_data_for_all_users_in_context(\context_system::instance());
        $this->assertSame(1, $DB->count_records('enrol_slxdapproval_req'));
    }

    /**
     * Deleting the data of one user: own requests deleted, decisions anonymised.
     */
    public function test_delete_data_for_user(): void {
        global $DB;
        $context1 = \context_course::instance($this->course1->id);
        $context2 = \context_course::instance($this->course2->id);

        provider::delete_data_for_user(new approved_contextlist($this->applicant, 'enrol_slxdapproval', [$context1->id]));
        $this->assertFalse($DB->record_exists('enrol_slxdapproval_req', ['id' => $this->request1->id]));
        $this->assertFalse($DB->record_exists('enrol_slxdapproval_log', ['requestid' => $this->request1->id]));
        $this->assertTrue($DB->record_exists('enrol_slxdapproval_req', ['userid' => $this->applicant->id,
            'courseid' => $this->course2->id]));
        $this->assertTrue($DB->record_exists('enrol_slxdapproval_req', ['id' => $this->request2->id]));

        provider::delete_data_for_user(new approved_contextlist(
            $this->validator,
            'enrol_slxdapproval',
            [$context1->id, $context2->id]
        ));
        $request2 = request::get_request_by_id($this->request2->id);
        $this->assertNull($request2->decidedby);
        $this->assertSame(request::STATUS_DENIED, $request2->status);
        $this->assertSame('Sin plazas', $request2->reason);
        $this->assertCount(2, request::get_history($this->request2->id));
        $this->assertFalse($DB->record_exists('enrol_slxdapproval_log', ['userid' => $this->validator->id]));
    }

    /**
     * Deleting the data of several users in one context.
     */
    public function test_delete_data_for_users(): void {
        global $DB;
        $context1 = \context_course::instance($this->course1->id);
        provider::delete_data_for_users(new approved_userlist(
            $context1,
            'enrol_slxdapproval',
            [$this->applicant->id, $this->validator->id]
        ));
        $this->assertFalse($DB->record_exists('enrol_slxdapproval_req', ['id' => $this->request1->id]));
        $this->assertNull(request::get_request_by_id($this->request2->id)->decidedby);
        $this->assertSame(1, $DB->count_records('enrol_slxdapproval_req', ['userid' => $this->applicant->id]));

        $userlist = new userlist($context1, 'enrol_slxdapproval');
        provider::get_users_in_context($userlist);
        $this->assertEquals([$this->other->id], $userlist->get_userids());
    }
}
