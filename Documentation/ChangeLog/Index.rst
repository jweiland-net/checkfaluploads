..  include:: /Includes.rst.txt


..  _changelog:

=========
ChangeLog
=========

Version 7.0.0
=============

*   [TASK] Require TYPO3 14.3 LTS. TYPO3 13 is not supported anymore, use version 6.x for TYPO3 13
*   [TASK] Declare PHP 8.2 - 8.5 compatibility in composer.json and ext_emconf.php
*   [TASK] Add extension version and providesPackages to composer.json (Deprecation #108345)
*   [TASK] Migrate EXT:form hook "afterSubmit" to PSR-14 event BeforeRenderableIsValidatedEvent.
    DynamicUploadValidatorHook was replaced by RequireUploadRightsEventListener (Breaking #107568).
    BREAKING: The registration ``SC_OPTIONS['ext/form']['afterSubmit'][1661258175]`` was removed. Use the
    listener identifier ``checkfaluploads/form/require-upload-rights`` to remove or replace it
*   [TASK] Migrate EXT:form hook "afterBuildingFinished" to PSR-14 event AfterFormIsBuiltEvent.
    ReplacePlaceholderHook was replaced by ReplaceUploadRightsLabelEventListener (Breaking #98239).
    BREAKING: The registration ``SC_OPTIONS['ext/form']['afterBuildingFinished'][1661929818]`` was removed. Use
    the listener identifier ``checkfaluploads/form/replace-upload-rights-label`` to remove or replace it
*   [BUGFIX] EXT:form: Support the upload value shapes of TYPO3 14 (``__submittedFiles``) and "multiple" uploads.
    Already accepted files are kept, if the form is sent again; only new, unconfirmed files are removed
*   [BUGFIX] EXT:form: A request without the upload rights checkbox field is not treated as confirmed anymore.
    Fluid always renders a hidden field for the checkbox, so only a crafted request could skip the check.
    A disabled upload rights checkbox is ignored, as it cannot be confirmed. This includes a checkbox inside a
    disabled Fieldset, GridRow or Section
*   [BUGFIX] EXT:form: Drop files of a "multiple" upload, which failed to upload
*   [BUGFIX] EXT:form: If several upload rights checkboxes reference the same upload, skip disabled ones and use
    the first enabled checkbox
*   [BUGFIX] EXT:form: Check every PSR-7 UploadedFileInterface implementation, not only the core UploadedFile
*   [BUGFIX] EXT:form: Accept an upload rights checkbox with a custom ``value`` property. Only the value ``1`` was
    accepted before
*   [BUGFIX] File List drag & drop: The first drop after confirming the upload rights uploaded nothing, as the
    browser had already emptied the files of the original drop. The files are copied before the rights modal opens
*   [TASK] The DragUploader rights check only watches the body of the element browser for new upload buttons instead
    of every DOM change of the page
*   [TASK] EXT:form: Document that the upload rights checkbox must be on the same form page as its file upload
*   [TASK] Move the inspection of EXT:form upload values to FileUploadValueService and add unit tests
*   [BUGFIX] EXT:form: Resolve the upload rights checkbox of an identifier with dots (e.g. ``rights.image``) the
    same way as EXT:form does
*   [TASK] Add EXT:form to the suggested extensions in ext_emconf.php
*   [BUGFIX] Require the upload rights checkbox in the "Replace file" modal of the TYPO3 14 File List
    module and the file tree context menu. Without it, every file replacement was rejected. Controlled by the
    setting ``checkDragUploaderUploadRights``
*   [BUGFIX] Require the upload rights confirmation in the "New File" dialog of the TYPO3 14 File List module.
    TYPO3 14 moved the upload button of the File List module into this dialog. Without the confirmation,
    every upload from it was rejected. Also after switching to another folder inside the dialog.
    Controlled by the setting ``checkDragUploaderUploadRights``
*   [BUGFIX] Add the upload rights checkbox to the upload form in the "File" tab of the link browser
    (e.g. opened from the RTE or a link field). Without it, every upload from there was rejected. Controlled by
    the setting ``checkElementBrowserUploadRights``
*   [TASK] BREAKING: Remove the File List template overrides ``Resources/Private/OverwriteFilelist/`` and
    ``Configuration/page.tsconfig`` (``templates.typo3/cms-filelist.1693573969``). The overridden templates do not
    exist in TYPO3 14 anymore. Integrators extending these templates must drop their overrides
*   [TASK] UserMarkedCheckboxForRightsEventListener does not require ExtendedFileUtility in its constructor anymore
*   [BUGFIX] Prevent TypeErrors on missing translations, a missing frontend user aspect and a missing
    backend user uid
*   [TASK] Write sys_log entries with SysLog constants instead of magic numbers
*   [TASK] Add PHPStan level 9 and fix the CGL path excludes and the composer normalize dry-run in runTests.sh
*   [TASK] Run the tests without notices or deprecations on PHPUnit 11 and 12: use test stubs for mocks without
    expectations and replace the deprecated ``cacheResult`` setting in the PHPUnit configurations with
    ``cacheDirectory``
*   [TASK] The "Replace file" rights check only reacts to opened modals instead of observing every DOM change of
    the backend
*   [TASK] Document why RequireUploadRightsEventListener creates its NotEmptyValidator with makeInstance() and
    initialize its default options

Version 6.0.3
=============

*   [BUGFIX] CheckFalUploadValidator does not throw an exception anymore, if the rights field is missing in the
    request (e.g. a form template without the rights checkbox). The upload is accepted without a rights check

Version 6.0.2
=============

*   [BUGFIX] EXT:form: Do not require the upload rights checkbox, if no new file was uploaded. Editing a record
    with an already assigned image does not ask for the upload rights again

Version 6.0.1
=============

*   [BUGFIX] Clarify CheckFalUploadValidator exception messages, so a missing "rights" checkbox in a
    consuming extension's template is not mistaken for an error of the consuming extension itself

Version 6.0.0
=============

*   Add CheckFalUploadValidator to support the native Extbase file upload API (FileUpload attribute) of TYPO3 >= 13.3
*   [BREAKING] Remove the FileListController XClass and re-enable the File List module's native DragUploader; a JS-based confirmation dialog now gates it instead of navigating to the classic upload page
*   [BREAKING] Remove the FolderUtilityRenderer XClass; add the same checkbox to the classic ElementBrowser upload form via JS instead
*   Add the same rights confirmation to FormEngine's inline upload button (e.g. "Select & upload files"), which was previously unprotected and silently rejected every upload
*   Fix a dead Services.yaml entry that could push the DI container into failsafe mode after a cache flush, breaking constructor injection for unrelated classes

Version 5.0.2
=============

*   Migrate old getScriptUlr() method

Version 5.0.1
=============

*   Update testing directory

Version 5.0.0
=============

*   [TASK] TYPO3 Compatibility fix for 13 LTS
*   [TASK] Removed / Replaced deprecated functions
*   [TASK] Removed TYPO3 12 Compatibility

Version 4.0.3
=============

*   [BUGFIX] Do not try to add user information to images in CLI mode.

Version 4.0.2
=============

*   Use correct var in annotation of DynamicUploadValidatorHookTest

Version 4.0.1
=============

*   Exclude .crowdin.yml while packaging

Version 4.0.0
=============

*   Add TYPO3 12 compatibility
*   Remove TYPO3 10 compatibility
*   Remove TYPO3 11 compatibility
*   Change ext icon
*   BUGFIX: Do not upload files on validation error in EXT:form

Version 3.0.4
=============

*   Test for existing user record before accessing user record array

Version 3.0.3
=============

*   Add image rights checkbox in replace file form

Version 3.0.2
=============

*   Check also for image rights while replacing a file (API only)

Version 3.0.1
=============

*   Update func tests
*   Update Readme.md
*   Move labelForUserRights to ExtConf object
*   Add userHasRights checkbox to FileBrowser PopUp
*   Add further description to EventListerner in Services.yaml

Version 3.0.0
=============

*   Remove TYPO3 9 compatibility
*   Add TYPO3 11 compatibility
*   Set hook classes as public in Services.yaml
*   Prevent GU::makeInstance where possible
*   Add tests for TYPO3 11
*   Migrate from SignalSlots to EventListeners
*   Use ExtensionConfiguration as constructor argument
*   Remove clearcacheonload from ext_emconf.php

Version 2.2.1
=============

*   Update .gitattributes
*   Update .gitignore
*   Update .editorconfig
*   Update structure of documentation

Version 2.2.0
=============

*   Update documentation for upload rights checkbox
*   Add hook to add dynamic validator for upload rights checkbox

Version 2.1.1
=============

*   Do not load inline language file on AJAX requests based on pageType

Version 2.1.0
=============

*   Add new ViewHelper to generate an image user rights message for checkboxes in Fluid templates
*   Add Unit- and FunctionalTest

Version 2.0.0
=============

*   Remove TYPO3 8.7 compatibility
*   Add TYPO3 10.4 compatibility
*   Make owner in label configurable
*   Merge Hooks into one file
*   Use TYPO3 Messages for better visibility in filelist
*   Add little API to check uploads against marked user rights checkbox
