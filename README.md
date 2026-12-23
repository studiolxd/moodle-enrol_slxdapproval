# Enrolment by request and approval (`enrol_slxdapproval`)

Español: [README.es.md](README.es.md)

Enrolment method for Moodle 5.1 to 5.3 in which **users request a place** in a course and **the organisation approves, denies, suspends or reviews** the request. Every change is recorded with its date, author and reason.

Developed by Studio LXD. Everything specific to a site (the staff cohort, the name of the validator role, the profile fields shown to the validators) is set in the plugin settings or with the options of `cli/setup_role.php`.

## Features

| Need | How the plugin covers it |
|---|---|
| Users apply **through the platform** | A "Request a place" button (with an optional comment) on the enrolment page of each course. |
| Validation **only where it is wanted** | Per-course setting "Requires validation". When it is off, requests are accepted straight away (and still recorded). |
| The organisation can **approve, deny, suspend or review** | Approve, Deny (reason required), Suspend and Mark as under review, one by one or in bulk. |
| **Reports** on requests and their outcome | A report by course and status and the full list of requests, both exportable to CSV, Excel, ODS, JSON, HTML or PDF, plus a report builder data source. |
| Traceability | The history of each request (previous → new status, who, when and why) and events in Moodle's logs. |
| The plugin does **not** check external requirements | It only shows the validators the data the person declared in up to two custom profile fields (for example a national ID number) and, if a staff cohort is configured, whether the person belongs to it. The organisation does the checking. |
| MFA for the roles that see personal data | Requiring MFA (`tool_mfa`) for the validator role is recommended. See below. |

## Example flow: sign-up → request → validation → access

1. **Sign-up.** The person creates an account (for example with email-based self-registration), filling in the profile fields the site asks for. If the site has a staff cohort (for example a dynamic cohort by corporate email domain), they join it.
2. **Request.** They open a course in the catalogue and see the "Enrolment by request and approval" box with the course message, an optional comment and the **"Request a place"** button. After sending it they see that the request is waiting for validation, and they cannot enter the course yet.
3. **Notice to the validators.** Validators get a notification (bell and email), "New enrolment request waiting for validation", with a link to the list.
4. **Validation.** The validator opens **"Enrolment requests"** in the top navigation (all courses at once). For each request they see the name and email, the configured profile fields, whether the person is **staff** (only with a staff cohort), the course, the date, the comment and the status. They filter by course, status, dates or text, select one or more requests and choose **Approve / Deny / Suspend / Mark as under review** with a reason.
5. **Access.** On approval the person is enrolled with the configured role (Student) and gets a notification with a link to the course. If the request is denied, they get the reason and can apply again later.
6. **Follow-up.** "History" shows every change to a request; the "Enrolment requests report" gives the figures by course and status and can be downloaded.

## Statuses

| Value | Status | Meaning |
|---|---|---|
| 0 | Pending | Request sent, no decision yet. |
| 1 | Approved | Enrolled (active enrolment). |
| 2 | Denied | Not enrolled. Has a reason. The person can apply again. |
| 3 | Suspended | Keeps the enrolment but cannot access the course. |
| 4 | Under review | The organisation is checking it. |
| 5 | Removed | The enrolment was deleted **outside** the plugin (participants page, self unenrolment). The person can apply again. |

Allowed transitions: **Approve** from Pending, Under review, Denied, Suspended or Removed · **Deny** from Pending or Under review · **Suspend** from Approved · **Under review** from Pending or Denied.

If someone suspends, reactivates or removes an enrolment from the course participants page, the request status follows automatically and the change is recorded in its history.

## Requirements

- Moodle 5.1 to 5.3 (`requires = 2025100600`, `supported = [501, 503]`).
- PHP 8.2 or later (the minimum your Moodle version requires).
- No other plugins needed. Optionally, up to two custom profile fields to show to the validators and a staff cohort (set by its ID number; when empty, the "Staff" column is not shown).

## Installation

1. Install the plugin from Site administration › Plugins › Install plugins, or copy the folder to `enrol/slxdapproval` (`public/enrol/slxdapproval` in Moodle 5.1 and later) and run `php admin/cli/upgrade.php --non-interactive`.
2. Enable the method and create the validator role:

   ```sh
   php public/enrol/slxdapproval/cli/setup_role.php --enable [--assign=username]
   # With another short name and display name (only used when the role is created):
   php public/enrol/slxdapproval/cli/setup_role.php --shortname=coursevalidator --name="Course validator" \
       [--description="…"]
   ```

   The method can also be enabled in Site administration › Plugins › Enrolments › Manage enrol plugins, and the role created by hand with the two capabilities listed below.

## Configuration

**Site-wide** (Site administration › Plugins › Enrolments › Enrolment by request and approval):

- Data for the validation:
  - "Identity profile field" (`nationalidfield`): short name of a custom profile field shown next to each request and included in the search, for example a national ID number.
  - "Additional profile field" (`accesstypefield`): short name of another custom profile field, for example how the person accesses the platform.
  - "Staff cohort" (`staffcohort`): ID number of the cohort of the organisation's staff.

  All three are empty by default; a column whose setting is empty is neither shown nor exported. The profile field columns take the name of the profile field.
- Notification emails: colour of the header, the title and the button (`emailcolor`, default `#0f6cbf`).
- Defaults for new instances and the option to add an instance to new courses.

**Per course** (Participants › Enrolment methods › Add method › Enrolment by request and approval), one instance per course:

| Setting | Field in `enrol` |
|---|---|
| Allow requests (enable/disable) | `status` |
| Maximum places (0 = no limit) | `customint1` |
| Requires validation (yes/no) | `customint2` |
| Role on approval (Student) | `customint3` (also copied to `roleid`) |
| Notify validators | `customint4` |
| Requests from / until | `enrolstartdate` / `enrolenddate` |
| Enrolment duration from approval | `enrolperiod` |
| Message to applicants | `customtext1` |

Places count the enrolments of the method (active or suspended). Once the limit is reached, no new requests or approvals are accepted.

## Validator role (default `validator`, "Enrolment validator")

A **system** role created by `cli/setup_role.php` (not by the installation, so each site decides). The short name is set with `--shortname` (default `validator`), and the display name and description with `--name` and `--description` (by default the strings `validatorrole` and `validatorrole_desc`; only used when the role is created). The script is idempotent: if the role exists, it keeps its name and sets its permissions to exactly:

| Capability | Purpose |
|---|---|
| `enrol/slxdapproval:viewrequests` | See the requests of all courses, their history and the reports (including the configured profile fields, which may be personal data). |
| `enrol/slxdapproval:manage` | Approve, deny, suspend and mark as under review. |

It has no other permission: it cannot edit courses, see course content or manage users. Assign it in Site administration › Users › Permissions › Assign system roles, or with `--assign=username`.

**MFA:** requiring multi-factor authentication for this role is recommended, because it sees personal data. Enable `tool_mfa` (Site administration › Plugins › Admin tools › Multi-factor authentication) and set up its factors so that people with this role must use a second factor. The plugin does not configure it.

### Other capabilities

| Capability | Default |
|---|---|
| `enrol/slxdapproval:config` | Manager, Teacher (configure the course instance) |
| `enrol/slxdapproval:manage` | Manager |
| `enrol/slxdapproval:viewrequests` | Manager |
| `enrol/slxdapproval:request` | Authenticated user (request a place) |
| `enrol/slxdapproval:unenrol` | Manager |
| `enrol/slxdapproval:unenrolself` | Student |

## Pages

| URL | What it is | Permission |
|---|---|---|
| `/enrol/slxdapproval/manage.php` | All requests of all courses (link in the top navigation for users with the permission in the system context) | `viewrequests` in the system |
| `/enrol/slxdapproval/manage.php?courseid=N` | Requests of one course (course "More" menu and icon in "Enrolment methods") | `viewrequests` in the course |
| `/enrol/slxdapproval/history.php?id=N` | History of a request | `viewrequests` |
| `/enrol/slxdapproval/report.php[?courseid=N]` | Report by course and status, exportable | `viewrequests` |

Decisions also require `manage`.

## Report builder

The **"Enrolment requests"** data source (`classes/reportbuilder/datasource/requests.php`) for core custom reports (Reports › Report builder): each row is a request, with these entities:

- **Enrolment request**: status, request date, decision date, days until the decision, the applicant's comment and the reason of the last decision (columns, filters and conditions);
- **Course** and **Course category** (with the course custom fields);
- **User**: the applicant, with their profile fields (for example to filter or group by group of users);
- **Decided by**: the person who took the last decision (empty while pending or when the system decided).

It only includes the requests of the courses where the viewer has `viewrequests` (all of them with the capability in the system context), like the plugin's own list; deleted users are left out. As usual, each report's audiences decide who sees it.

## Notifications (Message API)

- `newrequest`: to the users with `enrol/slxdapproval:manage` in the course, when a request that needs validation arrives (if the course has "Notify validators" on).
- `requestdecision`: to the applicant when the request is approved, denied (with the reason) or suspended.

Each person can choose the channel (web, email) in their notification preferences.

## Templates

All user-facing output (pages, the box on the enrolment page and emails) comes from Mustache templates, which any theme can override in `theme/<theme>/templates/enrol_slxdapproval/` without touching the plugin. The data of each template is prepared by the classes in `classes/output/` (`export_for_template()`).

| Template | Used for |
|---|---|
| `enrol_slxdapproval/page_links` | Description and header links of the list and the report. |
| `enrol_slxdapproval/status_summary` | Buttons with the number of requests per status (they filter the list). |
| `enrol_slxdapproval/requests_table` | Table of the request list and the bulk decision form. |
| `enrol_slxdapproval/status_badge` | Status badge (partial of the others). |
| `enrol_slxdapproval/request_history` | Summary and history of a request, with the "Back" button. |
| `enrol_slxdapproval/counts_report` | Table of the report by course and status. |
| `enrol_slxdapproval/request_widget` | Course message, introduction and "Request a place" form on the enrolment page. |
| `enrol_slxdapproval/email_html` | HTML version of the emails (`newrequest` and `requestdecision`). |
| `enrol_slxdapproval/email_text` | Plain-text version of the same emails. |

The emails have a header with the site name, a title, the body, a button to the action (request management, course or enrolment page) and a footer. The colour comes from the `emailcolor` setting (default `#0f6cbf`). Both templates get the same context (`type`, `lang`, `color`, `sitename`, `heading`, `body`, `paragraphs`, `buttonurl`, `buttontext`, `footer`, `footertext` and `request` with the request data), so a theme can lay them out differently. The texts (title, body, button and footer) are language strings (`emailheading_*`, `newrequestbody`, `decisionbody_*`, `emailbutton_*`, `emailfooter_*`) that can be changed with the language customisation tool.

## Events

`request_created`, `request_approved`, `request_denied`, `request_suspended`, `request_reviewed` and `request_cancelled` (namespace `\enrol_slxdapproval\event`). Course context, `relateduserid` = applicant, `other` = `enrolid`, `oldstatus`, `newstatus`.

## Data model (for integrations)

- `enrol_slxdapproval_req`: `id`, `enrolid`, `courseid`, `userid`, `status` (0–5), `comment` (from the applicant), `reason` (of the last decision), `decidedby` (null = nobody or the system), `timedecided`, `timecreated`, `timemodified`. Unique per (`enrolid`, `userid`).
- `enrol_slxdapproval_log`: `id`, `requestid`, `oldstatus` (null for the initial request), `newstatus`, `userid` (who made the change; null = system), `reason`, `timecreated`.
- Status constants in `\enrol_slxdapproval\request::STATUS_*`.

Other plugins that read these tables should check that they exist (`$DB->get_manager()->table_exists()`) rather than depend on this plugin.

## Privacy (GDPR)

Implements the Privacy API: it exports the person's requests with their history and, if they acted as a validator, the decisions they took. Deleting a person's data deletes their requests and history; in other people's requests that they decided, their identifier is replaced by "System" to keep the traceability. **Deleting a user** deletes their requests and history (data minimisation); deleting a course or the instance deletes its requests.

## Backup and restore

Course backups that include users carry each request with its history; restoring them brings the requests into the restored instance, with the applicants and validators restored with the course (a validator who is not becomes "System"). Restoring into an existing course keeps the requests it already has. Backups without users carry only the instance.

## Tests

**PHPUnit** (`tests/`; generator in `tests/generator/lib.php`):

| File | What it covers |
|---|---|
| `request_test.php` | Full flow (request, approve, deny, suspend, review, apply again), notifications, automatic approval and duration, forbidden transitions, places, filters/lists/counts with the profile fields and the cohort, deletion and anonymisation. |
| `lib_test.php` | `enrol_slxdapproval_plugin`: one instance per course, role in `customint3`/`roleid`, defaults, availability (status, dates, places), `can_self_enrol`, instance deletion, form validation, enrolment page and navigation. |
| `hook_callbacks_test.php` | Suspension, reactivation and removal from outside the plugin; ignored changes; link in the primary navigation. |
| `observer_test.php` | Deletion of users and courses. |
| `backup_test.php` | Backup and restore of the requests and their history, with and without users. |
| `events_test.php` | The six events and their data. |
| `privacy/provider_test.php` | Privacy API: metadata, contexts, users, export and deletion. |
| `local/page_helper_test.php` | Filters, parameters, status badges, exports and access control of the pages. |
| `reportbuilder/datasource/requests_test.php` | "Enrolment requests" data source: default columns, status and dates, applicant and decider, status filter and the `viewrequests` restriction. |

**Behat** (`tests/behat/request_approval.feature`, tag `@enrol_slxdapproval`): request a place → approval by the validator → access to the course, and denial with a reason visible to the person.

**Continuous integration**: `.github/workflows/ci.yml` runs [moodle-plugin-ci](https://moodlehq.github.io/moodle-plugin-ci/) (phplint, phpmd, phpcs, phpdoc, validate, savepoints, mustache, grunt, PHPUnit and Behat) against Moodle 5.1, 5.2 and 5.3 (PHP 8.2 to 8.4, PostgreSQL and MariaDB).

## Known limitations

- One instance per course.
- Attachments cannot be requested with the application (there is a free comment instead).

## Licence

GPL v3 or later. © 2026 Studio LXD.
