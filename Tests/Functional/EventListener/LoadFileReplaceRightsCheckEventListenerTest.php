<?php

declare(strict_types=1);

/*
 * This file is part of the package jweiland/checkfaluploads.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace JWeiland\Checkfaluploads\Tests\Functional\EventListener;

use JWeiland\Checkfaluploads\Configuration\ExtConf;
use JWeiland\Checkfaluploads\EventListener\LoadFileReplaceRightsCheckEventListener;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Backend\Controller\Event\BeforeBackendPageRenderEvent;
use TYPO3\CMS\Core\EventDispatcher\ListenerProvider;
use TYPO3\CMS\Core\Page\JavaScriptRenderer;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\View\ViewInterface;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Test case.
 */
class LoadFileReplaceRightsCheckEventListenerTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = [
        'filelist',
    ];

    protected array $testExtensionsToLoad = [
        'jweiland/checkfaluploads',
    ];

    #[Test]
    public function listenerIsRegisteredForBackendPageRenderEvent(): void
    {
        $listenerDefinitions = $this->get(ListenerProvider::class)
            ->getAllListenerDefinitions()[BeforeBackendPageRenderEvent::class] ?? [];

        self::assertContains(
            LoadFileReplaceRightsCheckEventListener::class,
            array_column($listenerDefinitions, 'service'),
        );
    }

    #[Test]
    public function invokeLoadsJavaScriptModuleAndLabelWhenDragUploaderCheckIsEnabled(): void
    {
        $pageRenderer = $this->createMock(PageRenderer::class);
        $pageRenderer
            ->expects($this->once())
            ->method('loadJavaScriptModule')
            ->with('@jweiland/checkfaluploads/file-replace-rights-check.js');
        $pageRenderer
            ->expects($this->once())
            ->method('addInlineLanguageLabelArray')
            ->with(self::arrayHasKey('checkfaluploads.dragUploader.fileRights.title'));

        (new LoadFileReplaceRightsCheckEventListener($pageRenderer, new ExtConf()))($this->createEvent());
    }

    #[Test]
    public function invokeSkipsLoadingWhenDragUploaderCheckIsDisabled(): void
    {
        $pageRenderer = $this->createMock(PageRenderer::class);
        $pageRenderer
            ->expects($this->never())
            ->method('loadJavaScriptModule');

        (new LoadFileReplaceRightsCheckEventListener(
            $pageRenderer,
            new ExtConf(checkDragUploaderUploadRights: false),
        ))($this->createEvent());
    }

    private function createEvent(): BeforeBackendPageRenderEvent
    {
        return new BeforeBackendPageRenderEvent(
            self::createStub(ViewInterface::class),
            self::createStub(JavaScriptRenderer::class),
            self::createStub(PageRenderer::class),
        );
    }
}
