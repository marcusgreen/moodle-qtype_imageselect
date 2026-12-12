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
 import Cropper from 'qtype_imageselect/imageeditor/cropper';
 import {get_string as getString} from 'core/str';
 import Templates from 'core/templates';
 import Notification from 'core/notification';
 import Tooltip from 'theme_boost/bootstrap/tooltip';

 const selectors = {
     actions: {
         confirm: '[data-action="confirm"]',
         cancel: '[data-action="cancel"]',
         cropimage: '[data-action="cropimage"]',
         rotateleft: '[data-action="rotateleft"]',
         rotateright: '[data-action="rotateright"]',
         fliphorizontal: '[data-action="fliphorizontal"]',
         flipvertical: '[data-action="flipvertical"]',
         uploadimage: '[data-action="uploadimage"]',
         deleteimage: '[data-action="deleteimage"]',
         savechanges: '[data-action="savechanges"]',
         discardchanges: '[data-action="discardchanges"]',
         cropapply: '[data-action="cropapply"]',
         cropcancel: '[data-action="cropcancel"]',
         aspectratio: '[data-action="aspectratio"]',
         undo: '[data-action="undo"]',
         redo: '[data-action="redo"]',
         resetimage: '[data-action="resetimage"]'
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
         uploadtext: '[data-region="uploadtext"]',
         edittools: '[data-region="edittools"]',
         unsavedbadge: '[data-region="unsavedbadge"]',
         dropzone: '[data-region="dropzone"]',
         imagebox: '.imagebox',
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
         cropping: 'cropping',
         dragover: 'dragover'
     }
 };

 /**
  * Fired on the wrapper when the shown image is replaced (upload preview,
  * revert or delete). The editor handles it so it can reset the image
  * transform and start a new edit history.
  */
 /**
  * The component that holds the editor. Change this, and COMPONENT in
  * classes/local/imageeditor/imageeditor.php, if the editor is moved.
  */
 const COMPONENT = 'qtype_imageselect';

 const imageChangedEvent = COMPONENT + ':imagechanged';

 /**
  * Number of edits that can be undone.
  */
 const maxHistory = 10;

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
  * Show the unsaved state: the "Unsaved edits" badge on the image and the
  * Save changes / Discard buttons. Shown while the image differs from the
  * last saved version.
  * @param  {HTMLElement} target DOM node of the editable image
  * @param  {Bool} show
  */
 const showSaveChanges = (target, show) => {
     [
         selectors.actions.savechanges,
         selectors.actions.discardchanges,
         selectors.regions.unsavedbadge
     ].forEach(selector => {
         const element = target.querySelector(selector);
         if (element) {
             element.classList.toggle(selectors.classes.hidden, !show);
         }
     });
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
  * Show or hide the drop zone that covers an empty slot.
  * @param  {HTMLElement} target DOM node of the editable image
  * @param  {Bool} show
  */
 const showDropZone = (target, show) => {
     const dropzone = target.querySelector(selectors.regions.dropzone);
     if (dropzone) {
         dropzone.classList.toggle(selectors.classes.hidden, !show);
     }
 };

 /**
  * Style the upload button for the slot. An empty slot has nothing to edit,
  * so it shows only a labelled primary "Upload image" button; once there is
  * an image the button becomes an icon-only "Replace image" tool and the edit
  * tools are shown.
  * @param  {HTMLElement} target DOM node of the editable image
  * @param  {Bool} hasimage
  */
 const showUploadState = (target, hasimage) => {
     const label = target.querySelector(selectors.regions.uploadinputlabel);
     const text = hasimage ? label.dataset.replacelabel : label.dataset.uploadlabel;
     label.classList.toggle('btn-primary', !hasimage);
     label.classList.toggle('btn-outline-secondary', hasimage);
     label.classList.toggle('icon-no-margin', hasimage);
     target.querySelector(selectors.regions.uploadtext).classList.toggle(selectors.classes.hidden, hasimage);
     target.querySelectorAll(selectors.regions.edittools).forEach(tool => {
         tool.classList.toggle(selectors.classes.hidden, !hasimage);
     });
     showDropZone(target, !hasimage);

     // The visible text labels the empty-slot button; the icon-only one
     // needs an aria-label and tooltip instead.
     if (hasimage) {
         label.setAttribute('aria-label', text);
     } else {
         label.removeAttribute('aria-label');
     }
     label.setAttribute('data-bs-title', text);
     const tooltip = Tooltip.getInstance(label);
     if (tooltip) {
         tooltip.setContent({'.tooltip-inner': text});
         if (hasimage) {
             tooltip.enable();
         } else {
             tooltip.hide();
             tooltip.disable();
         }
     }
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
     [
         selectors.actions.cropimage,
         selectors.actions.rotateleft,
         selectors.actions.rotateright,
         selectors.actions.fliphorizontal,
         selectors.actions.flipvertical
     ].forEach(selector => {
         target.querySelector(selector).disabled = !hasimage;
     });
     showDeleteOption(target, hasimage);
     showUploadState(target, hasimage);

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
         methodname: COMPONENT + '_imageeditor_update_image',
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
     const event = new CustomEvent(imageChangedEvent, {detail: {url: imageUrl}, cancelable: true});
     if (!target.dispatchEvent(event)) {
         // The editor swapped the image itself.
         return;
     }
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
  * Upload a new image, picked with the file input or dropped on the image.
  * @param {HTMLElement} target DOM node of the editable image wrapper.
  * @param {Int} siteMaxBytes the maximum size for these images.
  * @param {File} file the chosen image file.
  */
 const imageUploader = (target, siteMaxBytes, file) => {
     const imageHandler = target.querySelector(selectors.regions.imagehandler);

     const hiddenFormField = target.querySelector(selectors.regions.hiddenFormField);

     // Only process image files.
     if (!file || !file.type.match('image.*')) {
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
                 getString('imageeditor_resolutionlow', COMPONENT).done(message => {
                     showImageAlert(imageHandler, message);
                 });
             }
         });
         setEditableImage(target, filedata);
         showDropZone(target, false);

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
  * Show an image that is already saved in this editor's draft area, for
  * example one generated with AI, as if it had just been uploaded and saved.
  *
  * @param {HTMLElement} target the editor's wrapper (.imagehandler_wrapper).
  * @param {String} url the image's draft file URL.
  */
 export const showSavedImage = (target, url) => {
     setEditableImage(target, url);
     target.setAttribute('data-currentimage', url);
     const hiddenFormField = target.querySelector(selectors.regions.hiddenFormField);
     if (hiddenFormField) {
         hiddenFormField.value = target.getAttribute('data-draftitemid');
     }
     showEditActions(target);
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
     const fliphorizontal = target.querySelector(selectors.actions.fliphorizontal);
     const flipvertical = target.querySelector(selectors.actions.flipvertical);
     const uploadimage = target.querySelector(selectors.actions.uploadimage);
     const deleteimage = target.querySelector(selectors.actions.deleteimage);
     const savechanges = target.querySelector(selectors.actions.savechanges);
     const discardchanges = target.querySelector(selectors.actions.discardchanges);
     const uploadlabel = target.querySelector(selectors.regions.uploadinputlabel);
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

     const undo = target.querySelector(selectors.actions.undo);
     const redo = target.querySelector(selectors.actions.redo);
     const resetimage = target.querySelector(selectors.actions.resetimage);

     // Edit history. Each state is the image source plus its transform matrix,
     // so a rotation only stores a matrix and a crop stores the cropped data
     // URL. The original state is kept apart from the (capped) history so
     // Reset always works, and the saved state is what was last written to the
     // draft area, which is how unsaved edits are detected.
     let original = null;
     let saved = null;
     let history = [];
     let position = -1;
     let restoring = false;

     const captureState = () => ({src: cropperImage.src, matrix: cropperImage.$getTransform()});
     const sameState = (a, b) => !!a && !!b && a.src === b.src
         && a.matrix.every((value, i) => Math.abs(value - b.matrix[i]) < 1e-6);
     const currentState = () => history[position] || null;
     const isDirty = () => !!currentState() && !sameState(currentState(), saved);

     // A focused button that becomes disabled drops focus to the page, which
     // would end keyboard shortcuts; keep focus in the editor on the canvas.
     const setDisabled = (button, disabled) => {
         if (disabled && button === document.activeElement) {
             cropperCanvas.focus();
         }
         button.disabled = disabled;
     };

     const updateHistoryActions = () => {
         setDisabled(undo, restoring || position <= 0);
         setDisabled(redo, restoring || position >= history.length - 1);
         setDisabled(resetimage, restoring || !currentState() || sameState(currentState(), original));
         showSaveChanges(target, isDirty());
     };

     // Start a new history from the image now shown, or an empty one if no
     // image could be loaded.
     const resetHistory = loaded => {
         const state = loaded ? captureState() : null;
         original = state;
         saved = state;
         history = state ? [state] : [];
         position = history.length - 1;
         updateHistoryActions();
     };

     // Record the current image as a new state, dropping any redo states.
     const pushState = () => {
         history = history.slice(0, position + 1);
         history.push(captureState());
         if (history.length > maxHistory + 1) {
             history.shift();
         }
         position = history.length - 1;
         updateHistoryActions();
     };

     // Swap the image source and wait until it has loaded and been fitted to
     // the canvas. The transform is reset first, otherwise the fit is applied
     // on top of the previous image's rotation.
     const loadImageSource = src => new Promise((resolve, reject) => {
         if (cropperImage.src === src) {
             resolve();
             return;
         }
         const img = cropperImage.$image;
         const onLoad = () => {
             img.removeEventListener('error', onError);
             // Let the cropper fit the new image before resolving.
             setTimeout(resolve);
         };
         const onError = () => {
             img.removeEventListener('load', onLoad);
             reject(new Error('Failed to load the image source'));
         };
         img.addEventListener('load', onLoad, {once: true});
         img.addEventListener('error', onError, {once: true});
         cropperImage.$resetTransform();
         cropperImage.src = src;
     });

     const restoreState = state => {
         restoring = true;
         updateHistoryActions();
         return loadImageSource(state.src).then(() => {
             cropperImage.$setTransform(state.matrix);
             return state;
         }).catch(Notification.exception).finally(() => {
             restoring = false;
             updateHistoryActions();
         });
     };

     // Start the history once the cropper has loaded the image and fitted it
     // to the canvas (it does a "contain" fit on load and then sets $isReady).
     // $ready() alone can resolve before that fit, recording an unfitted
     // state that Undo and Reset would later return to.
     const whenFitted = () => new Promise((resolve, reject) => {
         if (cropperImage.$isReady) {
             resolve();
             return;
         }
         const img = cropperImage.$image;
         if (!cropperImage.src) {
             reject(new Error('No image'));
             return;
         }
         const onLoad = () => {
             img.removeEventListener('error', onError);
             // The cropper's own load handler, added first, has fitted it by now.
             setTimeout(resolve);
         };
         const onError = () => {
             img.removeEventListener('load', onLoad);
             reject(new Error('Failed to load the image source'));
         };
         img.addEventListener('load', onLoad, {once: true});
         img.addEventListener('error', onError, {once: true});
     });
     whenFitted().then(() => resetHistory(true)).catch(() => resetHistory(false));

     // The upload and delete flows replace the image through this event.
     target.addEventListener(imageChangedEvent, e => {
         e.preventDefault();
         const url = e.detail.url;
         if (!url) {
             cropperImage.$resetTransform();
             cropperImage.src = '';
             resetHistory(false);
             return;
         }
         loadImageSource(url)
             .then(() => resetHistory(true))
             .catch(() => resetHistory(false));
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
     // change: the selection initialises itself on a later tick, and $change
     // un-hides it before emitting this event, so hide it again too.
     cropperSelection.addEventListener('change', e => {
         if (!cropMode) {
             e.preventDefault();
             cropperSelection.hidden = true;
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
         discardchanges.disabled = true;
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
         discardchanges.disabled = false;
         cropimage.focus();
     };

     // Render the selection to a canvas and feed it back as the new source of
     // the cropper image. The rendered pixels already include any rotation, so
     // reset the image transform before it reloads and is re-fitted. Changes
     // stay in the browser until the user clicks "Save changes".
     const applyCrop = () => {
         cropperSelection.$toCanvas().then(canvas => {
             exitCropMode();
             return loadImageSource(canvas.toDataURL());
         }).then(pushState).catch(Notification.exception);
     };

     // Write the current cropper state (after a crop or rotate) back into the
     // draft file area so the edit is saved when the question form is submitted.
     // The draftitemid is already stored in the hidden form field, so flushing
     // the draft area in save_question_options picks up the new image.
     // While saving, lock the toolbar and the save buttons so the image cannot
     // change under the request, and show the spinner.
     const setSaving = saving => {
         showSpinner(target, saving);
         editactions.querySelectorAll('button').forEach(button => {
             button.disabled = saving;
         });
         uploadlabel.disabled = saving;
         savechanges.disabled = saving;
         discardchanges.disabled = saving;
         if (!saving) {
             const hasimage = !!target.getAttribute('data-currentimage');
             [cropimage, rotateleft, rotateright, fliphorizontal, flipvertical].forEach(button => {
                 button.disabled = !hasimage;
             });
             showDeleteOption(target, hasimage);
             updateHistoryActions();
         }
     };

     const persistImage = () => {
         const hiddenFormField = target.querySelector(selectors.regions.hiddenFormField);
         setSaving(true);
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
                 saved = currentState();
                 return result;
             });
         }).catch(Notification.exception).finally(() => setSaving(false));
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

     // Make the canvas focusable (by click, not in the tab order) so keyboard
     // shortcuts work after the user has clicked on the image.
     cropperCanvas.setAttribute('tabindex', '-1');
     cropperCanvas.addEventListener('pointerdown', () => {
         cropperCanvas.focus();
     });

     // Keyboard shortcuts. They are only heard while focus is inside this
     // editor, so they never clash with TinyMCE or other fields on the form.
     // Each one presses its toolbar button, so a hidden or disabled tool does
     // nothing.
     const shortcutbuttons = {
         '[': rotateleft,
         ']': rotateright,
         'c': cropimage,
         'h': fliphorizontal,
         'v': flipvertical
     };
     target.addEventListener('keydown', e => {
         if (cropMode) {
             // In crop mode Enter applies and Esc cancels.
             if (e.key === 'Escape') {
                 e.preventDefault();
                 exitCropMode();
             } else if (e.key === 'Enter' && e.target.tagName !== 'BUTTON') {
                 // Buttons handle Enter themselves; anywhere else it applies.
                 e.preventDefault();
                 applyCrop();
             }
             return;
         }
         if (e.altKey || e.target.matches('input, textarea, select, [contenteditable]')) {
             return;
         }
         const key = e.key.toLowerCase();
         let button = null;
         if (e.ctrlKey || e.metaKey) {
             if (key === 'z') {
                 button = e.shiftKey ? redo : undo;
             } else if (key === 'y') {
                 button = redo;
             }
         } else if (!e.shiftKey || key === '[' || key === ']') {
             button = shortcutbuttons[key] || null;
         }
         if (!button || button.disabled || button.offsetParent === null) {
             return;
         }
         e.preventDefault();
         button.click();
     });

     // The upload button opens the (visually hidden) file input.
     uploadlabel.addEventListener('click', e => {
         e.preventDefault();
         uploadimage.click();
     });

     // Rotate the cropper image 90 degrees anticlockwise.
     rotateleft.addEventListener('click', e => {
         e.preventDefault();
         cropperImage.$rotate('-90deg');
         pushState();
     });
     // Rotate the cropper image 90 degrees clockwise.
     rotateright.addEventListener('click', e => {
         e.preventDefault();
         cropperImage.$rotate('90deg');
         pushState();
     });
     // Flip in screen space: mirror the x (or y) row of the transform so the
     // flip follows the canvas axes even after a rotation. Cropper's own
     // $scale() would flip along the image's rotated axes instead.
     const flipImage = horizontal => {
         const [a, b, c, d, x, y] = cropperImage.$getTransform();
         cropperImage.$setTransform(horizontal ? [-a, b, -c, d, x, y] : [a, -b, c, -d, x, y]);
         pushState();
     };
     fliphorizontal.addEventListener('click', e => {
         e.preventDefault();
         flipImage(true);
     });
     flipvertical.addEventListener('click', e => {
         e.preventDefault();
         flipImage(false);
     });
     undo.addEventListener('click', e => {
         e.preventDefault();
         if (position > 0) {
             position--;
             restoreState(history[position]);
         }
     });
     redo.addEventListener('click', e => {
         e.preventDefault();
         if (position < history.length - 1) {
             position++;
             restoreState(history[position]);
         }
     });
     // Go back to the image as it was loaded. This is itself an edit, so it
     // can be undone.
     resetimage.addEventListener('click', e => {
         e.preventDefault();
         restoreState(original).then(pushState).catch(Notification.exception);
     });
     // Write the cropped/rotated image back into the draft file area.
     savechanges.addEventListener('click', e => {
         e.preventDefault();
         persistImage();
     });
     // Go back to the last saved image. Like Reset this is an edit, so it can
     // be undone.
     discardchanges.addEventListener('click', e => {
         e.preventDefault();
         restoreState(saved).then(pushState).catch(Notification.exception);
     });

     // When the whole question form is saved (e.g. "Save changes" or "Save and
     // continue editing") flush any pending crop/rotate edits to the draft area
     // first, otherwise the in-browser edit would be lost. If the shown image
     // matches the saved one there is nothing to persist and the submit
     // proceeds normally.
     const form = target.closest('form');
     if (form) {
         form.addEventListener('submit', e => {
             if (!isDirty()) {
                 return;
             }
             e.preventDefault();
             // Remember which submit button was used so the resubmit keeps its
             // name/value (Moodle needs it to know which action was chosen).
             const submitter = e.submitter;
             persistImage().then(() => {
                 // persistImage marks the image as saved on success, so the
                 // resubmit now passes straight through. If saving failed, stay
                 // on the page rather than submitting again in a loop.
                 if (isDirty()) {
                     return;
                 }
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
         imageUploader(target, siteMaxBytes, e.target.files[0]);
         // Clear the input so choosing the same file again still fires change.
         uploadimage.value = '';
         e.preventDefault();
     });

     // Drag and drop an image file onto the image box, to fill an empty slot
     // or replace the image. Ignored while cropping, saving or confirming.
     const imagebox = target.querySelector(selectors.regions.imagebox);
     const canDrop = e => e.dataTransfer && Array.from(e.dataTransfer.types).includes('Files')
         && !editactions.classList.contains(selectors.classes.hidden)
         && !uploadlabel.disabled;
     ['dragenter', 'dragover'].forEach(type => {
         imagebox.addEventListener(type, e => {
             if (!canDrop(e)) {
                 return;
             }
             e.preventDefault();
             e.dataTransfer.dropEffect = 'copy';
             target.classList.add(selectors.classes.dragover);
         });
     });
     imagebox.addEventListener('dragleave', e => {
         if (!imagebox.contains(e.relatedTarget)) {
             target.classList.remove(selectors.classes.dragover);
         }
     });
     imagebox.addEventListener('drop', e => {
         target.classList.remove(selectors.classes.dragover);
         if (!canDrop(e)) {
             return;
         }
         e.preventDefault();
         imageUploader(target, siteMaxBytes, e.dataTransfer.files[0]);
     });

     // Delete the shown image.
     deleteimage.addEventListener('click', e => {
         imageDelete(target);
         e.preventDefault();
     });

     showEditActions(target);
     imagecontrols.classList.add('js-enabled');

 };
