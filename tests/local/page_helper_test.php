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

namespace enrol_slxdapproval\local;

use enrol_slxdapproval\request;

/**
 * Tests of the helpers of the management pages.
 *
 * @package    enrol_slxdapproval
 * @category   test
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_slxdapproval\local\page_helper
 */
final class page_helper_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        request::reset_caches();
    }

    /**
     * Filters, URL parameters and form data.
     */
    public function test_filters(): void {
        $this->assertSame(
            ['courseid' => 0, 'status' => -1, 'datefrom' => 0, 'dateto' => 0, 'search' => ''],
            page_helper::get_filters_from_params()
        );

        // The pending state (0) is kept; "all" (-1) and empty values are dropped.
        $this->assertSame(['status' => 0], page_helper::filters_to_params(['courseid' => 0, 'status' => 0, 'search' => '']));
        $this->assertSame(['courseid' => 3], page_helper::filters_to_params(['courseid' => 3, 'status' => -1]));

        $day = make_timestamp(2026, 10, 1);
        $params = page_helper::get_params_from_form((object) [
            'courseid' => '3',
            'status' => '1',
            'datefrom' => $day,
            'dateto' => $day,
            'search' => '  ana ',
        ]);
        // The "to" date includes the whole day.
        $expected = ['courseid' => 3, 'status' => 1, 'datefrom' => $day, 'dateto' => $day + DAYSECS, 'search' => 'ana'];
        $this->assertSame($expected, $params);
        $this->assertSame($day, page_helper::get_form_data($params)['dateto']);
        $this->assertSame(['status' => -1], page_helper::get_form_data(['status' => -1]));
        $this->assertSame([], page_helper::get_params_from_form((object) []));
    }

    /**
     * The export rows have the same columns as the headers.
     */
    public function test_export(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Igualdad']);
        $instance = $this->getDataGenerator()->get_plugin_generator('enrol_slxdapproval')->create_instance($course);
        $user = $this->getDataGenerator()->create_user(['firstname' => 'Ana', 'lastname' => 'García']);
        $validator = $this->getDataGenerator()->create_user(['firstname' => 'Vera', 'lastname' => 'Valid']);
        $request = request::create_request($instance, $user->id, 'Comentario');
        request::apply_action($request, request::ACTION_DENY, 'Sin plazas', $validator->id, false);

        $rows = request::get_requests([]);
        $row = page_helper::export_row(reset($rows));
        $this->assertSame(array_keys(page_helper::export_columns()), array_keys($row));
        $this->assertSame('Igualdad', $row['course']);
        $this->assertSame('Ana García', $row['fullname']);
        $this->assertSame(get_string('status_denied', 'enrol_slxdapproval'), $row['status']);
        $this->assertSame('Vera Valid', $row['decidedby']);
        $this->assertSame('Sin plazas', $row['reason']);
        $this->assertSame('Comentario', $row['applicantcomment']);
        // Without a staff cohort the staff column is not exported.
        $this->assertArrayNotHasKey('staff', $row);

        set_config('staffcohort', 'staff', 'enrol_slxdapproval');
        $rows = request::get_requests([]);
        $row = page_helper::export_row(reset($rows));
        $this->assertSame(array_keys(page_helper::export_columns()), array_keys($row));
        $this->assertSame(get_string('no'), $row['staff']);

        // Without profile fields configured their columns are not exported; once configured they are,
        // under the field's own name.
        $this->assertArrayNotHasKey('nationalid', $row);
        $this->getDataGenerator()->create_custom_profile_field(
            ['shortname' => 'passport', 'name' => 'Passport', 'datatype' => 'text']
        );
        global $CFG;
        require_once($CFG->dirroot . '/user/profile/lib.php');
        profile_save_data((object) ['id' => $user->id, 'profile_field_passport' => 'X1234567']);
        set_config('nationalidfield', 'passport', 'enrol_slxdapproval');
        $columns = page_helper::export_columns();
        $this->assertSame('Passport', $columns['nationalid']);
        $this->assertArrayNotHasKey('accesstype', $columns);
        $rows = request::get_requests([]);
        $row = page_helper::export_row(reset($rows));
        $this->assertSame(array_keys($columns), array_keys($row));
        $this->assertSame('X1234567', $row['nationalid']);
    }

    /**
     * Access to the management pages.
     */
    public function test_setup(): void {
        global $PAGE;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $url = new \moodle_url('/enrol/slxdapproval/manage.php');

        $this->setAdminUser();
        $context = page_helper::setup($url, 0, true, 'Title');
        $this->assertEquals(\context_system::instance(), $context);
        $this->assertSame('report', $PAGE->pagelayout);

        $PAGE = new \moodle_page();
        $context = page_helper::setup($url, (int) $course->id, false, 'Title');
        $this->assertEquals(\context_course::instance($course->id), $context);

        // A student cannot see the requests.
        $PAGE = new \moodle_page();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($student);
        $this->expectException(\required_capability_exception::class);
        page_helper::setup($url, (int) $course->id, false, 'Title');
    }
}
