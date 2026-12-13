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
 * Defines the editing form for the imageselect question type.
 *
 * @copyright  THEYEAR YOURNAME (YOURCONTACTINFO)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
\qtype_imageselect\local\imageeditor\imageeditor::register_form_element();

/**
 * imageselect question editing form definition.
 *
 * @copyright  Marcus Green 2021
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_imageselect_edit_form extends question_edit_form {
    /**
     * The number of drop zones that get added at a time.
     */
    const ADD_NUM_ITEMS = 1;

    /**
     * The most image slots that can be added in one go.
     */
    const MAX_ADD_ITEMS = 10;

    /**
     * The default starting number of drop zones.
     */
    const START_NUM_ITEMS = 2;

    /**
     * The longest per-image feedback, in characters. It is meant to be short.
     */
    const IMAGE_FEEDBACK_MAXLENGTH = 1000;

    public function data_preprocessing($question) {
        $imageids = []; // Drag no -> dragid.
        // Initialise file picker for images.

        if (!empty($question->options)) {
            $question->images = [];
            foreach ($question->options->images as $image) {
                $imageindex = $image->no - 1;
                $question->images[$imageindex] = [];
                $imageids[$imageindex] = $image->id;
            }
            // Initialise the image editor elements.
            list(, $imagerepeats) = $this->get_image_item_repeats();
            $draftitemids = optional_param_array('imageitem', [], PARAM_INT);
            for ($imageindex = 0; $imageindex < $imagerepeats; ++$imageindex) {
                $draftitemid = $draftitemids[$imageindex] ?? 0;
                $itemid = $imageids[$imageindex] ?? null;

                file_prepare_draft_area($draftitemid, $this->context->id, 'qtype_imageselect',
                                        'selectableimage', $itemid, self::file_picker_options());

                $question->imageitem[$imageindex] = $draftitemid;
            }
            foreach ($question->options->images as $image) {
                // this should populate the file pickers with existing files
                $imageindex = $image->no - 1;
                if (!isset($question->imageitem[$imageindex])) {
                    /** used if there will be a lable/text entry */
                    $fileexists = false;
                } else {
                    $fileexists = self::file_uploaded($question->imageitem[$imageindex]);
                }
                $question->imagelabel[$imageindex] = $image->label;
                $question->imagefeedback[$imageindex] = $image->feedback ?? '';
                $question->imagepenalties[$imageindex] = isset($image->penalty) ? self::penalty_key($image->penalty) : '';
                $question->fraction[$imageindex] = $image->fraction;

            }
        }
        // Initialise the question audio file manager.
        $draftitemid = file_get_submitted_draft_itemid('questionaudio');
        file_prepare_draft_area(
            $draftitemid,
            $this->context->id,
            'qtype_imageselect',
            'questionaudio',
            $question->id ?? null,
            self::audio_picker_options()
        );
        $question->questionaudio = $draftitemid;

        /* populates the hints and adds clearincorrect and and shownumcorrect (true,true) */
        $question = $this->data_preprocessing_hints($question, true, true);
        return $question;
    }


    /**
     * Checks to see if a file has been uploaded.
     *
     * @param string $draftitemid The draft id
     *
     * @return bool true if files exist, false if not
     */
    public static function file_uploaded($draftitemid) {
        $draftareafiles = file_get_drafarea_files($draftitemid);
        do {
            $draftareafile = array_shift($draftareafiles->list);
        } while (null !== $draftareafile && '.' == $draftareafile->filename);
        if (null === $draftareafile) {
            return false;
        }

        return true;
    }

    /**
     * Options shared by all file pickers in the form.
     *
     * @return array array of filepicker options
     */
    public static function file_picker_options() {
        $filepickeroptions = [];
        $filepickeroptions['accepted_types'] = ['web_image'];
        $filepickeroptions['maxbytes'] = 0;
        $filepickeroptions['maxfiles'] = 1;
        $filepickeroptions['subdirs'] = 0;

        return $filepickeroptions;
    }

    /**
     * Options for the question audio file manager.
     *
     * @return array array of filemanager options
     */
    public static function audio_picker_options() {
        global $COURSE;
        return [
            'accepted_types' => ['web_audio'],
            'maxbytes' => $COURSE->maxbytes,
            'maxfiles' => 1,
            'subdirs' => 0,
        ];
    }

    /**
     * The choices for a wrong image's penalty: the question's penalty, or
     * one of the usual penalties, plus any other value already saved.
     *
     * @return array option value => label.
     */
    protected function get_image_penalty_options(): array {
        $penalties = [1.0, 0.5, 0.3333333, 0.25, 0.2, 0.1, 0.0];
        foreach ($this->question->options->images ?? [] as $image) {
            if (isset($image->penalty) && !in_array((float) $image->penalty, $penalties)) {
                $penalties[] = (float) $image->penalty;
            }
        }
        rsort($penalties);
        $options = ['' => get_string('imagepenaltyquestion', 'qtype_imageselect')];
        foreach ($penalties as $penalty) {
            $options[self::penalty_key($penalty)] = format_float(100 * $penalty, -1) . '%';
        }
        return $options;
    }

    /**
     * The select option value for a penalty, the same however it was stored.
     *
     * @param float|string $penalty
     * @return string
     */
    public static function penalty_key($penalty): string {
        return (string) round((float) $penalty, 7);
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $correctcount = 0;
        for ($imageindex = 0; $imageindex < $data['noitems']; ++$imageindex) {
             $fraction = (float) $data['fraction'][$imageindex];
            if ($fraction > 0) {
                $correctcount ++;
            }

        }
        if ($correctcount == 0) {
            $errors['questiontext'] = get_string('markonecorrect', 'qtype_imageselect');
        }
        if ($errors) {
            return $errors;
        } else {
            return true;
        }
    }

    public function qtype() {
        return 'imageselect';
    }

    protected function definition_inner($mform) {
        global $PAGE;

        $mform->removeelement('questiontext');
        $mform->addElement('editor', 'questiontext', get_string('questiontext', 'question'), ['rows' => 5],
        $this->editoroptions);
        $mform->setType('questiontext', PARAM_RAW);
        $mform->addHelpButton('questiontext', 'questiontext', 'qtype_imageselect');

        $mform->addElement(
            'filemanager',
            'questionaudio',
            get_string('questionaudio', 'qtype_imageselect'),
            null,
            self::audio_picker_options()
        );
        $mform->addHelpButton('questionaudio', 'questionaudio', 'qtype_imageselect');

        list($itemrepeatsatstart, $imagerepeats) = $this->get_image_item_repeats();
        $this->definition_selectable_images($mform, $itemrepeatsatstart);
        $this->definition_ai_image($mform, $imagerepeats);

        $mform->addElement('advcheckbox', 'shuffleimages', get_string('shuffleimages', 'qtype_imageselect'));
        $mform->addHelpButton('shuffleimages', 'shuffleimages', 'qtype_imageselect');
        $mform->setDefault('shuffleimages', 0);
        $PAGE->requires->js_call_amd('qtype_imageselect/image_feedback', 'init', [$mform->getAttribute('id')]);

        $mform->removeelement('generalfeedback');
        $mform->addElement('editor', 'generalfeedback', get_string('generalfeedback', 'question'), ['rows' => 10], $this->editoroptions);
        $mform->setType('generalfeedback', PARAM_RAW);
        $mform->addHelpButton('generalfeedback', 'generalfeedback', 'question');
        $this->add_penalty($mform);

        // To add combined feedback (correct, partial and incorrect).
        $this->add_combined_feedback_fields(true);
        // Adds hinting features.
        $this->add_interactive_settings(true, true);

    }

    /**
     * Add penalty for incorrectly selected text items. This is a fraction that is
     * multiplied by the number of correct responses. So if you select 2 correct
     * and 2 incorrect the and the penalty is .5 the calculation is 2*.5 =1 (of the incorrect)
     * then deduct 1 from the correct count of 2 giving  final result of 1
     * @param object $mform
     */
    protected function add_penalty($mform) {
        $config = get_config('qtype_imageselect');
        $penalties = array(
            1.0000000,
            0.5000000,
            0.3333333,
            0.2500000,
            0.2000000,
            0.1000000,
            0.0000000
        );
        if (!empty($this->question->imagepenalty) && !in_array($this->question->imagepenalty, $penalties)) {
            $penalties[] = $this->question->imagepenalty;
            sort($penalties);
        }

        $penaltyoptions = array();
        foreach ($penalties as $imagepenalty) {
            $penaltyoptions["{$imagepenalty}"] = (100 * $imagepenalty) . '%';
        }

        $mform->addElement('select', 'imagepenalty', get_string('imagepenalty', 'qtype_imageselect'), $penaltyoptions);
        $mform->addHelpButton('imagepenalty', 'imagepenalty', 'qtype_imageselect');
        $mform->setDefault('imagepenalty', $config->imagepenalty);
    }
    protected function definition_selectable_images($mform, $itemrepeatsatstart) {
        $this->repeat_elements($this->selectable_image($mform), $itemrepeatsatstart,
                $this->selectable_image_repeated_options(),
                'noitems', 'additems', $this->get_add_count(),
                get_string('addmoreimages', 'qtype_imageselect'), true);

        // Like "Generate sample responses" in qtype_aitext: replace the plain
        // add button with the button plus a box for how many images to add.
        $mform->removeElement('additems');
        $addgroup = [
            $mform->createElement('submit', 'additems', get_string('addmoreimages', 'qtype_imageselect')),
            $mform->createElement('select', 'additemsno', '',
                array_combine(range(1, self::MAX_ADD_ITEMS), range(1, self::MAX_ADD_ITEMS)), [
                    'title' => get_string('numimagestoadd', 'qtype_imageselect'),
                    'aria-label' => get_string('numimagestoadd', 'qtype_imageselect'),
                ]),
        ];
        $mform->addGroup($addgroup, 'additemsgroup', '', ' ', false);
        $mform->setType('additemsno', PARAM_INT);
        $mform->setDefault('additemsno', self::ADD_NUM_ITEMS);
    }

    /**
     * A row to generate an image with AI: what to draw, and which image slot
     * to put it in. ai_image.js does the generating; nothing here is saved.
     *
     * @param MoodleQuickForm $mform
     * @param int $imagerepeats the number of image slots on the form.
     */
    protected function definition_ai_image($mform, int $imagerepeats): void {
        global $PAGE;
        $imageeditor = \qtype_imageselect\local\imageeditor\imageeditor::class;
        $status = $imageeditor::get_ai_status($this->context);
        if (!$status->available) {
            // Tell site admins why the row is missing, unless they turned it off.
            if (is_siteadmin() && $status->reason && $status->reason !== $imageeditor::AI_SETTING_OFF) {
                $url = new \moodle_url('/admin/settings.php', ['section' => 'aiprovider']);
                $link = \html_writer::link($url, get_string('aiproviders', 'core_ai'));
                $message = $status->message ?? get_string('imageeditor_aistatus_' . $status->reason, 'qtype_imageselect', $link);
                $message .= ' ' . get_string('aistatusadminonly', 'qtype_imageselect');
                $label = get_string('aiimage', 'qtype_imageselect');
                $mform->addElement('static', 'aiimagestatus', $label, \html_writer::div($message, 'text-muted'));
            }
            return;
        }

        $slots = [];
        for ($i = 0; $i < $imagerepeats; $i++) {
            $slots[$i] = get_string('aislotoption', 'qtype_imageselect', $i + 1);
        }
        $group = [
            $mform->createElement('text', 'aiprompt', get_string('aiprompt', 'qtype_imageselect'), [
                'size' => 40,
                'maxlength' => 1000,
                'placeholder' => get_string('aipromptplaceholder', 'qtype_imageselect'),
                'aria-label' => get_string('aiprompt', 'qtype_imageselect'),
            ]),
            $mform->createElement('select', 'aislot', get_string('aislot', 'qtype_imageselect'), $slots, [
                'aria-label' => get_string('aislot', 'qtype_imageselect'),
            ]),
            $mform->createElement(
                'button',
                'aigenerate',
                get_string('aigenerate', 'qtype_imageselect'),
                $status->disabled ? ['disabled' => 'disabled'] : []
            ),
        ];
        $mform->addGroup($group, 'aiimagegroup', get_string('aiimage', 'qtype_imageselect'), ' ', false);
        $mform->setType('aiprompt', PARAM_TEXT);
        $mform->addHelpButton('aiimagegroup', 'aiimage', 'qtype_imageselect');
        if ($status->disabled) {
            $mform->addElement('static', 'aiimagelimit', '', \html_writer::div(format_string($status->disabled), 'text-danger'));
        }
        $backend = \qtype_imageselect\local\imageeditor\ai\backend::get();
        if ($backend instanceof \qtype_imageselect\local\imageeditor\ai\local_ai_manager) {
            // The data sharing notice and quota of local_ai_manager, as in qtype_aitext and assignfeedback_aif.
            global $USER;
            $widgets = \html_writer::div('', '', ['data-qtype-imageselect' => 'aiinfobox']) .
                \html_writer::div('', '', ['data-qtype-imageselect' => 'aiquota']);
            $mform->addElement('static', 'aiimageinfo', '', $widgets);
            $infobox = ['qtype_imageselect', $USER->id, '[data-qtype-imageselect="aiinfobox"]', ['imggen']];
            $PAGE->requires->js_call_amd('local_ai_manager/infobox', 'renderInfoBox', $infobox);
            $quota = ['[data-qtype-imageselect="aiquota"]', ['imggen']];
            $PAGE->requires->js_call_amd('local_ai_manager/userquota', 'renderUserQuota', $quota);
        }
        $PAGE->requires->js_call_amd('qtype_imageselect/ai_image', 'init', [
            $mform->getAttribute('id'),
            $this->context->id,
            \qtype_imageselect\local\imageeditor\ai\backend::get()->get_name(),
        ]);
    }

    /**
     * How many image slots the add button adds, as entered next to it.
     *
     * @return int between 1 and MAX_ADD_ITEMS.
     */
    protected function get_add_count(): int {
        $count = optional_param('additemsno', self::ADD_NUM_ITEMS, PARAM_INT);
        return max(1, min(self::MAX_ADD_ITEMS, $count));
    }

    protected function selectable_image_repeated_options() {
        $repeatedoptions = [];
        $repeatedoptions['imagegroup']['default'] = '1';
        $repeatedoptions['imagefeedback']['helpbutton'] = ['imagefeedback', 'qtype_imageselect'];
        $repeatedoptions['imagepenalties']['helpbutton'] = ['imagepenaltyitem', 'qtype_imageselect'];
        $repeatedoptions['imagepenalties']['default'] = '';

        return $repeatedoptions;
    }

    protected function selectable_image($mform) {
        global $USER;
        $selectableimageitem = [];
        $context = context_user::instance($USER->id, IGNORE_MISSING);

         $singleimageoptions = [
            'maxbytes' => 100,
            'component' => 'qtype_imageselect',
            'filearea' => 'selectableimage',
            'currentimage' => '',
            'contextid' => $context->id,
            'size' => 1000
         ];

         $selectableimageitem[] = $mform->createElement('group', 'images',
         get_string('selectableitemheader', 'qtype_imageselect', '{no}'));

         $selectableimageitem[] = $mform->createElement(
             \qtype_imageselect\local\imageeditor\imageeditor::ELEMENT_TYPE,
             'imageitem',
             '',
             null,
             $singleimageoptions
         );

        // The label and "Is correct" share one row to keep each slot short.
        // The feedback toggle is added to this row by image_feedback.js.
        $labelstring = get_string('imagelabel', 'qtype_imageselect');
        $selectableimageitem[] = $mform->createElement('group', 'imagedetails', $labelstring, [
            // No label of its own: the row is already labelled "Image label".
            $mform->createElement('text', 'imagelabel', '', [
                'size' => 30,
                'class' => 'tweakcss draglabel',
                'aria-label' => $labelstring,
            ]),
            $mform->createElement('advcheckbox', 'fraction', '', get_string('iscorrect', 'qtype_imageselect')),
        ], ' ', false);
        $mform->setType('imagelabel', PARAM_RAW); // These are validated manually.
        $mform->setType('fraction', PARAM_RAW);

        // Collapsed by image_feedback.js until opened or filled in.
        $feedbackstring = get_string('imagefeedback', 'qtype_imageselect');
        $selectableimageitem[] = $mform->createElement('textarea', 'imagefeedback', $feedbackstring, [
            'rows' => 2,
            'class' => 'imageselect-feedbacktext',
            'maxlength' => self::IMAGE_FEEDBACK_MAXLENGTH,
        ]);
        $mform->setType('imagefeedback', PARAM_RAW);

        // Only for wrong images; shown and hidden with the feedback by image_feedback.js.
        $penaltystring = get_string('imagepenaltyitem', 'qtype_imageselect');
        $penaltyoptions = $this->get_image_penalty_options();
        $selectableimageitem[] = $mform->createElement('select', 'imagepenalties', $penaltystring, $penaltyoptions);
        $mform->setType('imagepenalties', PARAM_RAW);

        return $selectableimageitem;
    }

    /**
     * Returns an array of starting number of repeats, and the total number of repeats.
     *
     * @return array
     */
    protected function get_image_item_repeats() {
        $countimages = 0;

        if (isset($this->question->id)) {
            foreach ($this->question->options->images as $image) {
                $countimages = max($countimages, $image->no);
            }
        }
        if (!$countimages) {
            $countimages = self::START_NUM_ITEMS;
        }
        $itemrepeatsatstart = $countimages;

        $imagerepeats = optional_param('noitems', $itemrepeatsatstart, PARAM_INT);
        $addfields = optional_param('additems', false, PARAM_BOOL);
        if ($addfields) {
            $imagerepeats += $this->get_add_count();
        }

        return [$itemrepeatsatstart, $imagerepeats];
    }

}
