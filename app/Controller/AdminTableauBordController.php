<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/**
 * Tableau de bord de la partie Administration.
 *
 * Réservé à l'administrateur : comptes, journal des actions, activité des
 * consultations, animaux par espèce et stock en alerte.
 */
class AdminTableauBordController
{
    private const DERNIERES_ACTIONS = 8;
    private const DERNIERS_COMPTES = 5;
    private const MOIS_AFFICHES = 6;

    /** Nombre de jours pour la fenêtre « activité récente ». */
    private const FENETRE_JOURS = 7;

    /** Couleurs du diagramme rond, une par rôle. */
    private const COULEURS_ROLES = [
        'utilisateur' => '#c9b39f',
        'gestionnaire' => '#a9784f',
        'administrateur' => '#6b4226',
    ];

    /** Libellés courts des mois, pour l'axe du diagramme. */
    private const MOIS_COURTS = [
        '01' => 'janv.',
        '02' => 'févr.',
        '03' => 'mars',
        '04' => 'avr.',
        '05' => 'mai',
        '06' => 'juin',
        '07' => 'juil.',
        '08' => 'août',
        '09' => 'sept.',
        '10' => 'oct.',
        '11' => 'nov.',
        '12' => 'déc.',
    ];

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
     * Affiche le tableau de bord admin.
     */
    public function index(): void
    {
        if (!$this->refuserSiNonAdministrateur()) {
            return;
        }

        $parRole = $this->comptesParRole();
        $totalComptes = array_sum($parRole);
        $repartition = $this->repartitionRoles($parRole, $totalComptes);

        $totalActions = $this->compterActions();
        $actionsRecentes = $this->compterActionsDepuis($this->limiteFenetre());

        $totalConsultations = $this->compter('SELECT COUNT(*) AS total FROM consultations', []);
        $totalAnimaux = $this->compter(
            'SELECT COUNT(*) AS total FROM animaux WHERE deleted_at IS NULL',
            []
        );

        $this->app->render('admin/tableau_bord', [
            'totalComptes' => $totalComptes,
            'comptesParRole' => $parRole,
            'repartitionRoles' => $repartition,
            'donutRoles' => $this->donutRoles($repartition, $totalComptes),
            'totalActions' => $totalActions,
            'actionsRecentes' => $actionsRecentes,
            'pourcentageActionsRecentes' => $this->pourcentage($actionsRecentes, $totalActions),
            'connexionsRecentes' => $this->compterConnexionsDepuis($this->limiteFenetre()),
            'totalConsultations' => $totalConsultations,
            'totalAnimaux' => $totalAnimaux,
            'consultationsParMois' => $this->consultationsParMois($totalConsultations),
            'animauxParEspece' => $this->animauxParEspece($totalAnimaux),
            'consultationsParVeterinaire' => $this->consultationsParVeterinaire($totalConsultations),
            'dernieresActions' => $this->dernieresActions(),
            'derniersComptes' => $this->derniersComptes(),
            'stockEnAlerte' => $this->stockEnAlerte(),
            'fenetreJours' => self::FENETRE_JOURS,
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * Nombre de comptes par rôle normalisé.
     *
     * @return array{utilisateur: int, gestionnaire: int, administrateur: int}
     */
    private function comptesParRole(): array
    {
        $comptes = [
            'utilisateur' => 0,
            'gestionnaire' => 0,
            'administrateur' => 0,
        ];

        $lignes = $this->db->fetchAll(
            'SELECT CASE LOWER(role)'
            . " WHEN 'veterinaire' THEN 'gestionnaire'"
            . " WHEN 'admin' THEN 'administrateur'"
            . ' ELSE LOWER(role) END AS role_normalise,'
            . ' COUNT(*) AS total'
            . ' FROM utilisateurs GROUP BY role_normalise'
        );

        foreach ($lignes as $ligne) {
            $role = (string) ($ligne['role_normalise'] ?? '');

            if (array_key_exists($role, $comptes)) {
                $comptes[$role] = (int) ($ligne['total'] ?? 0);
            }
        }

        return $comptes;
    }

    /**
     * Répartition des comptes par rôle, avec le pourcentage de chaque rôle.
     *
     * @param array{utilisateur: int, gestionnaire: int, administrateur: int} $parRole
     * @return array<int, array{code: string, libelle: string, total: int, pourcentage: float}>
     */
    private function repartitionRoles(array $parRole, int $total): array
    {
        $libelles = [
            'utilisateur' => 'Utilisateur',
            'gestionnaire' => 'Gestionnaire',
            'administrateur' => 'Administrateur',
        ];

        $repartition = [];

        foreach ($parRole as $code => $nombre) {
            $repartition[] = [
                'code' => (string) $code,
                'libelle' => $libelles[$code] ?? (string) $code,
                'total' => $nombre,
                'pourcentage' => $this->pourcentage($nombre, $total),
            ];
        }

        return $repartition;
    }

    /**
     * Diagramme rond (conic-gradient) de la répartition des rôles.
     *
     * @param array<int, array{code: string, libelle: string, total: int, pourcentage: float}> $repartition
     */
    private function donutRoles(array $repartition, int $total): string
    {
        if ($total <= 0) {
            return 'conic-gradient(#f3eee7 0% 100%)';
        }

        $parts = [];
        $depart = 0.0;
        $dernier = $this->dernierRolePresent($repartition);

        foreach ($repartition as $role) {
            if ($role['total'] <= 0) {
                continue;
            }

            $fin = $role['code'] === $dernier
                ? 100.0
                : $depart + $role['pourcentage'];

            $parts[] = (self::COULEURS_ROLES[$role['code']] ?? '#a9784f')
                . ' ' . round($depart, 1) . '% ' . round($fin, 1) . '%';

            $depart = $fin;
        }

        if ($parts === []) {
            return 'conic-gradient(#f3eee7 0% 100%)';
        }

        return 'conic-gradient(' . implode(', ', $parts) . ')';
    }

    /**
     * Code du dernier rôle qui a au moins un compte.
     *
     * @param array<int, array{code: string, libelle: string, total: int, pourcentage: float}> $repartition
     */
    private function dernierRolePresent(array $repartition): string
    {
        $dernier = '';

        foreach ($repartition as $role) {
            if ($role['total'] > 0) {
                $dernier = $role['code'];
            }
        }

        return $dernier;
    }

    /**
     * Consultations des 6 derniers mois actifs, les plus récents d'abord.
     *
     * @return array<int, array{libelle: string, total: int, pourcentage: float}>
     */
    private function consultationsParMois(int $total): array
    {
        $lignes = $this->db->fetchAll(
            "SELECT substr(date_consultation, 1, 7) AS mois, COUNT(*) AS total"
            . ' FROM consultations'
            . ' GROUP BY mois'
            . ' ORDER BY mois DESC'
            . ' LIMIT ' . self::MOIS_AFFICHES
        );

        $resultat = [];

        foreach ($lignes as $ligne) {
            $mois = (string) ($ligne['mois'] ?? '');
            $nombre = (int) ($ligne['total'] ?? 0);

            $resultat[] = [
                'libelle' => $this->libelleMois($mois),
                'total' => $nombre,
                'pourcentage' => $this->pourcentage($nombre, $total),
            ];
        }

        return $resultat;
    }

    /**
     * Nombre d'animaux par espèce, la plus fréquente d'abord.
     *
     * @return array<int, array{libelle: string, total: int, pourcentage: float}>
     */
    private function animauxParEspece(int $total): array
    {
        $lignes = $this->db->fetchAll(
            'SELECT espece, COUNT(*) AS total FROM animaux'
            . ' WHERE deleted_at IS NULL'
            . ' GROUP BY espece'
            . ' ORDER BY total DESC, espece ASC'
        );

        $resultat = [];

        foreach ($lignes as $ligne) {
            $nombre = (int) ($ligne['total'] ?? 0);

            $resultat[] = [
                'libelle' => (string) ($ligne['espece'] ?? 'Inconnue'),
                'total' => $nombre,
                'pourcentage' => $this->pourcentage($nombre, $total),
            ];
        }

        return $resultat;
    }

    /**
     * Consultations par vétérinaire, le plus actif d'abord.
     *
     * @return array<int, array{libelle: string, total: int, pourcentage: float}>
     */
    private function consultationsParVeterinaire(int $total): array
    {
        $lignes = $this->db->fetchAll(
            'SELECT c.utilisateur_id, u.nom, u.prenom, COUNT(*) AS total'
            . ' FROM consultations c'
            . ' LEFT JOIN utilisateurs u ON u.id = c.utilisateur_id'
            . ' GROUP BY c.utilisateur_id'
            . ' ORDER BY total DESC, c.utilisateur_id ASC'
        );

        $resultat = [];

        foreach ($lignes as $ligne) {
            $nombre = (int) ($ligne['total'] ?? 0);
            $nom = trim((string) ($ligne['prenom'] ?? '') . ' ' . (string) ($ligne['nom'] ?? ''));

            $resultat[] = [
                'libelle' => $nom === '' ? 'Compte supprimé' : $nom,
                'total' => $nombre,
                'pourcentage' => $this->pourcentage($nombre, $total),
            ];
        }

        return $resultat;
    }

    /**
     * Libellé court d'un mois « AAAA-MM ».
     */
    private function libelleMois(string $mois): string
    {
        if (strlen($mois) < 7) {
            return $mois;
        }

        $numero = substr($mois, 5, 2);
        $annee = substr($mois, 0, 4);

        return (self::MOIS_COURTS[$numero] ?? $numero) . ' ' . $annee;
    }

    /**
     * Pourcentage arrondi à une décimale ; 0 quand le total est nul.
     */
    private function pourcentage(int $partie, int $total): float
    {
        if ($total <= 0) {
            return 0.0;
        }

        return round($partie * 100 / $total, 1);
    }

    private function compterActions(): int
    {
        return $this->compter(
            'SELECT COUNT(*) AS total FROM journal_actions',
            []
        );
    }

    private function compterActionsDepuis(string $limite): int
    {
        return $this->compter(
            'SELECT COUNT(*) AS total FROM journal_actions WHERE date_action >= ?',
            [$limite]
        );
    }

    private function compterConnexionsDepuis(string $limite): int
    {
        return $this->compter(
            'SELECT COUNT(*) AS total FROM journal_actions'
            . ' WHERE date_action >= ? AND action IN (?, ?)',
            [$limite, 'connexion', 'deconnexion']
        );
    }

    private function stockEnAlerte(): int
    {
        return $this->compter(
            'SELECT COUNT(*) AS total FROM medicaments'
            . ' WHERE deleted_at IS NULL AND quantite <= seuil_alerte',
            []
        );
    }

    /**
     * @param list<mixed> $parametres
     */
    private function compter(string $sql, array $parametres): int
    {
        $ligne = $this->db->fetchRow($sql, $parametres);

        return (int) ($ligne['total'] ?? 0);
    }

    /**
     * Dernières lignes du journal, avec l'auteur de l'action.
     *
     * @return array<int, mixed>
     */
    private function dernieresActions(): array
    {
        return $this->db->fetchAll(
            'SELECT j.action, j.entite, j.entite_id, j.details, j.date_action,'
            . ' j.utilisateur_id, u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom'
            . ' FROM journal_actions j'
            . ' LEFT JOIN utilisateurs u ON u.id = j.utilisateur_id'
            . ' ORDER BY j.date_action DESC, j.id DESC'
            . ' LIMIT ' . self::DERNIERES_ACTIONS
        );
    }

    /**
     * Derniers comptes créés.
     *
     * @return array<int, mixed>
     */
    private function derniersComptes(): array
    {
        return $this->db->fetchAll(
            'SELECT id, nom, prenom, email, date_creation,'
            . ' CASE LOWER(role)'
            . " WHEN 'veterinaire' THEN 'gestionnaire'"
            . " WHEN 'admin' THEN 'administrateur'"
            . ' ELSE LOWER(role) END AS role_normalise'
            . ' FROM utilisateurs'
            . ' ORDER BY date_creation DESC, id DESC'
            . ' LIMIT ' . self::DERNIERS_COMPTES
        );
    }

    /**
     * Date limite de la fenêtre d'activité, calculée en PHP pour rester
     * indépendante du moteur de base de données.
     */
    private function limiteFenetre(): string
    {
        return gmdate('Y-m-d H:i:s', time() - self::FENETRE_JOURS * 86400);
    }

    private function refuserSiNonAdministrateur(): bool
    {
        if ($this->estAdministrateur()) {
            return true;
        }

        $this->app->halt(403, 'Accès réservé à l\'administrateur.');

        return false;
    }

    private function estAdministrateur(): bool
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur) || !isset($utilisateur['role'])) {
            return false;
        }

        $role = strtolower(trim((string) $utilisateur['role']));

        return in_array($role, ['admin', 'administrateur'], true);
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
}
