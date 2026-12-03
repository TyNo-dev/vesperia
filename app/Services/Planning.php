<?php
namespace App\Services;

use App\Support\Heure;
use App\Support\Semaine;

/**
 * Prépare tout ce qu'affiche la page "Emploi du temps" :
 * la grille de la semaine (positions, couleurs) et la liste du jour (statut, progression).
 *
 * Aucun accès à la base ici : on reçoit les créneaux et les préférences,
 * ce qui permet de tester ce calcul facilement.
 */
class Planning
{
    private $creneaux;
    private $preferences;
    private $maintenant;
    private $jourActuel;
    private $pxParHeure;

    private $borneDebut;
    private $borneFin;

    /**
     * @param array  $creneaux    lignes de CreneauRepository::tousPourUtilisateur()
     * @param array  $preferences profil utilisateur (afficher_weekend, heure_debut_grille, heure_fin_grille)
     * @param int    $maintenant  minutes depuis minuit
     * @param string $jourActuel  ex : "jeudi"
     * @param int    $pxParHeure  hauteur d'une heure dans la grille
     */
    public function __construct(array $creneaux, array $preferences, $maintenant, $jourActuel, $pxParHeure = 64)
    {
        $this->creneaux = array_map([$this, 'enrichir'], $creneaux);
        $this->preferences = $preferences;
        $this->maintenant = (int) $maintenant;
        $this->jourActuel = $jourActuel;
        $this->pxParHeure = (int) $pxParHeure;
        $this->calculerBornes();
    }

    public static function libellesTypes()
    {
        return ['cours' => 'Cours', 'module' => 'Module', 'libre' => 'Libre'];
    }

    // --- Grille de la semaine ---

    public function joursAffiches()
    {
        return empty($this->preferences['afficher_weekend']) ? Semaine::joursOuvres() : Semaine::jours();
    }

    /** Créneaux de la semaine rangés par jour (tous les jours, même masqués). */
    public function parJour()
    {
        $parJour = array_fill_keys(Semaine::jours(), []);
        foreach ($this->creneaux as $c) {
            $parJour[$c['jour']][] = $c;
        }
        return $parJour;
    }

    /** Créneaux du samedi/dimanche quand le week-end est masqué. */
    public function nbCreneauxMasques()
    {
        $masques = array_diff(Semaine::jours(), $this->joursAffiches());
        $nb = 0;
        foreach ($this->creneaux as $c) {
            if (in_array($c['jour'], $masques, true)) {
                $nb++;
            }
        }
        return $nb;
    }

    public function nbTotal()
    {
        return count($this->creneaux);
    }

    public function borneDebut()   { return $this->borneDebut; }
    public function borneFin()     { return $this->borneFin; }
    public function pxParHeure()   { return $this->pxParHeure; }
    public function jourActuel()   { return $this->jourActuel; }

    public function nbHeures()
    {
        return (int) (($this->borneFin - $this->borneDebut) / 60);
    }

    public function hauteurTotale()
    {
        return $this->nbHeures() * $this->pxParHeure;
    }

    /** Position verticale (en px) d'une heure donnée en minutes. */
    public function position($minutes)
    {
        return (($minutes - $this->borneDebut) / 60) * $this->pxParHeure;
    }

    /** Hauteur (en px) d'un créneau dans la grille. */
    public function hauteur(array $creneau)
    {
        return max((($creneau['fin_min'] - $creneau['debut_min']) / 60) * $this->pxParHeure, 26);
    }

    /** Le trait "heure actuelle" est-il dans la plage affichée ? */
    public function maintenantVisible()
    {
        return $this->maintenant >= $this->borneDebut && $this->maintenant <= $this->borneFin;
    }

    public function positionMaintenant()
    {
        return $this->position($this->maintenant);
    }

    // --- Liste "Aujourd'hui" ---

    /**
     * Créneaux du jour, avec statut (à venir / en cours / terminé),
     * pourcentage d'avancement et temps restant.
     */
    public function creneauxDuJour()
    {
        $parJour = $this->parJour();
        $resultat = [];
        foreach ($parJour[$this->jourActuel] as $c) {
            $duree = max($c['fin_min'] - $c['debut_min'], 1);

            if ($this->maintenant >= $c['fin_min']) {
                $c['statut'] = ['Terminé', 'badge-vert'];
                $c['pourcentage'] = 100;
                $c['reste'] = 'Fini';
            } elseif ($this->maintenant >= $c['debut_min']) {
                $c['statut'] = ['En cours', 'badge-bleu'];
                $c['pourcentage'] = (int) round((($this->maintenant - $c['debut_min']) / $duree) * 100);
                $c['reste'] = Heure::dureeLisible($c['fin_min'] - $this->maintenant) . ' restantes';
            } else {
                $c['statut'] = ['À venir', 'badge-gris'];
                $c['pourcentage'] = 0;
                $c['reste'] = 'Dans ' . Heure::dureeLisible($c['debut_min'] - $this->maintenant);
            }
            $c['duree'] = $duree;
            $resultat[] = $c;
        }
        return $resultat;
    }

    // --- Calculs internes ---

    /** Ajoute au créneau les infos d'affichage : nom, couleur, minutes. */
    private function enrichir(array $c)
    {
        $c['nom'] = $c['type'] === 'module' && !empty($c['module_nom']) ? $c['module_nom'] : $c['matiere'];
        if ($c['nom'] === null || $c['nom'] === '') {
            $c['nom'] = 'Sans titre';
        }
        $c['couleur'] = Apparence::couleurDepuisTexte($c['nom']);
        $c['fond'] = Apparence::hexVersRgba($c['couleur'], 0.13);
        $c['debut_min'] = Heure::enMinutes($c['heure_debut']);
        $c['fin_min'] = Heure::enMinutes($c['heure_fin']);
        $c['horaire'] = Heure::courte($c['heure_debut']) . ' – ' . Heure::courte($c['heure_fin']);
        return $c;
    }

    /**
     * Plage horaire de la grille : celle du profil, élargie si un créneau en sort.
     */
    private function calculerBornes()
    {
        $debut = isset($this->preferences['heure_debut_grille']) ? (int) $this->preferences['heure_debut_grille'] * 60 : 8 * 60;
        $fin = isset($this->preferences['heure_fin_grille']) ? (int) $this->preferences['heure_fin_grille'] * 60 : 18 * 60;
        if ($fin <= $debut) {
            $debut = 8 * 60;
            $fin = 18 * 60;
        }

        foreach ($this->creneaux as $c) {
            $debut = min($debut, (int) (floor($c['debut_min'] / 60) * 60));
            $fin = max($fin, (int) (ceil($c['fin_min'] / 60) * 60));
        }

        $this->borneDebut = $debut;
        $this->borneFin = $fin;
    }
}
