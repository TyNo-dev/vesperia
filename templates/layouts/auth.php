<?php
/**
 * Mise en page simple, sans menu : connexion, inscription, pages d'erreur.
 *
 * @var string $contenu
 * @var string $titre
 */
?>
<!DOCTYPE html>
<html lang="fr" data-theme="clair" data-theme-choisi="auto">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre) ?> — <?= e(nom_app()) ?></title>
    <!-- Sans compte connecté, le thème suit le réglage de l'appareil -->
    <script src="<?= asset('js/theme.js') ?>"></script>
    <link rel="stylesheet" href="<?= asset('css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/auth.css') ?>">
</head>
<body>

<main class="page-auth">
    <a href="<?= e(url()) ?>" class="marque"><?= logo() ?></a>
    <?= partiel('partials/messages') ?>
    <?= $contenu ?>
</main>

</body>
</html>
