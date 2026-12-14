<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Facture;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;

class FactureController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    public function index(): void
    {
        $factures = $this->db->fetchAll(
            'SELECT f.id, f.numero, f.date_facture, f.total, f.statut,'
            . ' c.motif AS consultation_motif,'
            . ' a.nom AS animal_nom,'
            . ' p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom'
            . ' FROM factures f'
            . ' LEFT JOIN consultations c ON c.id = f.consultation_id'
            . ' LEFT JOIN animaux a ON a.id = c.animal_id'
            . ' LEFT JOIN proprietaires p ON p.id = f.proprietaire_id'
            . ' ORDER BY f.date_facture DESC, f.id DESC'
        );

        $this->app->render('factures/index', [
            'factures' => $factures,
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function show($id): void
    {
        $facture = $this->db->fetchRow(
            'SELECT f.*,'
            . ' c.motif AS consultation_motif, c.date_consultation AS consultation_date,'
            . ' a.nom AS animal_nom, a.espece AS animal_espece,'
            . ' p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom'
            . ' FROM factures f'
            . ' LEFT JOIN consultations c ON c.id = f.consultation_id'
            . ' LEFT JOIN animaux a ON a.id = c.animal_id'
            . ' LEFT JOIN proprietaires p ON p.id = f.proprietaire_id'
            . ' WHERE f.id = ?',
            [(int) $id]
        );

        if (!($facture instanceof Collection)) {
            $this->app->halt(404, 'Facture introuvable.');
            return;
        }

        $lignes = $this->db->fetchAll(
            'SELECT * FROM lignes_facture WHERE facture_id = ? ORDER BY id ASC',
            [(int) $id]
        );

        $this->app->render('factures/show', [
            'facture' => $facture,
            'lignes' => $lignes,
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function create(): void
    {
        $query = $this->app->request()->query->getData();
        $consultationId = isset($query['consultation_id']) ? trim((string) $query['consultation_id']) : '';

        $lignes = [
            ['description' => $consultationId !== '' ? 'Consultation vétérinaire' : '', 'quantite' => '1', 'prix_unitaire' => '0'],
            ['description' => '', 'quantite' => '1', 'prix_unitaire' => '0'],
            ['description' => '', 'quantite' => '1', 'prix_unitaire' => '0'],
        ];

        $this->renderForm('factures/create', [
            'consultation_id' => $consultationId,
            'proprietaire_id' => '',
            'statut' => 'brouillon',
            'lignes' => $lignes,
        ], []);
    }

    public function store(): void
    {
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $raw = $data->getData();

        $consultationIdRaw = trim((string) ($raw['consultation_id'] ?? ''));
        $proprietaireIdRaw = trim((string) ($raw['proprietaire_id'] ?? ''));
        $statut = trim((string) ($raw['statut'] ?? 'brouillon'));

        $descriptions = isset($raw['description']) && is_array($raw['description']) ? $raw['description'] : [];
        $quantites = isset($raw['quantite']) && is_array($raw['quantite']) ? $raw['quantite'] : [];
        $prixs = isset($raw['prix_unitaire']) && is_array($raw['prix_unitaire']) ? $raw['prix_unitaire'] : [];

        $lignes = [];
        $errors = [];
        $totalGeneral = 0.0;

        foreach ($descriptions as $index => $description) {
            $description = trim((string) $description);
            $quantiteRaw = isset($quantites[$index]) ? trim((string) $quantites[$index]) : '';
            $prixRaw = isset($prixs[$index]) ? trim((string) $prixs[$index]) : '';

            if ($description === '' && $quantiteRaw === '' && $prixRaw === '') {
                continue;
            }

            if ($description === '') {
                $errors['lignes'] = 'Chaque ligne doit avoir une description.';
                continue;
            }

            if (!preg_match('/^[0-9]+$/', $quantiteRaw) || (int) $quantiteRaw <= 0) {
                $errors['lignes'] = 'Quantité invalide sur une ligne.';
                continue;
            }

            $prix = str_replace(',', '.', $prixRaw);
            if (!is_numeric($prix) || (float) $prix < 0) {
                $errors['lignes'] = 'Prix invalide sur une ligne.';
                continue;
            }

            $quantite = (int) $quantiteRaw;
            $prixFloat = (float) $prix;
            $totalLigne = $quantite * $prixFloat;
            $totalGeneral += $totalLigne;

            $lignes[] = [
                'description' => $description,
                'quantite' => $quantite,
                'prix_unitaire' => $prixFloat,
                'total' => $totalLigne,
            ];
        }

        if ($lignes === []) {
            $errors['lignes'] = 'Ajoutez au moins une ligne à la facture.';
        }

        if ($statut !== '' && !in_array($statut, ['brouillon', 'payee'], true)) {
            $errors['statut'] = 'Statut invalide.';
        }

        $valeursForm = [
            'consultation_id' => $consultationIdRaw,
            'proprietaire_id' => $proprietaireIdRaw,
            'statut' => $statut !== '' ? $statut : 'brouillon',
            'lignes' => $this->lignesPourFormulaire($descriptions, $quantites, $prixs),
        ];

        if ($errors !== []) {
            $this->renderForm('factures/create', $valeursForm, $errors);
            return;
        }

        $proprietaireId = $proprietaireIdRaw !== '' ? (int) $proprietaireIdRaw : null;
        $consultationId = $consultationIdRaw !== '' ? (int) $consultationIdRaw : null;

        if ($consultationId !== null && $proprietaireId === null) {
            $proprietaireId = (int) $this->db->fetchField(
                'SELECT a.proprietaire_id FROM consultations c INNER JOIN animaux a ON a.id = c.animal_id WHERE c.id = ?',
                [$consultationId]
            );
            if ($proprietaireId <= 0) {
                $proprietaireId = null;
            }
        }

        $facture = new Facture($this->db);
        $facture->numero = $this->genererNumero();
        $facture->consultation_id = $consultationId;
        $facture->proprietaire_id = $proprietaireId;
        $facture->total = $totalGeneral;
        $facture->statut = $statut !== '' ? $statut : 'brouillon';
        $facture->save();

        $factureId = (int) $facture->id;

        foreach ($lignes as $ligne) {
            $this->db->runQuery(
                'INSERT INTO lignes_facture (facture_id, description, quantite, prix_unitaire, total) VALUES (?, ?, ?, ?, ?)',
                [$factureId, $ligne['description'], $ligne['quantite'], $ligne['prix_unitaire'], $ligne['total']]
            );
        }

        $this->setFlash('success', 'Facture créée avec succès.');

        $this->app->redirect('/factures/' . $factureId);
    }

    /**
     * @param string|int $id
     */
    public function updateStatut($id): void
    {
        $factureId = (int) $id;
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $facture = new Facture($this->db);
        $facture->find($factureId);

        if (!$facture->isHydrated()) {
            $this->app->halt(404, 'Facture introuvable.');
            return;
        }

        $statut = (string) ($data->statut ?? '');
        if (!in_array($statut, ['brouillon', 'payee'], true)) {
            $this->app->halt(400, 'Statut invalide.');
            return;
        }

        $facture->statut = $statut;
        $facture->save();

        $this->setFlash('success', 'Statut de la facture mis à jour.');

        $this->app->redirect('/factures/' . $factureId);
    }

    /**
     * @param string|int $id
     */
    public function destroy($id): void
    {
        $factureId = (int) $id;
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $facture = new Facture($this->db);
        $facture->find($factureId);

        if (!$facture->isHydrated()) {
            $this->app->halt(404, 'Facture introuvable.');
            return;
        }

        $facture->delete();

        $this->setFlash('success', 'Facture supprimée.');

        $this->app->redirect('/factures');
    }

    /**
     * Crée automatiquement une facture liée à une consultation.
     *
     * @param string|int $id
     */
    public function createFromConsultation($id): void
    {
        $consultationId = (int) $id;
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $consultation = $this->db->fetchRow(
            'SELECT c.id, c.motif, c.prix, a.proprietaire_id'
            . ' FROM consultations c INNER JOIN animaux a ON a.id = c.animal_id'
            . ' WHERE c.id = ?',
            [$consultationId]
        );

        if (!($consultation instanceof Collection)) {
            $this->app->halt(404, 'Consultation introuvable.');
            return;
        }

        $consultationData = $consultation->getData();
        $proprietaireId = (int) ($consultationData['proprietaire_id'] ?? 0);
        if ($proprietaireId <= 0) {
            $proprietaireId = null;
        }

        $motif = trim((string) ($consultationData['motif'] ?? ''));
        $description = $motif !== ''
            ? 'Consultation vétérinaire — ' . $motif
            : 'Consultation vétérinaire';

        $prix = (float) ($consultationData['prix'] ?? 0);

        $facture = new Facture($this->db);
        $facture->numero = $this->genererNumero();
        $facture->consultation_id = $consultationId;
        $facture->proprietaire_id = $proprietaireId;
        $facture->total = $prix;
        $facture->statut = 'brouillon';
        $facture->save();

        $factureId = (int) $facture->id;

        $this->db->runQuery(
            'INSERT INTO lignes_facture (facture_id, description, quantite, prix_unitaire, total) VALUES (?, ?, ?, ?, ?)',
            [$factureId, $description, 1, $prix, $prix]
        );

        $this->setFlash('success', 'Facture créée avec succès.');

        $this->app->redirect('/factures/' . $factureId);
    }

    /**
     * @param string|int $id
     */
    public function exportCsv($id): void
    {
        $factureId = (int) $id;

        $facture = $this->db->fetchRow(
            'SELECT * FROM factures WHERE id = ?',
            [$factureId]
        );

        if (!($facture instanceof Collection)) {
            $this->app->halt(404, 'Facture introuvable.');
            return;
        }

        $factureData = $facture->getData();
        $lignes = $this->db->fetchAll(
            'SELECT description, quantite, prix_unitaire, total FROM lignes_facture WHERE facture_id = ? ORDER BY id ASC',
            [$factureId]
        );

        $flux = fopen('php://temp', 'r+');

        if ($flux === false) {
            $this->app->halt(500, 'Export impossible.');
            return;
        }

        fputcsv($flux, ['Facture', $factureData['numero'] ?? '']);
        fputcsv($flux, ['Date', $factureData['date_facture'] ?? '']);
        fputcsv($flux, ['Statut', $factureData['statut'] ?? '']);
        fputcsv($flux, []);
        fputcsv($flux, ['Description', 'Quantité', 'Prix unitaire', 'Total']);

        foreach ($lignes as $ligne) {
            $row = $ligne instanceof Collection ? $ligne->getData() : (array) $ligne;
            fputcsv($flux, [
                (string) ($row['description'] ?? ''),
                (string) ($row['quantite'] ?? ''),
                (string) ($row['prix_unitaire'] ?? ''),
                (string) ($row['total'] ?? ''),
            ]);
        }

        fputcsv($flux, []);
        fputcsv($flux, ['Total général', '', '', (string) ($factureData['total'] ?? '')]);

        rewind($flux);
        $contenu = stream_get_contents($flux);
        fclose($flux);

        if ($contenu === false) {
            $this->app->halt(500, 'Export impossible.');
            return;
        }

        $response = $this->app->response();
        $response->header('Content-Type', 'text/csv; charset=UTF-8');
        $response->header('Content-Disposition', 'attachment; filename="facture-' . ($factureData['numero'] ?? $factureId) . '.csv"');
        $response->header('Cache-Control', 'no-store');

        $response->write("\xEF\xBB\xBF" . $contenu);
    }

    /**
     * @param array<string, mixed> $values
     * @param array<string, string> $errors
     */
    private function renderForm(string $template, array $values, array $errors): void
    {
        $this->app->render($template, [
            'consultations' => $this->db->fetchAll(
                'SELECT c.id, c.motif, c.date_consultation, a.nom AS animal_nom, p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom'
                . ' FROM consultations c'
                . ' INNER JOIN animaux a ON a.id = c.animal_id'
                . ' INNER JOIN proprietaires p ON p.id = a.proprietaire_id'
                . ' ORDER BY c.date_consultation DESC, c.id DESC'
            ),
            'proprietaires' => $this->db->fetchAll(
                'SELECT id, nom, prenom FROM proprietaires ORDER BY nom, prenom'
            ),
            'values' => $values,
            'errors' => $errors,
            'medicaments' => $this->db->fetchAll(
                'SELECT id, nom, prix FROM medicaments WHERE deleted_at IS NULL ORDER BY nom ASC'
            ),
            'lignes' => isset($values['lignes']) && is_array($values['lignes']) ? $values['lignes'] : [],
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, string>
     */
    /**
     * Reconstruit les lignes du formulaire après une erreur de validation.
     *
     * @param array<int, mixed> $descriptions
     * @param array<int, mixed> $quantites
     * @param array<int, mixed> $prixs
     *
     * @return array<int, array{description: string, quantite: string, prix_unitaire: string}>
     */
    private function lignesPourFormulaire(array $descriptions, array $quantites, array $prixs): array
    {
        $lignes = [];
        $total = max(count($descriptions), count($quantites), count($prixs));

        for ($i = 0; $i < $total; $i++) {
            $lignes[] = [
                'description' => isset($descriptions[$i]) ? trim((string) $descriptions[$i]) : '',
                'quantite' => isset($quantites[$i]) ? trim((string) $quantites[$i]) : '1',
                'prix_unitaire' => isset($prixs[$i]) ? trim((string) $prixs[$i]) : '0',
            ];
        }

        if ($lignes === []) {
            $lignes[] = ['description' => '', 'quantite' => '1', 'prix_unitaire' => '0'];
        }

        return $lignes;
    }

    private function genererNumero(): string
    {
        return 'FAC-' . date('Ymd') . '-' . bin2hex(random_bytes(3));
    }

    /**
     * @return array{type: string, message: string}|null
     */
    private function consumeFlash(): ?array
    {
        $message = $this->session->get('flash_message');

        if (!is_string($message) || $message === '') {
            return null;
        }

        $type = $this->session->get('flash_type');

        $this->session->delete('flash_message');
        $this->session->delete('flash_type');

        return [
            'type' => is_string($type) && $type !== '' ? $type : 'success',
            'message' => $message,
        ];
    }

    private function setFlash(string $type, string $message): void
    {
        $this->session->set('flash_type', $type);
        $this->session->set('flash_message', $message);
    }

    /**
     * @param mixed $token
     */
    private function csrfIsValid($token): bool
    {
        $sessionToken = $this->session->get('csrf_token');

        if (!is_string($token) || !is_string($sessionToken)) {
            return false;
        }

        if ($token === '' || $sessionToken === '') {
            return false;
        }

        return hash_equals($sessionToken, $token);
    }

    private function newCsrfToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->session->set('csrf_token', $token);

        return $token;
    }
}
