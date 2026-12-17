<?php

declare(strict_types=1);

/*
 * This file is part of the package jweiland/checkfaluploads.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace JWeiland\Checkfaluploads\EventListener\Form;

use JWeiland\Checkfaluploads\Configuration\ExtConf;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Form\Domain\Model\FormElements\FormElementInterface;
use TYPO3\CMS\Form\Domain\Model\Renderable\AbstractRenderable;
use TYPO3\CMS\Form\Domain\Model\Renderable\RenderableInterface;
use TYPO3\CMS\Form\Event\AfterFormIsBuiltEvent;

/**
 * Replace the owner placeholder in the label of upload rights checkboxes of EXT:form.
 *
 * Replaces the former "afterBuildingFinished" hook, which was removed with TYPO3 14 (#98239).
 */
final readonly class ReplaceUploadRightsLabelEventListener
{
    private const CHECKBOX_TYPE_UPLOAD_RIGHTS = 'uploadRights';

    public function __construct(
        private ExtConf $extConf,
    ) {}

    #[AsEventListener(
        identifier: 'checkfaluploads/form/replace-upload-rights-label',
    )]
    public function __invoke(AfterFormIsBuiltEvent $event): void
    {
        foreach ($event->form->getRenderablesRecursively() as $renderable) {
            $this->replaceLabel($renderable);
        }
    }

    private function replaceLabel(RenderableInterface $renderable): void
    {
        // setLabel() is not part of any interface of EXT:form
        if (!$renderable instanceof FormElementInterface || !$renderable instanceof AbstractRenderable) {
            return;
        }

        if (($renderable->getProperties()['checkboxType'] ?? '') === self::CHECKBOX_TYPE_UPLOAD_RIGHTS) {
            $renderable->setLabel($this->extConf->getLabelForUserRights());
        }
    }
}
