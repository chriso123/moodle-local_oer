@local @local_oer
Feature: The OER plugin is linked and reachable from inside a course
  In order to work with the OER plugin
  As a teacher
  I need to use the link in the course menu to get to the view

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | 1        | student1@example.com |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
      | manager1 | Manager   | 1        | manager1@example.com |
      | tutor1   | Tutor     | 1        | tutor1@example.com   |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
      | tutor1   | C1     | teacher        |
    And the following "system role assigns" exist:
      | user     | role    | contextlevel |
      | manager1 | manager | System       |

  Scenario Outline: The OER link is only shown to users that can work with the plugin
    When I am on the "Course 1" course page logged in as "<user>"
    Then "OER" "link" <visible> exist

    Examples:
      | user     | visible    |
      | teacher1 | should     |
      | manager1 | should     |
      | tutor1   | should not |
      | student1 | should not |

  Scenario Outline: The OER link leads to the main page
    When I am on the "Course 1" course page logged in as "<user>"
    And I click on "OER" "link"
    Then the url should match "/local/oer/views/main.php"
    And I should see "Open Educational Resources"

    Examples:
      | user     |
      | teacher1 |
      | manager1 |
