# Per-image feedback plan

Plan for letting a teacher enter feedback for each image (why this image
is right, or why it is wrong), shown under that image in the attempt and
review, while keeping the image slots in the edit form compact.

## Current state

Found by reading `edit_imageselect_form.php`, `questiontype.php`,
`renderer.php` and `db/install.xml`.

- `question_imageselect_images` has `label`, `labelformat` and `fraction`,
  but no feedback column.
- Each image slot in the form already has four rows: the "Image {no}"
  heading, the image editor, the label text box and the "Is correct"
  checkbox. Each is a full-width `fitem` row with the label column on the
  left, so a slot is already tall, and a question with 6 images is a long
  form.
- Students only get the combined (correct / partially correct /
  incorrect) feedback for the whole question. A tile shows ✓ / ✗ and the
  "Correct answer" badge, but nothing says *why*.

## What the feedback means

**One feedback text per image, shown when the student selects that
image.** This is how `qtype_multichoice` per-choice feedback works, and it
covers both cases with one field:

- On a correct image, it says why it is right ("Yes, cows live on a farm").
- On an incorrect image, it says why it is wrong ("Lions live in the wild").

The form shows which case applies, so the teacher knows what to write:
the placeholder reads "Why this image is right" when "Is correct" is
ticked and "Why this image is wrong" when it is not.

Not chosen: two fields per image ("if selected" / "if not selected"). This
doubles the form height for a rare need. A missed correct image already
gets the "Correct answer" badge when "Right answer" is on in the review
options.

## Compact form design

```
Image 2  ┌───────────────────────────┐
         │  [image editor]           │
         └───────────────────────────┘
Label    [ Cow                     ]  ☑ Is correct   [💬 Feedback ▾]
         ┌──────────────────────────────────────────────┐
         │ Why this image is right                      │  (only when open)
         └──────────────────────────────────────────────┘
```

1. **Label, "Is correct" and the feedback toggle on one row.** Put the
   label text box, the checkbox and a small "Feedback" toggle button in one
   `addGroup()` with `$appendname = false`, so the element names
   (`imagelabel[n]`, `fraction[n]`) and the Behat steps that use them do not
   change. This saves one row per image even before feedback is added.
2. **The feedback box is collapsed by default.** The toggle is a
   `btn btn-link btn-sm` with `aria-expanded` and `aria-controls`, using
   Bootstrap's collapse (`data-bs-toggle="collapse"`), which Boost already
   loads, so no new JavaScript is needed for this part. The box is open on
   load when it already has text, and the toggle then shows a filled icon
   and "Feedback (added)" for screen readers, so a teacher can see which
   images have feedback without opening each one.
3. **A plain `textarea`, not an editor.** Two rows, auto-growing with the
   `field-sizing: content` CSS property (with `rows` as the fallback). One
   TinyMCE instance per image would be slow to load and add a toolbar per
   slot, which defeats the point. Text is saved as `FORMAT_MOODLE`, so line
   breaks and links still work, but there are no images or files in
   per-image feedback. If teachers need rich feedback later, swap in an
   editor that is only created when the box is first opened.
4. **Placeholder follows "Is correct".** A few lines in a new
   `amd/src/image_feedback.js` switch the placeholder when the checkbox
   changes. The help button on the first slot's feedback explains when the
   text is shown.

The collapse wrapper needs HTML around a QuickForm element. Either add
`html` elements before and after the `textarea` in `selectable_image()`
(they repeat with `repeat_elements()` and can use `{no}`), or render the
whole row from a small Mustache template as `singleimage` does. Try the
`html` elements first; they keep normal form validation and
`repeat_elements()` behaviour.

## Steps

### 1. Database (db/install.xml, db/upgrade.php, version.php)

- Add `feedback` (text, null allowed) and `feedbackformat` (int 2,
  default 0) to `question_imageselect_images`.
- Upgrade step adds both fields with `$dbman->add_field()`, guarded by
  `field_exists()`. Bump `version.php` with the `moodle-bump-version`
  skill.

### 2. Edit form (edit_imageselect_form.php, styles.css)

- In `selectable_image()`: build the label / "Is correct" / toggle group,
  then the collapsible `textarea` named `imagefeedback`, `PARAM_RAW`, with
  `maxlength` around 1000 characters to keep it short.
- `data_preprocessing()`: set `$question->imagefeedback[$imageindex]` from
  each image's `feedback`.
- CSS: put the group's items on one line from the `md` breakpoint up and
  let them wrap on narrow screens; keep the textarea full width.

### 3. Save and load (questiontype.php)

- `save_question_options()`: store `$formdata->imagefeedback[$imageno]`
  and `FORMAT_MOODLE` with each image. A slot with only feedback and no
  image or label is still skipped, as now.
- `get_question_options()` already loads `*`, so the new fields arrive on
  `$question->images` with no change.

### 4. Render (renderer.php, styles.css)

- In `image_tile()`, when `$options->feedback` is on and the image is
  selected, add the formatted feedback under the caption:
  `<div class="imageselect-imagefeedback" id="{fieldname}_feedback">`.
- Add `aria-describedby="{fieldname}_feedback"` to the checkbox so a
  screen reader reads the feedback with the image.
- Format it with `$question->format_text()` like the label, so filters
  run.
- Style: small text with a left border in the tile's correct / incorrect
  colour, so it is clearly tied to the image above it. Keep it inside the
  tile so the grid stays aligned.
- Nothing changes in the immediate / interactive flow: core only sets
  `$options->feedback` after the response is checked, as for multichoice.

### 5. Backup, restore, import and export

- Include `feedback` and `feedbackformat` in the image rows in the backup
  and restore classes (audio plan step 5).
- XML export writes `<feedback format="moodle_auto_format"><text>` inside
  each image; import reads it back into `imagefeedback[]` (audio plan
  step 6 builds the image export).

### 6. Lang strings

`imagefeedback` ("Feedback"), `imagefeedback_help`,
`imagefeedbackadded` ("Feedback (added)"), `imagefeedbackright`
("Why this image is right"), `imagefeedbackwrong`
("Why this image is wrong").

### 7. Tests

**PHPUnit**
- `questiontype_test`: feedback saved and loaded per image; clearing the
  box clears the stored text.
- `walkthrough_test`: deferred feedback shows the feedback only under
  selected images, and only after submit; with `feedback` off it is
  hidden; `aria-describedby` points at it.

**Behat**
- `image_editor.feature`: the box is collapsed on a new question; open it,
  type, save, reopen the form and it is open with the text; the
  placeholder changes when "Is correct" is ticked; axe check on the slot
  fieldset with the box open.
- `attempt.feature`: review shows the feedback under the selected tiles.

### 8. Check by hand

- Form with 6 images: compare the page height before and after; the
  slots should be shorter than today even with feedback added to some.
- Keyboard: Tab to the toggle, Enter opens it, focus goes into the
  textarea.
- Narrow screen (phone width): the row wraps cleanly.
- Attempt in immediate feedback and in review, with and without the
  feedback review option.

## Out of scope

- Feedback for not selecting an image.
- Images or files in per-image feedback (see design point 3).
- The mobile app template, which is still a stub.
