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
 * Tests of the enrolment plugin class and the callbacks of lib.php.
 *
 * @package    enrol_slxdapproval
 * @category   test
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_slxdapproval_plugin
 */
final class lib_test extends \advanced_testcase {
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
     * Only one instance per course; the role is kept in customint3 and roleid.
     */
    public function test_add_and_update_instance(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $plugin = enrol_get_plugin('slxdapproval');
        $course = $this->getDataGenerator()->create_course();
        $teacherrole = (int) $DB->get_field('role', 'id', ['shortname' => 'teacher']);
        $studentrole = (int) $DB->get_field('role', 'id', ['shortname' => 'student']);

        $this->assertTrue($plugin->can_add_instance($course->id));
        $enrolid = $plugin->add_instance($course, ['customint3' => $teacherrole]);
        $instance = $DB->get_record('enrol', ['id' => $enrolid]);
        $this->assertEquals($teacherrole, $instance->roleid);
        $this->assertFalse($plugin->can_add_instance($course->id));

        $plugin->update_instance($instance, (object) ['customint3' => $studentrole]);
        $instance = $DB->get_record('enrol', ['id' => $enrolid]);
        $this->assertEquals($studentrole, $instance->roleid);
        $this->assertEquals($studentrole, $instance->customint3);

        // When only roleid is given it is copied to customint3.
        $course2 = $this->getDataGenerator()->create_course();
        $enrolid = $plugin->add_custom_instance($course2, ['roleid' => $teacherrole]);
        $this->assertEquals($teacherrole, $DB->get_field('enrol', 'customint3', ['id' => $enrolid]));

        // Teachers without the config capability cannot add instances.
        $course3 = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course3, 'editingteacher');
        $this->setUser($teacher);
        $this->assertTrue($plugin->can_add_instance($course3->id));
        $editingteacher = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        assign_capability('enrol/slxdapproval:config', CAP_PROHIBIT, $editingteacher, \context_course::instance($course3->id));
        $this->assertFalse($plugin->can_add_instance($course3->id));
    }

    /**
     * Defaults of new instances come from the plugin settings.
     */
    public function test_instance_defaults(): void {
        $this->resetAfterTest();
        $plugin = enrol_get_plugin('slxdapproval');
        set_config('maxplaces', 20, 'enrol_slxdapproval');
        set_config('requireapproval', 0, 'enrol_slxdapproval');
        set_config('notifyvalidators', 0, 'enrol_slxdapproval');
        set_config('roleid', 5, 'enrol_slxdapproval');
        $defaults = $plugin->get_instance_defaults();
        $this->assertEquals(20, $defaults['customint1']);
        $this->assertEquals(0, $defaults['customint2']);
        $this->assertEquals(5, $defaults['customint3']);
        $this->assertEquals(5, $defaults['roleid']);
        $this->assertEquals(0, $defaults['customint4']);

        $course = $this->getDataGenerator()->create_course();
        $plugin->add_default_instance($course);
        $instances = enrol_get_instances($course->id, false);
        $instance = array_values(array_filter($instances, fn($i) => $i->enrol === 'slxdapproval'))[0];
        $this->assertEquals(20, $instance->customint1);
    }

    /**
     * Availability of the instance: status, dates and places.
     */
    public function test_is_self_enrol_available(): void {
        $this->resetAfterTest();
        $plugin = enrol_get_plugin('slxdapproval');
        [, $instance] = $this->create_course_with_instance();
        $this->assertTrue($plugin->is_self_enrol_available($instance));

        $disabled = clone $instance;
        $disabled->status = ENROL_INSTANCE_DISABLED;
        $this->assertSame(get_string('notavailable', 'enrol_slxdapproval'), $plugin->is_self_enrol_available($disabled));

        $future = clone $instance;
        $future->enrolstartdate = time() + DAYSECS;
        $this->assertSame(
            get_string('notyetopen', 'enrol_slxdapproval', userdate($future->enrolstartdate)),
            $plugin->is_self_enrol_available($future)
        );

        $past = clone $instance;
        $past->enrolenddate = time() - DAYSECS;
        $this->assertSame(
            get_string('closed', 'enrol_slxdapproval', userdate($past->enrolenddate)),
            $plugin->is_self_enrol_available($past)
        );

        [$course, $full] = $this->create_course_with_instance(['customint1' => 1]);
        $this->assertTrue($plugin->is_self_enrol_available($full));
        $this->getDataGenerator()->enrol_user($this->getDataGenerator()->create_user()->id, $course->id, null, 'slxdapproval');
        $this->assertSame(get_string('noplacesleft', 'enrol_slxdapproval'), $plugin->is_self_enrol_available($full));
        $this->assertEmpty($plugin->get_info_icons([$full]));
        $this->assertCount(1, $plugin->get_info_icons([$instance, $full]));
    }

    /**
     * Can the current user request a place?
     */
    public function test_can_self_enrol(): void {
        global $DB;
        $this->resetAfterTest();
        $plugin = enrol_get_plugin('slxdapproval');
        [$course, $instance] = $this->create_course_with_instance();
        $user = $this->getDataGenerator()->create_user();

        $this->setGuestUser();
        $this->assertSame(get_string('noguestaccess', 'enrol'), $plugin->can_self_enrol($instance));

        $this->setUser($user);
        $this->assertTrue($plugin->can_self_enrol($instance));
        $this->assertTrue($plugin->show_enrolme_link($instance));
        $info = $plugin->get_enrol_info($instance);
        $this->assertSame('slxdapproval', $info->type);
        $this->assertTrue($info->status);

        $request = request::create_request($instance, $user->id);
        $this->assertSame(get_string('alreadyrequested', 'enrol_slxdapproval'), $plugin->can_self_enrol($instance));
        // Without checking the user, the request is still possible (used for the "enrol me" link).
        $this->assertTrue($plugin->can_self_enrol($instance, false));

        $this->setAdminUser();
        request::apply_action($request, request::ACTION_APPROVE, '', null, false);
        $this->setUser($user);
        $this->assertSame(get_string('alreadyenrolled', 'enrol_slxdapproval'), $plugin->can_self_enrol($instance));

        // Users without the request capability cannot ask for a place.
        $other = $this->getDataGenerator()->create_user();
        $userrole = $DB->get_field('role', 'id', ['shortname' => 'user']);
        assign_capability('enrol/slxdapproval:request', CAP_PROHIBIT, $userrole, \context_course::instance($course->id));
        $this->setUser($other);
        $this->assertSame(get_string('nopermission', 'enrol_slxdapproval'), $plugin->can_self_enrol($instance));
    }

    /**
     * Deleting the instance deletes its requests and their history.
     */
    public function test_delete_instance(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$course, $instance] = $this->create_course_with_instance();
        [, $other] = $this->create_course_with_instance();
        $user = $this->getDataGenerator()->create_user();
        $request = request::create_request($instance, $user->id);
        request::apply_action($request, request::ACTION_APPROVE, '', null, false);
        $otherrequest = request::create_request($other, $user->id);

        $plugin = enrol_get_plugin('slxdapproval');
        $this->assertTrue($plugin->can_delete_instance($instance));
        $this->assertTrue($plugin->can_hide_show_instance($instance));
        $plugin->delete_instance($instance);

        $this->assertFalse(is_enrolled(\context_course::instance($course->id), $user));
        $this->assertFalse($DB->record_exists('enrol_slxdapproval_req', ['id' => $request->id]));
        $this->assertFalse($DB->record_exists('enrol_slxdapproval_log', ['requestid' => $request->id]));
        $this->assertTrue($DB->record_exists('enrol_slxdapproval_req', ['id' => $otherrequest->id]));
    }

    /**
     * Validation of the instance form.
     */
    public function test_edit_instance_validation(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$course, $instance] = $this->create_course_with_instance();
        $context = \context_course::instance($course->id);
        $plugin = enrol_get_plugin('slxdapproval');
        $valid = [
            'name' => 'Staff enrolment',
            'status' => ENROL_INSTANCE_ENABLED,
            'customint1' => 10,
            'customint2' => 1,
            'customint3' => (int) $DB->get_field('role', 'id', ['shortname' => 'student']),
            'customint4' => 1,
            'enrolperiod' => 0,
            'enrolstartdate' => 0,
            'enrolenddate' => 0,
        ];
        $this->assertSame([], $plugin->edit_instance_validation($valid, [], $instance, $context));

        $errors = $plugin->edit_instance_validation(
            ['enrolstartdate' => time(), 'enrolenddate' => time() - DAYSECS, 'customint1' => -1] + $valid,
            [],
            $instance,
            $context
        );
        $this->assertArrayHasKey('enrolenddate', $errors);
        $this->assertArrayHasKey('customint1', $errors);

        $invalid = ['customint2' => 7, 'name' => str_repeat('x', 256)] + $valid;
        $errors = $plugin->edit_instance_validation($invalid, [], $instance, $context);
        $this->assertArrayHasKey('customint2', $errors);
        $this->assertArrayHasKey('name', $errors);
    }

    /**
     * Widget of the course enrolment page.
     */
    public function test_enrol_page_hook(): void {
        global $PAGE;
        $this->resetAfterTest();
        [$course, $instance] = $this->create_course_with_instance(['customtext1' => 'Places for the staff of the organisation']);
        $PAGE->set_url(new \moodle_url('/enrol/index.php', ['id' => $course->id]));
        $plugin = enrol_get_plugin('slxdapproval');

        // Not logged in: invitation to log in.
        $html = $plugin->enrol_page_hook($instance);
        $this->assertStringContainsString(get_string('loginrequired', 'enrol_slxdapproval'), $html);

        // Logged in: the message of the course and the request form.
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $html = $plugin->enrol_page_hook($instance);
        $this->assertStringContainsString('Places for the staff of the organisation', $html);
        $this->assertStringContainsString(get_string('requestintro', 'enrol_slxdapproval'), $html);
        $this->assertStringContainsString(get_string('requestplace', 'enrol_slxdapproval'), $html);

        // With a pending request: its state, no form.
        $request = request::create_request($instance, $user->id);
        $html = $plugin->enrol_page_hook($instance);
        $this->assertStringNotContainsString(get_string('requestplace', 'enrol_slxdapproval'), $html);
        $a = (object) ['date' => userdate($request->timecreated), 'decided' => '', 'reason' => '-'];
        $this->assertStringContainsString(get_string('yourrequest_pending', 'enrol_slxdapproval', $a), $html);

        // Closed instance and no request: the reason.
        $other = $this->getDataGenerator()->create_user();
        $this->setUser($other);
        $instance->status = ENROL_INSTANCE_DISABLED;
        $html = $plugin->enrol_page_hook($instance);
        $this->assertStringContainsString(get_string('notavailable', 'enrol_slxdapproval'), $html);
    }

    /**
     * Links to the requests page for the users that can see them.
     */
    public function test_navigation(): void {
        global $PAGE;
        $this->resetAfterTest();
        [$course, $instance] = $this->create_course_with_instance();
        $context = \context_course::instance($course->id);
        $PAGE->set_url(new \moodle_url('/course/view.php', ['id' => $course->id]));
        $plugin = enrol_get_plugin('slxdapproval');

        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($student);
        $node = new \navigation_node('test');
        enrol_slxdapproval_extend_navigation_course($node, $course, $context);
        $this->assertFalse($node->find('enrol_slxdapproval_requests', \navigation_node::TYPE_SETTING));

        $this->setAdminUser();
        enrol_slxdapproval_extend_navigation_course($node, $course, $context);
        $this->assertNotEmpty($node->find('enrol_slxdapproval_requests', \navigation_node::TYPE_SETTING));

        $icons = $plugin->get_action_icons($instance);
        $this->assertStringContainsString('/enrol/slxdapproval/manage.php', implode('', $icons));
    }
}
