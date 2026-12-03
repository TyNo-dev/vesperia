/**
 * Page profil : aperçu immédiat du thème et de la couleur d'interface,
 * avant même d'enregistrer le formulaire.
 *
 *   data-apercu-theme="sombre"     -> applique le thème (assets/js/theme.js)
 *   data-apercu-accent="<css>"     -> remplace les règles de <style id="style-accent">
 */
document.addEventListener('change', function (e) {
    const theme = e.target.getAttribute('data-apercu-theme');
    if (theme && window.VesperiaTheme) {
        VesperiaTheme.appliquer(theme, true);
    }

    const css = e.target.getAttribute('data-apercu-accent');
    const style = document.getElementById('style-accent');
    if (css && style) {
        style.textContent = css;
    }
});
