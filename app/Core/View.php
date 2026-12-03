<?php
namespace App\Core;

/**
 * Rendu des gabarits PHP du dossier templates/.
 *
 * Un gabarit ne contient que de l'affichage : il reçoit ses données sous
 * forme de variables et utilise les fonctions de app/helpers.php (e(), url()…).
 */
class View
{
    private static $styles = [];
    private static $scripts = [];

    /** Demande à la mise en page de charger assets/css/$fichier (appelé depuis un gabarit). */
    public static function ajouterStyle($fichier)
    {
        self::$styles[$fichier] = $fichier;
    }

    /** Demande à la mise en page de charger assets/js/$fichier (appelé depuis un gabarit). */
    public static function ajouterScript($fichier)
    {
        self::$scripts[$fichier] = $fichier;
    }

    public static function styles()
    {
        return array_values(self::$styles);
    }

    public static function scripts()
    {
        return array_values(self::$scripts);
    }

    /**
     * Rend un gabarit, puis l'insère dans une mise en page (variable $contenu).
     *
     * @param string      $gabarit     ex : "planning/index" pour templates/planning/index.php
     * @param array       $donnees     variables disponibles dans le gabarit
     * @param string|null $miseEnPage  ex : "layouts/app" ; null pour aucune
     */
    public static function rendre($gabarit, array $donnees = [], $miseEnPage = 'layouts/app')
    {
        $contenu = self::partiel($gabarit, $donnees);
        if ($miseEnPage === null) {
            return $contenu;
        }
        return self::partiel($miseEnPage, array_merge($donnees, ['contenu' => $contenu]));
    }

    /**
     * Rend un morceau de gabarit sans mise en page (aussi utilisable dans un gabarit).
     */
    public static function partiel($gabarit, array $donnees = [])
    {
        $fichier = RACINE . '/templates/' . $gabarit . '.php';
        if (!is_file($fichier)) {
            throw new \RuntimeException("Gabarit introuvable : templates/$gabarit.php");
        }

        ob_start();
        try {
            self::inclure($fichier, $donnees);
        } catch (\Exception $e) {
            ob_end_clean();
            throw $e;
        }
        return ob_get_clean();
    }

    // Fonction isolée : le gabarit ne voit que ses propres données
    private static function inclure($__fichier, array $__donnees)
    {
        extract($__donnees, EXTR_SKIP);
        require $__fichier;
    }
}
