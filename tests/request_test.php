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
 * Tests of the enrolment request workflow.
 *
 * @package    enrol_slxdapproval
 * @category   test
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_slxdapproval\request
 */
final class request_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        request::reset_caches();
    }

    /**
     * Creates a course with an instance of the plugin.
     *
     * @param array $fields instance fields
     * @return array [course, instance]
     */
    protected function create_course_with_instance(array $fields = []): array {
        $course = $this->getDataGenerator()->create_course();
        $instance = $this->getDataGenerator()->get_plugin_generator('enrol_slxdapproval')->create_instance($course, $fields);
        return [$course, $instance];
    }

    /**
     * Full workflow: request, approve, suspend, deny, history and notifications.
     */
    public function test_workflow(): void {
        $this->resetAfterTest();
        $this->preventResetByRollback(); // Messages are sent after commit.
        $sink = $this->redirectMessages();
        [$course, $instance] = $this->create_course_with_instance();
        $context = \context_course::instance($course->id);
        $ana = $this->getDataGenerator()->create_user();
        $luis = $this->getDataGenerator()->create_user();
        $validator = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->role_assign('manager', $validator->id, \context_system::instance()->id);

        $this->setUser($ana);
        $r1 = request::create_request($instance, $ana->id, 'Comentario');
        $this->assertSame(request::STATUS_PENDING, $r1->status);
        $this->assertSame('Comentario', $r1->comment);
        $this->assertFalse(is_enrolled($context, $ana));
        $this->setUser($luis);
        $r2 = request::create_request($instance, $luis->id);
        $this->assertNull($r2->comment);

        $this->setUser($validator);
        $r1 = request::apply_action($r1, request::ACTION_APPROVE);
        $this->assertSame(request::STATUS_APPROVED, $r1->status);
        $this->assertEquals($validator->id, $r1->decidedby);
        $this->assertTrue(is_enrolled($context, $ana, '', true));
        $this->assertTrue(user_has_role_assignment($ana->id, $instance->customint3, $context->id));

        try {
            request::apply_action($r2, request::ACTION_DENY);
            $this->fail('A reason is required to deny');
        } catch (\moodle_exception $e) {
            $this->assertSame('reasonrequired', $e->errorcode);
        }
        $r2 = request::apply_action($r2, request::ACTION_DENY, '  Not eligible  ');
        $this->assertSame(request::STATUS_DENIED, $r2->status);
        $this->assertSame('Not eligible', $r2->reason);
        $this->assertFalse(is_enrolled($context, $luis));

        $r1 = request::apply_action($r1, request::ACTION_SUSPEND, 'Motivo');
        $this->assertTrue(is_enrolled($context, $ana));
        $this->assertFalse(is_enrolled($context, $ana, '', true));

        $history = array_values(request::get_history($r1->id));
        $this->assertCount(3, $history);
        $this->assertNull($history[0]->oldstatus);
        $this->assertEquals(request::STATUS_PENDING, $history[0]->newstatus);
        $this->assertEquals($ana->id, $history[0]->userid);
        $this->assertEquals(request::STATUS_APPROVED, $history[2]->oldstatus);
        $this->assertEquals(request::STATUS_SUSPENDED, $history[2]->newstatus);
        $this->assertSame('Motivo', $history[2]->reason);

        // The validator was notified of the 2 requests; the applicants of the 3 decisions.
        $messages = $sink->get_messages();
        $bytype = array_count_values(array_column($messages, 'eventtype'));
        $this->assertSame(2, $bytype['newrequest']);
        $this->assertSame(3, $bytype['requestdecision']);
        foreach ($messages as $message) {
            $this->assertSame('enrol_slxdapproval', $message->component);
            if ($message->eventtype === 'newrequest') {
                $this->assertEquals($validator->id, $message->useridto);
            } else {
                $this->assertContains((int) $message->useridto, [(int) $ana->id, (int) $luis->id]);
            }
        }

        // The e-mails come from the templates: layout, title, body, action button and footer in both versions.
        $newrequest = array_values(array_filter($messages, fn($m) => $m->eventtype === 'newrequest'))[0];
        $manageurl = (new \moodle_url('/enrol/slxdapproval/manage.php', ['courseid' => $course->id,
            'status' => request::STATUS_PENDING]))->out(false);
        $this->assertStringContainsString(
            get_string('emailheading_newrequest', 'enrol_slxdapproval') . '</h1>',
            $newrequest->fullmessagehtml
        );
        $this->assertStringContainsString('href="' . s($manageurl) . '"', $newrequest->fullmessagehtml);
        $this->assertStringContainsString(
            get_string('emailbutton_newrequest', 'enrol_slxdapproval') . ': ' . $manageurl,
            $newrequest->fullmessage
        );
        $this->assertSame(1, substr_count($newrequest->fullmessage, $manageurl));
        $this->assertStringContainsString('Comentario', $newrequest->fullmessage);
        $this->assertStringNotContainsString('<', $newrequest->fullmessage);

        $denied = array_values(array_filter($messages, fn($m) => (int) $m->useridto === (int) $luis->id))[0];
        $this->assertStringContainsString(
            get_string('emailheading_denied', 'enrol_slxdapproval') . '</h1>',
            $denied->fullmessagehtml
        );
        $this->assertStringContainsString('Not eligible', $denied->fullmessagehtml);
        $this->assertStringContainsString(get_string('emailbutton_denied', 'enrol_slxdapproval'), $denied->fullmessagehtml);
        $this->assertStringContainsString('notificationpreferences.php', $denied->fullmessagehtml);
        $this->assertStringContainsString('Not eligible', $denied->fullmessage);
        $this->assertStringContainsString(get_string('emailbutton_denied', 'enrol_slxdapproval') . ': ', $denied->fullmessage);
    }

    /**
     * Validators are not notified when the instance says so.
     */
    public function test_no_notification_to_validators(): void {
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $sink = $this->redirectMessages();
        [, $instance] = $this->create_course_with_instance(['customint4' => 0]);
        $validator = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->role_assign('manager', $validator->id, \context_system::instance()->id);
        $user = $this->getDataGenerator()->create_user();

        request::create_request($instance, $user->id);
        $this->assertSame(0, $sink->count());
    }

    /**
     * Requests are approved automatically when validation is not required.
     */
    public function test_autoapproval(): void {
        $this->resetAfterTest();
        [$course, $instance] = $this->create_course_with_instance(['customint2' => 0, 'enrolperiod' => WEEKSECS]);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $request = request::create_request($instance, $user->id);
        $this->assertSame(request::STATUS_APPROVED, $request->status);
        $this->assertNull($request->decidedby);
        $this->assertSame(get_string('autoapproved', 'enrol_slxdapproval'), $request->reason);
        $this->assertTrue(is_enrolled(\context_course::instance($course->id), $user, '', true));

        // The enrolment lasts for the configured period.
        $ue = $this->get_user_enrolment($instance->id, $user->id);
        $this->assertEquals(WEEKSECS, $ue->timeend - $ue->timestart);
    }

    /**
     * Review, deny and request again; a pending request cannot be duplicated.
     */
    public function test_review_deny_and_request_again(): void {
        $this->resetAfterTest();
        [, $instance] = $this->create_course_with_instance();
        $user = $this->getDataGenerator()->create_user();
        $this->setAdminUser();

        $request = request::create_request($instance, $user->id, 'Primera');
        try {
            request::create_request($instance, $user->id);
            $this->fail('A pending request cannot be duplicated');
        } catch (\moodle_exception $e) {
            $this->assertSame('alreadyrequested', $e->errorcode);
        }

        $request = request::apply_action($request, request::ACTION_REVIEW, 'Comprobando');
        $this->assertSame(request::STATUS_REVIEW, $request->status);
        $request = request::apply_action($request, request::ACTION_DENY, 'Fuera de plazo');
        $this->assertSame(request::STATUS_DENIED, $request->status);

        // After a denial the user can request again: the same record is renewed.
        $renewed = request::create_request($instance, $user->id, 'Segunda');
        $this->assertEquals($request->id, $renewed->id);
        $this->assertSame(request::STATUS_PENDING, $renewed->status);
        $this->assertSame('Segunda', $renewed->comment);
        $this->assertNull($renewed->reason);
        $this->assertNull($renewed->decidedby);
        $this->assertNull($renewed->timedecided);

        $history = array_values(request::get_history($request->id));
        $this->assertCount(4, $history);
        $this->assertEquals(request::STATUS_DENIED, $history[3]->oldstatus);
        $this->assertEquals(request::STATUS_PENDING, $history[3]->newstatus);
    }

    /**
     * A suspended enrolment is reactivated when the request is approved again.
     */
    public function test_approve_suspended(): void {
        $this->resetAfterTest();
        [$course, $instance] = $this->create_course_with_instance();
        $user = $this->getDataGenerator()->create_user();
        $this->setAdminUser();
        $request = request::create_request($instance, $user->id);
        request::apply_action($request, request::ACTION_APPROVE, '', null, false);
        request::apply_action($request, request::ACTION_SUSPEND, '', null, false);
        $this->assertFalse(is_enrolled(\context_course::instance($course->id), $user, '', true));

        $request = request::apply_action($request, request::ACTION_APPROVE, '', null, false);
        $this->assertSame(request::STATUS_APPROVED, $request->status);
        $this->assertTrue(is_enrolled(\context_course::instance($course->id), $user, '', true));
        $this->assertEquals(ENROL_USER_ACTIVE, $this->get_user_enrolment($instance->id, $user->id)->status);
    }

    /**
     * Unknown actions and transitions not allowed from the current state are rejected.
     */
    public function test_invalid_actions(): void {
        $this->resetAfterTest();
        [, $instance] = $this->create_course_with_instance();
        $user = $this->getDataGenerator()->create_user();
        $this->setAdminUser();
        $request = request::create_request($instance, $user->id);

        try {
            request::apply_action($request, 'delete');
            $this->fail('Unknown actions must be rejected');
        } catch (\moodle_exception $e) {
            $this->assertSame('invalidaction', $e->errorcode);
        }
        try {
            request::apply_action($request, request::ACTION_SUSPEND);
            $this->fail('A pending request cannot be suspended');
        } catch (\moodle_exception $e) {
            $this->assertSame('actionnotallowed', $e->errorcode);
        }
        // The stale record passed is refreshed from the database before checking the transition.
        request::apply_action($request, request::ACTION_APPROVE, '', null, false);
        $this->expectException(\moodle_exception::class);
        request::apply_action($request, request::ACTION_DENY, 'Tarde');
    }

    /**
     * Unenrolling outside the plugin marks the request as cancelled; the user can request again.
     */
    public function test_external_unenrol(): void {
        $this->resetAfterTest();
        [, $instance] = $this->create_course_with_instance();
        $user = $this->getDataGenerator()->create_user();
        $request = request::create_request($instance, $user->id);
        $this->setAdminUser();
        request::apply_action($request, request::ACTION_APPROVE, '', null, false);
        enrol_get_plugin('slxdapproval')->unenrol_user($instance, $user->id);
        $this->assertSame(request::STATUS_CANCELLED, request::get_request($instance->id, $user->id)->status);
        $this->setUser($user);
        $this->assertTrue(enrol_get_plugin('slxdapproval')->can_self_enrol($instance));
    }

    /**
     * The maximum number of places is enforced.
     */
    public function test_max_places(): void {
        $this->resetAfterTest();
        [, $instance] = $this->create_course_with_instance(['customint1' => 1]);
        $u1 = $this->getDataGenerator()->create_user();
        $u2 = $this->getDataGenerator()->create_user();
        $r1 = request::create_request($instance, $u1->id);
        $r2 = request::create_request($instance, $u2->id);
        $this->setAdminUser();

        $this->assertTrue(request::has_free_place($instance, $u1->id));
        request::apply_action($r1, request::ACTION_APPROVE, '', null, false);
        $this->assertSame(1, request::count_used_places($instance));
        // A user that already holds an enrolment keeps the place.
        $this->assertTrue(request::has_free_place($instance, $u1->id));
        $this->assertFalse(request::has_free_place($instance, $u2->id));

        try {
            request::apply_action($r2, request::ACTION_APPROVE, '', null, false);
            $this->fail('No places left');
        } catch (\moodle_exception $e) {
            $this->assertSame('noplacesleft', $e->errorcode);
        }
        $this->assertSame(request::STATUS_PENDING, request::get_request($instance->id, $u2->id)->status);
    }

    /**
     * States, actions and allowed transitions.
     */
    public function test_states_and_rules(): void {
        $this->assertCount(6, request::get_statuses());
        $this->assertSame(get_string('status_review', 'enrol_slxdapproval'), request::get_status_name(request::STATUS_REVIEW));
        $this->assertSame(get_string('status_denied', 'enrol_slxdapproval'), request::get_status_name('2'));
        $this->assertSame('-', request::get_status_name(null));
        $this->assertSame('-', request::get_status_name(''));
        $this->assertSame('-', request::get_status_name(99));
        $this->assertSame('cancelled', request::get_status_key(request::STATUS_CANCELLED));
        $this->assertSame('pending', request::get_status_key(99));
        $this->assertSame(
            [request::ACTION_APPROVE, request::ACTION_DENY, request::ACTION_SUSPEND, request::ACTION_REVIEW],
            array_keys(request::get_action_names())
        );

        $this->assertTrue(request::can_apply(request::STATUS_PENDING, request::ACTION_APPROVE));
        $this->assertTrue(request::can_apply(request::STATUS_CANCELLED, request::ACTION_APPROVE));
        $this->assertTrue(request::can_apply(request::STATUS_REVIEW, request::ACTION_DENY));
        $this->assertTrue(request::can_apply(request::STATUS_APPROVED, request::ACTION_SUSPEND));
        $this->assertTrue(request::can_apply(request::STATUS_DENIED, request::ACTION_REVIEW));
        $this->assertFalse(request::can_apply(request::STATUS_APPROVED, request::ACTION_APPROVE));
        $this->assertFalse(request::can_apply(request::STATUS_APPROVED, request::ACTION_DENY));
        $this->assertFalse(request::can_apply(request::STATUS_PENDING, request::ACTION_SUSPEND));
        $this->assertFalse(request::can_apply(request::STATUS_SUSPENDED, request::ACTION_REVIEW));
        $this->assertFalse(request::can_apply(request::STATUS_PENDING, 'unknown'));
    }

    /**
     * Listing, filters, counts and the validation data of the applicants.
     */
    public function test_queries_and_filters(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $generator->create_custom_profile_field(['shortname' => 'nationalid', 'name' => 'DNI', 'datatype' => 'text']);
        $generator->create_custom_profile_field(['shortname' => 'accesstype', 'name' => 'Accede como', 'datatype' => 'text']);
        set_config('nationalidfield', 'nationalid', 'enrol_slxdapproval');
        set_config('accesstypefield', 'accesstype', 'enrol_slxdapproval');
        $cohort = $generator->create_cohort(['idnumber' => 'staff']);

        [$course1, $instance1] = $this->create_course_with_instance();
        [$course2, $instance2] = $this->create_course_with_instance();
        $ana = $generator->create_user(['firstname' => 'Ana', 'lastname' => 'García', 'email' => 'ana@example.org',
            'profile_field_nationalid' => '12345678Z', 'profile_field_accesstype' => 'Organisation staff']);
        $luis = $generator->create_user(['firstname' => 'Luis', 'lastname' => 'Pérez', 'email' => 'luis@example.com']);
        cohort_add_member($cohort->id, $ana->id);
        $this->setAdminUser();

        $r1 = request::create_request($instance1, $ana->id);
        request::create_request($instance1, $luis->id);
        request::create_request($instance2, $ana->id);
        request::apply_action($r1, request::ACTION_APPROVE, '', null, false);

        $this->assertSame(3, request::count_requests([]));
        $this->assertSame(2, request::count_requests(['courseid' => $course1->id]));
        $this->assertSame(1, request::count_requests(['courseid' => $course1->id, 'status' => request::STATUS_APPROVED]));
        $this->assertSame(2, request::count_requests(['status' => request::STATUS_PENDING]));
        $this->assertSame(3, request::count_requests(['status' => -1]));
        $this->assertSame(2, request::count_requests(['search' => 'garcía']));
        $this->assertSame(1, request::count_requests(['search' => 'luis@example']));
        $this->assertSame(2, request::count_requests(['search' => '5678Z']));
        $this->assertSame(0, request::count_requests(['search' => 'nobody']));
        $this->assertSame(3, request::count_requests(['datefrom' => time() - HOURSECS, 'dateto' => time() + HOURSECS]));
        $this->assertSame(0, request::count_requests(['datefrom' => time() + HOURSECS]));
        $this->assertSame(0, request::count_requests(['dateto' => time() - HOURSECS]));

        $rows = request::get_requests(['courseid' => $course1->id, 'search' => 'Ana']);
        $this->assertCount(1, $rows);
        $row = reset($rows);
        $this->assertSame(request::STATUS_APPROVED, $row->status);
        $this->assertSame('12345678Z', $row->nationalid);
        $this->assertSame('Organisation staff', $row->accesstype);
        // No staff cohort configured: nobody is marked as staff.
        $this->assertEquals(0, $row->staff);
        $this->assertSame($course1->fullname, $row->coursefullname);
        $this->assertSame('ana@example.org', $row->email);

        set_config('staffcohort', 'staff', 'enrol_slxdapproval');
        $rows = request::get_requests(['courseid' => $course1->id, 'search' => 'Ana']);
        $this->assertEquals(1, reset($rows)->staff);
        $rows = request::get_requests(['search' => 'Luis']);
        $row = reset($rows);
        $this->assertNull($row->nationalid);
        $this->assertEquals(0, $row->staff);
        $this->assertCount(2, request::get_requests([], 0, 2));

        $counts = request::get_counts_by_course(['status' => request::STATUS_APPROVED]);
        $this->assertCount(2, $counts);
        $this->assertSame(2, $counts[$course1->id]->total);
        $this->assertSame(1, $counts[$course1->id]->counts[request::STATUS_APPROVED]);
        $this->assertSame(1, $counts[$course1->id]->counts[request::STATUS_PENDING]);
        $this->assertSame(1, $counts[$course2->id]->total);

        $courses = request::get_courses_with_instances();
        $this->assertEqualsCanonicalizing([$course1->id, $course2->id], array_keys($courses));

        // The national id field used by the search and the listing can be configured.
        set_config('nationalidfield', 'accesstype', 'enrol_slxdapproval');
        $this->assertSame(2, request::count_requests(['search' => 'organisation']));

        // Without profile fields configured (the default), the columns are empty and only name and email are searched.
        set_config('nationalidfield', '', 'enrol_slxdapproval');
        set_config('accesstypefield', '', 'enrol_slxdapproval');
        $this->assertNull(request::get_profile_field('nationalidfield'));
        $this->assertSame(0, request::count_requests(['search' => '5678Z']));
        $rows = request::get_requests(['courseid' => $course1->id, 'search' => 'Ana']);
        $row = reset($rows);
        $this->assertNull($row->nationalid);
        $this->assertNull($row->accesstype);

        // A setting that names no profile field behaves as an empty one.
        set_config('nationalidfield', 'missing', 'enrol_slxdapproval');
        $this->assertNull(request::get_profile_field('nationalidfield'));
        $this->assertSame(0, request::count_requests(['search' => '5678Z']));
    }

    /**
     * Deletion of requests and anonymisation of the decisions of a user.
     */
    public function test_delete_and_anonymise(): void {
        $this->resetAfterTest();
        global $DB;
        [$course1, $instance1] = $this->create_course_with_instance();
        [, $instance2] = $this->create_course_with_instance();
        $user = $this->getDataGenerator()->create_user();
        $validator = $this->getDataGenerator()->create_user();
        $this->setUser($validator);
        $r1 = request::create_request($instance1, $user->id);
        $r2 = request::create_request($instance2, $user->id);
        request::apply_action($r1, request::ACTION_REVIEW, 'Revisar', $validator->id);
        request::apply_action($r2, request::ACTION_REVIEW, 'Revisar', $validator->id);

        request::anonymise_actor($validator->id, $course1->id);
        $this->assertNull($DB->get_field('enrol_slxdapproval_req', 'decidedby', ['id' => $r1->id]));
        $this->assertEquals($validator->id, $DB->get_field('enrol_slxdapproval_req', 'decidedby', ['id' => $r2->id]));
        $this->assertFalse($DB->record_exists('enrol_slxdapproval_log', ['requestid' => $r1->id, 'userid' => $validator->id]));
        $this->assertTrue($DB->record_exists('enrol_slxdapproval_log', ['requestid' => $r2->id, 'userid' => $validator->id]));

        request::anonymise_actor($validator->id);
        $this->assertFalse($DB->record_exists('enrol_slxdapproval_log', ['userid' => $validator->id]));
        $this->assertFalse($DB->record_exists('enrol_slxdapproval_req', ['decidedby' => $validator->id]));

        request::delete_requests_select('enrolid = :enrolid', ['enrolid' => $instance1->id]);
        $this->assertFalse($DB->record_exists('enrol_slxdapproval_req', ['id' => $r1->id]));
        $this->assertFalse($DB->record_exists('enrol_slxdapproval_log', ['requestid' => $r1->id]));
        $this->assertTrue($DB->record_exists('enrol_slxdapproval_req', ['id' => $r2->id]));
        $this->assertCount(2, request::get_history($r2->id));
    }

    /**
     * Names of the authors of the decisions.
     */
    public function test_get_user_name(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user(['firstname' => 'Marta', 'lastname' => 'Ruiz']);
        $deleted = $this->getDataGenerator()->create_user();
        delete_user($deleted);

        $this->assertSame(get_string('system', 'enrol_slxdapproval'), request::get_user_name(null));
        $this->assertSame(get_string('system', 'enrol_slxdapproval'), request::get_user_name(0));
        $this->assertSame('Marta Ruiz', request::get_user_name((int) $user->id));
        $this->assertSame(get_string('deleteduser', 'enrol_slxdapproval'), request::get_user_name((int) $deleted->id));
    }

    /**
     * The internal flag is set only while the callback runs.
     */
    public function test_run_internal(): void {
        $this->assertFalse(request::is_internal());
        $this->assertTrue(request::run_internal(fn() => request::is_internal()));
        $this->assertFalse(request::is_internal());
    }

    /**
     * User enrolment record.
     *
     * @param int $enrolid
     * @param int $userid
     * @return \stdClass
     */
    protected function get_user_enrolment(int $enrolid, int $userid): \stdClass {
        global $DB;
        return $DB->get_record('user_enrolments', ['enrolid' => $enrolid, 'userid' => $userid], '*', MUST_EXIST);
    }
}
