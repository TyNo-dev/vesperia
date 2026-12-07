<?php
/**
 * Import d'un emploi du temps, étape 1 : texte collé au format
 * "jour;heure_debut;heure_fin;matiere" (un cours par ligne).
 *
 * Les cours détectés sont gardés en session puis vérifiés sur import-verifier.php.
 */
require 'includes/init.php';

$texte = '';
$erreur = null;

if (est_post()) {
    $texte = champ('code');
    $cours = Import::depuisTexte($texte);

    if ($cours) {
        $_SESSION['import'] = $cours;
        rediriger('import-verifier.php');
    }
    $erreur = "Aucun créneau valide détecté. Vérifie le format (jour;heure_debut;heure_fin;matiere, un cours par ligne).";
}

$titre = 'Importer via code';
require 'includes/header.php';
?>

<h1>Importer un emploi du temps</h1>

<div class="onglets">
    <a href="import.php" class="actif"><?= icone('code', 16) ?> Via du texte</a>
    <a href="import-photo.php"><?= icone('image', 16) ?> Via une photo</a>
</div>

<p class="texte-intro">
    Envoie une capture d'écran de ton emploi du temps à Claude : il te renverra un texte
    au format ci-dessous, à coller dans le champ. Un cours par ligne :
</p>

<pre class="exemple-code">jour;heure_debut;heure_fin;matiere
lundi;08:00;10:00;Mathématiques
mardi;14:00;16:00;Anglais</pre>

<?php if ($erreur): ?>
    <p class="message-erreur"><?= e($erreur) ?></p>
<?php endif; ?>

<form method="post" class="carte carte-formulaire">
    <?= champ_csrf() ?>
    <textarea name="code" class="code" rows="10" placeholder="lundi;08:00;10:00;Mathématiques" required><?= e($texte) ?></textarea>
    <div><button type="submit" class="btn btn-primaire">Analyser le texte</button></div>
</form>

<?php require 'includes/footer.php'; ?>
