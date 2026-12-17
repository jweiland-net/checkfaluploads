<?php

declare(strict_types=1);

/*
 * This file is part of the package jweiland/checkfaluploads.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace JWeiland\Checkfaluploads\Tests\Functional\EventListener\Form;

use JWeiland\Checkfaluploads\EventListener\Form\RequireUploadRightsEventListener;
use JWeiland\Checkfaluploads\Service\FileUploadValueService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Http\Message\UploadedFileInterface;
use TYPO3\CMS\Core\Http\UploadedFile;
use TYPO3\CMS\Extbase\Mvc\RequestInterface;
use TYPO3\CMS\Extbase\Validation\Validator\NotEmptyValidator;
use TYPO3\CMS\Form\Domain\Model\FormElements\FileUpload;
use TYPO3\CMS\Form\Domain\Model\FormElements\GenericFormElement;
use TYPO3\CMS\Form\Domain\Model\FormElements\Page;
use TYPO3\CMS\Form\Domain\Model\FormElements\Section;
use TYPO3\CMS\Form\Domain\Model\Renderable\RenderableInterface;
use TYPO3\CMS\Form\Domain\Runtime\FormRuntime;
use TYPO3\CMS\Form\Event\BeforeRenderableIsValidatedEvent;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Test case.
 */
class RequireUploadRightsEventListenerTest extends FunctionalTestCase
{
    private FormRuntime $formRuntimeMock;

    private RequireUploadRightsEventListener $subject;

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

        $this->formRuntimeMock = self::createStub(FormRuntime::class);

        $this->subject = new RequireUploadRightsEventListener(new FileUploadValueService());
    }

    public function tearDown(): void
    {
        unset(
            $this->subject,
            $this->formRuntimeMock,
        );

        parent::tearDown();
    }

    #[Test]
    public function invokeWithoutFileUploadWillReturnOriginalElementValue(): void
    {
        self::assertSame(
            'Test',
            $this->dispatchEvent(
                $this->formRuntimeMock,
                self::createStub(Page::class),
                'Test',
            ),
        );
    }

    #[Test]
    public function invokeWithNullValueWillReturnNull(): void
    {
        self::assertNull(
            $this->dispatchEvent(
                $this->formRuntimeMock,
                self::createStub(FileUpload::class),
                null,
            ),
        );
    }

    #[Test]
    public function invokeWithUploadedFileErrorWillReturnNull(): void
    {
        /** @var UploadedFile&MockObject $uploadedFile */
        $uploadedFile = $this->createMock(UploadedFile::class);
        $uploadedFile
            ->expects($this->atLeastOnce())
            ->method('getError')
            ->willReturn(1);

        self::assertNull(
            $this->dispatchEvent(
                $this->formRuntimeMock,
                self::createStub(FileUpload::class),
                $uploadedFile,
            ),
        );
    }

    /**
     * @return array<string, array{0: array<mixed>}>
     */
    public static function invalidResourcePointerDataProvider(): array
    {
        return [
            'empty array' => [[]],
            'invalid array structure' => [['eat' => 'apple']],
            'empty submitted file' => [['submittedFile' => []]],
            'empty resource pointer' => [['submittedFile' => ['resourcePointer' => '']]],
        ];
    }

    #[Test]
    #[DataProvider('invalidResourcePointerDataProvider')]
    public function invokeWithEmptyResourcePointerWillReturnNull(mixed $invalidResourcePointer): void
    {
        self::assertNull(
            $this->dispatchEvent(
                $this->formRuntimeMock,
                self::createStub(FileUpload::class),
                $invalidResourcePointer,
            ),
        );
    }

    #[Test]
    public function invokeWithResourcePointerWillReturnOriginalValueWithoutRightsCheck(): void
    {
        $elementValue = [
            'submittedFile' => [
                'resourcePointer' => 'file:123',
            ],
        ];

        $fileUploadMock = $this->createMock(FileUpload::class);
        $fileUploadMock
            ->expects($this->never())
            ->method('getParentRenderable');

        self::assertSame(
            $elementValue,
            $this->dispatchEvent(
                $this->formRuntimeMock,
                $fileUploadMock,
                $elementValue,
                [
                    'CheckboxIdentifier' => '',
                ],
            ),
        );
    }

    #[Test]
    public function invokeWithNoChildElementsReturnsOriginalEmptyValue(): void
    {
        /** @var Page&MockObject $pageMock */
        $pageMock = $this->createMock(Page::class);
        $pageMock
            ->expects($this->atLeastOnce())
            ->method('getElementsRecursively')
            ->willReturn([]);

        $fileUploadMock = $this->createMock(FileUpload::class);
        $fileUploadMock
            ->expects($this->atLeastOnce())
            ->method('getParentRenderable')
            ->willReturn($pageMock);

        $uploadedFileMock = $this->createMock(UploadedFile::class);
        $uploadedFileMock
            ->expects($this->atLeastOnce())
            ->method('getError')
            ->willReturn(0);

        self::assertSame(
            $uploadedFileMock,
            $this->dispatchEvent(
                $this->formRuntimeMock,
                $fileUploadMock,
                $uploadedFileMock,
            ),
        );
    }

    #[Test]
    public function invokeWithNoCheckboxElementReturnsOriginalEmptyValue(): void
    {
        /** @var GenericFormElement&MockObject $genericFormElementMock */
        $genericFormElementMock = $this->createMock(GenericFormElement::class);
        $genericFormElementMock
            ->expects($this->atLeastOnce())
            ->method('getType')
            ->willReturn('Text');

        /** @var Page&MockObject $pageMock */
        $pageMock = $this->createMock(Page::class);
        $pageMock
            ->expects($this->atLeastOnce())
            ->method('getElementsRecursively')
            ->willReturn([
                $genericFormElementMock,
            ]);

        $fileUploadMock = $this->createMock(FileUpload::class);
        $fileUploadMock
            ->expects($this->atLeastOnce())
            ->method('getParentRenderable')
            ->willReturn($pageMock);

        $uploadedFileMock = $this->createMock(UploadedFile::class);
        $uploadedFileMock
            ->expects($this->atLeastOnce())
            ->method('getError')
            ->willReturn(0);

        self::assertSame(
            $uploadedFileMock,
            $this->dispatchEvent(
                $this->formRuntimeMock,
                $fileUploadMock,
                $uploadedFileMock,
            ),
        );
    }

    #[Test]
    public function invokeWithEmptyCheckboxPropertiesReturnsOriginalEmptyValue(): void
    {
        /** @var GenericFormElement&MockObject $checkboxFormElementMock */
        $checkboxFormElementMock = $this->createMock(GenericFormElement::class);
        $checkboxFormElementMock
            ->expects($this->atLeastOnce())
            ->method('getType')
            ->willReturn('Checkbox');
        $checkboxFormElementMock
            ->expects($this->atLeastOnce())
            ->method('getProperties')
            ->willReturn([]);

        /** @var Page&MockObject $pageMock */
        $pageMock = $this->createMock(Page::class);
        $pageMock
            ->expects($this->atLeastOnce())
            ->method('getElementsRecursively')
            ->willReturn([
                $checkboxFormElementMock,
            ]);

        $fileUploadMock = $this->createMock(FileUpload::class);
        $fileUploadMock
            ->expects($this->atLeastOnce())
            ->method('getParentRenderable')
            ->willReturn($pageMock);

        $uploadedFileMock = $this->createMock(UploadedFile::class);
        $uploadedFileMock
            ->expects($this->atLeastOnce())
            ->method('getError')
            ->willReturn(0);

        self::assertSame(
            $uploadedFileMock,
            $this->dispatchEvent(
                $this->formRuntimeMock,
                $fileUploadMock,
                $uploadedFileMock,
            ),
        );
    }

    #[Test]
    public function invokeWithEmptyUploadIdentifierReturnsOriginalEmptyValue(): void
    {
        /** @var GenericFormElement&MockObject $checkboxFormElementMock */
        $checkboxFormElementMock = $this->createMock(GenericFormElement::class);
        $checkboxFormElementMock
            ->expects($this->atLeastOnce())
            ->method('getType')
            ->willReturn('Checkbox');
        $checkboxFormElementMock
            ->expects($this->atLeastOnce())
            ->method('getProperties')
            ->willReturn([
                'checkboxType' => 'uploadRights',
            ]);

        /** @var Page&MockObject $pageMock */
        $pageMock = $this->createMock(Page::class);
        $pageMock
            ->expects($this->atLeastOnce())
            ->method('getElementsRecursively')
            ->willReturn([
                $checkboxFormElementMock,
            ]);

        $fileUploadMock = $this->createMock(FileUpload::class);
        $fileUploadMock
            ->expects($this->atLeastOnce())
            ->method('getParentRenderable')
            ->willReturn($pageMock);

        $uploadedFileMock = $this->createMock(UploadedFile::class);
        $uploadedFileMock
            ->expects($this->atLeastOnce())
            ->method('getError')
            ->willReturn(0);

        self::assertSame(
            $uploadedFileMock,
            $this->dispatchEvent(
                $this->formRuntimeMock,
                $fileUploadMock,
                $uploadedFileMock,
            ),
        );
    }

    #[Test]
    public function invokeWithDifferentIdentifiersReturnsOriginalEmptyValue(): void
    {
        /** @var GenericFormElement&MockObject $checkboxFormElementMock */
        $checkboxFormElementMock = $this->createMock(GenericFormElement::class);
        $checkboxFormElementMock
            ->expects($this->atLeastOnce())
            ->method('getType')
            ->willReturn('Checkbox');
        $checkboxFormElementMock
            ->expects($this->atLeastOnce())
            ->method('getProperties')
            ->willReturn([
                'checkboxType' => 'uploadRights',
                'referenceUploadIdentifier' => 'Different Identifier',
            ]);

        /** @var Page&MockObject $pageMock */
        $pageMock = $this->createMock(Page::class);
        $pageMock
            ->expects($this->atLeastOnce())
            ->method('getElementsRecursively')
            ->willReturn([
                $checkboxFormElementMock,
            ]);

        $fileUploadMock = $this->createMock(FileUpload::class);
        $fileUploadMock
            ->expects($this->atLeastOnce())
            ->method('getParentRenderable')
            ->willReturn($pageMock);
        $fileUploadMock
            ->expects($this->atLeastOnce())
            ->method('getIdentifier')
            ->willReturn('Other Identifier');

        $uploadedFileMock = $this->createMock(UploadedFile::class);
        $uploadedFileMock
            ->expects($this->atLeastOnce())
            ->method('getError')
            ->willReturn(0);

        self::assertSame(
            $uploadedFileMock,
            $this->dispatchEvent(
                $this->formRuntimeMock,
                $fileUploadMock,
                $uploadedFileMock,
            ),
        );
    }

    #[Test]
    public function invokeWithMissingCheckboxRequestWillAddNotEmptyValidator(): void
    {
        /** @var GenericFormElement&MockObject $checkboxFormElementMock */
        $checkboxFormElementMock = $this->createMock(GenericFormElement::class);
        $checkboxFormElementMock
            ->expects($this->atLeastOnce())
            ->method('getType')
            ->willReturn('Checkbox');
        $checkboxFormElementMock
            ->expects($this->atLeastOnce())
            ->method('getProperties')
            ->willReturn([
                'checkboxType' => 'uploadRights',
                'referenceUploadIdentifier' => 'CorrectIdentifier',
            ]);
        $checkboxFormElementMock
            ->expects($this->atLeastOnce())
            ->method('isEnabled')
            ->willReturn(true);
        $checkboxFormElementMock
            ->expects($this->atLeastOnce())
            ->method('getIdentifier')
            ->willReturn('CheckboxIdentifier');
        $checkboxFormElementMock
            ->expects($this->once())
            ->method('addValidator')
            ->with(
                self::isInstanceOf(NotEmptyValidator::class),
            );

        /** @var Page&MockObject $pageMock */
        $pageMock = $this->createMock(Page::class);
        $pageMock
            ->expects($this->atLeastOnce())
            ->method('getElementsRecursively')
            ->willReturn([
                $checkboxFormElementMock,
            ]);

        $fileUploadMock = $this->createMock(FileUpload::class);
        $fileUploadMock
            ->expects($this->atLeastOnce())
            ->method('getParentRenderable')
            ->willReturn($pageMock);
        $fileUploadMock
            ->expects($this->atLeastOnce())
            ->method('getIdentifier')
            ->willReturn('CorrectIdentifier');

        $uploadedFileMock = $this->createMock(UploadedFile::class);
        $uploadedFileMock
            ->expects($this->atLeastOnce())
            ->method('getError')
            ->willReturn(0);

        self::assertNull(
            $this->dispatchEvent(
                $this->formRuntimeMock,
                $fileUploadMock,
                $uploadedFileMock,
            ),
        );
    }

    #[Test]
    public function invokeWithActivatedCheckboxReturnsOriginalEmptyValue(): void
    {
        /** @var GenericFormElement&MockObject $checkboxFormElementMock */
        $checkboxFormElementMock = $this->createMock(GenericFormElement::class);
        $checkboxFormElementMock
            ->expects($this->atLeastOnce())
            ->method('getType')
            ->willReturn('Checkbox');
        $checkboxFormElementMock
            ->expects($this->atLeastOnce())
            ->method('getProperties')
            ->willReturn([
                'checkboxType' => 'uploadRights',
                'referenceUploadIdentifier' => 'FileUploadIdentifier',
            ]);
        $checkboxFormElementMock
            ->expects($this->atLeastOnce())
            ->method('isEnabled')
            ->willReturn(true);
        $checkboxFormElementMock
            ->expects($this->atLeastOnce())
            ->method('getIdentifier')
            ->willReturn('CheckboxIdentifier');

        /** @var Page&MockObject $pageMock */
        $pageMock = $this->createMock(Page::class);
        $pageMock
            ->expects($this->atLeastOnce())
            ->method('getElementsRecursively')
            ->willReturn([
                $checkboxFormElementMock,
            ]);

        $fileUploadMock = $this->createMock(FileUpload::class);
        $fileUploadMock
            ->expects($this->atLeastOnce())
            ->method('getParentRenderable')
            ->willReturn($pageMock);
        $fileUploadMock
            ->expects($this->atLeastOnce())
            ->method('getIdentifier')
            ->willReturn('FileUploadIdentifier');

        $uploadedFileMock = $this->createMock(UploadedFile::class);
        $uploadedFileMock
            ->expects($this->atLeastOnce())
            ->method('getError')
            ->willReturn(0);

        self::assertSame(
            $uploadedFileMock,
            $this->dispatchEvent(
                $this->formRuntimeMock,
                $fileUploadMock,
                $uploadedFileMock,
                [
                    'CheckboxIdentifier' => '1',
                ],
            ),
        );
    }

    #[Test]
    public function invokeWithDeactivatedCheckboxWillAddNotEmptyValidator(): void
    {
        /** @var GenericFormElement&MockObject $checkboxFormElementMock */
        $checkboxFormElementMock = $this->createMock(GenericFormElement::class);
        $checkboxFormElementMock
            ->expects($this->atLeastOnce())
            ->method('getType')
            ->willReturn('Checkbox');
        $checkboxFormElementMock
            ->expects($this->atLeastOnce())
            ->method('getProperties')
            ->willReturn([
                'checkboxType' => 'uploadRights',
                'referenceUploadIdentifier' => 'FileUploadIdentifier',
            ]);
        $checkboxFormElementMock
            ->expects($this->atLeastOnce())
            ->method('isEnabled')
            ->willReturn(true);
        $checkboxFormElementMock
            ->expects($this->atLeastOnce())
            ->method('getIdentifier')
            ->willReturn('CheckboxIdentifier');
        $checkboxFormElementMock
            ->expects($this->atLeastOnce())
            ->method('addValidator')
            ->with(
                self::isInstanceOf(NotEmptyValidator::class),
            );

        /** @var Page&MockObject $pageMock */
        $pageMock = $this->createMock(Page::class);
        $pageMock
            ->expects($this->atLeastOnce())
            ->method('getElementsRecursively')
            ->willReturn([
                $checkboxFormElementMock,
            ]);

        $fileUploadMock = $this->createMock(FileUpload::class);
        $fileUploadMock
            ->expects($this->atLeastOnce())
            ->method('getParentRenderable')
            ->willReturn($pageMock);
        $fileUploadMock
            ->expects($this->atLeastOnce())
            ->method('getIdentifier')
            ->willReturn('FileUploadIdentifier');

        $uploadedFileMock = $this->createMock(UploadedFile::class);
        $uploadedFileMock
            ->expects($this->atLeastOnce())
            ->method('getError')
            ->willReturn(0);

        self::assertNull(
            $this->dispatchEvent(
                $this->formRuntimeMock,
                $fileUploadMock,
                $uploadedFileMock,
                [
                    'CheckboxIdentifier' => '',
                ],
            ),
        );
    }

    #[Test]
    public function invokeWithSubmittedFilesOfTypo3V14WillReturnOriginalValueWithoutRightsCheck(): void
    {
        // TYPO3 14 re-submit after a validation error of another element: no new upload, only accepted files
        $elementValue = [
            '__submittedFiles' => [
                0 => ['submittedFile' => ['resourcePointer' => 'file:123']],
            ],
        ];

        $fileUploadMock = $this->createMock(FileUpload::class);
        $fileUploadMock
            ->expects($this->never())
            ->method('getParentRenderable');

        self::assertSame(
            $elementValue,
            $this->dispatchEvent($this->formRuntimeMock, $fileUploadMock, $elementValue, ['CheckboxIdentifier' => '']),
        );
    }

    #[Test]
    public function invokeWithEmptySubmittedFilesOfTypo3V14WillReturnNull(): void
    {
        self::assertNull(
            $this->dispatchEvent(
                $this->formRuntimeMock,
                self::createStub(FileUpload::class),
                ['__submittedFiles' => [0 => ['submittedFile' => ['resourcePointer' => '']]]],
            ),
        );
    }

    #[Test]
    public function invokeWithMultipleUploadAndActivatedCheckboxWillReturnOriginalValue(): void
    {
        $elementValue = [
            0 => $this->createUploadedFileStub(UPLOAD_ERR_OK),
            1 => $this->createUploadedFileStub(UPLOAD_ERR_OK),
        ];

        self::assertSame(
            $elementValue,
            $this->dispatchEvent(
                $this->formRuntimeMock,
                $this->createFileUploadWithRightsCheckbox(false),
                $elementValue,
                ['CheckboxIdentifier' => '1'],
            ),
        );
    }

    #[Test]
    public function invokeWithMultipleUploadAndDeactivatedCheckboxWillRemoveAllFiles(): void
    {
        self::assertNull(
            $this->dispatchEvent(
                $this->formRuntimeMock,
                $this->createFileUploadWithRightsCheckbox(true),
                [
                    0 => $this->createUploadedFileStub(UPLOAD_ERR_OK),
                    1 => $this->createUploadedFileStub(UPLOAD_ERR_OK),
                ],
                ['CheckboxIdentifier' => ''],
            ),
        );
    }

    #[Test]
    public function invokeWithMultipleUploadAndDeactivatedCheckboxWillKeepAcceptedFiles(): void
    {
        $submittedFiles = [
            0 => ['submittedFile' => ['resourcePointer' => 'file:123']],
        ];

        self::assertSame(
            ['__submittedFiles' => $submittedFiles],
            $this->dispatchEvent(
                $this->formRuntimeMock,
                $this->createFileUploadWithRightsCheckbox(true),
                [
                    '__submittedFiles' => $submittedFiles,
                    0 => $this->createUploadedFileStub(UPLOAD_ERR_OK),
                ],
                ['CheckboxIdentifier' => ''],
            ),
        );
    }

    #[Test]
    public function invokeWithMultipleUploadOfFailedFilesOnlyWillReturnNull(): void
    {
        $fileUploadMock = $this->createMock(FileUpload::class);
        $fileUploadMock
            ->expects($this->never())
            ->method('getParentRenderable');

        self::assertNull(
            $this->dispatchEvent(
                $this->formRuntimeMock,
                $fileUploadMock,
                [0 => $this->createUploadedFileStub(UPLOAD_ERR_NO_FILE)],
                ['CheckboxIdentifier' => ''],
            ),
        );
    }

    #[Test]
    public function invokeWithActivatedCheckboxOfDottedIdentifierWillReturnOriginalValue(): void
    {
        $uploadedFile = $this->createUploadedFileStub(UPLOAD_ERR_OK);

        self::assertSame(
            $uploadedFile,
            $this->dispatchEvent(
                $this->formRuntimeMock,
                $this->createFileUploadWithRightsCheckbox(false, 'rights.image'),
                $uploadedFile,
                ['rights' => ['image' => '1']],
            ),
        );
    }

    #[Test]
    public function invokeWithDeactivatedCheckboxOfDottedIdentifierWillAddNotEmptyValidator(): void
    {
        self::assertNull(
            $this->dispatchEvent(
                $this->formRuntimeMock,
                $this->createFileUploadWithRightsCheckbox(true, 'rights.image'),
                $this->createUploadedFileStub(UPLOAD_ERR_OK),
                ['rights' => ['image' => '']],
            ),
        );
    }

    #[Test]
    public function invokeWithDisabledCheckboxWillReturnOriginalValueWithoutRightsCheck(): void
    {
        $uploadedFile = $this->createUploadedFileStub(UPLOAD_ERR_OK);

        self::assertSame(
            $uploadedFile,
            $this->dispatchEvent(
                $this->formRuntimeMock,
                $this->createFileUploadWithRightsCheckbox(false, 'CheckboxIdentifier', false),
                $uploadedFile,
            ),
        );
    }

    #[Test]
    public function invokeWithCheckboxInDisabledSectionWillReturnOriginalValueWithoutRightsCheck(): void
    {
        $uploadedFile = $this->createUploadedFileStub(UPLOAD_ERR_OK);

        self::assertSame(
            $uploadedFile,
            $this->dispatchEvent(
                $this->formRuntimeMock,
                $this->createFileUploadWithRightsCheckbox(false, 'CheckboxIdentifier', true, false),
                $uploadedFile,
            ),
        );
    }

    #[Test]
    public function invokeWithMultipleUploadAndActivatedCheckboxWillRemoveFailedFiles(): void
    {
        $successfulUpload = $this->createUploadedFileStub(UPLOAD_ERR_OK);
        $submittedFiles = [
            0 => ['submittedFile' => ['resourcePointer' => 'file:23']],
        ];

        self::assertSame(
            [
                0 => $successfulUpload,
                '__submittedFiles' => $submittedFiles,
            ],
            $this->dispatchEvent(
                $this->formRuntimeMock,
                $this->createFileUploadWithRightsCheckbox(false),
                [
                    0 => $successfulUpload,
                    1 => $this->createUploadedFileStub(UPLOAD_ERR_INI_SIZE),
                    '__submittedFiles' => $submittedFiles,
                ],
                ['CheckboxIdentifier' => '1'],
            ),
        );
    }

    #[Test]
    public function invokeWithDisabledAndEnabledCheckboxForSameUploadWillUseEnabledCheckbox(): void
    {
        $disabledCheckboxStub = self::createStub(GenericFormElement::class);
        $disabledCheckboxStub
            ->method('getType')
            ->willReturn('Checkbox');
        $disabledCheckboxStub
            ->method('getProperties')
            ->willReturn([
                'checkboxType' => 'uploadRights',
                'referenceUploadIdentifier' => 'FileUploadIdentifier',
            ]);
        $disabledCheckboxStub
            ->method('isEnabled')
            ->willReturn(false);

        $enabledCheckboxMock = $this->createMock(GenericFormElement::class);
        $enabledCheckboxMock
            ->method('getType')
            ->willReturn('Checkbox');
        $enabledCheckboxMock
            ->method('getProperties')
            ->willReturn([
                'checkboxType' => 'uploadRights',
                'referenceUploadIdentifier' => 'FileUploadIdentifier',
            ]);
        $enabledCheckboxMock
            ->method('isEnabled')
            ->willReturn(true);
        $enabledCheckboxMock
            ->method('getIdentifier')
            ->willReturn('EnabledCheckboxIdentifier');
        $enabledCheckboxMock
            ->expects($this->once())
            ->method('addValidator')
            ->with(self::isInstanceOf(NotEmptyValidator::class));

        $pageStub = self::createStub(Page::class);
        $pageStub
            ->method('getElementsRecursively')
            ->willReturn([$disabledCheckboxStub, $enabledCheckboxMock]);

        $fileUploadStub = self::createStub(FileUpload::class);
        $fileUploadStub
            ->method('getParentRenderable')
            ->willReturn($pageStub);
        $fileUploadStub
            ->method('getIdentifier')
            ->willReturn('FileUploadIdentifier');

        self::assertNull(
            $this->dispatchEvent(
                $this->formRuntimeMock,
                $fileUploadStub,
                $this->createUploadedFileStub(UPLOAD_ERR_OK),
                ['EnabledCheckboxIdentifier' => ''],
            ),
        );
    }

    #[Test]
    public function invokeWithOtherUploadedFileImplementationAndDeactivatedCheckboxWillReturnNull(): void
    {
        $uploadedFile = self::createStub(UploadedFileInterface::class);
        $uploadedFile
            ->method('getError')
            ->willReturn(UPLOAD_ERR_OK);

        self::assertNull(
            $this->dispatchEvent(
                $this->formRuntimeMock,
                $this->createFileUploadWithRightsCheckbox(true),
                $uploadedFile,
                ['CheckboxIdentifier' => ''],
            ),
        );
    }

    #[Test]
    public function invokeWithAcceptedFilesAndFailedNewUploadWillRemoveFailedUpload(): void
    {
        $submittedFiles = [
            0 => ['submittedFile' => ['resourcePointer' => 'file:23']],
        ];

        self::assertSame(
            ['__submittedFiles' => $submittedFiles],
            $this->dispatchEvent(
                $this->formRuntimeMock,
                $this->createFileUploadWithRightsCheckbox(false),
                [
                    0 => $this->createUploadedFileStub(UPLOAD_ERR_PARTIAL),
                    '__submittedFiles' => $submittedFiles,
                ],
            ),
        );
    }

    #[Test]
    public function invokeWithActivatedCheckboxOfCustomValueWillReturnOriginalValue(): void
    {
        $uploadedFile = $this->createUploadedFileStub(UPLOAD_ERR_OK);

        self::assertSame(
            $uploadedFile,
            $this->dispatchEvent(
                $this->formRuntimeMock,
                $this->createFileUploadWithRightsCheckbox(false, 'CheckboxIdentifier', true, true, 'yes'),
                $uploadedFile,
                ['CheckboxIdentifier' => 'yes'],
            ),
        );
    }

    #[Test]
    public function invokeWithOtherValueThanCustomCheckboxValueWillAddNotEmptyValidator(): void
    {
        self::assertNull(
            $this->dispatchEvent(
                $this->formRuntimeMock,
                $this->createFileUploadWithRightsCheckbox(true, 'CheckboxIdentifier', true, true, 'yes'),
                $this->createUploadedFileStub(UPLOAD_ERR_OK),
                ['CheckboxIdentifier' => '1'],
            ),
        );
    }

    private function createUploadedFileStub(int $error): UploadedFile
    {
        $uploadedFile = self::createStub(UploadedFile::class);
        $uploadedFile
            ->method('getError')
            ->willReturn($error);

        return $uploadedFile;
    }

    /**
     * Creates a FileUpload element on a page with a related upload rights checkbox (default identifier "CheckboxIdentifier")
     */
    private function createFileUploadWithRightsCheckbox(
        bool $expectNotEmptyValidator,
        string $checkboxIdentifier = 'CheckboxIdentifier',
        bool $checkboxEnabled = true,
        bool $checkboxParentEnabled = true,
        ?string $checkboxValue = null,
    ): FileUpload {
        $checkboxProperties = [
            'checkboxType' => 'uploadRights',
            'referenceUploadIdentifier' => 'FileUploadIdentifier',
        ];
        if ($checkboxValue !== null) {
            $checkboxProperties['value'] = $checkboxValue;
        }

        $checkboxParentStub = self::createStub(Section::class);
        $checkboxParentStub
            ->method('isEnabled')
            ->willReturn($checkboxParentEnabled);

        $checkboxFormElementMock = $this->createMock(GenericFormElement::class);
        $checkboxFormElementMock
            ->method('getType')
            ->willReturn('Checkbox');
        $checkboxFormElementMock
            ->method('getProperties')
            ->willReturn($checkboxProperties);
        $checkboxFormElementMock
            ->method('getIdentifier')
            ->willReturn($checkboxIdentifier);
        $checkboxFormElementMock
            ->method('isEnabled')
            ->willReturn($checkboxEnabled);
        $checkboxFormElementMock
            ->method('getParentRenderable')
            ->willReturn($checkboxParentStub);
        $checkboxFormElementMock
            ->expects($expectNotEmptyValidator ? $this->once() : $this->never())
            ->method('addValidator')
            ->with(self::isInstanceOf(NotEmptyValidator::class));

        $pageStub = self::createStub(Page::class);
        $pageStub
            ->method('getElementsRecursively')
            ->willReturn([$checkboxFormElementMock]);

        $fileUploadStub = self::createStub(FileUpload::class);
        $fileUploadStub
            ->method('getParentRenderable')
            ->willReturn($pageStub);
        $fileUploadStub
            ->method('getIdentifier')
            ->willReturn('FileUploadIdentifier');

        return $fileUploadStub;
    }

    /**
     * Dispatches the event the way FormRuntime::mapAndValidatePage() does and returns the (modified) element value.
     *
     * @param array<string, mixed> $requestArguments
     */
    private function dispatchEvent(
        FormRuntime $formRuntime,
        RenderableInterface $renderable,
        mixed $elementValue,
        array $requestArguments = [],
    ): mixed {
        $request = self::createStub(RequestInterface::class);
        $request
            ->method('getArguments')
            ->willReturn($requestArguments);

        $event = new BeforeRenderableIsValidatedEvent($elementValue, $formRuntime, $renderable, $request);
        ($this->subject)($event);

        return $event->value;
    }
}
