<?php
namespace App\Services;

/**
 * Tout ce qui concerne les couleurs : thème de l'interface, avatars,
 * et couleur attribuée à chaque matière.
 */
class Apparence
{
    /**
     * Couleurs d'interface proposées dans le profil.
     * clé (stockée en base) => [libellé, fond clair, texte clair, fond sombre, texte sombre]
     *
     * Les deux premières teintes servent au thème clair (fond teinté, texte foncé),
     * les deux dernières au thème sombre (fond translucide, texte lumineux).
     */
    public static function couleursAccent()
    {
        return [
            'lavande' => ['Lavande', '#EEE9FE', '#6D4AE0', 'rgba(124,92,250,0.20)', '#B4A0FF'],
            'ciel'    => ['Ciel',    '#E3ECFF', '#3258C9', 'rgba(76,125,240,0.20)', '#8CAEFF'],
            'menthe'  => ['Menthe',  '#DFF5EA', '#2B7A52', 'rgba(63,169,124,0.20)', '#5FD09F'],
            'peche'   => ['Pêche',   '#FDEADD', '#C25A1F', 'rgba(240,138,75,0.20)', '#F5A26E'],
            'rose'    => ['Rose',    '#FDE3E8', '#C23A5B', 'rgba(232,97,140,0.20)', '#F48BA9'],
            'encre'   => ['Encre',   '#ECECF1', '#17171F', 'rgba(255,255,255,0.10)', '#ECECF1'],
        ];
    }

    /**
     * Règles CSS de la couleur d'accent, pour les deux thèmes
     * (insérées dans le <head> par la mise en page).
     */
    public static function cssAccent(array $accent)
    {
        return sprintf(
            ':root { --lavande: %s; --lavande-fonce: %s; } :root[data-theme="sombre"] { --lavande: %s; --lavande-fonce: %s; }',
            $accent[1], $accent[2], $accent[3], $accent[4]
        );
    }

    /** Thèmes d'affichage : clé (stockée en base) => libellé. */
    public static function themes()
    {
        return [
            'clair'  => 'Clair',
            'sombre' => 'Sombre',
            'auto'   => 'Automatique',
        ];
    }

    /** Thème choisi par l'utilisateur ("auto" si aucun utilisateur ou valeur inconnue). */
    public static function themeDe($utilisateur)
    {
        $theme = isset($utilisateur['theme']) ? $utilisateur['theme'] : 'auto';
        return array_key_exists($theme, self::themes()) ? $theme : 'auto';
    }

    /** Couleur d'interface d'un utilisateur, avec repli sur la couleur par défaut. */
    public static function accentDe($utilisateur)
    {
        $accents = self::couleursAccent();
        $cle = isset($utilisateur['couleur_accent']) ? $utilisateur['couleur_accent'] : '';
        return isset($accents[$cle]) ? $accents[$cle] : $accents['lavande'];
    }

    /**
     * Dégradés proposés pour l'avatar à initiales.
     * clé (stockée en base) => [libellé, couleur de départ, couleur d'arrivée]
     */
    public static function degradesAvatar()
    {
        return [
            'aurore' => ['Aurore', '#C9B8FF', '#FFC9A8'],
            'ocean'  => ['Océan',  '#A8D8FF', '#B8F0D8'],
            'corail' => ['Corail', '#FFB8B8', '#FFE0A8'],
            'foret'  => ['Forêt',  '#B8E6C9', '#E6F0A8'],
            'lilas'  => ['Lilas',  '#E0C9FF', '#FFC9E6'],
            'brume'  => ['Brume',  '#D5D9E3', '#F1E7DA'],
        ];
    }

    /**
     * Couleur stable déduite d'un texte : une même matière a toujours la même couleur.
     */
    public static function couleurDepuisTexte($texte)
    {
        $palette = [
            '#7C5CFA', '#F08A4B', '#3FA97C', '#4C7DF0', '#E8618C',
            '#E0A526', '#2FA4B9', '#A15CE0', '#5E9E3A', '#D9573B',
            '#5865D8', '#C2589F',
        ];
        return $palette[abs(crc32((string) $texte)) % count($palette)];
    }

    /** "#7C5CFA" + 0.13 -> "rgba(124,92,250,0.13)" */
    public static function hexVersRgba($hex, $alpha)
    {
        $hex = ltrim($hex, '#');
        return sprintf('rgba(%d,%d,%d,%s)',
            hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2)), $alpha);
    }

    // --- Identité ---

    public static function nomComplet(array $utilisateur)
    {
        $prenom = isset($utilisateur['prenom']) ? $utilisateur['prenom'] : '';
        $nom = isset($utilisateur['nom']) ? $utilisateur['nom'] : '';
        return trim($prenom . ' ' . $nom);
    }

    /** Prénom s'il est renseigné, sinon nom. */
    public static function prenomOuNom(array $utilisateur)
    {
        return !empty($utilisateur['prenom']) ? $utilisateur['prenom'] : $utilisateur['nom'];
    }

    public static function initiales(array $utilisateur)
    {
        $texte = '';
        foreach (preg_split('/\s+/', self::nomComplet($utilisateur)) as $morceau) {
            if ($morceau !== '' && mb_strlen($texte) < 2) {
                $texte .= mb_strtoupper(mb_substr($morceau, 0, 1));
            }
        }
        return $texte !== '' ? $texte : '?';
    }

    /**
     * Rond d'avatar : la photo si elle existe, sinon les initiales sur un dégradé.
     */
    public static function avatarHtml(array $utilisateur, $taille = 44, $classe = '')
    {
        $style = sprintf('width:%dpx;height:%dpx;font-size:%dpx;', $taille, $taille, round($taille * 0.36));
        $classe = trim('avatar ' . $classe);

        $photo = !empty($utilisateur['avatar']) ? RACINE . '/' . $utilisateur['avatar'] : null;
        if ($photo && is_file($photo)) {
            return '<img class="' . e($classe) . '" style="' . $style . '" src="'
                . e($utilisateur['avatar']) . '?v=' . filemtime($photo) . '" alt="Photo de profil">';
        }

        $degrades = self::degradesAvatar();
        $cle = isset($utilisateur['couleur_avatar'], $degrades[$utilisateur['couleur_avatar']])
            ? $utilisateur['couleur_avatar'] : 'aurore';
        $style .= sprintf('background:linear-gradient(135deg,%s,%s);', $degrades[$cle][1], $degrades[$cle][2]);

        return '<span class="' . e($classe) . '" style="' . $style . '">' . e(self::initiales($utilisateur)) . '</span>';
    }
}
