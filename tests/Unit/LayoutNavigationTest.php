<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Guards the shared navigation: one tab bar, one active tab highlighted from
 * the current URL, and the logo kept in the header.
 */
class LayoutNavigationTest extends TestCase
{
    private function layout(): string
    {
        $contenu = file_get_contents(dirname(__DIR__, 2) . '/app/views/layout.twig');
        $this->assertNotFalse($contenu);

        return $contenu;
    }

    public function testNavigationIsOneTabBar(): void
    {
        $layout = $this->layout();

        $this->assertStringContainsString('nav class="onglets"', $layout);
        $this->assertStringContainsString('class="onglet"', $layout);
        $this->assertStringNotContainsString('nav-sep', $layout);
    }

    public function testCurrentPageTabIsHighlighted(): void
    {
        $layout = $this->layout();

        $this->assertStringContainsString('data-cible="', $layout);
        $this->assertStringContainsString("est-actif", $layout);
        $this->assertStringContainsString('aria-current', $layout);
    }

    public function testNavigationIsSpecificToVeterinaireAndSecretaire(): void
    {
        $layout = $this->layout();

        $this->assertStringContainsString('secretaire/clients', $layout);
        $this->assertStringContainsString('stock/mouvements', $layout);
        $this->assertStringContainsString('veterinaire/planning', $layout);

        $welcome = file_get_contents(dirname(__DIR__, 2) . '/app/views/welcome.twig');
        $this->assertNotFalse($welcome);
        $this->assertStringContainsString("session_user.role == 'secretaire'", $welcome);
        $this->assertStringContainsString("session_user.role in ['veterinaire', 'gestionnaire']", $welcome);
        $this->assertStringContainsString('admin/journal', $layout);
        $this->assertStringContainsString('medicaments', $layout);
        $this->assertStringContainsString('admin/comptes', $welcome);
        $this->assertStringContainsString('corbeille', $welcome);
        $this->assertStringContainsString('medicaments', $welcome);
    }
}
