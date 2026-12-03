<?php
/**
 * Import étape 1 (variante) : photo analysée par Tesseract OCR.
 *
 * @var string|null $erreur
 */
?>
<h1>Importer un emploi du temps</h1>

<div class="onglets">
    <a href="<?= e(url('import')) ?>"><?= icone('code', 16) ?> Via du texte</a>
    <a href="<?= e(url('import/photo')) ?>" class="actif"><?= icone('image', 16) ?> Via une photo</a>
</div>

<p class="texte-intro">
    Choisis une photo ou une capture d'écran de ton emploi du temps. La lecture automatique
    (Tesseract OCR, à installer sur le serveur) peut prendre quelques secondes, et le résultat
    sera à vérifier avant d'être ajouté.
</p>

<?php if (!empty($erreur)): ?>
    <p class="message-erreur"><?= e($erreur) ?></p>
<?php endif; ?>

<form method="post" action="<?= e(url('import/photo')) ?>" enctype="multipart/form-data" class="carte carte-formulaire">
    <?= champ_csrf() ?>
    <input type="file" name="photo" accept="image/*" required>
    <div><button type="submit" class="btn btn-primaire">Analyser la photo</button></div>
</form>
