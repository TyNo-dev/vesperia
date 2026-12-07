<?php
/**
 * Import d'un emploi du temps, étape 1 (variante) : photo lue par Tesseract OCR.
 *
 * Les cours détectés sont gardés en session puis vérifiés sur import-verifier.php.
 */
require 'includes/init.php';

$erreur = null;

if (est_post()) {
    $fichier = isset($_FILES['photo']) ? $_FILES['photo'] : null;

    if (!$fichier || $fichier['error'] !== UPLOAD_ERR_OK || !@getimagesize($fichier['tmp_name'])) {
        $erreur = "Choisis une image valide.";
    } else {
        try {
            $_SESSION['import'] = Import::depuisTexteOcr(Import::lirePhoto($fichier['tmp_name']));
            rediriger('import-verifier.php');
        } catch (RuntimeException $e) {
            $erreur = $e->getMessage();
        }
    }
}

$titre = 'Importer une photo';
require 'includes/header.php';
?>

<h1>Importer un emploi du temps</h1>

<div class="onglets">
    <a href="import.php"><?= icone('code', 16) ?> Via du texte</a>
    <a href="import-photo.php" class="actif"><?= icone('image', 16) ?> Via une photo</a>
</div>

<p class="texte-intro">
    Choisis une photo ou une capture d'écran de ton emploi du temps. La lecture automatique
    (Tesseract OCR, à installer sur le serveur) peut prendre quelques secondes, et le résultat
    sera à vérifier avant d'être ajouté.
</p>

<?php if ($erreur): ?>
    <p class="message-erreur"><?= e($erreur) ?></p>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="carte carte-formulaire">
    <?= champ_csrf() ?>
    <input type="file" name="photo" accept="image/*" required>
    <div><button type="submit" class="btn btn-primaire">Analyser la photo</button></div>
</form>

<?php require 'includes/footer.php'; ?>
