<?php
/**
 * Template: Affichage des cartes cadeaux, regroupées par type de cours
 *
 * Shortcode: [mpgc_gift_cards]
 *
 * @package MonPilates_GiftCards
 */

defined( 'ABSPATH' ) || exit;

$products = get_posts( array(
    'post_type'      => 'product',
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'meta_query'     => array(
        array(
            'key'   => '_mpgc_is_gift_card',
            'value' => 'yes',
        ),
    ),
    'orderby'        => 'meta_value_num',
    'meta_key'       => '_mpgc_sessions',
    'order'          => 'ASC',
) );

if ( empty( $products ) ) {
    echo '<p>Aucune carte cadeau disponible pour le moment.</p>';
    return;
}

$course_types = MonPilates_GiftCards::course_types();

// Textes de chaque carte, par type de cours puis nombre de séances
$cards_config = array(
    'tapis'   => array(
        1  => array(
            'label'       => 'Pour essayer',
            'tagline'     => 'Pour éveiller la curiosité',
            'description' => 'Idéale pour quelqu\'un qui n\'a jamais essayé le Pilates, ou qui hésite à se lancer. Un premier cours en douceur, sans engagement.',
        ),
        5  => array(
            'label'       => 'Le plus offert',
            'tagline'     => 'Pour prendre une vraie pause',
            'description' => 'Cinq cours, c\'est le temps de sentir les premiers changements : moins de tensions, plus de fluidité. Un cadeau qui accompagne sur plusieurs semaines.',
            'badge'       => 'Coup de cœur',
        ),
        10 => array(
            'label'       => 'Pour durer',
            'tagline'     => 'Pour ancrer une nouvelle habitude',
            'description' => 'Pour quelqu\'un qui veut prendre soin de son corps sur la durée. Dix cours pour installer une pratique régulière et en récolter les bienfaits.',
        ),
    ),
    'machine' => array(
        1  => array(
            'label'       => 'Pour essayer',
            'tagline'     => 'Pour découvrir le Reformer',
            'description' => 'Un premier cours sur machine, pour sentir comment le Reformer soutient le mouvement tout en faisant travailler en profondeur. Aucune expérience nécessaire.',
        ),
        5  => array(
            'label'       => 'Pour progresser',
            'tagline'     => 'Pour prendre ses marques sur machine',
            'description' => 'Cinq cours pour être à l\'aise sur le Reformer et ressentir le travail ciblé qu\'il permet : gainage, mobilité, posture.',
            'badge'       => 'Nouveau',
        ),
        10 => array(
            'label'       => 'Pour durer',
            'tagline'     => 'Pour une pratique régulière sur Reformer',
            'description' => 'Pour quelqu\'un qui pratique déjà ou qui veut s\'y mettre sérieusement. Dix cours pour une vraie progression sur machine.',
        ),
    ),
);

// Regrouper les produits par type de cours
$groups = array();
foreach ( $products as $post ) {
    $product  = wc_get_product( $post->ID );
    $type     = MonPilates_GiftCards::get_product_course_type( $post->ID );
    $sessions = MonPilates_GiftCards::get_product_sessions( $post->ID );

    if ( ! $product || ! isset( $cards_config[ $type ][ $sessions ] ) ) {
        continue;
    }

    $config = $cards_config[ $type ][ $sessions ];
    $price  = (float) $product->get_price();

    $groups[ $type ][] = array(
        'sessions'    => $sessions,
        'price'       => $price,
        'per_session' => $sessions > 1 ? $price / $sessions : 0,
        // Ajout au panier puis wizard de paiement
        'url'         => add_query_arg( 'add-to-cart', $product->get_id(), wc_get_checkout_url() ),
        'label'       => $config['label'],
        'tagline'     => $config['tagline'],
        'description' => $config['description'],
        'badge'       => isset( $config['badge'] ) ? $config['badge'] : '',
        'validity'    => MonPilates_GiftCards::get_validity_months( $type, $sessions ),
    );
}

$format_price = function ( $amount ) {
    return number_format( $amount, floor( $amount ) == $amount ? 0 : 2, ',', ' ' );
};
?>

<?php if ( count( $groups ) > 1 ) : ?>
<nav class="mp-gift-types-nav" aria-label="Type de cours">
    <?php foreach ( $groups as $type => $cards ) : ?>
    <a href="#carte-<?php echo esc_attr( $type ); ?>" class="mp-gift-types-nav__link">
        <strong><?php echo esc_html( $course_types[ $type ]['label'] ); ?></strong>
        <span><?php echo esc_html( $course_types[ $type ]['kicker'] ); ?></span>
    </a>
    <?php endforeach; ?>
</nav>
<?php endif; ?>

<?php foreach ( $groups as $type => $cards ) :
    $course = $course_types[ $type ];
?>
<div class="mp-gift-group mp-gift-group--<?php echo esc_attr( $type ); ?>" id="carte-<?php echo esc_attr( $type ); ?>">

    <div class="mp-gift-group__header">
        <span class="mp-gift-group__kicker"><?php echo esc_html( $course['kicker'] ); ?></span>
        <h3 class="mp-gift-group__title">Cartes cadeaux <?php echo esc_html( $course['label'] ); ?></h3>
        <p class="mp-gift-group__summary"><?php echo esc_html( $course['summary'] ); ?></p>
        <ul class="mp-gift-group__chips">
            <?php foreach ( $course['chips'] as $chip ) : ?>
            <li><?php echo esc_html( $chip ); ?></li>
            <?php endforeach; ?>
        </ul>
        <a class="mp-gift-group__more" href="<?php echo esc_url( home_url( $course['page'] ) ); ?>">
            Comment se passe un cours de <?php echo esc_html( $course['label'] ); ?>&nbsp;?
        </a>
    </div>

    <div class="mp-gift-cards__grid">
        <?php foreach ( $cards as $card ) : ?>
        <div class="mp-gift-card <?php echo $card['badge'] ? 'mp-gift-card--featured' : ''; ?>">
            <?php if ( $card['badge'] ) : ?>
            <div class="mp-gift-card__badge"><?php echo esc_html( $card['badge'] ); ?></div>
            <?php endif; ?>

            <div class="mp-gift-card__header">
                <span class="mp-gift-card__label"><?php echo esc_html( $card['label'] ); ?></span>
                <h4 class="mp-gift-card__name">
                    <?php echo esc_html( MonPilates_GiftCards::sessions_text( $card['sessions'] ) ); ?>
                    <span class="mp-gift-card__course"><?php echo esc_html( $course['label'] ); ?></span>
                </h4>
                <p class="mp-gift-card__tagline"><?php echo esc_html( $card['tagline'] ); ?></p>
            </div>

            <div class="mp-gift-card__body">
                <p class="mp-gift-card__description"><?php echo esc_html( $card['description'] ); ?></p>
            </div>

            <div class="mp-gift-card__footer">
                <div class="mp-gift-card__price">
                    <span class="mp-gift-card__amount"><?php echo esc_html( $format_price( $card['price'] ) ); ?></span>
                    <span class="mp-gift-card__currency">€</span>
                    <?php if ( $card['per_session'] ) : ?>
                    <span class="mp-gift-card__unit">soit <?php echo esc_html( $format_price( $card['per_session'] ) ); ?>&nbsp;€ la séance</span>
                    <?php endif; ?>
                </div>
                <a href="<?php echo esc_url( $card['url'] ); ?>" class="mp-gift-card__cta" rel="nofollow">
                    Offrir cette carte
                </a>
                <span class="mp-gift-card__validity">
                    Valable <?php echo (int) $card['validity']; ?>&nbsp;mois à partir de la première séance
                </span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endforeach; ?>
