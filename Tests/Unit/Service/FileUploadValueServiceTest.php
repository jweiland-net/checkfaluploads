<?php

declare(strict_types=1);

/*
 * This file is part of the package jweiland/checkfaluploads.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace JWeiland\Checkfaluploads\Tests\Unit\Service;

use JWeiland\Checkfaluploads\Service\FileUploadValueService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\UploadedFileInterface;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * Test case.
 */
class FileUploadValueServiceTest extends UnitTestCase
{
    private FileUploadValueService $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = new FileUploadValueService();
    }

    #[Test]
    public function isSuccessfulUploadReturnsTrueWithoutUploadError(): void
    {
        self::assertTrue($this->subject->isSuccessfulUpload($this->createUploadedFile(UPLOAD_ERR_OK)));
    }

    #[Test]
    public function isSuccessfulUploadReturnsFalseOnUploadError(): void
    {
        self::assertFalse($this->subject->isSuccessfulUpload($this->createUploadedFile(UPLOAD_ERR_INI_SIZE)));
    }

    #[Test]
    public function containsNewUploadReturnsTrueForSuccessfulUpload(): void
    {
        self::assertTrue(
            $this->subject->containsNewUpload([
                0 => $this->createUploadedFile(UPLOAD_ERR_INI_SIZE),
                1 => $this->createUploadedFile(UPLOAD_ERR_OK),
            ]),
        );
    }

    #[Test]
    public function containsNewUploadReturnsFalseForFailedUploadsOnly(): void
    {
        self::assertFalse(
            $this->subject->containsNewUpload([
                0 => $this->createUploadedFile(UPLOAD_ERR_PARTIAL),
                '__submittedFiles' => $this->createSubmittedFiles(),
            ]),
        );
    }

    #[Test]
    public function containsNewUploadReturnsFalseForEmptyValue(): void
    {
        self::assertFalse($this->subject->containsNewUpload([]));
    }

    #[Test]
    public function removeNewUploadsRemovesSuccessfulAndFailedUploads(): void
    {
        self::assertSame(
            ['__submittedFiles' => $this->createSubmittedFiles()],
            $this->subject->removeNewUploads([
                0 => $this->createUploadedFile(UPLOAD_ERR_OK),
                1 => $this->createUploadedFile(UPLOAD_ERR_INI_SIZE),
                '__submittedFiles' => $this->createSubmittedFiles(),
            ]),
        );
    }

    #[Test]
    public function removeFailedUploadsKeepsSuccessfulUploadsAndAcceptedFiles(): void
    {
        $successfulUpload = $this->createUploadedFile(UPLOAD_ERR_OK);

        self::assertSame(
            [
                0 => $successfulUpload,
                '__submittedFiles' => $this->createSubmittedFiles(),
            ],
            $this->subject->removeFailedUploads([
                0 => $successfulUpload,
                1 => $this->createUploadedFile(UPLOAD_ERR_INI_SIZE),
                '__submittedFiles' => $this->createSubmittedFiles(),
            ]),
        );
    }

    /**
     * @return array<string, array{0: array<mixed>}>
     */
    public static function acceptedFilesDataProvider(): array
    {
        return [
            'TYPO3 14 shape' => [
                ['__submittedFiles' => [0 => ['submittedFile' => ['resourcePointer' => 'file:23']]]],
            ],
            'TYPO3 14 shape with integer resource pointer' => [
                ['__submittedFiles' => [0 => ['submittedFile' => ['resourcePointer' => 23]]]],
            ],
            'TYPO3 14 shape with one valid of several entries' => [
                ['__submittedFiles' => [0 => 'invalid', 1 => ['submittedFile' => ['resourcePointer' => 'file:23']]]],
            ],
            'legacy shape' => [
                ['submittedFile' => ['resourcePointer' => 'file:23']],
            ],
        ];
    }

    /**
     * @param array<mixed> $elementValue
     */
    #[Test]
    #[DataProvider('acceptedFilesDataProvider')]
    public function hasAcceptedFilesReturnsTrue(array $elementValue): void
    {
        self::assertTrue($this->subject->hasAcceptedFiles($elementValue));
    }

    /**
     * @return array<string, array{0: array<mixed>}>
     */
    public static function noAcceptedFilesDataProvider(): array
    {
        return [
            'empty value' => [
                [],
            ],
            'empty submitted files' => [
                ['__submittedFiles' => []],
            ],
            'submitted files is no array' => [
                ['__submittedFiles' => 'file:23'],
            ],
            'empty resource pointer' => [
                ['__submittedFiles' => [0 => ['submittedFile' => ['resourcePointer' => '']]]],
            ],
            'resource pointer is no scalar' => [
                ['__submittedFiles' => [0 => ['submittedFile' => ['resourcePointer' => ['file:23']]]]],
            ],
            'legacy shape with empty resource pointer' => [
                ['submittedFile' => ['resourcePointer' => '']],
            ],
        ];
    }

    /**
     * @param array<mixed> $elementValue
     */
    #[Test]
    #[DataProvider('noAcceptedFilesDataProvider')]
    public function hasAcceptedFilesReturnsFalse(array $elementValue): void
    {
        self::assertFalse($this->subject->hasAcceptedFiles($elementValue));
    }

    #[Test]
    public function hasAcceptedFilesIgnoresNewUploads(): void
    {
        self::assertFalse(
            $this->subject->hasAcceptedFiles([
                0 => $this->createUploadedFile(UPLOAD_ERR_OK),
            ]),
        );
    }

    private function createUploadedFile(int $error): UploadedFileInterface
    {
        $uploadedFile = self::createStub(UploadedFileInterface::class);
        $uploadedFile
            ->method('getError')
            ->willReturn($error);

        return $uploadedFile;
    }

    /**
     * @return array<int, array<string, array<string, string>>>
     */
    private function createSubmittedFiles(): array
    {
        return [
            0 => ['submittedFile' => ['resourcePointer' => 'file:23']],
        ];
    }
}
