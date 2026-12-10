/**
 * Since TYPO3 14 the File List module replaces a file in a modal (@typo3/filelist/file-list-replace-handler.js)
 * instead of the former "ReplaceFile" page, and posts the modal's form to the "resource_replace" AJAX route.
 * Without the "userHasRights" field, EXT:checkfaluploads' UserMarkedCheckboxForRightsEventListener rejects
 * every replace.
 *
 * This module adds the rights checkbox to that form as soon as the modal is shown. The checkbox is
 * "required", so the browser's own form validation blocks the submit until it is checked. Core builds
 * the posted FormData from the form, so the checked value is sent as "userHasRights" without patching
 * any request.
 *
 * The modal is always rendered into the top backend frame, also when opened from the context menu of the
 * file tree. So this module is loaded into the top frame, see LoadFileReplaceRightsCheckEventListener. It is
 * also loaded into the File List module itself (DragUploaderRightsCheckMiddleware), for the case that the
 * module runs outside the backend frameset; a form never gets a second checkbox.
 *
 * Instead of observing every DOM change of the backend for the whole session, it only watches open
 * modals: "typo3-modal-show" is dispatched on each modal when it opens, "typo3-modal-hidden" when it
 * is closed. The listeners use the capture phase on the document, so they receive the events no
 * matter whether they bubble. The replace form is not part of the modal from the start: core first
 * shows a spinner and renders the form only when its "resource_gather" AJAX request returns. So a
 * MutationObserver watches the opened modal until the replace form appears, and is disconnected
 * then, or when the modal is closed.
 */

const REPLACE_FORM_SELECTOR = 'form#file-list-replace-form';
const CHECKBOX_ID = 'checkfaluploads-replace-user-has-rights';
const FALLBACK_LABEL = 'I confirm that I have the rights to use the uploaded file.';

const buildRightsCheckbox = () => {
  const wrapper = document.createElement('div');
  wrapper.classList.add('form-check');

  const checkbox = document.createElement('input');
  checkbox.type = 'checkbox';
  checkbox.id = CHECKBOX_ID;
  checkbox.name = 'userHasRights';
  checkbox.value = '1';
  checkbox.required = true;
  checkbox.classList.add('form-check-input');

  const label = document.createElement('label');
  label.htmlFor = CHECKBOX_ID;
  label.classList.add('form-check-label');
  label.textContent = globalThis.TYPO3?.lang?.['checkfaluploads.dragUploader.fileRights.title'] || FALLBACK_LABEL;

  wrapper.append(checkbox, label);
  return wrapper;
};

const addRightsCheckbox = (form) => {
  if (form.querySelector(`#${CHECKBOX_ID}`) !== null) {
    return;
  }
  form.append(buildRightsCheckbox());
};

// Returns true once the modal contains a replace form, which then has the checkbox
const addRightsCheckboxToReplaceForms = (modal) => {
  const forms = modal.querySelectorAll(REPLACE_FORM_SELECTOR);
  forms.forEach(addRightsCheckbox);
  return forms.length > 0;
};

const watchModal = (event) => {
  const modal = event.target;
  if (!(modal instanceof Element) || addRightsCheckboxToReplaceForms(modal)) {
    return;
  }

  const observer = new MutationObserver(() => {
    if (addRightsCheckboxToReplaceForms(modal)) {
      observer.disconnect();
    }
  });
  observer.observe(modal, { childList: true, subtree: true });
  modal.addEventListener('typo3-modal-hidden', () => observer.disconnect(), { once: true });
};

document.addEventListener('typo3-modal-show', watchModal, true);
