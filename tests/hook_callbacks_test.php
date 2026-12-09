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
 * Tests of the hook callbacks.
 *
 * @package    enrol_slxdapproval
 * @category   test
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_slxdapproval\hook_callbacks
 */
final class hook_callbacks_test extends \advanced_testcase {
    /**
     * Suspending and reactivating an enrolment from outside the plugin updates the request.
     */
    public function test_external_suspend_and_reactivate(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $instance = $this->getDataGenerator()->get_plugin_generator('enrol_slxdapproval')->create_instance($course);
        $user = $this->getDataGenerator()->create_user();
        $teacher = $this->getDataGenerator()->create_user();
        $request = request::create_request($instance, $user->id);
        $this->setAdminUser();
        request::apply_action($request, request::ACTION_APPROVE, '', null, false);

        // As from the participants page.
        $this->setUser($teacher);
        $plugin = enrol_get_plugin('slxdapproval');
        $plugin->update_user_enrol($instance, $user->id, ENROL_USER_SUSPENDED);
        $request = request::get_request($instance->id, $user->id);
        $this->assertSame(request::STATUS_SUSPENDED, $request->status);
        $this->assertSame(get_string('externalchange', 'enrol_slxdapproval'), $request->reason);
        $this->assertEquals($teacher->id, $request->decidedby);

        $plugin->update_user_enrol($instance, $user->id, ENROL_USER_ACTIVE);
        $this->assertSame(request::STATUS_APPROVED, request::get_request($instance->id, $user->id)->status);

        // Changing only the dates does not change the request.
        $plugin->update_user_enrol($instance, $user->id, null, 0, time() + WEEKSECS);
        $this->assertCount(4, request::get_history($request->id));

        $plugin->unenrol_user($instance, $user->id);
        $request = request::get_request($instance->id, $user->id);
        $this->assertSame(request::STATUS_CANCELLED, $request->status);
        $this->assertSame(get_string('externalunenrol', 'enrol_slxdapproval'), $request->reason);
    }

    /**
     * Changes of the plugin itself and of other enrolment methods are ignored.
     */
    public function test_ignored_changes(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $instance = $this->getDataGenerator()->get_plugin_generator('enrol_slxdapproval')->create_instance($course);
        $user = $this->getDataGenerator()->create_user();
        $request = request::create_request($instance, $user->id);
        $this->setAdminUser();
        request::apply_action($request, request::ACTION_APPROVE, '', null, false);
        request::apply_action($request, request::ACTION_SUSPEND, 'Motivo', null, false);
        // Only the decision is in the history: the hooks ignored the changes made by the plugin.
        $this->assertCount(3, request::get_history($request->id));
        $this->assertSame('Motivo', request::get_request($instance->id, $user->id)->reason);

        // A manual enrolment of the same user is not related to the request.
        $this->getDataGenerator()->enrol_user($user->id, $course->id, 'student', 'manual');
        $manual = enrol_get_plugin('manual');
        $manualinstance = array_values(array_filter(
            enrol_get_instances($course->id, true),
            fn($i) => $i->enrol === 'manual'
        ))[0];
        $manual->update_user_enrol($manualinstance, $user->id, ENROL_USER_SUSPENDED);
        $manual->unenrol_user($manualinstance, $user->id);
        $this->assertCount(3, request::get_history($request->id));
        $this->assertSame(request::STATUS_SUSPENDED, request::get_request($instance->id, $user->id)->status);
    }

    /**
     * The site-wide requests page is added to the primary navigation of the validators.
     */
    public function test_primary_extend(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->getDataGenerator()->get_plugin_generator('enrol_slxdapproval')->enable_plugin();
        $validator = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->role_assign('manager', $validator->id, \context_system::instance()->id);
        $user = $this->getDataGenerator()->create_user();

        $PAGE = new \moodle_page();
        $PAGE->set_url('/');

        $this->setUser($user);
        $primary = new \core\navigation\views\primary($PAGE);
        hook_callbacks::primary_extend(new \core\hook\navigation\primary_extend($primary));
        $this->assertFalse($primary->find('enrol_slxdapproval_requests', \navigation_node::TYPE_CUSTOM));

        $this->setUser($validator);
        $primary = new \core\navigation\views\primary($PAGE);
        hook_callbacks::primary_extend(new \core\hook\navigation\primary_extend($primary));
        $node = $primary->find('enrol_slxdapproval_requests', \navigation_node::TYPE_CUSTOM);
        $this->assertNotEmpty($node);
        $this->assertSame('/enrol/slxdapproval/manage.php', $node->action->out_as_local_url(false));

        // Nothing when the enrolment method is disabled.
        \core\plugininfo\enrol::enable_plugin('slxdapproval', 0);
        $primary = new \core\navigation\views\primary($PAGE);
        hook_callbacks::primary_extend(new \core\hook\navigation\primary_extend($primary));
        $this->assertFalse($primary->find('enrol_slxdapproval_requests', \navigation_node::TYPE_CUSTOM));
    }
}
