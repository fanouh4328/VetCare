<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Générateur PDF minimal (texte, police Helvetica, format A4).
 * Aucune dépendance externe : suffisant pour les comptes rendus VetCare.
 */
final class PdfSimple
{
    private const LARGEUR = 595.0;
    private const HAUTEUR = 842.0;
    private const MARGE = 50.0;
    private const PAS = 16.0;
    private const LIGNES_PAR_PAGE = 44;

    /** @var list<array{texte: string, taille: float, gras: bool}> */
    private array $lignes = [];

    private string $titre;

    public function __construct(string $titre = 'Document')
    {
        $this->titre = $titre;
    }

    public function ajouterLigne(string $texte, float $taille = 11.0, bool $gras = false): void
    {
        $texte = str_replace(["\r\n", "\r"], "\n", $texte);
        $largeurMax = $taille >= 14.0 ? 55 : 92;

        foreach (explode("\n", $texte) as $morceau) {
            $morceau = trim($morceau);

            if ($morceau === '') {
                $this->lignes[] = ['texte' => '', 'taille' => $taille, 'gras' => $gras];
                continue;
            }

            $coupees = wordwrap($morceau, $largeurMax, "\n", true);

            foreach (explode("\n", $coupees) as $ligne) {
                $this->lignes[] = ['texte' => $ligne, 'taille' => $taille, 'gras' => $gras];
            }
        }
    }

    public function ajouterSeparateur(): void
    {
        $this->ajouterLigne(str_repeat('-', 88), 9.0, false);
    }

    public function toString(): string
    {
        $pages = array_chunk($this->lignes, self::LIGNES_PAR_PAGE);

        if ($pages === []) {
            $pages = [[]];
        }

        $objets = [];
        $nbPages = count($pages);
        $kids = [];

        for ($i = 0; $i < $nbPages; $i++) {
            $kids[] = (5 + $i * 2) . ' 0 R';
        }

        $objets[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objets[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $nbPages . ' >>';
        $objets[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objets[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        for ($i = 0; $i < $nbPages; $i++) {
            $pageNum = 5 + $i * 2;
            $contenuNum = $pageNum + 1;
            $contenu = $this->contenuPage($pages[$i]);

            $objets[$pageNum] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '
                . self::LARGEUR . ' ' . self::HAUTEUR . ']'
                . ' /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >>'
                . ' /Contents ' . $contenuNum . ' 0 R >>';
            $objets[$contenuNum] = '<< /Length ' . strlen($contenu) . " >>\nstream\n"
                . $contenu . "\nendstream";
        }

        ksort($objets);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];

        foreach ($objets as $numero => $contenu) {
            $offsets[$numero] = strlen($pdf);
            $pdf .= $numero . " 0 obj\n" . $contenu . "\nendobj\n";
        }

        $xrefPosition = strlen($pdf);
        $totalObjets = count($objets) + 1;
        $pdf .= "xref\n0 " . $totalObjets . "\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i < $totalObjets; $i++) {
            $pdf .= sprintf('%010d 00000 n ', $offsets[$i] ?? 0) . "\n";
        }

        $pdf .= "trailer\n<< /Size " . $totalObjets . ' /Root 1 0 R /Info << /Title ('
            . $this->echapper($this->convertir($this->titre)) . ') >> >>' . "\n";
        $pdf .= "startxref\n" . $xrefPosition . "\n%%EOF\n";

        return $pdf;
    }

    /**
     * @param list<array{texte: string, taille: float, gras: bool}> $lignes
     */
    private function contenuPage(array $lignes): string
    {
        $y = self::HAUTEUR - self::MARGE;
        $contenu = "BT\n";

        foreach ($lignes as $ligne) {
            $police = $ligne['gras'] ? 'F2' : 'F1';
            $taille = $ligne['taille'];
            $texte = $this->echapper($this->convertir($ligne['texte']));

            $contenu .= '/' . $police . ' ' . $taille . " Tf\n";
            $contenu .= '1 0 0 1 ' . self::MARGE . ' ' . $y . " Tm\n";
            $contenu .= '(' . $texte . ") Tj\n";

            $y -= self::PAS + ($ligne['taille'] > 12.0 ? 4.0 : 0.0);
        }

        $contenu .= "ET";

        return $contenu;
    }

    private function convertir(string $texte): string
    {
        if (function_exists('iconv')) {
            $converti = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $texte);

            if ($converti !== false) {
                return $converti;
            }
        }

        $remplacements = [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', 'À' => 'A', 'Â' => 'A', 'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ç' => 'C',
            'œ' => 'oe', 'Œ' => 'OE', '’' => "'", '—' => '-', '€' => 'EUR',
        ];

        $simple = strtr($texte, $remplacements);

        return (string) preg_replace('/[^\x20-\x7E]/', '', $simple);
    }

    private function echapper(string $texte): string
    {
        $resultat = '';

        for ($i = 0, $longueur = strlen($texte); $i < $longueur; $i++) {
            $caractere = $texte[$i];
            $code = ord($caractere);

            if ($caractere === '\\' || $caractere === '(' || $caractere === ')') {
                $resultat .= '\\' . $caractere;
            } elseif ($code < 32 || $code > 126) {
                $resultat .= sprintf('\\%03o', $code);
            } else {
                $resultat .= $caractere;
            }
        }

        return $resultat;
    }
}
