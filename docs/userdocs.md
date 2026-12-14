# Image Select Question Type – User Documentation

Image select is a Moodle question type where students are shown a question and a set of images, and choose all the images that answer it. Each image can have a label and its own feedback, and the question can have an audio file, so it suits young learners who cannot read yet.

- [For teachers: creating a question](#for-teachers-creating-a-question)
  - [General settings and question audio](#general-settings-and-question-audio)
  - [Adding images](#adding-images)
  - [Editing images](#editing-images)
  - [Generating images with AI](#generating-images-with-ai)
  - [Shuffle, general feedback and penalties](#shuffle-general-feedback-and-penalties)
- [For students: answering a question](#for-students-answering-a-question)
- [How marks are worked out](#how-marks-are-worked-out)
- [For administrators: site settings](#for-administrators-site-settings)

## For teachers: creating a question

In the question bank, choose **Create a new question** and pick **Imageselect**.

### General settings and question audio

![Question name, text and audio fields](images/edit-general.png)

- **Question name**, **Default mark** and **Question text** work as in any Moodle question. The question text is shown above the images.
- **Question audio** (optional) – upload one audio file, for example the question read aloud. It plays under the question text, so children who cannot read yet can still answer. Common web audio formats are accepted (.mp3, .m4a, .ogg, .wav and others).

### Adding images

Each image has its own slot in the form.

![An image slot with its label, feedback and penalty](images/edit-image-row.png)

For each image:

- **Image** – drag a file onto the slot or press the upload button.
- **Image label** – shown under the image in the attempt. It is also the image's alt text for screen readers, so always give each image a label.
- **Is correct response** – tick it for every image that is a right answer. A question can have more than one right image.
- **Feedback and penalty** – press the link to show these extra fields:
  - **Feedback** – shown under this image when a student selects it, once their answer has been checked. On a right image, say why it is right; on a wrong image, say why it is wrong.
  - **Penalty if chosen** (wrong images only) – how much choosing this image costs. Leave it as *Same as the question* to use the question's **Penalty for each wrong image**, or set a bigger penalty for answers that are worse than others.

To add more slots, choose a number next to **Add selectable images** and press the button. Empty slots are ignored when the question is saved.

### Editing images

Every image slot has a built-in editor, so images can be tidied up without leaving Moodle.

![Cropping an image to a square](images/image-editor-crop.png)

The toolbar under each image has:

| Button | What it does | Keyboard |
|---|---|---|
| Upload | Choose a new image file | |
| Undo / Redo | Step back or forward through your edits | Ctrl+Z / Ctrl+Shift+Z or Ctrl+Y |
| Reset | Go back to the original image | |
| Crop | Enter crop mode | C |
| Rotate left / right | Turn the image 90 degrees | [ / ] |
| Flip | Flip horizontally or vertically | H / V |
| Delete | Remove the image from the slot | |

In crop mode, choose **Free**, **1:1**, **4:3** or **16:9**, drag the selection, then press **Apply** (or Enter). **Cancel** (or Esc) leaves the image as it was.

Edited images are marked as unsaved until you save them, and are kept with the question when you save the form. Keyboard shortcuts only work while focus is inside the image editor, so they never clash with other fields.

### Generating images with AI

If your administrator has turned on AI images (see [site settings](#for-administrators-site-settings)) and you have the `local/imageeditor:generateimage` capability, the form has a **Generate an image with AI** row.

![Describing an image to generate](images/ai-generate.png)

1. In **Describe the image**, say what you want, for example *a cartoon whale on a light blue circle*.
2. In **Put it in**, choose the image slot.
3. Press **Generate**. The first time, you are asked to accept the site's AI policy.

After a few seconds the picture appears in the chosen slot, replacing any image already there. You can then crop, rotate or undo it like an uploaded image. Pictures come from the site's AI provider, so check each one before using it with students.

Teaching tip: images in the same question look best in a matching style. Using the same ending in each description (for example *…on a light blue circle*) helps.

### Shuffle, general feedback and penalties

- **Shuffle the images** – if ticked, each attempt shows the images in a different order, so students cannot rely on where the right image was last time. The order stays the same for the whole of one attempt.
- **General feedback** – shown to every student after the question is answered.
- **Penalty for each wrong image** – how much is taken off for each wrong image a student chooses, as a share of one right image. At 100%, one wrong image cancels out one right image; at 0%, wrong images cost nothing. New questions use the site default.
- **Combined feedback** – feedback for correct, partly correct and incorrect answers, as in other Moodle question types.
- **Multiple tries** – penalty for each try and hints, used with the *Interactive with multiple tries* behaviour.

## For students: answering a question

Each image is shown as a large tile with a checkbox. Tap or click an image to choose it, and again to unchoose it. Tiles can also be used with the keyboard: Tab to move between them and Space to choose.

![Two images chosen in an attempt](images/attempt.png)

Choose every image that answers the question, then press **Check** (or submit the quiz).

After marking:

- Right images you chose get a green border and a tick, and bounce.
- Wrong images you chose get a red border and a cross, and shake.
- Right images you missed are marked **Correct answer** with a dashed border (when the quiz shows the right answer).
- The feedback for each image you chose is shown under it.

![Feedback after checking the answer](images/feedback.png)

Animations are not played if your device asks for reduced motion.

## How marks are worked out

The mark is:

> (right images chosen − penalties for wrong images chosen) ÷ number of right images

It is never less than zero or more than the full mark.

In the example above, Fish and Octopus are the right images. The student chose Fish (right) and Dog (wrong, 100% penalty), so they score (1 − 1) ÷ 2 = 0. Had they chosen only Fish, they would score 1 ÷ 2, half marks. With the penalty at 50% instead, choosing Fish and Dog would score (1 − 0.5) ÷ 2, a quarter of the marks.

With *Interactive with multiple tries*, the penalty for each try is also taken off for each earlier try.

## For administrators: site settings

Go to *Site administration > Plugins > Question types > Imageselect*.

![The Imageselect site settings](images/settings.png)

| Setting | What it does |
|---|---|
| Default penalty for each wrong image | The penalty used for new questions. Teachers can change it on each question. |
| Show "Selected" on chosen images | Adds the word "Selected" next to the box on each chosen image, for students who can read. The box fills with a dot either way. |
| Throw confetti | Throws confetti once when a student gets a question right, straight after the answer is checked. Not shown to students whose device asks for reduced motion. |
| Confetti preset | The style of the confetti: Realistic, Fireworks, School pride, Snow, Emoji or Text. |
| Confetti text | The text or emoji thrown with the Text preset, for example ⭐ or *Well done!* |
| Preview confetti | Shows the confetti with the chosen preset and text before you save. |

### Generating images with AI

The image editor comes from the plugin `local_imageeditor`, and so do its AI settings. Go to *Site administration > Plugins > Local plugins > Image editor*.

| Setting | What it does |
|---|---|
| Generate images with AI | Lets teachers generate images in the question form. Off by default. |
| AI system for images | **Core AI subsystem** uses the AI providers in *Site administration > General > AI*; a provider that supports the *Generate image* action must be enabled. **Local AI manager** ([local_ai_manager](https://github.com/mebis-lp/moodle-local_ai_manager)) uses its *Image generation* purpose, with its own tenants, quotas and limits. |

### Capabilities

| Capability | Default roles | Allows |
|---|---|---|
| `local/imageeditor:generateimage` | Editing teacher, Manager | Generating images with AI in the question form. |

## Moodle app

Image select questions work in the Moodle mobile app, with the same image tiles.

## Backup, import and export

Questions are backed up and restored with their images, audio and feedback, and can be exported and imported in Moodle XML format.
