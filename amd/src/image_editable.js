/**
 * This file is part of Moodle - http://moodle.org/
 *
 * Moodle is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Moodle is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Moodle.  If not, see <http://www.gnu.org/licenses/>.
 *
 * @copyright 2021 Bas Brands
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

 import Ajax from 'core/ajax';
 import Cropper from 'qtype_imageselect/cropper';
 import {get_string as getString} from 'core/str';
 import Templates from 'core/templates';
 import Notification from 'core/notification';

 const selectors = {
     actions: {
         confirm: '[data-action="confirm"]',
         cancel: '[data-action="cancel"]',
         cropimage: '[data-action="cropimage"]',
         rotateleft: '[data-action="rotateleft"]',
         rotateright: '[data-action="rotateright"]',
         uploadimage: '[data-action="uploadimage"]',
         deleteimage: '[data-action="deleteimage"]',
         savechanges: '[data-action="savechanges"]',
         cropapply: '[data-action="cropapply"]',
         cropcancel: '[data-action="cropcancel"]',
         aspectratio: '[data-action="aspectratio"]'
     },
     regions: {
         imagehandler: '[data-region="imagehandler"]',
         cropperimage: 'cropper-image',
         imagecontrols: '[data-region="imagecontrols"]',
         alert: '.alert',
         zoomslider: '.cr-slider',
         editactions: '[data-region="editactions"]',
         confirmactions: '[data-region="confirmactions"]',
         cropactions: '[data-region="cropactions"]',
         uploadinputlabel: '[data-region="uploadinputlabel"]',
         spinner: '[data-region="spinner"]',
         hiddenFormField: '[data-region="hiddenformfield"]'
     },
     classes: {
         hidden: 'd-none',
         saving: 'saving',
         deleting: 'deleting',
         disabled: 'disabled',
         enabled: 'js-enabled',
         active: 'active',
         cropping: 'cropping'
     }
 };

 /**
  * Cropper.js v2 template. Unlike the library default, the selection starts
  * hidden (it is only shown in crop mode), the image cannot be dragged around,
  * and a shade dims everything outside the selection while cropping.
  */
 const cropperTemplate = '<cropper-canvas background>'
     + '<cropper-image rotatable scalable></cropper-image>'
     + '<cropper-shade hidden></cropper-shade>'
     + '<cropper-selection hidden movable resizable outlined>'
     + '<cropper-grid role="grid" bordered covered></cropper-grid>'
     + '<cropper-handle action="move" plain></cropper-handle>'
     + '<cropper-handle action="n-resize"></cropper-handle>'
     + '<cropper-handle action="e-resize"></cropper-handle>'
     + '<cropper-handle action="s-resize"></cropper-handle>'
     + '<cropper-handle action="w-resize"></cropper-handle>'
     + '<cropper-handle action="ne-resize"></cropper-handle>'
     + '<cropper-handle action="nw-resize"></cropper-handle>'
     + '<cropper-handle action="se-resize"></cropper-handle>'
     + '<cropper-handle action="sw-resize"></cropper-handle>'
     + '</cropper-selection>'
     + '</cropper-canvas>';
 /**
  * Get human file size from bytes.
  *
  * @param {integer} size
  * @returns {string} the human readable size string
  */
  export const humanFileSize = size => {
     const i = Math.floor(Math.log(size) / Math.log(1024));
     return (size / Math.pow(1024, i)).toFixed(2) * 1 + ' ' + ['B', 'kB', 'MB', 'GB', 'TB'][i];
 };
 /**
  * Show an alert on the image.
  * @param  {HTMLElement} target DOM node of the editable image
  * @param  {String} msg Message to show in the alert
  * @return {Promise} Template promise.
  */
 const showImageAlert = (target, msg) => {
     return Templates.render('core/notification', {
         message: msg,
         closebutton: true,
         iswarning: true
     }).then((html, js) => {
         Templates.prependNodeContents(target, html, js);
         return;
     });
 };

 /**
  * Remove the image alert.
  * @param {HTMLElement} target DOM node of the editable image
  */
 const removeImageAlert = target => {
     const alert = target.querySelector(selectors.regions.alert);
     if (alert) {
         alert.remove();
     }
 };

 /**
  * Show the spinner.
  * @param  {HTMLElement} target DOM node of the editable image
  * @param  {Bool} show
  */
 const showSpinner = (target, show) => {
     const spinner = target.querySelector(selectors.regions.spinner);
     if (show) {
         spinner.classList.remove(selectors.classes.hidden);
     } else {
         spinner.classList.add(selectors.classes.hidden);
     }
 };

 /**
  * Show the save changes button. Only shown once the loaded image has been
  * edited (cropped or rotated), and hidden again after the edit is saved.
  * @param  {HTMLElement} target DOM node of the editable image
  * @param  {Bool} show
  */
  const showSaveChanges = (target, show) => {
    const savechanges = target.querySelector(selectors.actions.savechanges);
    if (!savechanges) {
        return;
    }
    if (show) {
        savechanges.classList.remove(selectors.classes.hidden);
    } else {
        savechanges.classList.add(selectors.classes.hidden);
    }
 };

/**
  * Enable or disable the delete button.
  * @param  {HTMLElement} target DOM node of the editable image
  * @param  {Bool} show
  */
 const showDeleteOption = (target, show) => {
     const deleteimage = target.querySelector(selectors.actions.deleteimage);
     if (show) {
         deleteimage.classList.add(selectors.classes.enabled);
     } else {
         deleteimage.classList.remove(selectors.classes.enabled);
     }
     deleteimage.disabled = !show;
  };

 /**
  * Show the edit actions upload image and crop image, this hides
  * the confirm actions.
  * @param  {HTMLElement} target DOM node of the editable image
  */
 const showEditActions = target => {
     const hasimage = !!target.getAttribute('data-currentimage');
     const confirmactions = target.querySelector(selectors.regions.confirmactions);
     const editactions = target.querySelector(selectors.regions.editactions);

     // Keep every tool in the toolbar so the layout does not jump around, but
     // disable the ones that need an image when there is none.
     [selectors.actions.cropimage, selectors.actions.rotateleft, selectors.actions.rotateright].forEach(selector => {
         target.querySelector(selector).disabled = !hasimage;
     });
     showDeleteOption(target, hasimage);

     confirmactions.classList.add(selectors.classes.hidden);
     editactions.classList.remove(selectors.classes.hidden);


     removeImageAlert(target);
 };

 /**
  * Save an image from the image handler
  * @param {Object} args The request arguments
  * @return {Promise} Resolved with an array file the stored file url.
  */
 const updateImage = args => {
     const request = {
         methodname: 'qtype_imageselect_imageeditable_update_image',
         args: args
     };

     let promise = Ajax.call([request])[0]
         .fail(Notification.exception);

     return promise;
 };

 /**
  * Set the background image
  * @param {HTMLElement} imageHandler DOM node of the editable image
  * @param {String} imageUrl the new background image url or data.
  */
 const setBackgroundImage = (imageHandler, imageUrl) => {
     imageHandler.style.backgroundImage = 'url("' + imageUrl + '")';
    };

 /**
  * Set the image shown in the editor. Cropper.js v2 replaces the original
  * <img> with a <cropper-image> web component, so the preview must be set on
  * that element. Falls back to a CSS background if the cropper is not present.
  * @param {HTMLElement} target DOM node of the editable image wrapper
  * @param {String} imageUrl the new image url or data url.
  */
 const setEditableImage = (target, imageUrl) => {
     const cropperImage = target.querySelector(selectors.regions.cropperimage);
     if (cropperImage) {
         cropperImage.src = imageUrl;
         return;
     }
     const imageHandler = target.querySelector(selectors.regions.imagehandler);
     if (imageHandler) {
         setBackgroundImage(imageHandler, imageUrl);
     }
 };

 /**
  * Show the confirm actions, this hides the edit actions.
  * @param {HTMLElement} target DOM node of the editable image wrapper
  * @param {Promise} string promise to show on confirm button.
  * @param {function} action to execute.
  */
 const confirmAction = (target, string, action) => {
     const confirmactions = target.querySelector(selectors.regions.confirmactions);
     const editactions = target.querySelector(selectors.regions.editactions);
     const confirm = target.querySelector(selectors.actions.confirm);

     // Create a new button to remove all old event listeners.
     const newconfirm = confirm.cloneNode(true);
     confirm.parentNode.replaceChild(newconfirm, confirm);

     string.done(str => {
         newconfirm.innerHTML = str;

         confirmactions.classList.remove(selectors.classes.hidden);
         editactions.classList.add(selectors.classes.hidden);

         newconfirm.addEventListener('click', e => {
             action();
             e.preventDefault();
         });
     });
     showDeleteOption(target, false);
 };

 /**
  * Show the cancel actions.
  * @param {HTMLElement} target DOM node of the editable image wrapper
  * @param {function} action callback to execute.
  */
 const cancelAction = (target, action) => {
     let cancel = target.querySelector(selectors.actions.cancel);

     // Create a new button to remove all old event listeners.
     const newcancel = cancel.cloneNode(true);
     cancel.parentNode.replaceChild(newcancel, cancel);

     newcancel.addEventListener('click', e => {
         action();
         e.preventDefault();
     });
 };

 /**
  * Upload a new image.
  * @param {HTMLElement} target DOM node of the editable image wrapper.
  * @param {Int} siteMaxBytes the maximum size for these images.
  * @param {Event} event the event listener event.
  */
 const imageUploader = (target, siteMaxBytes, event) => {
     const imageHandler = target.querySelector(selectors.regions.imagehandler);

     const hiddenFormField = target.querySelector(selectors.regions.hiddenFormField);

     let file = event.target.files[0];

     // Only process image files.
     if (!file.type.match('image.*')) {
         return;
     }

     let backupImage = target.getAttribute('data-currentimage');

     if (backupImage === '') {
         backupImage = target.getAttribute('data-defaultimage');
     }

     var reader = new FileReader();
     reader.onload = (() => {
         let filedata = reader.result;

         if (file.size > siteMaxBytes) {
             const maxbytesstr = {
                 size: humanFileSize(siteMaxBytes),
                 file: file.name
             };
             getString('maxbytesfile', 'error', maxbytesstr).done(message => {
                 showImageAlert(imageHandler, message);
             });
             return;
         }

         // Warn if image resolution is too small.
         let img = document.createElement('img');
         img.setAttribute('src', filedata);
         img.addEventListener('load', () => {
             if (img.naturalWidth < 512) {
                 getString('resolutionlow', 'qtype_imageselect').done(message => {
                     showImageAlert(imageHandler, message);
                 });
             }
         });
         setEditableImage(target, filedata);

         let ajaxParams = {
             imagefilename: file.name,
             imagedata: filedata.split('base64,')[1],
             cropped: 0,
             component: target.getAttribute('data-component'),
             filearea: target.getAttribute('data-filearea'),
             contextid: target.getAttribute('data-contextid'),
             draftitemid: target.getAttribute('data-draftitemid')
         };

         confirmAction(target, getString('save', 'admin'), () => {
             showSpinner(target, true);
             updateImage({params: ajaxParams}).then(result => {
                 if (result.success) {
                     target.setAttribute('data-currentimage', result.fileurl);
                     backupImage = result.fileurl;
                 }
                 if (result.warning) {
                     showImageAlert(imageHandler, result.warning, 'warning');
                 }
                 if (hiddenFormField) {
                     hiddenFormField.value = ajaxParams.draftitemid;
                 }
                 showSpinner(target, false);
                 showEditActions(target);
                 return;
             }).catch(Notification.exception);
         });
         cancelAction(target, () => {
             setEditableImage(target, backupImage);
             showEditActions(target);
         });
     });
     // Read in the image file as a data URL.
     reader.readAsDataURL(file);
 };

 /**
  * Delete the image.
  *
  * @param {HTMLElement} target DOM node of the editable image wrapper.
  * @returns {String} empty
  */
 const imageDelete = target => {
     const deleteimage = target.querySelector(selectors.actions.deleteimage);

     const hiddenFormField = target.querySelector(selectors.regions.hiddenFormField);

     if (!deleteimage.classList.contains(selectors.classes.enabled)) {
         return '';
     }

     const defaultImage = target.getAttribute('data-defaultimage');

     let ajaxParams = {
         imagedata: '',
         imagefilename: '',
         cropped: 0,
         component: target.getAttribute('data-component'),
         filearea: target.getAttribute('data-filearea'),
         contextid: target.getAttribute('data-contextid'),
         draftitemid: target.getAttribute('data-draftitemid'),
         'delete': 1,
     };

     confirmAction(target, getString('delete', 'moodle'), () => {
         showSpinner(target, true);
         updateImage({params: ajaxParams}).then(result => {
             if (result.success) {
                 setEditableImage(target, defaultImage);
                 target.setAttribute('data-currentimage', '');
             }
             if (hiddenFormField) {
                 hiddenFormField.value = -2;
             }
             showSpinner(target, false);
             showEditActions(target);
             return '';
         }).catch(Notification.exception);
     });

     cancelAction(target, () => {
         showEditActions(target);
     });
     return '';
 };

 /**
  * Initiate the editable image controls.
  *
  * @param {HTMLElement} target DOM node of the editable image
  * @param {int} siteMaxBytes
  */
 export const init = (target, siteMaxBytes) => {
     const cropimage = target.querySelector(selectors.actions.cropimage);
     const rotateleft = target.querySelector(selectors.actions.rotateleft);
     const rotateright = target.querySelector(selectors.actions.rotateright);
     const uploadimage = target.querySelector(selectors.actions.uploadimage);
     const deleteimage = target.querySelector(selectors.actions.deleteimage);
     const savechanges = target.querySelector(selectors.actions.savechanges);
     const imagecontrols = target.querySelector(selectors.regions.imagecontrols);

     // The <img> to edit, scoped to this wrapper (Cropper.js v2 web components).
     const image = target.querySelector(selectors.regions.imagehandler);
     const cropper = new Cropper(image, {template: cropperTemplate});

     // Fit the image inside the square canvas without distorting it. The CSS
     // sizes the canvas to the form's "size" option; left on its own the
     // cropper image would either overflow or be stretched, so centre it with
     // a "contain" fit once the image element is ready. The crop selection
     // stays hidden until crop mode is entered (see the change listener below).
     const cropperCanvas = cropper.getCropperCanvas();
     const cropperImage = cropper.getCropperImage();
     const cropperSelection = cropper.getCropperSelection();
     const cropperShade = cropperCanvas.querySelector('cropper-shade');
     cropperSelection.hidden = true;
     cropperImage.$ready(() => {
         cropperImage.$center('contain');
     });

     const editactions = target.querySelector(selectors.regions.editactions);
     const cropactions = target.querySelector(selectors.regions.cropactions);
     const cropapply = target.querySelector(selectors.actions.cropapply);
     const cropcancel = target.querySelector(selectors.actions.cropcancel);
     const aspectbuttons = target.querySelectorAll(selectors.actions.aspectratio);
     let cropMode = false;

     // The area of the canvas covered by the (possibly rotated) image, so the
     // crop selection can be kept on the image instead of the empty canvas.
     const getImageBounds = () => {
         const canvasRect = cropperCanvas.getBoundingClientRect();
         const imageRect = cropperImage.getBoundingClientRect();
         const left = Math.max(imageRect.left - canvasRect.left, 0);
         const top = Math.max(imageRect.top - canvasRect.top, 0);
         const right = Math.min(imageRect.right - canvasRect.left, canvasRect.width);
         const bottom = Math.min(imageRect.bottom - canvasRect.top, canvasRect.height);
         return {x: left, y: top, width: right - left, height: bottom - top};
     };

     // Keep the selection inside the image and the shade (which dims the area
     // outside the selection) in step with it. Outside crop mode block every
     // change: the selection initialises itself on a later tick, which would
     // otherwise make it visible again.
     cropperSelection.addEventListener('change', e => {
         if (!cropMode) {
             e.preventDefault();
             return;
         }
         const {x, y, width, height} = e.detail;
         const bounds = getImageBounds();
         // Allow a pixel of slack for the selection's rounding.
         if (x < bounds.x - 1 || y < bounds.y - 1
             || x + width > bounds.x + bounds.width + 1
             || y + height > bounds.y + bounds.height + 1) {
             e.preventDefault();
             return;
         }
         cropperShade.$change(x, y, width, height);
     });

     // Size the selection to the image inset by a 10% margin on each side, so
     // it starts large with some breathing room, honouring the aspect ratio.
     const fitCropSelection = () => {
         const bounds = getImageBounds();
         const margin = 0.1;
         let width = bounds.width * (1 - margin * 2);
         let height = bounds.height * (1 - margin * 2);
         const ratio = cropperSelection.aspectRatio;
         if (ratio > 0) {
             if (width / height > ratio) {
                 width = height * ratio;
             } else {
                 height = width / ratio;
             }
         }
         cropperSelection.$change(
             bounds.x + (bounds.width - width) / 2,
             bounds.y + (bounds.height - height) / 2,
             width,
             height
         );
     };

     // Choose the aspect ratio of the crop selection; 0 means free.
     const setAspectRatio = ratio => {
         aspectbuttons.forEach(button => {
             const selected = parseFloat(button.dataset.ratio) === ratio;
             button.classList.toggle(selectors.classes.active, selected);
             button.setAttribute('aria-pressed', selected ? 'true' : 'false');
         });
         cropperSelection.aspectRatio = ratio > 0 ? ratio : NaN;
         if (cropMode) {
             fitCropSelection();
         }
     };

     // Crop mode swaps the main toolbar for the crop bar (aspect ratio, Cancel,
     // Apply), shows the selection and dims the rest of the image.
     const enterCropMode = () => {
         cropMode = true;
         target.classList.add(selectors.classes.cropping);
         cropimage.classList.add(selectors.classes.active);
         cropimage.setAttribute('aria-pressed', 'true');
         editactions.classList.add(selectors.classes.hidden);
         cropactions.classList.remove(selectors.classes.hidden);
         savechanges.disabled = true;
         setAspectRatio(0);
         fitCropSelection();
         cropapply.focus();
     };

     const exitCropMode = () => {
         cropMode = false;
         target.classList.remove(selectors.classes.cropping);
         cropperSelection.$clear();
         cropperShade.hidden = true;
         cropimage.classList.remove(selectors.classes.active);
         cropimage.setAttribute('aria-pressed', 'false');
         cropactions.classList.add(selectors.classes.hidden);
         editactions.classList.remove(selectors.classes.hidden);
         savechanges.disabled = false;
         cropimage.focus();
     };

     // Render the selection to a canvas and feed it back as the new source of
     // the cropper image. The rendered pixels already include any rotation, so
     // reset the image transform before it reloads and is re-fitted. Changes
     // stay in the browser until the user clicks "Save changes".
     const applyCrop = () => {
         cropperSelection.$toCanvas().then(canvas => {
             cropperImage.$resetTransform();
             cropperImage.src = canvas.toDataURL();
             exitCropMode();
             showSaveChanges(target, true);
             return canvas;
         }).catch(Notification.exception);
     };

     // Write the current cropper state (after a crop or rotate) back into the
     // draft file area so the edit is saved when the question form is submitted.
     // The draftitemid is already stored in the hidden form field, so flushing
     // the draft area in save_question_options picks up the new image.
     const persistImage = () => {
         const hiddenFormField = target.querySelector(selectors.regions.hiddenFormField);
         showSpinner(target, true);
         return cropperCanvas.$toCanvas().then(canvas => {
             const dataurl = canvas.toDataURL('image/png');
             const ajaxParams = {
                 imagefilename: 'edited.png',
                 imagedata: dataurl.split('base64,')[1],
                 cropped: 1,
                 component: target.getAttribute('data-component'),
                 filearea: target.getAttribute('data-filearea'),
                 contextid: target.getAttribute('data-contextid'),
                 draftitemid: target.getAttribute('data-draftitemid')
             };
             return updateImage({params: ajaxParams}).then(result => {
                 if (result.success && result.fileurl) {
                     target.setAttribute('data-currentimage', result.fileurl);
                 }
                 if (hiddenFormField) {
                     hiddenFormField.value = ajaxParams.draftitemid;
                 }
                 showSpinner(target, false);
                 showSaveChanges(target, false);
                 return result;
             });
         }).catch(Notification.exception);
     };

     cropimage.addEventListener('click', e => {
         e.preventDefault();
         enterCropMode();
     });
     cropapply.addEventListener('click', e => {
         e.preventDefault();
         applyCrop();
     });
     cropcancel.addEventListener('click', e => {
         e.preventDefault();
         exitCropMode();
     });
     aspectbuttons.forEach(button => {
         button.addEventListener('click', e => {
             e.preventDefault();
             setAspectRatio(parseFloat(button.dataset.ratio));
         });
     });

     // Make the canvas focusable so keyboard shortcuts work after the user has
     // been dragging the selection, then: Enter applies and Esc cancels.
     cropperCanvas.setAttribute('tabindex', '-1');
     cropperCanvas.addEventListener('pointerdown', () => {
         if (cropMode) {
             cropperCanvas.focus();
         }
     });
     target.addEventListener('keydown', e => {
         if (!cropMode) {
             return;
         }
         if (e.key === 'Escape') {
             e.preventDefault();
             exitCropMode();
         } else if (e.key === 'Enter' && e.target.tagName !== 'BUTTON') {
             // Buttons handle Enter themselves; anywhere else it applies.
             e.preventDefault();
             applyCrop();
         }
     });

     // The upload control is a label styled as a button; let the keyboard open
     // the file picker the same way a click does.
     const uploadlabel = target.querySelector(selectors.regions.uploadinputlabel);
     uploadlabel.addEventListener('keydown', e => {
         if (e.key === 'Enter' || e.key === ' ') {
             e.preventDefault();
             uploadimage.click();
         }
     });

     // Rotate the cropper image 90 degrees anticlockwise.
     rotateleft.addEventListener('click', e => {
         e.preventDefault();
         cropper.getCropperImage().$rotate('-90deg');
         showSaveChanges(target, true);
     });
     // Rotate the cropper image 90 degrees clockwise.
     rotateright.addEventListener('click', e => {
         e.preventDefault();
         cropper.getCropperImage().$rotate('90deg');
         showSaveChanges(target, true);
     });
     // Write the cropped/rotated image back into the draft file area.
     savechanges.addEventListener('click', e => {
         e.preventDefault();
         persistImage();
     });

     // When the whole question form is saved (e.g. "Save changes" or "Save and
     // continue editing") flush any pending crop/rotate edits to the draft area
     // first, otherwise the in-browser edit would be lost. The visible
     // "Save changes" button is the dirty flag: if it is hidden there is nothing
     // to persist and the submit proceeds normally.
     const form = target.closest('form');
     if (form) {
         form.addEventListener('submit', e => {
             if (savechanges.classList.contains(selectors.classes.hidden)) {
                 return;
             }
             e.preventDefault();
             // Remember which submit button was used so the resubmit keeps its
             // name/value (Moodle needs it to know which action was chosen).
             const submitter = e.submitter;
             persistImage().then(() => {
                 // persistImage hides the "Save changes" button on success, so
                 // the resubmit now passes straight through.
                 if (submitter) {
                     submitter.click();
                 } else if (form.requestSubmit) {
                     form.requestSubmit();
                 } else {
                     form.submit();
                 }
                 return;
             }).catch(Notification.exception);
         });
     }

     // Process the uploaded file
     uploadimage.addEventListener('change', e => {
         imageUploader(target, siteMaxBytes, e);
         e.preventDefault();
     });

     // Delete the shown image.
     deleteimage.addEventListener('click', e => {
         imageDelete(target);
         e.preventDefault();
     });

     showEditActions(target);
     imagecontrols.classList.add('js-enabled');

 };
