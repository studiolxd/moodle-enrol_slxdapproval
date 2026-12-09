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
 * Filters of the requests list and the report.
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class filter_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $courses = $this->_customdata['courses'] ?? null;
        $showstatus = $this->_customdata['showstatus'] ?? true;

        $mform->addElement('header', 'filters', get_string('filters', 'enrol_slxdapproval'));
        $mform->setExpanded('filters', true);

        if ($courses !== null) {
            $options = [0 => get_string('allcourses', 'enrol_slxdapproval')] + $courses;
            $mform->addElement('autocomplete', 'courseid', get_string('course'), $options);
        } else {
            $mform->addElement('hidden', 'courseid');
        }
        $mform->setType('courseid', PARAM_INT);

        if ($showstatus) {
            $options = [-1 => get_string('allstatuses', 'enrol_slxdapproval')] +
                \enrol_slxdapproval\request::get_statuses();
            $mform->addElement('select', 'status', get_string('requeststatus', 'enrol_slxdapproval'), $options);
            $mform->setType('status', PARAM_INT);
        }

        $mform->addElement('date_selector', 'datefrom', get_string('datefrom', 'enrol_slxdapproval'), ['optional' => true]);
        $mform->addElement('date_selector', 'dateto', get_string('dateto', 'enrol_slxdapproval'), ['optional' => true]);

        $mform->addElement('text', 'search', get_string('search', 'enrol_slxdapproval'), ['size' => 30]);
        $mform->setType('search', PARAM_TEXT);

        $buttons = [
            $mform->createElement('submit', 'submitbutton', get_string('applyfilters', 'enrol_slxdapproval')),
            $mform->createElement('cancel', 'resetbutton', get_string('resetfilters', 'enrol_slxdapproval')),
        ];
        $mform->addGroup($buttons, 'buttonar', '', [' '], false);
        $mform->closeHeaderBefore('buttonar');
    }
}
