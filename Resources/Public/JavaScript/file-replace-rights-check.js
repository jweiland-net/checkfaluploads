/**
 * Since TYPO3 14 the File List module replaces a file in a modal (@typo3/filelist/file-list-replace-handler.js)
 * instead of the former "ReplaceFile" page, and posts the modal's form to the "resource_replace" AJAX route.
 * Without the "userHasRights" field, EXT:checkfaluploads' UserMarkedCheckboxForRightsEventListener rejects
 * every replace.
 *
 * This module adds the rights checkbox to that form as soon as the modal renders it. The checkbox is
 * "required", so the browser's own form validation blocks the submit until it is checked. Core builds
 * the posted FormData from the form, so the checked value is sent as "userHasRights" without patching
 * any request.
 *
 * The modal is always rendered into the top backend frame, also when opened from the context menu of the
 * file tree. So this module is loaded once into the top frame, see LoadFileReplaceRightsCheckEventListener.
 */
import DocumentService from '@typo3/core/document-service.js';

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
  label.textContent = TYPO3?.lang?.['checkfaluploads.dragUploader.fileRights.title'] || FALLBACK_LABEL;

  wrapper.append(checkbox, label);
  return wrapper;
};

const addRightsCheckbox = (form) => {
  if (form.querySelector(`#${CHECKBOX_ID}`) !== null) {
    return;
  }
  form.append(buildRightsCheckbox());
};

const addRightsCheckboxToReplaceForms = (node) => {
  if (!(node instanceof Element)) {
    return;
  }
  if (node.matches(REPLACE_FORM_SELECTOR)) {
    addRightsCheckbox(node);
    return;
  }
  node.querySelectorAll(REPLACE_FORM_SELECTOR).forEach(addRightsCheckbox);
};

DocumentService.ready().then(() => {
  new MutationObserver((mutations) => {
    mutations.forEach((mutation) => mutation.addedNodes.forEach(addRightsCheckboxToReplaceForms));
  }).observe(document.body, { childList: true, subtree: true });
});
