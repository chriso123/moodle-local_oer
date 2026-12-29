@local @local_oer
Feature: The plugin can be configured
  In order to adapt the plugin to the needs of my organisation
  As a administrator
  I need to change the settings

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

  Scenario: Texts and lists are changed in the settings
    Given I am on the "local_oer > settings" page logged in as "admin"
    When I set the field "Upload information" to "Our rules for OER"
    And I set the field "Text for users without access" to "Ask the OER team"
    And I press "Save changes"
    Then I should see "Changes saved"
    And I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    And I should see "Our rules for OER"
    And I should not see "By uploading your teaching and learning materials"
    And I am on the "Course 1" "local_oer > main page" page logged in as "admin"
    And I should see "Ask the OER team"

  Scenario: Files that do not meet new requirements are not released anymore
    Given the following "activities" exist:
      | activity | course | name     | defaultfilename |
      | resource | C1     | Lecture  | lecture.pdf     |
      | resource | C1     | Exercise | exercise.pdf    |
    And the following "local_oer > elements" exist:
      | course | file         | license | author       | state   | tags     |
      | C1     | lecture.pdf  | cc-4.0  | Ada Lovelace | release |          |
      | C1     | exercise.pdf | cc-4.0  | Ada Lovelace | release | teaching |
    When I am on the "local_oer > settings" page logged in as "admin"
    And I set the field "Required fields" to "tags"
    And I press "Save changes"
    And I should see "Changes saved"
    And I am on the "local_oer > release history" page
    And I press "Create snapshots now"
    Then "Course 1" row "Files" column of "generaltable" table should contain "1"

  Scenario: The list of authorised users can be reached in the administration
    Given I log in as "admin"
    When I navigate to "Plugins > Local plugins > OER > OER Clearance" in site administration
    Then I should see "Choose user(s)"

  @javascript
  Scenario: Additional settings are only shown when they are used
    Given I am on the "local_oer > settings" page logged in as "admin"
    And I should not see "Set customfield visibility level"
    When I click on "Add course customfields" "checkbox"
    Then I should see "Set customfield visibility level"
