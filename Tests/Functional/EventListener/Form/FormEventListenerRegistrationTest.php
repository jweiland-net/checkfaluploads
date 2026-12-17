<?php

declare(strict_types=1);

/*
 * This file is part of the package jweiland/checkfaluploads.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace JWeiland\Checkfaluploads\Tests\Functional\EventListener\Form;

use JWeiland\Checkfaluploads\EventListener\Form\ReplaceUploadRightsLabelEventListener;
use JWeiland\Checkfaluploads\EventListener\Form\RequireUploadRightsEventListener;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\EventDispatcher\ListenerProvider;
use TYPO3\CMS\Form\Event\AfterFormIsBuiltEvent;
use TYPO3\CMS\Form\Event\BeforeRenderableIsValidatedEvent;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Proves that the EXT:form listeners are wired to the PSR-14 events which EXT:form dispatches.
 * The former hooks silently stopped working with TYPO3 14; this test guards against that.
 */
class FormEventListenerRegistrationTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = [
        'filelist',
        'form',
    ];

    protected array $testExtensionsToLoad = [
        'jweiland/checkfaluploads',
    ];

    /**
     * @return array<string, array{class-string, class-string}>
     */
    public static function listenerDataProvider(): array
    {
        return [
            'upload rights validation' => [
                BeforeRenderableIsValidatedEvent::class,
                RequireUploadRightsEventListener::class,
            ],
            'upload rights label' => [
                AfterFormIsBuiltEvent::class,
                ReplaceUploadRightsLabelEventListener::class,
            ],
        ];
    }

    #[Test]
    #[DataProvider('listenerDataProvider')]
    public function listenerIsRegisteredForEvent(string $eventClass, string $listenerClass): void
    {
        $listenerDefinitions = $this->get(ListenerProvider::class)->getAllListenerDefinitions()[$eventClass] ?? [];

        self::assertContains(
            $listenerClass,
            array_column($listenerDefinitions, 'service'),
        );
    }
}
