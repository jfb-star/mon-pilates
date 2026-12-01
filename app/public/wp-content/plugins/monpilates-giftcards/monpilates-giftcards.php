<?php
/**
 * Plugin Name: Mon Pilates - Cartes Cadeaux
 * Plugin URI: https://monpilates.fr
 * Description: Système complet de cartes cadeaux pour Mon Pilates : vente, PDF, emails, back-office.
 * Version: 1.0.0
 * Author: Mon Pilates
 * Author URI: https://monpilates.fr
 * Text Domain: monpilates-giftcards
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 *
 * @package MonPilates_GiftCards
 */

defined( 'ABSPATH' ) || exit;

// Constantes du plugin
define( 'MPGC_VERSION', '1.0.0' );
define( 'MPGC_PLUGIN_FILE', __FILE__ );
define( 'MPGC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'MPGC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'MPGC_UPLOADS_DIR', wp_upload_dir()['basedir'] . '/monpilates-giftcards/' );
define( 'MPGC_UPLOADS_URL', wp_upload_dir()['baseurl'] . '/monpilates-giftcards/' );

// Couleurs Mon Pilates
define( 'MPGC_COLOR_OCEAN', '#7FA8B6' );
define( 'MPGC_COLOR_ROSE', '#CF317C' );
define( 'MPGC_COLOR_DARK', '#2c3e50' );

/**
 * Classe principale du plugin
 */
final class MonPilates_GiftCards {

    /**
     * Instance unique
     */
    private static $instance = null;

    /**
     * Modules du plugin
     */
    public $checkout;
    public $pdf;
    public $emails;
    public $admin;
    public $resend;

    /**
     * Obtenir l'instance unique
     */
    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructeur
     */
    private function __construct() {
        $this->check_requirements();
        $this->includes();
        $this->init_hooks();
    }

    /**
     * Vérifier les prérequis
     */
    private function check_requirements() {
        if ( ! class_exists( 'WooCommerce' ) ) {
            add_action( 'admin_notices', function() {
                echo '<div class="error"><p><strong>Mon Pilates Cartes Cadeaux</strong> nécessite WooCommerce pour fonctionner.</p></div>';
            });
            return false;
        }
        return true;
    }

    /**
     * Inclure les fichiers nécessaires
     */
    private function includes() {
        require_once MPGC_PLUGIN_DIR . 'includes/class-mp-giftcard-checkout.php';
        require_once MPGC_PLUGIN_DIR . 'includes/class-mp-giftcard-pdf.php';
        require_once MPGC_PLUGIN_DIR . 'includes/class-mp-giftcard-emails.php';
        require_once MPGC_PLUGIN_DIR . 'includes/class-mp-giftcard-admin.php';
        require_once MPGC_PLUGIN_DIR . 'includes/class-mp-giftcard-resend.php';
    }

    /**
     * Initialiser les hooks
     */
    private function init_hooks() {
        add_action( 'init', array( $this, 'init' ), 0 );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

        // Créer le dossier uploads au besoin
        register_activation_hook( MPGC_PLUGIN_FILE, array( $this, 'activate' ) );
    }

    /**
     * Initialisation
     */
    public function init() {
        // Charger les modules
        $this->checkout = new MPGC_Checkout();
        $this->pdf      = new MPGC_PDF();
        $this->emails   = new MPGC_Emails();
        $this->admin    = new MPGC_Admin();
        $this->resend   = new MPGC_Resend();

        // Shortcodes
        add_shortcode( 'mpgc_gift_cards', array( $this, 'shortcode_gift_cards' ) );
        add_shortcode( 'mpgc_resend_form', array( $this, 'shortcode_resend_form' ) );

        // Vérifier si les produits existent, sinon les créer
        // (cas où WooCommerce a été installé après l'activation du plugin)
        $this->maybe_create_products_on_init();

        // Un seul cadeau par commande : le parcours de paiement est pensé pour
        // une carte et un bénéficiaire. Choisir une carte remplace la précédente.
        add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'one_gift_card_per_cart' ), 10, 2 );
    }

    /**
     * Vide le panier avant l'ajout d'une carte cadeau (évite d'acheter sans
     * le voir une carte choisie plus tôt puis abandonnée).
     */
    public function one_gift_card_per_cart( $passed, $product_id ) {
        if ( $passed && self::is_gift_card_product( $product_id ) && WC()->cart && ! WC()->cart->is_empty() ) {
            WC()->cart->empty_cart();
        }
        return $passed;
    }

    /**
     * Créer les produits si manquants (appelé à chaque init)
     */
    private function maybe_create_products_on_init() {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return;
        }

        // Ne vérifier qu'une fois par session admin
        if ( ! is_admin() ) {
            return;
        }

        // Vérifier si les produits existent déjà
        $existing = get_posts( array(
            'post_type'      => 'product',
            'posts_per_page' => 1,
            'meta_query'     => array(
                array(
                    'key'   => '_mpgc_is_gift_card',
                    'value' => 'yes',
                ),
            ),
        ) );

        if ( empty( $existing ) ) {
            $this->maybe_create_products();
        }

        $this->maybe_upgrade_catalog();
    }

    /**
     * Migration du catalogue (une seule fois par version) :
     * v2 = type de cours sur chaque carte + cartes Pilates Machine.
     */
    public function maybe_upgrade_catalog() {
        if ( (int) get_option( 'mpgc_catalog_version', 1 ) >= 2 ) {
            return;
        }

        $gift_products = get_posts( array(
            'post_type'      => 'product',
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'meta_key'       => '_mpgc_is_gift_card',
            'meta_value'     => 'yes',
        ) );

        foreach ( $gift_products as $post ) {
            if ( '' === get_post_meta( $post->ID, '_mpgc_course_type', true ) ) {
                update_post_meta( $post->ID, '_mpgc_course_type', 'tapis' );
            }
        }

        // Noms explicites (affichés au paiement, sur la facture et dans le back-office)
        foreach ( self::catalog() as $prod_data ) {
            $existing = get_page_by_path( $prod_data['slug'], OBJECT, 'product' );
            if ( $existing && $existing->post_title !== $prod_data['name'] ) {
                wp_update_post( array( 'ID' => $existing->ID, 'post_title' => $prod_data['name'] ) );
            }
        }

        $this->maybe_create_products();

        update_option( 'mpgc_catalog_version', 2 );
    }

    /**
     * Catalogue des cartes cadeaux (source unique pour la création des produits).
     */
    public static function catalog() {
        return array(
            array(
                'name'     => 'Carte cadeau Pilates Tapis – 1 séance',
                'slug'     => 'carte-cadeau-1-seance',
                'price'    => '20',
                'sessions' => 1,
                'type'     => 'tapis',
                'desc'     => 'Une séance de Pilates Tapis en petit groupe (5 personnes max), face à la mer.',
            ),
            array(
                'name'     => 'Carte cadeau Pilates Tapis – 5 séances',
                'slug'     => 'carte-cadeau-5-seances',
                'price'    => '95',
                'sessions' => 5,
                'type'     => 'tapis',
                'desc'     => '5 séances de Pilates Tapis en petit groupe (5 personnes max).',
            ),
            array(
                'name'     => 'Carte cadeau Pilates Tapis – 10 séances',
                'slug'     => 'carte-cadeau-10-seances',
                'price'    => '180',
                'sessions' => 10,
                'type'     => 'tapis',
                'desc'     => '10 séances de Pilates Tapis en petit groupe (5 personnes max).',
            ),
            array(
                'name'     => 'Carte cadeau Pilates Machine – 1 séance',
                'slug'     => 'carte-cadeau-machine-1-seance',
                'price'    => '30',
                'sessions' => 1,
                'type'     => 'machine',
                'desc'     => 'Une séance de Pilates Machine sur Reformer en petit groupe (3 personnes max).',
            ),
            array(
                'name'     => 'Carte cadeau Pilates Machine – 5 séances',
                'slug'     => 'carte-cadeau-machine-5-seances',
                'price'    => '140',
                'sessions' => 5,
                'type'     => 'machine',
                'desc'     => '5 séances de Pilates Machine sur Reformer en petit groupe (3 personnes max).',
            ),
            array(
                'name'     => 'Carte cadeau Pilates Machine – 10 séances',
                'slug'     => 'carte-cadeau-machine-10-seances',
                'price'    => '270',
                'sessions' => 10,
                'type'     => 'machine',
                'desc'     => '10 séances de Pilates Machine sur Reformer en petit groupe (3 personnes max).',
            ),
        );
    }

    /**
     * Activation du plugin
     */
    public function activate() {
        // Créer le dossier pour les PDFs
        if ( ! file_exists( MPGC_UPLOADS_DIR ) ) {
            wp_mkdir_p( MPGC_UPLOADS_DIR );
        }

        // Fichier .htaccess pour sécuriser (toujours vérifier)
        $htaccess = MPGC_UPLOADS_DIR . '.htaccess';
        if ( ! file_exists( $htaccess ) ) {
            file_put_contents( $htaccess, "Options -Indexes\nDeny from all\n" );
        }

        // Index.php vide (toujours vérifier)
        $index = MPGC_UPLOADS_DIR . 'index.php';
        if ( ! file_exists( $index ) ) {
            file_put_contents( $index, "<?php\n// Silence is golden." );
        }

        // Créer les produits cartes cadeaux si inexistants
        $this->maybe_create_products();

        flush_rewrite_rules();
    }

    /**
     * Créer les produits WooCommerce
     */
    private function maybe_create_products() {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return;
        }

        foreach ( self::catalog() as $prod_data ) {
            // Vérifier si le produit existe déjà
            $existing = get_page_by_path( $prod_data['slug'], OBJECT, 'product' );
            if ( $existing ) {
                continue;
            }

            $product = new WC_Product_Simple();
            $product->set_name( $prod_data['name'] );
            $product->set_slug( $prod_data['slug'] );
            $product->set_regular_price( $prod_data['price'] );
            $product->set_description( $prod_data['desc'] );
            $product->set_short_description( $prod_data['desc'] );
            $product->set_catalog_visibility( 'visible' );
            $product->set_status( 'publish' );
            $product->set_virtual( true ); // Pas de livraison
            $product->set_sold_individually( false );

            $product_id = $product->save();

            // Ajouter les métadonnées
            update_post_meta( $product_id, '_mpgc_is_gift_card', 'yes' );
            update_post_meta( $product_id, '_mpgc_sessions', $prod_data['sessions'] );
            update_post_meta( $product_id, '_mpgc_course_type', $prod_data['type'] );

            // Catégorie
            $cat_id = $this->get_or_create_category();
            if ( $cat_id ) {
                wp_set_object_terms( $product_id, $cat_id, 'product_cat' );
            }
        }
    }

    /**
     * Obtenir ou créer la catégorie "Cartes Cadeaux"
     */
    private function get_or_create_category() {
        $term = get_term_by( 'slug', 'cartes-cadeaux', 'product_cat' );
        if ( $term ) {
            return $term->term_id;
        }

        $result = wp_insert_term( 'Cartes Cadeaux', 'product_cat', array(
            'slug' => 'cartes-cadeaux',
            'description' => 'Nos cartes cadeaux Pilates',
        ) );

        if ( ! is_wp_error( $result ) ) {
            return $result['term_id'];
        }

        return false;
    }

    /**
     * Assets frontend
     */
    public function enqueue_frontend_assets() {
        wp_enqueue_style(
            'mpgc-frontend',
            MPGC_PLUGIN_URL . 'assets/css/frontend.css',
            array(),
            MPGC_VERSION
        );

        wp_enqueue_script(
            'mpgc-frontend',
            MPGC_PLUGIN_URL . 'assets/js/frontend.js',
            array( 'jquery' ),
            MPGC_VERSION,
            true
        );

        wp_localize_script( 'mpgc-frontend', 'mpgc_ajax', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'mpgc_nonce' ),
        ) );
    }

    /**
     * Assets admin
     */
    public function enqueue_admin_assets( $hook ) {
        if ( 'edit.php' === $hook || 'post.php' === $hook ) {
            wp_enqueue_style(
                'mpgc-admin',
                MPGC_PLUGIN_URL . 'assets/css/admin.css',
                array(),
                MPGC_VERSION
            );
        }
    }

    /**
     * Shortcode : Afficher les cartes cadeaux
     */
    public function shortcode_gift_cards( $atts ) {
        ob_start();
        include MPGC_PLUGIN_DIR . 'templates/gift-cards-display.php';
        return ob_get_clean();
    }

    /**
     * Shortcode : Formulaire de renvoi
     */
    public function shortcode_resend_form( $atts ) {
        ob_start();
        include MPGC_PLUGIN_DIR . 'templates/resend-form.php';
        return ob_get_clean();
    }

    /**
     * Vérifier si un produit est une carte cadeau
     */
    public static function is_gift_card_product( $product_id ) {
        return 'yes' === get_post_meta( $product_id, '_mpgc_is_gift_card', true );
    }

    /**
     * Vérifier si une commande contient des cartes cadeaux
     */
    public static function order_has_gift_cards( $order ) {
        if ( ! $order ) {
            return false;
        }

        foreach ( $order->get_items() as $item ) {
            if ( self::is_gift_card_product( $item->get_product_id() ) ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Obtenir le nombre de séances d'une carte cadeau
     */
    public static function get_product_sessions( $product_id ) {
        return (int) get_post_meta( $product_id, '_mpgc_sessions', true );
    }

    /**
     * Types de cours qu'une carte cadeau peut couvrir.
     */
    public static function course_types() {
        return array(
            'tapis'   => array(
                'label'    => 'Pilates Tapis',
                'kicker'   => 'Cours collectif au sol',
                'summary'  => 'Au sol, sur tapis, avec petit matériel (ballon, élastique, cercle). La base de la méthode : posture, respiration, renforcement en profondeur.',
                'short'    => 'cours collectif au sol, 5 personnes max',
                'chips'    => array( '5 personnes max', 'Tapis et petit matériel', 'Tous niveaux, débutants bienvenus' ),
                'page'     => '/seances-petit-groupe/',
                'validity' => array( 1 => 3, 5 => 4, 10 => 6 ),
            ),
            'machine' => array(
                'label'    => 'Pilates Machine',
                'kicker'   => 'Cours collectif sur Reformer',
                'summary'  => 'Sur Reformer, la machine emblématique du Pilates : ressorts et chariot guident le mouvement et ajoutent de la résistance. Un Reformer par personne.',
                'short'    => 'cours collectif sur Reformer, 3 personnes max',
                'chips'    => array( '3 personnes max', 'Un Reformer chacun', 'Débutants bienvenus' ),
                'page'     => '/seances-pilates-machine/',
                'validity' => array( 1 => 3, 5 => 5, 10 => 10 ),
            ),
        );
    }

    /**
     * Type de cours d'un produit carte cadeau (les anciennes cartes sont des cartes Tapis).
     */
    public static function get_product_course_type( $product_id ) {
        $type = get_post_meta( $product_id, '_mpgc_course_type', true );
        return isset( self::course_types()[ $type ] ) ? $type : 'tapis';
    }

    /**
     * Validité en mois à partir de la première séance.
     */
    public static function get_validity_months( $type, $sessions ) {
        $types = self::course_types();
        $map   = isset( $types[ $type ] ) ? $types[ $type ]['validity'] : $types['tapis']['validity'];
        return isset( $map[ $sessions ] ) ? (int) $map[ $sessions ] : 6;
    }

    /**
     * Cartes contenues dans une commande, regroupées par type de cours.
     *
     * @return array[] Chaque ligne : type, label, short, sessions, validity (mois).
     */
    public static function get_order_cards( $order ) {
        $cards = array();
        if ( ! $order ) {
            return $cards;
        }
        $types = self::course_types();
        foreach ( $order->get_items() as $item ) {
            $pid = $item->get_product_id();
            if ( ! self::is_gift_card_product( $pid ) ) {
                continue;
            }
            $type     = $item->get_meta( '_mpgc_course_type' );
            if ( ! isset( $types[ $type ] ) ) {
                $type = self::get_product_course_type( $pid );
            }
            $sessions = self::get_product_sessions( $pid );
            for ( $i = 0; $i < max( 1, (int) $item->get_quantity() ); $i++ ) {
                $cards[] = array(
                    'type'     => $type,
                    'label'    => $types[ $type ]['label'],
                    'short'    => $types[ $type ]['short'],
                    'sessions' => $sessions,
                    'validity' => self::get_validity_months( $type, $sessions ),
                );
            }
        }
        return $cards;
    }

    /**
     * « 5 séances de Pilates Machine » (plusieurs cartes reliées par « + »).
     */
    public static function get_order_cards_text( $order ) {
        $parts = array();
        foreach ( self::get_order_cards( $order ) as $card ) {
            $parts[] = self::sessions_text( $card['sessions'] ) . ' de ' . $card['label'];
        }
        if ( $parts ) {
            return implode( ' + ', $parts );
        }
        $total = (int) $order->get_meta( '_mpgc_total_sessions' );
        return self::sessions_text( $total ) . ' de Pilates';
    }

    /**
     * Mode d'emploi du bénéficiaire (carte PDF, e-mail, page cartes cadeaux).
     * Les séances offertes sont ajoutées à la main par le studio sur le compte
     * Bsport du bénéficiaire : la carte ne s'utilise pas seule sur Bsport.
     *
     * @param string $reference « #1234 » ou '' (texte générique).
     * @param string $course    « Pilates Machine » ou '' (texte générique).
     * @return array[] Liste de [ titre, texte ].
     */
    public static function beneficiary_steps( $reference = '', $course = '' ) {
        $ref = $reference ? 'la référence ' . $reference : 'la référence de la carte';
        return array(
            array(
                'Contactez le studio',
                'Au 06 99 18 32 16 ou à contact@mon-pilates.bzh, en donnant ' . $ref . ' et votre adresse e-mail.',
            ),
            array(
                'Vos séances sont ajoutées',
                'Sur votre compte de réservation en ligne (Bsport). Pas encore de compte ? Le studio le crée pour vous.',
            ),
            array(
                'Réservez vos cours',
                'Sur mon-pilates.bzh/planning, connecté·e avec cette adresse e-mail : choisissez un cours'
                    . ( $course ? ' ' . $course : '' ) . ', il est déjà payé.',
            ),
        );
    }

    /**
     * « 1 séance » / « 5 séances ».
     */
    public static function sessions_text( $n ) {
        $n = (int) $n;
        return $n . ( $n > 1 ? ' séances' : ' séance' );
    }
}

/**
 * Fonction globale pour accéder au plugin
 */
function MPGC() {
    return MonPilates_GiftCards::instance();
}

// Démarrer le plugin après le chargement des plugins
add_action( 'plugins_loaded', 'MPGC', 10 );
