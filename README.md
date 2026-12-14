# Image Select Moodle Question Type

[![Moodle Support](https://img.shields.io/badge/Moodle-%3E%3D%204.5-blue)](https://github.com/marcusgreen/moodle-qtype_imageselect)

*by Marcus Green*

A Moodle question type where students are shown a question and a set of images, and choose all the images that answer it. Each image can have a label and its own feedback. Because the answer is a picture rather than text, it also suits young learners who cannot read yet.

For custom development and consultancy, contact Moodle Partner [Catalyst EU](https://www.catalyst-eu.net/).

Source: <https://github.com/marcusgreen/moodle-qtype_imageselect>

User documentation, with screenshots: [docs/userdocs.md](docs/userdocs.md)

> **Status:** alpha. Expect changes before a stable release.

## Requirements

- Moodle 4.5 or later.
- [`local_imageeditor`](https://github.com/marcusgreen/moodle-local_imageeditor), which provides the image editor in the edit form.
- Optional: an AI provider that can generate images, if you want to create images with AI in the edit form (see [AI image generation](#ai-image-generation)).

## How it works

The teacher writes the question text, adds a set of images and marks which ones are correct. For the question *"Which of these animals can fly?"* the images might be an eagle, a bat, a dog and a fish, with the eagle and bat marked correct.

In the attempt, images are shown as accessible checkbox tiles. Students select every image they think is right and submit.

### Question features

- **Image labels** – optional text shown with each image.
- **Per-image feedback** – shown for each image the student selected.
- **Question audio** – an optional audio file, for example the question read aloud, played under the question text.
- **Shuffle** – optionally shuffle the images for each attempt.
- **Penalty per wrong image** – set how much each wrongly selected image costs. A site-wide default is set in the plugin settings.
- **Visual feedback** – after marking, right images bounce and wrong ones shake, with confetti when the whole question is right.

### Image editor

Each image slot in the edit form has an image editor, from [`local_imageeditor`](https://github.com/marcusgreen/moodle-local_imageeditor):

- Drag and drop or upload images.
- Crop, rotate and flip.
- Undo/redo history.

## AI image generation

Teachers can generate an image from a text prompt straight into a chosen image slot. This is off by default. It is set up in `local_imageeditor`: go to *Site administration > Plugins > Local plugins > Image editor* and:

1. Tick **Generate images with AI**.
2. Choose the AI system to use:
   - the Moodle core AI subsystem (with a provider that supports the *Generate image* action), or
   - [`local_ai_manager`](https://github.com/mebis-lp/moodle-local_ai_manager).

This is the same choice of AI system as in [`qtype_aitext`](https://github.com/marcusgreen/moodle-qtype_aitext).

## Moodle app

Image select questions render in the Moodle mobile app.

## Backup, restore, import and export

Questions back up and restore with their images, audio and feedback files, and can be exported and imported in Moodle XML format.

## Languages

English and German (Deutsch) language packs are included.

## Installation

Install [`local_imageeditor`](https://github.com/marcusgreen/moodle-local_imageeditor) in `moodle/local/imageeditor`, and place the files of this plugin in

```
moodle/question/type/imageselect
```

where `moodle` is the web root of your install, then go to *Site administration > Notifications* to complete the installation.

## License

Licensed under the [GNU GPL v3 or later](https://www.gnu.org/licenses/gpl-3.0.html).
