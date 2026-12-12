@qtype @qtype_imageselect @javascript
Feature: Confetti for a right imageselect answer
  As a student
  In order to feel good about a right answer
  I want to see confetti when I get an imageselect question right

  Background:
    Given the following "users" exist:
      | username |
      | student  |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "course enrolments" exist:
      | user    | course | role    |
      | student | C1     | student |
    And the following "activities" exist:
      | activity | name   | course | preferredbehaviour |
      | quiz     | Quiz 1 | C1     | immediatefeedback  |
    And the following "question categories" exist:
      | contextlevel    | reference | name           |
      | Activity module | Quiz 1    | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype       | name    | template |
      | Test questions   | imageselect | Animals | animals  |
    And quiz "Quiz 1" contains the following questions:
      | question | page |
      | Animals  | 1    |

  Scenario: Confetti is thrown when the answer is checked and right
    Given I am on the "Quiz 1" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    When I click on image "Tall" in question "1"
    And I press "Check"
    Then image "Tall" in question "1" should be correct
    And "body > canvas" "css_element" should exist

  Scenario: No confetti for a wrong answer
    Given I am on the "Quiz 1" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    When I click on image "Square" in question "1"
    And I press "Check"
    Then image "Square" in question "1" should be incorrect
    And "body > canvas" "css_element" should not exist

  Scenario: No confetti when it is turned off
    Given the following config values are set as admin:
      | config   | value | plugin            |
      | confetti | 0     | qtype_imageselect |
    And I am on the "Quiz 1" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    When I click on image "Tall" in question "1"
    And I press "Check"
    Then image "Tall" in question "1" should be correct
    And "body > canvas" "css_element" should not exist

  Scenario: The admin can pick a preset and preview it
    Given I log in as "admin"
    And I visit "/admin/settings.php?section=qtypesettingimageselect"
    Then I should see "Throw confetti"
    And "Confetti text" "field" should not be visible
    When I set the field "Confetti preset" to "Text"
    Then "Confetti text" "field" should be visible
    When I set the field "Confetti text" to "⭐"
    And I press "Preview confetti"
    Then "body > canvas" "css_element" should exist
    When I set the field "Throw confetti" to "0"
    Then "Confetti preset" "field" should not be visible
