<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Consultation;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/**
 * Tableau de bord du vétérinaire : rendez-vous du jour, statuts et prochains
 * rendez-vous.
 */
class VeterinaireController
{
    private const PROCHAINS_LIMITE = 8;
    private const RAPPELS_LIMITE = 10;
    private const PLANNING_JOURS = 7;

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
        $aujourdhui = date('Y-m-d');
        $maintenant = date('Y-m-d H:i:s');

        $this->app->render('veterinaire/tableau_bord', [
            'rdvAujourdhui' => $this->compter(
                'SELECT COUNT(*) FROM consultations WHERE date(date_consultation) = ?',
                [$aujourdhui]
            ),
            'enAttente' => $this->compterParStatut(Consultation::STATUT_EN_ATTENTE),
            'confirmes' => $this->compterParStatut(Consultation::STATUT_CONFIRME),
            'enCours' => $this->compterParStatut(Consultation::STATUT_EN_COURS),
            'terminees' => $this->compterParStatut(Consultation::STATUT_TERMINE),
            'prochains' => $this->prochains($maintenant),
            'rappels' => $this->rappels($aujourdhui),
            'statuts' => Consultation::STATUTS,
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * Planning : rendez-vous sur 7 jours à partir d'une date choisie.
     */
    public function planning(): void
    {
        $query = $this->app->request()->query;
        $debut = trim((string) ($query->debut ?? date('Y-m-d')));

        if ($this->estDate($debut) === false) {
            $debut = date('Y-m-d');
        }

        $debutDt = new \DateTime($debut);
        $finDt = (clone $debutDt)->modify('+' . (self::PLANNING_JOURS - 1) . ' days');
        $fin = $finDt->format('Y-m-d');

        $lignes = $this->db->fetchAll(
            'SELECT c.id, c.date_consultation, c.motif, c.statut,'
            . ' a.nom AS animal_nom, a.espece AS animal_espece,'
            . ' p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom,'
            . ' u.nom AS veterinaire_nom, u.prenom AS veterinaire_prenom'
            . ' FROM consultations c'
            . ' INNER JOIN animaux a ON a.id = c.animal_id'
            . ' INNER JOIN proprietaires p ON p.id = a.proprietaire_id'
            . ' LEFT JOIN utilisateurs u ON u.id = c.utilisateur_id'
            . ' WHERE date(c.date_consultation) >= ? AND date(c.date_consultation) <= ?'
            . ' ORDER BY c.date_consultation ASC, c.id ASC',
            [$debut, $fin]
        );

        $groupes = [];

        foreach ($lignes as $ligne) {
            $date = substr((string) ($ligne['date_consultation'] ?? ''), 0, 10);

            if ($date === '') {
                continue;
            }

            $groupes[$date][] = $ligne;
        }

        $this->app->render('veterinaire/planning', [
            'debut' => $debut,
            'fin' => $fin,
            'debutPrecedent' => (clone $debutDt)->modify('-' . self::PLANNING_JOURS . ' days')->format('Y-m-d'),
            'debutSuivant' => (clone $debutDt)->modify('+' . self::PLANNING_JOURS . ' days')->format('Y-m-d'),
            'groupes' => $groupes,
            'statuts' => Consultation::STATUTS,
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

    private function compterParStatut(string $statut): int
    {
        return $this->compter(
            'SELECT COUNT(*) FROM consultations WHERE statut = ?',
            [$statut]
        );
    }

    /**
     * Prochains rendez-vous à venir (en attente ou confirmés).
     *
     * @return array<int, mixed>
     */
    private function prochains(string $maintenant): array
    {
        return $this->db->fetchAll(
            'SELECT c.id, c.date_consultation, c.motif, c.statut,'
            . ' a.nom AS animal_nom, a.espece AS animal_espece,'
            . ' p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom,'
            . ' u.nom AS veterinaire_nom, u.prenom AS veterinaire_prenom'
            . ' FROM consultations c'
            . ' INNER JOIN animaux a ON a.id = c.animal_id'
            . ' INNER JOIN proprietaires p ON p.id = a.proprietaire_id'
            . ' LEFT JOIN utilisateurs u ON u.id = c.utilisateur_id'
            . ' WHERE c.date_consultation >= ? AND c.statut IN (?, ?)'
            . ' ORDER BY c.date_consultation ASC, c.id ASC'
            . ' LIMIT ' . self::PROCHAINS_LIMITE,
            [$maintenant, Consultation::STATUT_EN_ATTENTE, Consultation::STATUT_CONFIRME]
        );
    }

    /**
     * Rappels à venir (consultations avec une date de retour).
     *
     * @return array<int, mixed>
     */
    private function rappels(string $aujourdhui): array
    {
        return $this->db->fetchAll(
            'SELECT c.id, c.date_consultation, c.rappel_date, c.remarque, c.motif,'
            . ' a.nom AS animal_nom, a.espece AS animal_espece,'
            . ' p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom,'
            . ' p.telephone AS proprietaire_telephone'
            . ' FROM consultations c'
            . ' INNER JOIN animaux a ON a.id = c.animal_id'
            . ' INNER JOIN proprietaires p ON p.id = a.proprietaire_id'
            . ' WHERE c.rappel_date IS NOT NULL AND c.rappel_date <> \'\''
            . ' AND c.rappel_date >= ?'
            . ' ORDER BY c.rappel_date ASC, c.id ASC'
            . ' LIMIT ' . self::RAPPELS_LIMITE,
            [$aujourdhui]
        );
    }

    private function estDate(string $valeur): bool
    {
        $date = \DateTime::createFromFormat('Y-m-d', $valeur);

        return $date !== false && $date->format('Y-m-d') === $valeur;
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
