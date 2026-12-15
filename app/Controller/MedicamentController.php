<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Medicament;
use App\Model\MouvementStock;
use App\Utils\Journal;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;

/**
 * Stock de médicaments : liste, ajout, fiche, modification, suppression
 * et mouvements d'entrée / sortie.
 */
class MedicamentController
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

    /**
     * Liste des médicaments, avec alerte pour les stocks bas.
     */
    public function index(): void
    {
        $query = $this->app->request()->query->getData();
        $search = trim((string) ($query['q'] ?? ''));
        $alerteBas = ($query['alerte'] ?? '') === 'bas';

        // Les médicaments de la corbeille restent hors de la liste.
        $sql = 'SELECT * FROM medicaments WHERE deleted_at IS NULL';
        $params = [];

        // Filtre « stock bas » : la quantité a atteint ou passé son seuil.
        if ($alerteBas) {
            $sql .= ' AND quantite <= seuil_alerte';
        }

        if ($search !== '') {
            $pattern = '%' . $this->escapeLike($search) . '%';

            $sql .= " AND (nom LIKE ? ESCAPE '\\'"
                . " OR description LIKE ? ESCAPE '\\')";

            $params = [$pattern, $pattern];
        }

        $sql .= ' ORDER BY nom ASC, id ASC';

        // Médicaments prescrits par le vétérinaire mais absents du stock :
        // le secrétariat les ajoute à la liste des médicaments.
        $aAjouter = $this->db->fetchAll(
            'SELECT DISTINCT p.medicament_nom FROM prescriptions p'
            . ' WHERE p.medicament_id IS NULL'
            . ' AND NOT EXISTS ('
            . '   SELECT 1 FROM medicaments m'
            . '   WHERE m.deleted_at IS NULL AND LOWER(m.nom) = LOWER(p.medicament_nom)'
            . ' )'
            . ' ORDER BY p.medicament_nom ASC'
        );

        $this->app->render('medicaments/index', [
            'medicaments' => $this->db->fetchAll($sql, $params),
            'aAjouter' => $aAjouter,
            'peutGererStock' => $this->peutGererStock(),
            'search' => $search,
            'alerteBas' => $alerteBas,
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * Formulaire d'ajout d'un médicament.
     */
    public function create(): void
    {
        if (!$this->peutGererStock()) {
            $this->app->halt(403, 'Action réservée au secrétariat.');
            return;
        }

        $query = $this->app->request()->query->getData();
        $nom = trim((string) ($query['nom'] ?? ''));

        $this->renderForm('medicaments/create', [
            'nom' => $nom,
            'description' => '',
            'quantite' => '0',
            'seuil_alerte' => '0',
            'prix' => '0',
        ], []);
    }

    /**
     * Enregistre un nouveau médicament.
     */
    public function store(): void
    {
        if (!$this->peutGererStock()) {
            $this->app->halt(403, 'Action réservée au secrétariat.');
            return;
        }

        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $values = $this->valuesFromRequest($data);
        $errors = $this->validate($values);

        if ($errors !== []) {
            $this->renderForm('medicaments/create', $values, $errors);
            return;
        }

        $medicament = new Medicament($this->db);
        $this->hydrate($medicament, $values);
        $medicament->save();

        $medicamentId = (int) $medicament->id;

        Journal::noter(
            $this->db,
            $this->utilisateurId(),
            Journal::ACTION_CREATION,
            'medicament',
            $medicamentId,
            'Médicament : ' . $values['nom']
                . ' — quantité ' . $values['quantite']
                . ', seuil ' . $values['seuil_alerte']
                . ', prix ' . $values['prix']
        );

        $this->setFlash('success', 'Médicament ajouté avec succès.');

        $this->app->redirect('/medicaments/' . $medicamentId);
    }

    /**
     * Fiche d'un médicament : stock, alerte et historique des mouvements.
     *
     * @param string|int $id
     */
    public function show($id): void
    {
        $this->renderShow((int) $id, null);
    }

    /**
     * Formulaire de modification d'un médicament.
     *
     * @param string|int $id
     */
    public function edit($id): void
    {
        if (!$this->peutGererStock()) {
            $this->app->halt(403, 'Action réservée au secrétariat.');
            return;
        }

        $medicament = $this->trouverActif((int) $id);

        if ($medicament === null) {
            $this->app->halt(404, 'Médicament introuvable.');
            return;
        }

        $this->renderForm('medicaments/edit', $this->valuesFromMedicament($medicament), [], $medicament);
    }

    /**
     * Enregistre la modification d'un médicament.
     *
     * @param string|int $id
     */
    public function update($id): void
    {
        if (!$this->peutGererStock()) {
            $this->app->halt(403, 'Action réservée au secrétariat.');
            return;
        }

        $medicamentId = (int) $id;
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $medicament = $this->trouverActif($medicamentId);

        if ($medicament === null) {
            $this->app->halt(404, 'Médicament introuvable.');
            return;
        }

        $values = $this->valuesFromRequest($data);
        $errors = $this->validate($values);

        if ($errors !== []) {
            $this->renderForm('medicaments/edit', $values, $errors, $medicament);
            return;
        }

        $avant = $this->valuesFromMedicament($medicament);
        $this->hydrate($medicament, $values);
        $medicament->save();

        $modifications = [];

        foreach (['nom' => 'nom', 'quantite' => 'quantité', 'seuil_alerte' => 'seuil d\'alerte', 'prix' => 'prix', 'description' => 'description'] as $cle => $libelle) {
            if ($avant[$cle] !== $values[$cle]) {
                $modifications[] = $libelle;
            }
        }

        $details = 'Médicament : ' . $values['nom'];

        if ($modifications !== []) {
            $details .= ' — champs modifiés : ' . implode(', ', $modifications);
        }

        Journal::noter(
            $this->db,
            $this->utilisateurId(),
            Journal::ACTION_MODIFICATION,
            'medicament',
            $medicamentId,
            $details
        );

        $this->setFlash('success', 'Médicament modifié avec succès.');

        $this->app->redirect('/medicaments/' . $medicamentId);
    }

    /**
     * Déplace un médicament dans la corbeille (suppression logique).
     *
     * @param string|int $id
     */
    public function destroy($id): void
    {
        if (!$this->peutGererStock()) {
            $this->app->halt(403, 'Action réservée au secrétariat.');
            return;
        }

        $medicamentId = (int) $id;
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $medicament = $this->trouverActif($medicamentId);

        if ($medicament === null) {
            $this->app->halt(404, 'Médicament introuvable.');
            return;
        }

        $medicament->deleted_at = date('Y-m-d H:i:s');
        $medicament->save();

        Journal::noter(
            $this->db,
            $this->utilisateurId(),
            Journal::ACTION_CORBEILLE,
            'medicament',
            $medicamentId,
            'Médicament : ' . (string) $medicament->nom
        );

        $this->setFlash('success', 'Médicament déplacé dans la corbeille.');

        $this->app->redirect('/medicaments');
    }

    /**
     * Restaure un médicament depuis la corbeille.
     *
     * @param string|int $id
     */
    public function restaurer($id): void
    {
        $medicamentId = (int) $id;
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $medicament = new Medicament($this->db);
        $medicament->find($medicamentId);

        if (!$medicament->isHydrated() || $medicament->deleted_at === null) {
            $this->app->halt(404, 'Médicament introuvable dans la corbeille.');
            return;
        }

        $medicament->deleted_at = null;
        $medicament->save();

        Journal::noter(
            $this->db,
            $this->utilisateurId(),
            Journal::ACTION_RESTAURATION,
            'medicament',
            $medicamentId,
            'Médicament : ' . (string) $medicament->nom
        );

        $this->setFlash('success', 'Médicament restauré.');

        $this->app->redirect('/corbeille?type=medicaments');
    }

    /**
     * Suppression définitive, réservée à l'administrateur.
     * Refusée si des mouvements de stock existent.
     *
     * @param string|int $id
     */
    public function supprimerDefinitivement($id): void
    {
        $medicamentId = (int) $id;
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        if (!$this->estAdministrateur()) {
            $this->app->halt(403, 'Action réservée à l\'administrateur.');
            return;
        }

        $medicament = new Medicament($this->db);
        $medicament->find($medicamentId);

        if (!$medicament->isHydrated() || $medicament->deleted_at === null) {
            $this->app->halt(404, 'Médicament introuvable dans la corbeille.');
            return;
        }

        $mouvements = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM mouvements_stock WHERE medicament_id = ?',
            [$medicamentId]
        );

        if ($mouvements > 0) {
            $this->app->halt(
                409,
                'Suppression définitive impossible : ce médicament possède '
                . $mouvements
                . ' mouvement(s) de stock enregistré(s).'
            );
            return;
        }

        $nomMedicament = (string) $medicament->nom;
        $medicament->delete();

        Journal::noter(
            $this->db,
            $this->utilisateurId(),
            Journal::ACTION_SUPPRESSION_DEFINITIVE,
            'medicament',
            $medicamentId,
            'Médicament : ' . $nomMedicament
        );

        $this->setFlash('success', 'Médicament supprimé définitivement.');

        $this->app->redirect('/corbeille?type=medicaments');
    }

    /**
     * Enregistre une entrée ou une sortie de stock.
     *
     * @param string|int $id
     */
    public function ajouterMouvement($id): void
    {
        if (!$this->peutGererStock()) {
            $this->app->halt(403, 'Action réservée au secrétariat.');
            return;
        }

        $medicamentId = (int) $id;
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $medicament = $this->trouverActif($medicamentId);

        if ($medicament === null) {
            $this->app->halt(404, 'Médicament introuvable.');
            return;
        }

        $type = (string) ($data->type ?? '');
        $quantite = (int) ($data->quantite ?? 0);

        if (!in_array($type, ['entree', 'sortie'], true)) {
            $this->renderShow($medicamentId, 'Choisissez le type de mouvement : entrée ou sortie.');
            return;
        }

        if ($quantite <= 0) {
            $this->renderShow($medicamentId, 'La quantité doit être un nombre entier supérieur à zéro.');
            return;
        }

        $stockActuel = (int) $medicament->quantite;

        if ($type === 'sortie' && $quantite > $stockActuel) {
            $this->renderShow(
                $medicamentId,
                'Sortie impossible : le stock actuel est de ' . $stockActuel . '.'
            );
            return;
        }

        $utilisateur = $this->session->get('utilisateur');
        $utilisateurId = is_array($utilisateur) && isset($utilisateur['id'])
            ? (int) $utilisateur['id']
            : 0;

        if ($utilisateurId <= 0) {
            $this->app->halt(403, 'Utilisateur non connecté.');
            return;
        }

        $nouveauStock = $type === 'entree'
            ? $stockActuel + $quantite
            : $stockActuel - $quantite;

        $mouvement = new MouvementStock($this->db);
        $mouvement->medicament_id = $medicamentId;
        $mouvement->type = $type;
        $mouvement->quantite = $quantite;
        $mouvement->date_mouvement = date('Y-m-d H:i:s');
        $mouvement->utilisateur_id = $utilisateurId;
        $mouvement->save();

        $medicament->quantite = $nouveauStock;
        $medicament->save();

        $this->setFlash(
            'success',
            $type === 'entree' ? 'Entrée de stock enregistrée.' : 'Sortie de stock enregistrée.'
        );

        $this->app->redirect('/medicaments/' . $medicamentId);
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

    private function renderShow(int $medicamentId, ?string $error): void
    {
        $medicament = $this->db->fetchRow(
            'SELECT * FROM medicaments WHERE id = ?',
            [$medicamentId]
        );

        if ($medicament === null) {
            $this->app->halt(404, 'Médicament introuvable.');
            return;
        }

        $this->app->render('medicaments/show', [
            'medicament' => $medicament,
            'mouvements' => $this->db->fetchAll(
                'SELECT m.id, m.type, m.quantite, m.date_mouvement,'
                . ' u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom'
                . ' FROM mouvements_stock m'
                . ' INNER JOIN utilisateurs u ON u.id = m.utilisateur_id'
                . ' WHERE m.medicament_id = ?'
                . ' ORDER BY m.date_mouvement DESC, m.id DESC',
                [$medicamentId]
            ),
            'error' => $error,
            'peutGererStock' => $this->peutGererStock(),
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * @param array{nom: string, description: string, quantite: string, seuil_alerte: string, prix: string} $values
     * @param array<string, string>                                                                        $errors
     */
    private function renderForm(string $template, array $values, array $errors, ?Medicament $medicament = null): void
    {
        $this->app->render($template, [
            'medicament' => $medicament,
            'values' => $values,
            'errors' => $errors,
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * @return array{nom: string, description: string, quantite: string, seuil_alerte: string, prix: string}
     */
    private function valuesFromRequest(Collection $data): array
    {
        return [
            'nom' => trim((string) ($data->nom ?? '')),
            'description' => trim((string) ($data->description ?? '')),
            'quantite' => trim((string) ($data->quantite ?? '')),
            'seuil_alerte' => trim((string) ($data->seuil_alerte ?? '')),
            'prix' => trim((string) ($data->prix ?? '')),
        ];
    }

    /**
     * @return array{nom: string, description: string, quantite: string, seuil_alerte: string, prix: string}
     */
    private function valuesFromMedicament(Medicament $medicament): array
    {
        return [
            'nom' => (string) $medicament->nom,
            'description' => (string) $medicament->description,
            'quantite' => (string) $medicament->quantite,
            'seuil_alerte' => (string) $medicament->seuil_alerte,
            'prix' => (string) $medicament->prix,
        ];
    }

    /**
     * @param array{nom: string, description: string, quantite: string, seuil_alerte: string, prix: string} $values
     */
    private function hydrate(Medicament $medicament, array $values): void
    {
        $medicament->nom = $values['nom'];
        $medicament->description = $values['description'] !== '' ? $values['description'] : null;
        $medicament->quantite = (int) $values['quantite'];
        $medicament->seuil_alerte = (int) $values['seuil_alerte'];
        $medicament->prix = (float) $values['prix'];
    }

    /**
     * @param array{nom: string, description: string, quantite: string, seuil_alerte: string, prix: string} $values
     *
     * @return array<string, string>
     */
    private function validate(array $values): array
    {
        $errors = [];

        if ($values['nom'] === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        }

        if ($this->estEntierPositif($values['quantite']) === false) {
            $errors['quantite'] = 'La quantité doit être un nombre entier positif ou zéro.';
        }

        if ($this->estEntierPositif($values['seuil_alerte']) === false) {
            $errors['seuil_alerte'] = 'Le seuil d\'alerte doit être un nombre entier positif ou zéro.';
        }

        if ($this->estPrixValide($values['prix']) === false) {
            $errors['prix'] = 'Le prix doit être un nombre positif ou zéro.';
        }

        return $errors;
    }

    private function estEntierPositif(string $valeur): bool
    {
        return preg_match('/^[0-9]+$/', $valeur) === 1;
    }

    private function estPrixValide(string $valeur): bool
    {
        if (preg_match('/^[0-9]+([.,][0-9]{1,2})?$/', $valeur) !== 1) {
            return false;
        }

        return (float) str_replace(',', '.', $valeur) >= 0.0;
    }

    /**
     * Neutralise les jokers LIKE pour qu'ils soient cherchés littéralement.
     */
    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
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

    /**
     * Médicament actif (hors corbeille), ou null.
     */
    private function trouverActif(int $medicamentId): ?Medicament
    {
        $medicament = new Medicament($this->db);
        $medicament->find($medicamentId);

        if (!$medicament->isHydrated() || $medicament->deleted_at !== null) {
            return null;
        }

        return $medicament;
    }

    private function utilisateurId(): ?int
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur) || !isset($utilisateur['id'])) {
            return null;
        }

        return (int) $utilisateur['id'];
    }

    private function estAdministrateur(): bool
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur) || !isset($utilisateur['role'])) {
            return false;
        }

        return in_array($utilisateur['role'], ['admin', 'administrateur'], true);
    }

    private function roleUtilisateur(): string
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur) || !isset($utilisateur['role'])) {
            return '';
        }

        return strtolower(trim((string) $utilisateur['role']));
    }

    /**
     * Le secrétariat (et l'administrateur) gère le stock de médicaments.
     * Le vétérinaire consulte la liste mais n'ajoute pas de stock.
     */
    private function peutGererStock(): bool
    {
        return in_array(
            $this->roleUtilisateur(),
            ['secretaire', 'gestionnaire', 'admin', 'administrateur'],
            true
        );
    }
}
