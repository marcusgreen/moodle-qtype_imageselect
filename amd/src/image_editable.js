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
         savechanges: '[data-action="savechanges"]'
     },
     regions: {
         imagehandler: '[data-region="imagehandler"]',
         cropperimage: 'cropper-image',
         imagecontrols: '[data-region="imagecontrols"]',
         alert: '.alert',
         zoomslider: '.cr-slider',
         editactions: '[data-region="editactions"]',
         confirmactions: '[data-region="confirmactions"]',
         spinner: '[data-region="spinner"]',
         hiddenFormField: '[data-region="hiddenformfield"]'
     },
     classes: {
         hidden: 'd-none',
         saving: 'saving',
         deleting: 'deleting',
         disabled: 'disabled',
         enabled: 'js-enabled'
     }
 };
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
  * Show delete option
  * @param  {HTMLElement} target DOM node of the editable image
  * @param  {Bool} show
  */
  const showDeleteOption = (target, show) => {
     const deleteimage = target.querySelector(selectors.actions.deleteimage);
     if (show) {
         deleteimage.classList.add(selectors.classes.enabled);
         deleteimage.setAttribute('tabindex', 0);
     } else {
         deleteimage.classList.remove(selectors.classes.enabled);
         deleteimage.setAttribute('tabindex', -1);
     }
  };

 /**
  * Show the edit actions upload image and crop image, this hides
  * the confirm actions.
  * @param  {HTMLElement} target DOM node of the editable image
  */
 const showEditActions = target => {
     const currentimage = target.getAttribute('data-currentimage');
     const cropimage = target.querySelector(selectors.actions.cropimage);
     const confirmactions = target.querySelector(selectors.regions.confirmactions);
     const editactions = target.querySelector(selectors.regions.editactions);

     if (currentimage) {
         cropimage.classList.remove(selectors.classes.hidden);
         showDeleteOption(target, true);
     } else {
         cropimage.classList.add(selectors.classes.hidden);
         showDeleteOption(target, false);
     }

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
     const cropper = new Cropper(image);

     // Write the current cropper state (after a crop or rotate) back into the
     // draft file area so the edit is saved when the question form is submitted.
     // The draftitemid is already stored in the hidden form field, so flushing
     // the draft area in save_question_options picks up the new image.
     const persistImage = () => {
         const cropperCanvas = cropper.getCropperCanvas();
         if (!cropperCanvas) {
             return;
         }
         const hiddenFormField = target.querySelector(selectors.regions.hiddenFormField);
         showSpinner(target, true);
         cropperCanvas.$toCanvas().then(canvas => {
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
                 return result;
             });
         }).catch(Notification.exception);
     };

     // Apply crop: render the current selection to a canvas and feed it back
     // as the new source of the cropper image, then reset the selection.
     // Changes stay in the browser until the user clicks "Save changes".
     cropimage.addEventListener('click', e => {
         e.preventDefault();
         const selection = cropper.getCropperSelection();
         if (!selection) {
             return;
         }
         selection.$toCanvas().then(canvas => {
             const cropperImage = cropper.getCropperImage();
             cropperImage.src = canvas.toDataURL();
             selection.$reset();
             return canvas;
         }).catch(Notification.exception);
     });
     // Rotate the cropper image 90 degrees anticlockwise.
     rotateleft.addEventListener('click', e => {
         e.preventDefault();
         cropper.getCropperImage().$rotate('-90deg');
     });
     // Rotate the cropper image 90 degrees clockwise.
     rotateright.addEventListener('click', e => {
         e.preventDefault();
         cropper.getCropperImage().$rotate('90deg');
     });
     // Write the cropped/rotated image back into the draft file area.
     savechanges.addEventListener('click', e => {
         e.preventDefault();
         persistImage();
     });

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
