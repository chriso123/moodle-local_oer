@local @local_oer @javascript
Feature: The course metadata can be selected for each file
  In order to release files with the correct course information
  As a teacher
  I need to choose which course metadata is added to a file

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
    And the following "local_oer > listed users" exist:
      | user     |
      | teacher1 |
    And the following "activities" exist:
      | activity | course | name    | defaultfilename |
      | resource | C1     | Lecture | lecture.pdf     |
    And the following "local_oer > external courses" exist:
      | course | coursecode | coursename      |
      | C1     | EXT1       | External course |
    And the following "local_oer > elements" exist:
      | course | file        |
      | C1     | lecture.pdf |

  Scenario: The course metadata of a file is changed
    Given the following config values are set as admin:
      | coursetofile | 1 | local_oer |
    And I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Overwrite coursemetada for each file" "link" in the "lecture.pdf" "local_oer > Element"
    And I click on "External course" "checkbox"
    And I click on "Save changes" "button" in the "lecture.pdf" "dialogue"
    And "lecture.pdf" "dialogue" should not exist
    And I click on "Overwrite coursemetada for each file" "link" in the "lecture.pdf" "local_oer > Element"
    Then the field "External course" matches value "0"

  Scenario: The course metadata can be expanded in the selection
    Given the following config values are set as admin:
      | coursetofile | 1 | local_oer |
    And I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Overwrite coursemetada for each file" "link" in the "lecture.pdf" "local_oer > Element"
    Then I should not see "Objective" in the "lecture.pdf" "dialogue"
    And I click on "Show stored metadata" "link" in the "lecture.pdf" "dialogue"
    And I should see "Objective" in the "lecture.pdf" "dialogue"

  Scenario: The selection is only available when it is enabled in the settings
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    Then "Edit" "link" should exist in the "lecture.pdf" "local_oer > Element"
    And "Overwrite coursemetada for each file" "link" should not exist
