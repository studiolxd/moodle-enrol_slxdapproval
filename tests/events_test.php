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
 * Tests of the request events.
 *
 * @package    enrol_slxdapproval
 * @category   test
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_slxdapproval\event\request_base
 * @covers     \enrol_slxdapproval\event\request_created
 * @covers     \enrol_slxdapproval\event\request_approved
 * @covers     \enrol_slxdapproval\event\request_denied
 * @covers     \enrol_slxdapproval\event\request_suspended
 * @covers     \enrol_slxdapproval\event\request_reviewed
 * @covers     \enrol_slxdapproval\event\request_cancelled
 */
final class events_test extends \advanced_testcase {
    /**
     * Every change of state triggers its event with the expected data.
     */
    public function test_events(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $instance = $this->getDataGenerator()->get_plugin_generator('enrol_slxdapproval')->create_instance($course);
        $user = $this->getDataGenerator()->create_user();
        $validator = $this->getDataGenerator()->create_user();

        $sink = $this->redirectEvents();
        $this->setUser($user);
        $request = request::create_request($instance, $user->id);
        $this->setUser($validator);
        request::apply_action($request, request::ACTION_REVIEW, 'Revisar', null, false);
        request::apply_action($request, request::ACTION_DENY, 'No', null, false);
        $this->setUser($user);
        request::create_request($instance, $user->id);
        $this->setUser($validator);
        request::apply_action($request, request::ACTION_APPROVE, '', null, false);
        request::apply_action($request, request::ACTION_SUSPEND, 'Motivo', null, false);
        request::record_external_change(
            request::get_request_by_id($request->id),
            request::STATUS_CANCELLED,
            get_string('externalunenrol', 'enrol_slxdapproval')
        );
        $events = array_values(array_filter(
            $sink->get_events(),
            fn($e) => $e->component === 'enrol_slxdapproval'
        ));
        $sink->close();

        $expected = [
            [event\request_created::class, $user->id, null, request::STATUS_PENDING],
            [event\request_reviewed::class, $validator->id, request::STATUS_PENDING, request::STATUS_REVIEW],
            [event\request_denied::class, $validator->id, request::STATUS_REVIEW, request::STATUS_DENIED],
            [event\request_created::class, $user->id, request::STATUS_DENIED, request::STATUS_PENDING],
            [event\request_approved::class, $validator->id, request::STATUS_PENDING, request::STATUS_APPROVED],
            [event\request_suspended::class, $validator->id, request::STATUS_APPROVED, request::STATUS_SUSPENDED],
            [event\request_cancelled::class, $validator->id, request::STATUS_SUSPENDED, request::STATUS_CANCELLED],
        ];
        $this->assertCount(count($expected), $events);
        foreach ($expected as $i => [$class, $actorid, $oldstatus, $newstatus]) {
            $event = $events[$i];
            $this->assertInstanceOf($class, $event);
            $this->assertEquals($context, $event->get_context());
            $this->assertEquals($request->id, $event->objectid);
            $this->assertEquals($actorid, $event->userid);
            $this->assertEquals($user->id, $event->relateduserid);
            $this->assertEquals($instance->id, $event->other['enrolid']);
            $this->assertSame($oldstatus, $event->other['oldstatus']);
            $this->assertSame($newstatus, $event->other['newstatus']);
            $this->assertNotEmpty($class::get_name());
            $this->assertStringContainsString("'$request->id'", $event->get_description());
            $this->assertEquals(new \moodle_url('/enrol/slxdapproval/history.php', ['id' => $request->id]), $event->get_url());
            $this->assertEventContextNotUsed($event);
        }
    }

    /**
     * Decisions taken by the system (automatic approval) are attributed to the current user.
     */
    public function test_autoapproval_event(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $instance = $this->getDataGenerator()->get_plugin_generator('enrol_slxdapproval')
            ->create_instance($course, ['customint2' => 0]);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $sink = $this->redirectEvents();
        request::create_request($instance, $user->id);
        $events = array_values(array_filter($sink->get_events(), fn($e) => $e->component === 'enrol_slxdapproval'));
        $sink->close();
        $this->assertCount(2, $events);
        $this->assertInstanceOf(event\request_approved::class, $events[1]);
        $this->assertEquals($user->id, $events[1]->userid);
    }

    /**
     * Events need the related user and the enrolment instance.
     */
    public function test_validation(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->expectException(\coding_exception::class);
        event\request_created::create([
            'objectid' => 1,
            'context' => \context_course::instance($course->id),
            'other' => ['enrolid' => 1, 'oldstatus' => null, 'newstatus' => 0],
        ]);
    }
}
