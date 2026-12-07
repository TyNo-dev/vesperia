<?php
/**
 * Création d'un compte.
 */
$pagePublique = true;
require 'includes/init.php';

if ($moi) {
    rediriger('index.php');
}

$erreur = null;
$nom = '';
$email = '';

if (est_post()) {
    $nom = champ('nom');
    $email = champ('email');
    $motDePasse = champ_brut('mot_de_passe');

    if ($nom === '' || $email === '' || $motDePasse === '') {
        $erreur = "Merci de remplir tous les champs.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = "Cette adresse email n'est pas valide.";
    } elseif (strlen($motDePasse) < 6) {
        $erreur = "Le mot de passe doit faire au moins 6 caractères.";
    } elseif (Utilisateur::emailUtilise($email)) {
        $erreur = "Un compte existe déjà avec cet email.";
    }

    if (!$erreur) {
        $estPremierCompte = Utilisateur::compter() === 0;
        $id = Utilisateur::creer($nom, $email, $motDePasse);

        // Données créées avant l'ajout des comptes : on les donne au premier inscrit
        if ($estPremierCompte) {
            Utilisateur::rattacherDonneesSansProprietaire($id);
        }

        connecter(Utilisateur::trouver($id));
        rediriger('index.php');
    }
}

$titre = 'Créer un compte';
$pageSimple = true;
require 'includes/header.php';
?>

<?php if ($erreur): ?>
    <p class="message-erreur"><?= e($erreur) ?></p>
<?php endif; ?>

<form method="post" class="carte carte-formulaire">
    <?= champ_csrf() ?>
    <label>Nom
        <input type="text" name="nom" maxlength="100" required autofocus value="<?= e($nom) ?>">
    </label>
    <label>Email
        <input type="email" name="email" maxlength="150" required autocomplete="email" value="<?= e($email) ?>">
    </label>
    <label>Mot de passe <span class="aide">(6 caractères minimum)</span>
        <input type="password" name="mot_de_passe" required minlength="6" autocomplete="new-password">
    </label>
    <button type="submit" class="btn btn-primaire">Créer mon compte</button>
</form>

<p class="lien-bas">Déjà un compte ? <a href="connexion.php">Se connecter</a></p>

<?php require 'includes/footer.php'; ?>
