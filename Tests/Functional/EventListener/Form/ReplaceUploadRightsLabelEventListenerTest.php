<?php

declare(strict_types=1);

/*
 * This file is part of the package jweiland/checkfaluploads.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace JWeiland\Checkfaluploads\Tests\Functional\EventListener\Form;

use JWeiland\Checkfaluploads\Configuration\ExtConf;
use JWeiland\Checkfaluploads\EventListener\Form\ReplaceUploadRightsLabelEventListener;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\TypoScript\AST\Node\RootNode;
use TYPO3\CMS\Core\TypoScript\FrontendTypoScript;
use TYPO3\CMS\Form\Domain\Model\FormDefinition;
use TYPO3\CMS\Form\Domain\Model\FormElements\GenericFormElement;
use TYPO3\CMS\Form\Domain\Model\Renderable\RenderableInterface;
use TYPO3\CMS\Form\Event\AfterFormIsBuiltEvent;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Test case.
 */
class ReplaceUploadRightsLabelEventListenerTest extends FunctionalTestCase
{
    protected ExtConf $extConf;

    protected ReplaceUploadRightsLabelEventListener $subject;

    /**
     * Core extensions to load.
     */
    protected array $coreExtensionsToLoad = [
        'filelist',
        'form',
    ];

    protected array $testExtensionsToLoad = [
        'jweiland/checkfaluploads',
    ];

    public function setUp(): void
    {
        parent::setUp();

        $site = new Site('https://example.com', 1, [
            'base' => '/',
            'languages' => [
                0 => [
                    'languageId' => 0,
                    'locale' => 'en_US.UTF-8',
                    'base' => '/en/',
                    'enabled' => false,
                ],
            ],
        ]);

        $frontendTypoScript = new FrontendTypoScript(new RootNode(), [], [], []);
        $frontendTypoScript->setSetupArray([
            'page' => 'PAGE',
            'page.' => [
                'config.' => [
                    'disableAllHeaderCode' => '1',
                ],
                '10' => 'TEXT',
                '10.' => [
                    'value' => '<p>I like apples</p>',
                ],
            ],
        ]);

        // Request to default page
        $request = new ServerRequest('https://example.com', 'GET');
        $request = $request->withAttribute('site', $site);
        $request = $request->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_FE);
        $request = $request->withAttribute('frontend.typoscript', $frontendTypoScript);
        $GLOBALS['TYPO3_REQUEST'] = $request->withAttribute('language', $site->getDefaultLanguage());

        $this->importCSVDataSet(__DIR__ . '/../../Fixtures/pages.csv');

        $this->extConf = new ExtConf();

        $this->subject = new ReplaceUploadRightsLabelEventListener($this->extConf);
    }

    public function tearDown(): void
    {
        unset(
            $this->subject,
        );

        parent::tearDown();
    }

    #[Test]
    public function invokeWithoutCheckboxTypeWillNotModifyLabel(): void
    {
        /** @var GenericFormElement&MockObject $formElement */
        $formElement = $this->createMock(GenericFormElement::class);
        $formElement
            ->expects($this->atLeastOnce())
            ->method('getProperties')
            ->willReturn([]);

        $formElement
            ->expects($this->never())
            ->method('setLabel');

        $this->dispatchEvent($formElement);
    }

    #[Test]
    public function invokeWithCheckboxTypeWillModifyLabelWithMissingOwner(): void
    {
        $this->extConf = new ExtConf(owner: '');
        $this->subject = new ReplaceUploadRightsLabelEventListener($this->extConf);

        /** @var GenericFormElement&MockObject $formElement */
        $formElement = $this->createMock(GenericFormElement::class);
        $formElement
            ->expects($this->atLeastOnce())
            ->method('getProperties')
            ->willReturn([
                'checkboxType' => 'uploadRights',
            ]);

        $formElement
            ->expects($this->atLeastOnce())
            ->method('setLabel')
            ->with(self::stringContains('You have to confirm that  has unrestricted rights to use the files you upload'));

        $this->dispatchEvent($formElement);
    }

    #[Test]
    public function invokeWithCheckboxTypeWillModifyLabelWithOwner(): void
    {
        $this->extConf = new ExtConf(owner: 'jweiland.net');
        $this->subject = new ReplaceUploadRightsLabelEventListener($this->extConf);

        /** @var GenericFormElement&MockObject $formElement */
        $formElement = $this->createMock(GenericFormElement::class);
        $formElement
            ->expects($this->atLeastOnce())
            ->method('getProperties')
            ->willReturn([
                'checkboxType' => 'uploadRights',
            ]);

        $formElement
            ->expects($this->atLeastOnce())
            ->method('setLabel')
            ->with(self::stringContains('jweiland.net'));

        $this->dispatchEvent($formElement);
    }

    #[Test]
    public function invokeWithNonFormElementWillNotFail(): void
    {
        $this->dispatchEvent(self::createStub(RenderableInterface::class));

        $this->expectNotToPerformAssertions();
    }

    /**
     * Dispatches the event the way AbstractFormFactory::triggerFormBuildingFinished() does.
     */
    private function dispatchEvent(RenderableInterface $renderable): void
    {
        $formDefinition = self::createStub(FormDefinition::class);
        $formDefinition
            ->method('getRenderablesRecursively')
            ->willReturn([$renderable]);

        ($this->subject)(new AfterFormIsBuiltEvent($formDefinition));
    }
}
