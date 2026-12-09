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

namespace enrol_slxdapproval\reportbuilder\local\entities;

use core\lang_string;
use core_reportbuilder\local\entities\base;
use core_reportbuilder\local\filters\{date, select, text};
use core_reportbuilder\local\helpers\format;
use core_reportbuilder\local\report\{column, filter};
use enrol_slxdapproval\request as request_helper;

/**
 * Report builder entity of an enrolment request (state, dates, applicant comment and reason of the decision).
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class request extends base {
    #[\Override]
    protected function get_default_tables(): array {
        return ['enrol_slxdapproval_req'];
    }

    #[\Override]
    protected function get_default_entity_title(): lang_string {
        return new lang_string('entityrequest', 'enrol_slxdapproval');
    }

    #[\Override]
    public function initialise(): base {
        foreach ($this->get_all_columns() as $column) {
            $this->add_column($column);
        }

        // All filters are also available as conditions.
        foreach ($this->get_all_filters() as $filter) {
            $this->add_filter($filter)->add_condition($filter);
        }

        return $this;
    }

    /**
     * Columns of the entity.
     *
     * @return column[]
     */
    protected function get_all_columns(): array {
        $req = $this->get_table_alias('enrol_slxdapproval_req');

        $columns[] = (new column('status', new lang_string('col_status', 'enrol_slxdapproval'), $this->get_entity_name()))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_INTEGER)
            ->add_field("{$req}.status")
            ->set_is_sortable(true)
            ->add_callback(static fn($status): string => $status === null ? '' : request_helper::get_status_name($status));

        foreach (['timecreated', 'timedecided'] as $field) {
            $columns[] = (new column($field, new lang_string('col_' . $field, 'enrol_slxdapproval'), $this->get_entity_name()))
                ->add_joins($this->get_joins())
                ->set_type(column::TYPE_TIMESTAMP)
                ->add_field("{$req}.{$field}")
                ->set_is_sortable(true)
                ->add_callback([format::class, 'userdate']);
        }

        // Days between the request and the last decision.
        $columns[] = (new column(
            'daystodecide',
            new lang_string('col_daystodecide', 'enrol_slxdapproval'),
            $this->get_entity_name()
        ))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_FLOAT)
            ->add_field("CASE WHEN {$req}.timedecided IS NULL OR {$req}.timedecided = 0 THEN NULL
                              ELSE ({$req}.timedecided - {$req}.timecreated) / 86400.0 END", 'daystodecide')
            ->set_is_sortable(true)
            ->add_callback(static fn($days): string => $days === null ? '' : format_float((float) $days, 1));

        // Plain texts written by the applicant and by the person who decides.
        foreach (['comment' => 'col_applicantcomment', 'reason' => 'col_reason'] as $field => $string) {
            $columns[] = (new column($field, new lang_string($string, 'enrol_slxdapproval'), $this->get_entity_name()))
                ->add_joins($this->get_joins())
                ->set_type(column::TYPE_LONGTEXT)
                ->add_field("{$req}.{$field}")
                ->add_callback(static fn(?string $text): string => $text === null ? '' : nl2br(s($text)));
        }

        return $columns;
    }

    /**
     * Filters (and conditions) of the entity.
     *
     * @return filter[]
     */
    protected function get_all_filters(): array {
        $req = $this->get_table_alias('enrol_slxdapproval_req');

        $filters[] = (new filter(
            select::class,
            'status',
            new lang_string('col_status', 'enrol_slxdapproval'),
            $this->get_entity_name(),
            "{$req}.status"
        ))
            ->add_joins($this->get_joins())
            ->set_options_callback(static fn(): array => request_helper::get_statuses());

        foreach (['timecreated', 'timedecided'] as $field) {
            $filters[] = (new filter(
                date::class,
                $field,
                new lang_string('col_' . $field, 'enrol_slxdapproval'),
                $this->get_entity_name(),
                "{$req}.{$field}"
            ))
                ->add_joins($this->get_joins())
                ->set_limited_operators([
                    date::DATE_ANY,
                    date::DATE_NOT_EMPTY,
                    date::DATE_EMPTY,
                    date::DATE_RANGE,
                    date::DATE_LAST,
                    date::DATE_CURRENT,
                ]);
        }

        foreach (['comment' => 'col_applicantcomment', 'reason' => 'col_reason'] as $field => $string) {
            $filters[] = (new filter(
                text::class,
                $field,
                new lang_string($string, 'enrol_slxdapproval'),
                $this->get_entity_name(),
                "{$req}.{$field}"
            ))
                ->add_joins($this->get_joins());
        }

        return $filters;
    }
}
