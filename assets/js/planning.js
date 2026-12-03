/**
 * Grille de la semaine (templates/planning/_grille.php) :
 *  1. trait de l'heure actuelle ;
 *  2. déplacement et redimensionnement des créneaux à la souris.
 *
 * Les réglages viennent des attributs data-* de #grille-corps.
 */
(function () {
    const grille = document.getElementById('grille-corps');
    if (!grille) return;

    const reglages = {
        borneDebut: parseInt(grille.dataset.borneDebut, 10), // minutes
        borneFin: parseInt(grille.dataset.borneFin, 10),     // minutes
        pxParHeure: parseInt(grille.dataset.pxHeure, 10),
        pas: parseInt(grille.dataset.pas, 10) || 15,         // minutes
        urlDeplacer: grille.dataset.urlDeplacer,
    };

    /** Position verticale (px) d'une heure en minutes. */
    function position(minutes) {
        return ((minutes - reglages.borneDebut) / 60) * reglages.pxParHeure;
    }

    /** Minutes correspondant à une position verticale (px), arrondies au pas. */
    function minutesA(y) {
        return reglages.borneDebut + Math.round((y / reglages.pxParHeure * 60) / reglages.pas) * reglages.pas;
    }

    heureActuelle();
    glisserDeposer();

    // ------------------------------------------------------------------
    // 1. Trait de l'heure actuelle
    //    Placé à l'heure courante, rafraîchi toutes les 20 s. Cache le repère
    //    d'heure qu'il recouvre et entoure le créneau en cours du jour.
    // ------------------------------------------------------------------
    function heureActuelle() {
        const trait = document.getElementById('maintenant');
        if (!trait) return;

        const etiquette = document.getElementById('maintenant-heure');
        const traitJour = document.getElementById('maintenant-jour');
        const reperes = Array.from(grille.querySelectorAll('.repere-heure'));

        function mettreAJour() {
            const d = new Date();
            const minutes = d.getHours() * 60 + d.getMinutes() + d.getSeconds() / 60;
            const visible = minutes >= reglages.borneDebut && minutes <= reglages.borneFin;
            const top = position(minutes) + 'px';

            trait.style.display = visible ? '' : 'none';
            trait.style.top = top;
            etiquette.textContent = Vesperia.enHeure(d.getHours() * 60 + d.getMinutes());
            if (traitJour) {
                traitJour.style.display = visible ? '' : 'none';
                traitJour.style.top = top;
            }

            reperes.forEach(function (repere, i) {
                const recouvert = Math.abs(i * reglages.pxParHeure - position(minutes)) < 14;
                repere.classList.toggle('masque', visible && recouvert);
            });

            grille.querySelectorAll('.creneau-grille').forEach(function (c) {
                const aujourdhui = c.parentElement.classList.contains('aujourdhui');
                const enCours = minutes >= parseInt(c.dataset.debut, 10) && minutes < parseInt(c.dataset.fin, 10);
                c.classList.toggle('en-cours', aujourdhui && enCours);
            });
        }

        mettreAJour();
        setInterval(mettreAJour, 20000);
    }

    // ------------------------------------------------------------------
    // 2. Glisser-déposer
    //    - clic simple : ouvre la modification (le lien fonctionne normalement) ;
    //    - glisser le créneau : change le jour et l'horaire, durée conservée ;
    //    - glisser la poignée du bas : change l'heure de fin.
    //    Enregistrement à la fin du geste, puis rechargement de la page.
    // ------------------------------------------------------------------
    function glisserDeposer() {
        const colonnes = Array.from(grille.querySelectorAll('.jour-colonne-grille'));
        let geste = null;          // geste en cours
        let ignorerClicJusqua = 0; // évite d'ouvrir le créneau juste après un glisser

        /** Colonne sous la souris (ou la plus proche si on sort de la grille). */
        function colonneSous(x) {
            let meilleure = colonnes[0];
            let distance = Infinity;
            colonnes.forEach(function (col) {
                const r = col.getBoundingClientRect();
                const d = x >= r.left && x <= r.right ? 0 : Math.min(Math.abs(x - r.left), Math.abs(x - r.right));
                if (d < distance) { meilleure = col; distance = d; }
            });
            return meilleure;
        }

        grille.addEventListener('pointerdown', function (e) {
            const el = e.target.closest('.creneau-grille');
            if (!el || e.button !== 0) return;
            e.preventDefault();

            const debut = parseInt(el.dataset.debut, 10);
            const fin = parseInt(el.dataset.fin, 10);
            geste = {
                el: el,
                mode: e.target.closest('.poignee') ? 'redimensionner' : 'deplacer',
                actif: false,
                departX: e.clientX,
                departY: e.clientY,
                decalageY: e.clientY - el.getBoundingClientRect().top + 2,
                horaire: el.querySelector('.horaire'),
                initial: { jour: el.parentElement.dataset.jour, debut: debut, duree: fin - debut },
                jour: el.parentElement.dataset.jour,
                debut: debut,
                duree: fin - debut,
            };
        });

        document.addEventListener('pointermove', function (e) {
            if (!geste) return;

            // On ne démarre qu'après 5 px de mouvement, pour laisser passer les clics
            if (!geste.actif) {
                if (Math.hypot(e.clientX - geste.departX, e.clientY - geste.departY) < 5) return;
                geste.actif = true;
                geste.el.classList.add('en-deplacement');
                grille.classList.add(geste.mode === 'redimensionner' ? 'redim-actif' : 'glisse-actif');
            }

            if (geste.mode === 'redimensionner') {
                redimensionner(e);
            } else {
                deplacer(e);
            }
            geste.horaire.textContent = Vesperia.enHeure(geste.debut) + ' – ' + Vesperia.enHeure(geste.debut + geste.duree);
        });

        function redimensionner(e) {
            const y = e.clientY - geste.el.parentElement.getBoundingClientRect().top;
            const fin = Math.max(geste.debut + reglages.pas, Math.min(minutesA(y), reglages.borneFin));
            geste.duree = fin - geste.debut;
            geste.el.style.height = Math.max((geste.duree / 60) * reglages.pxParHeure - 4, 22) + 'px';
        }

        function deplacer(e) {
            const col = colonneSous(e.clientX);
            const y = e.clientY - col.getBoundingClientRect().top - geste.decalageY;
            const debut = Math.max(reglages.borneDebut, Math.min(minutesA(y), reglages.borneFin - geste.duree));

            if (col !== geste.el.parentElement) col.appendChild(geste.el);
            colonnes.forEach(function (c) { c.classList.toggle('survol-drop', c === col); });

            geste.jour = col.dataset.jour;
            geste.debut = debut;
            geste.el.style.top = (position(debut) + 2) + 'px';
        }

        function terminer() {
            if (!geste) return;
            const g = geste;
            geste = null;
            colonnes.forEach(function (c) { c.classList.remove('survol-drop'); });
            grille.classList.remove('glisse-actif', 'redim-actif');

            // Un clic sur la poignée ne doit pas ouvrir le créneau
            if (g.actif || g.mode === 'redimensionner') {
                ignorerClicJusqua = Date.now() + 400;
            }
            if (!g.actif) return;

            g.el.classList.remove('en-deplacement');
            const inchange = g.jour === g.initial.jour && g.debut === g.initial.debut && g.duree === g.initial.duree;
            if (inchange) return;

            g.el.classList.add('en-sauvegarde');
            Vesperia.envoyer(reglages.urlDeplacer, {
                id: g.el.dataset.id,
                jour: g.jour,
                heure_debut: Vesperia.enHeure(g.debut),
                heure_fin: Vesperia.enHeure(Math.min(g.debut + g.duree, 23 * 60 + 59)),
            })
                .then(function (reponse) {
                    if (!reponse.succes) alert('Le déplacement a échoué : ' + (reponse.erreur || ''));
                    location.reload();
                })
                .catch(function () {
                    alert('Erreur lors du déplacement du créneau.');
                    location.reload();
                });
        }

        document.addEventListener('pointerup', terminer);
        document.addEventListener('pointercancel', terminer);

        grille.addEventListener('click', function (e) {
            if (Date.now() < ignorerClicJusqua) e.preventDefault();
        }, true);
    }
})();
