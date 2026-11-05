<?php
/**
 * Polices et réglages mPDF propres au plugin.
 *
 * Ces déclarations étaient auparavant ajoutées directement dans
 * mpdf/vendor/mpdf/mpdf/src/Config/FontVariables.php (et LanguageToFont.php),
 * ce qui était perdu à chaque mise à jour de mPDF. Elles sont désormais
 * injectées via la configuration de mPDF ; les fichiers TTF sont dans /fonts.
 *
 * À charger APRÈS mpdf/vendor/autoload.php.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Dossier des polices embarquées par le plugin.
 */
function wpcf7pdf_get_fonts_dir() {
    return WPCF7PDF_DIR . 'fonts';
}

/**
 * Déclarations des polices embarquées (format "fontdata" de mPDF).
 */
function wpcf7pdf_get_custom_fontdata() {

    return array(
        'times-new-roman-cyr' => array(
            'R' => 'times-new-roman-cyr.ttf',
        ),
        /* Japonais (IPA) */
        'ipamp' => array(
            'R' => 'ipamp.ttf',
            'sip-ext' => 'ipagp',
        ),
        'ipagp' => array(
            'R' => 'ipagp.ttf',
            'sip-ext' => 'ipagp',
        ),
        'ipam' => array(
            'R' => 'ipam.ttf',
            'sip-ext' => 'ipagp',
        ),
        'ipag' => array(
            'R' => 'ipag.ttf',
            'sip-ext' => 'ipagp',
        ),
        /* Font Awesome */
        'fontawesome' => array(
            'R' => 'fontawesome-webfont.ttf',
        ),
        'fontawesome-solid' => array(
            'R' => 'fa-solid-900.ttf',
        ),
        'fontawesome-brands' => array(
            'R' => 'fa-brands-400.ttf',
        ),
        'fontawesome-regular' => array(
            'R' => 'fa-regular-400.ttf',
        ),
        /* Dashicons */
        'dashicons' => array(
            'R' => 'dashicons.ttf',
            'B' => 'dashicons.ttf',
            'I' => 'dashicons.ttf',
            'BI' => 'dashicons.ttf',
        ),
        /* Autres polices */
        'ubuntu' => array(
            'R' => 'Ubuntu.ttf',
            'B' => 'Ubuntu-Bold.ttf',
            'I' => 'Ubuntu-Italic.ttf',
            'BI' => 'Ubuntu-BoldItalic.ttf',
        ),
        'ubuntu-light' => array(
            'R' => 'Ubuntu-Light.ttf',
            'I' => 'Ubuntu-LightItalic.ttf',
        ),
        'ubuntu-medium' => array(
            'R' => 'Ubuntu-Medium.ttf',
            'I' => 'Ubuntu-MediumItalic.ttf',
        ),
        'kolkerbrush-regular' => array(
            'R' => 'KolkerBrush-Regular.ttf',
        ),
        'roboto' => array(
            'R' => 'Roboto-Regular.ttf',
            'B' => 'Roboto-Bold.ttf',
            'I' => 'Roboto-Italic.ttf',
            'BI' => 'Roboto-BoldItalic.ttf',
        ),
        'lato' => array(
            'R' => 'Lato-Regular.ttf',
            'B' => 'Lato-Bold.ttf',
            'I' => 'Lato-Italic.ttf',
            'BI' => 'Lato-BoldItalic.ttf',
        ),
        'poppins' => array(
            'R' => 'Poppins-Regular.ttf',
            'B' => 'Poppins-Bold.ttf',
            'I' => 'Poppins-Italic.ttf',
            'BI' => 'Poppins-BoldItalic.ttf',
        ),
        'montserrat' => array(
            'R' => 'Montserrat-Regular.ttf',
            'B' => 'Montserrat-Bold.ttf',
            'I' => 'Montserrat-Italic.ttf',
            'BI' => 'Montserrat-BoldItalic.ttf',
        ),
        'islandmoments-regular' => array(
            'R' => 'IslandMoments-Regular.ttf',
        ),
        // Alias : la liste des réglages (settings.php) utilise la clé 'islandmoments'
        'islandmoments' => array(
            'R' => 'IslandMoments-Regular.ttf',
        ),
    );
}

/**
 * Réglages mPDF à fusionner dans la configuration passée à new \Mpdf\Mpdf().
 */
function wpcf7pdf_get_mpdf_extra_config() {

    return array(
        'backupSubsFont' => array( 'dejavusanscondensed', 'freesans', 'ipamp', 'sun-exta' ),
        'backupSIPFont' => array( 'ipagp', 'sun-extb' ),
        'languageToFont' => new WPCF7PDF_LanguageToFont(),
    );
}

/**
 * Utilise les polices IPA (au lieu de Sun-ExtA) pour le japonais.
 */
class WPCF7PDF_LanguageToFont extends \Mpdf\Language\LanguageToFont {

    public function getLanguageOptions( $llcc, $adobeCJK ) {

        $tags = explode( '-', $llcc );
        $lang = strtolower( $tags[0] );

        if ( $lang === 'ja' || $lang === 'jpn' ) {
            return array( false, $adobeCJK ? 'ipamp,ipagp,sjis' : 'ipamp' );
        }

        return parent::getLanguageOptions( $llcc, $adobeCJK );
    }
}
