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

use renderer_base;

/**
 * Body of the request block of the enrolment page: the course message, the introduction and the request form.
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class request_widget implements \renderable, \templatable {
    /** @var string Message of the course for the applicants (formatted HTML, may be empty). */
    protected string $message;

    /** @var string Introduction. */
    protected string $intro;

    /** @var string HTML of the request form. */
    protected string $form;

    /**
     * Constructor.
     *
     * @param string $message message of the course, already formatted with format_text() ('' = none)
     * @param string $intro introduction text
     * @param string $form HTML of the request form (moodleform)
     */
    public function __construct(string $message, string $intro, string $form) {
        $this->message = $message;
        $this->intro = $intro;
        $this->form = $form;
    }

    /**
     * Data for the template.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        return [
            'message' => $this->message,
            'hasmessage' => $this->message !== '',
            'intro' => $this->intro,
            'form' => $this->form,
        ];
    }
}
