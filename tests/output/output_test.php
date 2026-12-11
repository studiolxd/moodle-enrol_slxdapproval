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

namespace enrol_slxdapproval\output;

use enrol_slxdapproval\request;
use moodle_url;

/**
 * Tests of the output classes (data for the templates and rendering).
 *
 * @package    enrol_slxdapproval
 * @category   test
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_slxdapproval\output\status_badge
 * @covers     \enrol_slxdapproval\output\page_links
 * @covers     \enrol_slxdapproval\output\status_summary
 * @covers     \enrol_slxdapproval\output\requests_table
 * @covers     \enrol_slxdapproval\output\request_history
 * @covers     \enrol_slxdapproval\output\counts_report
 * @covers     \enrol_slxdapproval\output\request_widget
 * @covers     \enrol_slxdapproval\output\email
 */
final class output_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        request::reset_caches();
    }

    /**
     * Renderer used by the tests.
     *
     * @return \renderer_base
     */
    protected function renderer(): \renderer_base {
        global $PAGE;
        return $PAGE->get_renderer('core');
    }

    /**
     * Creates a course with an instance and three requests: pending, approved and denied.
     *
     * @return array [course, instance, requests by key, validator]
     */
    protected function create_requests(): array {
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Course A & B']);
        $instance = $this->getDataGenerator()->get_plugin_generator('enrol_slxdapproval')->create_instance($course);
        $validator = $this->getDataGenerator()->create_user(['firstname' => 'Val', 'lastname' => 'Idator']);
        $requests = [];
        foreach (['pending', 'approved', 'denied'] as $key) {
            $user = $this->getDataGenerator()->create_user(['firstname' => ucfirst($key), 'lastname' => 'User',
                'email' => "{$key}@example.com"]);
            $requests[$key] = request::create_request($instance, $user->id, $key === 'pending' ? 'Comment <b>' : '');
        }
        $requests['approved'] = request::apply_action($requests['approved'], request::ACTION_APPROVE, '', $validator->id, false);
        $requests['denied'] = request::apply_action($requests['denied'], request::ACTION_DENY, 'No places', $validator->id, false);
        return [$course, $instance, $requests, $validator];
    }

    /**
     * Badges of the states.
     */
    public function test_status_badge(): void {
        $data = (new status_badge(request::STATUS_APPROVED))->export_for_template($this->renderer());
        $this->assertSame('bg-success', $data['classes']);
        $this->assertSame(get_string('status_approved', 'enrol_slxdapproval'), $data['name']);
        $this->assertSame('bg-warning text-dark', (new status_badge('0'))->export_for_template($this->renderer())['classes']);

        $html = $this->renderer()->render(new status_badge(request::STATUS_DENIED));
        $this->assertStringContainsString('class="badge bg-danger"', $html);
        $this->assertStringContainsString(get_string('status_denied', 'enrol_slxdapproval'), $html);
    }

    /**
     * Description and links of the management pages.
     */
    public function test_page_links(): void {
        $this->resetAfterTest();
        $links = new page_links([
            [new moodle_url('/enrol/slxdapproval/report.php'), 'Report'],
            [new moodle_url('/enrol/slxdapproval/manage.php'), 'All'],
        ], 'Description');
        $data = $links->export_for_template($this->renderer());
        $this->assertTrue($data['hasdescription']);
        $this->assertCount(2, $data['links']);
        $this->assertTrue($data['links'][0]['first']);
        $this->assertFalse($data['links'][1]['first']);

        $html = $this->renderer()->render($links);
        $this->assertStringContainsString('<p>Description</p>', $html);
        $this->assertStringContainsString(
            '</a> · <a href="https://www.example.com/moodle/enrol/slxdapproval/manage.php">All</a>',
            $html
        );
        $this->assertStringNotContainsString('<p>', $this->renderer()->render(new page_links([])));
    }

    /**
     * State summary: one button per state plus "all", the active one highlighted.
     */
    public function test_status_summary(): void {
        $this->resetAfterTest();
        $counts = [request::STATUS_PENDING => 2, request::STATUS_APPROVED => 1];
        $summary = new status_summary($counts, request::STATUS_PENDING, ['courseid' => 5, 'status' => 0]);
        $data = $summary->export_for_template($this->renderer());
        $this->assertCount(count(request::get_statuses()) + 1, $data['items']);
        $this->assertSame(3, $data['items'][0]['count']);
        $this->assertFalse($data['items'][0]['active']);
        $this->assertStringNotContainsString('status', $data['items'][0]['url']);
        $pending = array_values(array_filter($data['items'], fn($i) => $i['active']));
        $this->assertCount(1, $pending);
        $this->assertSame(2, $pending[0]['count']);

        $html = $this->renderer()->render($summary);
        $this->assertStringContainsString('btn-primary', $html);
        $this->assertStringContainsString(get_string('allstatuses', 'enrol_slxdapproval') . ' (3)', $html);
    }

    /**
     * Requests table: rows, escaping, staff column and bulk form.
     */
    public function test_requests_table(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        [$course, , $requests] = $this->create_requests();
        $rows = request::get_requests(['courseid' => $course->id, 'status' => -1]);
        $action = new moodle_url('/enrol/slxdapproval/manage.php', ['courseid' => $course->id]);

        $table = new requests_table($rows, true, true, $action, '<nav>paging</nav>');
        $data = $table->export_for_template($this->renderer());
        $this->assertCount(3, $data['rows']);
        $this->assertFalse($data['showstaff']);
        // No profile fields configured: their columns are hidden.
        $this->assertSame('', $data['idfield']);
        $this->assertSame('', $data['accessfield']);
        $this->assertCount(count(request::get_action_names()), $data['actions']);
        $byid = array_column($data['rows'], null, 'id');
        $denied = $byid[$requests['denied']->id];
        $this->assertTrue($denied['decided']);
        $this->assertSame('No places', $denied['reason']);
        $this->assertSame('Val Idator', $denied['decidedby']);
        $this->assertSame('bg-danger', $denied['status']['classes']);
        $this->assertFalse($byid[$requests['pending']->id]['decided']);

        $html = $this->renderer()->render($table);
        $this->assertStringContainsString('id="enrol_slxdapproval_bulkform"', $html);
        $this->assertStringContainsString('name="requestids[]"', $html);
        $this->assertStringContainsString('Comment &lt;b&gt;', $html);
        $this->assertStringContainsString('Course A &amp; B', $html);
        $this->assertStringContainsString('<nav>paging</nav>', $html);
        $this->assertStringNotContainsString(get_string('col_staff', 'enrol_slxdapproval'), $html);

        // Read-only list of a course, with the staff column.
        set_config('staffcohort', 'staff', 'enrol_slxdapproval');
        request::reset_caches();
        $html = $this->renderer()->render(new requests_table($rows, false, false, $action));
        $this->assertStringNotContainsString('<form', $html);
        $this->assertStringNotContainsString('requestids[]', $html);
        $this->assertStringContainsString(get_string('col_staff', 'enrol_slxdapproval'), $html);
        $this->assertStringNotContainsString('<th class="header" scope="col">' . get_string('course') . '</th>', $html);
    }

    /**
     * History of a request.
     */
    public function test_request_history(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        [$course, , $requests] = $this->create_requests();
        $request = $requests['denied'];
        $user = \core_user::get_user($request->userid);
        $history = new request_history($request, $user, $course, new moodle_url('/enrol/slxdapproval/manage.php'));
        $data = $history->export_for_template($this->renderer());
        $this->assertSame('Denied User', $data['fullname']);
        $this->assertCount(2, $data['logs']);
        $this->assertFalse($data['logs'][0]['hasoldstatus']);
        $this->assertTrue($data['logs'][1]['hasoldstatus']);
        $this->assertSame('No places', $data['logs'][1]['note']);
        $this->assertSame('Val Idator', $data['logs'][1]['actor']);

        $html = $this->renderer()->render($history);
        $this->assertStringContainsString('Denied User (denied@example.com)', $html);
        $this->assertStringContainsString('<td class="cell">-</td>', $html);
        $this->assertStringContainsString(get_string('statushistory', 'enrol_slxdapproval'), $html);
        $this->assertStringContainsString(get_string('back'), $html);
    }

    /**
     * Report by course and state, with links only for the figures other than 0.
     */
    public function test_counts_report(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        [$course] = $this->create_requests();
        $rows = request::get_counts_by_course(['courseid' => $course->id]);
        $report = new counts_report($rows, ['datefrom' => 0, 'dateto' => 0, 'search' => ''], false);
        $data = $report->export_for_template($this->renderer());
        $this->assertCount(count(request::get_statuses()), $data['statuses']);
        $this->assertCount(1, $data['rows']);
        $this->assertSame(3, $data['total']);
        $this->assertSame(3, $data['rows'][0]['total']['n']);
        $this->assertNotNull($data['rows'][0]['total']['url']);
        $zeros = array_filter($data['rows'][0]['figures'], fn($f) => $f['n'] === 0);
        $this->assertNotEmpty($zeros);
        foreach ($zeros as $figure) {
            $this->assertNull($figure['url']);
        }

        $html = $this->renderer()->render($report);
        $this->assertStringContainsString('<strong>3</strong>', $html);
        $this->assertStringContainsString('status=0', $html);
    }

    /**
     * Body of the request block of the enrolment page.
     */
    public function test_request_widget(): void {
        $html = $this->renderer()->render(new request_widget('<p>Course message</p>', 'Intro', '<form id="f"></form>'));
        $this->assertStringContainsString('<div class="enrol_slxdapproval_message mb-3"><p>Course message</p></div>', $html);
        $this->assertStringContainsString('<p>Intro</p>', $html);
        $this->assertStringContainsString('<form id="f"></form>', $html);
        $html = $this->renderer()->render(new request_widget('', 'Intro', ''));
        $this->assertStringNotContainsString('enrol_slxdapproval_message', $html);
    }

    /**
     * E-mail: HTML and plain text versions from the same context.
     */
    public function test_email(): void {
        $this->resetAfterTest();
        $email = new email([
            'type' => 'denied',
            'heading' => 'Request denied',
            'body' => "Hello Ana,\n\nYour request for <Course> has been denied.\r\n\r\nReason: none",
            'buttonurl' => 'https://example.com/enrol/index.php?id=2&x=1',
            'buttontext' => 'Check my request',
            'footer' => 'Footer with a <a href="https://example.com/prefs">link</a>.',
            'request' => ['user' => 'Ana', 'status' => 'denied'],
        ]);
        $data = $email->export_for_template($this->renderer());
        $this->assertCount(3, $data['paragraphs']);
        $this->assertSame(email::DEFAULT_COLOR, $data['color']);
        $this->assertSame('denied', $data['request']['status']);

        $html = $email->render_html($this->renderer());
        $this->assertStringContainsString('Request denied</h1>', $html);
        $this->assertStringContainsString('<p>Your request for &lt;Course&gt; has been denied.</p>', $html);
        $this->assertStringContainsString('href="https://example.com/enrol/index.php?id=2&amp;x=1"', $html);
        $this->assertStringContainsString('>Check my request</a>', $html);
        $this->assertStringContainsString('<a href="https://example.com/prefs">link</a>', $html);
        $this->assertStringContainsString('background-color:' . email::DEFAULT_COLOR, $html);

        $text = $email->render_text($this->renderer());
        $this->assertStringStartsWith("Hello Ana,\n\nYour request for <Course> has been denied.\n\nReason: none\n\n", $text);
        $this->assertStringContainsString('Check my request: https://example.com/enrol/index.php?id=2&x=1', $text);
        $this->assertStringContainsString('Footer with a link', $text);
        $this->assertStringNotContainsString('<a', $text);

        // The colour comes from the setting; invalid values fall back to the default.
        set_config('emailcolor', '#3f5c99', 'enrol_slxdapproval');
        $this->assertStringContainsString('background-color:#3f5c99', $email->render_html($this->renderer()));
        set_config('emailcolor', 'red;x', 'enrol_slxdapproval');
        $this->assertSame(email::DEFAULT_COLOR, email::get_color());
    }
}
