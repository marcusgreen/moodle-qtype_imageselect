@qtype @qtype_imageselect @javascript
Feature: Question audio for imageselect questions
  As a teacher
  In order to support students who cannot yet read the question
  I need to add an audio file that plays under the question text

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

  @_file_upload
  Scenario: Upload question audio in the edit form and keep it after saving
    Given the following "questions" exist:
      | questioncategory | qtype       | name    | template |
      | Test questions   | imageselect | Animals | animals  |
    And I am on the "Animals" "core_question > edit" page logged in as "teacher"
    When I upload "question/type/imageselect/tests/fixtures/question.mp3" file to "Question audio" filemanager
    And I press "id_submitbutton"
    And I choose "Edit question" action for "Animals" in the question bank
    Then I should see "question.mp3" in the "Question audio" "form_row"

  @accessibility
  Scenario: The question audio player is shown above the images
    Given the following "questions" exist:
      | questioncategory | qtype       | name    | template     |
      | Test questions   | imageselect | Animals | animalsaudio |
    And quiz "Quiz 1" contains the following questions:
      | question | page |
      | Animals  | 1    |
    When I am on the "Quiz 1" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    Then ".qtype_imageselect .imageselect-audio" "css_element" should exist
    And "//div[contains(@class, 'imageselect-audio')]/following::fieldset[contains(@class, 'imageselect-choices')]" "xpath_element" should exist
    And the ".qtype_imageselect .imageselect-audio" "css_element" should meet accessibility standards with "best-practice" extra tests

  Scenario: No player is shown when the question has no audio
    Given the following "questions" exist:
      | questioncategory | qtype       | name    | template |
      | Test questions   | imageselect | Animals | animals  |
    And quiz "Quiz 1" contains the following questions:
      | question | page |
      | Animals  | 1    |
    When I am on the "Quiz 1" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    Then ".qtype_imageselect" "css_element" should exist
    And ".imageselect-audio" "css_element" should not exist
