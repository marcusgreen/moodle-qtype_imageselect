<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace qtype_imageselect;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/imageselect/tests/helper.php');

/**
 * Unit tests for the imageselect question type class.
 *
 * @package    qtype_imageselect
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_imageselect::class)]
final class questiontype_test extends \advanced_testcase {
    /**
     * Make a draft area holding one audio file.
     *
     * @return int the draft item id.
     */
    protected function make_audio_draft(): int {
        global $USER;
        $draftitemid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_string([
            'contextid' => \context_user::instance($USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftitemid,
            'filepath' => '/',
            'filename' => 'question.mp3',
        ], 'not really audio');
        return $draftitemid;
    }

    /**
     * Create an "animals" question with a question audio file.
     *
     * @return array the question and its category.
     */
    protected function create_question_with_audio(): array {
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        $question = $generator->create_question('imageselect', 'animals', [
            'category' => $category->id,
            'questionaudio' => $this->make_audio_draft(),
        ]);
        return [$question, $category];
    }

    /**
     * Count the non-directory files in a file area.
     *
     * @param int $contextid
     * @param string $filearea
     * @param int $itemid
     * @return int
     */
    protected function count_files(int $contextid, string $filearea, int $itemid): int {
        $fs = get_file_storage();
        return count($fs->get_area_files($contextid, 'qtype_imageselect', $filearea, $itemid, 'id', false));
    }

    public function test_save_question_stores_audio(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        [$question, $category] = $this->create_question_with_audio();

        $fs = get_file_storage();
        $files = $fs->get_area_files($category->contextid, 'qtype_imageselect', 'questionaudio', $question->id, 'id', false);
        $this->assertCount(1, $files);
        $this->assertEquals('question.mp3', reset($files)->get_filename());
    }

    public function test_save_question_without_audio(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        $question = $generator->create_question('imageselect', 'animals', ['category' => $category->id]);

        $this->assertEquals(0, $this->count_files($category->contextid, 'questionaudio', $question->id));
    }

    public function test_move_files(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        [$question, $category] = $this->create_question_with_audio();
        $imageids = $DB->get_fieldset_select('question_imageselect_images', 'id', 'questionid = ?', [$question->id]);
        $this->assertCount(2, $imageids);

        $course = $this->getDataGenerator()->create_course();
        $qbank = $this->getDataGenerator()->create_module('qbank', ['course' => $course->id]);
        $newcontextid = \context_module::instance($qbank->cmid)->id;

        \question_bank::get_qtype('imageselect')->move_files($question->id, $category->contextid, $newcontextid);

        $this->assertEquals(0, $this->count_files($category->contextid, 'questionaudio', $question->id));
        $this->assertEquals(1, $this->count_files($newcontextid, 'questionaudio', $question->id));
        foreach ($imageids as $imageid) {
            $this->assertEquals(0, $this->count_files($category->contextid, 'selectableimage', $imageid));
            $this->assertEquals(1, $this->count_files($newcontextid, 'selectableimage', $imageid));
        }
    }

    public function test_delete_question_removes_files_and_images(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        [$question, $category] = $this->create_question_with_audio();
        $imageids = $DB->get_fieldset_select('question_imageselect_images', 'id', 'questionid = ?', [$question->id]);
        $this->assertEquals(1, $this->count_files($category->contextid, 'selectableimage', reset($imageids)));

        \question_bank::get_qtype('imageselect')->delete_question($question->id, $category->contextid);

        $this->assertEquals(0, $this->count_files($category->contextid, 'questionaudio', $question->id));
        foreach ($imageids as $imageid) {
            $this->assertEquals(0, $this->count_files($category->contextid, 'selectableimage', $imageid));
        }
        $this->assertFalse($DB->record_exists('question_imageselect_images', ['questionid' => $question->id]));
    }

    public function test_save_question_removes_files_of_removed_images(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        [$question, $category] = $this->create_question_with_audio();
        $imageids = $DB->get_fieldset_sql(
            'SELECT id FROM {question_imageselect_images} WHERE questionid = ? ORDER BY no',
            [$question->id]
        );
        $removedid = end($imageids);

        // Re-save with only the first image.
        $formdata = (new \qtype_imageselect_test_helper())->get_imageselect_question_form_data_animals();
        $formdata->id = $question->id;
        $formdata->context = \context::instance_by_id($category->contextid);
        foreach (['imageitem', 'imagelabel', 'fraction'] as $field) {
            $formdata->$field = array_slice($formdata->$field, 0, 1);
        }
        $formdata->fraction[0] = 1;
        $formdata->noitems = 1;
        \question_bank::get_qtype('imageselect')->save_question_options($formdata);

        $this->assertEquals(0, $this->count_files($category->contextid, 'selectableimage', $removedid));
        $this->assertFalse($DB->record_exists('question_imageselect_images', ['id' => $removedid]));
        // No questionaudio in the form data means the saved audio is left alone.
        $this->assertEquals(1, $this->count_files($category->contextid, 'questionaudio', $question->id));
    }

    /**
     * Export a question to Moodle XML.
     *
     * @param int $questionid
     * @return string the XML for the question, inside <quiz>.
     */
    protected function export_question(int $questionid): string {
        global $CFG;
        require_once($CFG->dirroot . '/question/format/xml/format.php');
        $questiondata = \question_bank::load_question_data($questionid);
        $exporter = new \qformat_xml();
        return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<quiz>\n" . $exporter->writequestion($questiondata) . "</quiz>\n";
    }

    public function test_export_to_xml(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        [$question] = $this->create_question_with_audio();
        $xml = $this->export_question($question->id);

        $this->assertStringContainsString('<question type="imageselect">', $xml);
        $this->assertStringContainsString('<imagepenalty>1.0000000</imagepenalty>', $xml);
        $this->assertMatchesRegularExpression('~<questionaudio>\s*<file name="question.mp3" path="/" encoding="base64">~', $xml);
        $this->assertMatchesRegularExpression(
            '~<image>\s*<no>1</no>\s*<text>Square</text>\s*<fraction>0.0000000</fraction>\s*' .
                '<feedback format="moodle_auto_format">\s*<text>A square is as wide as it is tall.</text>\s*</feedback>\s*' .
                '<file name="square_600x600.jpg" path="/" encoding="base64">[^<]+</file>\s*</image>~',
            $xml
        );
        $this->assertMatchesRegularExpression('~<image>\s*<no>2</no>\s*<text>Tall</text>\s*<fraction>1.0000000</fraction>~', $xml);
        $this->assertStringContainsString(\test_question_maker::STANDARD_OVERALL_CORRECT_FEEDBACK, $xml);
    }

    public function test_xml_round_trip(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        [$question] = $this->create_question_with_audio();
        $xmlfile = make_request_directory() . '/question.xml';
        file_put_contents($xmlfile, $this->export_question($question->id));

        // Import into a new question bank.
        $course = $this->getDataGenerator()->create_course();
        $qbank = $this->getDataGenerator()->create_module('qbank', ['course' => $course->id]);
        $context = \context_module::instance($qbank->cmid);
        $importer = new \qformat_xml();
        $importer->setContexts([$context]);
        $importer->setCourse($course);
        $importer->setCategory(question_get_default_category($context->id, true));
        $importer->setFilename($xmlfile);
        $importer->setRealfilename('question.xml');
        $importer->setMatchgrades('error');
        $importer->setStoponerror(true);
        $importer->set_display_progress(false);
        $this->assertTrue($importer->importprocess());

        $newid = $DB->get_field_sql(
            'SELECT MAX(id) FROM {question} WHERE qtype = ?',
            ['imageselect']
        );
        $this->assertNotEquals($question->id, $newid);
        $new = \question_bank::load_question_data($newid);

        $this->assertEquals('Image select animals', $new->name);
        $this->assertEquals(1, $new->options->imagepenalty);
        $this->assertEquals(
            \test_question_maker::STANDARD_OVERALL_PARTIALLYCORRECT_FEEDBACK,
            $new->options->partiallycorrectfeedback
        );
        $images = array_values($new->options->images);
        $this->assertEquals(['Square', 'Tall'], array_column($images, 'label'));
        $this->assertEquals([0, 1], array_map('floatval', array_column($images, 'fraction')));
        $this->assertEquals(1, $this->count_files($context->id, 'selectableimage', $images[0]->id));
        $this->assertEquals(1, $this->count_files($context->id, 'selectableimage', $images[1]->id));
        $this->assertEquals(1, $this->count_files($context->id, 'questionaudio', $newid));

        // A second export of the imported question gives the same XML, apart from the question id.
        $this->assertEquals(
            preg_replace('~<!-- question: \d+  -->~', '', $this->export_question($question->id)),
            preg_replace('~<!-- question: \d+  -->~', '', $this->export_question($newid))
        );
    }

    public function test_save_question_stores_image_feedback(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        [$question, $category] = $this->create_question_with_audio();
        $images = array_values(\question_bank::load_question_data($question->id)->options->images);
        $this->assertEquals('A square is as wide as it is tall.', $images[0]->feedback);
        $this->assertEquals(FORMAT_MOODLE, $images[0]->feedbackformat);
        $this->assertEquals('Yes, it is three times taller than it is wide.', $images[1]->feedback);

        // Clearing a feedback box clears the stored feedback.
        $formdata = (new \qtype_imageselect_test_helper())->get_imageselect_question_form_data_animals();
        $formdata->id = $question->id;
        $formdata->context = \context::instance_by_id($category->contextid);
        $formdata->imagefeedback[0] = '  ';
        \question_bank::get_qtype('imageselect')->save_question_options($formdata);

        $this->assertSame('', $DB->get_field('question_imageselect_images', 'feedback', ['id' => $images[0]->id]));
        $this->assertEquals(
            'Yes, it is three times taller than it is wide.',
            $DB->get_field('question_imageselect_images', 'feedback', ['id' => $images[1]->id])
        );
    }

    public function test_shuffleimages_saved_and_exported(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        $plain = $generator->create_question('imageselect', 'animals', ['category' => $category->id]);
        $shuffled = $generator->create_question('imageselect', 'animals', [
            'category' => $category->id,
            'shuffleimages' => 1,
        ]);

        // Off by default.
        $this->assertEquals(0, $DB->get_field('question_imageselect', 'shuffleimages', ['questionid' => $plain->id]));
        $this->assertEquals(1, \question_bank::load_question_data($shuffled->id)->options->shuffleimages);
        $this->assertTrue((bool) \question_bank::load_question($shuffled->id)->shuffleimages);

        $this->assertStringContainsString('<shuffleimages>1</shuffleimages>', $this->export_question($shuffled->id));
        $this->assertStringContainsString('<shuffleimages>0</shuffleimages>', $this->export_question($plain->id));
    }

    public function test_default_mark_comes_from_the_form(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        // Both images right: the default mark is still the one entered, not 2.
        $question = $generator->create_question('imageselect', 'animals', [
            'category' => $category->id,
            'fraction' => [1, 1],
            'defaultmark' => 1,
        ]);
        $this->assertEquals(1, $DB->get_field('question', 'defaultmark', ['id' => $question->id]));

        $question = $generator->create_question('imageselect', 'animals', [
            'category' => $category->id,
            'defaultmark' => 3,
        ]);
        $this->assertEquals(3, $DB->get_field('question', 'defaultmark', ['id' => $question->id]));
    }

    public function test_image_penalty_saved_and_exported(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        // Square (wrong) gets its own penalty; Tall (right) is given one too, which is ignored.
        $question = $generator->create_question('imageselect', 'animals', [
            'category' => $category->id,
            'imagepenalties' => ['0.25', '0.5'],
        ]);

        $images = array_values($DB->get_records('question_imageselect_images', ['questionid' => $question->id], 'no'));
        $this->assertEqualsWithDelta(0.25, $images[0]->penalty, 1e-7);
        $this->assertNull($images[1]->penalty);

        $xml = $this->export_question($question->id);
        $this->assertMatchesRegularExpression('~<no>1</no>.*?<penalty>0.2500000</penalty>.*?</image>~s', $xml);
        preg_match_all('~<image>.*?</image>~s', $xml, $images);
        $this->assertEquals(1, substr_count(implode('', $images[0]), '<penalty>'));
    }
}

