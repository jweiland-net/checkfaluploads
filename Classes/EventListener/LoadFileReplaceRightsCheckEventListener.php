<?php

declare(strict_types=1);

/*
 * This file is part of the package jweiland/checkfaluploads.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace JWeiland\Checkfaluploads\EventListener;

use JWeiland\Checkfaluploads\Configuration\ExtConf;
use TYPO3\CMS\Backend\Controller\Event\BeforeBackendPageRenderEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Page\PageRenderer;

/**
 * Loads the JS module which adds the "user has rights" checkbox to the "Replace file" modal of TYPO3 14.
 *
 * The modal is rendered in the top backend frame and can be opened from the File List module and from the
 * context menu of the file tree, even if the content frame shows another module. So the module is loaded
 * into the top frame (backend main page). DragUploaderRightsCheckMiddleware additionally loads it into the
 * File List module, for the case that the module runs outside the backend frameset.
 *
 * Gated by the DragUploader switch, as UserMarkedCheckboxForRightsEventListener applies that switch
 * to the "resource_replace" AJAX route.
 */
final readonly class LoadFileReplaceRightsCheckEventListener
{
    public function __construct(
        private PageRenderer $pageRenderer,
        private ExtConf $extConf,
    ) {}

    #[AsEventListener(
        identifier: 'checkfaluploads/load-file-replace-rights-check',
    )]
    public function __invoke(BeforeBackendPageRenderEvent $event): void
    {
        if (!$this->extConf->isDragUploaderUploadRightsCheckEnabled()) {
            return;
        }

        $this->pageRenderer->loadJavaScriptModule('@jweiland/checkfaluploads/file-replace-rights-check.js');
        $this->pageRenderer->addInlineLanguageLabelArray([
            'checkfaluploads.dragUploader.fileRights.title' => $this->extConf->getLabelForUserRights(),
        ]);
    }
}
