/**
 * Formulaire de créneau (templates/creneaux/formulaire.php) :
 *  - affiche les champs du type choisi (blocs data-pour-type="...") ;
 *  - pour un module, calcule l'heure de fin d'après sa durée.
 */
(function () {
    const formulaire = document.getElementById('formulaire-creneau');
    if (!formulaire) return;

    const champType = formulaire.querySelector('#type');
    const champModule = formulaire.querySelector('#module_id');
    const champDebut = formulaire.querySelector('#heure_debut');
    const champFin = formulaire.querySelector('#heure_fin');

    function afficherChampsDuType() {
        formulaire.querySelectorAll('[data-pour-type]').forEach(function (bloc) {
            const types = bloc.getAttribute('data-pour-type').split(' ');
            bloc.hidden = types.indexOf(champType.value) === -1;
        });
    }

    function calculerHeureFin() {
        if (champType.value !== 'module' || !champModule || !champModule.value || !champDebut.value) return;

        const duree = parseInt(champModule.selectedOptions[0].getAttribute('data-duree'), 10);
        if (!duree) return;

        const parties = champDebut.value.split(':');
        const fin = (parseInt(parties[0], 10) * 60 + parseInt(parties[1], 10) + duree) % (24 * 60);
        champFin.value = Vesperia.enHeure(fin);
    }

    champType.addEventListener('change', function () {
        afficherChampsDuType();
        calculerHeureFin();
    });
    champDebut.addEventListener('change', calculerHeureFin);
    if (champModule) champModule.addEventListener('change', calculerHeureFin);

    afficherChampsDuType();
})();
