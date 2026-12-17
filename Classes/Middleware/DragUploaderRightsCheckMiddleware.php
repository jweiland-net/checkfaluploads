<?php

declare(strict_types=1);

/*
 * This file is part of the package jweiland/checkfaluploads.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace JWeiland\Checkfaluploads\Middleware;

use JWeiland\Checkfaluploads\Configuration\ExtConf;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Backend\Module\ModuleInterface;
use TYPO3\CMS\Backend\Routing\Route;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;
use TYPO3\CMS\Filelist\ElementBrowser\CreateFileBrowser;

/**
 * Loads the JS module which extends the backend DragUploader with a "user has rights" check.
 *
 * TYPO3's "id" request parameter is overloaded: in most backend modules it is a page uid, but
 * the File List module reuses it for the currently opened folder (e.g. "1:/Extensions/events2/").
 * TYPO3\CMS\Backend\View\BackendViewFactory::create() only resolves page TSconfig - and with it
 * any "templates.typo3/cms-filelist" override - when "id" is numeric; for every other value it
 * skips that lookup entirely. Its own source comment names ext:filelist explicitly as one of the
 * modules affected by this. A Fluid template override therefore never reaches the File List
 * module, no matter how it is configured in page.tsconfig.
 *
 * With no PSR-14 event available in this area of the File List module either, a middleware
 * hooking into the request is the only way left to load the JS module for this one route,
 * without XClassing the core FileListController.
 *
 * Since TYPO3 14 the File List module has no upload button in its doc header anymore: its
 * "New File" button opens the element browser in the "create_file" mode (CreateFileBrowser),
 * which renders a DragUploader with its own "Select & upload files" trigger. That dialog posts
 * to the same "file_process" AJAX route as the File List module, so the same JS module and the
 * same switch apply to it.
 *
 * The File List module additionally gets the JS module for the "Replace file" modal. It is loaded
 * into the backend main page by LoadFileReplaceRightsCheckEventListener, as the modal renders in
 * the top frame. If the File List module is opened outside the backend frameset (e.g. its module
 * URL in a new browser tab), the modal renders in the module's own window, which needs the module
 * too. The JS module never adds a second checkbox to the same form.
 */
final readonly class DragUploaderRightsCheckMiddleware implements MiddlewareInterface
{
    private const MODULE_IDENTIFIER = 'media_management';

    private const ELEMENT_BROWSER_ROUTE_IDENTIFIER = 'wizard_element_browser';

    public function __construct(
        private PageRenderer $pageRenderer,
        private ExtConf $extConf,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!$this->extConf->isDragUploaderUploadRightsCheckEnabled()) {
            return $handler->handle($request);
        }

        $isFileListModule = $this->isFileListModule($request);
        if ($isFileListModule || $this->isCreateFileElementBrowser($request)) {
            $this->pageRenderer->loadJavaScriptModule('@jweiland/checkfaluploads/drag-uploader-rights-check.js');
            $this->pageRenderer->addInlineLanguageLabelArray([
                'checkfaluploads.dragUploader.fileRights.title' => $this->extConf->getLabelForUserRights(),
                'checkfaluploads.dragUploader.modalTitle' => LocalizationUtility::translate(
                    'LLL:EXT:core/Resources/Private/Language/locallang_core.xlf:cm.upload',
                ),
                'checkfaluploads.dragUploader.modalCancel' => LocalizationUtility::translate(
                    'LLL:EXT:core/Resources/Private/Language/locallang_core.xlf:labels.cancel',
                ),
                'checkfaluploads.dragUploader.modalConfirm' => LocalizationUtility::translate(
                    'dragUploader.modal.browseFiles',
                    'checkfaluploads',
                ),
            ]);
        }

        if ($isFileListModule) {
            $this->pageRenderer->loadJavaScriptModule('@jweiland/checkfaluploads/file-replace-rights-check.js');
        }

        return $handler->handle($request);
    }

    private function isFileListModule(ServerRequestInterface $request): bool
    {
        $route = $request->getAttribute('route');
        $module = $route instanceof Route ? $route->getOption('module') : null;

        return $module instanceof ModuleInterface && $module->getIdentifier() === self::MODULE_IDENTIFIER;
    }

    private function isCreateFileElementBrowser(ServerRequestInterface $request): bool
    {
        $route = $request->getAttribute('route');
        if (!$route instanceof Route || $route->getOption('_identifier') !== self::ELEMENT_BROWSER_ROUTE_IDENTIFIER) {
            return false;
        }

        return ($request->getQueryParams()['mode'] ?? '') === CreateFileBrowser::IDENTIFIER;
    }
}
