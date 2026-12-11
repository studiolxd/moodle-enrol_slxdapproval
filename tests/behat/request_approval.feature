@enrol @enrol_slxdapproval
Feature: Users request a place in a course and the organisation validates the request
  In order to control who takes part in the courses
  As a validator
  I need to approve or deny the enrolment requests of the users

  Background:
    Given the following "users" exist:
      | username  | firstname | lastname | email                 |
      | student1  | Student   | 1        | student1@example.com  |
      | validator | Vera      | Valid    | validator@example.com |
    And the following "courses" exist:
      | fullname | shortname | format |
      | Course 1 | C1        | topics |
    And the following "role assigns" exist:
      | user      | role    | contextlevel | reference |
      | validator | manager | System       |           |
    And I enable "slxdapproval" "enrol" plugin
    And I log in as "admin"
    And I add "Enrolment by request and approval" enrolment method in "Course 1" with:
      | Custom instance name | Request a place in Course 1 |
    And I log out

  Scenario: A request is sent, approved by a validator and the user can access the course
    Given I log in as "student1"
    And I am on "Course 1" course homepage
    And I should see "Request a place in Course 1"
    When I set the field "Comment (optional)" to "I work at the organisation"
    And I press "Request a place"
    Then I should see "Your request has been sent."
    And I should see "pending validation by the organisation"
    And I am on "Course 1" course homepage
    And I should not see "New section"
    And I log out
    And I log in as "validator"
    And I visit "/enrol/slxdapproval/manage.php"
    And I should see "Student 1" in the "I work at the organisation" "table_row"
    And I should see "Pending" in the "Student 1" "table_row"
    And I set the field "requestids[]" to "1"
    And I set the field "Action" to "Approve"
    And I press "Apply to the selected requests"
    And I should see "Requests updated: 1."
    And I should see "Approved" in the "Student 1" "table_row"
    And I log out
    And I log in as "student1"
    And I am on "Course 1" course homepage
    And I should see "New section"
    And I should not see "Request a place"

  Scenario: A validator denies a request with a reason and the user sees it
    Given I log in as "student1"
    And I am on "Course 1" course homepage
    And I press "Request a place"
    And I log out
    And I log in as "validator"
    And I visit "/enrol/slxdapproval/manage.php"
    And I set the field "requestids[]" to "1"
    And I set the field "Action" to "Deny"
    And I press "Apply to the selected requests"
    And I should see "A reason is required"
    And I set the field "requestids[]" to "1"
    And I set the field "Action" to "Deny"
    And I set the field "Reason / note" to "The course is only for staff"
    And I press "Apply to the selected requests"
    And I should see "Denied" in the "Student 1" "table_row"
    And I click on "History" "link" in the "Student 1" "table_row"
    And I should see "The course is only for staff"
    And I log out
    When I log in as "student1"
    And I am on "Course 1" course homepage
    Then I should see "Reason: The course is only for staff"
    And I should see "Request a place"
