<?php

declare(strict_types=1);

/*
 * This file is part of the package jweiland/checkfaluploads.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace JWeiland\Checkfaluploads\EventListener\Form;

use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Http\UploadedFile;
use TYPO3\CMS\Core\Utility\ArrayUtility;
use TYPO3\CMS\Core\Utility\Exception\MissingArrayPathException;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Validation\Validator\NotEmptyValidator;
use TYPO3\CMS\Form\Domain\Model\FormElements\FileUpload;
use TYPO3\CMS\Form\Domain\Model\FormElements\FormElementInterface;
use TYPO3\CMS\Form\Domain\Model\FormElements\Page;
use TYPO3\CMS\Form\Domain\Model\Renderable\RenderableInterface;
use TYPO3\CMS\Form\Event\BeforeRenderableIsValidatedEvent;

/**
 * Add a dynamic validator to EXT:form: only accept an uploaded file, if the related upload rights checkbox is set.
 *
 * Replaces the former "afterSubmit" hook, which was removed with TYPO3 14 (#107568).
 */
final readonly class RequireUploadRightsEventListener
{
    #[AsEventListener(
        identifier: 'checkfaluploads/form/require-upload-rights',
    )]
    public function __invoke(BeforeRenderableIsValidatedEvent $event): void
    {
        // The event is also dispatched once per page with value NULL. Only FileUpload elements are relevant.
        if (!$event->renderable instanceof FileUpload) {
            return;
        }

        $elementValue = $event->value;
        if ($elementValue !== null && !is_array($elementValue) && !$elementValue instanceof UploadedFile) {
            return;
        }

        $event->value = $this->updateElementValueOnError(
            $elementValue,
            $event->renderable,
            $event->request->getArguments(),
        );
    }

    /**
     * Only a new upload (UploadedFile) requires the user-rights checkbox.
     *
     * Value shapes of a FileUpload element in TYPO3 14 (see UploadedResourceViewHelper and
     * Extbase RequestBuilder, which merges uploaded files into the request arguments):
     * - null: nothing uploaded
     * - UploadedFile: a new single file upload
     * - ['__submittedFiles' => [['submittedFile' => ['resourcePointer' => '...']], ...]]: no new upload, but files
     *   which were already accepted before (form re-submitted after a validation error of another element, or a
     *   record with an already assigned file)
     * - [0 => UploadedFile, 1 => UploadedFile, '__submittedFiles' => [...]]: new files of a "multiple" upload,
     *   optionally next to already accepted files
     * - ['submittedFile' => ['resourcePointer' => '...']]: legacy shape of an already accepted file
     *
     * Already accepted files never require a new confirmation. If new files are not confirmed, only the new
     * files are removed from the value, already accepted files are kept.
     *
     * @param array<mixed>|UploadedFile|null $elementValue
     * @param array<string, mixed> $requestArguments
     * @return array<mixed>|UploadedFile|null
     */
    private function updateElementValueOnError(
        array|UploadedFile|null $elementValue,
        FileUpload $fileUpload,
        array $requestArguments,
    ): array|UploadedFile|null {
        // Early return, if no file was uploaded or the single upload has failed
        if ($elementValue === null || ($elementValue instanceof UploadedFile && !$this->isSuccessfulUpload($elementValue))) {
            return null;
        }

        // Early return, if no new file was uploaded. Keep already accepted files, drop everything else
        if (is_array($elementValue) && !$this->containsNewUpload($elementValue)) {
            return $this->hasAcceptedFiles($elementValue) ? $elementValue : null;
        }

        // Confirmed: keep the value, but drop files of a "multiple" upload which failed to upload
        if ($this->isUploadConfirmed($fileUpload, $requestArguments)) {
            return is_array($elementValue) ? $this->removeFailedUploads($elementValue) : $elementValue;
        }

        // Checkbox isn't activated: Remove the new uploaded files from request, keep already accepted files
        if (is_array($elementValue)) {
            $acceptedFiles = $this->removeNewUploads($elementValue);

            return $this->hasAcceptedFiles($acceptedFiles) ? $acceptedFiles : null;
        }

        return null;
    }

    /**
     * Returns false and adds a NotEmpty validator to the related checkbox, if the checkbox is not activated.
     * A checkbox which is missing in the request is not activated: Fluid always renders a hidden field for it,
     * so only a crafted request can leave it out.
     *
     * @param array<string, mixed> $requestArguments
     */
    private function isUploadConfirmed(FileUpload $fileUpload, array $requestArguments): bool
    {
        // There is no checkbox configured for user-rights
        $relatedCheckboxForFileUpload = $this->getRelatedCheckboxElementForFileUpload($fileUpload);
        if (!$relatedCheckboxForFileUpload instanceof FormElementInterface) {
            return true;
        }

        if ($this->isCheckboxElementActivated($relatedCheckboxForFileUpload->getIdentifier(), $requestArguments)) {
            return true;
        }

        // Checkbox isn't activated: Add NotEmpty validator to inform the user
        $relatedCheckboxForFileUpload->addValidator(
            $this->getNotEmptyValidator(),
        );

        return false;
    }

    private function getRelatedCheckboxElementForFileUpload(FileUpload $fileUpload): ?FormElementInterface
    {
        $page = $this->getPageElement($fileUpload);
        if (!$page instanceof Page) {
            return null;
        }

        $possibleCheckboxElements = $this->getCheckboxElementsByProperty('checkboxType', 'uploadRights', $page);

        foreach ($possibleCheckboxElements as $possibleCheckboxElement) {
            $elementProperties = $possibleCheckboxElement->getProperties();
            if (!array_key_exists('referenceUploadIdentifier', $elementProperties)) {
                continue;
            }

            if ($elementProperties['referenceUploadIdentifier'] === $fileUpload->getIdentifier()) {
                // A disabled checkbox is neither rendered nor submitted, so it cannot be confirmed
                return $this->isRenderableEnabled($possibleCheckboxElement) ? $possibleCheckboxElement : null;
            }
        }

        return null;
    }

    /**
     * We need access to all elements of current view to access the related checkbox element of our FileUpload
     * element. This is only possible on Page element as there is the property "renderables" which can access
     * all available elements.
     */
    private function getPageElement(RenderableInterface $element): ?Page
    {
        $parentElement = $element->getParentRenderable();
        if ($parentElement instanceof Page || $parentElement === null) {
            return $parentElement;
        }

        return $this->getPageElement($parentElement);
    }

    private function isSuccessfulUpload(UploadedFile $uploadedFile): bool
    {
        return $uploadedFile->getError() === UPLOAD_ERR_OK;
    }

    /**
     * @param array<mixed> $elementValue
     */
    private function containsNewUpload(array $elementValue): bool
    {
        foreach ($elementValue as $value) {
            if ($value instanceof UploadedFile && $this->isSuccessfulUpload($value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<mixed> $elementValue
     * @return array<mixed>
     */
    private function removeNewUploads(array $elementValue): array
    {
        return array_filter(
            $elementValue,
            static fn(mixed $value): bool => !$value instanceof UploadedFile,
        );
    }

    /**
     * @param array<mixed> $elementValue
     * @return array<mixed>
     */
    private function removeFailedUploads(array $elementValue): array
    {
        return array_filter(
            $elementValue,
            fn(mixed $value): bool => !$value instanceof UploadedFile || $this->isSuccessfulUpload($value),
        );
    }

    /**
     * Same check as FormRuntime::isRenderableEnabled(): an element is only rendered and submitted, if the
     * element itself and all its parents (e.g. a Fieldset, GridRow or Section) are enabled.
     */
    private function isRenderableEnabled(RenderableInterface $renderable): bool
    {
        if (!$renderable->isEnabled()) {
            return false;
        }

        while (($renderable = $renderable->getParentRenderable()) instanceof RenderableInterface) {
            if (!$renderable->isEnabled()) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<mixed> $elementValue
     */
    private function hasAcceptedFiles(array $elementValue): bool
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

    /**
     * @param array<string, mixed> $requestArguments
     */
    private function isCheckboxElementActivated(string $identifier, array $requestArguments): bool
    {
        return $this->getArgument($identifier, $requestArguments) === '1';
    }

    /**
     * @return FormElementInterface[]
     */
    private function getCheckboxElementsByProperty(string $propertyName, string $value, Page $page): array
    {
        $checkboxElements = [];
        foreach ($page->getElementsRecursively() as $element) {
            if ($element->getType() !== 'Checkbox') {
                continue;
            }

            $properties = $element->getProperties();
            if (
                array_key_exists($propertyName, $properties)
                && $properties[$propertyName] === $value
            ) {
                $checkboxElements[] = $element;
            }
        }

        return $checkboxElements;
    }

    /**
     * Resolves the value of a form element the same way FormRuntime does: an identifier with dots
     * (e.g. "rights.image") addresses a nested value in the request arguments.
     *
     * @param array<string, mixed> $requestArguments
     */
    private function getArgument(string $identifier, array $requestArguments): mixed
    {
        try {
            return ArrayUtility::getValueByPath($requestArguments, $identifier, '.');
        } catch (MissingArrayPathException) {
            return null;
        }
    }

    /**
     * Extbase validators are stateful prototypes: each one carries its own options, request and
     * result, so a new instance is needed for every element it is attached to. Constructor
     * injection would share one instance, and the Extbase ValidatorResolver, which creates
     * validators the same way, is marked @internal. So this follows what ValidatorResolver does:
     * makeInstance() plus setOptions() to initialize the validator's default options.
     */
    private function getNotEmptyValidator(): NotEmptyValidator
    {
        $validator = GeneralUtility::makeInstance(NotEmptyValidator::class);
        $validator->setOptions([]);

        return $validator;
    }
}
