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

namespace enrol_slxdapproval;

use core_enrol\hook\before_user_enrolment_removed;
use core_enrol\hook\before_user_enrolment_updated;

/**
 * Hook callbacks for enrol_slxdapproval.
 *
 * Keeps the state of the requests in line with changes made outside the plugin (for example from the
 * participants page) and adds the "Enrolment requests" link to the primary navigation for validators.
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * An enrolment of this plugin is suspended or reactivated from outside the plugin.
     *
     * @param before_user_enrolment_updated $hook
     */
    public static function before_user_enrolment_updated(before_user_enrolment_updated $hook): void {
        if ($hook->enrolinstance->enrol !== 'slxdapproval' || !$hook->statusmodified || request::is_internal()) {
            return;
        }
        $request = request::get_request($hook->enrolinstance->id, $hook->get_userid());
        if (!$request) {
            return;
        }
        $newstatus = (int) $hook->userenrolmentinstance->status;
        if ($newstatus === ENROL_USER_SUSPENDED && $request->status === request::STATUS_APPROVED) {
            request::record_external_change(
                $request,
                request::STATUS_SUSPENDED,
                get_string('externalchange', 'enrol_slxdapproval')
            );
        } else if ($newstatus === ENROL_USER_ACTIVE && $request->status === request::STATUS_SUSPENDED) {
            request::record_external_change(
                $request,
                request::STATUS_APPROVED,
                get_string('externalchange', 'enrol_slxdapproval')
            );
        }
    }

    /**
     * An enrolment of this plugin is removed (participants page, self unenrolment, user deletion...).
     *
     * @param before_user_enrolment_removed $hook
     */
    public static function before_user_enrolment_removed(before_user_enrolment_removed $hook): void {
        if ($hook->enrolinstance->enrol !== 'slxdapproval' || request::is_internal()) {
            return;
        }
        $request = request::get_request($hook->enrolinstance->id, $hook->get_userid());
        if ($request && in_array($request->status, [request::STATUS_APPROVED, request::STATUS_SUSPENDED])) {
            request::record_external_change(
                $request,
                request::STATUS_CANCELLED,
                get_string('externalunenrol', 'enrol_slxdapproval')
            );
        }
    }

    /**
     * Adds the site-wide "Enrolment requests" page to the primary navigation of validators.
     *
     * @param \core\hook\navigation\primary_extend $hook
     */
    public static function primary_extend(\core\hook\navigation\primary_extend $hook): void {
        if (during_initial_install() || !isloggedin() || isguestuser() || !enrol_is_enabled('slxdapproval')) {
            return;
        }
        if (!has_capability('enrol/slxdapproval:viewrequests', \context_system::instance())) {
            return;
        }
        $hook->get_primaryview()->add(
            get_string('requests', 'enrol_slxdapproval'),
            new \moodle_url('/enrol/slxdapproval/manage.php'),
            \navigation_node::TYPE_CUSTOM,
            null,
            'enrol_slxdapproval_requests',
            new \pix_icon('i/enrolusers', '')
        );
    }
}
