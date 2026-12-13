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

/**
 * English strings for enrol_slxdapproval.
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['accesstypefield'] = 'Additional profile field';
$string['accesstypefield_desc'] = 'Short name of another custom profile field shown to the validators, for example how the person accesses the platform. Leave it empty to hide the column.';
$string['action_approve'] = 'Approve';
$string['action_deny'] = 'Deny';
$string['action_review'] = 'Mark as under review';
$string['action_suspend'] = 'Suspend';
$string['actionnotallowed'] = 'The action "{$a->action}" cannot be applied to a request in state "{$a->status}".';
$string['allcourses'] = 'All courses';
$string['allcoursesheading'] = 'All courses';
$string['allstatuses'] = 'All';
$string['alreadyenrolled'] = 'You are already enrolled in this course.';
$string['alreadyrequested'] = 'You have already requested a place in this course.';
$string['applicantcomment'] = 'Comment (optional)';
$string['applicantcomment_help'] = 'Anything you want the organisation to know about your request.';
$string['applicantmessage'] = 'Message to applicants';
$string['applicantmessage_help'] = 'Optional text shown above the request form (requirements, documents to check, dates...).';
$string['applyaction'] = 'Apply to the selected requests';
$string['applyfilters'] = 'Filter';
$string['autoapproved'] = 'Accepted automatically (this course does not require validation).';
$string['bulkactions'] = 'Decision on the selected requests';
$string['bulkactions_help'] = 'Select one or more requests in the table, choose the action and write the reason (required to deny; it is sent to the applicant). Requests in a state that does not allow the action are skipped.';
$string['bulkdone'] = 'Requests updated: {$a}.';
$string['chooseaction'] = 'Choose...';
$string['cli_alreadyenabled'] = 'Enrolment plugin enrol_slxdapproval already enabled.';
$string['cli_capremoved'] = '  removed {$a}';
$string['cli_contextlevels'] = 'Context levels: {$a}';
$string['cli_enabled'] = 'Enrolment plugin enrol_slxdapproval enabled.';
$string['cli_help'] = 'Creates or updates the system role of the enrolment validators.

Options:
  --shortname=SHORTNAME  Short name of the role (default: validator).
  --name=NAME            Name of the role when it is created (default: the string validatorrole,
                         "Enrolment validator").
  --description=TEXT     Description of the role when it is created (default: the string validatorrole_desc).
  -e, --enable           Also enable the enrolment plugin enrol_slxdapproval.
  -a, --assign=USERNAME  Also assign the role to this user in the system context.
  -h, --help             Print this help.

Example:
  php enrol/slxdapproval/cli/setup_role.php --enable --assign=jsmith
  php enrol/slxdapproval/cli/setup_role.php --shortname=enrolvalidator --name="Enrolment validator"';
$string['cli_invalidshortname'] = 'Invalid --shortname: use letters, digits, hyphens and underscores.';
$string['cli_mfarecommended'] = 'Recommended: require multi-factor authentication for this role (tool_mfa) before going live
(Site administration > Plugins > Admin tools > Multi-factor authentication).';
$string['cli_permissions'] = 'Permissions of \'{$a}\' (system context):';
$string['cli_roleassigned'] = 'Role assigned to {$a} in the system context.';
$string['cli_rolecreated'] = 'Role \'{$a->shortname}\' created (id {$a->id}).';
$string['cli_roleexists'] = 'Role \'{$a->shortname}\' already exists (id {$a->id}): updating its permissions.';
$string['cli_usercount'] = 'Users with the role: {$a}';
$string['cli_usernotfound'] = 'User \'{$a}\' not found.';
$string['closed'] = 'Requests for this course closed on {$a}.';
$string['col_actor'] = 'By';
$string['col_applicantcomment'] = 'Applicant comment';
$string['col_course'] = 'Course';
$string['col_courseshortname'] = 'Course short name';
$string['col_daystodecide'] = 'Days to decide';
$string['col_decidedby'] = 'Decided by';
$string['col_email'] = 'Email';
$string['col_fullname'] = 'Applicant';
$string['col_id'] = 'Request id';
$string['col_newstatus'] = 'New state';
$string['col_note'] = 'Reason / note';
$string['col_oldstatus'] = 'Previous state';
$string['col_reason'] = 'Reason';
$string['col_staff'] = 'Staff';
$string['col_status'] = 'State';
$string['col_timecreated'] = 'Requested on';
$string['col_timedecided'] = 'Decided on';
$string['datasource_requests'] = 'Enrolment requests';
$string['datefrom'] = 'Requested from';
$string['dateto'] = 'Requested until';
$string['decisionbody_approved'] = 'Hello {$a->user},

Your request for a place in the course "{$a->course}" has been approved. You can now access the course.';
$string['decisionbody_denied'] = 'Hello {$a->user},

Your request for a place in the course "{$a->course}" has been denied.

Reason: {$a->reason}

You can check the state of your request on the enrolment page of the course.';
$string['decisionbody_suspended'] = 'Hello {$a->user},

Your enrolment in the course "{$a->course}" has been suspended.

Reason: {$a->reason}';
$string['decisionsubject_approved'] = 'Request approved: {$a->course}';
$string['decisionsubject_denied'] = 'Request denied: {$a->course}';
$string['decisionsubject_suspended'] = 'Enrolment suspended: {$a->course}';
$string['defaultrole_desc'] = 'Role assigned in the course to the users whose request is approved (by default, for new instances).';
$string['deleteduser'] = 'Deleted user';
$string['downloadlist'] = 'Download the list of requests';
$string['downloadreport'] = 'Download the report';
$string['emailbutton_approved'] = 'Go to the course';
$string['emailbutton_denied'] = 'Check my request';
$string['emailbutton_newrequest'] = 'Review the request';
$string['emailbutton_suspended'] = 'View the course';
$string['emailcolor'] = 'E-mail colour';
$string['emailcolor_desc'] = 'Brand colour of the header, title and button of the notification e-mails.';
$string['emailfooter_applicant'] = 'You are receiving this message because you requested a place in "{$a->coursename}" on {$a->sitename}. This is an automatic notice: please do not reply to this e-mail. You can manage these notices in your <a href="{$a->preferencesurl}">notification preferences</a>.';
$string['emailfooter_validator'] = 'You are receiving this message because you can validate the enrolment requests of "{$a->coursename}" on {$a->sitename}. This is an automatic notice: please do not reply to this e-mail. You can manage these notices in your <a href="{$a->preferencesurl}">notification preferences</a>.';
$string['emailheading_approved'] = 'Request approved';
$string['emailheading_denied'] = 'Request denied';
$string['emailheading_newrequest'] = 'New enrolment request';
$string['emailheading_suspended'] = 'Enrolment suspended';
$string['emailsettings'] = 'Notification e-mails';
$string['enddateerror'] = 'The end date cannot be earlier than the start date.';
$string['enrolenddate'] = 'Requests until';
$string['enrolenddate_help'] = 'If enabled, users can request a place only until this date.';
$string['enrolperiod'] = 'Enrolment duration';
$string['enrolperiod_help'] = 'Length of time the enrolment is valid, starting when the request is approved. If disabled, the enrolment has no end.';
$string['enrolstartdate'] = 'Requests from';
$string['enrolstartdate_help'] = 'If enabled, users can request a place only from this date.';
$string['entityrequest'] = 'Enrolment request';
$string['event_request_approved'] = 'Enrolment request approved';
$string['event_request_cancelled'] = 'Enrolment of a request removed';
$string['event_request_created'] = 'Enrolment request created';
$string['event_request_denied'] = 'Enrolment request denied';
$string['event_request_reviewed'] = 'Enrolment request marked as under review';
$string['event_request_suspended'] = 'Enrolment request suspended';
$string['exportfilename'] = 'enrolment_requests';
$string['externalchange'] = 'Changed from the course participants page.';
$string['externalunenrol'] = 'The enrolment was removed outside the request workflow.';
$string['filters'] = 'Filters';
$string['history'] = 'History';
$string['historyof'] = 'Request of {$a->user} in {$a->course}';
$string['invalidaction'] = 'Invalid action: {$a}';
$string['lastdecision'] = 'Last decision';
$string['loginrequired'] = 'Log in (or create your account) to request a place in this course.';
$string['managerequests'] = 'Enrolment requests';
$string['maxplaces'] = 'Maximum places';
$string['maxplaces_help'] = 'Maximum number of users enrolled through this method. 0 means no limit. When the limit is reached no new requests are accepted.';
$string['maxplaceserror'] = 'The number of places cannot be negative.';
$string['messageprovider:newrequest'] = 'New enrolment request waiting for validation';
$string['messageprovider:requestdecision'] = 'Decision on my enrolment request';
$string['nationalidfield'] = 'Identity profile field';
$string['nationalidfield_desc'] = 'Short name of a custom profile field shown to the validators next to each request and included in the search, for example a national ID number. Leave it empty to hide the column.';
$string['newrequestbody'] = '{$a->user} has requested a place in the course "{$a->course}".

Comment: {$a->comment}';
$string['newrequestsubject'] = 'New enrolment request: {$a->course}';
$string['nopermission'] = 'You cannot request a place in this course.';
$string['nopermissiontomanage'] = 'You do not have permission to decide some of the selected requests.';
$string['noplacesleft'] = 'There are no places left in this course.';
$string['norequests'] = 'There are no requests matching the filters.';
$string['noselection'] = 'Select at least one request.';
$string['notavailable'] = 'Requests are not available in this course.';
$string['notifyvalidators'] = 'Notify validators';
$string['notifyvalidators_desc'] = 'Default value for new instances.';
$string['notifyvalidators_help'] = 'Send a notification to the users that can decide requests (validators) every time a new request arrives.';
$string['notyetopen'] = 'Requests for this course open on {$a}.';
$string['pluginname'] = 'Enrolment by request and approval';
$string['pluginname_desc'] = 'Users request a place in a course and the organisation approves, denies, suspends or reviews each request. Every change is recorded with date, author and reason.';
$string['privacy:metadata:core_message'] = 'The plugin sends notifications about new requests and about the decisions taken.';
$string['privacy:metadata:log'] = 'History of the state changes of each enrolment request.';
$string['privacy:metadata:log:newstatus'] = 'The new state.';
$string['privacy:metadata:log:oldstatus'] = 'The previous state.';
$string['privacy:metadata:log:reason'] = 'The reason, comment or note of the change.';
$string['privacy:metadata:log:requestid'] = 'The request the change belongs to (the applicant is stored in the request).';
$string['privacy:metadata:log:timecreated'] = 'When the change was made.';
$string['privacy:metadata:log:userid'] = 'The user who made the change (empty when it was automatic).';
$string['privacy:metadata:req'] = 'Enrolment requests.';
$string['privacy:metadata:req:comment'] = 'Comment written by the applicant.';
$string['privacy:metadata:req:courseid'] = 'The requested course.';
$string['privacy:metadata:req:decidedby'] = 'The user who took the last decision.';
$string['privacy:metadata:req:reason'] = 'Reason of the last decision.';
$string['privacy:metadata:req:status'] = 'State of the request.';
$string['privacy:metadata:req:timecreated'] = 'When the request was made.';
$string['privacy:metadata:req:timedecided'] = 'When the last decision was taken.';
$string['privacy:metadata:req:timemodified'] = 'When the request was last modified.';
$string['privacy:metadata:req:userid'] = 'The applicant.';
$string['privacy:path:decisions'] = 'Decisions taken on enrolment requests';
$string['privacy:path:requests'] = 'Enrolment requests';
$string['reason'] = 'Reason / note';
$string['reasonrequired'] = 'A reason is required to deny a request.';
$string['report'] = 'Enrolment requests report';
$string['report_desc'] = 'Number of requests (pre-enrolments) per course and state: pending, under review, approved (validated enrolments), denied, suspended and removed. Click a figure to see the list.';
$string['reportfilename'] = 'enrolment_requests_report';
$string['requestautoapproved'] = 'You are now enrolled in the course.';
$string['requestintro'] = 'Your request will be validated by the organisation. You will receive a notification with the decision.';
$string['requestintro_auto'] = 'Your place will be confirmed immediately.';
$string['requestplace'] = 'Request a place';
$string['requests'] = 'Enrolment requests';
$string['requestsent'] = 'Your request has been sent. You will receive a notification when it is validated.';
$string['requeststatus'] = 'State';
$string['requireapproval'] = 'Requires validation';
$string['requireapproval_desc'] = 'Default value for new instances.';
$string['requireapproval_help'] = 'If enabled, every request must be approved by a validator before the user is enrolled. If disabled, requests are accepted automatically (and still recorded).';
$string['resetfilters'] = 'Clear filters';
$string['search'] = 'Name, email or ID number';
$string['slxdapproval:config'] = 'Configure enrolment by request and approval instances';
$string['slxdapproval:manage'] = 'Decide enrolment requests (approve, deny, suspend, review)';
$string['slxdapproval:request'] = 'Request a place in a course';
$string['slxdapproval:unenrol'] = 'Unenrol users from the course';
$string['slxdapproval:unenrolself'] = 'Unenrol self from the course';
$string['slxdapproval:viewrequests'] = 'View enrolment requests and reports';
$string['staffcohort'] = 'Staff cohort';
$string['staffcohort_desc'] = 'ID number of the cohort that identifies the staff of the organisation (for example, users with a corporate email). If set, validators see whether each applicant belongs to it; if empty, that column is not shown.';
$string['status'] = 'Allow requests';
$string['status_approved'] = 'Approved';
$string['status_cancelled'] = 'Removed';
$string['status_denied'] = 'Denied';
$string['status_desc'] = 'Default value for new instances.';
$string['status_help'] = 'If disabled, users cannot request a place in the course.';
$string['status_pending'] = 'Pending';
$string['status_review'] = 'Under review';
$string['status_suspended'] = 'Suspended';
$string['statushistory'] = 'State history';
$string['system'] = 'System';
$string['unenrolselfconfirm'] = 'Do you really want to unenrol yourself from the course "{$a}"?';
$string['validationdata'] = 'Data for the validation';
$string['validationdata_desc'] = 'Profile data shown to the validators next to each request.';
$string['validatorrole'] = 'Enrolment validator';
$string['validatorrole_desc'] = 'Staff of the organisation who validate the enrolment requests of every course: they can view, approve, deny, suspend or mark them as under review, and see the reports. They have no other permissions. Multi-factor authentication (tool_mfa) is recommended for this role.';
$string['yourrequest_approved'] = 'Your request (sent on {$a->date}) was approved on {$a->decided}.';
$string['yourrequest_cancelled'] = 'Your enrolment in this course was removed on {$a->decided}. You can request a place again.';
$string['yourrequest_denied'] = 'Your request (sent on {$a->date}) was denied on {$a->decided}. Reason: {$a->reason}';
$string['yourrequest_pending'] = 'Your request was sent on {$a->date} and is pending validation by the organisation.';
$string['yourrequest_review'] = 'Your request (sent on {$a->date}) is being reviewed by the organisation.';
$string['yourrequest_suspended'] = 'Your enrolment in this course was suspended on {$a->decided}. Reason: {$a->reason}';
