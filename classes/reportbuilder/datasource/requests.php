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

use context_system;
use core\lang_string;
use core_course\reportbuilder\local\entities\course_category;
use core_reportbuilder\datasource;
use core_reportbuilder\local\entities\{course, user};
use enrol_slxdapproval\reportbuilder\local\entities\request;

/**
 * Report builder source of the enrolment requests: the request, its course and category, the applicant (with the
 * custom profile fields) and the person who took the last decision.
 *
 * Only the requests of the courses where the viewing user has enrol/slxdapproval:viewrequests are included, the same
 * rule as the requests page of the plugin.
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class requests extends datasource {
    #[\Override]
    public static function get_name(): string {
        return get_string('datasource_requests', 'enrol_slxdapproval');
    }

    #[\Override]
    protected function initialise(): void {
        $requestentity = new request();
        $req = $requestentity->get_table_alias('enrol_slxdapproval_req');
        $this->set_main_table('enrol_slxdapproval_req', $req);
        $this->add_entity($requestentity);

        // Course and its category.
        $courseentity = new course();
        $course = $courseentity->get_table_alias('course');
        $this->add_entity($courseentity->add_join("JOIN {course} {$course} ON {$course}.id = {$req}.courseid"));

        $categoryentity = new course_category();
        $category = $categoryentity->get_table_alias('course_categories');
        $this->add_entity($categoryentity
            ->add_joins($courseentity->get_joins())
            ->add_join("JOIN {course_categories} {$category} ON {$category}.id = {$course}.category"));

        // Applicant (deleted users are left out: their requests are deleted with them).
        $userentity = new user();
        $user = $userentity->get_table_alias('user');
        $this->add_entity($userentity);
        $this->add_join("JOIN {user} {$user} ON {$user}.id = {$req}.userid");
        $this->add_base_condition_simple("{$user}.deleted", 0);

        // Person who took the last decision (none for pending requests or decisions of the system).
        $deciderentity = (new user())
            ->set_entity_name('decider')
            ->set_entity_title(new lang_string('col_decidedby', 'enrol_slxdapproval'));
        $decider = $deciderentity->get_table_alias('user');
        $this->add_entity($deciderentity->add_join("LEFT JOIN {user} {$decider} ON {$decider}.id = {$req}.decidedby"));

        $this->add_capability_condition($req);

        $this->add_all_from_entities();
    }

    /**
     * Limit the requests to the courses where the current user can see them.
     *
     * @param string $req Alias of the requests table.
     */
    protected function add_capability_condition(string $req): void {
        global $USER;

        if (has_capability('enrol/slxdapproval:viewrequests', context_system::instance())) {
            return;
        }
        $courses = get_user_capability_course('enrol/slxdapproval:viewrequests', $USER->id, false) ?: [];
        if (!$courses) {
            $this->add_base_condition_sql('1 = 0');
            return;
        }
        $courseids = array_map(fn($course) => (int) $course->id, $courses);
        $this->add_base_condition_sql("{$req}.courseid IN (" . implode(',', $courseids) . ')');
    }

    #[\Override]
    public function get_default_columns(): array {
        return [
            'course:coursefullnamewithlink',
            'user:fullnamewithlink',
            'request:status',
            'request:timecreated',
            'request:timedecided',
            'decider:fullname',
        ];
    }

    #[\Override]
    public function get_default_column_sorting(): array {
        return ['request:timecreated' => SORT_DESC];
    }

    #[\Override]
    public function get_default_filters(): array {
        return ['course:courseselector', 'request:status', 'request:timecreated', 'user:fullname'];
    }

    #[\Override]
    public function get_default_conditions(): array {
        return ['course_category:name'];
    }
}
