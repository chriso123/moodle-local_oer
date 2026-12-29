@local @local_oer @javascript
Feature: The metadata of the course is part of the released files
  In order to provide correct information about the course
  As a teacher
  I need to check and overwrite the metadata of my course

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

  @accessibility
  Scenario: Metadata of the course is overwritten
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Course Metadata" "button"
    And I expand all fieldsets
    And I click on "Overwrite" "checkbox" in the "Structure" "form_row"
    And I set the field "Structure" to "Seminar"
    And I click on "Save changes" "button" in the "Course Metadata" "dialogue"
    And "Course Metadata" "dialogue" should not exist
    And I click on "Course Metadata" "button"
    And I expand all fieldsets
    Then the field "Structure" matches value "Seminar"
    And the page should meet accessibility standards

  Scenario: The title of the course is required
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Course Metadata" "button"
    And I expand all fieldsets
    And I click on "Overwrite" "checkbox" in the "Title" "form_row"
    And I set the field "Title" to ""
    And I click on "Save changes" "button" in the "Course Metadata" "dialogue"
    And I expand all fieldsets
    Then I should see "Required" in the "Title" "form_row"

  Scenario: Metadata of a course can be ignored when there is another one
    Given the following "local_oer > external courses" exist:
      | course | coursecode | coursename      |
      | C1     | EXT1       | External course |
    And I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Course Metadata" "button"
    And I expand all fieldsets
    And the field "coursename_EXT1" matches value "External course"
    And I click on "[name^='ignored_moodlecourse'][type='checkbox']" "css_element"
    And I click on "Save changes" "button" in the "Course Metadata" "dialogue"
    And "Course Metadata" "dialogue" should not exist
    And I click on "Course Metadata" "button"
    Then I should see "(Ignore)" in the "Course Metadata" "dialogue"

  Scenario: The metadata of one course is necessary
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Course Metadata" "button"
    And I expand all fieldsets
    And I click on "[name^='ignored_moodlecourse'][type='checkbox']" "css_element"
    And I click on "Save changes" "button" in the "Course Metadata" "dialogue"
    And I expand all fieldsets
    Then I should see "At least one course information has to remain for the resulting file metadata"
