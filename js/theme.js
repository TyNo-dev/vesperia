/**
 * Thème clair / sombre.
 *
 * Chargé dans le <head>, AVANT l'affichage de la page, pour éviter un flash blanc
 * en mode sombre. La balise <html> porte :
 *   data-theme-choisi="clair" | "sombre" | "auto"  (préférence enregistrée dans le profil)
 *   data-theme="clair" | "sombre"                  (thème réellement affiché, lu par le CSS)
 *
 * "auto" suit le réglage de l'appareil, et change en direct si ce réglage change.
 */
(function () {
    const racine = document.documentElement;
    const systemeSombre = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

    /** Thème à afficher pour un choix donné. */
    function resoudre(choix) {
        if (choix === 'auto') {
            return systemeSombre && systemeSombre.matches ? 'sombre' : 'clair';
        }
        return choix === 'sombre' ? 'sombre' : 'clair';
    }

    function appliquer(choix, avecTransition) {
        if (avecTransition) {
            racine.classList.add('theme-transition');
            setTimeout(function () { racine.classList.remove('theme-transition'); }, 300);
        }
        racine.setAttribute('data-theme-choisi', choix);
        racine.setAttribute('data-theme', resoudre(choix));
    }

    appliquer(racine.getAttribute('data-theme-choisi') || 'auto', false);

    if (systemeSombre) {
        const surChangement = function () {
            if (racine.getAttribute('data-theme-choisi') === 'auto') appliquer('auto', true);
        };
        if (systemeSombre.addEventListener) {
            systemeSombre.addEventListener('change', surChangement);
        } else if (systemeSombre.addListener) {
            systemeSombre.addListener(surChangement); // anciens Safari
        }
    }

    window.VesperiaTheme = {
        appliquer: appliquer,
        /** Thème affiché en ce moment : "clair" ou "sombre". */
        actuel: function () { return racine.getAttribute('data-theme'); },
    };
})();
