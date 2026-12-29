@local @local_oer @javascript
Feature: The metadata of a file can be edited
  In order to release a file as OER
  As a teacher
  I need to add the necessary metadata and mark the file for release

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

  Scenario: A file is prepared for release
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Edit" "link" in the "lecture.pdf" "local_oer > Element"
    And I set the following fields to these values:
      | Title    | Introduction to OER                  |
      | Abstract | First lecture                        |
      | Licence  | Creative Commons - 4.0 International |
    And I click on "Add person" "link"
    And I set the following fields to these values:
      | Role       | Author   |
      | First name | Ada      |
      | Last name  | Lovelace |
    And I click on "Add person" "button" in the "Add person" "dialogue"
    And "Author: Ada Lovelace" "button" should exist
    And I set the field "Tags" to "teaching"
    And I press the enter key
    And "teaching" "button" should exist
    And I set the field "Marked for release" to "1"
    And I click on "Save changes" "button" in the "lecture.pdf" "dialogue"
    Then I should see "Marked for release" in the "Introduction to OER" "local_oer > Element"
    And I should see "All requirements are met." in the "Introduction to OER" "local_oer > Element"
    And I click on "Edit" "link" in the "Introduction to OER" "local_oer > Element"
    And the following fields match these values:
      | Title              | Introduction to OER                  |
      | Abstract           | First lecture                        |
      | Licence            | Creative Commons - 4.0 International |
      | Marked for release | 1                                    |
    And "Author: Ada Lovelace" "button" should exist
    And "teaching" "button" should exist

  Scenario: Files that do not meet the requirements cannot be marked for release
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Edit" "link" in the "lecture.pdf" "local_oer > Element"
    And I set the field "Marked for release" to "1"
    And I click on "Save changes" "button" in the "lecture.pdf" "dialogue"
    Then I should see "A Creative Commons or Public Domain license is required to release files."
    And I should see "Wrong license for release selected"
    And I should see "A person with the role"
    And I click on "Cancel" "button" in the "lecture.pdf" "dialogue"
    And I should see "Not marked for release" in the "lecture.pdf" "local_oer > Element"

  Scenario: Additional fields can be required
    Given the following config values are set as admin:
      | requiredfields | description,context,tags,resourcetype | local_oer |
    And the following "local_oer > elements" exist:
      | course | file        | license | author       | context |
      | C1     | lecture.pdf | cc-4.0  | Ada Lovelace | 0       |
    And I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Edit" "link" in the "lecture.pdf" "local_oer > Element"
    And I set the field "Marked for release" to "1"
    And I click on "Save changes" "button" in the "lecture.pdf" "dialogue"
    Then I should see "To release a context must be set"
    And I should see "At least one tag is necessary for release."
    And I should see "A resource has to be selected for release."
    And I should see "An abstract is necessary for release."

  Scenario: The title is required
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Edit" "link" in the "lecture.pdf" "local_oer > Element"
    And I set the field "Title" to ""
    And I click on "Save changes" "button" in the "lecture.pdf" "dialogue"
    Then I should see "Required" in the "lecture.pdf" "dialogue"

  Scenario: Changes can be cancelled
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Edit" "link" in the "lecture.pdf" "local_oer > Element"
    And I set the field "Title" to "Other title"
    And I click on "Cancel" "button" in the "lecture.pdf" "dialogue"
    Then "lecture.pdf" "dialogue" should not exist
    And I should see "lecture.pdf"
    And I should not see "Other title"

  Scenario: A file is ignored
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Edit" "link" in the "lecture.pdf" "local_oer > Element"
    And I set the field "Ignored" to "1"
    And I click on "Save changes" "button" in the "lecture.pdf" "dialogue"
    Then I should see "Ignored" in the "lecture.pdf" "local_oer > Element"

  Scenario: People and tags can be removed
    Given the following "local_oer > elements" exist:
      | course | file        | license | author       | tags        |
      | C1     | lecture.pdf | cc-4.0  | Ada Lovelace | first,other |
    And I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    And I click on "Edit" "link" in the "lecture.pdf" "local_oer > Element"
    When I click on "Author: Ada Lovelace" "button"
    And I click on "first" "button"
    Then "Author: Ada Lovelace" "button" should not exist
    And "first" "button" should not exist
    And "other" "button" should exist
    And I click on "Save changes" "button" in the "lecture.pdf" "dialogue"
    And I should see "Not all requirements are met." in the "lecture.pdf" "local_oer > Element"

  Scenario: Both names are necessary to add a person
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Edit" "link" in the "lecture.pdf" "local_oer > Element"
    And I click on "Add person" "link"
    And I set the field "First name" to "Ada"
    And I click on "Add person" "button" in the "Add person" "dialogue"
    Then "Add person" "dialogue" should be visible
    And "Author: Ada" "button" should not exist

  Scenario: Names can contain spaces and special characters
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Edit" "link" in the "lecture.pdf" "local_oer > Element"
    And I click on "Add person" "link"
    And I set the following fields to these values:
      | First name | Ada María      |
      | Last name  | O'Neill-Müller |
    And I click on "Add person" "button" in the "Add person" "dialogue"
    Then "Author: Ada María O'Neill-Müller" "button" should exist
    And I click on "Save changes" "button" in the "lecture.pdf" "dialogue"
    And I click on "Edit" "link" in the "lecture.pdf" "local_oer > Element"
    And "Author: Ada María O'Neill-Müller" "button" should exist

  Scenario: Names stored URL encoded by former versions are readable
    Given the following "local_oer > elements" exist:
      | course | file        | license | author                 |
      | C1     | lecture.pdf | cc-4.0  | Ada%20Mar%C3%ADa Lopez |
    And I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Edit" "link" in the "lecture.pdf" "local_oer > Element"
    Then "Author: Ada María Lopez" "button" should exist

  Scenario: Tags can contain special characters and parts of other tags
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Edit" "link" in the "lecture.pdf" "local_oer > Element"
    And I set the field "Tags" to "C++ basics"
    And I press the enter key
    And I set the field "Tags" to "C++"
    And I press the enter key
    And I set the field "Tags" to "basics"
    And I press the enter key
    Then "x C++ basics" "button" should exist
    And "x C++" "button" should exist
    And "x basics" "button" should exist

  Scenario: Files edited in another course are read only
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 2 | C2        |
    And the following "activities" exist:
      | activity | course | name    | defaultfilename |
      | resource | C2     | Lecture | lecture.pdf     |
    And the following "local_oer > elements" exist:
      | course | file        | title       | license | author       |
      | C2     | lecture.pdf | Used before | cc-4.0  | Ada Lovelace |
    And I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "a[title='Edit']" "css_element" in the "Used before" "local_oer > Element"
    Then I should see "The metadata of this file has already been edited in another course."
    And "Save changes" "button" should not exist
    And I click on "Show stored metadata" "text"
    And I should see "Author: Ada Lovelace"

  Scenario: Released files are read only
    Given the following "local_oer > elements" exist:
      | course | file        | license | author       | state   |
      | C1     | lecture.pdf | cc-4.0  | Ada Lovelace | release |
    And the following "local_oer > releases" exist:
      | course |
      | C1     |
    And I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    And I should see "Released" in the "lecture.pdf" "local_oer > Element"
    When I click on "Edit" "link" in the "lecture.pdf" "local_oer > Element"
    Then I should see "This file has already been released and cannot be edited anymore."
    And "Save changes" "button" should not exist

  Scenario Outline: The title of a file is shown as it has been entered
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Edit" "link" in the "lecture.pdf" "local_oer > Element"
    And I set the field "Title" to "<title>"
    And I click on "Save changes" "button" in the "lecture.pdf" "dialogue"
    Then I should see "<title>" in the ".card-title" "css_element"
    And I click on "Display dropdown" "button"
    And I click on "Select list view" "menuitem"
    And I should see "<title>" in the ".card-title" "css_element"

    Examples:
      | title                      |
      | Questions & answers        |
      | A &quot;quoted&quot; title |

  Scenario Outline: Encoded characters in the title of a file are not used as HTML
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Edit" "link" in the "lecture.pdf" "local_oer > Element"
    And I set the field "Title" to "Encoded <title>"
    And I click on "Save changes" "button" in the "lecture.pdf" "dialogue"
    Then I should see "Encoded" in the ".card-title" "css_element"
    And ".card-title b" "css_element" should not exist
    And I click on "Edit" "link" in the "Encoded" "local_oer > Element"
    And I should see "Encoded" in the ".modal-title" "css_element"
    And ".modal-title b" "css_element" should not exist

    Examples:
      | title                         |
      | &#92;u003cb&#92;u003ex        |
      | &#60;b&#62;x&#60;/b&#62;      |
      | &lt;b&gt;x&lt;/b&gt;          |

  @accessibility
  Scenario: The form is accessible
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Edit" "link" in the "lecture.pdf" "local_oer > Element"
    Then "Save changes" "button" should be visible
    And the page should meet accessibility standards
