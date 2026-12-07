<?php
/**
 * Fonctions utilisées par toutes les pages.
 *
 * Sommaire :
 *   1. Configuration et base de données
 *   2. Lecture du formulaire et de l'URL
 *   3. Réponses : rediriger, JSON, page d'erreur
 *   4. Affichage : échapper, icônes, avatar, messages…
 *   5. Messages flash
 *   6. Sécurité des formulaires (jeton CSRF)
 *   7. Utilisateur connecté
 */

// =====================================================================
// 1. Configuration et base de données
// =====================================================================

/** Valeur de includes/config.php, ex : config('bdd.hote'). */
function config($cle, $defaut = null)
{
    $valeur = $GLOBALS['config'];
    foreach (explode('.', $cle) as $morceau) {
        if (!is_array($valeur) || !array_key_exists($morceau, $valeur)) {
            return $defaut;
        }
        $valeur = $valeur[$morceau];
    }
    return $valeur;
}

/** Connexion à la base (ouverte au premier appel, puis réutilisée). */
function db()
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . config('bdd.hote') . ';dbname=' . config('bdd.base') . ';charset=utf8mb4';
        $pdo = new PDO($dsn, config('bdd.utilisateur'), config('bdd.mot_de_passe'), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

// =====================================================================
// 2. Lecture du formulaire et de l'URL
// =====================================================================

/** Vrai si un formulaire a été envoyé (méthode POST). */
function est_post()
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/** Champ de formulaire (POST), sans espaces autour. */
function champ($cle, $defaut = '')
{
    return isset($_POST[$cle]) && is_string($_POST[$cle]) ? trim($_POST[$cle]) : $defaut;
}

/** Champ de formulaire tel quel (pour les mots de passe). */
function champ_brut($cle)
{
    return isset($_POST[$cle]) && is_string($_POST[$cle]) ? $_POST[$cle] : '';
}

/** Paramètre d'URL (page.php?cle=valeur). */
function parametre($cle, $defaut = '')
{
    return isset($_GET[$cle]) && is_string($_GET[$cle]) ? $_GET[$cle] : $defaut;
}

/** Vrai si la requête vient du JavaScript et attend du JSON. */
function attend_json()
{
    return isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;
}

// =====================================================================
// 3. Réponses
// =====================================================================

/** Oublie le HTML déjà préparé (avant une redirection ou une page d'erreur). */
function vider_sortie()
{
    while (ob_get_level()) {
        ob_end_clean();
    }
}

/**
 * Redirige vers une autre page et arrête le script.
 *
 *     rediriger('creneau.php?id=3');
 *     rediriger('profil.php#photo');
 */
function rediriger($adresse)
{
    vider_sortie();
    header('Location: ' . $adresse);
    exit;
}

/** Répond en JSON (pour les appels JavaScript) et arrête le script. */
function json($donnees, $statut = 200)
{
    vider_sortie();
    http_response_code($statut);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($donnees);
    exit;
}

/** Affiche une page d'erreur (404 : introuvable, 500 : erreur du serveur) et arrête le script. */
function page_erreur($statut, $message)
{
    vider_sortie();
    if (attend_json()) {
        json(['succes' => false, 'erreur' => $message], $statut);
    }
    http_response_code($statut);

    $titre = $statut === 404 ? 'Page introuvable' : 'Erreur';
    $pageSimple = true;
    require __DIR__ . '/header.php';
    ?>
    <div class="carte carte-formulaire page-erreur">
        <p class="code-erreur"><?= (int) $statut ?></p>
        <h1><?= e($titre) ?></h1>
        <p><?= e($message) ?></p>
        <a href="index.php" class="btn btn-primaire">Retour à l'emploi du temps</a>
    </div>
    <?php
    require __DIR__ . '/footer.php';
    exit;
}

// =====================================================================
// 4. Affichage
// =====================================================================

/** Échappe un texte pour l'afficher dans du HTML. À utiliser pour toute donnée affichée. */
function e($texte)
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

/** Adresse d'un fichier CSS/JS, avec un numéro de version pour que le navigateur prenne la dernière. */
function asset($chemin)
{
    $fichier = RACINE . '/' . $chemin;
    return $chemin . '?v=' . (is_file($fichier) ? filemtime($fichier) : 0);
}

/** Icône SVG (liste dans includes/icones.php). */
function icone($nom, $taille = 20)
{
    static $icones = null;
    if ($icones === null) {
        $icones = require __DIR__ . '/icones.php';
    }
    return '<svg class="icone" width="' . (int) $taille . '" height="' . (int) $taille . '" viewBox="0 0 24 24"'
        . ' fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"'
        . ' aria-hidden="true">' . (isset($icones[$nom]) ? $icones[$nom] : '') . '</svg>';
}

/** Avatar rond : photo ou initiales. */
function avatar(array $utilisateur, $taille = 44, $classe = '')
{
    return Apparence::avatarHtml($utilisateur, $taille, $classe);
}

/** "1 créneau" / "3 créneaux" */
function pluriel($nombre, $singulier, $pluriel = null)
{
    return $nombre . ' ' . ($nombre > 1 ? ($pluriel !== null ? $pluriel : $singulier . 's') : $singulier);
}

/** Nom de l'application (config app.nom). */
function nom_app()
{
    return config('app.nom');
}

/** Logo texte : "Vesperia." avec le point dans la couleur d'accent. */
function logo()
{
    return e(nom_app()) . '<span>.</span>';
}

/** Liste des erreurs de validation d'un formulaire. */
function erreurs_formulaire(array $erreurs)
{
    if (!$erreurs) {
        return '';
    }
    $html = '<div class="message-erreur" role="alert">';
    if (count($erreurs) === 1) {
        $html .= e($erreurs[0]);
    } else {
        $html .= '<ul>';
        foreach ($erreurs as $erreur) {
            $html .= '<li>' . e($erreur) . '</li>';
        }
        $html .= '</ul>';
    }
    return $html . '</div>';
}

// =====================================================================
// 5. Messages flash : affichés une seule fois, sur la page suivante
// =====================================================================

/**
 * @param string      $type  "succes" ou "erreur"
 * @param string|null $zone  pour afficher le message dans une section précise (ex : "photo"
 *                           sur la page profil) ; null = en haut de la page
 */
function flash($type, $texte, $zone = null)
{
    $_SESSION['flash'][] = ['type' => $type, 'texte' => $texte, 'zone' => $zone];
}

/** Affiche (et efface) les messages flash d'une zone. */
function messages_flash($zone = null)
{
    $html = '';
    $restants = [];
    foreach (isset($_SESSION['flash']) ? $_SESSION['flash'] : [] as $message) {
        if ($message['zone'] !== $zone) {
            $restants[] = $message;
            continue;
        }
        $classe = $message['type'] === 'succes' ? 'message-succes' : 'message-erreur';
        $html .= '<p class="' . $classe . '" role="status">' . e($message['texte']) . '</p>';
    }
    $_SESSION['flash'] = $restants;
    return $html;
}

// =====================================================================
// 6. Sécurité des formulaires (jeton CSRF)
//    Chaque formulaire POST envoie un jeton secret propre à la session :
//    un autre site ne peut donc pas envoyer de formulaire à la place de l'utilisateur.
// =====================================================================

function jeton_csrf()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(openssl_random_pseudo_bytes(16));
    }
    return $_SESSION['csrf'];
}

/** Champ caché à mettre dans chaque formulaire POST. */
function champ_csrf()
{
    return '<input type="hidden" name="_jeton" value="' . e(jeton_csrf()) . '">';
}

/**
 * Refuse un formulaire sans jeton valide ou trop volumineux (appelé par init.php).
 * En cas de refus : message d'erreur et retour sur la même page.
 */
function verifier_jeton()
{
    if (empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {
        $erreur = "L'envoi est trop volumineux."; // PHP vide $_POST au-delà de post_max_size
    } elseif (empty($_SESSION['csrf']) || champ_brut('_jeton') !== $_SESSION['csrf']) {
        $erreur = "La page a expiré, réessaie.";
    } else {
        return;
    }

    if (attend_json()) {
        json(['succes' => false, 'erreur' => $erreur], 400);
    }
    flash('erreur', $erreur);
    rediriger(basename($_SERVER['SCRIPT_NAME']));
}

// =====================================================================
// 7. Utilisateur connecté
// =====================================================================

function est_connecte()
{
    return isset($_SESSION['utilisateur_id']);
}

/** Profil complet de l'utilisateur connecté (lu une fois par page), ou null. */
function utilisateur_connecte()
{
    static $utilisateur = null;
    if ($utilisateur === null && est_connecte()) {
        $utilisateur = Utilisateur::trouver($_SESSION['utilisateur_id']);
    }
    return $utilisateur;
}

function connecter(array $utilisateur)
{
    session_regenerate_id(true); // nouvel identifiant de session à chaque connexion
    $_SESSION['utilisateur_id'] = (int) $utilisateur['id'];
}

function deconnecter()
{
    $_SESSION = [];
    session_destroy();
}
