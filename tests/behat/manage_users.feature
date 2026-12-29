@local @local_oer
Feature: The list of authorised users can be managed
  In order to decide who can release files
  As a manager
  I need to add and remove users

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Manager   | 1        | manager1@example.com |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
      | teacher2 | Teacher   | 2        | teacher2@example.com |
    And the following "system role assigns" exist:
      | user     | role    | contextlevel |
      | manager1 | manager | System       |

  Scenario: A user is added to the list and removed again
    Given I am on the "local_oer > manage users" page logged in as "manager1"
    When I set the field "addselect" to "Teacher 1 (teacher1@example.com)"
    And I press "Add"
    Then the "removeselect" select box should contain "Teacher 1 (teacher1@example.com)"
    And the "addselect" select box should not contain "Teacher 1 (teacher1@example.com)"
    And I set the field "removeselect" to "Teacher 1 (teacher1@example.com)"
    And I press "Remove"
    And the "removeselect" select box should not contain "Teacher 1 (teacher1@example.com)"
    And the "addselect" select box should contain "Teacher 1 (teacher1@example.com)"

  Scenario: Authorised users are listed on the public creators page
    Given the following "local_oer > listed users" exist:
      | user     |
      | teacher1 |
    And the following config values are set as admin:
      | creatorsviewinfo | These people release files. | local_oer |
    When I am on the "local_oer > creators" page
    Then I should see "Open Educational Resources (OER) Creators"
    And I should see "These people release files."
    And I should see "Teacher 1"
    And I should not see "Teacher 2"

  @javascript
  @accessibility
  Scenario: The page to manage users is accessible
    When I am on the "local_oer > manage users" page logged in as "manager1"
    Then the page should meet accessibility standards
