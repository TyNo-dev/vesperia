<?php
/**
 * Emploi du temps (page d'accueil) : accès rapides, créneaux du jour, grille de la semaine.
 *
 * Reçoit aussi, en POST, les déplacements faits à la souris dans la grille
 * (glisser-déposer, voir js/planning.js) et répond en JSON.
 */
require 'includes/init.php';

// ---------------------------------------------------------------------
// Glisser-déposer : nouveau jour et nouveaux horaires d'un créneau
// ---------------------------------------------------------------------
if (est_post()) {
    $id = (int) champ('id');
    $jour = champ('jour');
    $debut = champ('heure_debut');
    $fin = champ('heure_fin');

    if (!Temps::estJour($jour) || !Temps::heureValide($debut) || !Temps::heureValide($fin) || $fin <= $debut) {
        json(['succes' => false, 'erreur' => 'Jour ou horaires invalides'], 422);
    }
    if (!Creneau::trouver($id, $moi['id'])) {
        json(['succes' => false, 'erreur' => 'Créneau introuvable'], 404);
    }

    Creneau::deplacer($id, $moi['id'], $jour, $debut, $fin);
    json(['succes' => true]);
}

// ---------------------------------------------------------------------
// Préparation de l'affichage (calculs dans includes/Planning.php)
// ---------------------------------------------------------------------
$planning = new Planning(
    Creneau::tousPour($moi['id']),
    $moi,
    Temps::maintenant(),
    Temps::aujourdhui(),
    config('planning.px_par_heure')
);

$creneauxDuJour = $planning->creneauxDuJour();
$libelles = Planning::libellesTypes();

$jours = $planning->joursAffiches();
$parJour = $planning->parJour();
$px = $planning->pxParHeure();
$colonnes = 'grid-template-columns: 52px repeat(' . count($jours) . ', 1fr);';
$topMaintenant = $planning->positionMaintenant();
$cacherMaintenant = $planning->maintenantVisible() ? '' : ' display: none;';

$titre = 'Emploi du temps';
$styles = ['planning.css'];
$scripts = ['planning.js'];
require 'includes/header.php';
?>

<section class="carte">
    <h2 class="titre-section">Accès rapides</h2>
    <div class="grille-raccourcis">
        <a href="creneau.php" class="raccourci">
            <span class="raccourci-icone ton-violet"><?= icone('calendrier-plus', 22) ?></span>
            Ajouter un créneau
        </a>
        <a href="module.php" class="raccourci">
            <span class="raccourci-icone ton-orange"><?= icone('livre', 22) ?></span>
            Créer un module
        </a>
        <a href="modules.php" class="raccourci">
            <span class="raccourci-icone ton-vert"><?= icone('modules', 22) ?></span>
            Gérer mes modules
        </a>
        <a href="import.php" class="raccourci">
            <span class="raccourci-icone ton-bleu"><?= icone('code', 22) ?></span>
            Importer un emploi du temps
        </a>
    </div>
</section>

<div class="barre-outils">
    <div class="barre-outils-gauche">
        <span class="puce-info"><?= icone('calendrier', 16) ?> <?= pluriel($planning->nbTotal(), 'créneau', 'créneaux') ?> cette semaine</span>
        <span class="puce-info"><?= icone('horloge', 16) ?> <?= count($creneauxDuJour) ?> aujourd'hui</span>
    </div>
    <a class="btn btn-primaire" href="creneau.php"><?= icone('plus', 16) ?> Nouveau créneau</a>
</div>

<!-- ================= Aujourd'hui ================= -->
<h3 class="etiquette-section">Aujourd'hui · <?= e(ucfirst($planning->jourActuel())) ?></h3>

<div class="liste-taches">
    <?php foreach ($creneauxDuJour as $c): ?>
        <a href="creneau.php?id=<?= (int) $c['id'] ?>" class="ligne-tache">
            <div class="ligne-tache-titre">
                <span class="pastille" style="background: <?= e($c['couleur']) ?>;"></span>
                <div>
                    <strong><?= e($c['nom']) ?></strong>
                    <small><?= e($c['horaire']) ?><?= $c['notes'] ? ' · ' . e($c['notes']) : '' ?></small>
                </div>
            </div>
            <div class="ligne-tache-infos">
                <span class="badge badge-contour"><?= icone('horloge', 14) ?> <?= Temps::dureeLisible($c['duree']) ?></span>
                <span class="badge <?= e($c['statut'][1]) ?>"><?= e($c['statut'][0]) ?></span>
                <span class="badge badge-type-<?= e($c['type']) ?>"><?= e($libelles[$c['type']]) ?></span>
                <span class="texte-reste"><?= e($c['reste']) ?></span>
                <span class="progression"><span style="width: <?= (int) $c['pourcentage'] ?>%;"></span></span>
                <span class="pourcentage"><?= (int) $c['pourcentage'] ?>%</span>
                <span class="ligne-tache-menu"><?= icone('points') ?></span>
            </div>
        </a>
    <?php endforeach; ?>

    <a href="creneau.php" class="ligne-ajout"><?= icone('plus', 18) ?> Ajouter un créneau</a>
</div>

<!-- ================= Semaine ================= -->
<div class="entete-section">
    <h3 class="etiquette-section">Semaine</h3>
    <span class="aide">
        Glisse un créneau pour le déplacer, tire sa poignée du bas pour changer sa durée
        <?php if ($planning->nbCreneauxMasques()): ?>
            · <a href="profil.php#personnalisation"><?= pluriel($planning->nbCreneauxMasques(), 'créneau', 'créneaux') ?> le week-end masqué<?= $planning->nbCreneauxMasques() > 1 ? 's' : '' ?></a>
        <?php endif; ?>
    </span>
</div>

<!--
    Grille horaire. Le JavaScript (js/planning.js) lit les attributs data-* pour
    déplacer / redimensionner les créneaux et placer le trait de l'heure actuelle.
-->
<section class="carte carte-calendrier">
    <div class="grille-entete" style="<?= $colonnes ?>">
        <div></div>
        <?php foreach ($jours as $jour): ?>
            <div class="jour-titre <?= $jour === $planning->jourActuel() ? 'aujourdhui' : '' ?>">
                <span><?= e(mb_substr($jour, 0, 3)) ?></span>
                <small><?= count($parJour[$jour]) ?></small>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="grille-corps" id="grille-corps"
         style="height: <?= $planning->hauteurTotale() ?>px; <?= $colonnes ?>"
         data-borne-debut="<?= $planning->borneDebut() ?>"
         data-borne-fin="<?= $planning->borneFin() ?>"
         data-px-heure="<?= $px ?>"
         data-pas="<?= (int) config('planning.pas_minutes') ?>"
         data-url-deplacer="index.php">

        <div class="colonne-heures">
            <?php for ($i = 0; $i <= $planning->nbHeures(); $i++): ?>
                <div class="repere-heure" style="top: <?= $i * $px ?>px;">
                    <?= sprintf('%02d:00', $planning->borneDebut() / 60 + $i) ?>
                </div>
            <?php endfor; ?>
        </div>

        <div class="maintenant" id="maintenant" style="top: <?= $topMaintenant ?>px;<?= $cacherMaintenant ?>">
            <span class="maintenant-heure" id="maintenant-heure"><?= date('H:i') ?></span>
        </div>

        <?php foreach ($jours as $jour): ?>
            <div class="jour-colonne-grille <?= $jour === $planning->jourActuel() ? 'aujourdhui' : '' ?>"
                 data-jour="<?= e($jour) ?>"
                 style="background-image: repeating-linear-gradient(to bottom, var(--ligne-grille) 0, var(--ligne-grille) 1px, transparent 1px, transparent <?= $px ?>px);">

                <?php if ($jour === $planning->jourActuel()): ?>
                    <div class="maintenant-jour" id="maintenant-jour" style="top: <?= $topMaintenant ?>px;<?= $cacherMaintenant ?>"></div>
                <?php endif; ?>

                <?php foreach ($parJour[$jour] as $c): ?>
                    <a href="creneau.php?id=<?= (int) $c['id'] ?>"
                       class="creneau-grille <?= e($c['type']) ?>"
                       style="top: <?= $planning->position($c['debut_min']) + 2 ?>px; height: <?= $planning->hauteur($c) - 4 ?>px; background-color: <?= e($c['fond']) ?>; --couleur: <?= e($c['couleur']) ?>;"
                       draggable="false"
                       data-id="<?= (int) $c['id'] ?>"
                       data-debut="<?= $c['debut_min'] ?>"
                       data-fin="<?= $c['fin_min'] ?>">
                        <span class="creneau-titre"><?= e($c['nom']) ?></span>
                        <span class="horaire"><?= e($c['horaire']) ?></span>
                        <span class="poignee" title="Glisser pour changer l'heure de fin"></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
