<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Facture;
use App\Model\Paiement;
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
        $query = $this->app->request()->query->getData();
        $proprietaireId = trim((string) ($query['proprietaire_id'] ?? ''));

        $where = '';
        $params = [];

        if (ctype_digit($proprietaireId) && (int) $proprietaireId > 0) {
            $where = ' WHERE f.proprietaire_id = ?';
            $params = [(int) $proprietaireId];
        } else {
            $proprietaireId = '';
        }

        $factures = $this->db->fetchAll(
            'SELECT f.id, f.numero, f.date_facture, f.total, f.statut, f.mode_paiement,'
            . ' c.motif AS consultation_motif,'
            . ' a.nom AS animal_nom,'
            . ' p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom,'
            . ' COALESCE((SELECT SUM(pa.montant) FROM paiements pa WHERE pa.facture_id = f.id), 0) AS montant_paye,'
            . ' f.total - COALESCE((SELECT SUM(pa.montant) FROM paiements pa WHERE pa.facture_id = f.id), 0) AS reste_a_payer'
            . ' FROM factures f'
            . ' LEFT JOIN consultations c ON c.id = f.consultation_id'
            . ' LEFT JOIN animaux a ON a.id = c.animal_id'
            . ' LEFT JOIN proprietaires p ON p.id = f.proprietaire_id'
            . $where
            . ' ORDER BY f.date_facture DESC, f.id DESC',
            $params
        );

        $this->app->render('factures/index', [
            'factures' => $factures,
            'proprietaireId' => $proprietaireId,
            'modesPaiement' => Facture::MODES_PAIEMENT,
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

        $paiements = $this->db->fetchAll(
            'SELECT pa.id, pa.facture_id, pa.montant, pa.date_paiement, pa.mode_paiement,'
            . ' u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom'
            . ' FROM paiements pa'
            . ' LEFT JOIN utilisateurs u ON u.id = pa.utilisateur_id'
            . ' WHERE pa.facture_id = ?'
            . ' ORDER BY pa.date_paiement DESC, pa.id DESC',
            [(int) $id]
        );

        $factureData = $facture->getData();
        $montantPaye = 0.0;

        foreach ($paiements as $paiement) {
            $paiementData = $paiement instanceof Collection ? $paiement->getData() : (array) $paiement;
            $montantPaye += (float) ($paiementData['montant'] ?? 0);
        }

        $montantPaye = round($montantPaye, 2);
        $resteAPayer = max(0.0, round((float) ($factureData['total'] ?? 0) - $montantPaye, 2));

        $this->app->render('factures/show', [
            'facture' => $facture,
            'lignes' => $lignes,
            'paiements' => $paiements,
            'montantPaye' => $montantPaye,
            'resteAPayer' => $resteAPayer,
            'modesPaiement' => Facture::MODES_PAIEMENT,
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
            'mode_paiement' => 'especes',
            'lignes' => $lignes,
        ], []);
    }

    /**
     * Formulaire de modification des lignes d'une facture.
     *
     * @param string|int $id
     */
    public function edit($id): void
    {
        $factureId = (int) $id;
        $facture = $this->db->fetchRow('SELECT * FROM factures WHERE id = ?', [$factureId]);

        if (!($facture instanceof Collection)) {
            $this->app->halt(404, 'Facture introuvable.');
            return;
        }

        $factureData = $facture->getData();
        $lignesRows = $this->db->fetchAll(
            'SELECT description, quantite, prix_unitaire FROM lignes_facture WHERE facture_id = ? ORDER BY id ASC',
            [$factureId]
        );

        $lignes = [];

        foreach ($lignesRows as $ligne) {
            $row = $ligne instanceof Collection ? $ligne->getData() : (array) $ligne;
            $lignes[] = [
                'description' => (string) ($row['description'] ?? ''),
                'quantite' => (string) ((int) ($row['quantite'] ?? 1)),
                'prix_unitaire' => (string) ($row['prix_unitaire'] ?? '0'),
            ];
        }

        if ($lignes === []) {
            $lignes[] = ['description' => '', 'quantite' => '1', 'prix_unitaire' => '0'];
        }

        $mode = (string) ($factureData['mode_paiement'] ?? 'especes');
        if (!array_key_exists($mode, Facture::MODES_PAIEMENT)) {
            $mode = 'especes';
        }

        $this->renderForm('factures/edit', [
            'consultation_id' => (string) ($factureData['consultation_id'] ?? ''),
            'proprietaire_id' => (string) ($factureData['proprietaire_id'] ?? ''),
            'statut' => (string) ($factureData['statut'] ?? 'brouillon'),
            'mode_paiement' => $mode,
            'lignes' => $lignes,
        ], [], $factureId);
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
        $modePaiement = trim((string) ($raw['mode_paiement'] ?? 'especes'));

        $descriptions = isset($raw['description']) && is_array($raw['description']) ? $raw['description'] : [];
        $quantites = isset($raw['quantite']) && is_array($raw['quantite']) ? $raw['quantite'] : [];
        $prixs = isset($raw['prix_unitaire']) && is_array($raw['prix_unitaire']) ? $raw['prix_unitaire'] : [];

        $errors = [];
        $resultat = $this->lireLignes($descriptions, $quantites, $prixs, $errors);
        $lignes = $resultat['lignes'];
        $totalGeneral = $resultat['total'];

        if ($lignes === []) {
            $errors['lignes'] = 'Ajoutez au moins une ligne à la facture.';
        }

        if (!in_array($statut, ['brouillon', 'partielle', 'payee'], true)) {
            $errors['statut'] = 'Statut invalide.';
        }

        if (!array_key_exists($modePaiement, Facture::MODES_PAIEMENT)) {
            $errors['mode_paiement'] = 'Mode de paiement invalide.';
            $modePaiement = 'especes';
        }

        $valeursForm = [
            'consultation_id' => $consultationIdRaw,
            'proprietaire_id' => $proprietaireIdRaw,
            'statut' => $statut !== '' ? $statut : 'brouillon',
            'mode_paiement' => $modePaiement,
            'lignes' => $this->lignesPourFormulaire($descriptions, $quantites, $prixs),
        ];

        if ($errors !== []) {
            $this->renderForm('factures/create', $valeursForm, $errors);
            return;
        }

        $proprietaireId = $this->resoudreProprietaire($proprietaireIdRaw, $consultationIdRaw);
        $consultationId = $consultationIdRaw !== '' ? (int) $consultationIdRaw : null;

        $facture = new Facture($this->db);
        $facture->numero = $this->genererNumero();
        $facture->consultation_id = $consultationId;
        $facture->proprietaire_id = $proprietaireId;
        $facture->total = $totalGeneral;
        $facture->statut = $statut;
        $facture->mode_paiement = $modePaiement;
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
     * Enregistre la modification des lignes et informations d'une facture.
     *
     * @param string|int $id
     */
    public function update($id): void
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

        $raw = $data->getData();

        $consultationIdRaw = trim((string) ($raw['consultation_id'] ?? ''));
        $proprietaireIdRaw = trim((string) ($raw['proprietaire_id'] ?? ''));
        $statut = trim((string) ($raw['statut'] ?? 'brouillon'));
        $modePaiement = trim((string) ($raw['mode_paiement'] ?? 'especes'));

        $descriptions = isset($raw['description']) && is_array($raw['description']) ? $raw['description'] : [];
        $quantites = isset($raw['quantite']) && is_array($raw['quantite']) ? $raw['quantite'] : [];
        $prixs = isset($raw['prix_unitaire']) && is_array($raw['prix_unitaire']) ? $raw['prix_unitaire'] : [];

        $errors = [];
        $resultat = $this->lireLignes($descriptions, $quantites, $prixs, $errors);
        $lignes = $resultat['lignes'];
        $totalGeneral = $resultat['total'];

        if ($lignes === []) {
            $errors['lignes'] = 'Ajoutez au moins une ligne à la facture.';
        }

        if (!in_array($statut, ['brouillon', 'partielle', 'payee'], true)) {
            $errors['statut'] = 'Statut invalide.';
        }

        if (!array_key_exists($modePaiement, Facture::MODES_PAIEMENT)) {
            $errors['mode_paiement'] = 'Mode de paiement invalide.';
            $modePaiement = 'especes';
        }

        $valeursForm = [
            'consultation_id' => $consultationIdRaw,
            'proprietaire_id' => $proprietaireIdRaw,
            'statut' => $statut !== '' ? $statut : 'brouillon',
            'mode_paiement' => $modePaiement,
            'lignes' => $this->lignesPourFormulaire($descriptions, $quantites, $prixs),
        ];

        if ($errors !== []) {
            $this->renderForm('factures/edit', $valeursForm, $errors, $factureId);
            return;
        }

        $proprietaireId = $this->resoudreProprietaire($proprietaireIdRaw, $consultationIdRaw);
        $consultationId = $consultationIdRaw !== '' ? (int) $consultationIdRaw : null;

        $dejaPaye = (float) $this->db->fetchField(
            'SELECT COALESCE(SUM(montant), 0) FROM paiements WHERE facture_id = ?',
            [$factureId]
        );

        $statutFinal = $statut;
        if ($statutFinal === 'payee' && $totalGeneral - $dejaPaye > 0.001) {
            $statutFinal = $dejaPaye > 0.001 ? 'partielle' : 'brouillon';
        }

        $facture->consultation_id = $consultationId;
        $facture->proprietaire_id = $proprietaireId;
        $facture->total = $totalGeneral;
        $facture->statut = $statutFinal;
        $facture->mode_paiement = $modePaiement;
        $facture->save();

        $this->db->runQuery('DELETE FROM lignes_facture WHERE facture_id = ?', [$factureId]);

        foreach ($lignes as $ligne) {
            $this->db->runQuery(
                'INSERT INTO lignes_facture (facture_id, description, quantite, prix_unitaire, total) VALUES (?, ?, ?, ?, ?)',
                [$factureId, $ligne['description'], $ligne['quantite'], $ligne['prix_unitaire'], $ligne['total']]
            );
        }

        $this->setFlash('success', 'Facture modifiée avec succès.');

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
        if (!in_array($statut, ['brouillon', 'partielle', 'payee'], true)) {
            $this->app->halt(400, 'Statut invalide.');
            return;
        }

        // Passer la facture en « payée » enregistre le reste à payer.
        if ($statut === 'payee') {
            $dejaPaye = (float) $this->db->fetchField(
                'SELECT COALESCE(SUM(montant), 0) FROM paiements WHERE facture_id = ?',
                [$factureId]
            );
            $reste = round((float) $facture->total - $dejaPaye, 2);

            if ($reste > 0.001) {
                $mode = (string) ($facture->mode_paiement ?? 'especes');
                if (!array_key_exists($mode, Facture::MODES_PAIEMENT)) {
                    $mode = 'especes';
                }

                $this->enregistrerPaiement($factureId, $reste, $mode);
            }
        }

        $facture->statut = $statut;
        $facture->save();

        $this->setFlash('success', 'Statut de la facture mis à jour.');

        $this->app->redirect('/factures/' . $factureId);
    }

    /**
     * Enregistre un paiement partiel ou complet sur une facture.
     *
     * @param string|int $id
     */
    public function ajouterPaiement($id): void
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

        $montantRaw = str_replace(',', '.', trim((string) ($data->montant ?? '')));

        if ($montantRaw === '' || !is_numeric($montantRaw)) {
            $this->setFlash('error', 'Montant invalide.');
            $this->app->redirect('/factures/' . $factureId);
            return;
        }

        $montant = round((float) $montantRaw, 2);

        if ($montant <= 0) {
            $this->setFlash('error', 'Le montant doit être supérieur à zéro.');
            $this->app->redirect('/factures/' . $factureId);
            return;
        }

        $modeDemande = trim((string) ($data->mode_paiement ?? ''));
        $modeFacture = (string) ($facture->mode_paiement ?? 'especes');
        if (!array_key_exists($modeFacture, Facture::MODES_PAIEMENT)) {
            $modeFacture = 'especes';
        }

        if ($modeDemande === '') {
            $modePaiement = $modeFacture;
        } elseif (array_key_exists($modeDemande, Facture::MODES_PAIEMENT)) {
            $modePaiement = $modeDemande;
        } else {
            $this->setFlash('error', 'Mode de paiement invalide.');
            $this->app->redirect('/factures/' . $factureId);
            return;
        }

        $dejaPaye = (float) $this->db->fetchField(
            'SELECT COALESCE(SUM(montant), 0) FROM paiements WHERE facture_id = ?',
            [$factureId]
        );
        $reste = round((float) $facture->total - $dejaPaye, 2);

        if ($reste <= 0.001) {
            $this->setFlash('error', 'Cette facture est déjà payée.');
            $this->app->redirect('/factures/' . $factureId);
            return;
        }

        if ($montant > $reste + 0.001) {
            $this->setFlash(
                'error',
                'Le montant dépasse le reste à payer (' . number_format($reste, 2, ',', ' ') . ' Ar).'
            );
            $this->app->redirect('/factures/' . $factureId);
            return;
        }

        $this->enregistrerPaiement($factureId, $montant, $modePaiement);

        $facture->statut = $montant + 0.001 >= $reste ? 'payee' : 'partielle';
        $facture->mode_paiement = $modePaiement;
        $facture->save();

        $this->setFlash('success', 'Paiement enregistré.');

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
        $facture->mode_paiement = 'especes';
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
     * Historique de tous les paiements encaissés (avec mode de paiement).
     */
    public function paiements(): void
    {
        $query = $this->app->request()->query->getData();

        $mode = trim((string) ($query['mode'] ?? ''));
        if (!array_key_exists($mode, Facture::MODES_PAIEMENT)) {
            $mode = '';
        }

        $proprietaireId = trim((string) ($query['proprietaire_id'] ?? ''));
        if (!ctype_digit($proprietaireId) || (int) $proprietaireId <= 0) {
            $proprietaireId = '';
        }

        $sql = 'SELECT pa.id, pa.montant, pa.date_paiement, pa.mode_paiement,'
            . ' f.id AS facture_id, f.numero AS facture_numero,'
            . ' p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom,'
            . ' a.nom AS animal_nom, c.motif AS consultation_motif,'
            . ' u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom'
            . ' FROM paiements pa'
            . ' INNER JOIN factures f ON f.id = pa.facture_id'
            . ' LEFT JOIN proprietaires p ON p.id = f.proprietaire_id'
            . ' LEFT JOIN consultations c ON c.id = f.consultation_id'
            . ' LEFT JOIN animaux a ON a.id = c.animal_id'
            . ' LEFT JOIN utilisateurs u ON u.id = pa.utilisateur_id';

        $conditions = [];
        $params = [];

        if ($mode !== '') {
            $conditions[] = 'pa.mode_paiement = ?';
            $params[] = $mode;
        }

        if ($proprietaireId !== '') {
            $conditions[] = 'f.proprietaire_id = ?';
            $params[] = (int) $proprietaireId;
        }

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY pa.date_paiement DESC, pa.id DESC';

        $totauxParMode = [];

        foreach (Facture::MODES_PAIEMENT as $code => $libelle) {
            $totauxParMode[$code] = ['nb' => 0, 'total' => 0.0, 'libelle' => $libelle];
        }

        $lignesTotaux = $this->db->fetchAll(
            'SELECT mode_paiement, COUNT(*) AS nb, COALESCE(SUM(montant), 0) AS total'
            . ' FROM paiements GROUP BY mode_paiement'
        );

        $totalGeneral = 0.0;

        foreach ($lignesTotaux as $ligne) {
            $row = $ligne instanceof Collection ? $ligne->getData() : (array) $ligne;
            $code = (string) ($row['mode_paiement'] ?? 'especes');

            if (!isset($totauxParMode[$code])) {
                continue;
            }

            $totauxParMode[$code]['nb'] = (int) ($row['nb'] ?? 0);
            $totauxParMode[$code]['total'] = (float) ($row['total'] ?? 0);
            $totalGeneral += (float) ($row['total'] ?? 0);
        }

        $this->app->render('factures/paiements', [
            'paiements' => $this->db->fetchAll($sql, $params),
            'totauxParMode' => $totauxParMode,
            'totalGeneral' => round($totalGeneral, 2),
            'mode' => $mode,
            'proprietaireId' => $proprietaireId,
            'modesPaiement' => Facture::MODES_PAIEMENT,
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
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

        $modeCode = (string) ($factureData['mode_paiement'] ?? 'especes');
        $modeLibelle = Facture::MODES_PAIEMENT[$modeCode] ?? $modeCode;

        fputcsv($flux, ['Facture', $factureData['numero'] ?? '']);
        fputcsv($flux, ['Date', $factureData['date_facture'] ?? '']);
        fputcsv($flux, ['Statut', $factureData['statut'] ?? '']);
        fputcsv($flux, ['Mode de paiement', $modeLibelle]);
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
    private function renderForm(string $template, array $values, array $errors, ?int $factureId = null): void
    {
        $this->app->render($template, [
            'factureId' => $factureId,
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
            'modesPaiement' => Facture::MODES_PAIEMENT,
            'medicaments' => $this->db->fetchAll(
                'SELECT id, nom, prix FROM medicaments WHERE deleted_at IS NULL ORDER BY nom ASC'
            ),
            'lignes' => isset($values['lignes']) && is_array($values['lignes']) ? $values['lignes'] : [],
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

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
                'description' => $this->texte($descriptions[$i] ?? ''),
                'quantite' => $this->texte($quantites[$i] ?? '1'),
                'prix_unitaire' => $this->texte($prixs[$i] ?? '0'),
            ];
        }

        if ($lignes === []) {
            $lignes[] = ['description' => '', 'quantite' => '1', 'prix_unitaire' => '0'];
        }

        return $lignes;
    }

    /**
     * Valide et convertit les lignes d'une facture.
     *
     * @param array<int, mixed>    $descriptions
     * @param array<int, mixed>    $quantites
     * @param array<int, mixed>    $prixs
     * @param array<string, string> $errors
     *
     * @return array{lignes: list<array{description: string, quantite: int, prix_unitaire: float, total: float}>, total: float}
     */
    private function lireLignes(array $descriptions, array $quantites, array $prixs, array &$errors): array
    {
        $lignes = [];
        $totalGeneral = 0.0;

        foreach ($descriptions as $index => $descriptionBrute) {
            $description = $this->texte($descriptionBrute);
            $quantiteRaw = $this->texte($quantites[$index] ?? '');
            $prixRaw = $this->texte($prixs[$index] ?? '');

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

        return ['lignes' => $lignes, 'total' => $totalGeneral];
    }

    private function resoudreProprietaire(string $proprietaireIdRaw, string $consultationIdRaw): ?int
    {
        $proprietaireId = $proprietaireIdRaw !== '' ? (int) $proprietaireIdRaw : null;

        if ($consultationIdRaw !== '' && $proprietaireId === null) {
            $proprietaireId = (int) $this->db->fetchField(
                'SELECT a.proprietaire_id FROM consultations c INNER JOIN animaux a ON a.id = c.animal_id WHERE c.id = ?',
                [(int) $consultationIdRaw]
            );
            if ($proprietaireId <= 0) {
                $proprietaireId = null;
            }
        }

        return $proprietaireId;
    }

    /**
     * Numéro de facture simple et séquentiel : 1, 2, 3…
     */
    private function genererNumero(): string
    {
        $numericMax = 0;
        $numeros = $this->db->fetchAll('SELECT numero FROM factures');

        foreach ($numeros as $row) {
            $data = $row instanceof Collection ? $row->getData() : (array) $row;
            $numero = (string) ($data['numero'] ?? '');

            if ($numero !== '' && ctype_digit($numero)) {
                $numericMax = max($numericMax, (int) $numero);
            }
        }

        return (string) ($numericMax + 1);
    }

    private function enregistrerPaiement(int $factureId, float $montant, string $modePaiement = 'especes'): void
    {
        $paiement = new Paiement($this->db);
        $paiement->facture_id = $factureId;
        $paiement->montant = $montant;
        $paiement->date_paiement = date('Y-m-d H:i:s');
        $paiement->mode_paiement = $modePaiement;
        $paiement->utilisateur_id = $this->utilisateurId();
        $paiement->save();
    }

    private function utilisateurId(): ?int
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur) || !isset($utilisateur['id'])) {
            return null;
        }

        return (int) $utilisateur['id'];
    }

    /**
     * @param mixed $value
     */
    private function texte($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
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
