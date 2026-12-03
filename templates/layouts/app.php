<?php
/**
 * Mise en page des pages connectées : barre latérale + barre du haut + contenu.
 *
 * @var string     $contenu     HTML de la page
 * @var string     $titre       titre de l'onglet
 * @var array      $moi         utilisateur connecté
 * @var array      $resume      ['nb' => …, 'minutes' => …] pour la carte "Ta semaine"
 * @var string     $routeActive route en cours, pour surligner le menu
 *
 * Les CSS et JS propres à une page sont déclarés dans son gabarit
 * avec style_page('planning.css') et script_page('planning.js').
 */
use App\Core\Session;
use App\Core\View;
use App\Services\Apparence;

$theme = Apparence::themeDe($moi);
?>
<!DOCTYPE html>
<html lang="fr" data-theme="<?= $theme === 'sombre' ? 'sombre' : 'clair' ?>" data-theme-choisi="<?= e($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(Session::jetonCsrf()) ?>">
    <title><?= e($titre) ?> — <?= e(nom_app()) ?></title>
    <script src="<?= asset('js/theme.js') ?>"></script>
    <link rel="stylesheet" href="<?= asset('css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/layout.css') ?>">
    <?php foreach (View::styles() as $feuille): ?>
        <link rel="stylesheet" href="<?= asset('css/' . $feuille) ?>">
    <?php endforeach; ?>
    <style id="style-accent"><?= Apparence::cssAccent(Apparence::accentDe($moi)) ?></style>
</head>
<body>

<div class="mise-en-page">
    <?= partiel('partials/barre-laterale', ['moi' => $moi, 'resume' => $resume, 'routeActive' => $routeActive]) ?>

    <div class="zone-principale">
        <?= partiel('partials/barre-haut', ['moi' => $moi]) ?>

        <main class="conteneur">
            <?= partiel('partials/messages') ?>
            <?= $contenu ?>
        </main>
    </div>
</div>

<script src="<?= asset('js/app.js') ?>"></script>
<?php foreach (View::scripts() as $script): ?>
    <script src="<?= asset('js/' . $script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
