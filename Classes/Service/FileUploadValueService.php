<?php

declare(strict_types=1);

/*
 * This file is part of the package jweiland/checkfaluploads.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace JWeiland\Checkfaluploads\Service;

use Psr\Http\Message\UploadedFileInterface;

/**
 * Inspects and filters the value of an EXT:form FileUpload element.
 *
 * Value shapes of a FileUpload element in TYPO3 14 (see UploadedResourceViewHelper and Extbase RequestBuilder,
 * which merges uploaded files into the request arguments):
 * - null: nothing uploaded
 * - UploadedFileInterface: a new single file upload
 * - ['__submittedFiles' => [['submittedFile' => ['resourcePointer' => '...']], ...]]: no new upload, but files
 *   which were already accepted before (form re-submitted after a validation error of another element, or a
 *   record with an already assigned file)
 * - [0 => UploadedFileInterface, 1 => UploadedFileInterface, '__submittedFiles' => [...]]: new files of a
 *   "multiple" upload, optionally next to already accepted files
 * - ['submittedFile' => ['resourcePointer' => '...']]: legacy shape of an already accepted file
 *
 * Uploads are checked against the PSR-7 UploadedFileInterface, so a decorated upload object is handled like
 * the core UploadedFile.
 */
final readonly class FileUploadValueService
{
    public function isSuccessfulUpload(UploadedFileInterface $uploadedFile): bool
    {
        return $uploadedFile->getError() === UPLOAD_ERR_OK;
    }

    /**
     * @param array<mixed> $elementValue
     */
    public function containsNewUpload(array $elementValue): bool
    {
        foreach ($elementValue as $value) {
            if ($value instanceof UploadedFileInterface && $this->isSuccessfulUpload($value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Removes all new uploads, successful or not. Already accepted files are kept.
     *
     * @param array<mixed> $elementValue
     * @return array<mixed>
     */
    public function removeNewUploads(array $elementValue): array
    {
        return array_filter(
            $elementValue,
            static fn(mixed $value): bool => !$value instanceof UploadedFileInterface,
        );
    }

    /**
     * Removes new uploads which failed to upload. Successful uploads and already accepted files are kept.
     *
     * @param array<mixed> $elementValue
     * @return array<mixed>
     */
    public function removeFailedUploads(array $elementValue): array
    {
        return array_filter(
            $elementValue,
            fn(mixed $value): bool => !$value instanceof UploadedFileInterface || $this->isSuccessfulUpload($value),
        );
    }

    /**
     * @param array<mixed> $elementValue
     */
    public function hasAcceptedFiles(array $elementValue): bool
    {
        // Legacy shape: ['submittedFile' => ['resourcePointer' => '...']]
        if ($this->hasResourcePointer($elementValue)) {
            return true;
        }

        // TYPO3 14 shape: ['__submittedFiles' => [['submittedFile' => ['resourcePointer' => '...']], ...]]
        $submittedFiles = $elementValue['__submittedFiles'] ?? null;
        if (!is_array($submittedFiles)) {
            return false;
        }

        foreach ($submittedFiles as $submittedFile) {
            if (is_array($submittedFile) && $this->hasResourcePointer($submittedFile)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<mixed> $value
     */
    private function hasResourcePointer(array $value): bool
    {
        $submittedFile = $value['submittedFile'] ?? null;
        $resourcePointer = is_array($submittedFile) ? ($submittedFile['resourcePointer'] ?? '') : '';

        return is_scalar($resourcePointer) && (string)$resourcePointer !== '';
    }
}
