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

declare(strict_types=1);

namespace enrol_slxdapproval\reportbuilder\datasource;

use core_reportbuilder_generator;
use core_reportbuilder\local\filters\select;
use core_reportbuilder\tests\core_reportbuilder_testcase;
use enrol_slxdapproval\request;

/**
 * Tests of the report builder source of the enrolment requests.
 *
 * @package    enrol_slxdapproval
 * @category   test
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_slxdapproval\reportbuilder\datasource\requests
 * @covers     \enrol_slxdapproval\reportbuilder\local\entities\request
 */
final class requests_test extends core_reportbuilder_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        request::reset_caches();
    }

    /**
     * Two courses with an instance of the plugin, an approved request with comment and reason and a pending one.
     *
     * @return array [course one, course two, applicant one, applicant two, validator]
     */
    protected function create_requests(): array {
        $generator = $this->getDataGenerator();
        $plugingenerator = $generator->get_plugin_generator('enrol_slxdapproval');
        $courseone = $generator->create_course(['fullname' => 'Course one']);
        $coursetwo = $generator->create_course(['fullname' => 'Course two']);
        $instanceone = $plugingenerator->create_instance($courseone, ['customint4' => 0]);
        $instancetwo = $plugingenerator->create_instance($coursetwo, ['customint4' => 0]);
        $ana = $generator->create_user(['firstname' => 'Ana', 'lastname' => 'Alba']);
        $luis = $generator->create_user(['firstname' => 'Luis', 'lastname' => 'Llano']);
        $validator = $generator->create_user(['firstname' => 'Vera', 'lastname' => 'Valid']);

        $request = request::create_request($instanceone, (int) $ana->id, 'Please');
        request::apply_action($request, request::ACTION_APPROVE, 'Fine', (int) $validator->id, false);
        request::create_request($instancetwo, (int) $luis->id);
        // The source only shows the requests the current user can see: the administrator sees them all.
        $this->setAdminUser();

        return [$courseone, $coursetwo, $ana, $luis, $validator];
    }

    /**
     * Default report: one row per request, newest first.
     */
    public function test_datasource_default(): void {
        $this->resetAfterTest();
        $this->create_requests();

        /** @var core_reportbuilder_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('core_reportbuilder');
        $report = $generator->create_report(['name' => 'Requests', 'source' => requests::class, 'default' => 1]);

        $content = $this->get_custom_report_content($report->get('id'));
        $this->assertCount(2, $content);
        $statuses = array_column(array_map('array_values', $content), 2);
        sort($statuses);
        $this->assertEquals([get_string('status_approved', 'enrol_slxdapproval'),
            get_string('status_pending', 'enrol_slxdapproval')], $statuses);
    }

    /**
     * Columns of the request, the applicant and the person who decides.
     */
    public function test_datasource_non_default_columns(): void {
        $this->resetAfterTest();
        [$courseone] = $this->create_requests();

        /** @var core_reportbuilder_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('core_reportbuilder');
        $report = $generator->create_report(['name' => 'Requests', 'source' => requests::class, 'default' => 0]);
        $columns = ['course:fullname', 'course_category:name', 'user:fullname', 'request:status', 'request:comment',
            'request:reason', 'decider:fullname'];
        foreach ($columns as $uniqueidentifier) {
            $generator->create_column([
                'reportid' => $report->get('id'),
                'uniqueidentifier' => $uniqueidentifier,
                'sortenabled' => $uniqueidentifier === 'course:fullname',
            ]);
        }

        $content = $this->get_custom_report_content($report->get('id'));
        $this->assertCount(2, $content);
        $this->assertEquals([
            'Course one',
            get_string('defaultcategoryname'),
            'Ana Alba',
            get_string('status_approved', 'enrol_slxdapproval'),
            'Please',
            'Fine',
            'Vera Valid',
        ], array_values($content[0]));
        $this->assertEquals('Course two', array_values($content[1])[0]);
        $this->assertEquals(get_string('status_pending', 'enrol_slxdapproval'), array_values($content[1])[3]);
        $this->assertEquals('', array_values($content[1])[6]);
    }

    /**
     * The state filter.
     */
    public function test_datasource_status_filter(): void {
        $this->resetAfterTest();
        $this->create_requests();

        /** @var core_reportbuilder_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('core_reportbuilder');
        $report = $generator->create_report(['name' => 'Requests', 'source' => requests::class, 'default' => 0]);
        $generator->create_column(['reportid' => $report->get('id'), 'uniqueidentifier' => 'user:fullname']);
        $generator->create_filter(['reportid' => $report->get('id'), 'uniqueidentifier' => 'request:status']);

        $content = $this->get_custom_report_content($report->get('id'), 30, [
            'request:status_operator' => select::EQUAL_TO,
            'request:status_value' => request::STATUS_PENDING,
        ]);
        $this->assertEquals([['Luis Llano']], array_map('array_values', $content));
    }

    /**
     * Only the requests of the courses where the current user can see them.
     */
    public function test_datasource_capability(): void {
        $this->resetAfterTest();
        [$courseone] = $this->create_requests();

        /** @var core_reportbuilder_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('core_reportbuilder');
        $report = $generator->create_report(['name' => 'Requests', 'source' => requests::class, 'default' => 0]);
        $generator->create_column(['reportid' => $report->get('id'), 'uniqueidentifier' => 'course:fullname']);

        // A manager of course one only.
        $manager = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->role_assign('manager', $manager->id, \context_course::instance($courseone->id)->id);
        $this->setUser($manager);
        $this->assertEquals([['Course one']], array_map('array_values', $this->get_custom_report_content($report->get('id'))));

        // Somebody without the capability.
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertCount(0, $this->get_custom_report_content($report->get('id')));
    }

    /**
     * Every column, aggregation and condition of the source can be used.
     */
    public function test_stress_datasource(): void {
        $this->resetAfterTest();
        $this->create_requests();

        $this->datasource_stress_test_columns(requests::class);
        $this->datasource_stress_test_columns_aggregation(requests::class);
        $this->datasource_stress_test_conditions(requests::class, 'request:status');
    }
}
