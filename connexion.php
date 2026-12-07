<?php
/**
 * Connexion.
 */
$pagePublique = true;
require 'includes/init.php';

if ($moi) {
    rediriger('index.php');
}

$erreur = null;
$email = '';

if (est_post()) {
    $email = champ('email');
    $utilisateur = Utilisateur::trouverParEmail($email);

    if ($utilisateur && password_verify(champ_brut('mot_de_passe'), $utilisateur['mot_de_passe'])) {
        connecter($utilisateur);
        rediriger('index.php');
    }
    $erreur = "Email ou mot de passe incorrect.";
}

$titre = 'Connexion';
$pageSimple = true;
require 'includes/header.php';
?>

<?php if ($erreur): ?>
    <p class="message-erreur"><?= e($erreur) ?></p>
<?php endif; ?>

<form method="post" class="carte carte-formulaire">
    <?= champ_csrf() ?>
    <label>Email
        <input type="email" name="email" required autofocus autocomplete="email" value="<?= e($email) ?>">
    </label>
    <label>Mot de passe
        <input type="password" name="mot_de_passe" required autocomplete="current-password">
    </label>
    <button type="submit" class="btn btn-primaire">Se connecter</button>
</form>

<p class="lien-bas">Pas encore de compte ? <a href="inscription.php">Créer un compte</a></p>

<?php require 'includes/footer.php'; ?>
