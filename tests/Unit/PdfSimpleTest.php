<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\PdfSimple;
use PHPUnit\Framework\TestCase;

class PdfSimpleTest extends TestCase
{
    public function testGeneratesAValidPdfDocument(): void
    {
        $pdf = new PdfSimple('Compte rendu');
        $pdf->ajouterLigne('VETCARE — Consultation', 16.0, true);
        $pdf->ajouterLigne('Prescription : Amoxicilline (1 comprimé)');
        $pdf->ajouterLigne("Ligne avec parenthèses (test) et \\\\ antislash");

        $contenu = $pdf->toString();

        $this->assertStringStartsWith('%PDF-1.4', $contenu);
        $this->assertStringContainsString('xref', $contenu);
        $this->assertStringContainsString('startxref', $contenu);
        $this->assertStringEndsWith("%%EOF\n", $contenu);
    }

    public function testAddsANewPageForLongContent(): void
    {
        $pdf = new PdfSimple('Long document');

        for ($i = 1; $i <= 120; $i++) {
            $pdf->ajouterLigne('Ligne numéro ' . $i);
        }

        $contenu = $pdf->toString();

        $this->assertStringContainsString('/Count 3', $contenu);
        $this->assertStringContainsString('/Type /Page ', $contenu);
    }
}
