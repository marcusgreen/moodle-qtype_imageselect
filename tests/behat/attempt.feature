@qtype @qtype_imageselect @javascript
Feature: Attempt and review imageselect questions
  As a student
  In order to answer imageselect questions
  I need to select images with the mouse or keyboard and see clear feedback

  Background:
    Given the following "users" exist:
      | username |
      | teacher  |
      | student  |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "course enrolments" exist:
      | user    | course | role           |
      | teacher | C1     | editingteacher |
      | student | C1     | student        |
    And the following "activities" exist:
      | activity | name   | course |
      | quiz     | Quiz 1 | C1     |
    And the following "question categories" exist:
      | contextlevel    | reference | name           |
      | Activity module | Quiz 1    | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype       | name    | template |
      | Test questions   | imageselect | Animals | animals  |
      | Test questions   | imageselect | Shapes  | animals  |
    And quiz "Quiz 1" contains the following questions:
      | question | page |
      | Animals  | 1    |
      | Shapes   | 1    |

  @accessibility
  Scenario: Select images by keyboard and mouse in two questions on one page
    Given I am on the "Quiz 1" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    When I focus on image "Tall" in question "1"
    And I press the space key
    And I click on image "Square" in question "2"
    Then image "Tall" in question "1" should be selected
    And image "Square" in question "1" should not be selected
    And image "Square" in question "2" should be selected
    And image "Tall" in question "2" should not be selected
    And image "Tall" in question "1" should be enabled
    # Every image shows a checkbox, empty until it is chosen, so the tick means "chosen" not "right".
    And "(//div[contains(@class, 'que') and contains(@class, 'imageselect')])[1]//div[contains(@class, 'imageselect-tile')][.//span[contains(@class, 'imageselect-caption')][normalize-space(.) = 'Square']]//span[contains(@class, 'imageselect-check')]" "xpath_element" should be visible
    And "(//div[contains(@class, 'que') and contains(@class, 'imageselect')])[1]//div[contains(@class, 'imageselect-tile')][.//span[contains(@class, 'imageselect-caption')][normalize-space(.) = 'Tall']]//span[contains(@class, 'imageselect-check')]" "xpath_element" should be visible
    And the "(//div[contains(@class, 'que') and contains(@class, 'imageselect')])[1]//div[contains(@class, 'qtype_imageselect')]" "xpath_element" should meet accessibility standards with "best-practice" extra tests

  @accessibility
  Scenario: Review shows correct, incorrect and missed images
    Given I am on the "Quiz 1" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    And I click on image "Tall" in question "1"
    And I click on image "Square" in question "2"
    When I follow "Finish attempt ..."
    And I press "Submit all and finish"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    Then image "Tall" in question "1" should be correct
    And image "Square" in question "2" should be incorrect
    And image "Tall" in question "2" should be missed
    And "(//div[contains(@class, 'que') and contains(@class, 'imageselect')])[1]//div[contains(@class, 'imageselect-tile')][.//span[contains(@class, 'imageselect-caption')][normalize-space(.) = 'Tall']]//span[contains(@class, 'imageselect-check')]" "xpath_element" should be visible
    And I should see "Yes, it is three times taller than it is wide." in the "(//div[contains(@class, 'que') and contains(@class, 'imageselect')])[1]" "xpath_element"
    And I should not see "A square is as wide as it is tall." in the "(//div[contains(@class, 'que') and contains(@class, 'imageselect')])[1]" "xpath_element"
    And I should see "A square is as wide as it is tall." in the "(//div[contains(@class, 'que') and contains(@class, 'imageselect')])[2]" "xpath_element"
    And I should not see "Yes, it is three times taller than it is wide." in the "(//div[contains(@class, 'que') and contains(@class, 'imageselect')])[2]" "xpath_element"
    And image "Tall" in question "1" should be disabled
    And the "(//div[contains(@class, 'que') and contains(@class, 'imageselect')])[2]//div[contains(@class, 'qtype_imageselect')]" "xpath_element" should meet accessibility standards with "best-practice" extra tests
