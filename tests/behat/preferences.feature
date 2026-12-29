@local @local_oer @javascript
Feature: Preferences are used as default for the metadata of files
  In order to save time when editing files
  As a teacher
  I need to define values that are used for all files of my course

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

  Scenario: Preferences are used for files that have not been edited
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Preferences" "button"
    And I set the following fields to these values:
      | Licence  | Creative Commons - 4.0 International |
      | Language | English                              |
    And I click on "Add person" "link"
    And I set the following fields to these values:
      | First name | Ada      |
      | Last name  | Lovelace |
    And I click on "Add person" "button" in the "Add person" "dialogue"
    And "Author: Ada Lovelace" "button" should exist
    And I set the field "Tags" to "teaching"
    And I press the enter key
    And "teaching" "button" should exist
    And I click on "Save changes" "button" in the "Preferences" "dialogue"
    And I click on "Edit" "link" in the "lecture.pdf" "local_oer > Element"
    Then the following fields match these values:
      | Licence  | Creative Commons - 4.0 International |
      | Language | English                              |
    And "Author: Ada Lovelace" "button" should exist
    And "teaching" "button" should exist

  Scenario: Files are ignored when it is set in the preferences
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Preferences" "button"
    And I set the field "Ignored" to "1"
    And I click on "Save changes" "button" in the "Preferences" "dialogue"
    Then I should see "Ignored" in the "lecture.pdf" "local_oer > Element"

  @accessibility
  Scenario: Stored preferences are shown in the form
    Given the following "local_oer > preferences" exist:
      | course | license | tags     | author       |
      | C1     | cc-4.0  | teaching | Ada Lovelace |
    And I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Preferences" "button"
    Then the field "Licence" matches value "Creative Commons - 4.0 International"
    And "teaching" "button" should exist
    And "Author: Ada Lovelace" "button" should exist
    And the page should meet accessibility standards

  Scenario: Already edited files can be reset to the preferences
    Given the following "local_oer > preferences" exist:
      | course | license |
      | C1     | cc-4.0  |
    And the following "local_oer > elements" exist:
      | course | file        | title   | license |
      | C1     | lecture.pdf | Lecture | public  |
    And I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    And I click on "Edit" "link" in the "Lecture" "local_oer > Element"
    And the field "Licence" matches value "Public domain"
    When I click on "Reset" "link"
    Then the field "Licence" matches value "Creative Commons - 4.0 International"
    And the field "Title" matches value "Lecture"
