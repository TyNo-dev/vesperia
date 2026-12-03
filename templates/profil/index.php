<?php
/**
 * Page profil. Chaque section a son formulaire, sa route (voir app/routes.php)
 * et sa zone de messages (même nom que l'ancre de la section).
 *
 * @var array  $moi
 * @var array  $stats        ['nb' => …, 'minutes' => …]
 * @var int    $nbModules
 * @var string $membreDepuis
 * @var array  $accents      Apparence::couleursAccent()
 * @var array  $themes       Apparence::themes()
 * @var array  $degrades     Apparence::degradesAvatar()
 */
use App\Core\Config;
use App\Services\Apparence;

style_page('profil.css');
script_page('profil.js');

$initiales = Apparence::initiales($moi);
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
        <?= partiel('partials/messages', ['zone' => 'photo']) ?>

        <div class="bloc-avatar">
            <?= avatar($moi, 80) ?>
            <div class="bloc-avatar-actions">
                <form method="post" action="<?= e(url('profil/photo')) ?>" enctype="multipart/form-data">
                    <?= champ_csrf() ?>
                    <input type="hidden" name="MAX_FILE_SIZE" value="<?= (int) Config::get('avatars.poids_max') ?>">
                    <label class="btn btn-primaire btn-petit champ-fichier">
                        <?= icone('camera', 16) ?> <?= $moi['avatar'] ? 'Changer la photo' : 'Choisir une photo' ?>
                        <input type="file" name="photo" accept="image/jpeg,image/png,image/gif" data-soumission-auto>
                    </label>
                </form>
                <?php if ($moi['avatar']): ?>
                    <form method="post" action="<?= e(url('profil/photo/supprimer')) ?>">
                        <?= champ_csrf() ?>
                        <button type="submit" class="btn btn-fantome btn-petit"><?= icone('corbeille', 16) ?> Retirer</button>
                    </form>
                <?php endif; ?>
                <p class="aide">JPG, PNG ou GIF, <?= round(Config::get('avatars.poids_max') / 1048576) ?> Mo maximum. L'image est recadrée en carré.</p>
            </div>
        </div>

        <form method="post" action="<?= e(url('profil/couleur-avatar')) ?>" class="bloc-couleurs">
            <?= champ_csrf() ?>
            <p class="sous-titre">Couleur des initiales <?= $moi['avatar'] ? '<span class="aide">(utilisée si tu retires ta photo)</span>' : '' ?></p>
            <div class="nuancier">
                <?php foreach ($degrades as $cle => $d): ?>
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
        <?= partiel('partials/messages', ['zone' => 'infos']) ?>
        <form method="post" action="<?= e(url('profil/infos')) ?>" class="formulaire-colonnes">
            <?= champ_csrf() ?>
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
        <?= partiel('partials/messages', ['zone' => 'personnalisation']) ?>
        <form method="post" action="<?= e(url('profil/personnalisation')) ?>" class="formulaire-pile">
            <?= champ_csrf() ?>

            <div>
                <p class="sous-titre">Thème</p>
                <div class="choix-theme">
                    <?php $iconesTheme = ['clair' => 'soleil', 'sombre' => 'lune', 'auto' => 'ecran']; ?>
                    <?php foreach ($themes as $cle => $libelle): ?>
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
                    <?php foreach ($accents as $cle => $c): ?>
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
        <?= partiel('partials/messages', ['zone' => 'securite']) ?>
        <form method="post" action="<?= e(url('profil/mot-de-passe')) ?>" class="formulaire-pile">
            <?= champ_csrf() ?>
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
        <?= partiel('partials/messages', ['zone' => 'danger']) ?>
        <p>Supprime définitivement ton compte, tous tes créneaux et tous tes modules. Cette action est irréversible.</p>
        <form method="post" action="<?= e(url('profil/supprimer')) ?>" class="formulaire-danger"
              data-confirmation="Supprimer définitivement ton compte et toutes tes données ?">
            <?= champ_csrf() ?>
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
