<?php
/**
 * Haut de chaque page : <head>, menu latéral, barre du haut et messages.
 *
 * Variables à définir dans la page avant de l'inclure :
 *   $titre       titre de l'onglet
 *   $styles      (facultatif) feuilles de style en plus, ex : ['planning.css']
 *   $scripts     (facultatif) scripts en plus, ex : ['planning.js'] (chargés par footer.php)
 *   $pageSimple  (facultatif) true pour une page sans menu : connexion, inscription, erreur
 */

$pageSimple = !empty($pageSimple);
$styles = isset($styles) ? $styles : [];

if ($pageSimple):
    // ----------------------------------------------------------------
    // Page simple, sans menu. Sans compte connecté, le thème suit
    // le réglage clair / sombre de l'appareil.
    // ----------------------------------------------------------------
?>
<!DOCTYPE html>
<html lang="fr" data-theme="clair" data-theme-choisi="auto">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre) ?> — <?= e(nom_app()) ?></title>
    <script src="<?= asset('js/theme.js') ?>"></script>
    <link rel="stylesheet" href="<?= asset('css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/auth.css') ?>">
</head>
<body>

<main class="page-auth">
    <a href="index.php" class="marque"><?= logo() ?></a>
    <?= messages_flash() ?>

<?php
else:
    // ----------------------------------------------------------------
    // Page de l'application, avec menu
    // ----------------------------------------------------------------

    // Menu : [page, libellé, icône, pages qui le rendent actif]
    $menu = [
        ['index.php',   'Emploi du temps', 'calendrier',  ['index.php', 'creneau.php']],
        ['modules.php', 'Modules',         'modules',     ['modules.php', 'module.php']],
        ['import.php',  'Importer',        'importer',    ['import.php', 'import-photo.php', 'import-verifier.php']],
        ['profil.php',  'Profil',          'utilisateur', ['profil.php']],
    ];
    $pageActuelle = basename($_SERVER['SCRIPT_NAME']);

    $theme = Apparence::themeDe($moi);
    $resume = Creneau::statistiques($moi['id']);
    $progressionSemaine = round((date('N') / 7) * 100);
?>
<!DOCTYPE html>
<html lang="fr" data-theme="<?= $theme === 'sombre' ? 'sombre' : 'clair' ?>" data-theme-choisi="<?= e($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(jeton_csrf()) ?>">
    <title><?= e($titre) ?> — <?= e(nom_app()) ?></title>
    <script src="<?= asset('js/theme.js') ?>"></script>
    <link rel="stylesheet" href="<?= asset('css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/layout.css') ?>">
    <?php foreach ($styles as $feuille): ?>
        <link rel="stylesheet" href="<?= asset('css/' . $feuille) ?>">
    <?php endforeach; ?>
    <style id="style-accent"><?= Apparence::cssAccent(Apparence::accentDe($moi)) ?></style>
</head>
<body>

<div class="mise-en-page">

    <!-- Menu latéral -->
    <aside class="barre-laterale">
        <a href="index.php" class="marque"><?= logo() ?></a>

        <p class="menu-titre">Menu</p>
        <nav class="menu">
            <?php foreach ($menu as $lien): ?>
                <a href="<?= $lien[0] ?>" class="<?= in_array($pageActuelle, $lien[3], true) ? 'actif' : '' ?>">
                    <?= icone($lien[2]) ?>
                    <span><?= e($lien[1]) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="carte-semaine">
            <p class="carte-semaine-titre">Ta semaine</p>
            <p class="carte-semaine-texte">
                <?= pluriel($resume['nb'], 'créneau', 'créneaux') ?> · <?= Temps::dureeLisible($resume['minutes']) ?> planifiées
            </p>
            <div class="barre-progression"><span style="width: <?= $progressionSemaine ?>%;"></span></div>
            <a href="creneau.php" class="btn btn-primaire btn-plein"><?= icone('etincelle', 16) ?> Nouveau créneau</a>
        </div>

        <div class="menu-bas">
            <a href="profil.php" class="carte-utilisateur">
                <?= avatar($moi, 36) ?>
                <span>
                    <strong><?= e(Apparence::nomComplet($moi)) ?></strong>
                    <small><?= e($moi['formation'] ?: $moi['email']) ?></small>
                </span>
            </a>
            <form method="post" action="deconnexion.php">
                <?= champ_csrf() ?>
                <button type="submit" class="lien-deconnexion">
                    <?= icone('sortie') ?>
                    <span>Déconnexion</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="zone-principale">

        <!-- Barre du haut -->
        <header class="barre-haut">
            <div>
                <p class="barre-haut-salut">Bonjour, <?= e(Apparence::prenomOuNom($moi)) ?></p>
                <p class="barre-haut-date"><?= e(Temps::dateDuJour()) ?></p>
            </div>
            <div class="barre-haut-actions">
                <!-- Bascule clair / sombre : gérée par js/app.js, enregistrée par profil.php -->
                <button type="button" class="bouton-theme" data-basculer-theme data-url="profil.php"
                        title="Changer de thème" aria-label="Changer de thème">
                    <span class="icone-si-clair"><?= icone('lune') ?></span>
                    <span class="icone-si-sombre"><?= icone('soleil') ?></span>
                </button>
                <a href="profil.php" class="lien-avatar" title="Mon profil"><?= avatar($moi, 44) ?></a>
            </div>
        </header>

        <main class="conteneur">
            <?= messages_flash() ?>

<?php endif; ?>
