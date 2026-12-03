<?php
namespace App\Support;

/**
 * Jours de la semaine et dates en français.
 */
class Semaine
{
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
