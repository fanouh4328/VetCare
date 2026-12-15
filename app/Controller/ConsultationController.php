<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Consultation;
use App\Model\Facture;
use App\Model\Prescription;
use App\Utils\PdfSimple;
use DateTime;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;

/**
 * Consultations : liste, détail, ajout, modification et suppression.
 */
class ConsultationController
{
    /** Nombre de consultations affichées par page. */
    private const PER_PAGE = 10;

    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    /**
     * Liste des consultations : recherche, période, tri et pagination.
     */
    public function index(): void
    {
        $query = $this->app->request()->query->getData();

        $search = trim((string) ($query['q'] ?? ''));

        if (strlen($search) > 100) {
            $search = substr($search, 0, 100);
        }

        $du = $this->dateFilter($query['du'] ?? null);
        $au = $this->dateFilter($query['au'] ?? null);

        $tri = (string) ($query['tri'] ?? 'recent');

        if (!in_array($tri, ['recent', 'ancien'], true)) {
            $tri = 'recent';
        }

        $page = max(1, (int) ($query['page'] ?? 1));

        $conditions = [];
        $params = [];

        if ($search !== '') {
            $pattern = '%' . $this->escapeLike($search) . '%';

            $conditions[] = "(c.motif LIKE ? ESCAPE '\\'"
                . " OR c.diagnostic LIKE ? ESCAPE '\\'"
                . " OR c.traitement LIKE ? ESCAPE '\\'"
                . " OR a.nom LIKE ? ESCAPE '\\'"
                . " OR p.nom LIKE ? ESCAPE '\\'"
                . " OR p.prenom LIKE ? ESCAPE '\\')";

            $params = [$pattern, $pattern, $pattern, $pattern, $pattern, $pattern];
        }

        if ($du !== null) {
            $conditions[] = 'date(c.date_consultation) >= ?';
            $params[] = $du;
        }

        if ($au !== null) {
            $conditions[] = 'date(c.date_consultation) <= ?';
            $params[] = $au;
        }

        $from = ' FROM consultations c'
            . ' INNER JOIN animaux a ON a.id = c.animal_id'
            . ' INNER JOIN proprietaires p ON p.id = a.proprietaire_id';

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $total = (int) $this->db->fetchField('SELECT COUNT(*)' . $from . $where, $params);
        $totalPages = (int) ceil($total / self::PER_PAGE);

        if ($totalPages > 0 && $page > $totalPages) {
            $page = $totalPages;
        }

        $offset = ($page - 1) * self::PER_PAGE;

        $ordre = $tri === 'ancien'
            ? ' ORDER BY c.date_consultation ASC, c.id ASC'
            : ' ORDER BY c.date_consultation DESC, c.id DESC';

        $sql = 'SELECT c.id, c.animal_id, c.date_consultation, c.motif, c.diagnostic, c.traitement, c.statut,'
            . ' a.nom AS animal_nom, a.espece AS animal_espece,'
            . ' p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom,'
            . ' u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom'
            . $from
            . ' LEFT JOIN utilisateurs u ON u.id = c.utilisateur_id'
            . $where
            . $ordre
            . ' LIMIT ? OFFSET ?';

        $this->app->render('consultations/index', [
            'consultations' => $this->db->fetchAll(
                $sql,
                array_merge($params, [self::PER_PAGE, $offset])
            ),
            'search' => $search,
            'du' => $du ?? '',
            'au' => $au ?? '',
            'tri' => $tri,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'statuts' => Consultation::STATUTS,
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * Détail d'une consultation.
     *
     * @param string|int $id
     */
    public function show($id): void
    {
        $consultation = $this->findConsultation((int) $id);

        if ($consultation === null) {
            $this->app->halt(404, 'Consultation introuvable.');
            return;
        }

        $prescriptions = $this->prescriptionsFor((int) $id);
        $aValider = false;

        foreach ($prescriptions as $ligne) {
            if ((int) ($ligne['valide'] ?? 0) === 0) {
                $aValider = true;
                break;
            }
        }

        $facture = $this->db->fetchRow(
            'SELECT id, numero, statut, mode_paiement, total'
            . ' FROM factures WHERE consultation_id = ? ORDER BY id DESC LIMIT 1',
            [(int) $id]
        );

        $this->app->render('consultations/show', [
            'consultation' => $consultation,
            'facture' => $facture,
            'statuts' => Consultation::STATUTS,
            'statutsModifiables' => $this->statutsModifiables(),
            'prescriptions' => $prescriptions,
            'prescriptionAValider' => $aValider,
            'peutPrescrire' => $this->peutPrescrire(),
            'peutAjouterPrescription' => $this->peutAjouterPrescription(),
            'medicaments' => $this->db->fetchAll(
                'SELECT id, nom, quantite FROM medicaments'
                . ' WHERE deleted_at IS NULL ORDER BY nom, id'
            ),
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * Ajoute une ligne de prescription à une consultation (vétérinaire).
     *
     * @param string|int $id
     */
    public function ajouterPrescription($id): void
    {
        $consultationId = (int) $id;
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        if (!$this->peutAjouterPrescription()) {
            $this->app->halt(403, 'Action non autorisée pour votre rôle.');
            return;
        }

        $consultation = new Consultation($this->db);
        $consultation->find($consultationId);

        if (!$consultation->isHydrated()) {
            $this->app->halt(404, 'Consultation introuvable.');
            return;
        }

        $medicamentId = trim((string) ($data->medicament_id ?? ''));
        $nomLibre = trim((string) ($data->medicament_nom_libre ?? ''));
        $dosage = trim((string) ($data->dosage ?? ''));
        $frequence = trim((string) ($data->frequence ?? ''));
        $duree = trim((string) ($data->duree ?? ''));
        $quantite = trim((string) ($data->quantite ?? ''));

        $medicament = null;

        if ($medicamentId !== '' && ctype_digit($medicamentId)) {
            $medicament = $this->db->fetchRow(
                'SELECT id, nom FROM medicaments WHERE id = ? AND deleted_at IS NULL',
                [(int) $medicamentId]
            );
        }

        if ($medicament === null && $nomLibre === '') {
            $this->setFlash('error', 'Choisissez un médicament ou saisissez son nom.');
            $this->app->redirect('/consultations/' . $consultationId);
            return;
        }

        if ($dosage === '' || $frequence === '' || $duree === '') {
            $this->setFlash('error', 'Le dosage, la fréquence et la durée sont obligatoires.');
            $this->app->redirect('/consultations/' . $consultationId);
            return;
        }

        if (!ctype_digit($quantite) || (int) $quantite <= 0) {
            $this->setFlash('error', 'La quantité doit être un nombre entier positif.');
            $this->app->redirect('/consultations/' . $consultationId);
            return;
        }

        $prescription = new Prescription($this->db);
        $prescription->consultation_id = $consultationId;
        $prescription->medicament_id = $medicament !== null ? (int) ($medicament['id'] ?? 0) : null;
        $prescription->medicament_nom = $medicament !== null
            ? (string) ($medicament['nom'] ?? '')
            : $nomLibre;
        $prescription->dosage = $dosage;
        $prescription->frequence = $frequence;
        $prescription->duree = $duree;
        $prescription->quantite = (int) $quantite;
        $prescription->valide = 0;
        $prescription->utilisateur_id = $this->utilisateurId();
        $prescription->save();

        $this->setFlash('success', 'Ligne de prescription ajoutée.');

        $this->app->redirect('/consultations/' . $consultationId);
    }

    /**
     * Exporte la consultation (compte rendu, prescriptions et facture liée)
     * en PDF pour le vétérinaire ou le secrétariat.
     *
     * @param string|int $id
     */
    public function exportPdf($id): void
    {
        $consultationId = (int) $id;
        $consultation = $this->findConsultation($consultationId);

        if ($consultation === null) {
            $this->app->halt(404, 'Consultation introuvable.');
            return;
        }

        $c = $consultation->getData();
        $statut = (string) ($c['statut'] ?? '');
        $pdf = new PdfSimple('Compte rendu de consultation - VetCare');

        $pdf->ajouterLigne('VETCARE — Compte rendu de consultation', 16.0, true);
        $pdf->ajouterLigne('Document généré le ' . date('d/m/Y H:i'), 9.0);
        $pdf->ajouterSeparateur();

        $pdf->ajouterLigne('Date de consultation : ' . $this->dateLisible($c['date_consultation'] ?? null));
        $pdf->ajouterLigne('Statut : ' . (Consultation::STATUTS[$statut] ?? $statut));
        $pdf->ajouterLigne('Animal : ' . (string) ($c['animal_nom'] ?? '—')
            . ' (' . (string) ($c['animal_espece'] ?? '—') . ')'
            . ' — Race : ' . ((string) ($c['animal_race'] ?? '') !== '' ? (string) $c['animal_race'] : '—'));
        $pdf->ajouterLigne('Propriétaire : ' . (string) ($c['proprietaire_nom'] ?? '')
            . ' ' . (string) ($c['proprietaire_prenom'] ?? ''));
        $pdf->ajouterLigne('Téléphone : ' . ((string) ($c['proprietaire_telephone'] ?? '') !== '' ? (string) $c['proprietaire_telephone'] : '—'));
        $pdf->ajouterLigne('Vétérinaire : ' . (string) ($c['utilisateur_nom'] ?? '')
            . ' ' . (string) ($c['utilisateur_prenom'] ?? ''));

        $pdf->ajouterSeparateur();
        $pdf->ajouterLigne('Motif', 12.0, true);
        $pdf->ajouterLigne((string) ($c['motif'] ?? '—'));
        $pdf->ajouterLigne('Symptômes', 12.0, true);
        $pdf->ajouterLigne((string) ($c['symptomes'] ?? '—'));
        $pdf->ajouterLigne('Diagnostic', 12.0, true);
        $pdf->ajouterLigne((string) ($c['diagnostic'] ?? '—'));
        $pdf->ajouterLigne('Traitement', 12.0, true);
        $pdf->ajouterLigne((string) ($c['traitement'] ?? '—'));
        $pdf->ajouterLigne('Observations', 12.0, true);
        $pdf->ajouterLigne((string) ($c['notes'] ?? '—'));
        $pdf->ajouterLigne('Remarque / suivi', 12.0, true);
        $pdf->ajouterLigne((string) ($c['remarque'] ?? '—'));
        $pdf->ajouterLigne('Rappel : ' . $this->dateLisible($c['rappel_date'] ?? null, false));
        $pdf->ajouterLigne('Prix de la consultation : ' . number_format((float) ($c['prix'] ?? 0), 2, ',', ' ') . ' Ar');

        $pdf->ajouterSeparateur();
        $pdf->ajouterLigne('Prescriptions et mode d\'administration', 13.0, true);

        $prescriptions = $this->prescriptionsFor($consultationId);

        if ($prescriptions === []) {
            $pdf->ajouterLigne('Aucune prescription.');
        } else {
            foreach ($prescriptions as $ligne) {
                $row = $ligne instanceof Collection ? $ligne->getData() : (array) $ligne;
                $pdf->ajouterLigne('- ' . (string) ($row['medicament_nom'] ?? '—'), 11.0, true);
                $pdf->ajouterLigne('  Dosage : ' . (string) ($row['dosage'] ?? '—')
                    . ' | Fréquence : ' . (string) ($row['frequence'] ?? '—')
                    . ' | Durée : ' . (string) ($row['duree'] ?? '—')
                    . ' | Quantité : ' . (string) ((int) ($row['quantite'] ?? 0)));
                $pdf->ajouterLigne('  Validation : ' . ((int) ($row['valide'] ?? 0) === 1 ? 'validée' : 'en attente'));
            }
        }

        $pdf->ajouterSeparateur();
        $pdf->ajouterLigne('Facture liée', 13.0, true);

        $facture = $this->db->fetchRow(
            'SELECT f.*, COALESCE((SELECT SUM(pa.montant) FROM paiements pa WHERE pa.facture_id = f.id), 0) AS montant_paye'
            . ' FROM factures f WHERE f.consultation_id = ? ORDER BY f.id DESC LIMIT 1',
            [$consultationId]
        );

        if (!($facture instanceof Collection)) {
            $pdf->ajouterLigne('Aucune facture liée à cette consultation.');
        } else {
            $f = $facture->getData();
            $modeCode = (string) ($f['mode_paiement'] ?? 'especes');
            $modeLibelle = Facture::MODES_PAIEMENT[$modeCode] ?? $modeCode;
            $total = (float) ($f['total'] ?? 0);
            $paye = (float) ($f['montant_paye'] ?? 0);
            $reste = max(0.0, round($total - $paye, 2));

            $pdf->ajouterLigne('Facture n° ' . (string) ($f['numero'] ?? '—')
                . ' — ' . $this->dateLisible($f['date_facture'] ?? null));
            $pdf->ajouterLigne('Mode de paiement : ' . $modeLibelle);

            $lignesFacture = $this->db->fetchAll(
                'SELECT description, quantite, prix_unitaire, total FROM lignes_facture WHERE facture_id = ? ORDER BY id ASC',
                [(int) ($f['id'] ?? 0)]
            );

            foreach ($lignesFacture as $ligneFacture) {
                $row = $ligneFacture instanceof Collection ? $ligneFacture->getData() : (array) $ligneFacture;
                $pdf->ajouterLigne('- ' . (string) ($row['description'] ?? '')
                    . ' x ' . (int) ($row['quantite'] ?? 0)
                    . ' : ' . number_format((float) ($row['total'] ?? 0), 2, ',', ' ') . ' Ar');
            }

            $pdf->ajouterLigne('Total : ' . number_format($total, 2, ',', ' ') . ' Ar'
                . ' | Payé : ' . number_format($paye, 2, ',', ' ') . ' Ar'
                . ' | Reste : ' . number_format($reste, 2, ',', ' ') . ' Ar');
        }

        $response = $this->app->response();
        $response->header('Content-Type', 'application/pdf');
        $response->header('Content-Disposition', 'attachment; filename="consultation-' . $consultationId . '.pdf"');
        $response->header('Cache-Control', 'no-store');
        $response->write($pdf->toString());
    }

    /**
     * Valide toutes les lignes de prescription d'une consultation (vétérinaire).
     *
     * @param string|int $id
     */
    public function validerPrescription($id): void
    {
        $consultationId = (int) $id;
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        if (!$this->peutPrescrire()) {
            $this->app->halt(403, 'Action réservée au vétérinaire.');
            return;
        }

        $consultation = new Consultation($this->db);
        $consultation->find($consultationId);

        if (!$consultation->isHydrated()) {
            $this->app->halt(404, 'Consultation introuvable.');
            return;
        }

        $nombre = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM prescriptions WHERE consultation_id = ? AND valide = 0',
            [$consultationId]
        );

        if ($nombre <= 0) {
            $this->setFlash('error', 'Aucune prescription à valider.');
            $this->app->redirect('/consultations/' . $consultationId);
            return;
        }

        $this->db->runQuery(
            'UPDATE prescriptions SET valide = 1 WHERE consultation_id = ?',
            [$consultationId]
        );

        $this->setFlash('success', 'Prescription validée.');

        $this->app->redirect('/consultations/' . $consultationId);
    }

    /**
     * Page de suivi des rendez-vous : liste filtrable par statut.
     */
    public function suiviRendezVous(): void
    {
        $query = $this->app->request()->query;
        $statut = trim((string) ($query->statut ?? 'tous'));

        if ($statut !== 'tous' && !array_key_exists($statut, Consultation::STATUTS)) {
            $statut = 'tous';
        }

        $sql = 'SELECT c.id, c.date_consultation, c.motif, c.statut,'
            . ' a.nom AS animal_nom, a.espece AS animal_espece,'
            . ' p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom,'
            . ' u.nom AS veterinaire_nom, u.prenom AS veterinaire_prenom'
            . ' FROM consultations c'
            . ' INNER JOIN animaux a ON a.id = c.animal_id'
            . ' INNER JOIN proprietaires p ON p.id = a.proprietaire_id'
            . ' LEFT JOIN utilisateurs u ON u.id = c.utilisateur_id';

        $params = [];

        if ($statut !== 'tous') {
            $sql .= ' WHERE c.statut = ?';
            $params[] = $statut;
        }

        $sql .= ' ORDER BY c.date_consultation DESC, c.id DESC';

        $this->app->render('consultations/suivi_rendez_vous', [
            'rendezVous' => $this->db->fetchAll($sql, $params),
            'statut' => $statut,
            'statuts' => Consultation::STATUTS,
            'statutsModifiables' => $this->statutsModifiables(),
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * Change le statut d'un rendez-vous / d'une consultation.
     *
     * Le vétérinaire (et l'administrateur) peut choisir tous les statuts.
     * Le secrétaire ne gère que les statuts administratifs : il ne peut pas
     * marquer une consultation « en cours » ou « terminé ».
     *
     * @param string|int $id
     */
    public function changerStatut($id): void
    {
        $consultationId = (int) $id;
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $consultation = new Consultation($this->db);
        $consultation->find($consultationId);

        if (!$consultation->isHydrated()) {
            $this->app->halt(404, 'Consultation introuvable.');
            return;
        }

        $statut = trim((string) ($data->statut ?? ''));

        if (!array_key_exists($statut, Consultation::STATUTS)) {
            $this->app->halt(400, 'Statut invalide.');
            return;
        }

        if (!array_key_exists($statut, $this->statutsModifiables())) {
            $this->app->halt(403, 'Action non autorisée pour votre rôle.');
            return;
        }

        $consultation->statut = $statut;
        $consultation->save();

        $this->setFlash('success', 'Statut du rendez-vous mis à jour.');

        $source = trim((string) ($data->source ?? ''));

        if ($source === 'fiche') {
            $this->app->redirect('/consultations/' . $consultationId);
            return;
        }

        $this->app->redirect('/consultations/suivi-rendez-vous');
    }

    /**
     * Formulaire d'ajout d'une consultation.
     */
    public function create(): void
    {
        if (!$this->peutPrescrire()) {
            $this->app->halt(403, 'Action réservée au vétérinaire.');
            return;
        }

        $this->renderForm('consultations/create', [
            'animal_nom' => '',
            'date_consultation' => date('Y-m-d\TH:i'),
            'motif' => '',
            'diagnostic' => '',
            'traitement' => '',
            'notes' => '',
            'symptomes' => '',
            'remarque' => '',
            'rappel_date' => '',
            'prix' => '0',
        ], []);
    }

    /**
     * Enregistre une nouvelle consultation pour l'utilisateur connecté.
     */
    public function store(): void
    {
        if (!$this->peutPrescrire()) {
            $this->app->halt(403, 'Action réservée au vétérinaire.');
            return;
        }

        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $utilisateur = $this->session->get('utilisateur');
        $utilisateurId = is_array($utilisateur) ? (int) ($utilisateur['id'] ?? 0) : 0;

        if ($utilisateurId <= 0) {
            $this->app->halt(403, 'Utilisateur non identifié.');
            return;
        }

        $values = $this->valuesFromRequest($data->getData());

        $animalId = $this->trouverAnimalParNom($values['animal_nom']);
        $values['animal_id'] = $animalId === null ? '' : (string) $animalId;

        $errors = $this->validate($values);

        if ($values['animal_nom'] === '') {
            unset($errors['animal_id']);
            $errors['animal_nom'] = "Écrivez le nom de l'animal.";
        } elseif ($animalId === null) {
            unset($errors['animal_id']);
            $errors['animal_nom'] = "Aucun animal ne porte ce nom.";
        }

        if ($errors !== []) {
            $this->renderForm('consultations/create', $values, $errors);
            return;
        }

        $consultation = new Consultation($this->db);
        $consultation->animal_id = (int) $values['animal_id'];
        $consultation->utilisateur_id = $utilisateurId;
        $consultation->date_consultation = $this->normalizeDate($values['date_consultation']);
        $consultation->motif = $values['motif'];
        $consultation->diagnostic = $values['diagnostic'] !== '' ? $values['diagnostic'] : null;
        $consultation->traitement = $values['traitement'] !== '' ? $values['traitement'] : null;
        $consultation->notes = $values['notes'] !== '' ? $values['notes'] : null;
        $consultation->symptomes = $values['symptomes'] !== '' ? $values['symptomes'] : null;
        $consultation->remarque = $values['remarque'] !== '' ? $values['remarque'] : null;
        $consultation->rappel_date = $values['rappel_date'] !== '' ? $values['rappel_date'] : null;
        $consultation->prix = (float) str_replace(',', '.', $values['prix']);
        $consultation->statut = Consultation::STATUT_EN_COURS;
        $consultation->save();

        $this->setFlash('success', 'Consultation ajoutée avec succès.');

        $this->app->redirect('/consultations/' . $consultation->id);
    }

    /**
     * Formulaire de modification d'une consultation.
     *
     * @param string|int $id
     */
    public function edit($id): void
    {
        if (!$this->peutPrescrire()) {
            $this->app->halt(403, 'Action réservée au vétérinaire.');
            return;
        }

        $consultation = new Consultation($this->db);
        $consultation->find((int) $id);

        if (!$consultation->isHydrated()) {
            $this->app->halt(404, 'Consultation introuvable.');
            return;
        }

        $this->renderForm(
            'consultations/edit',
            [
                'animal_id' => (string) $consultation->animal_id,
                'date_consultation' => $this->formatForInput((string) $consultation->date_consultation),
                'motif' => (string) $consultation->motif,
                'diagnostic' => (string) $consultation->diagnostic,
                'traitement' => (string) $consultation->traitement,
                'notes' => (string) $consultation->notes,
                'symptomes' => (string) $consultation->symptomes,
                'remarque' => (string) $consultation->remarque,
                'rappel_date' => (string) $consultation->rappel_date,
                'prix' => (string) $consultation->prix,
            ],
            [],
            (int) $id
        );
    }

    /**
     * Enregistre la modification d'une consultation.
     *
     * @param string|int $id
     */
    public function update($id): void
    {
        if (!$this->peutPrescrire()) {
            $this->app->halt(403, 'Action réservée au vétérinaire.');
            return;
        }

        $consultationId = (int) $id;
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $consultation = new Consultation($this->db);
        $consultation->find($consultationId);

        if (!$consultation->isHydrated()) {
            $this->app->halt(404, 'Consultation introuvable.');
            return;
        }

        $values = $this->valuesFromRequest($data->getData());

        $errors = $this->validate($values);

        if ($errors !== []) {
            $this->renderForm('consultations/edit', $values, $errors, $consultationId);
            return;
        }

        $consultation->animal_id = (int) $values['animal_id'];
        $consultation->date_consultation = $this->normalizeDate($values['date_consultation']);
        $consultation->motif = $values['motif'];
        $consultation->diagnostic = $values['diagnostic'] !== '' ? $values['diagnostic'] : null;
        $consultation->traitement = $values['traitement'] !== '' ? $values['traitement'] : null;
        $consultation->notes = $values['notes'] !== '' ? $values['notes'] : null;
        $consultation->symptomes = $values['symptomes'] !== '' ? $values['symptomes'] : null;
        $consultation->remarque = $values['remarque'] !== '' ? $values['remarque'] : null;
        $consultation->rappel_date = $values['rappel_date'] !== '' ? $values['rappel_date'] : null;
        $consultation->prix = (float) str_replace(',', '.', $values['prix']);
        $consultation->save();

        $this->setFlash('success', 'Consultation modifiée avec succès.');

        $this->app->redirect('/consultations/' . $consultationId);
    }

    /**
     * Supprime une consultation.
     *
     * @param string|int $id
     */
    public function destroy($id): void
    {
        if (!$this->peutPrescrire()) {
            $this->app->halt(403, 'Action réservée au vétérinaire.');
            return;
        }

        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $consultation = new Consultation($this->db);
        $consultation->find((int) $id);

        if (!$consultation->isHydrated()) {
            $this->app->halt(404, 'Consultation introuvable.');
            return;
        }

        $this->db->runQuery('DELETE FROM prescriptions WHERE consultation_id = ?', [(int) $id]);
        $consultation->delete();

        $this->setFlash('success', 'Consultation supprimée.');

        $this->app->redirect('/consultations');
    }

    private function findConsultation(int $consultationId): ?Collection
    {
        return $this->db->fetchRow(
            'SELECT c.*,'
            . ' a.nom AS animal_nom, a.espece AS animal_espece, a.race AS animal_race,'
            . ' p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom,'
            . ' p.telephone AS proprietaire_telephone, p.email AS proprietaire_email,'
            . ' u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom'
            . ' FROM consultations c'
            . ' INNER JOIN animaux a ON a.id = c.animal_id'
            . ' INNER JOIN proprietaires p ON p.id = a.proprietaire_id'
            . ' LEFT JOIN utilisateurs u ON u.id = c.utilisateur_id'
            . ' WHERE c.id = ?',
            [$consultationId]
        );
    }

    /**
     * Message à afficher une seule fois, après une redirection.
     *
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
     * @param array<string, string> $values
     * @param array<string, string> $errors
     */
    private function renderForm(string $template, array $values, array $errors, ?int $consultationId = null): void
    {
        $this->app->render($template, [
            'consultationId' => $consultationId,
            'animaux' => $this->db->fetchAll(
                'SELECT a.id, a.nom, a.espece, p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom'
                . ' FROM animaux a INNER JOIN proprietaires p ON p.id = a.proprietaire_id'
                . ' ORDER BY a.nom, a.id'
            ),
            'values' => $values,
            'errors' => $errors,
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, string>
     */
    private function valuesFromRequest(array $data): array
    {
        return [
            'animal_id' => trim((string) ($data['animal_id'] ?? '')),
            'animal_nom' => trim((string) ($data['animal_nom'] ?? '')),
            'date_consultation' => trim((string) ($data['date_consultation'] ?? '')),
            'motif' => trim((string) ($data['motif'] ?? '')),
            'diagnostic' => trim((string) ($data['diagnostic'] ?? '')),
            'traitement' => trim((string) ($data['traitement'] ?? '')),
            'notes' => trim((string) ($data['notes'] ?? '')),
            'symptomes' => trim((string) ($data['symptomes'] ?? '')),
            'remarque' => trim((string) ($data['remarque'] ?? '')),
            'rappel_date' => trim((string) ($data['rappel_date'] ?? '')),
            'prix' => trim((string) ($data['prix'] ?? '0')),
        ];
    }

    /**
     * @param array<string, string> $values
     *
     * @return array<string, string>
     */
    private function validate(array $values): array
    {
        $errors = [];

        if ($values['animal_id'] === '' || (int) $values['animal_id'] <= 0) {
            $errors['animal_id'] = 'Choisissez un animal.';
        } elseif ($this->animalExists((int) $values['animal_id']) === false) {
            $errors['animal_id'] = "Cet animal n'existe pas.";
        }

        if ($values['date_consultation'] === '') {
            $errors['date_consultation'] = 'La date de la consultation est obligatoire.';
        } elseif ($this->parseDate($values['date_consultation']) === null) {
            $errors['date_consultation'] = 'Date invalide.';
        }

        if ($values['motif'] === '') {
            $errors['motif'] = 'Le motif est obligatoire.';
        }

        if ($values['rappel_date'] !== '') {
            $dateRappel = DateTime::createFromFormat('Y-m-d', $values['rappel_date']);

            if ($dateRappel === false || $dateRappel->format('Y-m-d') !== $values['rappel_date']) {
                $errors['rappel_date'] = 'Date de rappel invalide (format attendu : AAAA-MM-JJ).';
            }
        }

        $prix = str_replace(',', '.', $values['prix']);
        if (!is_numeric($prix) || (float) $prix < 0) {
            $errors['prix'] = 'Le prix doit être un nombre positif ou zéro.';
        }

        return $errors;
    }

    /**
     * Retrouve un animal par son nom exact, sans tenir compte des majuscules.
     * Renvoie null si le nom est vide, inconnu ou porté par plusieurs animaux.
     */
    private function trouverAnimalParNom(string $nom): ?int
    {
        if ($nom === '') {
            return null;
        }

        $ids = $this->db->fetchAll(
            'SELECT id FROM animaux WHERE lower(nom) = lower(?)',
            [$nom]
        );

        if (count($ids) !== 1) {
            return null;
        }

        $ligne = $ids[0];
        $animal = is_array($ligne) ? $ligne : $ligne->getData();

        return (int) ($animal['id'] ?? 0);
    }

    private function animalExists(int $animalId): bool
    {
        $count = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM animaux WHERE id = ?',
            [$animalId]
        );

        return $count > 0;
    }

    /**
     * Neutralise les jokers LIKE pour qu'ils soient cherchés littéralement.
     */
    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    /**
     * Valide un filtre de date AAAA-MM-JJ et le renvoie, sinon null.
     *
     * @param mixed $value
     */
    private function dateFilter($value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        if ($value === '') {
            return null;
        }

        $date = DateTime::createFromFormat('Y-m-d', $value);

        if ($date === false || $date->format('Y-m-d') !== $value) {
            return null;
        }

        return $value;
    }

    /**
     * Convertit une date stockée en valeur pour un champ datetime-local.
     */
    private function formatForInput(string $value): string
    {
        $date = $this->parseDate($value);

        return $date === null ? str_replace(' ', 'T', $value) : $date->format('Y-m-d\TH:i');
    }

    private function normalizeDate(string $value): string
    {
        $date = $this->parseDate($value);

        return $date === null ? $value : $date->format('Y-m-d H:i:s');
    }

    /**
     * @param mixed $value
     */
    private function dateLisible($value, bool $avecHeure = true): string
    {
        if (!is_string($value) || trim($value) === '') {
            return '—';
        }

        $timestamp = strtotime($value);

        if ($timestamp === false) {
            return $value;
        }

        return date($avecHeure ? 'd/m/Y H:i' : 'd/m/Y', $timestamp);
    }

    private function parseDate(string $value): ?DateTime
    {
        $candidate = str_replace('T', ' ', trim($value));

        foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'] as $format) {
            $date = DateTime::createFromFormat($format, $candidate);

            if ($date !== false) {
                return $date;
            }
        }

        return null;
    }

    /**
     * Statuts que l'utilisateur connecté a le droit de choisir.
     *
     * @return array<string, string>
     */
    private function statutsModifiables(): array
    {
        $role = $this->roleUtilisateur();

        if (in_array($role, ['veterinaire', 'gestionnaire', 'admin', 'administrateur'], true)) {
            return Consultation::STATUTS;
        }

        return [];
    }

    private function roleUtilisateur(): string
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur)) {
            return '';
        }

        return strtolower(trim((string) ($utilisateur['role'] ?? '')));
    }

    /**
     * Le vétérinaire (et l'administrateur) valide les prescriptions.
     */
    private function peutPrescrire(): bool
    {
        return in_array(
            $this->roleUtilisateur(),
            ['veterinaire', 'gestionnaire', 'admin', 'administrateur'],
            true
        );
    }

    /**
     * Le vétérinaire et l'administrateur peuvent ajouter une ligne de
     * prescription. La validation reste réservée au vétérinaire.
     */
    private function peutAjouterPrescription(): bool
    {
        return in_array(
            $this->roleUtilisateur(),
            ['veterinaire', 'gestionnaire', 'admin', 'administrateur'],
            true
        );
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
     * Lignes de prescription d'une consultation.
     *
     * @return array<int, mixed>
     */
    private function prescriptionsFor(int $consultationId): array
    {
        return $this->db->fetchAll(
            'SELECT id, consultation_id, medicament_id, medicament_nom, dosage,'
            . ' frequence, duree, quantite, valide, date_creation'
            . ' FROM prescriptions WHERE consultation_id = ? ORDER BY id ASC',
            [$consultationId]
        );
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
