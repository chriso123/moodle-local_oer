@local @local_oer
Feature: Access to the OER plugin is restricted
  In order to only let authorised people release files
  As a teacher
  I need to have the capability and be on the list of allowed users

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
      | teacher2 | Teacher   | 2        | teacher2@example.com |
      | student1 | Student   | 1        | student1@example.com |
      | manager1 | Manager   | 1        | manager1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
      | Course 2 | C2        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | teacher2 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "system role assigns" exist:
      | user     | role    | contextlevel |
      | manager1 | manager | System       |
    And the following "local_oer > listed users" exist:
      | user     |
      | teacher1 |

  Scenario: A teacher on the list of allowed users can work with the files
    When I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    Then I should see "Next release of files"
    And I should not see "Access not permitted"
    And "Download Zipfile" "button" should not exist

  Scenario: A teacher cannot download the released files
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I am on the "Course 1" "local_oer > zip download" page
    Then I should see "Next release of files"

  Scenario: A teacher that is not on the list of allowed users gets an information
    Given the following config values are set as admin:
      | notallowedtext | Please contact the OER team | local_oer |
    When I am on the "Course 1" "local_oer > main page" page logged in as "teacher2"
    Then I should see "Please contact the OER team"
    And I should not see "Next release of files"
    And I am on the "Course 1" "local_oer > zip download" page
    And I should see "Please contact the OER team"

  Scenario: The list can be used to block users instead
    Given the following config values are set as admin:
      | allowedlist | 0 | local_oer |
    And the following "local_oer > listed users" exist:
      | user     | type     |
      | teacher1 | disallow |
    When I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    Then I should see "Access not permitted"
    And I am on the "Course 1" "local_oer > main page" page logged in as "teacher2"
    And I should see "Next release of files"

  Scenario: A student cannot open the main page
    When I log in as "student1"
    Then I should not have access to the OER "main page" page of "Course 1" without the capability "local/oer:viewitems"

  Scenario: The capability can be removed from teachers
    Given the following "permission overrides" exist:
      | capability          | permission | role           | contextlevel | reference |
      | local/oer:viewitems | Prevent    | editingteacher | Course       | C1        |
    When I am on the "Course 1" course page logged in as "teacher1"
    Then "OER" "link" should not exist
    And I should not have access to the OER "main page" page of "Course 1" without the capability "local/oer:viewitems"

  Scenario: A teacher of another course cannot open the main page
    When I am on the "Course 2" "local_oer > main page" page logged in as "teacher1"
    Then I should see "You cannot enrol yourself in this course."

  Scenario: Users have to be logged in to open the main page
    When I am on the "Course 1" "local_oer > main page" page
    Then the url should match "/login/index.php"

  Scenario Outline: Teachers cannot open the management pages
    When I log in as "teacher1"
    Then I should not have access to the OER "<page>" page without the capability "local/oer:manage"

    Examples:
      | page            |
      | manage users    |
      | log             |
      | release history |
      | release time    |

  Scenario Outline: Managers can open the management pages
    When I am on the "local_oer > <page>" page logged in as "manager1"
    Then I should see "<text>"

    Examples:
      | page            | text              |
      | manage users    | Authorised users  |
      | log             | Message           |
      | release history | Files             |
      | release time    | Set release time  |

  Scenario: Administrators can download the released files
    Given the following "local_oer > listed users" exist:
      | user  |
      | admin |
    When I am on the "Course 1" "local_oer > main page" page logged in as "admin"
    Then "Download Zipfile" "button" should exist
