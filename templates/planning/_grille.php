<?php
/**
 * Grille horaire de la semaine.
 *
 * Le JavaScript (assets/js/planning.js) lit les attributs data-* pour :
 * - déplacer / redimensionner les créneaux (data-debut, data-fin en minutes) ;
 * - placer le trait de l'heure actuelle.
 *
 * @var App\Services\Planning $planning
 */
use App\Core\Config;

$jours = $planning->joursAffiches();
$parJour = $planning->parJour();
$px = $planning->pxParHeure();
$colonnes = 'grid-template-columns: 52px repeat(' . count($jours) . ', 1fr);';
$topMaintenant = $planning->positionMaintenant();
$cacherMaintenant = $planning->maintenantVisible() ? '' : ' display: none;';
?>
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
         data-pas="<?= (int) Config::get('planning.pas_minutes') ?>"
         data-url-deplacer="<?= e(url('planning/deplacer')) ?>">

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
                    <a href="<?= e(url('creneaux/modifier', ['id' => $c['id']])) ?>"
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
