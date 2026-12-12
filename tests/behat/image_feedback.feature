@qtype @qtype_imageselect @javascript
Feature: Per-image feedback in the imageselect question form
  As a teacher
  In order to tell students why an image is right or wrong
  I need to enter short feedback for each image without making the form long

  Background:
    Given the following "users" exist:
      | username |
      | teacher  |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "course enrolments" exist:
      | user    | course | role           |
      | teacher | C1     | editingteacher |
    And the following "activities" exist:
      | activity | name   | course |
      | quiz     | Quiz 1 | C1     |
    And the following "question categories" exist:
      | contextlevel    | reference | name           |
      | Activity module | Quiz 1    | Test questions |

  @accessibility
  Scenario: Feedback boxes start collapsed and the placeholder follows "Is correct"
    Given I am on the "Course 1" "core_question > course question bank" page logged in as teacher
    And I press "Create a new question ..."
    And I set the field "Imageselect" to "1"
    And I click on "Add" "button" in the "Choose a question type to add" "dialogue"
    Then "#id_imagefeedback_0" "css_element" should not be visible
    And the "aria-expanded" attribute of "#fgroup_id_imagedetails_0 .imageselect-feedbacktoggle" "css_element" should contain "false"
    When I click on "Feedback" "button" in the "#fgroup_id_imagedetails_0" "css_element"
    Then "#id_imagefeedback_0" "css_element" should be visible
    And "#id_imagefeedback_1" "css_element" should not be visible
    And the "aria-expanded" attribute of "#fgroup_id_imagedetails_0 .imageselect-feedbacktoggle" "css_element" should contain "true"
    And the "placeholder" attribute of "#id_imagefeedback_0" "css_element" should contain "Why this image is wrong"
    When I set the field "id_fraction_0" to "1"
    Then the "placeholder" attribute of "#id_imagefeedback_0" "css_element" should contain "Why this image is right"
    And the "#fgroup_id_imagedetails_0" "css_element" should meet accessibility standards with "best-practice" extra tests
    And the "#fitem_id_imagefeedback_0" "css_element" should meet accessibility standards with "best-practice" extra tests
    When I click on "Feedback" "button" in the "#fgroup_id_imagedetails_0" "css_element"
    Then "#id_imagefeedback_0" "css_element" should not be visible

  Scenario: Saved feedback is shown open and can be changed
    Given the following "questions" exist:
      | questioncategory | qtype       | name    | template |
      | Test questions   | imageselect | Animals | animals  |
    And I am on the "Animals" "core_question > edit" page logged in as "teacher"
    Then "#id_imagefeedback_0" "css_element" should be visible
    And the field "id_imagefeedback_0" matches value "A square is as wide as it is tall."
    And the "aria-expanded" attribute of "#fgroup_id_imagedetails_0 .imageselect-feedbacktoggle" "css_element" should contain "true"
    When I set the field "id_imagefeedback_0" to "Squares have four equal sides."
    And I set the field "id_imagefeedback_1" to ""
    And I press "id_submitbutton"
    And I choose "Edit question" action for "Animals" in the question bank
    Then the field "id_imagefeedback_0" matches value "Squares have four equal sides."
    And "#id_imagefeedback_1" "css_element" should not be visible
