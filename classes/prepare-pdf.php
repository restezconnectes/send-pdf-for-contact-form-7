<?php


defined( 'ABSPATH' )
	or die( 'No direct load ! ' );


/**
 * Prepare PDF Class for Contact Form 7.
 *
 * @link https://madeby.restezconnectes.fr/project/send-pdf-for-contact-form-7/
 * @author Florent Maillefaud <contact at restezconnectes.fr> 
 * @since 1.0.0.3
 * @license GPL3 or later
 */

class WPCF7PDF_prepare extends cf7_sendpdf {


    public static function shortcodes($shotcodes_tags='', $contentPdf = '') {
        
        // Shortcodes?
        if( isset($shotcodes_tags) && $shotcodes_tags!='' && isset($contentPdf) && $contentPdf!='') {

            $tagShortcodes = explode(',', esc_html($shotcodes_tags));
            $countShortcodes = count($tagShortcodes);
            for($i = 0; $i < ($countShortcodes);  $i++) {

                $pattern = '`\[([^\]]*)\]`';
                preg_match_all($pattern, $tagShortcodes[$i], $shortcodeTags);
                if( is_array($shortcodeTags) && isset($shortcodeTags[1][0]) ) {

                    $shortcodeName = explode(' ', $shortcodeTags[1][0]);
                    if( is_plugin_active('shortcoder/shortcoder.php') && class_exists('Shortcoder') ) {

                        $shortcodes =  Shortcoder::get_shortcodes();
                        $returnShortcode = Shortcoder::find_shortcode(array('name'=>$shortcodeName[0]), $shortcodes);
                        if( isset($returnShortcode['id']) ) {
                            $contentPdf = str_replace('['.$shortcodeName[0].']', do_shortcode('[sc name="'.$shortcodeName[0].'"][/sc]'), $contentPdf);
                        }
                    
                    }
                    
                    if( stripos($contentPdf, '['.$shortcodeName[0].']') !== false ) {
                        $contentPdf = str_replace('['.$shortcodeName[0].']', do_shortcode($tagShortcodes[$i]), $contentPdf);
                    }
                    
                }
            }

        }

        return $contentPdf;

    }

    public static function adjust_image_orientation($filename, $quality = 90) {

        try {
            $exif = @exif_read_data($filename);
        } catch (\Exception $e) {
            $exif = false;
        }

        // If no exif info, or no orientation info, or if orientation needs no adjustment
        if( isset($exif['Orientation']) ) { $orientation = $exif['Orientation']; } else { $orientation = 1; }
        if (!$orientation || $orientation === 1) {
            return false;
        }

        switch ($fileType = @exif_imagetype($filename)) {
            case 1: // gif
                $img = @imageCreateFromGif($filename);
                break;
            case 2: // jpg
                $img = @imageCreateFromJpeg($filename);
                break;
            case 3: // png
                $img = @imageCreateFromPng($filename);
                break;
            default:
                $img = @imagecreatefromjpeg($filename);
        }

        if (!$img) {
            return false;
        }

        $mirror = in_array($orientation, [2, 5, 4, 7]);
        $deg = 0;
        switch ($orientation) {
            case 3:
            case 4:
                $deg = 180;
                break;
            case 6:
            case 5:
                $deg = 270;
                break;
            case 8:
            case 7:
                $deg = 90;
                break;
        }

        if ($deg) {
            $img = imagerotate($img, $deg, 0);
        }

        if ($mirror) {
            $img = imageflip($img, IMG_FLIP_HORIZONTAL);
        }

        switch ($fileType = @exif_imagetype($filename)) {
            case 1: // gif
                imagegif($img, $filename);
                break;
            case 2: // jpg
                imagejpeg($img, $filename, $quality);
                break;
            case 3: // png
                imagepng($img, $filename, $quality);
                break;
            default:
                imagejpeg($img, $filename, $quality);
        }

        return true;
    }

    public static function wpcf7pdf_autorizeHtml() {

        return array(
            'a' => array(
                'href' => array(),
                'title' => array()
                ),
            'br' => array(),
            'p' => array(
                'id' => array(),
                'style' => array(),
                'class' => array()
                ),
            'h1' => array(
                'class' => array(),
                'style' => array(),
            ),
            'h2' => array(
                'class' => array(),
                'style' => array(),
            ), 
            'h3' => array(
                'class' => array(),
                'style' => array(),
            ), 
            'h4' => array(
                'class' => array(),
                'style' => array(),
            ),
            'h5' => array(
                'class' => array(),
                'style' => array(),
            ), 
            'h6' => array(
                'class' => array(),
                'style' => array(),
            ),             
            'em' => array(),
            'i' => array(
                'style' => array(),
                'class' => array()
                ),
            'font-awesome-icon' => array(
                'icon' => array(),
                'class' => array()
                ),
            'strong' => array(),
            'small' => array(),
            'img' => array(
                'id' => array(),
                'src' => array(),
                'title' => array(),
                'width' => array(),
                'height' => array(),
                'style' => array(),
                'rotate' => array(),
                'class' => array()
                ),
            'div' => array(
                'id' => array(),
                'class' => array(),
                'title' => array(),
                'style' => array(),
                'dir' => array()
                ),
            'style' => array(
                'id' => array(),
                'media' => array(),
                'title' => array(),
                'lang' => array(),
                'dir' => array()
            ),
            'bdo' => array(
                'id' => array(),
                'class' => array(),
                'title' => array(),
                'style' => array(),
                'dir' => array()
                ),                
            'span' => array(
                'id' => array(),
                'class' => array(),
                'title' => array(),
                'style' => array(),
                'dir' => array()
                ),
            'table' => array(
                'id' => array(),
                'style' => array(),
                'class' => array(),
                'colspan' => array(),
                'rowspan' => array(),
                'width' => array(),
                'cellpadding' => array(),
                'cellspacing' => array(),
                'border' => array()
                ),
            'td' => array(
                'id' => array(),
                'style' => array(),
                'class' => array(),
                'colspan' => array(),
                'rowspan' => array(),
                'width' => array(),
                'cellpadding' => array(),
                'cellspacing' => array(),
                'border' => array(),
                'text-rotate' => array(),
                'valign' => array()
                ),
            'tr' => array(
                'id' => array(),
                'style' => array(),
                'class' => array(),
                'colspan' => array(),
                'rowspan' => array(),
                'width' => array(),
                'cellpadding' => array(),
                'cellspacing' => array(),
                'border' => array(),
                'text-rotate' => array(),
                'valign' => array()
                ),
            'th' => array(
                'style' => array(),
                'class' => array(),
                'colspan' => array(),
                'rowspan' => array(),
                'width' => array(),
                'cellpadding' => array(),
                'cellspacing' => array(),
                'text-rotate' => array(),
                'border' => array()
                ),
            'tbody' => array(
                'style' => array(),
                'class' => array(),
                'colspan' => array(),
                'rowspan' => array(),
                'width' => array(),
                'cellpadding' => array(),
                'cellspacing' => array(),
                'text-rotate' => array(),
                'border' => array()
                ),
            'thead' => array(
                'style' => array(),
                'class' => array(),
                'colspan' => array(),
                'rowspan' => array(),
                'width' => array(),
                'cellpadding' => array(),
                'cellspacing' => array(),
                'text-rotate' => array(),
                'border' => array()
                ),
            'barcode' => array(
                'code' => array(),
                'class' => array(),
                'type' => array()
                ),
            'ul' => array(
                'class' => array(),
                ),
            'li' => array(
                'class' => array(),
                ),
            'ol' => array(
                'class' => array(),
                ),
            'b' => array(),
            'blockquote' => array(
                'cite'  => array(),
                ),
            'cite' => array(
                'title' => array(),
                ),
            'code' => array(),
            'del' => array(
                'datetime' => array(),
                'title' => array(),
                ),
                'dd' => array(),
                'dl' => array(),
            'dt' => array(),
            'em' => array(),
            'dl' => array(),
            'dt' => array(),
            'em' => array(),
            'bdi' => array(),
            'textarea' => array(
                'cols' => array(),
                'rows' => array(),
                'name' => array(),
                'style' => array(),
                'class' => array(),
                ),
            'input' => array(
                'type' => array(),
                'value' => array(),
                'name' => array(),
                'style' => array(),
                'class' => array(),
                ),
            /*'html' => array(
                'lang' => array(),
            ),
            
            'meta' => array( 'charset' => array()),
            'title' => array(),
            'body' => array( 'dir' => array()),*/
        );

    }
    
    public static function returndate($id) {

        if (empty($id))
            return;

        $meta_values = get_post_meta(esc_html($id), '_wp_cf7pdf', true);
        // Definition des dates par defaut
        $dateField = date_i18n(esc_html(get_option( 'date_format' )), current_time('timestamp'));
        // On récupere la date et le format
        if( isset($meta_values['date_format']) && !empty($meta_values['date_format']) ) {
            $dateField = date_i18n( esc_html($meta_values['date_format']) );
        } else {
            $dateField = date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), current_time('timestamp') );
        }        
        return $dateField;
    }

    public static function returntime($id) {

        if (empty($id))
            return;

        $meta_values = get_post_meta(esc_html($id), '_wp_cf7pdf', true);
        // Definition des dates par defaut
        $timeField = date_i18n(esc_html(get_option( 'time_format' )), current_time('timestamp'));
        // On récupere l'heure' et le format
        if( isset($meta_values['time_format']) && !empty($meta_values['time_format']) ) {
            $timeField = date_i18n( esc_html($meta_values['time_format']) );
        } else {
            $timeField = date_i18n( get_option( 'time_format' ), current_time('timestamp') );
        }
        return $timeField;
    }

    public static function protect_pdf($id) {

        if (empty($id))
            return;

        $meta_values = get_post_meta(esc_html($id), '_wp_cf7pdf', true);

        $pdfPassword = '--';
        if( isset($meta_values["protect_password"]) && $meta_values["protect_password"]!='' ) {
            $pdfPassword = $meta_values["protect_password"];
        }
        if( isset($meta_values["protect_uniquepassword"]) && $meta_values["protect_uniquepassword"]=='true' && (null!==get_transient('pdf_password') && get_transient('pdf_password')!='') ) {
            $pdfPassword = get_transient('pdf_password');
        }
        if( isset($meta_values["protect_password_tag"]) && $meta_values["protect_password_tag"]!='' ) {
            $pdfPassword = wpcf7_mail_replace_tags($meta_values["protect_password_tag"]);
        }
        return $pdfPassword;
    }

    public static function upload_file($id, $valueTag, $name_tags, $name_tags1, $referenceOfPdf, $content) {

        $upload_dir = wp_upload_dir();
        // On récupère le dossier upload de WP
        $createDirectory = cf7_sendpdf::wpcf7pdf_folder_uploads(esc_html($id));
        $file_location = cf7_sendpdf::wpcf7pdf_attachments($name_tags);

        if( isset($file_location) && exif_imagetype($file_location) !=false ) {
            // remplace le tag d'une image (nom de fichier fourni par le visiteur : échappé)
            $content = str_replace($name_tags, esc_html($valueTag), $content);
            // URL de l'image envoyée
            $chemin_initial[$name_tags1] = $createDirectory.'/'.sanitize_text_field($referenceOfPdf).'-'.wpcf7_mail_replace_tags($name_tags);
            // On copie l'image dans le dossier
            copy($file_location, $chemin_initial[$name_tags1]);
            // rotation de l'image si besoin
            $rotate_image[$name_tags1] = self::adjust_image_orientation($chemin_initial[$name_tags1]);
            // retourne l'URL complete du tag 
            $chemin_final[$name_tags1] = str_replace($upload_dir['basedir'], $upload_dir['baseurl'], $chemin_initial[$name_tags1]);
        } else if( isset($valueTag) && $valueTag!='') {
            // remplace le tag d'une image (nom de fichier fourni par le visiteur : échappé)
            $content = str_replace($name_tags, esc_html($valueTag), $content);
            // URL du fichier envoyé
            $uploadingImg[$name_tags1] = $createDirectory.'/'.sanitize_text_field($referenceOfPdf).'-'.wpcf7_mail_replace_tags($name_tags);
            $chemin_final[$name_tags1] = str_replace($upload_dir['basedir'], $upload_dir['baseurl'], $uploadingImg[$name_tags1]);

        } else {
            // On copie l'image ONE PIXEL dans le dossier si il n'existe pas déjà
            if( file_exists($createDirectory . '/onepixel.png')===FALSE) {
                copy(WPCF7PDF_DIR.'images/onepixel.png', $createDirectory . '/onepixel.png');
            }
            $chemin_final[$name_tags1] = str_replace($upload_dir['basedir'], $upload_dir['baseurl'], $createDirectory . '/onepixel.png');
        }
        $content = str_replace('[url-'.$name_tags1.']', esc_url($chemin_final[$name_tags1]), $content);
        return $content;

    }

    /**
     * Texte libre ("free_text") saisi pour une case à cocher / un bouton radio Contact Form 7.
     * Lu via l'API de CF7 (wpcf7_superglobal_post) puis nettoyé.
     *
     * @param string $name Nom du champ CF7.
     * @return string
     */
    private static function wpcf7pdf_free_text( $name ) {
        if ( ! function_exists( 'wpcf7_superglobal_post' ) ) {
            return '';
        }
        $value = wpcf7_superglobal_post( '_wpcf7_free_text_' . $name, '' );
        return is_string( $value ) ? sanitize_text_field( $value ) : '';
    }

    /**
     * Valeurs proposées par un champ radio. Un même nom peut être réparti sur plusieurs balises
     * [radio nom "..."] du formulaire (un bouton par ligne d'un tableau, par exemple).
     *
     * @param array  $contact_tag Balises du formulaire.
     * @param string $name        Nom du champ CF7.
     * @return array
     */
    private static function wpcf7pdf_radio_values( $contact_tag, $name ) {
        $values = array();
        foreach ( $contact_tag as $tag ) {
            if ( $tag['name'] === $name && $tag['basetype'] === 'radio' ) {
                $values = array_merge( $values, array_values( (array) $tag['values'] ) );
            }
        }
        return $values;
    }

    /**
     * Attribut "size" d'un champ texte du PDF. mPDF compte en largeurs d'espace, plus étroites que les lettres,
     * et coupe la valeur quand le champ est trop court (20 par défaut, soit une dizaine de lettres).
     *
     * @param string $value Valeur affichée dans le champ.
     * @return int
     */
    private static function wpcf7pdf_input_size( $value ) {
        $size = 2 * mb_strwidth( $value, 'UTF-8' ) + (int) preg_match_all( '/\p{Lu}/u', $value ) + 2;
        return min( 150, max( 20, $size ) );
    }

    public static function tags_parser($id, $nameOfPdf, $referenceOfPdf, $contentPdf, $mailcontent = 0, $preview = 0) {

        if (empty($id))
        return;

        // Traitement des tags conditionnels [if]...[else]...[/if]
        $contentPdf = self::conditional_tags_parser($id, $contentPdf, $preview);

        // On récupère le dossier upload de WP
        $upload_dir = wp_upload_dir();
        $upload_basedir = $upload_dir['basedir'];
        $upload_baseurl = $upload_dir['baseurl'];
        $createDirectory = cf7_sendpdf::wpcf7pdf_folder_uploads($id);

        $meta_values = get_post_meta(esc_html($id), '_wp_cf7pdf', true);

        // Genere le nom du PDF
        $nameOfPdf = cf7_sendpdf::wpcf7pdf_name_pdf($id);

        // Definition des dates par defaut
        $dateField = self::returndate($id);
        $timeField = self::returntime($id);

        // replace tag by avatar picture
        $user = wp_get_current_user();
        if ( $user ) :
            $contentPdf = str_replace('[avatar]', esc_url( get_avatar_url( $user->ID ) ), $contentPdf);
        endif;
        /**
         * FIN
         */

        // Recupère les dates Tags _format_ potentiels, et change le format définit par l'user
        if ( preg_match_all( '/\[(_format_.*?)\]/',  $contentPdf, $outdate, PREG_PATTERN_ORDER ) ) {

            for ($i = 0; $i < count($outdate[1]); $i++) {

                $dateFormat = str_replace('_format_', '', $outdate[1][$i]);
                $dateFormat = explode('"', $dateFormat);

                if ( isset($preview) && ($preview == 1 || $preview == 2) ) {
                    $date = gmdate("d-m-Y");
                    $formatDate = new DateTime($date);
                    $contentPdf = str_replace('['.$outdate[1][$i].']', $formatDate->format($dateFormat[1]), $contentPdf);
                } else {                
                    $dateValue = wpcf7_mail_replace_tags(esc_html('['.trim($dateFormat[0]).']'));
                    try {
                        $formatDate = new DateTime($dateValue);
                        $formattedDate = $formatDate->format($dateFormat[1]);
                    } catch ( \Exception $e ) {
                        // Date invalide saisie par le visiteur : on affiche la valeur brute (échappée) au lieu de faire échouer la génération
                        $formattedDate = $dateValue;
                    }
                    $contentPdf = str_replace('['.$outdate[1][$i].']', esc_html($formattedDate), $contentPdf);
                }
            }
            
        }

        // Si on trouve des shortcodes de prix
        if ( preg_match_all( '/\[(_price.*?)\]/',  $contentPdf, $outprice, PREG_PATTERN_ORDER ) ) {

            for ($i = 0; $i < count($outprice[1]); $i++) {
                
                // On separe les données
                $price = explode('|', $outprice[1][$i]);

                if ( isset($preview) && ($preview == 1 || $preview == 2) ) {
                    $valueprice = 25000;                  
                } else {
                    $valueprice = wpcf7_mail_replace_tags(esc_html('['.$price[1].']'));
                }
                // Nom du tag $price[1] / Decimals : $price[2] / Decimal_separator : $price[3].' / Thousands_separator : $price[4]
                if( isset($valueprice) && $valueprice>0 ) {
                    $formatPrice = number_format($valueprice, $price[2], $price[3], $price[4]);
                    $contentPdf = str_replace('['.$outprice[1][$i].']', $formatPrice, $contentPdf);
                } else {
                    $contentPdf = str_replace('['.$outprice[1][$i].']', '', $contentPdf);
                }
            }

        }
        
        if ( isset($preview) && ($preview == 1 || $preview == 2) ) {
            $referenceOfPdf = uniqid();
        }
        // Remplace le tag reference
        $contentPdf = str_replace('[reference]', wp_kses_post($referenceOfPdf), $contentPdf);
        // Remplace le tag URL-PDF
        $contentPdf = str_replace('[url-pdf]', esc_url(str_replace($upload_basedir, $upload_baseurl, $createDirectory).'/'.$nameOfPdf.'-'.wp_kses_post($referenceOfPdf).'.pdf'), $contentPdf);

        if ( isset($preview) && ($preview == 1 || $preview == 2) ) {
            // Remplace le tag ID
            $contentPdf = str_replace('[ID]', '000'.gmdate('md'), $contentPdf);
            if (isset($meta_values['data_textarea']) && $meta_values['data_textarea']== 'true') {
                $contentPdf = str_replace('[your-name]', '<input type="text" class="wpcf7-text" size="80" name="your-name" value="Doe" />', $contentPdf);
            } else {
                $contentPdf = str_replace('[your-name]', 'Doe', $contentPdf);
            }
            if (isset($meta_values['data_textarea']) && $meta_values['data_textarea']== 'true') {
                $contentPdf = str_replace('[your-firstname]', '<input type="text" class="wpcf7-text" size="80" name="your-firstname" value="John" />', $contentPdf);
            } else {
                $contentPdf = str_replace('[your-firstname]', 'John', $contentPdf);
            }
            if (isset($meta_values['data_textarea']) && $meta_values['data_textarea']== 'true') {
                $contentPdf = str_replace('[your-email]', '<input type="text" class="wpcf7-text" size="80" name="your-email" value="johndoe@nowhere.com" />', $contentPdf);
            } else {
                $contentPdf = str_replace('[your-email]', 'John', $contentPdf);
            }
            if (isset($meta_values['data_textarea']) && $meta_values['data_textarea']== 'true') {
                $contentPdf = str_replace('[your-subject]', '<input type="text" class="wpcf7-text" name="your-subject" size="80" value="'.__("This is a subject test!", 'send-pdf-for-contact-form-7').'" />', $contentPdf);
            } else {
                $contentPdf = str_replace('[your-subject]', __("This is a subject test!", 'send-pdf-for-contact-form-7'), $contentPdf);
            }
            if (isset($meta_values['data_textarea']) && $meta_values['data_textarea']== 'true') {
                $contentPdf = str_replace('[your-message]', '<textarea cols="100%" rows="20" class="wpcf7-textarea" name="your-message">'.__("I did not understand at first for what it was intended, but it appeared. Great!", 'send-pdf-for-contact-form-7').'</textarea>', $contentPdf);
            } else {
                $contentPdf = str_replace('[your-message]', __("I did not understand at first for what it was intended, but it appeared. Great!", 'send-pdf-for-contact-form-7'), $contentPdf);
            }
        }
        // Remplace les tags date et time
        $contentPdf = str_replace('[date]', $dateField, $contentPdf);
        $contentPdf = str_replace('[time]', $timeField, $contentPdf);        

        // On gère les séparateurs avant et après les balise checkbox et radio
        $tagSeparate = '';
        if( isset($meta_values["separate"]) ) {
            if( $meta_values["separate"] == 'none' ) { $tagSeparate = ''; }
            if( $meta_values["separate"] == 'comma' ) { $tagSeparate = ', '; }
            if( $meta_values["separate"] == 'space') { $tagSeparate = ' '; }
            if( $meta_values["separate"] == 'dash') { $tagSeparate = '- '; }
            if( $meta_values["separate"] == 'star') { $tagSeparate = '<i class="fas">&#xf621</i> '; }
            if( $meta_values["separate"] == 'rightarrow') { $tagSeparate = '<i class="fas">&#xf061</i> '; }
            if( $meta_values["separate"] == 'double-right-arrow') { $tagSeparate = '<i class="fas">&#xf101</i> '; }
            if( $meta_values["separate"] == 'cornerarrow') { $tagSeparate = '<i class="fas">&#xf064</i> '; }
        }
        $tagSeparateAfter = ' ';
        if( isset($meta_values["separate_after"]) ) {
            if( $meta_values["separate_after"] == 'none' ) { $tagSeparateAfter = ''; }
            if( $meta_values["separate_after"] == 'comma' ) { $tagSeparateAfter = ', '; }
            if( $meta_values["separate_after"] == 'space') { $tagSeparateAfter = ' '; }
            if( $meta_values["separate_after"] == 'linebreak') { $tagSeparateAfter = '<br />'; }
        }

        // Si option fillable, on genere les champs et remplace les données                   
        $contact_form = WPCF7_ContactForm::get_instance(esc_html($id));           
        $contact_tag = $contact_form->scan_form_tags();

        // Si le champ est checkbox ou radio en RAW
        $contentPdfTagsRaw = cf7_sendpdf::wpcf7pdf_mailparser($contentPdf, 'raw');
        foreach ( (array) $contentPdfTagsRaw as $name_raw ) {

            $name1raw = str_replace( '_raw_', '', $name_raw );
            $found_key = cf7_sendpdf::wpcf7pdf_foundkey( $contact_tag, $name1raw );
            if ( false === $found_key || ! isset( $contact_tag[ $found_key ]['basetype'] ) ) {
                continue;
            }
            $baseTypeRaw = $contact_tag[ $found_key ]['basetype'];

            if ( isset( $baseTypeRaw ) && ( $baseTypeRaw === 'checkbox' || $baseTypeRaw === 'radio' ) ) {

                // Exemple : CEO | sales@example.com
                // on remplace _raw_TAG par l'avant PIPE soit CEO
                $rawValue = wpcf7_mail_replace_tags(esc_html('['.$name_raw.']'));                        
                $contentPdf = str_replace(esc_html('['.$name_raw.']'), esc_html($rawValue), $contentPdf);

                // on remplace TAG du raw par la valeur d'après PIPE soit sales@example.com                        
                $raw1Value = wpcf7_mail_replace_tags(esc_html('['.$name1raw.']'));
                $contentPdf = str_replace(esc_html('['.$name1raw.']'), esc_html($raw1Value), $contentPdf);
            }
        }

        // On parse le content pour extraire les types de champ
        $contentPdfTags = cf7_sendpdf::wpcf7pdf_mailparser($contentPdf);
        foreach ( (array) $contentPdfTags as $name_tags ) {

            if ( ! is_array( $name_tags ) || ! isset( $name_tags[0], $name_tags[1] ) ) {
                continue;
            }

            $name_tags[1] = str_replace( 'url-', '', $name_tags[1] );
            $name_tags[0] = str_replace( 'url-', '', $name_tags[0] );
            $found_key = cf7_sendpdf::wpcf7pdf_foundkey( $contact_tag, $name_tags[1] );
            if ( false === $found_key || ! isset( $contact_tag[ $found_key ] ) ) {
                continue;
            }

            $basetype = isset( $contact_tag[ $found_key ]['basetype'] ) ? $contact_tag[ $found_key ]['basetype'] : '';
            $tagOptions = array();
            if( isset( $contact_tag[$found_key]['options'] ) && !empty($contact_tag[$found_key]['options']) ) {
                $tagOptions = $contact_tag[$found_key]['options'];
            }

            /**
             *  Si le champ est un type EMAIL
             */
            if( isset($basetype) && $basetype==='email' ) {
                if ( isset($preview) && ($preview == 1 || $preview == 2) ) {
                    $valueTag = 'johndoe@nowhere.com'; // Valeur par défaut pour le preview
                } else {
                    $valueTag = wpcf7_mail_replace_tags(esc_html($name_tags[0]));
                }
                // On verifie si le champ est vide et si on doit l'afficher ou pas
                if( (isset($meta_values['empty_input']) && $meta_values['empty_input']=='true') && $valueTag=='' ) {
                    $contentPdf = str_replace(esc_html($name_tags[0]), '', $contentPdf);
                } else {
                    if (isset($meta_values['data_textarea']) && $meta_values['data_textarea']== 'true') {
                        $contentPdf = str_replace(esc_html($name_tags[0]), '<input type="email" size="'.self::wpcf7pdf_input_size($valueTag).'" style="max-width:100%;" name="'.$name_tags[1].'" value="'.esc_html($valueTag).'" />', $contentPdf);                        
                    } else {
                        $contentPdf = str_replace(esc_html($name_tags[0]), esc_html($valueTag), $contentPdf);
                    }
                }

            }

            /**
             *  Si le champ est un type COLOR
             */
            if( isset($basetype) && $basetype==='color' ) {

                if ( isset($preview) && ($preview == 1 || $preview == 2) ) {
                    $valueTag = '#6b240eff'; // Valeur par défaut pour le preview
                } else {
                    $valueTag = wpcf7_mail_replace_tags(esc_html($name_tags[0]));
                }
                // On verifie si le champ est vide et si on doit l'afficher ou pas
                if( (isset($meta_values['empty_input']) && $meta_values['empty_input']=='true') && $valueTag=='' ) {
                    $contentPdf = str_replace(esc_html($name_tags[0]), '', $contentPdf);
                } else {
                    if (isset($meta_values['data_textarea']) && $meta_values['data_textarea']== 'true') {
                        // Valeur insérée dans un attribut style : on n'accepte qu'une couleur hexadécimale (évite l'injection CSS, ex. url(...))
                        $colorValue = preg_match( '/^#?[0-9a-fA-F]{3,8}$/', trim( $valueTag ) ) ? trim( $valueTag ) : '';
                        $contentPdf = str_replace(esc_html($name_tags[0]), '<input type="color" name="'.$name_tags[1].'" value="'.esc_attr($colorValue).'"> <span style="width:10px;height:10px;background-color:'.esc_attr($colorValue).';">&nbsp;&nbsp;&nbsp;</span>', $contentPdf);                        
                    } else {
                        $contentPdf = str_replace(esc_html($name_tags[0]), esc_html($valueTag), $contentPdf);
                    }
                }
            }

            /**
             *  Si le champ est un type file et image
             */
            if( isset($basetype) && $basetype==='file' ) {

                if ( isset($preview) && ($preview == 1 || $preview == 2) ) {
                    preg_match_all('/<img[^>]+>/i', $contentPdf, $imgTags);
                    for ($i = 0; $i < count($imgTags[0]); $i++) {
                        // get the source string
                        preg_match('/src="([^"]+)/i', $imgTags[0][$i], $imageTag);
                        // remove opening 'src=' tag, can`t get the regex right
                        $origImageSrc = str_ireplace( 'src="', '',  $imageTag[0]);              
                        $contentPdf = str_replace( $origImageSrc, WPCF7PDF_URL.'images/temporary-image.jpg', $contentPdf);
                    }
                    $contentPdf = str_replace(esc_html($name_tags[0]), '<img src="'.WPCF7PDF_URL.'images/temporary-image.jpg" width="300" height="300" />', $contentPdf);
                } else {                    
                    $valueTag = wpcf7_mail_replace_tags($name_tags[0]);
                    $contentPdf = self::upload_file($id, $valueTag, $name_tags[0], $name_tags[1], $referenceOfPdf, $contentPdf);                    
                }

            /**
             *  Si le champ est un type textarea
             */
            } else if(isset($basetype) && $basetype==='textarea') {

                // Valeur saisie par le visiteur : échappée avant insertion dans le HTML du PDF (injection HTML / SSRF via mPDF)
                $valueTag = esc_html( wpcf7_mail_replace_tags(esc_html($name_tags[0])) );
                $emptyTextareaInput = 0;                
                if( (isset($meta_values['empty_input']) && $meta_values['empty_input']=='true') && $valueTag=='' ) {
                    $emptyTextareaInput = 1;
                }
                // Si le contenu du PDF doit rester en brut et pas en HTML
                if( isset($meta_values["linebreak"]) && $meta_values['linebreak'] == 'false' ) {
                    $valueTag = str_replace("\r\n", "<br />", $valueTag);
                } else if( $mailcontent==1 && (isset($meta_values["disable-html"]) && $meta_values['disable-html'] == 'false') ) {      
                    $valueTag = str_replace("\r\n", "<br />", $valueTag);
                } 
                if( $emptyTextareaInput == 0 ) {
                    if (isset($meta_values['data_textarea']) && $meta_values['data_textarea']== 'true') {
                        $contentPdf = str_replace(esc_html($name_tags[0]), '<textarea cols="40" rows="10" name="'.$name_tags[1].'">'.$valueTag.'</textarea>', $contentPdf);        
                    } else {                    
                        $contentPdf = str_replace(esc_html($name_tags[0]), $valueTag, $contentPdf);
                    }
                } else if( $emptyTextareaInput == 1 ) {
                    $contentPdf = str_replace(esc_html($name_tags[0]), '', $contentPdf);
                }
            
            /**
             *  Si le champ est un type select
             */
            } else if( isset($basetype) && $basetype==='select' ) {

                $valueTag = wpcf7_mail_replace_tags(esc_html($name_tags[0]));
                if( (isset($meta_values['empty_input']) && $meta_values['empty_input']=='true') && ($valueTag=='' || $valueTag=='#') ) {
                    $contentPdf = str_replace(esc_html($name_tags[0]), '', $contentPdf);
                } else {
                    $contentPdf = str_replace(esc_html($name_tags[0]), esc_html($valueTag), $contentPdf);
                }

            /**
             *  Si le champ est un type text
             *  On retire si c'est le shortocode de test et si c'est un codebarre
             */
            } else if( ( isset($basetype) && $basetype==='text' ) && ( isset($name_tags[1]) && $name_tags[1]!='0-9') && ( isset($name_tags[1]) && $name_tags[1]!='addpage' )  && (isset($name_tags[1]) && $name_tags[1]!='wpcf7pdf_test') ) {

                $valueTag = wpcf7_mail_replace_tags(esc_html($name_tags[0]));               
                if( (isset($meta_values['empty_input']) && $meta_values['empty_input']=='true') && $valueTag=='' ) {
                    $contentPdf = str_replace(esc_html($name_tags[0]), '', $contentPdf);
                } else {
                    if (isset($meta_values['data_textarea']) && $meta_values['data_textarea']== 'true') {
                        $contentPdf = str_replace(esc_html($name_tags[0]), '<input type="text" size="'.self::wpcf7pdf_input_size($valueTag).'" style="max-width:100%;" name="'.$name_tags[1].'" value="'.esc_html($valueTag).'">', $contentPdf);                        
                    } else {
                        $contentPdf = str_replace(esc_html($name_tags[0]), esc_html($valueTag), $contentPdf);
                    } 
                }

            /**
             *  Si le champ est un type checkbox
             */
            } else if( isset($basetype) && $basetype==='checkbox' ) {

                $valueTag = wpcf7_mail_replace_tags(esc_html($name_tags[0]));
                $inputCheckbox = '';
                $nb = count($contact_tag[$found_key]['values']);
                $textFreeText = '';

                // Si un free_text est renseigné, on le remplace dans le PDF
                if( in_array('free_text', $tagOptions) && ( self::wpcf7pdf_free_text($name_tags[1])!='') ) {
                    //$contentPdf = str_replace('[free_text_'.esc_html($name_tags[1].']'), esc_html(self::wpcf7pdf_free_text($name_tags[1])), $contentPdf);
                    $contentPdf = str_replace('['.esc_html($name_tags[1].']'), esc_html(self::wpcf7pdf_free_text($name_tags[1])), $contentPdf);
                }
                
                // si l'option empty_input est activé, on verifie si le tag est vide
                if( (isset($meta_values['empty_input']) && $meta_values['empty_input']=='true') ) {

                    // Affiche la liste des valeurs retournées par le formulaire
                    // $valueTag est retourné avec les valeurs et entre virgule. On dissocie cela
                    $tabValueTag = array_map('trim', explode(',', $valueTag));
                    $n = 1;
                    foreach( $tabValueTag as $sendValueTag ) {                        

                        if (isset($meta_values['data_input']) && $meta_values['data_input']== 'true') {
                            if( in_array('label_first', $tagOptions) ) {
                                $inputCheckbox .= ''.$tagSeparate.''.esc_html($sendValueTag).' <input type="checkbox" class="wpcf7-checkbox" name="text_'.esc_html($name_tags[1].$n).'" value="'.$n.'" checked="checked" /> '.$tagSeparateAfter.'';
                            } else {
                                $inputCheckbox .= ''.$tagSeparate.'<input type="checkbox" class="wpcf7-checkbox" name="text_'.esc_html($name_tags[1].$n).'" value="'.$n.'" checked="checked" /> '.esc_html($sendValueTag).''.$tagSeparateAfter.'';
                            }
                        } else {
                            $inputCheckbox .= ''.$tagSeparate.''.esc_html($sendValueTag).''.$tagSeparateAfter.'';
                        }

                        $n++;
                    }

                } else {

                    $tabValueTag = array_map('trim', explode(',', $valueTag));
                    $nb = count($contact_tag[$found_key]['values']);
                    
                    // Si on affiche les input, checkbox et radio
                    if (isset($meta_values['data_input']) && $meta_values['data_input']== 'true') {

                        $i = 0;

                        if( isset($meta_values["empty_input"]) && $meta_values["empty_input"]=='true') {
                            
                            foreach( $tabValueTag as $idCheckbox=>$valCheckbox ) {

                                if( ($nb-1) == $idCheckbox && (self::wpcf7pdf_free_text($name_tags[1])!='') ) {
                                    $textFreeText = ' '.esc_html(self::wpcf7pdf_free_text($name_tags[1]));
                                }

                                if( in_array('label_first', $tagOptions) ) {
                                    $inputCheckbox .= ''.$tagSeparate.''.esc_html($valCheckbox).''.esc_html($textFreeText).' <input type="checkbox" class="wpcf7-checkbox" name="text_'.esc_html($name_tags[1].$idCheckbox).'" value="'.$idCheckbox.'" checked="checked" /> '.$tagSeparateAfter.'';
                                } else {
                                    $inputCheckbox .= ''.$tagSeparate.'<input type="checkbox" class="wpcf7-checkbox" name="text_'.esc_html($name_tags[1].$idCheckbox).'" value="'.$idCheckbox.'" checked="checked" /> '.esc_html($valCheckbox).''.esc_html($textFreeText).''.$tagSeparateAfter.'';
                                }
                                $i++;

                            }

                        } else {

                        foreach( $contact_tag[$found_key]['values'] as $idCheckbox=>$valCheckbox ) {

                            $caseChecked = '';

                            if( in_array( sanitize_text_field($valCheckbox), $tabValueTag ) ) {
                                $caseChecked = 'checked="checked"';
                            }                          
                            
                            if( ($nb-1) == $idCheckbox && (self::wpcf7pdf_free_text($name_tags[1])!='') ) {
                                $textFreeText = ' '.esc_html(self::wpcf7pdf_free_text($name_tags[1]));
                                $caseChecked = 'checked="checked"';
                            }

                            if( in_array('label_first', $tagOptions) ) {
                                $inputCheckbox .= ''.$tagSeparate.''.esc_html($valCheckbox).''.esc_html($textFreeText).' <input type="checkbox" class="wpcf7-checkbox" name="text_'.esc_html($name_tags[1].$idCheckbox).'" value="'.$idCheckbox.'" '.$caseChecked.' /> '.$tagSeparateAfter.'';
                            } else {
                                $inputCheckbox .= ''.$tagSeparate.'<input type="checkbox" class="wpcf7-checkbox" name="text_'.esc_html($name_tags[1].$idCheckbox).'" value="'.$idCheckbox.'" '.$caseChecked.' /> '.esc_html($valCheckbox).''.esc_html($textFreeText).''.$tagSeparateAfter.'';
                            }
                            $i++;
                        }
                    }
                        

                    } else {
                        $i = 0;
                        foreach( $tabValueTag as $idCheckbox=>$valCheckbox ) {

                            if( self::wpcf7pdf_free_text($name_tags[1])!='' ) {
                                $textFreeText = ' '.esc_html(self::wpcf7pdf_free_text($name_tags[1]));
                                $inputCheckbox = ''.$tagSeparate.''.esc_html($valueTag).''.$tagSeparateAfter.'';
                            }
                            //if( sanitize_text_field($valueTag)===sanitize_text_field($valCheckbox) && (strcmp(sanitize_title($valueTag), sanitize_title($valCheckbox)) === 0 || strcmp(sanitize_title($valueTag), sanitize_title($idCheckbox)) === 1) ) {
                                $inputCheckbox .= ''.$tagSeparate.''.esc_html($valCheckbox).''.esc_html($textFreeText).''.$tagSeparateAfter.'';
                            //}
                            //error_log('valueTag ('.$nb.') : '.sanitize_text_field($valueTag).' - valCheckbox: '.sanitize_text_field($valCheckbox).' - Return : '.strcmp(sanitize_title($valueTag), sanitize_title($valCheckbox)).' - idCheckbox: '.sanitize_text_field($idCheckbox));
                            $i++;
                        }
                        
                    }
                   
                        
                }

				if ($tagSeparateAfter !== '' && substr($inputCheckbox, -strlen($tagSeparateAfter)) === $tagSeparateAfter) {
                    $inputCheckbox = substr($inputCheckbox, 0, -strlen($tagSeparateAfter));
                }

                // Affiche la liste des valeurs retournées par le formulaire
                $contentPdf = str_replace(esc_html($name_tags[0]), $inputCheckbox, $contentPdf);
             
            /**
             *  Si le champ est un type radio
             */
            } else if( isset($basetype) && $basetype==='radio' ) {

                $valueRadioTag = wpcf7_mail_replace_tags(esc_html($name_tags[0]));
                $inputRadio = '';
                $radioValues = self::wpcf7pdf_radio_values($contact_tag, $name_tags[1]);
                $nb = count($radioValues);
                $textFreeText = '';

                // Si un free_text est renseigné, on le remplace dans le PDF
                if( in_array('free_text', $tagOptions) && ( self::wpcf7pdf_free_text($name_tags[1])!='') ) {
                    $contentPdf = str_replace('[free_text_'.esc_html($name_tags[1].']'), esc_html(self::wpcf7pdf_free_text($name_tags[1])), $contentPdf);
                }
                
                // si l'option empty_input est activé, on verifie si le tag est vide
                if( (isset($meta_values['empty_input']) && $meta_values['empty_input']=='true') ) {

                    // Affiche la liste des valeurs retournées par le formulaire
                    // Un champ radio n'a qu'une valeur, qui peut contenir des virgules : on ne la découpe pas
                    $tabValueTag = array( $valueRadioTag );
                    $n = 1;
                    foreach( $tabValueTag as $sendRadioValueTag ) {                        

                        if (isset($meta_values['data_input']) && $meta_values['data_input']== 'true') {
                            if( in_array('label_first', $tagOptions) ) {
                                $inputRadio .= ''.$tagSeparate.''.esc_html($sendRadioValueTag).' <input type="radio" class="wpcf7-radio" name="text_'.esc_html($name_tags[1].$n).'" value="'.$n.'" checked="checked" /> '.$tagSeparateAfter.'';
                            } else {
                                $inputRadio .= ''.$tagSeparate.'<input type="radio" class="wpcf7-radio" name="text_'.esc_html($name_tags[1].$n).'" value="'.$n.'" checked="checked" /> '.esc_html($sendRadioValueTag).''.$tagSeparateAfter.'';
                            }
                        } else {
                            $inputRadio .= ''.$tagSeparate.''.esc_html($sendRadioValueTag).''.$tagSeparateAfter.'';
                        }

                        $n++;
                    }

                } else {

                    // Si on affiche les input : la liste de tous les choix, avec celui du visiteur coché
                    if (isset($meta_values['data_input']) && $meta_values['data_input']== 'true') {

                        // Choix avant le "|" quand le formulaire utilise des pipes (CEO|sales@example.com)
                        $rawRadioTag = wpcf7_mail_replace_tags(esc_html('[_raw_'.$name_tags[1].']'));

                        foreach( $radioValues as $idRadio=>$valRadio) {

                            $caseChecked = '';

                            if( sanitize_text_field($valRadio)===sanitize_text_field($valueRadioTag) || sanitize_text_field($valRadio)===sanitize_text_field($rawRadioTag) ) {
                                $caseChecked = 'checked="checked"';
                            }
                            if( ($nb-1) == $idRadio && (self::wpcf7pdf_free_text($name_tags[1])!='') ) {
                                $textFreeText = ' '.esc_html(self::wpcf7pdf_free_text($name_tags[1]));
                                $caseChecked = 'checked="checked"';
                            }

                            if( in_array('label_first', $tagOptions) ) {
                                $inputRadio .= ''.$tagSeparate.''.esc_html($valRadio).''.esc_html($textFreeText).' <input type="radio" class="wpcf7-radio" name="text_'.esc_html($name_tags[1].$idRadio).'" value="'.$idRadio.'" '.$caseChecked.' /> '.$tagSeparateAfter.'';
                            } else {
                                $inputRadio .= ''.$tagSeparate.'<input type="radio" class="wpcf7-radio" name="text_'.esc_html($name_tags[1].$idRadio).'" value="'.$idRadio.'" '.$caseChecked.' /> '.esc_html($valRadio).''.esc_html($textFreeText).''.$tagSeparateAfter.'';
                            }

                        }

                    // Sinon la valeur envoyée, comme dans l'e-mail (CF7 y ajoute déjà le texte libre)
                    } else if( $valueRadioTag!='' && $valueRadioTag!==$name_tags[0] ) {
                        $inputRadio = ''.$tagSeparate.''.esc_html($valueRadioTag).''.$tagSeparateAfter.'';
                    }
                }

				if ($tagSeparateAfter !== '' && substr($inputRadio, -strlen($tagSeparateAfter)) === $tagSeparateAfter) {
                    $inputRadio = substr($inputRadio, 0, -strlen($tagSeparateAfter));
                }

                $contentPdf = str_replace(esc_html($name_tags[0]), $inputRadio, $contentPdf);

            } else {
                
                $valueTag = wpcf7_mail_replace_tags(esc_html($name_tags[0]));                            
                $contentPdf = str_replace(esc_html($name_tags[0]), esc_html($valueTag), $contentPdf);
            }
        }

        // Si le contenu du PDF doit rester en brut et pas en HTML
        /*if( isset($meta_values["linebreak"]) && $meta_values['linebreak'] == 'false' ) {
            $contentPdf = str_replace("\r\n", "<br />", $contentPdf);
        } else if( $mailcontent==1 && (isset($meta_values["disable-html"]) && $meta_values['disable-html'] == 'false') ) {      
            $contentPdf = str_replace("\r\n", "<br />", $contentPdf);
        }*/

        return $contentPdf;
    }

    private static function normalize_conditional_field_value($fieldValue) {
        if (is_array($fieldValue)) {
            $fieldValue = implode("\n", $fieldValue);
        }
        $fieldValue = (string) $fieldValue;
        // On conserve les sauts de ligne (et <br>) : ils peuvent servir de séparateur
        // entre les valeurs multiples d'une case à cocher.
        $fieldValue = preg_replace('/<br\s*\/?>/i', "\n", $fieldValue);
        $stripped = trim(wp_strip_all_tags($fieldValue, false));
        return $stripped;
    }

    private static function is_field_effectively_empty($fieldValue) {
        $n = self::normalize_conditional_field_value($fieldValue);
        if ($n === '') {
            return true;
        }
        if (preg_match('/^\[[\w\*][\w\*\-\.:]*\]$/', $n)) {
            return true;
        }
        return false;
    }

    private static function conditional_normalize_compare_string($s) {
        $s = trim((string) $s);
        $s = preg_replace('/\x{00A0}/u', ' ', $s);
        $s = preg_replace('/\s+/u', ' ', $s);
        return $s;
    }

    private static function conditional_string_ci_equal($a, $b) {
        if (function_exists('mb_strtolower')) {
            return mb_strtolower($a, 'UTF-8') === mb_strtolower($b, 'UTF-8');
        }
        return strcasecmp($a, $b) === 0;
    }

    private static function conditional_equal_match($fieldNorm, $condNorm) {
        $condNorm = self::conditional_normalize_compare_string($condNorm);
        // Découpage AVANT de fusionner les espaces, sinon les sauts de ligne sont perdus
        $chunks = preg_split('/\s*(?:[,;]|\R)\s*/u', trim((string) $fieldNorm)) ?: array();
        $fieldNorm = self::conditional_normalize_compare_string($fieldNorm);
        if ($condNorm === '') {
            return $fieldNorm === '';
        }
        if (self::conditional_string_ci_equal($fieldNorm, $condNorm)) {
            return true;
        }
        foreach ($chunks as $chunk) {
            $chunk = self::conditional_normalize_compare_string($chunk);
            if ($chunk === '') {
                continue;
            }
            if (self::conditional_string_ci_equal($chunk, $condNorm)) {
                return true;
            }
            if (strpos($chunk, '|') !== false) {
                foreach (explode('|', $chunk) as $pv) {
                    $pv = trim($pv);
                    if ($pv !== '' && self::conditional_string_ci_equal($pv, $condNorm)) {
                        return true;
                    }
                }
            }
        }
        return false;
    }

    private static function conditional_field_value_candidates($fieldName, $fieldValue, $preview) {
        $candidates = array($fieldValue);
        if ($preview != 1 && $fieldName !== '' && function_exists('wpcf7_mail_replace_tags')) {
            $raw = wpcf7_mail_replace_tags('[_raw_' . $fieldName . ']');
            if ($raw !== '' && $raw !== $fieldValue) {
                $candidates[] = $raw;
            }
        }
        return $candidates;
    }

    private static function evaluate_condition($fieldValue, $operator, $conditionValue, $fieldName = '', $preview = 0) {
        $norm = self::normalize_conditional_field_value($fieldValue);
        $condNorm = is_string($conditionValue) ? trim($conditionValue) : (string) $conditionValue;
        $condNorm = self::conditional_normalize_compare_string($condNorm);

        $candidates = self::conditional_field_value_candidates($fieldName, $fieldValue, $preview);

        switch($operator) {
            case 'equal':
                $out = false;
                foreach ($candidates as $cand) {
                    if (self::conditional_equal_match(self::normalize_conditional_field_value($cand), $condNorm)) {
                        $out = true;
                        break;
                    }
                }
                break;
            case 'not_equal':
                $out = true;
                foreach ($candidates as $cand) {
                    if (self::conditional_equal_match(self::normalize_conditional_field_value($cand), $condNorm)) {
                        $out = false;
                        break;
                    }
                }
                break;
            case 'greater':       $out = (float) $norm > (float) $condNorm; break;
            case 'less':          $out = (float) $norm < (float) $condNorm; break;
            case 'greater_equal': $out = (float) $norm >= (float) $condNorm; break;
            case 'less_equal':    $out = (float) $norm <= (float) $condNorm; break;
            case 'contains':
                $out = false;
                if ($condNorm !== '') {
                    foreach ($candidates as $cand) {
                        $n = self::normalize_conditional_field_value($cand);
                        if (function_exists('mb_stripos') ? mb_stripos($n, $condNorm, 0, 'UTF-8') !== false : stripos($n, $condNorm) !== false) {
                            $out = true;
                            break;
                        }
                    }
                }
                break;
            case 'not_empty':     $out = !self::is_field_effectively_empty($fieldValue); break;
            case 'empty':         $out = self::is_field_effectively_empty($fieldValue); break;
            default:              $out = !self::is_field_effectively_empty($fieldValue); break;
        }

        return $out;
    }

    public static function conditional_tags_parser($id, $contentPdf, $preview = 0) {

        if( empty($id) || empty($contentPdf) ) {
            return $contentPdf;
        }

        $meta_conditionaltags = get_post_meta( esc_html($id), '_wp_cf7pdf_conditionalfieldsname', true );
        if( !is_array($meta_conditionaltags) ) {
            $meta_conditionaltags = array();
        }

        // Regex : [if field-name]content[else]alt content[/if]
        $pattern = '/\[if\s+([a-zA-Z0-9_-]+)\](.*?)(?:\[else\](.*?))?\[\/if\]/s';

        $callback = function($matches) use ($meta_conditionaltags, $preview) {

            $fieldName = $matches[1];
            $ifContent = $matches[2];
            $elseContent = isset($matches[3]) ? $matches[3] : '';

            // Récupérer la valeur du champ
            if( $preview == 1 ) {
                $fieldValue = 'preview-value';
            } else {
                $fieldValue = wpcf7_mail_replace_tags('[' . $fieldName . ']');
            }

            // Si une condition est définie dans l'admin pour ce champ
            if( isset($meta_conditionaltags[$fieldName]) && !empty($meta_conditionaltags[$fieldName]['operator']) ) {
                $operator = $meta_conditionaltags[$fieldName]['operator'];
                $conditionValue = isset($meta_conditionaltags[$fieldName]['value']) ? $meta_conditionaltags[$fieldName]['value'] : '';
                $result = self::evaluate_condition($fieldValue, $operator, $conditionValue, $fieldName, $preview);
            } else {
                // Par défaut : afficher le bloc si le champ a une valeur réelle (hors espaces / HTML vide)
                $result = !self::is_field_effectively_empty($fieldValue);
            }

            $returned = $result ? $ifContent : $elseContent;

            // Remplacer les tags CF7 ([hobbies], etc.) dans la branche conservée — sinon ils restent bruts ou mal traités ensuite
            if( $preview != 1 && function_exists('wpcf7_mail_replace_tags') && $returned !== '' ) {
                $returned = wpcf7_mail_replace_tags($returned);
            }

            return $returned;

        };

        // Plusieurs passes : [if] imbriqués dans la branche else/if (ex. else contenant un autre [if …])
        $maxPasses = 25;
        $pass = 0;
        while( $pass < $maxPasses && preg_match($pattern, $contentPdf) ) {
            $pass++;
            $contentPdf = preg_replace_callback($pattern, $callback, $contentPdf);
        }

        return $contentPdf;
    }


}
