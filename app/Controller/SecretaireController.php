<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Consultation;
use App\Model\Medicament;
use App\Model\MouvementStock;
use App\Utils\Journal;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;

/**
 * Espace secrétariat : tableau de bord, clients et mouvements de stock.
 */
class SecretaireController
{
    private const LISTE_LIMITE = 8;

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
     * Tableau de bord du secrétariat : rendez-vous du jour, factures à
     * encaisser, rappels à venir et alertes de stock bas.
     */
    public function tableauBord(): void
    {
        $aujourdhui = date('Y-m-d');
        $maintenant = date('Y-m-d H:i:s');

        $impayees = $this->db->fetchRow(
            'SELECT COUNT(*) AS nb, COALESCE(SUM(reste), 0) AS reste FROM ('
            . ' SELECT f.total - COALESCE((SELECT SUM(pa.montant) FROM paiements pa WHERE pa.facture_id = f.id), 0) AS reste'
            . ' FROM factures f WHERE f.statut <> ?'
            . ') WHERE reste > 0.001',
            ['payee']
        );

        $this->app->render('secretaire/tableau_bord', [
            'rdvAujourdhui' => $this->compter(
                'SELECT COUNT(*) FROM consultations WHERE date(date_consultation) = ? AND statut <> ?',
                [$aujourdhui, Consultation::STATUT_ANNULE]
            ),
            'enAttente' => $this->compter(
                'SELECT COUNT(*) FROM consultations WHERE statut = ?',
                [Consultation::STATUT_EN_ATTENTE]
            ),
            'clients' => $this->compter(
                'SELECT COUNT(*) FROM proprietaires WHERE deleted_at IS NULL'
            ),
            'animaux' => $this->compter(
                'SELECT COUNT(*) FROM animaux WHERE deleted_at IS NULL'
            ),
            'facturesImpayees' => (int) ($impayees['nb'] ?? 0),
            'resteAEncaisser' => (float) ($impayees['reste'] ?? 0),
            'rdvJour' => $this->db->fetchAll(
                'SELECT c.id, c.date_consultation, c.motif, c.statut,'
                . ' a.nom AS animal_nom, a.espece AS animal_espece,'
                . ' p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom,'
                . ' p.telephone AS proprietaire_telephone,'
                . ' u.nom AS veterinaire_nom, u.prenom AS veterinaire_prenom'
                . ' FROM consultations c'
                . ' INNER JOIN animaux a ON a.id = c.animal_id'
                . ' INNER JOIN proprietaires p ON p.id = a.proprietaire_id'
                . ' LEFT JOIN utilisateurs u ON u.id = c.utilisateur_id'
                . ' WHERE date(c.date_consultation) = ?'
                . ' ORDER BY c.date_consultation ASC, c.id ASC',
                [$aujourdhui]
            ),
            'facturesAEncaisser' => $this->db->fetchAll(
                'SELECT f.id, f.numero, f.date_facture, f.total, f.statut,'
                . ' p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom,'
                . ' COALESCE((SELECT SUM(pa.montant) FROM paiements pa WHERE pa.facture_id = f.id), 0) AS montant_paye,'
                . ' f.total - COALESCE((SELECT SUM(pa.montant) FROM paiements pa WHERE pa.facture_id = f.id), 0) AS reste_a_payer'
                . ' FROM factures f'
                . ' LEFT JOIN proprietaires p ON p.id = f.proprietaire_id'
                . ' WHERE f.statut <> ?'
                . ' AND (f.total - COALESCE((SELECT SUM(pa.montant) FROM paiements pa WHERE pa.facture_id = f.id), 0)) > 0.001'
                . ' ORDER BY f.date_facture DESC, f.id DESC'
                . ' LIMIT ' . self::LISTE_LIMITE,
                ['payee']
            ),
            'stockBas' => $this->db->fetchAll(
                'SELECT id, nom, quantite, seuil_alerte'
                . ' FROM medicaments'
                . ' WHERE deleted_at IS NULL AND quantite <= seuil_alerte'
                . ' ORDER BY quantite ASC, nom ASC'
                . ' LIMIT ' . self::LISTE_LIMITE
            ),
            'rappels' => $this->db->fetchAll(
                'SELECT c.id, c.rappel_date, c.remarque,'
                . ' a.nom AS animal_nom, a.espece AS animal_espece,'
                . ' p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom,'
                . ' p.telephone AS proprietaire_telephone'
                . ' FROM consultations c'
                . ' INNER JOIN animaux a ON a.id = c.animal_id'
                . ' INNER JOIN proprietaires p ON p.id = a.proprietaire_id'
                . ' WHERE c.rappel_date IS NOT NULL AND c.rappel_date <> \'\''
                . ' AND c.rappel_date >= ?'
                . ' ORDER BY c.rappel_date ASC, c.id ASC'
                . ' LIMIT ' . self::LISTE_LIMITE,
                [$aujourdhui]
            ),
            'statuts' => Consultation::STATUTS,
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * Liste des clients (propriétaires) avec leurs animaux.
     */
    public function clients(): void
    {
        $query = $this->app->request()->query->getData();
        $recherche = trim((string) ($query['q'] ?? ''));
        $statut = trim((string) ($query['statut'] ?? 'tous'));

        if (!in_array($statut, ['tous', 'paye', 'impaye'], true)) {
            $statut = 'tous';
        }

        $totalFactureExpr = '(SELECT COALESCE(SUM(f.total), 0) FROM factures f WHERE f.proprietaire_id = p.id)';
        $totalPayeExpr = '(SELECT COALESCE(SUM(pa.montant), 0) FROM paiements pa INNER JOIN factures f2 ON f2.id = pa.facture_id WHERE f2.proprietaire_id = p.id)';

        $sql = 'SELECT q.* FROM ('
            . 'SELECT p.id, p.nom, p.prenom, p.telephone, p.email, p.adresse, p.date_creation,'
            . ' (SELECT COUNT(*) FROM animaux a WHERE a.proprietaire_id = p.id AND a.deleted_at IS NULL) AS nb_animaux,'
            . ' (SELECT GROUP_CONCAT(a.nom, \', \') FROM animaux a WHERE a.proprietaire_id = p.id AND a.deleted_at IS NULL) AS animaux_noms,'
            . ' (SELECT COUNT(*) FROM factures f WHERE f.proprietaire_id = p.id) AS nb_factures,'
            . ' (SELECT COUNT(*) FROM consultations c INNER JOIN animaux a2 ON a2.id = c.animal_id WHERE a2.proprietaire_id = p.id) AS nb_visites,'
            . ' ' . $totalFactureExpr . ' AS total_facture,'
            . ' ' . $totalPayeExpr . ' AS total_paye,'
            . ' ' . $totalFactureExpr . ' - ' . $totalPayeExpr . ' AS reste_a_payer'
            . ' FROM proprietaires p'
            . ' WHERE p.deleted_at IS NULL';

        $params = [];

        if ($recherche !== '') {
            $motCle = '%' . $this->escapeLike($recherche) . '%';
            $sql .= " AND (p.nom LIKE ? ESCAPE '\\' OR p.prenom LIKE ? ESCAPE '\\'"
                . " OR p.telephone LIKE ? ESCAPE '\\' OR p.email LIKE ? ESCAPE '\\')";
            $params = [$motCle, $motCle, $motCle, $motCle];
        }

        $sql .= ') q';

        if ($statut === 'impaye') {
            $sql .= ' WHERE q.reste_a_payer > 0.001';
        } elseif ($statut === 'paye') {
            $sql .= ' WHERE q.nb_factures > 0 AND q.reste_a_payer <= 0.001';
        }

        $sql .= ' ORDER BY q.nom ASC, q.prenom ASC, q.id ASC';

        $this->app->render('secretaire/clients', [
            'clients' => $this->db->fetchAll($sql, $params),
            'recherche' => $recherche,
            'statut' => $statut,
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * Historique global des mouvements de stock, avec filtre par médicament
     * et par type.
     */
    public function mouvementsStock(): void
    {
        $query = $this->app->request()->query->getData();
        $medicamentId = trim((string) ($query['medicament_id'] ?? ''));
        $type = trim((string) ($query['type'] ?? ''));

        $this->renderMouvements(null, [
            'medicament_id' => '',
            'type' => 'entree',
            'quantite' => '1',
        ], $medicamentId, $type);
    }

    /**
     * Enregistre une entrée ou une sortie de stock depuis la page des
     * mouvements.
     */
    public function enregistrerMouvement(): void
    {
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $medicamentIdRaw = trim((string) ($data->medicament_id ?? ''));
        $type = trim((string) ($data->type ?? ''));
        $quantiteRaw = trim((string) ($data->quantite ?? ''));

        $values = [
            'medicament_id' => $medicamentIdRaw,
            'type' => $type,
            'quantite' => $quantiteRaw,
        ];

        if (!ctype_digit($medicamentIdRaw)) {
            $this->renderMouvements('Choisissez un médicament.', $values);
            return;
        }

        $medicamentRow = $this->db->fetchRow(
            'SELECT * FROM medicaments WHERE id = ? AND deleted_at IS NULL',
            [(int) $medicamentIdRaw]
        );

        if (!($medicamentRow instanceof Collection)) {
            $this->renderMouvements('Médicament introuvable.', $values);
            return;
        }

        if (!in_array($type, ['entree', 'sortie'], true)) {
            $this->renderMouvements('Choisissez le type de mouvement : entrée ou sortie.', $values);
            return;
        }

        if (!ctype_digit($quantiteRaw) || (int) $quantiteRaw <= 0) {
            $this->renderMouvements('La quantité doit être un nombre entier supérieur à zéro.', $values);
            return;
        }

        $quantite = (int) $quantiteRaw;
        $medicamentData = $medicamentRow->getData();
        $stockActuel = (int) ($medicamentData['quantite'] ?? 0);

        if ($type === 'sortie' && $quantite > $stockActuel) {
            $this->renderMouvements(
                'Sortie impossible : le stock actuel est de ' . $stockActuel . '.',
                $values
            );
            return;
        }

        $utilisateurId = $this->utilisateurId();

        if ($utilisateurId === null) {
            $this->app->halt(403, 'Utilisateur non connecté.');
            return;
        }

        $mouvement = new MouvementStock($this->db);
        $mouvement->medicament_id = (int) $medicamentIdRaw;
        $mouvement->type = $type;
        $mouvement->quantite = $quantite;
        $mouvement->date_mouvement = date('Y-m-d H:i:s');
        $mouvement->utilisateur_id = $utilisateurId;
        $mouvement->save();

        $medicament = new Medicament($this->db);
        $medicament->find((int) $medicamentIdRaw);
        $medicament->quantite = $type === 'entree'
            ? $stockActuel + $quantite
            : $stockActuel - $quantite;
        $medicament->save();

        Journal::noter(
            $this->db,
            $utilisateurId,
            Journal::ACTION_CREATION,
            'mouvement_stock',
            (int) $mouvement->id,
            'Médicament : ' . (string) ($medicamentData['nom'] ?? '')
                . ' — ' . ($type === 'entree' ? 'entrée' : 'sortie')
                . ' de ' . $quantite
        );

        $this->setFlash(
            'success',
            $type === 'entree' ? 'Entrée de stock enregistrée.' : 'Sortie de stock enregistrée.'
        );

        $this->app->redirect('/stock/mouvements');
    }

    /**
     * @param array{medicament_id: string, type: string, quantite: string} $values
     */
    private function renderMouvements(
        ?string $error,
        array $values,
        string $medicamentId = '',
        string $type = ''
    ): void {
        if ($medicamentId !== '' && !ctype_digit($medicamentId)) {
            $medicamentId = '';
        }

        if (!in_array($type, ['entree', 'sortie'], true)) {
            $type = '';
        }

        $sql = 'SELECT m.id, m.type, m.quantite, m.date_mouvement, m.medicament_id,'
            . ' med.nom AS medicament_nom,'
            . ' u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom'
            . ' FROM mouvements_stock m'
            . ' INNER JOIN medicaments med ON med.id = m.medicament_id'
            . ' LEFT JOIN utilisateurs u ON u.id = m.utilisateur_id';

        $conditions = [];
        $params = [];

        if ($medicamentId !== '') {
            $conditions[] = 'm.medicament_id = ?';
            $params[] = (int) $medicamentId;
        }

        if ($type !== '') {
            $conditions[] = 'm.type = ?';
            $params[] = $type;
        }

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY m.date_mouvement DESC, m.id DESC';

        $this->app->render('secretaire/mouvements_stock', [
            'mouvements' => $this->db->fetchAll($sql, $params),
            'medicaments' => $this->db->fetchAll(
                'SELECT id, nom, quantite FROM medicaments WHERE deleted_at IS NULL ORDER BY nom ASC, id ASC'
            ),
            'medicamentId' => $medicamentId,
            'type' => $type,
            'values' => $values,
            'error' => $error,
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * @param list<mixed> $parametres
     */
    private function compter(string $sql, array $parametres = []): int
    {
        return (int) $this->db->fetchField($sql, $parametres);
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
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
