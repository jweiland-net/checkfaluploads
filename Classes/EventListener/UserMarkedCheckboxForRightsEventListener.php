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
use JWeiland\Checkfaluploads\Helper\MessageHelper;
use JWeiland\Checkfaluploads\Traits\ApplicationContextTrait;
use JWeiland\Checkfaluploads\Traits\BackendUserAuthenticationTrait;
use TYPO3\CMS\Backend\Routing\Route;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Resource\Event\BeforeFileAddedEvent;
use TYPO3\CMS\Core\Resource\Event\BeforeFileReplacedEvent;
use TYPO3\CMS\Core\Resource\Exception\InsufficientUserPermissionsException;
use TYPO3\CMS\Core\SysLog\Action\File as SystemLogFileAction;
use TYPO3\CMS\Core\SysLog\Error as SystemLogErrorClassification;
use TYPO3\CMS\Core\SysLog\Type as SystemLogType;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;

/**
 * Check if user has checked the checkbox which indicates that the user has the rights to upload these files
 */
final readonly class UserMarkedCheckboxForRightsEventListener
{
    use ApplicationContextTrait;
    use BackendUserAuthenticationTrait;

    private const ELEMENT_BROWSER_ROUTE_IDENTIFIER = 'tce_file';

    public function __construct(
        private MessageHelper $messageHelper,
        private ExtConf $extConf,
    ) {}

    /**
     * @throws InsufficientUserPermissionsException
     */
    #[AsEventListener(
        identifier: 'checkfaluploads/check-for-added-file',
    )]
    public function checkForAddedFile(BeforeFileAddedEvent $event): void
    {
        // FE uploads are not enforced here: checkfaluploads does not own the
        // frontend upload form, so whichever extension renders it must call
        // FalUploadService / CheckFalUploadValidator itself, see
        // Documentation/Developer/Index.rst.
        if ($this->isBackendRequest() && $this->isUploadRightsCheckEnabledForCurrentRoute()) {
            $fileParts = GeneralUtility::split_fileref($event->getFileName());
            if (!in_array($fileParts['fileext'], ['youtube', 'vimeo'], true) && !$this->hasUserConfirmedRights()) {
                $this->rejectUpload();
            }
        }
    }

    /**
     * @throws InsufficientUserPermissionsException
     */
    #[AsEventListener(
        identifier: 'checkfaluploads/check-for-replaced-file',
    )]
    public function checkForReplacedFile(BeforeFileReplacedEvent $event): void
    {
        // FE uploads are not enforced here: checkfaluploads does not own the
        // frontend upload form, so whichever extension renders it must call
        // FalUploadService / CheckFalUploadValidator itself, see
        // Documentation/Developer/Index.rst.
        if ($this->isBackendRequest() && $this->isUploadRightsCheckEnabledForCurrentRoute()) {
            $fileParts = GeneralUtility::split_fileref($event->getFile()->getName());
            if (!in_array($fileParts['fileext'], ['youtube', 'vimeo'], true) && !$this->hasUserConfirmedRights()) {
                $this->rejectUpload();
            }
        }
    }

    private function hasUserConfirmedRights(): bool
    {
        $parsedBody = $this->getTypo3Request()?->getParsedBody();

        return is_array($parsedBody) && (bool)($parsedBody['userHasRights'] ?? false);
    }

    /**
     * @throws InsufficientUserPermissionsException
     */
    private function rejectUpload(): never
    {
        $message = LocalizationUtility::translate('error.uploadFile.missingRights', 'Checkfaluploads') ?? '';

        $this->getBackendUserAuthentication()?->writelog(
            SystemLogType::FILE,
            SystemLogFileAction::UPLOAD,
            SystemLogErrorClassification::USER_ERROR,
            null,
            $message,
            [],
        );

        $this->messageHelper->addFlashMessage($message, '', ContextualFeedbackSeverity::ERROR);

        throw new InsufficientUserPermissionsException($message, 1396626278);
    }

    /**
     * The classic, non-AJAX upload form (ResourceUtilityRenderer::uploadForm() in the "file" element
     * browser popup and in the "File" tab of the link browser) is submitted through the "tce_file"
     * route and gated by the ElementBrowser rights setting. Every other backend upload path is an AJAX
     * request: the DragUploader (File List drag & drop, the File List "New File" dialog and FormEngine's
     * "Select & upload files") posts to "file_process", and the "Replace file" modal posts to
     * "resource_replace". Nothing in the "file_process" request tells the DragUploader surfaces apart,
     * so all of them share a single combined switch instead, see
     * ExtConf::isDragUploaderUploadRightsCheckEnabled().
     */
    private function isUploadRightsCheckEnabledForCurrentRoute(): bool
    {
        $route = $this->getTypo3Request()?->getAttribute('route');
        if ($route instanceof Route && $route->getOption('_identifier') === self::ELEMENT_BROWSER_ROUTE_IDENTIFIER) {
            return $this->extConf->isElementBrowserUploadRightsCheckEnabled();
        }

        return $this->extConf->isDragUploaderUploadRightsCheckEnabled();
    }
}
