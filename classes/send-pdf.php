<?php

defined( 'ABSPATH' )
	or die( 'No direct load ! ' );

class cf7_sendpdf {

    protected static $instance;
    private $hidden_fields = array();

	public static function init() {
        is_null( self::$instance ) AND self::$instance = new self;
        return self::$instance;
	}

    private static $notices = array(
		'welcome' => 'views/notices/welcome'
	);
    
	public function hooks() {

        /* Version du plugin */
        $option['wpcf7pdf_version'] = WPCF7PDF_VERSION;
        if( !get_option('wpcf7pdf_version') ) {
            add_option('wpcf7pdf_version', $option);
        } else if ( get_option('wpcf7pdf_version') != WPCF7PDF_VERSION ) {
            update_option('wpcf7pdf_version', WPCF7PDF_VERSION);
        }
       

        /* Définition du répertoire TMP pour CF7 */
        $upload_dir = wp_upload_dir();
        if ( defined( 'WPCF7_UPLOADS_TMP_DIR' ) ) {
            update_option('wpcf7pdf_path_temp', WPCF7_UPLOADS_TMP_DIR);
        } else {
            update_option('wpcf7pdf_path_temp', $upload_dir['basedir'] . '/sendpdfcf7_uploads/tmp');
        }

        // If you want to keep certain style properties you have to use this filter
        add_filter( 'safe_style_css', function( $styles ) {
            $styles[] = 'text-rotate';
            return $styles;
        } );

        // Maybe disable AJAX requests
        add_filter( 'wpcf7_mail_components', array( $this, 'wpcf7pdf_mail_components' ), 10, 3 );
        add_action( 'wpcf7_mail_sent', array( $this, 'wpcf7pdf_after_mail_actions' ), 10, 1 );
        add_action( 'admin_menu', array( $this, 'wpcf7pdf_add_admin' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'wpcf7pdf_codemirror_enqueue_scripts' ) );
        add_filter( 'plugin_action_links', array( $this, 'wpcf7pdf_plugin_actions' ), 10, 2 );
        add_action( 'admin_head', array( $this, 'wpcf7pdf_admin_head' ) );
        add_action( 'admin_init', array( $this, 'wpcf7pdf_process_delete_config' ), 1 );
        add_action( 'admin_init', array( $this, 'wpcf7pdf_process_settings_import' ) );
        add_action( 'admin_init', array( $this, 'wpcf7pdf_process_settings_export' ) );
        add_action( 'wpcf7_before_send_mail', array( $this, 'wpcf7pdf_send_pdf' ) );
        // Ajoute des champs cachés
        add_filter('wpcf7_form_hidden_fields', array( $this, 'wpcf7pdf_form_hidden_fields'), 10, 1);
        // Jeton signé renvoyé au navigateur après envoi, pour la page de redirection (shortcodes [wpcf7pdf_data] / [wpcf7pdf_download])
        add_filter( 'wpcf7_feedback_response', array( $this, 'wpcf7pdf_feedback_response' ), 10, 2 );
        // Use ajax
        add_action( 'wp_ajax_wpcf7pdf_js_action', array( $this, 'wpcf7pdf_js_action' ) );
        add_action( 'wp_ajax_nopriv_wpcf7pdf_js_action', array( $this, 'wpcf7pdf_js_action' ) );

        //if( !get_option( 'wpcf7pdf_admin_notices' ) ) { add_option( 'wpcf7pdf_admin_notices', array() ); } 
        add_action( 'admin_notices', array( $this, 'wpcf7pdf_notices' ) );      
        add_action( 'wp_loaded', array( __CLASS__, 'wpcf7pdf_hide' ) );
        // Nettoyage unique des fichiers créés par les versions précédentes
        add_action( 'wp_loaded', array( __CLASS__, 'wpcf7pdf_cleanup_legacy_files' ) );

        // on affiche les scripts footer
        add_action( 'wp_footer', array( $this, 'wpcf7_add_footer' ), 90 );
        
        if( isset($_GET['_wpnonce']) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'csv_security' ) ) {

            if ( current_user_can( self::wpcf7pdf_capability() ) ) {

                if( isset( $_GET['csv'], $_GET['idform'] ) && 1 === absint( $_GET['csv'] ) ) {
                    $csv_form_id = absint( $_GET['idform'] );
                    $csv_output = $this->wpcf7_export_csv( $csv_form_id );
                    
                    header("Pragma: public");
                    header("Expires: 0");
                    header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
                    header("Cache-Control: private", false);
                    //header("Content-Type: application/octet-stream");
                    header("Content-Disposition: attachment; filename=\"sendpdfcf7_export_".$csv_form_id.".csv\";" );
                    header("Content-Transfer-Encoding: binary");
                    header('Content-Type: text/csv; charset=utf-8');
                    //header('Content-Length: '. strlen($encoded_csv));
                    echo $csv_output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fichier CSV téléchargé, pas du HTML.
                    exit;
                }
            }
        }

    }

    function wpcf7pdf_notices() {
        
        $hidden_notices = get_option( 'wpcf7pdf_admin_notices', array() );
        foreach ( self::$notices as $id => $template ) {
            if ( ! in_array( $id, $hidden_notices ) ) {
                include(WPCF7PDF_DIR.$template.'.php');
            }
        }

    }

    public static function wpcf7pdf_hide() {

		if ( ! empty( $_GET['wpcf7pdf-hide-notice'] ) ) {
			if ( ! isset( $_GET['_wpcf7pdf_notice_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpcf7pdf_notice_nonce'] ) ), 'wpcf7pdf_hide_notices_nonce' ) ) {
				wp_die( esc_html__( 'Please refresh the page and retry action.', 'send-pdf-for-contact-form-7' ) );
			}

			$notices = get_option( 'wpcf7pdf_admin_notices', array() );
			$notices[] = sanitize_text_field( wp_unslash( $_GET['wpcf7pdf-hide-notice'] ) );
			update_option( 'wpcf7pdf_admin_notices', $notices );
		}
	}

    // Add "Réglages" link on plugins page
    function wpcf7pdf_plugin_actions( $links, $file ) {

        if ( $file != WPCF7PDF_PLUGIN_BASENAME ) {
		  return $links;
        } else {
            $settings_link = '<a href="admin.php?page=wpcf7-send-pdf">'
                . esc_html( __( 'Settings', 'send-pdf-for-contact-form-7' ) ) . '</a>';

            array_unshift( $links, $settings_link );

            return $links;
        }
    }

    /**
     * Capability required to access and manage Send PDF (settings page, submissions listing,
     * CSV export, deletions). Defaults to 'manage_options' (administrators).
     * CF7 defines WPCF7_ADMIN_READ_CAPABILITY as 'edit_posts' (contributors), which is too permissive
     * here because the plugin exposes visitors' personal data and destructive actions.
     * Can be changed with the 'wpcf7pdf_modify_capability' filter.
     *
     * @return string
     */
    public static function wpcf7pdf_capability() {
        $capability = apply_filters( 'wpcf7pdf_modify_capability', 'manage_options' );
        return ( is_string( $capability ) && '' !== $capability ) ? $capability : 'manage_options';
    }

    /**
     * Durée de validité (secondes) du lien signé vers la page de redirection. 1 heure par défaut.
     * Modifiable avec le filtre 'wpcf7pdf_reference_link_lifetime'.
     *
     * @return int
     */
    /**
     * Filtre le contenu HTML du PDF avant génération.
     * Nouveau nom préfixé : 'wpcf7pdf_filter_content'. L'ancien hook 'pl_filter_content' reste supporté (déprécié).
     *
     * @param string $content     Contenu HTML.
     * @param array  $posted_data Données envoyées.
     * @return string
     */
    public static function wpcf7pdf_filter_content( $content, $posted_data ) {
        $content = apply_filters( 'wpcf7pdf_filter_content', $content, $posted_data );
        if ( has_filter( 'pl_filter_content' ) ) {
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- legacy hook kept for backward compatibility.
            $content = apply_filters_deprecated( 'pl_filter_content', array( $content, $posted_data ), '1.0.3.13', 'wpcf7pdf_filter_content' );
        }
        return $content;
    }

    public static function wpcf7pdf_reference_link_lifetime() {
        $lifetime = (int) apply_filters( 'wpcf7pdf_reference_link_lifetime', HOUR_IN_SECONDS );
        return $lifetime > 0 ? $lifetime : HOUR_IN_SECONDS;
    }

    /**
     * Signature HMAC d'une référence et de sa date d'expiration (clé secrète du site).
     *
     * @param string $reference Référence nettoyée.
     * @param int    $expires   Timestamp d'expiration.
     * @return string
     */
    public static function wpcf7pdf_reference_token( $reference, $expires ) {
        return hash_hmac( 'sha256', 'wpcf7pdf|' . $reference . '|' . (int) $expires, wp_salt( 'auth' ) );
    }

    /**
     * Vérifie le lien de la page de redirection (pdf-reference + pdf-token + pdf-expires).
     * Sans jeton valide et non expiré, la référence seule ne donne plus accès aux données de la soumission.
     *
     * @return string|false Référence validée, ou false.
     */
    public static function wpcf7pdf_verify_reference_request() {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- accès protégé par le jeton HMAC ci-dessous.
        if ( empty( $_GET['pdf-reference'] ) || empty( $_GET['pdf-token'] ) || empty( $_GET['pdf-expires'] ) ) {
            return false;
        }
        $reference = preg_replace( '/[^A-Za-z0-9_-]/', '', sanitize_text_field( wp_unslash( $_GET['pdf-reference'] ) ) );
        $token     = preg_replace( '/[^a-f0-9]/', '', strtolower( sanitize_text_field( wp_unslash( $_GET['pdf-token'] ) ) ) );
        $expires   = absint( $_GET['pdf-expires'] );
        // phpcs:enable

        if ( strlen( $reference ) < 8 || strlen( $reference ) > 40 || '' === $token ) {
            return false;
        }
        $now = time();
        if ( $expires < $now || $expires > $now + self::wpcf7pdf_reference_link_lifetime() + 300 ) {
            return false;
        }
        if ( ! hash_equals( self::wpcf7pdf_reference_token( $reference, $expires ), $token ) ) {
            return false;
        }
        return $reference;
    }

    /**
     * Ajoute à la réponse REST de Contact Form 7 (formulaire envoyé) le jeton signé de la référence,
     * utilisé par le script de redirection vers la page "page_next".
     */
    function wpcf7pdf_feedback_response( $response, $result ) {

        if ( ! is_array( $response ) || empty( $response['status'] ) || 'mail_sent' !== $response['status'] ) {
            return $response;
        }
        if ( ! class_exists( 'WPCF7_Submission' ) ) {
            return $response;
        }
        $submission = WPCF7_Submission::get_instance();
        if ( ! $submission ) {
            return $response;
        }
        $contact_form = $submission->get_contact_form();
        if ( ! $contact_form ) {
            return $response;
        }
        $meta_values = get_post_meta( $contact_form->id(), '_wp_cf7pdf', true );
        if ( empty( $meta_values['page_next'] ) || ! is_numeric( $meta_values['page_next'] ) || (int) $meta_values['page_next'] < 1 ) {
            return $response;
        }
        $posted = $submission->get_posted_data( 'wpcf7cfpdf_hidden_reference' );
        if ( is_array( $posted ) ) {
            $posted = reset( $posted );
        }
        // Même nettoyage que lors de l'enregistrement de la soumission (même requête => même référence)
        $reference = self::wpcf7pdf_sanitize_reference( $posted );
        $expires   = time() + self::wpcf7pdf_reference_link_lifetime();

        $response['wpcf7pdf'] = array(
            'reference' => $reference,
            'token'     => self::wpcf7pdf_reference_token( $reference, $expires ),
            'expires'   => $expires,
        );
        return $response;
    }

    function wpcf7pdf_js_action() {

        global $wpdb;

        if ( ! current_user_can( self::wpcf7pdf_capability() ) ) {
            echo 'error js action';
            die();
        }

        $id    = isset( $_POST['element_id'] ) ? absint( $_POST['element_id'] ) : 0;
        $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';

        if( $id > 0 && wp_verify_nonce($nonce, 'delete_record-'.$id) ) {

            // va chercher le nom du PDF AVANT de supprimer la ligne (sinon le fichier n'est jamais supprimé)
            $resultFile = WPCF7PDF_settings::get($id);

            // Supprime dans la table des PDF 'PREFIX_wpcf7pdf_files'
            $resultOptions = WPCF7PDF_settings::delete($id);

            if( isset($resultOptions) && $resultOptions == "true" ) {

                // On récupère le dossier upload de WP
                $upload_dir = wp_upload_dir();

                if( isset($resultFile) && !empty($resultFile) ) {
                    // Sécurisation contre Path Traversal
                    $safe_basedir = realpath($upload_dir['basedir']);
                    
                    // Remplace par le PATH et valide la sécurité
                    $requested_path = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $resultFile->wpcf7pdf_files);
                    $real_path = realpath($requested_path);
                    
                    // Vérifie que le fichier est dans le bon répertoire et existe
                    if( $real_path && 
                        $safe_basedir && 
                        strpos($real_path, $safe_basedir) === 0 && 
                        file_exists($real_path) ) {
                        wp_delete_file($real_path);
                    }
                }
                echo 'success';
            }
            
        } else {
            echo 'error js action';
        }

        die();
    }

    static function wpcf7pdf_mailparser($data, $raw='') {

        if( isset($raw) && $raw=='raw' ) {
            preg_match_all( '/\[(_raw_.*?)\]/', $data, $matches );
            return $matches[1];
        } else {
            preg_match_all('/\[(.*?)\]/', $data, $contentPdfTags, PREG_SET_ORDER, 0);
            return $contentPdfTags;
        }

    }

    static function wpcf7pdf_foundkey($data, $name) {

        $found_name = array_column($data, 'name');
        $found_key = array_search($name, $found_name);

        return $found_key;

    }

    static function wpf7pdf_tagsparser($idForm, $reference) {

        // nothing's here... do nothing...
        if (empty($idForm))
            return;

        if( empty($reference) || $reference == '' ) { $reference = '3F7A8B43EA2F'; }

        // On va cherche les champs du formulaire
        $meta_tags = get_post_meta(esc_html($idForm), '_wp_cf7pdf_fields', true);
        if ( ! is_array( $meta_tags ) ) {
            $meta_tags = array();
        }

        // On va chercher les noms personnalisé et les cachés
        $meta_tagsname = get_post_meta(esc_html($idForm), '_wp_cf7pdf_customtagsname', true);
        if ( ! is_array( $meta_tagsname ) ) {
            $meta_tagsname = array();
        }

        // Definition des dates par defaut
        $dateField = WPCF7PDF_prepare::returndate($idForm);
        $timeField = WPCF7PDF_prepare::returntime($idForm);

        // Prepare les valeurs dans tableau CSV
        $tagsParser = array(esc_html($reference), $dateField.' '.$timeField);
        foreach($meta_tags as $ntags => $vtags) {

            preg_match_all( '#\[(.*?)\]#', $vtags, $nameField );
            $hiddenTag = 'hidden-'.$nameField[1][0];
            if( isset($meta_tagsname) && (isset($meta_tagsname[$hiddenTag]) && $meta_tagsname[$hiddenTag]==1) ) {
                
            } else {
                $returnValue = wpcf7_mail_replace_tags($vtags);
                array_push($tagsParser, $returnValue);
            }
            
        }

        return $tagsParser;

    }
    
    /**
     * Reset Send PDF metas for a form and redirect (must run on admin_init before any HTML output).
     */
    function wpcf7pdf_process_delete_config() {

        if ( empty( $_POST['action'] ) || 'update' !== $_POST['action'] ) {
            return;
        }
        if ( empty( $_POST['deleteconfig'] ) || 'true' !== $_POST['deleteconfig'] ) {
            return;
        }
        if ( empty( $_POST['security-sendform'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security-sendform'] ) ), 'go-sendform' ) ) {
            return;
        }
        if ( empty( $_POST['idform'] ) || ! is_numeric( $_POST['idform'] ) || (int) $_POST['idform'] < 1 ) {
            return;
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $form_id = (int) $_POST['idform'];

        delete_post_meta( $form_id, '_wp_cf7pdf' );
        delete_post_meta( $form_id, '_wp_cf7pdf_fields' );
        delete_post_meta( $form_id, '_wp_cf7pdf_fields_scan' );
        delete_post_meta( $form_id, '_wp_cf7pdf_customtagsname' );
        delete_post_meta( $form_id, '_wp_cf7pdf_conditionalfieldsname' );
        delete_post_meta( $form_id, '_wp_cf7pdf_limit' );

        wp_safe_redirect( admin_url( 'admin.php?page=wpcf7-send-pdf&deleted=1' ) );
        exit;
    }

    /**
     * Post meta keys included in a full Send PDF backup (per Contact Form 7 post).
     *
     * @return string[]
     */
    private function wpcf7pdf_backup_meta_keys() {
        $keys = array(
            '_wp_cf7pdf',
            '_wp_cf7pdf_fields',
            '_wp_cf7pdf_fields_scan',
            '_wp_cf7pdf_customtagsname',
            '_wp_cf7pdf_conditionalfieldsname',
            '_wp_cf7pdf_limit',
        );

        /**
         * Filter the list of post meta keys exported/imported for a form backup.
         *
         * @param string[] $keys Meta keys (must stay post meta names, e.g. prefixed with _wp_cf7pdf).
         */
        return apply_filters( 'wpcf7pdf_backup_meta_keys', $keys );
    }

    /**
     * Build the JSON-serializable backup payload for one CF7 form ID.
     *
     * @param int $form_id Post ID of the wpcf7_contact_form.
     * @return array
     */
    private function wpcf7pdf_build_full_backup_package( $form_id ) {
        $form_id = (int) $form_id;
        $meta    = array();
        foreach ( $this->wpcf7pdf_backup_meta_keys() as $key ) {
            $meta[ $key ] = get_post_meta( $form_id, $key, true );
        }

        return array(
            'wpcf7_send_pdf_backup' => array(
                'version'        => 2,
                'plugin_version' => defined( 'WPCF7PDF_VERSION' ) ? WPCF7PDF_VERSION : '',
                'exported_at'    => gmdate( 'c' ),
                'source_form_id' => $form_id,
                'meta'           => $meta,
            ),
        );
    }

    /**
     * Decode backup JSON: full package (v2) or legacy root object (= _wp_cf7pdf only).
     *
     * @param string $raw File contents.
     * @return array{meta: array<string,mixed>, legacy: bool}|array{error: string}
     */
    private function wpcf7pdf_parse_backup_file_contents( $raw ) {
        $raw = is_string( $raw ) ? trim( $raw ) : '';
        if ( '' === $raw ) {
            return array( 'error' => esc_html__( 'The import file is empty.', 'send-pdf-for-contact-form-7' ) );
        }

        $data = json_decode( $raw, true );
        if ( JSON_ERROR_NONE !== json_last_error() || null === $data ) {
            return array( 'error' => esc_html__( 'Invalid JSON file.', 'send-pdf-for-contact-form-7' ) );
        }

        if ( isset( $data['wpcf7_send_pdf_backup'] ) && is_array( $data['wpcf7_send_pdf_backup'] ) ) {
            $inner = $data['wpcf7_send_pdf_backup'];
            if ( ! isset( $inner['meta'] ) || ! is_array( $inner['meta'] ) ) {
                return array( 'error' => esc_html__( 'Backup file is missing meta data.', 'send-pdf-for-contact-form-7' ) );
            }
            $allowed = $this->wpcf7pdf_backup_meta_keys();
            $meta    = array();
            foreach ( $allowed as $key ) {
                $meta[ $key ] = array_key_exists( $key, $inner['meta'] ) ? $inner['meta'][ $key ] : false;
            }

            return array( 'meta' => $meta, 'legacy' => false );
        }

        if ( ! is_array( $data ) ) {
            return array( 'error' => esc_html__( 'Unrecognized backup format.', 'send-pdf-for-contact-form-7' ) );
        }

        return array(
            'meta'   => array( '_wp_cf7pdf' => $data ),
            'legacy' => true,
        );
    }

    /**
     * Persist imported meta on the target form (sanitized).
     *
     * @param int                  $target_form_id Destination CF7 post ID.
     * @param array<string,mixed>  $meta           Key => value as decoded from JSON.
     * @param bool                 $legacy         If true, only _wp_cf7pdf is applied when present.
     */
    private function wpcf7pdf_apply_imported_meta( $target_form_id, $meta, $legacy ) {
        $target_form_id = (int) $target_form_id;

        foreach ( $this->wpcf7pdf_backup_meta_keys() as $key ) {
            if ( $legacy && '_wp_cf7pdf' !== $key ) {
                continue;
            }
            if ( ! array_key_exists( $key, $meta ) ) {
                continue;
            }

            $val = $meta[ $key ];

            switch ( $key ) {
                case '_wp_cf7pdf':
                    $row = is_array( $val ) ? $val : array();
                    $san = WPCF7PDF_settings::sanitize_settings_row( $row );
                    if ( false === $san ) {
                        $san = array();
                    }
                    update_post_meta( $target_form_id, '_wp_cf7pdf', wp_slash( $san ) );
                    break;

                case '_wp_cf7pdf_fields':
                case '_wp_cf7pdf_fields_scan':
                case '_wp_cf7pdf_customtagsname':
                    if ( false === $val || null === $val || '' === $val ) {
                        delete_post_meta( $target_form_id, $key );
                        break;
                    }
                    if ( ! is_array( $val ) ) {
                        delete_post_meta( $target_form_id, $key );
                        break;
                    }
                    $san = WPCF7PDF_settings::sanitize_settings_row( $val );
                    if ( false === $san || array() === $san ) {
                        delete_post_meta( $target_form_id, $key );
                    } else {
                        update_post_meta( $target_form_id, $key, wp_slash( $san ) );
                    }
                    break;

                case '_wp_cf7pdf_conditionalfieldsname':
                    if ( false === $val || null === $val || '' === $val ) {
                        delete_post_meta( $target_form_id, $key );
                        break;
                    }
                    $san = WPCF7PDF_settings::sanitize_conditional_fields_import( $val );
                    if ( array() === $san ) {
                        delete_post_meta( $target_form_id, $key );
                    } else {
                        update_post_meta( $target_form_id, $key, wp_slash( $san ) );
                    }
                    break;

                case '_wp_cf7pdf_limit':
                    if ( false === $val || null === $val || '' === $val ) {
                        delete_post_meta( $target_form_id, $key );
                        break;
                    }
                    update_post_meta( $target_form_id, $key, sanitize_text_field( (string) $val ) );
                    break;

                default:
                    if ( 0 !== strpos( $key, '_wp_cf7pdf' ) ) {
                        break;
                    }
                    if ( false === $val || null === $val || '' === $val ) {
                        delete_post_meta( $target_form_id, $key );
                        break;
                    }
                    if ( is_array( $val ) ) {
                        $san = WPCF7PDF_settings::sanitize_settings_row( $val );
                        if ( false === $san || array() === $san ) {
                            delete_post_meta( $target_form_id, $key );
                        } else {
                            update_post_meta( $target_form_id, $key, wp_slash( $san ) );
                        }
                    } else {
                        update_post_meta( $target_form_id, $key, sanitize_text_field( (string) $val ) );
                    }
                    break;
            }
        }
    }

    /**
     * Export all Send PDF metas for the current form as a JSON backup file.
     */
    function wpcf7pdf_process_settings_export() {

        if ( empty( $_POST['wpcf7_action'] ) || 'export_settings' !== $_POST['wpcf7_action'] ) {
            return;
        }

        if ( ! isset( $_POST['wpcf7_export_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wpcf7_export_nonce'] ) ), 'go_export_nonce' ) ) {
            return;
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        if ( empty( $_POST['wpcf7pdf_export_id'] ) ) {
            return;
        }

        $form_id = (int) sanitize_text_field( wp_unslash( $_POST['wpcf7pdf_export_id'] ) );
        $package = $this->wpcf7pdf_build_full_backup_package( $form_id );

        ignore_user_abort( true );

        nocache_headers();
        header( 'Content-Type: application/json; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=wpcf7pdf-full-settings-export-' . $form_id . '-' . gmdate( 'm-d-Y' ) . '.json' );
        header( 'Expires: 0' );

        echo wp_json_encode( $package, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
        exit;
    }

    /**
     * Import Send PDF metas from a JSON backup (full v2 or legacy single-object).
     */
    function wpcf7pdf_process_settings_import() {

        if ( empty( $_POST ) ) {
            return false;
        }

        if ( empty( $_POST['wpcf7_action'] ) || 'import_settings' !== $_POST['wpcf7_action'] ) {
            return;
        }

        if ( ! isset( $_POST['wpcf7_import_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wpcf7_import_nonce'] ) ), 'go_import_nonce' ) ) {
            return;
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        if ( empty( $_POST['wpcf7pdf_import_id'] ) ) {
            return;
        }

        if ( ! function_exists( 'wp_handle_sideload' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }

        if ( empty( $_FILES['wpcf7_import_file'] ) || ! is_array( $_FILES['wpcf7_import_file'] ) ) {
            wp_die( esc_html__( 'Please upload a file to import.', 'send-pdf-for-contact-form-7' ) );
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- uploaded file array: error/size/extension/MIME validated below, then handled by wp_handle_sideload().
        $file = $_FILES['wpcf7_import_file'];
        if ( ! isset( $file['error'] ) || UPLOAD_ERR_OK !== (int) $file['error'] || empty( $file['tmp_name'] ) ) {
            wp_die( esc_html__( 'File upload failed. Please try again.', 'send-pdf-for-contact-form-7' ) );
        }

        $max_size = 8 * 1024 * 1024;
        if ( isset( $file['size'] ) && (int) $file['size'] > $max_size ) {
            wp_die( esc_html__( 'The file is too large. Maximum size allowed: 8 MB.', 'send-pdf-for-contact-form-7' ) );
        }

        $extension = strtolower( pathinfo( isset( $file['name'] ) ? $file['name'] : '', PATHINFO_EXTENSION ) );
        if ( 'json' !== $extension ) {
            wp_die( esc_html__( 'Please upload a valid .json file.', 'send-pdf-for-contact-form-7' ) );
        }

        $allowed_mimes = array( 'application/json', 'text/plain', 'text/json', 'application/octet-stream' );
        if ( function_exists( 'finfo_open' ) ) {
            $finfo     = finfo_open( FILEINFO_MIME_TYPE );
            $mime_type = $finfo ? finfo_file( $finfo, $file['tmp_name'] ) : '';
            // finfo_close() is deprecated as of PHP 8.1 ; the finfo resource/object is freed automatically when it goes out of scope.
            if ( $mime_type && ! in_array( $mime_type, $allowed_mimes, true ) ) {
                wp_die( esc_html__( 'Disallowed file type. Please upload a UTF-8 JSON export from this plugin.', 'send-pdf-for-contact-form-7' ) );
            }
        }

        $_post_action     = isset( $_POST['wpcf7_action'] ) ? sanitize_text_field( wp_unslash( $_POST['wpcf7_action'] ) ) : '';
        $_POST['action']  = 'wp_handle_sideload';
        $sideloaded       = wp_handle_sideload(
            $file,
            array(
                'mimes' => array(
                    'json' => 'application/json',
                ),
            )
        );
        $_POST['action'] = $_post_action;

        if ( ! empty( $sideloaded['error'] ) ) {
            wp_die( esc_html( $sideloaded['error'] ) );
        }

        if ( empty( $sideloaded['file'] ) || ! is_readable( $sideloaded['file'] ) ) {
            wp_die( esc_html__( 'Could not read the uploaded file.', 'send-pdf-for-contact-form-7' ) );
        }

        $filesystem = WPCF7PDF_settings::wpcf7pdf_get_filesystem();
        $raw        = $filesystem->get_contents( $sideloaded['file'] );
        if ( is_string( $sideloaded['file'] ) && file_exists( $sideloaded['file'] ) ) {
            wp_delete_file( $sideloaded['file'] );
        }

        $parsed = $this->wpcf7pdf_parse_backup_file_contents( $raw );
        if ( isset( $parsed['error'] ) ) {
            wp_die( esc_html( $parsed['error'] ) );
        }

        $target_id = (int) sanitize_text_field( wp_unslash( $_POST['wpcf7pdf_import_id'] ) );
        $this->wpcf7pdf_apply_imported_meta( $target_id, $parsed['meta'], ! empty( $parsed['legacy'] ) );

        echo '<div id="message" class="updated fade"><p><strong>' . esc_html__( 'Settings imported successfully.', 'send-pdf-for-contact-form-7' ) . '</strong></p></div>';
    }
    
    function wpcf7pdf_dashboard_html_page() {
        include(WPCF7PDF_DIR."/views/send-pdf-admin.php");
    }

    /* Ajout feuille CSS pour l'admin barre */
    function wpcf7pdf_admin_head() {
        
        global $current_user;
        global $_wp_admin_css_colors;
      
        if (isset($_GET['page']) && $_GET['page'] == 'wpcf7-send-pdf') { // phpcs:ignore

            $admin_color = get_user_option( 'admin_color', get_current_user_id() );
            if ( ! isset( $_wp_admin_css_colors[ $admin_color ] ) ) {
                $admin_color = 'fresh';
            }
            $colors      = $_wp_admin_css_colors[$admin_color]->colors;

            echo '
<style type="text/css">
.switch-field input:checked + label { background-color: '.esc_html($colors[2]).'; }
.wpcf7-form-field {
    border: 1px solid '.esc_html($colors[2]).'!important;
    background: #fff;
    -webkit-border-radius: 4px;
    -moz-border-radius: 4px;
    border-radius: 4px;
    color: '.esc_html($colors[2]).'!important;
    -webkit-box-shadow: rgba(255,255,255,0.4) 0 1px 0, inset rgba(000,000,000,0.7) 0 0px 0px;
    -moz-box-shadow: rgba(255,255,255,0.4) 0 1px 0, inset rgba(000,000,000,0.7) 0 0px 0px;
    box-shadow: rgba(255,255,255,0.4) 0 1px 0, inset rgba(000,000,000,0.7) 0 0px 0px;
    padding:8px;
    /*margin-bottom:20px;*/
}
.wpcf7-form-field:focus {
    background: #fff!important;
    color: '.esc_html($colors[0]).'!important;
}
.switch-field input:checked + label:last-of-type {
    background-color: '.esc_html($colors[0]).'!important;
    color:#e4e4e4!important;
}
.switch-field-mini input:checked + label { background-color: '.esc_html($colors[2]).'; }
.switch-field-mini input:checked + label:last-of-type {background-color: '.esc_html($colors[0]).'!important;color:#e4e4e4!important;}
.preview-btn {
    background: '.esc_html($colors[2]).';
}
.preview-btn:hover, .preview-btn a:hover {
    background: '.esc_html($colors[1]).';
}
.postbox, .bottom-notices {
	max-width:none;
    background-color: #fafafa;
}
#wpcf7-bandeau {
    background-image:url('.esc_url(plugins_url('../images/bandeau-extension.gif',  __FILE__)).');
    background-repeat:no-repeat;
}
#wpcf7-general h2 sup {
	font-size: 14px;
	position: relative;
	font-weight: 400;
	background: #0085ba;
	color: #fff !important;
	padding: 2px 4px !important;
	border-radius: 3px;
	top: 5px;
	left: 3px;
	border: none !important;
}
</style>
';

        }
    }

    function wpcf7pdf_codemirror_enqueue_scripts($hook) {

        wp_enqueue_style('wpcf7-notices-style', WPCF7PDF_URL.'css/wpcf7-notices.css', array(), WPCF7PDF_VERSION);
        if (isset($_GET['page']) && $_GET['page'] == 'wpcf7-send-pdf') { // phpcs:ignore
            wp_enqueue_code_editor(array( 'type' => 'text/html'));
            wp_enqueue_script('js-code-editor', WPCF7PDF_URL.'js/wpcf7pdf-code-editor.js', array( 'jquery' ), WPCF7PDF_VERSION, true);
        }

    }
    
    function wpcf7pdf_add_admin() {

        $capability = self::wpcf7pdf_capability();
        
        if ( isset($capability) && !empty( $capability ) ) {
            // Versions récentes de CF7 : le menu principal est devenu 'wpcf7-dashboard' ('wpcf7' n'est plus qu'un sous-menu)
            global $admin_page_hooks;
            $parent_slug = isset( $admin_page_hooks['wpcf7-dashboard'] ) ? 'wpcf7-dashboard' : 'wpcf7';
            add_submenu_page( $parent_slug,
            __('Options for CF7 Send PDF', 'send-pdf-for-contact-form-7'),
            __('Create PDF', 'send-pdf-for-contact-form-7'),
            $capability, 'wpcf7-send-pdf',
            array( $this, 'wpcf7pdf_dashboard_html_page') );
        }
        

        // If you're not including an image upload then you can leave this function call out
        if (isset($_GET['page']) && $_GET['page'] == 'wpcf7-send-pdf') { // phpcs:ignore

            wp_enqueue_media();

            wp_enqueue_script('media-upload');
            wp_enqueue_script('thickbox');
            
            wp_enqueue_script('script', WPCF7PDF_URL.'js/wpcf7pdf-action.js', array('jquery'), '1.0', true);
            /*// pass Ajax Url to script.js
            wp_localize_script('script', 'ajaxurl', admin_url( 'admin-ajax.php' ) );*/
            wp_enqueue_script('main');
            $localize = array(
                'ajaxurl' => admin_url('admin-ajax.php')
            );
            wp_localize_script('main', 'ajax_params', $localize);

            wp_register_script('wpcf7-my-upload', WPCF7PDF_URL.'/js/wpcf7pdf-script.js', array('jquery','media-upload','thickbox'), WPCF7PDF_VERSION, true);
            wp_enqueue_script('wpcf7-my-upload');

            $pcf7pdf_settings['codeEditor'] = wp_enqueue_code_editor(array('type' => 'text/html'));
            wp_localize_script('jquery', 'pcf7pdf_settings', $pcf7pdf_settings);
            
            wp_enqueue_script('wp-theme-plugin-editor');
            wp_enqueue_style('wp-codemirror');

            wp_enqueue_style('jquery-defaut-style', WPCF7PDF_URL.'css/wpcf7-admin.css', array(), WPCF7PDF_VERSION);

            // Now we can localize the script with our data.
            wp_localize_script( 'wpcf7-my-upload', 'Data', array(
              'textebutton'  =>  __( 'Choose This Image', 'send-pdf-for-contact-form-7' ),
              'title'  => __( 'Choose Image', 'send-pdf-for-contact-form-7' ),
            ) );
        }

        global $wpdb;
        $wpdb->ma_table_wpcf7pdf = $wpdb->prefix.'wpcf7pdf_files';
        $wpdb->tables[] = 'ma_table_wpcf7pdf';
        $showTable = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $wpdb->ma_table_wpcf7pdf)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-time check of the plugin's own table on activation/upgrade.
        /* Création des tables nécessaires */
        if( $showTable != $wpdb->ma_table_wpcf7pdf) {

            $sql = "CREATE TABLE `".$wpdb->ma_table_wpcf7pdf."` (
                `wpcf7pdf_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                `wpcf7pdf_id_form` bigint(20) unsigned NOT NULL,
                `wpcf7pdf_reference` varchar(40) NOT NULL,
                `wpcf7pdf_status` tinyint(2) NOT NULL DEFAULT '1',
                `wpcf7pdf_data` text NOT NULL,
                `wpcf7pdf_files` longtext NOT NULL,
                `wpcf7pdf_files2` longtext NOT NULL,
                PRIMARY KEY (`wpcf7pdf_id`)
               ) ;";
            require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
            dbDelta($sql);
        }

    }

    /**
     * Encode form submission row data for DB storage (JSON, flat scalar list only).
     *
     * @param array $data Indexed list of submission values.
     * @return string|false JSON string or false when input is invalid.
     */
    public static function wpcf7pdf_encode_submission_data( $data ) {
        if ( ! is_array( $data ) ) {
            return false;
        }

        $safe = array();
        foreach ( $data as $value ) {
            if ( is_scalar( $value ) || null === $value ) {
                $safe[] = ( null === $value ) ? '' : (string) $value;
            } else {
                $safe[] = '';
            }
        }

        return wp_json_encode( $safe );
    }

    /**
     * Validate decoded submission row data (flat list of scalars only).
     *
     * @param mixed $data Decoded payload.
     * @return array|false
     */
    private static function wpcf7pdf_validate_submission_data( $data ) {
        if ( ! is_array( $data ) ) {
            return false;
        }

        $safe = array();
        foreach ( $data as $value ) {
            if ( is_object( $value ) || is_array( $value ) ) {
                return false;
            }
            $safe[] = is_scalar( $value ) ? (string) $value : '';
        }

        return $safe;
    }

    /**
     * Decode stored submission row data (JSON preferred; legacy PHP serialize without objects).
     *
     * @param string $raw Raw DB value.
     * @return array|false
     */
    public static function wpcf7pdf_decode_submission_data( $raw ) {
        if ( ! is_string( $raw ) || '' === $raw ) {
            return false;
        }

        $decoded = json_decode( $raw, true );
        if ( JSON_ERROR_NONE === json_last_error() && is_array( $decoded ) ) {
            return self::wpcf7pdf_validate_submission_data( $decoded );
        }

        // Legacy rows written with serialize() by older plugin versions.
        if ( preg_match( '/^[aOs]:\d/', $raw ) ) {
            $decoded = @unserialize( $raw, array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize
            if ( is_array( $decoded ) ) {
                return self::wpcf7pdf_validate_submission_data( $decoded );
            }
        }

        return false;
    }

    function save($id, $data, $reference='-', $file = '', $file2 = '') {

        global $wpdb;
        $meta_values = get_post_meta(sanitize_text_field($id), '_wp_cf7pdf', true);

        if( isset($meta_values["pdf-name"]) && !empty($meta_values["pdf-name"]) ) {
            $namePDF = esc_html(trim($meta_values["pdf-name"]));
            $namePDF = str_replace(' ', '-', $namePDF);
            $encoded_data = self::wpcf7pdf_encode_submission_data( $data );
            if ( false === $encoded_data ) {
                return;
            }
            $dataTab = array(
                'wpcf7pdf_id_form' => sanitize_text_field($id),
                'wpcf7pdf_data' => $encoded_data,
                'wpcf7pdf_reference' => $reference,
                'wpcf7pdf_files' => sanitize_url($file),
                'wpcf7pdf_files2' => sanitize_url($file2)
            );
            $result = $wpdb->insert($wpdb->prefix.'wpcf7pdf_files', $dataTab); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            if($result) {
                return $wpdb->insert_id;
            }
        }

    }

    static function wpcf7pdf_name_pdf($id='', $reference = '') {

        // On recupere l'ID du Formulaire current
        $wpcf7 = WPCF7_ContactForm::get_current();
        if( $wpcf7 && $id=='') {            
            $idForm = $wpcf7->id();
        } else {
            $idForm = $id;
        }

        if( empty($idForm) ) { wp_safe_redirect( admin_url( 'admin.php?page=wpcf7-send-pdf&deleted=1' ) ); exit; }

        // Je fais appelle aux fonctions pour donner une valeur au nom.
        $meta_values = get_post_meta(sanitize_textarea_field($idForm), '_wp_cf7pdf', true);
        if( isset($meta_values["pdf-name"]) && !empty($meta_values["pdf-name"]) ) {
            $namePDF = esc_html(trim($meta_values["pdf-name"]));
            $namePDF = str_replace(' ', '-', $namePDF);
        } else {
            $namePDF = 'document-pdf';
        }

        if(isset($meta_values["pdf-add-name"]) && $meta_values["pdf-add-name"]!= '') {

            $addName = '';
            $getNamePerso = explode(',', esc_html($meta_values["pdf-add-name"]));
            if(isset($meta_values["date-for-name"]) && !empty($meta_values["date-for-name"])) {
                $dateForName = date_i18n($meta_values["date-for-name"]);
            } else {
                $dateForName = date_i18n('mdY', current_time('timestamp'));
            }
            
            $getNamePerso = str_replace('[date]', $dateForName, $getNamePerso);
            $getNamePerso = str_replace('[reference]', $reference, $getNamePerso);
            foreach ( $getNamePerso as $key => $value ) {
                $addNewName[$key] = wpcf7_mail_replace_tags($value);
                $addNewName[$key] = str_replace(' ', '-', $addNewName[$key]);
                $addNewName[$key] = str_replace('.', '', $addNewName[$key]);
                $addNewName[$key] = strtolower($addNewName[$key]);
                $addName .= '-'.sanitize_title($addNewName[$key]);
            }
            $namePDF = $namePDF.$addName;

            $contact_form = WPCF7_ContactForm::get_instance($id);
            if( $contact_form ) {
                $contact_tag = $contact_form->scan_form_tags();
                if( !empty($contact_tag) ) {
                    foreach ( $contact_tag as $sh_tag ) {    
                        $valueTag = wpcf7_mail_replace_tags('['.esc_html($sh_tag["name"]).']');                            
                        $namePDF = str_replace('['.esc_html($sh_tag["name"]).']', sanitize_title($valueTag), $namePDF);
                    }
                }
            }

        } else {

            $namePDF = $namePDF;

        }
        
        return $namePDF;

    }

    // Le champ "wpcf7cfpdf_hidden_reference" est un champ caché modifiable côté client :
    // on le restreint à des caractères sûrs pour éviter tout Path Traversal dans les noms de fichiers générés.
    // Une référence vide ou trop courte (< 8 caractères) est remplacée par une référence aléatoire
    // générée côté serveur, identique pour tous les hooks d'une même requête.
    static function wpcf7pdf_sanitize_reference( $reference ) {
        static $fallback = null;
        $clean = substr( preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $reference ), 0, 40 );
        if ( strlen( $clean ) >= 8 ) {
            return $clean;
        }
        if ( null === $fallback ) {
            $fallback = bin2hex( random_bytes( 8 ) );
        }
        return $fallback;
    }

    function uniqidReal($lenght = 13) {
        // uniqid gives 13 chars, but you could adjust it to your needs.
        if (function_exists("random_bytes")) {
            $bytes = random_bytes(ceil($lenght / 2));
        } elseif (function_exists("openssl_random_pseudo_bytes")) {
            $bytes = openssl_random_pseudo_bytes(ceil($lenght / 2));
        } else {
            $bytes = uniqid();
        }
        return substr(bin2hex($bytes), 0, $lenght);
    }

    function wpcf7pdf_form_hidden_fields($fields) {

        $current_form = wpcf7_get_current_contact_form();
        $current_form_id = $current_form->id();

        $nonce = wp_create_nonce('cf7-redirect-id');
        $fields['redirect_nonce'] = $nonce;
        $fields['wpcf7cfpdf_hidden_name'] = self::wpcf7pdf_name_pdf($current_form_id);
        $fields['wpcf7cfpdf_hidden_reference'] = self::uniqidReal(16);

        $meta_values = get_post_meta( $current_form_id, '_wp_cf7pdf', true );

        if(isset($meta_values["date-for-name"]) && !empty($meta_values["date-for-name"])) {
            $dateForName = date_i18n($meta_values["date-for-name"]);
        } else {
            $dateForName = date_i18n('mdY', current_time('timestamp'));
        }
        $fields['wpcf7cfpdf_hidden_date'] = $dateForName;

        return $fields;

    }

    static function wpcf7pdf_folder_uploads($id) {

        global $post;

        if( empty($id) ) { die('No ID Form'); }
        $meta_values = get_post_meta( $id, '_wp_cf7pdf', true );

        $upload_dir     = wp_upload_dir();
        $filesystem     = WPCF7PDF_settings::wpcf7pdf_get_filesystem();

        // Si on a déjà défini
        if ( defined( 'WPCF7_UPLOADS_TMP_DIR' ) ) {

            add_option('wpcf7pdf_path_temp', sanitize_url(WPCF7_UPLOADS_TMP_DIR));

        } else {
            
            $tmpDirectory = $upload_dir['basedir'].'/sendpdfcf7_uploads/tmp';
            if( is_dir($tmpDirectory) == false ) {
                $files = array(
                    array(
                        'base' 		=> $upload_dir['basedir'] . '/sendpdfcf7_uploads/',
                        'file' 		=> 'index.php',
                        'content' 	=> '<?php // Silence is Golden'
                    ),
                    array(
                        'base' 		=> $upload_dir['basedir'] . '/sendpdfcf7_uploads/tmp',
                        'file' 		=> 'index.php',
                        'content' 	=> '<?php // Silence is Golden'
                    )
                );

                foreach ( $files as $file ) {
                    if ( wp_mkdir_p( $file['base'] ) && ! file_exists( trailingslashit( $file['base'] ) . $file['file'] ) ) {
                        $filesystem->put_contents( trailingslashit( $file['base'] ) . $file['file'], $file['content'], FS_CHMOD_FILE);
                    }
                }

                add_option('wpcf7pdf_path_temp', sanitize_url($upload_dir['basedir'] . '/sendpdfcf7_uploads/tmp'));
            } else if( empty(get_option('wpcf7pdf_path_temp')) ) {
                add_option('wpcf7pdf_path_temp', sanitize_url($upload_dir['basedir'] . '/sendpdfcf7_uploads/tmp'));
            }

        }

        if( isset($meta_values["pdf-uploads"]) && $meta_values["pdf-uploads"]=='true' ) {

            $newDirectory = $upload_dir['basedir'].'/sendpdfcf7_uploads';
            if( is_dir($newDirectory) == false ) {
                //mkdir($newDirectory, 0755);
                $files = array(
                    array(
                        'base' 		=> $upload_dir['basedir'] . '/sendpdfcf7_uploads/'.$id,
                        'file' 		=> 'index.php',
                        'content' 	=> '<?php // Silence is Golden'
                    )
                );

                foreach ( $files as $file ) {
                    if ( wp_mkdir_p( $file['base'] ) && ! file_exists( trailingslashit( $file['base'] ) . $file['file'] ) ) {
                        $filesystem->put_contents( trailingslashit( $file['base'] ) . $file['file'], $file['content'], FS_CHMOD_FILE);
                    }
                }
            }
            
            if( isset($meta_values["pdf-uploads-customname"]) && !empty($meta_values["pdf-uploads-customname"]) ) {
                
                // Sécuriser le nom : minuscule, sans accent, sans espace
                $customName = sanitize_title($meta_values["pdf-uploads-customname"]);
                $subDirectory = $upload_dir['basedir'].'/sendpdfcf7_uploads/'.$customName;
                if ( is_dir($subDirectory) == false ) {
                    $files = array(
                        array(
                            'base' 		=> $subDirectory,
                            'file' 		=> 'index.php',
                            'content' 	=> '<?php // Silence is Golden'
                        )
                    );

                    foreach ( $files as $file ) {
                        if ( wp_mkdir_p( $file['base'] ) && ! file_exists( trailingslashit( $file['base'] ) . $file['file'] ) ) {
                            $filesystem->put_contents( trailingslashit( $file['base'] ) . $file['file'], $file['content'], FS_CHMOD_FILE);
                        }
                    }
                    
                }
                $createDirectory = $subDirectory;
                
                // Supprimer l'ancien dossier basé sur l'ID si il existe et est différent du nouveau
                $oldDirectory = $upload_dir['basedir'].'/sendpdfcf7_uploads/'.$id;
                $safeBaseDir = realpath($upload_dir['basedir'].'/sendpdfcf7_uploads');
                $realOldDir = realpath($oldDirectory);
                
                // Vérification de sécurité : s'assurer que le dossier est bien dans sendpdfcf7_uploads
                if( is_dir($oldDirectory) && 
                    $oldDirectory !== $subDirectory && 
                    $realOldDir && 
                    $safeBaseDir && 
                    strpos($realOldDir, $safeBaseDir) === 0 ) {
                    
                    // Suppression récursive du dossier et de son contenu (WP_Filesystem)
                    $filesystem->rmdir( $realOldDir, true );
                }

            } else {
                
                $subDirectory = $upload_dir['basedir'].'/sendpdfcf7_uploads/'.$id;
                if ( is_dir($subDirectory) == false ) {
                    $files = array(
                        array(
                            'base' 		=> $subDirectory,
                            'file' 		=> 'index.php',
                            'content' 	=> '<?php // Silence is Golden'
                        )
                    );

                    foreach ( $files as $file ) {
                        if ( wp_mkdir_p( $file['base'] ) && ! file_exists( trailingslashit( $file['base'] ) . $file['file'] ) ) {
                            $filesystem->put_contents( trailingslashit( $file['base'] ) . $file['file'], $file['content'], FS_CHMOD_FILE);
                        }
                    }
                    
                }
                $createDirectory = $subDirectory;
            }

        } else {
            $createDirectory = $upload_dir['basedir'].$upload_dir['subdir'];
        }

        // Je crée une image dans le dossier des uploads PDF. onepixel.png remplace l'image si pas d'upload du client
        if( file_exists($createDirectory.'/onepixel.png')===FALSE) {
            copy(WPCF7PDF_DIR.'images/onepixel.png', $createDirectory . '/onepixel.png');
        }
        return $createDirectory;

    }

    /**
     * Ajoute un fichier généré aux pièces jointes d'un e-mail.
     * Sur le disque, le fichier porte toujours la référence dans son nom. Sans l'option "pdf-forceref",
     * le destinataire reçoit la pièce jointe sous son nom court : wp_mail() utilise la clé du tableau
     * comme nom de fichier (WordPress 6.2+).
     *
     * @param array  $attachments Pièces jointes déjà présentes.
     * @param string $directory   Dossier des fichiers générés.
     * @param string $name        Nom du fichier, sans référence ni extension.
     * @param string $reference   Référence nettoyée.
     * @param string $extension   'pdf' ou 'csv'.
     * @param bool   $forceRef    Garder la référence dans le nom de la pièce jointe.
     * @return array
     */
    private static function wpcf7pdf_add_attachment( $attachments, $directory, $name, $reference, $extension, $forceRef ) {

        $attachments = (array) $attachments;
        $path        = $directory . '/' . $name . '-' . $reference . '.' . $extension;
        $shortName   = $name . '.' . $extension;

        if ( $forceRef || isset( $attachments[ $shortName ] ) ) {
            $attachments[] = $path;
        } else {
            $attachments[ $shortName ] = $path;
        }
        return $attachments;
    }

    /**
     * Supprime une seule fois les fichiers sans référence laissés par les versions précédentes.
     * Le travail est découpé par dossier et limité à quelques secondes par requête ; l'option
     * 'wpcf7pdf_legacy_files' contient les dossiers restants, puis 'done'.
     */
    public static function wpcf7pdf_cleanup_legacy_files() {

        $pending = get_option( 'wpcf7pdf_legacy_files' );
        if ( 'done' === $pending ) {
            return;
        }

        $upload_dir = wp_upload_dir( null, false );
        if ( ! empty( $upload_dir['error'] ) ) {
            return;
        }
        $basedir = wp_normalize_path( $upload_dir['basedir'] );

        // Dossiers où le plugin a pu écrire : uploads, uploads/AAAA/MM et uploads/sendpdfcf7_uploads/*
        if ( ! is_array( $pending ) ) {
            $pending = array( '' );
            foreach ( self::wpcf7pdf_list_directory( $basedir ) as $year ) {
                if ( preg_match( '/^\d{4}$/', $year ) ) {
                    foreach ( self::wpcf7pdf_list_directory( $basedir . '/' . $year ) as $month ) {
                        if ( preg_match( '/^\d{2}$/', $month ) ) {
                            $pending[] = $year . '/' . $month;
                        }
                    }
                }
            }
            foreach ( self::wpcf7pdf_list_directory( $basedir . '/sendpdfcf7_uploads' ) as $folder ) {
                if ( 'tmp' !== $folder && is_dir( $basedir . '/sendpdfcf7_uploads/' . $folder ) ) {
                    // Les dossiers du plugin passent en premier
                    array_unshift( $pending, 'sendpdfcf7_uploads/' . $folder );
                }
            }
        }

        // Noms utilisés par les formulaires, et documents fixes joints aux e-mails (à conserver)
        $names    = array( 'document-pdf' );
        $prefixes = array();
        $keep     = array();
        $forms    = get_posts( array(
            'post_type'      => 'wpcf7_contact_form',
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'fields'         => 'ids',
        ) );
        foreach ( $forms as $form_id ) {
            $meta_values = get_post_meta( $form_id, '_wp_cf7pdf', true );
            if ( ! is_array( $meta_values ) ) {
                continue;
            }
            $name    = ! empty( $meta_values['pdf-name'] ) ? str_replace( ' ', '-', esc_html( trim( $meta_values['pdf-name'] ) ) ) : 'document-pdf';
            $names[] = $name;
            if ( ! empty( $meta_values['pdf-add-name'] ) ) {
                $prefixes[] = $name . '-';
            }
            $number = isset( $meta_values['number-pdf'] ) ? (int) $meta_values['number-pdf'] : 1;
            for ( $i = 2; $i <= $number; $i++ ) {
                if ( ! empty( $meta_values[ 'nameaddpdf' . $i ] ) ) {
                    $names[] = sanitize_title( $meta_values[ 'nameaddpdf' . $i ] );
                }
            }
            if ( ! empty( $meta_values['pdf-files-attachments'] ) ) {
                foreach ( explode( "\n", $meta_values['pdf-files-attachments'] ) as $document ) {
                    $keep[] = wp_normalize_path( str_replace( $upload_dir['baseurl'], $upload_dir['basedir'], trim( $document ) ) );
                }
            }
        }

        $start = microtime( true );
        while ( $pending && microtime( true ) - $start < 5 ) {

            $folder    = array_shift( $pending );
            $directory = '' === $folder ? $basedir : $basedir . '/' . $folder;
            $ownFolder = 0 === strpos( $folder, 'sendpdfcf7_uploads/' );

            $files = array();
            foreach ( self::wpcf7pdf_list_directory( $directory ) as $file ) {
                if ( preg_match( '/^(.+)\.(pdf|csv)$/', $file, $match ) && 0 !== strpos( $file, 'preview-' ) ) {
                    $files[ $file ] = array( 'name' => $match[1], 'ext' => $match[2], 'copies' => array() );
                }
            }

            // Associe à chaque fichier NOM.ext les fichiers NOM-REFERENCE.ext du même dossier
            foreach ( $files as $file => $infos ) {
                $offset = 0;
                while ( false !== ( $dash = strpos( $infos['name'], '-', $offset ) ) ) {
                    $offset   = $dash + 1;
                    $original = substr( $infos['name'], 0, $dash ) . '.' . $infos['ext'];
                    if ( isset( $files[ $original ] ) && preg_match( '/^[A-Za-z0-9_-]{8,40}$/', substr( $infos['name'], $offset ) ) ) {
                        $files[ $original ]['copies'][] = $file;
                    }
                }
            }

            foreach ( $files as $file => $infos ) {

                $path = $directory . '/' . $file;

                // Nom utilisé par le plugin ?
                $known = in_array( $infos['name'], $names, true );
                if ( ! $known && ! preg_match( '/-[A-Za-z0-9]{8,40}$/', $infos['name'] ) ) {
                    $known = $ownFolder;
                    foreach ( $prefixes as $prefix ) {
                        $known = $known || 0 === strpos( $infos['name'], $prefix );
                    }
                }

                // Copie identique au fichier avec référence ?
                $identical = false;
                foreach ( $infos['copies'] as $copy ) {
                    if ( filesize( $path ) === filesize( $directory . '/' . $copy ) && md5_file( $path ) === md5_file( $directory . '/' . $copy ) ) {
                        $identical = true;
                        break;
                    }
                }

                // Deux indices sur trois sont exigés : nom connu, copie identique, contenu généré par le plugin
                if ( $known && $identical ) {
                    $legacy = true;
                } else {
                    $legacy = ( $known || $identical ) && self::wpcf7pdf_is_generated_file( $path, $infos['ext'] );
                }

                if ( $legacy && ! in_array( $path, $keep, true )
                    && ! attachment_url_to_postid( $upload_dir['baseurl'] . '/' . ( '' === $folder ? '' : $folder . '/' ) . $file ) ) {
                    wp_delete_file( $path );
                }
            }
        }

        update_option( 'wpcf7pdf_legacy_files', $pending ? $pending : 'done' );
    }

    /**
     * Contenu d'un dossier (tableau vide si le dossier est absent ou illisible).
     *
     * @param string $directory Chemin du dossier.
     * @return array
     */
    private static function wpcf7pdf_list_directory( $directory ) {
        $list = is_dir( $directory ) && is_readable( $directory ) ? scandir( $directory ) : false;
        return is_array( $list ) ? array_diff( $list, array( '.', '..' ) ) : array();
    }

    /**
     * Reconnaît un fichier généré par le plugin : signature mPDF pour un PDF, BOM UTF-8 pour un CSV.
     *
     * @param string $path      Chemin du fichier.
     * @param string $extension 'pdf' ou 'csv'.
     * @return bool
     */
    private static function wpcf7pdf_is_generated_file( $path, $extension ) {
        if ( ! is_readable( $path ) ) {
            return false;
        }
        if ( 'csv' === $extension ) {
            return "\xEF\xBB\xBF" === file_get_contents( $path, false, null, 0, 3 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
        }
        $content = (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
        return false !== strpos( $content, "\0m\0P\0D\0F" ) || false !== strpos( $content, '/Producer (mPDF' );
    }

    static function wpcf7pdf_attachments( $tag = null ) {

        $attachments = array();

        if ( $submission = WPCF7_Submission::get_instance() ) {
            $uploaded_files = $submission->uploaded_files();

            foreach ( (array) $uploaded_files as $name => $paths ) {
                if ( false !== strpos( $tag, "[{$name}]" ) ) {
                    $attachments = array_merge( $attachments, (array) $paths );
                }
            }
        }

        foreach ( explode( "\n", $tag ) as $line ) {
            $line = trim( $line );

            if ( '[' == substr( $line, 0, 1 ) ) {
                continue;
            }

            $path = path_join( WP_CONTENT_DIR, $line );

            if ( ! wpcf7_is_file_path_in_content_dir( $path ) ) {
                // $path is out of WP_CONTENT_DIR
                continue;
            }

            if ( is_readable( $path ) && is_file( $path ) ) {
                $attachments[] = $path;
            }
        }

        if( isset($attachments[0]) ) {
            return $attachments[0];
        }
    }

    function _mirrorImage ( $imgsrc) {

        $width = imagesx ( $imgsrc );
        $height = imagesy ( $imgsrc );

        $src_x = $width -1;
        $src_y = 0;
        $src_width = -$width;
        $src_height = $height;

        $imgdest = imagecreatetruecolor ( $width, $height );

        if ( imagecopyresampled ( $imgdest, $imgsrc, 0, 0, $src_x, $src_y, $width, $height, $src_width, $src_height ) )
        {
            return $imgdest;
        }

        return $imgsrc;
    }

    /**
     * Applique le parseur cf7-conditional-fields au contenu PDF/mail (même principe que CF7CF::hide_hidden_mail_fields).
     * Ne repose pas sur wp_verify_nonce : à ce stade la soumission CF7 est déjà validée ; un nonce redirect expiré
     * ne doit pas empêcher de masquer les groupes conditionnels. _wpcf7cf_repeaters peut être absent (équivalent []).
     *
     * @param string $mail_body HTML avec balises [groupe]...[/groupe].
     * @return string
     */
    function wpcf7pdf_cf7cf_parse_mail_body( $mail_body ) {

        if ( ! class_exists( 'Wpcf7cfMailParser' ) ) {
            return $mail_body;
        }

        if ( ! isset( $_POST['_wpcf7cf_hidden_groups'], $_POST['_wpcf7cf_visible_groups'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
            return $mail_body;
        }

        $posted_for_parser = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing

        $hidden_raw = function_exists( 'wpcf7_superglobal_post' )
            ? wpcf7_superglobal_post( '_wpcf7cf_hidden_groups' )
            : ( isset( $_POST['_wpcf7cf_hidden_groups'] ) ? wp_unslash( $_POST['_wpcf7cf_hidden_groups'] ) : '[]' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- CF7 submission; JSON decoded and validated below.
        $visible_raw = function_exists( 'wpcf7_superglobal_post' )
            ? wpcf7_superglobal_post( '_wpcf7cf_visible_groups' )
            : ( isset( $_POST['_wpcf7cf_visible_groups'] ) ? wp_unslash( $_POST['_wpcf7cf_visible_groups'] ) : '[]' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- CF7 submission; JSON decoded and validated below.
        $repeaters_raw = isset( $_POST['_wpcf7cf_repeaters'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
            ? ( function_exists( 'wpcf7_superglobal_post' )
                ? wpcf7_superglobal_post( '_wpcf7cf_repeaters' )
                : wp_unslash( $_POST['_wpcf7cf_repeaters'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- CF7 submission; JSON decoded and validated below.
            : '[]';

        $hidden_groups = json_decode( $hidden_raw, true );
        $visible_groups = json_decode( $visible_raw, true );
        $repeaters = json_decode( $repeaters_raw, true );

        if ( null === $hidden_groups || null === $visible_groups || null === $repeaters ) {
            return $mail_body;
        }

        try {
            $parser = new Wpcf7cfMailParser( $mail_body, $visible_groups, $hidden_groups, $repeaters, $posted_for_parser );
            return $parser->getParsedMail();
        } catch ( Exception $e ) {
            error_log( 'Erreur Wpcf7cfMailParser (send-pdf): ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            return $mail_body;
        }
    }

    function wpcf7pdf_send_pdf($contact_form) {

        $submission = WPCF7_Submission::get_instance();

        if($submission) {

            // Paiement Stripe demandé par CF7 : le formulaire sera renvoyé une fois le paiement effectué
            if ( $submission->is( 'payment_required' ) )
                return;

            // get submission data
            $posted_data = $submission->get_posted_data();
            
            // nothing's here... do nothing...
            if (empty($posted_data))
                return;
                
            global $post;

            //make sure the nonce is available too,
            if( !isset($_POST['redirect_nonce']) ) return; // phpcs:ignore WordPress.Security.NonceVerification.Missing

            // récupère le POST
            $post = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing

            $upload_dir = wp_upload_dir();
            $uploaded_files = $submission->uploaded_files(); // this allows you access to the upload file in the temp location

            $meta_values = get_post_meta(esc_html($post['_wpcf7']), '_wp_cf7pdf', true);

            // On récupère le dossier upload de WP
            $createDirectory = $this->wpcf7pdf_folder_uploads(esc_html($post['_wpcf7']));

            // On supprime le password en session
            if(null!==get_transient('pdf_password')) {
                delete_transient('pdf_password');
            }
            
            // Récupère la référence
            $referencePDF = self::wpcf7pdf_sanitize_reference($post['wpcf7cfpdf_hidden_reference']);
            
            // Genere le nom du PDF
            $nameOfPdf = $this->wpcf7pdf_name_pdf(esc_html($post['_wpcf7']), esc_html($referencePDF));
            
            $nbPassword = 12;
            if(isset($meta_values["protect_password_nb"]) && $meta_values["protect_password_nb"]!='' && is_numeric($meta_values["protect_password_nb"])) { 
                $nbPassword = esc_html($meta_values["protect_password_nb"]); 
            }
            set_transient('pdf_password', $this->wpcf7pdf_generateRandomPassword($nbPassword), HOUR_IN_SECONDS);          
            
            // Si on a personnalisé le PDF, on recupère le contenu et on remplace les tags
            if( isset($meta_values['generate_pdf']) && !empty($meta_values['generate_pdf']) ) {
                
                // définit le contenu du PDf
                $contentPdf = wp_kses(trim($meta_values['generate_pdf']), WPCF7PDF_prepare::wpcf7pdf_autorizeHtml());
                $contentPdf = self::wpcf7pdf_filter_content( $contentPdf, $posted_data );
                
                // Compatibilité avec CF7 Conditional Fields / Conditional Fields PRO
                $contentPdf = $this->wpcf7pdf_cf7cf_parse_mail_body( $contentPdf );

                // On insère dans la BDD
                if( isset($meta_values["disable-insert"]) && $meta_values["disable-insert"] == "false" ) {

                    // Je vais chercher le tableau des tags
                    $csvTab = $this->wpf7pdf_tagsparser($post['_wpcf7'], $referencePDF);

                    if( empty($meta_values["disable-csv"]) || (isset($meta_values["disable-csv"]) && $meta_values["disable-csv"]=='false') ) {
                        $saveCsv = esc_url(str_replace($upload_dir['basedir'], $upload_dir['baseurl'], $createDirectory ).'/'.$nameOfPdf.'-'.$referencePDF.'.csv');
                    } else {
                        $saveCsv = '';
                    }
                    $insertPost = $this->save($post['_wpcf7'], $csvTab, $referencePDF, esc_url(str_replace($upload_dir['basedir'], $upload_dir['baseurl'], $createDirectory ).'/'.$nameOfPdf.'-'.$referencePDF.'.pdf'), $saveCsv);
                    $contentPdf = str_replace('[ID]', $insertPost, $contentPdf);
                }  
                
                // On génère le PDF
                if( isset($meta_values["disable-pdf"]) && $meta_values['disable-pdf'] == 'false') {
                    
                    $contentPdf = WPCF7PDF_prepare::tags_parser($post['_wpcf7'], $nameOfPdf, $referencePDF, $contentPdf);
                    // Si il existe des Shortcodes?
                    if( isset($meta_values['shotcodes_tags']) && $meta_values['shotcodes_tags']!='') {
                        $contentPdf = WPCF7PDF_prepare::shortcodes($meta_values['shotcodes_tags'], $contentPdf);
                    }

                    // On genere le PDF                   
                    $generatePdfFile = WPCF7PDF_generate::wpcf7pdf_create_pdf($post['_wpcf7'], $contentPdf, $nameOfPdf, $referencePDF, $createDirectory);

                    // Si plusieurs PDF
                    if( isset($meta_values["number-pdf"]) && $meta_values["number-pdf"]>1 ) {

                        for ($i = 2; $i <= $meta_values["number-pdf"]; $i++) {

                            if( isset($meta_values['content_addpdf_'.$i]) && $meta_values['content_addpdf_'.$i] != '') {

                                $addNamePdf = sanitize_title($meta_values['nameaddpdf'.$i]);

                                // définit le contenu du PDf
                                $messageAddPdf = wp_kses(trim($meta_values['content_addpdf_'.$i]), WPCF7PDF_prepare::wpcf7pdf_autorizeHtml());   
                                $messageAddPdf = self::wpcf7pdf_filter_content( $messageAddPdf, $posted_data );
                                
                                // Compatibilité avec CF7 Conditional Fields / Conditional Fields PRO
                                $messageAddPdf = $this->wpcf7pdf_cf7cf_parse_mail_body( $messageAddPdf );

                                // Preparation du contenu du PDF
                                $messageAddPdf = WPCF7PDF_prepare::tags_parser($post['_wpcf7'], $addNamePdf, $referencePDF, $messageAddPdf);
                                
                                // Shortcodes?
                                if( isset($meta_values['shotcodes_tags']) && $meta_values['shotcodes_tags']!='') {
                                    $messageAddPdf = WPCF7PDF_prepare::shortcodes($meta_values['shotcodes_tags'], $messageAddPdf);
                                }    
                
                                // Création du PDF
                                $generateAddPdfFile = WPCF7PDF_generate::wpcf7pdf_create_pdf($post['_wpcf7'], $messageAddPdf, $addNamePdf, $referencePDF, $createDirectory);
                            }
            
                        }
            
                    }

                }

                
                // END GENERATE PDF
            }

            // If CSV is enable
            if( isset($meta_values["disable-csv"]) && $meta_values['disable-csv'] == 'false') {
                $generateCsvFile = WPCF7PDF_generate::wpcf7pdf_create_csv($post['_wpcf7'], $nameOfPdf, $referencePDF, $createDirectory);
            }

        }
    }

    function wpcf7pdf_mail_components($components, $contact_form, $mail) {

        // see : http://plugin144.rssing.com/chan-8774780/all_p511.html
        $submission = WPCF7_Submission::get_instance();
        if( $submission ) {

            //$posted_data = $submission->get_posted_data();

            global $post;

            //make sure the nonce is available too,
            if( !isset($_POST['redirect_nonce']) ) return; // phpcs:ignore WordPress.Security.NonceVerification.Missing

            // On récupère le dossier upload de WP (utile pour les autres pièces jointes)
            $upload_dir = wp_upload_dir();
            // On récupère le dossier upload de l'extension (/sendpdfcf7_uploads/)
            $createDirectory = $this->wpcf7pdf_folder_uploads(esc_html($post['_wpcf7']));
            //$uploaded_files = $submission->uploaded_files();

            // On recupere les donnees et le nom du pdf personnalisé
            $meta_values = get_post_meta(esc_html($post['_wpcf7']), '_wp_cf7pdf', true);
            // Récupère la référence
            $referencePDF = self::wpcf7pdf_sanitize_reference($post['wpcf7cfpdf_hidden_reference']);
            // Genere le nom du PDF
            $nameOfPdf = $this->wpcf7pdf_name_pdf(esc_html($post['_wpcf7']), esc_html($referencePDF));
            // PDF generé et envoyé
            $disablePDF = 0;
            
            // On récupère les tags du formulaire
            $contact_form = WPCF7_ContactForm::get_instance(esc_html($post['_wpcf7']));           
            $contact_tag = $contact_form->scan_form_tags();

            // Je déclare le contenu de l'email
            $messageText = $components['body'];

            // Si on a définit un champ conditionnel (envoie ou non du PDF)
            if( isset($meta_values["condition-sending"]) && $meta_values["condition-sending"]=='true') { 

                if( isset($meta_values["condition-tag"]) && isset($meta_values["condition-tag"]) ) {

                    $raw1Value = wpcf7_mail_replace_tags(esc_html('['.$meta_values["condition-tag"].']'));
                    // On desactive l'envoi du PDF
                    if( isset($raw1Value) && $raw1Value == 'false' ) {
                        $disablePDF = 1;
                    }

                }
            }

            // Si la fonction envoi mail est activée
            if( empty($meta_values['disable-attachments']) OR (isset($meta_values['disable-attachments']) && $meta_values['disable-attachments'] == 'false') && $disablePDF==0 ) {

                // On envoi les mails
                if ( 'mail' == $mail->name() ) {
                    // do something for 'Mail'

                    // Send just zip
                    if( isset($meta_values["pdf-to-zip"]) && $meta_values["pdf-to-zip"] == 'true' ) {
                        
                        // Création du zip
                        $zip = new ZipArchive(); 
                        if($zip->open($createDirectory.'/'.$nameOfPdf.'-'.sanitize_text_field($referencePDF).'.zip', ZipArchive::CREATE) === true) {
                            // Ajout des fichiers.
                            if( isset($meta_values["disable-pdf"]) && $meta_values['disable-pdf'] == 'false' ) {
                                if( isset($meta_values["send-attachment"]) && ($meta_values["send-attachment"] == 'sender' OR $meta_values["send-attachment"] == 'both') ) {
                                    $zip->addFile($createDirectory.'/'.$nameOfPdf.'-'.$referencePDF.'.pdf', $nameOfPdf.'-'.$referencePDF.'.pdf');
                                }
                            }
                            if( isset($meta_values["disable-csv"]) && $meta_values['disable-csv'] == 'false' ) {
                                if( isset($meta_values["send-attachment2"]) && ($meta_values["send-attachment2"] == 'sender' OR $meta_values["send-attachment2"] == 'both') ) {
                                    $zip->addFile($createDirectory.'/'.$nameOfPdf.'-'.$referencePDF.'.csv', $nameOfPdf.'-'.$referencePDF.'.csv');
                                }
                            }
                            if( isset($meta_values["send-attachment3"]) && ($meta_values["send-attachment3"] == 'sender' OR $meta_values["send-attachment3"] == 'both') ) {

                                $tabDocs = explode("\n", $meta_values["pdf-files-attachments"]);
                                $tabDocs = array_map('trim',$tabDocs);// Enlève les espaces vides
                                $tabDocs = array_filter($tabDocs);// Supprime les éléments vides (= lignes vides) non
        
                                $nbDocs = count($tabDocs);
        
                                if( $nbDocs >= 1) {
                                    foreach($tabDocs as $urlDocs) {
                                        $urlDocs = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $urlDocs);
                                        $nameFile = basename($urlDocs);
                                        $zip->addFile($urlDocs, $nameFile);
                                    }
                                }
                            }
                            $zip->close();
                        }
                        
                        $zipFile = $createDirectory.'/'.$nameOfPdf.'-'.sanitize_text_field($referencePDF).'.zip';
                        if( file_exists($zipFile) ) {
                            $components['attachments'][$nameOfPdf.'-'.sanitize_text_field($referencePDF).'.zip'] = $zipFile;
                        }

                    } else {

                        // Si la référence est forcée dans les paramètres, elle apparaît dans le nom des pièces jointes
                        $forceRef = isset($meta_values["pdf-forceref"]) && $meta_values["pdf-forceref"] == "true";

                        // Send PDF
                        if( isset($meta_values["disable-pdf"]) && $meta_values['disable-pdf'] == 'false' ) {
                            if( isset($meta_values["send-attachment"]) && ($meta_values["send-attachment"] == 'sender' OR $meta_values["send-attachment"] == 'both') ) {
                                
                                $components['attachments'] = self::wpcf7pdf_add_attachment($components['attachments'], $createDirectory, $nameOfPdf, $referencePDF, 'pdf', $forceRef);
                                
                                // Si plusieurs PDF
                                if( isset($meta_values["number-pdf"]) && $meta_values["number-pdf"]>1 ) {

                                    for ($i = 2; $i <= $meta_values["number-pdf"]; $i++) {
                                        $addNamePdf = sanitize_title($meta_values['nameaddpdf'.$i.'']);
                                        if( isset($addNamePdf) && $addNamePdf != '') {
                                            $components['attachments'] = self::wpcf7pdf_add_attachment($components['attachments'], $createDirectory, $addNamePdf, $referencePDF, 'pdf', $forceRef);
                                        }
                                    }
                                }
                            }
                        }

                        // SEND CSV
                        if( isset($meta_values["disable-csv"]) && $meta_values['disable-csv'] == 'false' ) {
                            if( isset($meta_values["send-attachment2"]) && ($meta_values["send-attachment2"] == 'sender' OR $meta_values["send-attachment2"] == 'both') ) {
                                $components['attachments'] = self::wpcf7pdf_add_attachment($components['attachments'], $createDirectory, $nameOfPdf, $referencePDF, 'csv', $forceRef);
                            }
                        }
                    
                        //SEND OTHER
                        if( isset($meta_values["pdf-files-attachments"]) ) {
                            if( isset($meta_values["send-attachment3"]) && ($meta_values["send-attachment3"] == 'sender' OR $meta_values["send-attachment3"] == 'both') ) {

                                $tabDocs = explode("\n", $meta_values["pdf-files-attachments"]);
                                $tabDocs = array_map('trim',$tabDocs);// Enlève les espaces vides
                                $tabDocs = array_filter($tabDocs);// Supprime les éléments vides (= lignes vides) non

                                $nbDocs = count($tabDocs);

                                if( $nbDocs >= 1) {
                                    foreach($tabDocs as $urlDocs) {
                                        $urlDocs = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $urlDocs);
                                        $components['attachments'][] = $urlDocs;
                                    }
                                }
                            }
                        }
                    }

                }
                if ( 'mail_2' == $mail->name() ) {

                    // do something for 'Mail (2)'
                    if( isset($meta_values["pdf-to-zip"]) && $meta_values["pdf-to-zip"] == 'true' ) {

                        // Création du zip
                        $zip = new ZipArchive(); 
                        if($zip->open($createDirectory.'/'.$nameOfPdf.'-2'.sanitize_text_field($referencePDF).'.zip', ZipArchive::CREATE) === true) {

                            // Ajout des fichiers.
                            if( isset($meta_values["disable-pdf"]) && $meta_values['disable-pdf'] == 'false' ) {
                                if( isset($meta_values["send-attachment"]) && ($meta_values["send-attachment"] == 'recipient' OR $meta_values["send-attachment"] == 'both') ) {
                                    $zip->addFile($createDirectory.'/'.$nameOfPdf.'-'.$referencePDF.'.pdf', $nameOfPdf.'.pdf');
                                }
                            }
                            if( isset($meta_values["disable-csv"]) && $meta_values['disable-csv'] == 'false' ) {
                                if( isset($meta_values["send-attachment2"]) && ($meta_values["send-attachment2"] == 'recipient' OR $meta_values["send-attachment2"] == 'both') ) {
                                    $zip->addFile($createDirectory.'/'.$nameOfPdf.'-'.$referencePDF.'.csv', $nameOfPdf.'.csv');
                                }
                            }
                            if( isset($meta_values["send-attachment3"]) && ($meta_values["send-attachment3"] == 'recipient' OR $meta_values["send-attachment3"] == 'both') ) {

                                $tabDocs = explode("\n", $meta_values["pdf-files-attachments"]);
                                $tabDocs = array_map('trim',$tabDocs);// Enlève les espaces vides
                                $tabDocs = array_filter($tabDocs);// Supprime les éléments vides (= lignes vides) non
        
                                $nbDocs = count($tabDocs);
        
                                if( $nbDocs >= 1) {
                                    foreach($tabDocs as $urlDocs) {
                                        $urlDocs = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $urlDocs);
                                        $nameFile = basename($urlDocs);
                                        $zip->addFile($urlDocs, $nameFile);
                                    }
                                }
                            }
                            $zip->close();
                        }
                        
                        // Le ZIP propre au second e-mail (son contenu peut différer de celui du premier)
                        $zipFile = $createDirectory.'/'.$nameOfPdf.'-2'.sanitize_text_field($referencePDF).'.zip';
                        if( file_exists($zipFile) ) {
                            $components['attachments'][$nameOfPdf.'-'.sanitize_text_field($referencePDF).'.zip'] = $zipFile;
                        }

                    } else {

                        // Si la référence est forcée dans les paramètres, elle apparaît dans le nom des pièces jointes
                        $forceRef = isset($meta_values["pdf-forceref"]) && $meta_values["pdf-forceref"] == "true";

                        // Send PDF
                        if( isset($meta_values["disable-pdf"]) && $meta_values['disable-pdf'] == 'false' ) {
                            if( isset($meta_values["send-attachment"]) && ($meta_values["send-attachment"] == 'recipient' OR $meta_values["send-attachment"] == 'both') ) {
                                $components['attachments'] = self::wpcf7pdf_add_attachment($components['attachments'], $createDirectory, $nameOfPdf, $referencePDF, 'pdf', $forceRef);
                                // Si plusieurs PDF
                                if( isset($meta_values["number-pdf"]) && $meta_values["number-pdf"]>1 ) {

                                    for ($i = 2; $i <= $meta_values["number-pdf"]; $i++) {
                                        $addNamePdf = sanitize_title($meta_values['nameaddpdf'.$i.'']);
                                        if( isset($addNamePdf) && $addNamePdf != '') {
                                            $components['attachments'] = self::wpcf7pdf_add_attachment($components['attachments'], $createDirectory, $addNamePdf, $referencePDF, 'pdf', $forceRef);
                                        }
                                    }
                                }
                            }
                        }

                        // SEND CSV
                        if( isset($meta_values["disable-csv"]) && $meta_values['disable-csv'] == 'false' ) {
                            if( isset($meta_values["send-attachment2"]) && ($meta_values["send-attachment2"] == 'recipient' OR $meta_values["send-attachment2"] == 'both') ) {
                                $components['attachments'] = self::wpcf7pdf_add_attachment($components['attachments'], $createDirectory, $nameOfPdf, $referencePDF, 'csv', $forceRef);
                            }
                        }
                    
                        //SEND OTHER
                        if( isset($meta_values["pdf-files-attachments"]) ) {
                            if( isset($meta_values["send-attachment3"]) && ($meta_values["send-attachment3"] == 'recipient' OR $meta_values["send-attachment3"] == 'both') ) {

                                $tabDocs2 = explode("\n", $meta_values["pdf-files-attachments"]);
                                $tabDocs2 = array_map('trim',$tabDocs2);// Enlève les espaces vides
                                $tabDocs2 = array_filter($tabDocs2);// Supprime les éléments vides (= lignes vides) non

                                $nbDocs2 = count($tabDocs2);
                                if( $nbDocs2 >= 1) {
                                    foreach($tabDocs2 as $urlDocs2) {
                                        $urlDocs2 = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $urlDocs2);
                                        $components['attachments'][] = $urlDocs2;
                                    }
                                }

                            }
                        }
                    }

                }
            } // Fin si la fonction envoi mail est activée

            // Option for Protect PDF by Password
            $pdfPassword = '';
            if ( isset($meta_values["protect"]) && $meta_values["protect"]=='true') {
                $pdfPassword = WPCF7PDF_prepare::protect_pdf($post['_wpcf7']);
            }

            // Si le contenu du PDF doit rester en brut et pas en HTML
            /*if( isset($meta_values["disable-html"]) && $meta_values['disable-html'] == 'false' ) {
                $messageText = str_replace("\r\n", "<br />", $messageText);
            }*/
            
            // Definition des dates par defaut
            $dateField = WPCF7PDF_prepare::returndate($post['_wpcf7']);
            $timeField = WPCF7PDF_prepare::returntime($post['_wpcf7']);

            // Je remplace les codes courts dans le text
            if( isset($messageText) && !empty($messageText) ) {

                if( isset($pdfPassword) && $pdfPassword!='' ) {
                    $messageText = str_replace('[pdf-password]', $pdfPassword, $messageText);
                } else {
                    $messageText = str_replace('[pdf-password]', __('*** NO PASSWORD ***', 'send-pdf-for-contact-form-7'), $messageText);
                }
                $messageText = WPCF7PDF_prepare::tags_parser($post['_wpcf7'], $nameOfPdf, $referencePDF, $messageText, 1);

                // Les valeurs des champs sont échappées pour le HTML ; si l'e-mail est en texte brut, on décode les entités (&amp; -> &)
                if ( is_object( $mail ) && method_exists( $mail, 'get' ) && ! $mail->get( 'use_html' ) ) {
                    $messageText = wp_specialchars_decode( $messageText, ENT_QUOTES );
                }
                
                // Shortcodes?
                if( isset($meta_values['shotcodes_tags']) && !empty($meta_values['shotcodes_tags'])) {
                    $messageText = WPCF7PDF_prepare::shortcodes($meta_values['shotcodes_tags'], $messageText);
                }
              
                $components['body'] = $messageText;
            }

            // Je remplace les codes courts dans le sujet
            $subjectText = $components['subject'];
            if( isset($messageText) && !empty($messageText) ) {
                
                $subjectText = str_replace('[reference]', sanitize_text_field($referencePDF), $subjectText);
                if( isset($pdfPassword) && $pdfPassword!='' ) {
                    $subjectText = str_replace('[pdf-password]', $pdfPassword, $subjectText);
                }
                $subjectText = str_replace('[date]', $dateField, $subjectText);
                $subjectText = str_replace('[time]', $timeField, $subjectText);

                $components['subject'] = $subjectText;
            }

            return $components;

        }
    }

    /* Run code after the email has been sent */
    function wpcf7pdf_after_mail_actions($wpcf7) {

       $submission = WPCF7_Submission::get_instance();

	   if ($submission) {

            global $post;

            // récupère le POST
            $post = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
            // Récupère la référence
            $referencePDF = self::wpcf7pdf_sanitize_reference($post['wpcf7cfpdf_hidden_reference']);
            // Genere le nom du PDF
            $nameOfPdf = $this->wpcf7pdf_name_pdf(esc_html($post['_wpcf7']), $referencePDF);
            // On récupère le dossier upload de l'extension (/sendpdfcf7_uploads/)
            $upload_dir = wp_upload_dir();
            $createDirectory = $this->wpcf7pdf_folder_uploads(esc_html($post['_wpcf7']));
            $createPathDirectory = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $createDirectory);
            // On recupere les donnees et le nom du pdf personnalisé
            $meta_values = get_post_meta(esc_html($post['_wpcf7']), '_wp_cf7pdf', true );

            // Si l'option de supprimer les fichiers est activée
            if( isset($meta_values["pdf-file-delete"]) && $meta_values["pdf-file-delete"]=="true") {

                // Si fichier PDF activé, on les suprime disable-pdf
                if( isset($meta_values["disable-pdf"]) && $meta_values['disable-pdf'] == 'false') {
                    if( file_exists($createPathDirectory.'/'.$nameOfPdf.'-'.$referencePDF.'.pdf') ) {
                        wp_delete_file($createPathDirectory.'/'.$nameOfPdf.'-'.$referencePDF.'.pdf');
                    }
                    // Si plusieurs PDF
                    if( isset($meta_values["number-pdf"]) && $meta_values["number-pdf"]>1 ) {

                        for ($i = 2; $i <= $meta_values["number-pdf"]; $i++) {                            
                            $addNamePdf = sanitize_title($meta_values['nameaddpdf'.$i.'']);
                            if( file_exists($createPathDirectory.'/'.$addNamePdf.'-'.$referencePDF.'.pdf') ) {
                                wp_delete_file($createPathDirectory.'/'.$addNamePdf.'-'.$referencePDF.'.pdf');
                            }
                        }
                    }
                }

                // Si fichier CSV activé, on les suprime
                if( isset($meta_values["disable-csv"]) && $meta_values['disable-csv'] == 'false') {
                    if( file_exists($createPathDirectory.'/'.$nameOfPdf.'-'.$referencePDF.'.csv') ) {
                        wp_delete_file($createPathDirectory.'/'.$nameOfPdf.'-'.$referencePDF.'.csv');
                    }
                }
                
                // Si ZIP activé, on les suprime
                if( isset($meta_values["pdf-to-zip"]) && $meta_values['pdf-to-zip'] == 'true') {
                    // Un ZIP par e-mail : NOM-REFERENCE.zip et NOM-2REFERENCE.zip
                    foreach ( array( '-', '-2' ) as $separator ) {
                        $zipFile = $createPathDirectory.'/'.$nameOfPdf.$separator.$referencePDF.'.zip';
                        if( file_exists($zipFile) ) {
                            wp_delete_file($zipFile);
                        }
                    }
                }

            }

            delete_transient('pdf_password');
           
        }

    }

    /* Récupère la liste des formulaires enregistrés */
    function getForms() {
        global $wpdb;

        $forms = get_posts( array(
            'post_type'   => 'wpcf7_contact_form',
            'orderby'     => 'ID',
            'post_parent' => 0,
            'order'       => 'ASC',
            'posts_per_page' => -1
            ) );

        return $forms;

    }


    public static function get_byReference($ref) {

        global $wpdb;
        if(!$ref or !$ref) { die('No reference!'); }
        $result = $wpdb->get_row( $wpdb->prepare("SELECT wpcf7pdf_id, wpcf7pdf_id_form, wpcf7pdf_data, wpcf7pdf_reference, wpcf7pdf_files FROM ".$wpdb->prefix."wpcf7pdf_files WHERE wpcf7pdf_reference = %s LIMIT 1", $ref ), 'OBJECT' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        if($result) {
            return $result;
        }
    }

    static function wpcf7pdf_deactivation() {

        if(get_option('wpcf7pdf_version')) { delete_option('wpcf7pdf_version'); }
        if(get_option('wpcf7pdf_path_temp')) { delete_option('wpcf7pdf_path_temp'); }
        if(get_option('wpcf7pdf_admin_notices')) { delete_option('wpcf7pdf_admin_notices'); }
        delete_option('wpcf7pdf_legacy_files');
    }

    static function wpcf7pdf_uninstall() {

        global $wpdb;

        if(get_option('wpcf7pdf_version')) { delete_option('wpcf7pdf_version'); }
        if(get_option('wpcf7pdf_path_temp')) { delete_option('wpcf7pdf_path_temp'); }
        if(get_option('wpcf7pdf_admin_notices')) { delete_option('wpcf7pdf_admin_notices'); }
        delete_option('wpcf7pdf_legacy_files');
        
        $allposts = get_posts( 'numberposts=-1&post_type=wpcf7_contact_form&post_status=any' );
        foreach( $allposts as $postinfo ) {
            delete_post_meta( $postinfo->ID, '_wp_cf7pdf' );
            delete_post_meta( $postinfo->ID, '_wp_cf7pdf_fields' );
            delete_post_meta( $postinfo->ID, '_wp_cf7pdf_fields_scan' );
        }
        $dropTable = WPCF7PDF_settings::drop();

    }

    static function wpcf7pdf_generateRandomPassword($nb_car = 8, $chaine = 'azertyuiopqsdfghjklmwxcvbnAZERTYUIOPMLKJGFDNBD123456789') {
        // the finished password
        //return md5(time());
        $nb_lettres = strlen($chaine) - 1;
        $generation = '';
        for($i=0; $i < $nb_car; $i++)
        {
            $pos = wp_rand(0, $nb_lettres);
            $car = $chaine[$pos];
            $generation .= $car;
        }
        return $generation;
    }   
    
    function wpcf7_export_csv($idform) {

        $meta_fields = get_post_meta( intval($idform), '_wp_cf7pdf_fields', true );
            
        $separateur = ";";

        if( is_array($meta_fields) ) {

            $csv_output = '';
            $entete = array("download", "reference", "date");
            $lignes = array();
            $pdfFormList = WPCF7PDF_settings::get_list( intval($idform) );

            if( isset($pdfFormList) ) {

                foreach($meta_fields as $field) {

                    preg_match_all( '#\[(.*?)\]#', $field, $nameField );
                    $nb=count($nameField[1]);

                    for($i=0;$i<$nb;$i++) {
                        array_push($entete, $nameField[1][$i]);
                    }

                }

                foreach( $pdfFormList as $pdfList) {
                    $list = array();
                    $pdfData = self::wpcf7pdf_decode_submission_data( $pdfList->wpcf7pdf_data );
                    if ( false === $pdfData ) {
                        continue;
                    }

                    array_push($list, $pdfList->wpcf7pdf_files); // URL du PDF enregistrée avec la soumission
                    foreach($pdfData as $data) {
                        $data = html_entity_decode((string) $data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        $data = str_replace(array("<br />", "\r\n", "\n"), " ", $data);
                        array_push($list, $data);
                    }
                    
                    array_push($lignes, $list);

                }
            }

            // Affichage de la ligne de titre, terminée par un retour chariot
            // fputcsv() met entre guillemets les valeurs qui contiennent le séparateur ou des guillemets
            $fpCsv = fopen('php://temp', 'w+'); /* phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen */
            fputcsv($fpCsv, $entete, $separateur, '"', ''); /* phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fputcsv */
            foreach( $lignes as $ligne ) {
                fputcsv($fpCsv, $ligne, $separateur, '"', ''); /* phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fputcsv */
            }
            rewind($fpCsv);
            // BOM : Excel lit alors les accents correctement
            $csv_output = chr(0xEF) . chr(0xBB) . chr(0xBF) . stream_get_contents($fpCsv);
            fclose($fpCsv); /* phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose */

            return $csv_output;
        }
    }
    
    function wpcf7_add_footer(){ 
           
        // Multi STEP plugin?
        global $cf7msm_redirect_urls;

        $displayAddEventList = 0;

        // On recupere l'ID du Formulaire
        $wpcf7 = WPCF7_ContactForm::get_current();
        if( $wpcf7 ) {
        ?>
<!-- Send PDF for CF7 -->
<script type='text/javascript'>

        //generates random id for reference (16 hex chars, not guessable)
        function wpcf7_unique_id() {
            var cryptoObj = window.crypto || window.msCrypto;
            if ( cryptoObj && cryptoObj.getRandomValues ) {
                var bytes = new Uint8Array(8);
                cryptoObj.getRandomValues(bytes);
                var hex = '';
                for ( var i = 0; i < bytes.length; i++ ) {
                    hex += ('0' + bytes[i].toString(16)).slice(-2);
                }
                return hex;
            }
            // Fallback for very old browsers (not cryptographically secure)
            var out = '';
            while ( out.length < 16 ) {
                out += Math.floor(Math.random() * 0x10000).toString(16);
            }
            return out.substring(0, 16);
        }

        <?php
            $id = $wpcf7->id();

            $meta_values = get_post_meta( $id, '_wp_cf7pdf', true );
            //$nameOfPdf = $this->wpcf7pdf_name_pdf($id);
            if (isset($meta_values['pdf-name']) && is_string($meta_values['pdf-name'])) {
                $singleNamePDF = esc_html(sanitize_title($meta_values['pdf-name']));
            } else {
                // Handle the error or set a default value
                $singleNamePDF = 'document-pdf';
            }

            // On récupère le dossier upload de WP
            $createDirectory = $this->wpcf7pdf_folder_uploads($id);    
            $upload_dir = wp_upload_dir();

            $targetPDF = '_self';

            //Définition possible de la page de redirection à partir de ce plugin (url relative réécrite).
            if( isset($meta_values['page_next']) && is_numeric($meta_values['page_next']) ) {
                $displayAddEventList = 1;
            }

            // Redirection direct ver le pdf après envoi du formulaire
            if( isset($meta_values["redirect-to-pdf"]) && $meta_values["redirect-to-pdf"]=="true" ) {
                $displayAddEventList = 1;
            }

            if ( isset($cf7msm_redirect_urls) && !empty( $cf7msm_redirect_urls ) ) {
                $displayAddEventList = 0;
            }
            if( (isset($meta_values["disable-insert"]) && $meta_values["disable-insert"]=='true') || (isset($meta_values["pdf-file-delete"]) && $meta_values["pdf-file-delete"]=='true') ) { 
                $displayAddEventList == 0;
            }

            if( $displayAddEventList == 1 ) {
            ?>

    // Ouvre le PDF ; si le navigateur bloque la fenêtre, il s'affiche dans la page en cours
    function wpcf7pdf_open( url, name, features ) {
        var pdfWindow = window.open( url, name, features );
        if ( ! pdfWindow ) {
            window.location.href = url;
        }
    }

    document.addEventListener( 'wpcf7mailsent', function( event ) {
       
        // Fonction sanitize champs du formulaire
        var string_to_slug = function (str) {
            str = str.replace(/^\s+|\s+$/g, ''); // trim
            str = str.toLowerCase();

            // remove accents, swap ñ for n, etc
            var from = 'àáäâèéëêìíïîòóöôùúüûñçěščřžýúůďťň·/_,:;';
            var to   = 'aaaaeeeeiiiioooouuuuncescrzyuudtn------';

            for (var i=0, l=from.length ; i<l ; i++) {
                str = str.replace(new RegExp(from.charAt(i), 'g'), to.charAt(i));
            }

            str = str.replace('.', '') // replace a dot by a dash 
                .replace(/[^a-z0-9 -]/g, '') // remove invalid chars
                .replace(/\s+/g, '-') // collapse whitespace and replace by a dash
                .replace(/-+/g, '-') // collapse dashes
                .replace( /\//g, '' ); // collapse all forward-slashes

            return str;
        }
        // On va chercher la référence dans le retour du formulaire
        var inputs = event.detail.inputs;
        for ( var o = 0; o < inputs.length; o++ ) {
            if ( 'wpcf7cfpdf_hidden_reference' == inputs[o].name ) {
                var reference = string_to_slug(inputs[o].value);
            }
        }
        <?php 
        $addName = '';
        // On recupère les tags du nom du PDF
        if (isset($meta_values["pdf-add-name"]) && $meta_values["pdf-add-name"] != '') {
            
            $getNamePerso = explode(',', esc_html($meta_values["pdf-add-name"]));
            $getNamePerso = str_replace('[date]', 'wpcf7cfpdf_hidden_date', $getNamePerso);
            $getNamePerso = str_replace('[reference]', 'wpcf7cfpdf_hidden_reference', $getNamePerso);
            foreach ( $getNamePerso as $key => $value ) {
                $addNewName[$key] = str_replace(' ', '-', $value);
                $addNewName[$key] = strtolower($addNewName[$key]);
                $addName .= "'".esc_html(sanitize_title($addNewName[$key]))."',";
            }

        ?>         
            var fieldname = [<?php echo wp_kses_data($addName, 0, -1); ?>];           
            let valuefield = '';

            for ( var ii = 0; ii < fieldname.length; ii++ ) { // je liste les champs du nom du PDF
                for ( var i = 0; i < inputs.length; i++ ) { // je liste les champs envoyé du form
                    //console.log( fieldname[ii] + ' == ' + inputs[i].name + ' : '+ inputs[i].value );
                    if ( fieldname[ii] == inputs[i].name ) { // je compare si le nom se trouve dans le form
                        valuefield += '-' + string_to_slug(inputs[i].value);
                    }                   
                }
                
            }   let text = valuefield;
                <?php 
                // Si on ne redirige pas sur une page, on construit la redirection 
                if( empty($meta_values['page_next']) ) { 
                    // Si on redirige sur une popup
                    if( (isset($meta_values["redirect-to-pdf"]) && $meta_values["redirect-to-pdf"] == 'true') && (isset($meta_values["redirect-window"]) && $meta_values["redirect-window"] == 'popup') ) { ?>

                wpcf7pdf_open('<?php echo esc_url(str_replace($upload_dir['basedir'], $upload_dir['baseurl'], $createDirectory)); ?>/<?php echo esc_html($singleNamePDF); ?>' + text + '-' + reference + '.pdf?ver=<?php echo esc_html(wp_rand()); ?>','text','menubar=no, status=no, scrollbars=yes, menubar=no, width=600, height=900');

                <?php } else if( (isset($meta_values["redirect-to-pdf"]) && $meta_values["redirect-to-pdf"] == 'true') && (isset($meta_values["number-pdf"]) && $meta_values["number-pdf"]==1) ) { ?>
                // Si option réglée sur nouvelle fenêtre mais avec des tags dans le nom du PDF
                var location = '<?php echo esc_url(str_replace($upload_dir['basedir'], $upload_dir['baseurl'], $createDirectory)); ?>/<?php echo esc_html($singleNamePDF); ?>' + text + '-' + reference + '.pdf?ver=<?php echo esc_html(wp_rand()); ?>';
                wpcf7pdf_open(location, text, '<?php echo esc_html($targetPDF); ?>');

                <?php } } ?>
           

    <?php } else { 
        
        $urlRredirectPDF = str_replace($upload_dir['basedir'], $upload_dir['baseurl'], $createDirectory).'/'.$singleNamePDF;

        if( (isset($meta_values["redirect-to-pdf"]) && $meta_values["redirect-to-pdf"] == 'true' ) && (isset($meta_values["redirect-window"]) && $meta_values["redirect-window"] == 'popup') ) { ?>
        // Si popup
        wpcf7pdf_open('<?php echo esc_url($urlRredirectPDF); ?>-' + reference + '.pdf?ver=<?php echo esc_html(wp_rand()); ?>', '<?php echo esc_html($singleNamePDF); ?>','menubar=no, status=no, scrollbars=yes, menubar=no, width=600, height=900');
        
        <?php } else if( (isset($meta_values["redirect-to-pdf"]) && $meta_values["redirect-to-pdf"] == 'true') && (isset($meta_values["number-pdf"]) && $meta_values["number-pdf"]==1) ) { ?>
        // Si option réglée sur nouvelle fenêtre
        var location = '<?php echo esc_url($urlRredirectPDF); ?>-' + reference + '.pdf?ver=<?php echo esc_html(wp_rand()); ?>'; 
        wpcf7pdf_open(location, '<?php echo esc_html($singleNamePDF); ?>', '<?php echo esc_html($targetPDF); ?>');
        
        <?php } 

        } 
        if( (isset($meta_values['page_next']) && is_numeric($meta_values['page_next'])) && $meta_values['page_next']>=1 ) {
            $redirect_page_url = esc_url_raw( get_permalink( (int) $meta_values['page_next'] ) );
        ?>
        // Si option réglée sur redirection vers page externe : lien signé (référence + jeton HMAC + expiration)
        var wpcf7pdfLink = ( event.detail && event.detail.apiResponse && event.detail.apiResponse.wpcf7pdf ) ? event.detail.apiResponse.wpcf7pdf : null;
        var wpcf7pdfUrl = new URL( <?php echo wp_json_encode( $redirect_page_url ); ?>, window.location.href );
        wpcf7pdfUrl.searchParams.set( 'pdf-reference', wpcf7pdfLink ? wpcf7pdfLink.reference : reference );
        if ( wpcf7pdfLink ) {
            wpcf7pdfUrl.searchParams.set( 'pdf-token', wpcf7pdfLink.token );
            wpcf7pdfUrl.searchParams.set( 'pdf-expires', wpcf7pdfLink.expires );
        }
        location.replace( wpcf7pdfUrl.toString() );
        /*location.replace("<?php //echo htmlspecialchars_decode( esc_url( get_permalink($meta_values['page_next']).'?pdf-reference=')); ?>" + reference);*/
        <?php }
    
    ?>
    }, false );

<?php
            }
        
?>
<?php
    // Désactivation remplissage du formulaire
    if( isset($meta_values["disabled-autocomplete-form"]) && $meta_values["disabled-autocomplete-form"]=="true" ) { 
?>

    jQuery(document).ready(function( $ ){
        $('form').attr('autocomplete', 'off');
    });

<?php } ?>

    document.addEventListener( 'wpcf7submit', function( event ) {
        // Paiement Stripe : CF7 renvoie le même formulaire après le paiement et vérifie que ses données n'ont pas changé
        if ( event.detail && 'payment_required' === event.detail.status ) {
            return;
        }
        var uniqueId = wpcf7_unique_id(3);
        jQuery('input[name="wpcf7cfpdf_hidden_reference"]').val( uniqueId );
        
    }, false );

    // La page peut venir d'un cache : chaque affichage reçoit sa propre référence
    ( function() {
        var references = document.querySelectorAll( 'input[name="wpcf7cfpdf_hidden_reference"]' );
        for ( var i = 0; i < references.length; i++ ) {
            references[i].value = wpcf7_unique_id();
        }
    } )();
    
</script>
<!-- END :: Send PDF for CF7 -->
<?php } ?>
<?php

    }
}
