<?php
/**
 * Import étape 1 : texte au format "jour;heure_debut;heure_fin;matiere".
 *
 * @var string|null $texte  texte déjà saisi (en cas d'erreur)
 * @var string|null $erreur
 */
?>
<h1>Importer un emploi du temps</h1>

<div class="onglets">
    <a href="<?= e(url('import')) ?>" class="actif"><?= icone('code', 16) ?> Via du texte</a>
    <a href="<?= e(url('import/photo')) ?>"><?= icone('image', 16) ?> Via une photo</a>
</div>

<p class="texte-intro">
    Envoie une capture d'écran de ton emploi du temps à Claude : il te renverra un texte
    au format ci-dessous, à coller dans le champ. Un cours par ligne :
</p>

<pre class="exemple-code">jour;heure_debut;heure_fin;matiere
lundi;08:00;10:00;Mathématiques
mardi;14:00;16:00;Anglais</pre>

<?php if (!empty($erreur)): ?>
    <p class="message-erreur"><?= e($erreur) ?></p>
<?php endif; ?>

<form method="post" action="<?= e(url('import')) ?>" class="carte carte-formulaire">
    <?= champ_csrf() ?>
    <textarea name="code" class="code" rows="10" placeholder="lundi;08:00;10:00;Mathématiques" required><?= e(isset($texte) ? $texte : '') ?></textarea>
    <div><button type="submit" class="btn btn-primaire">Analyser le texte</button></div>
</form>
