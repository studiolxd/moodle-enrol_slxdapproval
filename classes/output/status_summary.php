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
use renderer_base;

/**
 * Buttons with the number of requests in each state, which filter the list by state.
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class status_summary implements \renderable, \templatable {
    /** @var array Number of requests by state. */
    protected array $counts;

    /** @var int State filter in use (-1 = all). */
    protected int $current;

    /** @var array URL parameters of the other filters. */
    protected array $params;

    /**
     * Constructor.
     *
     * @param array $counts state => number of requests
     * @param int $current state filter in use (-1 = all)
     * @param array $params URL parameters of the list without the state
     */
    public function __construct(array $counts, int $current, array $params) {
        $this->counts = $counts;
        $this->current = $current;
        unset($params['status']);
        $this->params = $params;
    }

    /**
     * Data for the template.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $items = [[
            'url' => (new moodle_url('/enrol/slxdapproval/manage.php', $this->params))->out(false),
            'name' => get_string('allstatuses', 'enrol_slxdapproval'),
            'count' => array_sum($this->counts),
            'active' => $this->current < 0,
        ]];
        foreach (request::get_statuses() as $status => $name) {
            $items[] = [
                'url' => (new moodle_url('/enrol/slxdapproval/manage.php', $this->params + ['status' => $status]))->out(false),
                'name' => $name,
                'count' => (int) ($this->counts[$status] ?? 0),
                'active' => $this->current === $status,
            ];
        }
        return ['items' => $items];
    }
}
