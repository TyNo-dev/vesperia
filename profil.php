<?php
/**
 * Page profil : photo, informations, personnalisation, mot de passe, suppression du compte.
 *
 * Chaque formulaire de la page envoie un champ caché "action" qui dit quoi faire.
 * Après traitement, on revient sur la page à la bonne section (#photo, #infos…),
 * avec un message affiché dans cette section.
 *
 * Reçoit aussi le bouton soleil/lune de la barre du haut (action "theme", en JSON).
 */
require 'includes/init.php';

/** Message dans une section de la page, puis retour à cette section. */
function retour_profil($type, $message, $section)
{
    flash($type, $message, $section);
    rediriger('profil.php#' . $section);
}

if (est_post()) {
    switch (champ('action')) {

        // --- Bouton soleil/lune (appel JavaScript) ---
        case 'theme':
            $theme = champ('theme');
            if (!array_key_exists($theme, Apparence::themes())) {
                json(['succes' => false, 'erreur' => 'Thème inconnu'], 422);
            }
            Utilisateur::modifierTheme($moi['id'], $theme);
            json(['succes' => true]);
            break;

        // --- Photo ---
        case 'photo':
            try {
                $chemin = Avatar::enregistrer(isset($_FILES['photo']) ? $_FILES['photo'] : null, $moi['id']);
            } catch (InvalidArgumentException $e) {
                retour_profil('erreur', $e->getMessage(), 'photo');
            }
            Avatar::supprimer($moi['avatar']);
            Utilisateur::modifierAvatar($moi['id'], $chemin);
            retour_profil('succes', "Photo de profil mise à jour.", 'photo');
            break;

        case 'supprimer-photo':
            Avatar::supprimer($moi['avatar']);
            Utilisateur::modifierAvatar($moi['id'], null);
            retour_profil('succes', "Photo supprimée : tes initiales sont affichées à la place.", 'photo');
            break;

        case 'couleur-avatar':
            $couleur = champ('couleur_avatar');
            if (!array_key_exists($couleur, Apparence::degradesAvatar())) {
                retour_profil('erreur', "Couleur inconnue.", 'photo');
            }
            Utilisateur::modifierCouleurAvatar($moi['id'], $couleur);
            retour_profil('succes', "Couleur de l'avatar mise à jour.", 'photo');
            break;

        // --- Informations ---
        case 'infos':
            $prenom = champ('prenom');
            $nom = champ('nom');
            $email = champ('email');
            $formation = champ('formation');

            if ($nom === '' || $email === '') {
                retour_profil('erreur', "Le nom et l'email sont obligatoires.", 'infos');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                retour_profil('erreur', "Cette adresse email n'est pas valide.", 'infos');
            }
            if (mb_strlen($prenom) > 100 || mb_strlen($nom) > 100 || mb_strlen($formation) > 150) {
                retour_profil('erreur', "Un des champs est trop long.", 'infos');
            }
            if (Utilisateur::emailUtilise($email, $moi['id'])) {
                retour_profil('erreur', "Un autre compte utilise déjà cet email.", 'infos');
            }
            Utilisateur::modifierInfos($moi['id'], $prenom ?: null, $nom, $email, $formation ?: null);
            retour_profil('succes', "Informations enregistrées.", 'infos');
            break;

        // --- Personnalisation ---
        case 'personnalisation':
            $accent = champ('couleur_accent');
            $theme = champ('theme');
            $debut = (int) champ('heure_debut_grille');
            $fin = (int) champ('heure_fin_grille');

            if (!array_key_exists($accent, Apparence::couleursAccent())) {
                retour_profil('erreur', "Couleur inconnue.", 'personnalisation');
            }
            if (!array_key_exists($theme, Apparence::themes())) {
                retour_profil('erreur', "Thème inconnu.", 'personnalisation');
            }
            if ($debut < 0 || $fin > 24 || $fin <= $debut) {
                retour_profil('erreur', "L'heure de fin de la grille doit être après l'heure de début.", 'personnalisation');
            }
            Utilisateur::modifierPreferences($moi['id'], $accent, $theme, isset($_POST['afficher_weekend']), $debut, $fin);
            retour_profil('succes', "Préférences enregistrées.", 'personnalisation');
            break;

        // --- Mot de passe ---
        case 'mot-de-passe':
            $nouveau = champ_brut('nouveau');

            if (!password_verify(champ_brut('actuel'), $moi['mot_de_passe'])) {
                retour_profil('erreur', "Le mot de passe actuel est incorrect.", 'securite');
            }
            if (strlen($nouveau) < 6) {
                retour_profil('erreur', "Le nouveau mot de passe doit faire au moins 6 caractères.", 'securite');
            }
            if ($nouveau !== champ_brut('confirmation')) {
                retour_profil('erreur', "Les deux nouveaux mots de passe ne correspondent pas.", 'securite');
            }
            Utilisateur::modifierMotDePasse($moi['id'], $nouveau);
            retour_profil('succes', "Mot de passe modifié.", 'securite');
            break;

        // --- Suppression du compte ---
        case 'supprimer-compte':
            if (!isset($_POST['confirmer']) || !password_verify(champ_brut('mot_de_passe'), $moi['mot_de_passe'])) {
                retour_profil('erreur', "Mot de passe incorrect ou case non cochée : rien n'a été supprimé.", 'danger');
            }
            Avatar::supprimer($moi['avatar']);
            Utilisateur::supprimer($moi['id']);
            deconnecter();
            rediriger('connexion.php');
            break;
    }
    rediriger('profil.php');
}

// ---------------------------------------------------------------------
// Affichage
// ---------------------------------------------------------------------
$stats = Creneau::statistiques($moi['id']);
$nbModules = Module::compter($moi['id']);
$membreDepuis = Temps::moisAnnee($moi['created_at']);
$initiales = Apparence::initiales($moi);
$iconesTheme = ['clair' => 'soleil', 'sombre' => 'lune', 'auto' => 'ecran'];

$titre = 'Mon profil';
$styles = ['profil.css'];
$scripts = ['profil.js'];
require 'includes/header.php';
?>

<section class="carte carte-profil" id="profil">
    <div class="profil-banniere"></div>
    <div class="profil-entete">
        <?= avatar($moi, 96, 'avatar-grand') ?>
        <div class="profil-identite">
            <h1><?= e(Apparence::nomComplet($moi)) ?></h1>
            <p><?= e($moi['formation'] ?: 'Ajoute ta formation ou ton établissement ci-dessous') ?></p>
        </div>
        <div class="profil-stats">
            <div><strong><?= (int) $stats['nb'] ?></strong><span>créneaux</span></div>
            <div><strong><?= round($stats['minutes'] / 60, 1) ?> h</strong><span>par semaine</span></div>
            <div><strong><?= (int) $nbModules ?></strong><span>modules</span></div>
            <?php if ($membreDepuis): ?>
                <div><strong><?= e($membreDepuis) ?></strong><span>membre depuis</span></div>
            <?php endif; ?>
        </div>
    </div>
</section>

<div class="grille-profil">

    <!-- Photo de profil -->
    <section class="carte" id="photo">
        <h2 class="titre-carte"><?= icone('camera') ?> Photo de profil</h2>
        <?= messages_flash('photo') ?>

        <div class="bloc-avatar">
            <?= avatar($moi, 80) ?>
            <div class="bloc-avatar-actions">
                <form method="post" enctype="multipart/form-data">
                    <?= champ_csrf() ?>
                    <input type="hidden" name="action" value="photo">
                    <input type="hidden" name="MAX_FILE_SIZE" value="<?= (int) config('avatars.poids_max') ?>">
                    <label class="btn btn-primaire btn-petit champ-fichier">
                        <?= icone('camera', 16) ?> <?= $moi['avatar'] ? 'Changer la photo' : 'Choisir une photo' ?>
                        <input type="file" name="photo" accept="image/jpeg,image/png,image/gif" data-soumission-auto>
                    </label>
                </form>
                <?php if ($moi['avatar']): ?>
                    <form method="post">
                        <?= champ_csrf() ?>
                        <input type="hidden" name="action" value="supprimer-photo">
                        <button type="submit" class="btn btn-fantome btn-petit"><?= icone('corbeille', 16) ?> Retirer</button>
                    </form>
                <?php endif; ?>
                <p class="aide">JPG, PNG ou GIF, <?= round(config('avatars.poids_max') / 1048576) ?> Mo maximum. L'image est recadrée en carré.</p>
            </div>
        </div>

        <form method="post" class="bloc-couleurs">
            <?= champ_csrf() ?>
            <input type="hidden" name="action" value="couleur-avatar">
            <p class="sous-titre">Couleur des initiales <?= $moi['avatar'] ? '<span class="aide">(utilisée si tu retires ta photo)</span>' : '' ?></p>
            <div class="nuancier">
                <?php foreach (Apparence::degradesAvatar() as $cle => $d): ?>
                    <label class="pastille-choix" title="<?= e($d[0]) ?>">
                        <input type="radio" name="couleur_avatar" value="<?= e($cle) ?>" <?= $moi['couleur_avatar'] === $cle ? 'checked' : '' ?> data-soumission-auto>
                        <span style="background: linear-gradient(135deg, <?= e($d[1]) ?>, <?= e($d[2]) ?>);"><?= e($initiales) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </form>
    </section>

    <!-- Informations -->
    <section class="carte" id="infos">
        <h2 class="titre-carte"><?= icone('utilisateur') ?> Informations</h2>
        <?= messages_flash('infos') ?>
        <form method="post" class="formulaire-colonnes">
            <?= champ_csrf() ?>
            <input type="hidden" name="action" value="infos">
            <label>Prénom
                <input type="text" name="prenom" maxlength="100" value="<?= e($moi['prenom']) ?>">
            </label>
            <label>Nom
                <input type="text" name="nom" maxlength="100" required value="<?= e($moi['nom']) ?>">
            </label>
            <label class="pleine-largeur">Email
                <input type="email" name="email" maxlength="150" required value="<?= e($moi['email']) ?>">
            </label>
            <label class="pleine-largeur">Formation / établissement
                <input type="text" name="formation" maxlength="150" placeholder="ex : BUT Informatique — 2e année" value="<?= e($moi['formation']) ?>">
            </label>
            <div class="pleine-largeur"><button type="submit" class="btn btn-primaire">Enregistrer</button></div>
        </form>
    </section>

    <!-- Personnalisation -->
    <section class="carte" id="personnalisation">
        <h2 class="titre-carte"><?= icone('palette') ?> Personnalisation</h2>
        <?= messages_flash('personnalisation') ?>
        <form method="post" class="formulaire-pile">
            <?= champ_csrf() ?>
            <input type="hidden" name="action" value="personnalisation">

            <div>
                <p class="sous-titre">Thème</p>
                <div class="choix-theme">
                    <?php foreach (Apparence::themes() as $cle => $libelle): ?>
                        <label>
                            <input type="radio" name="theme" value="<?= e($cle) ?>" <?= Apparence::themeDe($moi) === $cle ? 'checked' : '' ?>
                                   data-apercu-theme="<?= e($cle) ?>">
                            <span><?= icone($iconesTheme[$cle], 18) ?> <?= e($libelle) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="aide">Automatique suit le réglage clair / sombre de ton ordinateur ou de ton téléphone.</p>
            </div>

            <div>
                <p class="sous-titre">Couleur de l'interface</p>
                <div class="nuancier">
                    <?php foreach (Apparence::couleursAccent() as $cle => $c): ?>
                        <label class="pastille-accent" title="<?= e($c[0]) ?>">
                            <input type="radio" name="couleur_accent" value="<?= e($cle) ?>" <?= $moi['couleur_accent'] === $cle ? 'checked' : '' ?>
                                   data-apercu-accent="<?= e(Apparence::cssAccent($c)) ?>">
                            <span style="--pastille-fond: <?= e($c[1]) ?>; --pastille-texte: <?= e($c[2]) ?>; --pastille-fond-sombre: <?= e($c[3]) ?>; --pastille-texte-sombre: <?= e($c[4]) ?>;"><?= icone('coche', 16) ?></span>
                            <small><?= e($c[0]) ?></small>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <label class="interrupteur">
                <input type="checkbox" name="afficher_weekend" <?= $moi['afficher_weekend'] ? 'checked' : '' ?>>
                <span class="interrupteur-piste"></span>
                <span class="interrupteur-texte">
                    Afficher le samedi et le dimanche
                    <small>Dans la grille de la semaine</small>
                </span>
            </label>

            <div class="formulaire-colonnes">
                <label>La grille commence à
                    <select name="heure_debut_grille">
                        <?php for ($h = 0; $h <= 23; $h++): ?>
                            <option value="<?= $h ?>" <?= (int) $moi['heure_debut_grille'] === $h ? 'selected' : '' ?>><?= sprintf('%02d:00', $h) ?></option>
                        <?php endfor; ?>
                    </select>
                </label>
                <label>et se termine à
                    <select name="heure_fin_grille">
                        <?php for ($h = 1; $h <= 24; $h++): ?>
                            <option value="<?= $h ?>" <?= (int) $moi['heure_fin_grille'] === $h ? 'selected' : '' ?>><?= sprintf('%02d:00', $h) ?></option>
                        <?php endfor; ?>
                    </select>
                </label>
            </div>
            <p class="aide">La grille s'agrandit toute seule si un créneau dépasse ces horaires.</p>

            <div><button type="submit" class="btn btn-primaire">Enregistrer les préférences</button></div>
        </form>
    </section>

    <!-- Mot de passe -->
    <section class="carte" id="securite">
        <h2 class="titre-carte"><?= icone('cadenas') ?> Mot de passe</h2>
        <?= messages_flash('securite') ?>
        <form method="post" class="formulaire-pile">
            <?= champ_csrf() ?>
            <input type="hidden" name="action" value="mot-de-passe">
            <label>Mot de passe actuel
                <input type="password" name="actuel" required autocomplete="current-password">
            </label>
            <div class="formulaire-colonnes">
                <label>Nouveau mot de passe
                    <input type="password" name="nouveau" required minlength="6" autocomplete="new-password">
                </label>
                <label>Confirmation
                    <input type="password" name="confirmation" required minlength="6" autocomplete="new-password">
                </label>
            </div>
            <div><button type="submit" class="btn btn-primaire">Changer le mot de passe</button></div>
        </form>
    </section>

    <!-- Suppression du compte -->
    <section class="carte carte-danger pleine-largeur" id="danger">
        <h2 class="titre-carte"><?= icone('alerte') ?> Supprimer mon compte</h2>
        <?= messages_flash('danger') ?>
        <p>Supprime définitivement ton compte, tous tes créneaux et tous tes modules. Cette action est irréversible.</p>
        <form method="post" class="formulaire-danger"
              data-confirmation="Supprimer définitivement ton compte et toutes tes données ?">
            <?= champ_csrf() ?>
            <input type="hidden" name="action" value="supprimer-compte">
            <label>Ton mot de passe
                <input type="password" name="mot_de_passe" required autocomplete="current-password">
            </label>
            <label class="case-confirmation">
                <input type="checkbox" name="confirmer" required>
                Je comprends que mes données seront perdues
            </label>
            <button type="submit" class="btn btn-danger">Supprimer mon compte</button>
        </form>
    </section>

</div>

<?php require 'includes/footer.php'; ?>
