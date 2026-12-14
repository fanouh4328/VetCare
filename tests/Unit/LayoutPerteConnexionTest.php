<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Guards the offline handling added to the shared layout: banner, failed
 * request message, kept input, retry button and the double-submit guard.
 */
class LayoutPerteConnexionTest extends TestCase
{
    private function layout(): string
    {
        $contenu = file_get_contents(dirname(__DIR__, 2) . '/app/views/layout.twig');
        $this->assertNotFalse($contenu);

        return $contenu;
    }

    public function testLayoutHasAnOfflineBanner(): void
    {
        $this->assertStringContainsString('id="bandeau-hors-ligne"', $this->layout());
        $this->assertStringContainsString('window.addEventListener(\'offline\'', $this->layout());
        $this->assertStringContainsString('window.addEventListener(\'online\'', $this->layout());
        $this->assertStringContainsString('navigator.onLine', $this->layout());
    }

    public function testFailedSubmissionKeepsTheInputAndOffersARetryButton(): void
    {
        $layout = $this->layout();
        $this->assertStringContainsString("evenement.preventDefault()", $layout);
        $this->assertStringContainsString("className = 'erreur-reseau'", $layout);
        $this->assertStringContainsString('requestSubmit', $layout);
        $this->assertStringContainsString('data-reessayer', $layout);
    }

    public function testSecondSubmissionOfTheSameFormIsBlocked(): void
    {
        $this->assertStringContainsString("getAttribute('data-envoi-en-cours') === '1'", $this->layout());
    }
}
