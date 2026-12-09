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

namespace enrol_slxdapproval\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form shown to the applicant on the course enrolment page.
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class request_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $instance = $this->_customdata['instance'];

        $mform->addElement(
            'textarea',
            'applicantcomment',
            get_string('applicantcomment', 'enrol_slxdapproval'),
            ['rows' => 3, 'cols' => 50, 'maxlength' => 1000]
        );
        $mform->setType('applicantcomment', PARAM_TEXT);
        $mform->addHelpButton('applicantcomment', 'applicantcomment', 'enrol_slxdapproval');
        $mform->addRule('applicantcomment', get_string('maximumchars', '', 1000), 'maxlength', 1000, 'server');

        $mform->addElement('hidden', 'id', $instance->courseid);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'instance', $instance->id);
        $mform->setType('instance', PARAM_INT);

        $this->add_action_buttons(false, get_string('requestplace', 'enrol_slxdapproval'));
    }
}
