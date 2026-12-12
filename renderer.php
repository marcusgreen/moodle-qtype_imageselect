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

/**
 * imageselect question renderer class.
 *
 * @package    qtype_imageselect
 * @copyright  Marcus Green 2021
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/question/type/rendererbase.php');

/**
 * Generates the output for imageselect questions.
 *
 * Each image is a native checkbox with a label wrapping the image, laid out
 * as a grid of tiles. Selection, keyboard use and screen reader state come
 * from the checkbox itself, so no JavaScript is needed.
 *
 * @copyright  Marcus Green 2021
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_imageselect_renderer extends qtype_with_combined_feedback_renderer {
    /**
     * Seconds after grading during which the response counts as just marked,
     * so confetti and the marking motion are shown. Reviewing later is quiet.
     */
    const JUST_MARKED_WINDOW = 30;

    /**
     * Render the question text and the selectable images.
     *
     * @param question_attempt $qa the question attempt to display.
     * @param question_display_options $options controls what should and should not be displayed.
     * @return string HTML fragment.
     */
    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        $question = $qa->get_question();
        $response = $qa->get_last_qt_data();

        $tiles = '';
        foreach ($question->get_ordered_images() as $image) {
            $selected = $question->is_image_selected($image->no, $response);
            $tiles .= $this->image_tile($qa, $image, $options, $selected);
        }

        $legend = html_writer::tag(
            'legend',
            get_string('imagestochoose', 'qtype_imageselect'),
            ['class' => 'visually-hidden']
        );
        $choices = html_writer::tag(
            'fieldset',
            $legend . html_writer::div($tiles, 'imageselect-grid'),
            ['class' => 'imageselect-choices']
        );

        $justmarked = $this->is_just_marked($qa, $options);
        if ($justmarked) {
            $this->throw_confetti($qa);
        }

        $classes = 'qtype_imageselect';
        if ($options->readonly) {
            $classes .= ' readonly';
        }
        if ($justmarked) {
            // Right images bounce and wrong ones shake, once (see styles.css).
            $classes .= ' imageselect-justmarked';
        }
        return html_writer::div(
            html_writer::div($question->format_questiontext($qa), 'qtext') .
                $this->question_audio($qa) .
                $choices,
            $classes
        );
    }

    /**
     * Whether the response has just been marked and the marks are shown.
     *
     * True straight after Check or Submit, not when the attempt is reviewed
     * later, so the celebration and motion happen once.
     *
     * @param question_attempt $qa the question attempt to display.
     * @param question_display_options $options controls what should and should not be displayed.
     * @return bool
     */
    protected function is_just_marked(question_attempt $qa, question_display_options $options): bool {
        return $options->correctness
            && $qa->get_state()->is_graded()
            && $qa->get_last_step()->get_timecreated() >= time() - self::JUST_MARKED_WINDOW;
    }

    /**
     * Throw confetti for a right answer, if the admin has it turned on.
     *
     * @param question_attempt $qa the question attempt, just marked.
     */
    protected function throw_confetti(question_attempt $qa): void {
        if ($qa->get_state() !== question_state::$gradedright) {
            return;
        }
        $config = get_config('qtype_imageselect');
        if (!($config->confetti ?? 1)) {
            return;
        }
        $this->page->requires->js_call_amd('qtype_imageselect/confetti', 'init', [[
            'preset' => $config->confettipreset ?? 'realistic',
            'text' => $config->confettitext ?? '',
        ]]);
    }

    /**
     * The player for the question audio, if the question has any.
     *
     * Uses the media players the admin has enabled, and falls back to a
     * download link when none of them can play the file. It never autoplays.
     *
     * @param question_attempt $qa the question attempt to display.
     * @return string HTML fragment, or '' if there is no question audio.
     */
    protected function question_audio(question_attempt $qa): string {
        $question = $qa->get_question();
        $file = self::get_area_file($qa, 'questionaudio', $question->id);
        if (!$file) {
            return '';
        }
        $url = self::get_url_for_file($qa, $file, 'questionaudio', $question->id);

        $mediamanager = core_media_manager::instance($this->page);
        $embedoptions = [core_media_manager::OPTION_BLOCK => true];
        if (!$mediamanager->can_embed_url($url, $embedoptions)) {
            $player = html_writer::link($url, get_string('questionaudiodownload', 'qtype_imageselect'));
        } else {
            $player = $mediamanager->embed_url(
                $url,
                get_string('questionaudiolabel', 'qtype_imageselect'),
                0,
                0,
                $embedoptions
            );
        }
        return html_writer::div($player, 'imageselect-audio');
    }

    /**
     * The correct, partially correct or incorrect feedback for the response.
     *
     * @param question_attempt $qa the question attempt to display.
     * @return string HTML fragment.
     */
    protected function specific_feedback(question_attempt $qa) {
        return $this->combined_feedback($qa);
    }

    /**
     * Render one selectable image as a tile.
     *
     * The hidden "off" input before the checkbox keeps the existing response
     * format: an unticked image still submits p{no}=off. As in
     * qtype_multichoice, it is left out when the question is readonly,
     * since nothing is submitted then.
     *
     * @param question_attempt $qa the question attempt.
     * @param stdClass $image the image record (id, no, label, labelformat, fraction).
     * @param question_display_options $options display options.
     * @param bool $selected whether the student has selected this image.
     * @return string HTML for the tile.
     */
    protected function image_tile(
        question_attempt $qa,
        stdClass $image,
        question_display_options $options,
        bool $selected
    ): string {
        $question = $qa->get_question();
        $fieldname = $qa->get_qt_field_name('p' . $image->no);

        // Feedback state, only once correctness is being shown.
        $tileclasses = ['imageselect-tile'];
        $feedback = '';
        $missedtag = '';
        if ($options->correctness) {
            $correct = (bool) $question->is_correct_selection($image->no);
            if ($selected) {
                $tileclasses[] = $correct ? 'is-correct' : 'is-incorrect';
                $feedback = html_writer::span($this->feedback_image($correct ? 1 : 0), 'imageselect-feedback');
            } else if ($correct && $options->rightanswer) {
                $tileclasses[] = 'is-missed';
                $missedtag = html_writer::span(
                    get_string('correctanswer', 'qtype_imageselect'),
                    'imageselect-missed badge'
                );
            }
        }

        $hidden = '';
        if (!$options->readonly) {
            $hidden = html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $fieldname, 'value' => 'off']);
        }

        $checkbox = [
            'type' => 'checkbox',
            'name' => $fieldname,
            'id' => $fieldname,
            'value' => 'on',
            'class' => 'imageselect-input visually-hidden',
        ];
        if ($selected) {
            $checkbox['checked'] = 'checked';
        }
        if ($options->readonly) {
            $checkbox['disabled'] = 'disabled';
        }

        // The caption names the image; without one, fall back to the alt text.
        $caption = '';
        if (trim($image->label ?? '') !== '') {
            $caption = $question->format_text(
                $image->label,
                $image->labelformat ?? FORMAT_HTML,
                $qa,
                'qtype_imageselect',
                'imagelabel',
                $image->id
            );
        }

        $label = html_writer::span(
            $this->image_tag($qa, $image, $caption) .
                // A box that fills with a dot when chosen, and the word
                // "Selected". Not a tick, which would read as "this is right"
                // before anything is marked. Hidden from screen readers, which
                // already announce the checkbox as checked.
                html_writer::span(
                    html_writer::span('', 'imageselect-check') . $this->selected_text(),
                    'imageselect-selection',
                    ['aria-hidden' => 'true']
                ) .
                $feedback,
            'imageselect-frame'
        );
        if ($caption !== '') {
            $label .= html_writer::span($caption, 'imageselect-caption');
        }
        $label .= $missedtag;

        // The teacher's feedback for this image, once the response is checked.
        $imagefeedback = '';
        if ($options->feedback && $selected && trim($image->feedback ?? '') !== '') {
            $feedbackid = $fieldname . '_feedback';
            $checkbox['aria-describedby'] = $feedbackid;
            $imagefeedback = html_writer::div(
                $question->format_text(
                    $image->feedback,
                    $image->feedbackformat ?? FORMAT_MOODLE,
                    $qa,
                    'qtype_imageselect',
                    'imagefeedback',
                    $image->id
                ),
                'imageselect-imagefeedback',
                ['id' => $feedbackid]
            );
        }

        return html_writer::div(
            $hidden .
                html_writer::empty_tag('input', $checkbox) .
                html_writer::tag('label', $label, ['for' => $fieldname, 'class' => 'imageselect-label']) .
                $imagefeedback,
            implode(' ', $tileclasses)
        );
    }

    /**
     * The "Selected" label shown next to the box on a chosen image, if the
     * admin has it turned on. CSS only shows it when the image is chosen.
     *
     * @return string HTML fragment, or '' if the label is turned off.
     */
    protected function selected_text(): string {
        if (!(get_config('qtype_imageselect')->showselectedtext ?? 0)) {
            return '';
        }
        return html_writer::span(get_string('selected', 'qtype_imageselect'), 'imageselect-selectedtext');
    }

    /**
     * The <img> for a tile, sized from the stored file to avoid layout shift.
     *
     * @param question_attempt $qa the question attempt.
     * @param stdClass $image the image record.
     * @param string $caption the formatted caption, or '' if there is none.
     * @return string HTML for the image, or a placeholder if the file is missing.
     */
    protected function image_tag(question_attempt $qa, stdClass $image, string $caption): string {
        // A caption already names the image for screen readers, so only use
        // alt text when there is no caption.
        $alt = $caption === '' ? get_string('imagealt', 'qtype_imageselect', $image->no) : '';

        $file = self::get_area_file($qa, 'selectableimage', $image->id);
        if (!$file) {
            return html_writer::span($alt, 'imageselect-noimage');
        }
        $attributes = [
            'src' => self::get_url_for_file($qa, $file, 'selectableimage', $image->id)->out(),
            'alt' => $alt,
            'class' => 'imageselect-image',
            // Not lazy: after Check the page is drawn at the top and then
            // scrolled back by core, and lazy tiles below the fold would only
            // start loading after that, so they would pop in late.
            'decoding' => 'async',
        ];
        if ($info = $file->get_imageinfo()) {
            $attributes['width'] = $info['width'];
            $attributes['height'] = $info['height'];
        }
        return html_writer::empty_tag('img', $attributes);
    }

    /**
     * Get the stored file in a file area, such as an image or the question audio.
     *
     * @param question_attempt $qa the question attempt.
     * @param string $filearea the file area.
     * @param int $itemid the image id, or the question id for the audio.
     * @return stored_file|null the file, or null if there is none.
     */
    protected static function get_area_file(question_attempt $qa, string $filearea, int $itemid): ?stored_file {
        $question = $qa->get_question();
        $fs = get_file_storage();
        foreach ($fs->get_area_files($question->contextid, 'qtype_imageselect', $filearea, $itemid, 'id') as $file) {
            if (!$file->is_directory()) {
                return $file;
            }
        }
        return null;
    }

    /**
     * Get the URL to serve a file within this attempt.
     *
     * @param question_attempt $qa the question attempt.
     * @param stored_file $file the file.
     * @param string $filearea the file area.
     * @param int $itemid the image id, or the question id for the audio.
     * @return moodle_url the URL.
     */
    protected static function get_url_for_file(
        question_attempt $qa,
        stored_file $file,
        string $filearea,
        int $itemid
    ): moodle_url {
        $question = $qa->get_question();
        return moodle_url::make_pluginfile_url(
            $question->contextid,
            'qtype_imageselect',
            $filearea,
            $qa->get_usage_id() . '/' . $qa->get_slot() . '/' . $itemid,
            '/',
            $file->get_filename()
        );
    }
}
