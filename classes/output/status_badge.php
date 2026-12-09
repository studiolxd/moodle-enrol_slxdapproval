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
use renderer_base;

/**
 * Badge with the name of a request state.
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class status_badge implements \renderable, \templatable {
    /** @var array Bootstrap classes of each state. */
    const CLASSES = [
        request::STATUS_PENDING => 'bg-warning text-dark',
        request::STATUS_REVIEW => 'bg-info text-dark',
        request::STATUS_APPROVED => 'bg-success',
        request::STATUS_DENIED => 'bg-danger',
        request::STATUS_SUSPENDED => 'bg-secondary',
        request::STATUS_CANCELLED => 'bg-light text-dark border',
    ];

    /** @var int State of the request. */
    protected int $status;

    /**
     * Constructor.
     *
     * @param int|string $status one of the request::STATUS_* constants
     */
    public function __construct($status) {
        $this->status = (int) $status;
    }

    /**
     * Data for the template.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        return [
            'status' => $this->status,
            'name' => request::get_status_name($this->status),
            'classes' => self::CLASSES[$this->status] ?? 'bg-secondary',
        ];
    }
}
