<?php


defined( 'ABSPATH' )
	or die( 'No direct load ! ' );


/**
 * Settings Class for Contact Form 7.
 *
 * @link https://madeby.restezconnectes.fr/project/send-pdf-for-contact-form-7/
 * @author Florent Maillefaud <contact at restezconnectes.fr> 
 * @since 1.0.0.3
 * @license GPL3 or later
 */

class WPCF7PDF_settings extends cf7_sendpdf {

    /**
     * Sanitize a flat settings map (same rules as update_settings, without persisting).
     * Used by the admin save handler and by JSON import.
     *
     * @param mixed  $tabSettings Source array of key => value.
     * @param int    $type        Optional URL-only mode (3).
     * @return array|false        Sanitized array or false if input is not an array.
     */
    static function sanitize_settings_row( $tabSettings, $type = 0 ) {

        if ( ! isset( $tabSettings ) || ! is_array( $tabSettings ) ) {
            return false;
        }

        $newTabSettings = array();
        foreach ( $tabSettings as $nameSettings => $valueSettings ) {

            if ( $type == 3 ) {
                $newTabSettings[ $nameSettings ] = wp_strip_all_tags( stripslashes( esc_url_raw( $valueSettings ) ) );
            } elseif ( filter_var( $valueSettings, FILTER_VALIDATE_URL ) ) {
                $newTabSettings[ $nameSettings ] = sanitize_url( $valueSettings );
            } elseif ( filter_var( $valueSettings, FILTER_VALIDATE_EMAIL ) ) {
                $newTabSettings[ $nameSettings ] = sanitize_email( $valueSettings );
            } elseif ( $nameSettings == 'generate_pdf' || $nameSettings == 'footer_generate_pdf' || strpos( $nameSettings, 'content_addpdf_' ) !== false ) {
                $arr = WPCF7PDF_prepare::wpcf7pdf_autorizeHtml();
                $newTabSettings[ $nameSettings ] = wp_kses( $valueSettings, $arr );
            } else {
                $newTabSettings[ $nameSettings ] = sanitize_textarea_field( $valueSettings );
            }
            /*
             * Vérification des incompatibilités
             */
            if ( $nameSettings == 'disable-insert' && $valueSettings == 'true' ) {
                $newTabSettings['redirect-to-pdf'] = sanitize_textarea_field( 'false' );
            }
            if ( $nameSettings == 'redirect-to-pdf' && $valueSettings == 'true' ) {
                $newTabSettings['pdf-file-delete'] = sanitize_textarea_field( 'false' );
            }
            if ( $nameSettings == 'pdf-uploads' && $valueSettings == 'false' ) {
                $newTabSettings['pdf-uploads-delete'] = sanitize_textarea_field( 'false' );
            }
        }

        return $newTabSettings;
    }

    /**
     * Sanitize conditional fields map for import (same shape as admin POST handling).
     *
     * @param mixed $raw Decoded JSON value.
     * @return array Empty array means “no conditions” (caller may delete_post_meta).
     */
    static function sanitize_conditional_fields_import( $raw ) {

        if ( empty( $raw ) || ! is_array( $raw ) ) {
            return array();
        }

        $sanitized = array();
        foreach ( $raw as $fieldName => $condData ) {
            if ( is_array( $condData ) && ! empty( $condData['operator'] ) ) {
                $sanitized[ sanitize_text_field( $fieldName ) ] = array(
                    'operator' => sanitize_text_field( $condData['operator'] ),
                    'value'    => isset( $condData['value'] ) ? sanitize_text_field( $condData['value'] ) : '',
                );
            }
        }

        return $sanitized;
    }

    static function update_settings( $idForm, $tabSettings, $nameOption = '', $type = 0 ) {

        if ( empty( $nameOption ) || $nameOption == '' ) {
            return false;
        }

        // Les données de $_POST sont "slashées" : wp_kses() doit recevoir le HTML sans slashes, sinon les attributs
        // (style, colspan...) sont perdus ou altérés. update_post_meta() attend ensuite des données slashées.
        $newTabSettings = self::sanitize_settings_row( wp_unslash( $tabSettings ), $type );
        if ( $newTabSettings === false ) {
            return false;
        }

        update_post_meta( sanitize_text_field( $idForm ), $nameOption, wp_slash( $newTabSettings ) );

        return true;
    }

    static function wpcf7pdf_get_filesystem() {
        static $filesystem;
    
        if ( $filesystem ) {
            return $filesystem;
        }
    
        require_once( ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php' );
        require_once( ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php' );
    
        $filesystem = new WP_Filesystem_Direct( new StdClass() ); // WPCS: override ok.
    
        // Set the permission constants if not already set.
        if ( ! defined( 'FS_CHMOD_DIR' ) ) {
            define( 'FS_CHMOD_DIR', ( @fileperms( ABSPATH ) & 0777 | 0755 ) );
        }
        if ( ! defined( 'FS_CHMOD_FILE' ) ) {
            define( 'FS_CHMOD_FILE', ( @fileperms( ABSPATH . 'index.php' ) & 0777 | 0644 ) );
        }
    
        return $filesystem;
    }

    static function getFontsTab() {
    
        return array(
            'DejaVuSans' => 'dejavusans',
            'DejaVuSansCondensed' => 'dejavusanscondensed',
            'DejaVuSerif' => 'dejavuserif',
            'DejaVuSerifCondensed' => 'dejavuserifcondensed',
            'DejaVuSansMono' => 'dejavusansmono',
            'Ubuntu' => 'ubuntu',
            'Ubuntu-Medium' => 'ubuntu-medium',
            'Ubuntu-Light' => 'ubuntu-light',
            'Roboto' => 'roboto',
            'Poppins' => 'poppins',
            'Montserrat' => 'montserrat',
            'IslandMoments-Regular' => 'islandmoments',
            'FreeSans' => 'freesans',
            'FreeSerif' => 'freeserif',
            'FreeMono' => 'freemono',
            'Quivira' => 'quivira',
            'Abyssinica SIL (Ethiopic)' => 'abyssinicasil',
            'XBRiyaz' => 'xbriyaz',
            'Taamey David CLM' => 'taameydavidclm',
            'Estrangelo Edessa (Syriac)' => 'estrangeloedessa',
            'Aegean' => 'aegean',
            'Jomolhari (Tibetan)' => 'jomolhari',
            'Kaputaunicode (Sinhala)' => 'kaputaunicode',
            'Pothana2000' => 'pothana2000',
            'Lateef' => 'lateef',
            'Khmeros' => 'khmeros',
            'KolkerBrush-Regular' => 'kolkerbrush-regular',
            'Dhyana' => 'dhyana',
            'Tharlon' => 'tharlon',
            'Padauk Book' => 'padaukbook',
            'Ayar fonts' => 'ayar',
            'ZawgyiOne' => 'zawgyi-one',
            'Garuda (Thai)' => 'garuda',
            'Sundanese Unicode (Sundanese)' => 'sundaneseunicode',
            'Tai Heritage Pro (Tai Viet)' => 'taiheritagepro',
            'Sun-ExtA' => 'sun-exta',
            'Sun-ExtB' => 'sun-extb',
            'Unbatang' => 'unbatang',
            'IPA-PGothic' => 'ipagp',
            'IPA-PMincho' => 'ipamp',
            'IPA-Mincho' => 'ipam',
            'IPA-Gothic' => 'ipag',
            'Aboriginal Sans (Cherokee and Canadian)' => 'aboriginalsans',
            'MPH 2B Damase' => '',
            'Aegyptus' => 'aegyptus',
            'Eeyek Unicode (Meetei Mayek)' => 'eeyekunicode',
            'Lannaalif (Tai Tham)' => 'lannaalif',
            'Daibanna SIL Book (New Tai Lue)' => 'daibannasilbook',
            'Cyrillic Time New roman Bulgarian' => 'times-new-roman-cyr',
        );
    }

    static function truncate() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'wpcf7pdf_files';
        // %i = identifier placeholder (WordPress 6.2+).
        $result = $wpdb->query( $wpdb->prepare( 'TRUNCATE TABLE %i', $table_name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- admin action on the plugin's own table.
		// TRUNCATE renvoie 0 ligne affectée en cas de succès : on ne teste que l'échec (false).
		if( false !== $result ) {
            return true;
        }
    }

    static function get_list($idForm) {

        global $wpdb;
        if(!$idForm or !$idForm) { die('Aucun formulaire sélectionné !'); }
        $result = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM ".$wpdb->prefix."wpcf7pdf_files WHERE wpcf7pdf_id_form = %d ", intval($idForm) ), 'OBJECT' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        if($result) {
            return $result;
        }
    }

    static function drop() {

        global $wpdb;
        $table_name = $wpdb->prefix . 'wpcf7pdf_files';
        // %i = identifier placeholder (WordPress 6.2+). Appelé uniquement à la désinstallation du plugin.
        $result = $wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table_name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- removes the plugin's own table on uninstall.
        if($result) {
            return true;
        }
    }

    /**
     * Listing last PDF
     */
    static function wpcf7pdf_listing( $id, $limit = 15 ) {
        
        global $wpdb;
        $result = $wpdb->get_results( $wpdb->prepare("SELECT wpcf7pdf_id, wpcf7pdf_id_form, wpcf7pdf_reference, wpcf7pdf_data, wpcf7pdf_files, wpcf7pdf_files2 FROM ". $wpdb->prefix. "wpcf7pdf_files WHERE wpcf7pdf_id_form = %d ORDER BY wpcf7pdf_id DESC LIMIT %d", sanitize_text_field($id),  sanitize_text_field($limit)), 'OBJECT' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        if($result) {
            return $result;
        } 
        
    }

    static function get( $id ) {

        global $wpdb;

        if(empty($id) || $id=='') { return false; }

        $result =  $wpdb->get_row( $wpdb->prepare("SELECT wpcf7pdf_files FROM ". $wpdb->prefix. "wpcf7pdf_files WHERE wpcf7pdf_id = %d LIMIT %d", $id,  1), 'OBJECT' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        if($result) {
            return $result;
        }
    }

    static function delete($id) {

        global $wpdb;

        if(empty($id) || $id=='') { return false; }

        // Supprime dans la table des PDF 'PREFIX_wpcf7pdf_files'
        $result =  $wpdb->query( $wpdb->prepare("DELETE FROM ". $wpdb->prefix. "wpcf7pdf_files WHERE wpcf7pdf_id = %d LIMIT 1", $id), 'OBJECT' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        if($result) {
            return 'true';
        } else {
            return 'false';
        }

    }

}