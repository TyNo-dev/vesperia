<?php
/**
 * Petites fonctions globales utilisées surtout dans les gabarits (templates/).
 */

use App\Core\Session;
use App\Core\View;
use App\Services\Apparence;
use App\Support\Icones;

/** Échappe un texte pour l'afficher dans du HTML. À utiliser pour toute donnée saisie. */
function e($texte)
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

/**
 * Adresse d'une page de l'application.
 *
 *     url('creneaux/modifier', ['id' => 3])  ->  index.php?r=creneaux/modifier&id=3
 *
 * C'est le seul endroit qui connaît le format des URL : pour passer à des
 * adresses "propres" (avec mod_rewrite), il suffit de modifier cette fonction.
 */
function url($route = 'planning', array $parametres = [])
{
    $route = trim($route, '/');
    $morceaux = [];
    if ($route !== '' && $route !== 'planning') {
        // Les "/" restent lisibles : index.php?r=creneaux/modifier
        $morceaux[] = 'r=' . str_replace('%2F', '/', rawurlencode($route));
    }
    if ($parametres) {
        $morceaux[] = http_build_query($parametres);
    }
    return 'index.php' . ($morceaux ? '?' . implode('&', $morceaux) : '');
}

/** Adresse d'un fichier du dossier assets/, avec version pour éviter le cache du navigateur. */
function asset($chemin)
{
    $fichier = RACINE . '/assets/' . $chemin;
    $version = is_file($fichier) ? filemtime($fichier) : 0;
    return 'assets/' . $chemin . '?v=' . $version;
}

/** Champ caché à mettre dans chaque formulaire POST. */
function champ_csrf()
{
    return '<input type="hidden" name="_jeton" value="' . e(Session::jetonCsrf()) . '">';
}

/** Icône SVG (liste dans app/Support/Icones.php). */
function icone($nom, $taille = 20)
{
    return Icones::svg($nom, $taille);
}

/** Avatar rond de l'utilisateur : photo ou initiales. */
function avatar(array $utilisateur, $taille = 44, $classe = '')
{
    return Apparence::avatarHtml($utilisateur, $taille, $classe);
}

/** Inclut un morceau de gabarit (templates/partials/...). */
function partiel($gabarit, array $donnees = [])
{
    return View::partiel($gabarit, $donnees);
}

/** À appeler en haut d'un gabarit de page pour charger une feuille de style de assets/css/. */
function style_page($fichier)
{
    View::ajouterStyle($fichier);
}

/** À appeler en haut d'un gabarit de page pour charger un script de assets/js/. */
function script_page($fichier)
{
    View::ajouterScript($fichier);
}

/** "1 créneau" / "3 créneaux" */
function pluriel($nombre, $singulier, $pluriel = null)
{
    return $nombre . ' ' . ($nombre > 1 ? ($pluriel !== null ? $pluriel : $singulier . 's') : $singulier);
}

/** Nom de l'application (config app.nom), affiché dans le logo et le titre des onglets. */
function nom_app()
{
    return App\Core\Config::get('app.nom');
}

/** Logo texte : "Vesperia." avec le point dans la couleur d'accent. */
function logo()
{
    return e(nom_app()) . '<span>.</span>';
}
