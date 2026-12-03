<?php
/**
 * Page d'erreur (404, 500…).
 *
 * @var int    $statut
 * @var string $titre
 * @var string $message
 */
?>
<div class="carte carte-formulaire page-erreur">
    <p class="code-erreur"><?= (int) $statut ?></p>
    <h1><?= e($titre) ?></h1>
    <p><?= e($message) ?></p>
    <a href="<?= e(url()) ?>" class="btn btn-primaire">Retour à l'emploi du temps</a>
</div>
