@local @local_oer
Feature: Files are released regularly
  In order to publish files as OER
  As a manager
  I need to set the time of the release and check the results

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
      | manager1 | Manager   | 1        | manager1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
    And the following "system role assigns" exist:
      | user     | role    | contextlevel |
      | manager1 | manager | System       |
    And the following "local_oer > listed users" exist:
      | user     |
      | teacher1 |
    And the following "activities" exist:
      | activity | course | name    | defaultfilename |
      | resource | C1     | Lecture | lecture.pdf     |
    And the following "local_oer > elements" exist:
      | course | file        | license | author       | state   |
      | C1     | lecture.pdf | cc-4.0  | Ada Lovelace | release |

  Scenario: An administrator releases the files manually
    Given I am on the "local_oer > release history" page logged in as "admin"
    And "Course 1" "table_row" should not exist
    When I press "Create snapshots now"
    Then "Course 1" row "Files" column of "generaltable" table should contain "1"

  Scenario: A release is only started with the button
    When I am on the "local_oer > release link" page logged in as "admin"
    Then I should see "Files" in the ".generaltable" "css_element"
    And "Course 1" "table_row" should not exist

  Scenario: A manager sees the released files but cannot start a release
    Given the following "local_oer > releases" exist:
      | course |
      | C1     |
    When I am on the "local_oer > release history" page logged in as "manager1"
    Then "Course 1" row "Files" column of "generaltable" table should contain "1"
    And "Create snapshots now" "button" should not exist

  Scenario: Files that do not meet the requirements are logged
    Given the following "activities" exist:
      | activity | course | name  | defaultfilename |
      | resource | C1     | Other | other.pdf       |
    And the following "local_oer > elements" exist:
      | course | file      | license           | state   |
      | C1     | other.pdf | allrightsreserved | release |
    And the following "local_oer > releases" exist:
      | course |
      | C1     |
    When I am on the "local_oer > log" page logged in as "manager1"
    Then I should see "does not fulfill all requirements"

  Scenario: Log entries are shown
    Given the following "local_oer > log entries" exist:
      | course | message             |
      | C1     | Something was wrong |
    When I am on the "local_oer > log" page logged in as "manager1"
    Then I should see "ERROR" in the "Something was wrong" "table_row"
    And I should see "local_oer" in the "Something was wrong" "table_row"

  Scenario: The time of the release is changed
    Given I am on the "local_oer > release time" page logged in as "admin"
    When I set the following fields to these values:
      | Releaserythm | 1 day |
      | Time of day  | 05:00 |
    And I press "Save changes"
    Then the following fields match these values:
      | Releaserythm | 1 day |
      | Time of day  | 05:00 |
    And I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    And I should see "5:00 AM"

  Scenario Outline: Wrong release dates are not accepted
    Given I am on the "local_oer > release time" page logged in as "admin"
    When I set the following fields to these values:
      | Releaserythm  | Custom time |
      | Release dates | <dates>     |
    And I press "Save changes"
    Then I should see "Wrong Format!"

    Examples:
      | dates       |
      |             |
      | 1st of May  |
      | 31.02       |
      | 29.02       |
      | 31.02;01.03 |
      | 29.02;01.03 |

  Scenario: Several release dates are accepted
    Given I am on the "local_oer > release time" page logged in as "admin"
    When I set the following fields to these values:
      | Releaserythm  | Custom time |
      | Release dates | 01.03;01.10 |
    And I press "Save changes"
    Then I should not see "Wrong Format!"
    And the field "Release dates" matches value "01.03;01.10"

  Scenario: The change of the release time is cancelled
    Given I am on the "local_oer > release time" page logged in as "admin"
    When I press "Cancel"
    Then I should see "Release settings"

  @javascript
  @accessibility
  Scenario Outline: The management pages are accessible
    Given the following "local_oer > releases" exist:
      | course |
      | C1     |
    And the following "local_oer > log entries" exist:
      | course | message             |
      | C1     | Something was wrong |
    When I am on the "local_oer > <page>" page logged in as "admin"
    Then the page should meet accessibility standards

    Examples:
      | page            |
      | release history |
      | log             |
      | release time    |
