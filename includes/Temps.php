<?php
/**
 * Heures, jours et dates en français.
 *
 * En interne, une heure est un nombre de minutes depuis minuit
 * (08:30 -> 510) : c'est plus simple pour les calculs.
 */
class Temps
{
    // --- Heures ---

    /** "08:30" ou "08:30:00" -> 510 */
    public static function enMinutes($heure)
    {
        $parties = explode(':', substr((string) $heure, 0, 5));
        return ((int) $parties[0]) * 60 + (isset($parties[1]) ? (int) $parties[1] : 0);
    }

    /** 510 -> "08:30" */
    public static function depuisMinutes($minutes)
    {
        $minutes = (int) $minutes;
        return sprintf('%02d:%02d', floor($minutes / 60), $minutes % 60);
    }

    /** "08:30:00" -> "08:30" (format d'affichage) */
    public static function courte($heure)
    {
        return substr((string) $heure, 0, 5);
    }

    /** Vrai pour une heure "HH:MM" valide (00:00 à 23:59). */
    public static function heureValide($heure)
    {
        return is_string($heure) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $heure) === 1;
    }

    /** 135 -> "2 h 15", 60 -> "1 h", 45 -> "45 min" */
    public static function dureeLisible($minutes)
    {
        $h = (int) floor($minutes / 60);
        $m = (int) $minutes % 60;
        if ($h && $m) {
            return $h . ' h ' . str_pad($m, 2, '0', STR_PAD_LEFT);
        }
        return $h ? $h . ' h' : $m . ' min';
    }

    /** Minutes écoulées depuis minuit à l'instant présent. */
    public static function maintenant()
    {
        return (int) date('G') * 60 + (int) date('i');
    }

    // --- Jours et dates ---

    /** Les valeurs stockées en base (colonne creneaux.jour), dans l'ordre. */
    public static function jours()
    {
        return ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'];
    }

    public static function joursOuvres()
    {
        return array_slice(self::jours(), 0, 5);
    }

    public static function estJour($jour)
    {
        return in_array($jour, self::jours(), true);
    }

    /** Jour actuel, ex : "jeudi". */
    public static function aujourdhui()
    {
        $jours = self::jours();
        return $jours[date('N') - 1];
    }

    public static function mois()
    {
        return ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet',
                'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    }

    /** "Jeudi 3 décembre" */
    public static function dateDuJour()
    {
        $mois = self::mois();
        return ucfirst(self::aujourdhui()) . ' ' . date('j') . ' ' . $mois[date('n') - 1];
    }

    /** "2026-09-16 10:00:00" -> "septembre 2026" */
    public static function moisAnnee($date)
    {
        $horodatage = strtotime($date);
        if (!$horodatage) {
            return '';
        }
        $mois = self::mois();
        return $mois[date('n', $horodatage) - 1] . ' ' . date('Y', $horodatage);
    }
}
