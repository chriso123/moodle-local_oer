@local @local_oer @javascript
Feature: The files of a course are listed
  In order to find the files I want to release
  As a teacher
  I need to filter, search and sort the files of my course

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
      | Course 2 | C2        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | teacher1 | C2     | editingteacher |
    And the following "local_oer > listed users" exist:
      | user     |
      | teacher1 |
    And the following "activities" exist:
      | activity | course | name    | defaultfilename |
      | resource | C1     | Alpha   | alpha.pdf       |
      | resource | C1     | Bravo   | bravo.txt       |
      | resource | C1     | Charlie | charlie.png     |
    And the following "local_oer > elements" exist:
      | course | file        | state   | license | author       |
      | C1     | bravo.txt   | release | cc-4.0  | Ada Lovelace |
      | C1     | charlie.png | ignore  |         |              |

  Scenario: A course without files shows an information
    When I am on the "Course 2" "local_oer > main page" page logged in as "teacher1"
    Then I should see "No files were found in the course."
    And "Filter dropdown" "button" should not exist

  @accessibility
  Scenario: The state of the files is shown
    When I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    Then I should see "Not marked for release" in the "alpha.pdf" "local_oer > Element"
    And I should see "Not all requirements are met." in the "alpha.pdf" "local_oer > Element"
    And I should see "Marked for release" in the "bravo.txt" "local_oer > Element"
    And I should see "All requirements are met." in the "bravo.txt" "local_oer > Element"
    And I should see "Ignored" in the "charlie.png" "local_oer > Element"
    And I click on "Filter dropdown" "button"
    And I click on "Show not ignored elements" "menuitem"
    And I should not see "charlie.png"
    And the page should meet accessibility standards

  Scenario Outline: Files can be filtered
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Filter dropdown" "button"
    And I click on "<filter>" "menuitem"
    Then I <alpha> see "alpha.pdf"
    And I <bravo> see "bravo.txt"
    And I <charlie> see "charlie.png"

    Examples:
      | filter                              | alpha      | bravo      | charlie    |
      | Show all elements                   | should     | should     | should     |
      | Show elements marked for release    | should not | should     | should not |
      | Show elements not marked for release | should    | should not | should not |
      | Show ignored elements               | should not | should not | should     |
      | Show not ignored elements           | should     | should     | should not |

  Scenario: A filter without results shows an information and can be changed
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Filter dropdown" "button"
    And I click on "Show released elements" "menuitem"
    Then I should see "No files are found with this filter setting."
    And I click on "Filter dropdown" "button"
    And I click on "Show all elements" "menuitem"
    And I should see "alpha.pdf"

  Scenario: Files can be searched by title
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I set the field "Search title" to "BRAV"
    Then I should see "bravo.txt"
    And I should not see "alpha.pdf"
    And I should not see "charlie.png"

  Scenario: Files can be sorted
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Sorting dropdown" "button"
    And I click on "Sort by title descending" "menuitem"
    Then "charlie.png" "text" should appear before "bravo.txt" "text"
    And "bravo.txt" "text" should appear before "alpha.pdf" "text"
    And I click on "Sorting dropdown" "button"
    And I click on "Sort by title ascending" "menuitem"
    And "alpha.pdf" "text" should appear before "bravo.txt" "text"
    And "bravo.txt" "text" should appear before "charlie.png" "text"

  @accessibility
  Scenario: The list view is remembered
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Display dropdown" "button"
    And I click on "Select list view" "menuitem"
    Then I should see "List" in the "Display dropdown" "button"
    And I should not see "More information"
    And I reload the page
    And I should see "List" in the "Display dropdown" "button"
    And I should see "Marked for release" in the "bravo.txt" "local_oer > Element"
    And I click on "Filter dropdown" "button"
    And I click on "Show not ignored elements" "menuitem"
    And I should not see "charlie.png"
    And the page should meet accessibility standards

  Scenario: Long lists are split into pages
    Given the following "activities" exist:
      | activity | course | name | defaultfilename |
      | resource | C1     | D    | delta.pdf       |
      | resource | C1     | E    | echo.pdf        |
    And I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    And I click on "Sorting dropdown" "button"
    And I click on "Sort by title ascending" "menuitem"
    And I should see "echo.pdf"
    When I set the field "Elements per page:" to "4"
    Then I should see "delta.pdf"
    And I should not see "echo.pdf"
    And I click on "Next" "link" in the "#local-oer-pagination" "css_element"
    And I should see "echo.pdf"
    And I should not see "delta.pdf"
    And I click on "Previous" "link" in the "#local-oer-pagination" "css_element"
    And I should see "delta.pdf"
    And I should not see "echo.pdf"
    And I set the field "Elements per page:" to "all"
    And I should see "alpha.pdf"
    And I should see "echo.pdf"
