@calendartype @calendartype_ethiopian
Feature: Ethiopian dates across the site
  In order to plan with the calendar my school uses
  As a teacher in Ethiopia
  I need Moodle to show and take dates in the Ethiopian calendar

  Background:
    Given the following config values are set as admin:
      | calendartype | ethiopian |
    And the following "users" exist:
      | username | firstname | lastname | calendartype |
      | teacher1 | Selam     | Tesfaye  | ethiopian    |
      | teacher2 | Dawit     | Bekele   | gregorian    |
    And the following "courses" exist:
      | fullname | shortname | calendartype |
      | Biology  | BIO1      | ethiopian    |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | BIO1   | editingteacher |
      | teacher2 | BIO1   | editingteacher |

  Scenario: The month view counts in Ethiopian months, Pagume included
    Given I log in as "teacher1"
    When I visit "/calendar/view.php?view=month&time=1796292000"
    Then I should see "Hidar 2019"
    And I visit "/calendar/view.php?view=month&time=1818752400"
    And I should see "Nehase 2019"
    And I click on "Pagume" "link" in the ".calendar-controls" "css_element"
    And I should see "Pagume 2019"

  Scenario: A course set to Ethiopian takes Ethiopian dates, even from a Gregorian user
    Given I am on the "BIO1" "Course" page logged in as "teacher2"
    And I navigate to "Settings" in current page administration
    And the "startdate[month]" select box should contain "Pagume"
    When I set the following fields to these values:
      | startdate[day]   | 1        |
      | startdate[month] | Meskerem |
      | startdate[year]  | 2019     |
    And I press "Save and display"
    And I navigate to "Settings" in current page administration
    Then the following fields match these values:
      | startdate[day]   | 1        |
      | startdate[month] | Meskerem |
      | startdate[year]  | 2019     |

  Scenario: People who chose Gregorian keep Gregorian dates outside the course
    Given I log in as "teacher2"
    When I visit "/calendar/view.php?view=month&time=1796292000"
    Then I should see "December 2026"
    And I should not see "Hidar 2019"
