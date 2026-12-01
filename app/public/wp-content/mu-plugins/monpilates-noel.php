<?php
/**
 * Plugin Name: Mon Pilates — Décor de Noël
 * Description: Habillage festif du site pendant les fêtes : guirlande lumineuse sous l'en-tête, bonnet sur le logo, neige sur les visuels d'accueil, bouton « Offrir une carte cadeau » dans le hero et cartes cadeaux mises en avant. S'active et se retire tout seul aux dates prévues, et peut être coupé depuis Réglages → Général. La période est évaluée dans le navigateur pour rester juste malgré le cache de pages (WP Fastest Cache).
 * Author: JFB
 * Version: 1.0.0
 *
 * Le bandeau du haut (« Noël approche : offrez du Pilates… ») n'est pas ici : c'est
 * le mu-plugin monpilates-bandeau-info, réglé en variante « noel » ; ce fichier ne
 * fait que l'habiller (.mp-notice--noel).
 *
 * Les éléments du hero passent par des points d'accroche du thème
 * (monpilates_hero_avant_slogan, monpilates_hero_boutons,
 * monpilates_cartes_cadeaux_avant_titre) : ils sont dans le HTML dès le départ,
 * masqués tant que le script d'amorçage n'a pas posé data-mp-noel="on" sur <html>,
 * ce qui évite tout saut de mise en page.
 */
defined( 'ABSPATH' ) || exit;

/** Nom de l'option qui porte l'interrupteur manuel. */
const MONPILATES_NOEL_OPTION = 'monpilates_noel_actif';

/**
 * Période et liens — le seul endroit à modifier d'une année sur l'autre.
 * Dates en heure de Paris.
 */
function monpilates_noel_config(): array {
	return array(
		'debut'          => '2026-12-01 00:00:00',
		'fin'            => '2027-01-07 00:00:00',
		'cartes_cadeaux' => '/offrez-du-bien-etre-avec-nos-cartes-cadeaux-pilates-a-larmor-plage-pres-de-lorient/',
	);
}

/** Date de la config → millisecondes epoch, comparables à `Date.now()`. */
function monpilates_noel_horodatage( string $date ): int {
	$paris = new DateTimeImmutable( $date, new DateTimeZone( 'Europe/Paris' ) );

	return $paris->getTimestamp() * 1000;
}

/**
 * Faut-il envoyer le décor dans la page ? Seulement ce qui ne peut pas mentir
 * dans une page en cache : l'interrupteur, et le fait que la période ne soit pas
 * déjà passée. Le créneau exact est vérifié côté navigateur.
 */
function monpilates_noel_a_envoyer(): bool {
	if ( is_admin() || is_feed() || wp_doing_ajax() ) {
		return false;
	}

	if ( ! get_option( MONPILATES_NOEL_OPTION, '1' ) ) {
		return false;
	}

	return time() * 1000 < monpilates_noel_horodatage( monpilates_noel_config()['fin'] );
}

/** SVG → valeur CSS url(), pour les décors en arrière-plan. */
function monpilates_noel_svg_url( string $svg ): string {
	return 'url("data:image/svg+xml,' . rawurlencode( $svg ) . '")';
}

/**
 * Guirlande : un motif de 120 × 28 px répété en largeur. Le fil fait deux
 * festons, une ampoule au creux de chacun et une à chaque remontée.
 *
 * @param string $calque 'ampoules' (fil + ampoules), 'halo-a' ou 'halo-b'
 *                       (halos lumineux d'une ampoule sur deux, qui clignotent
 *                       en alternance).
 */
function monpilates_noel_guirlande_svg( string $calque ): string {
	$ampoules = array(
		array( 15, '#ff4d5e' ),
		array( 45, '#ffd166' ),
		array( 75, '#3ddc97' ),
		array( 105, '#ff6fb5' ),
	);

	$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="120" height="28" viewBox="0 0 120 28">';

	if ( 'ampoules' === $calque ) {
		$svg .= '<path d="M0 3Q30 15 60 3Q90 15 120 3" fill="none" stroke="#2f3b33" stroke-width="1.4"/>';
		foreach ( $ampoules as $a ) {
			list( $x, $couleur ) = $a;
			$svg .= sprintf( '<rect x="%d" y="7.5" width="4" height="4" rx="1" fill="#2f3b33"/>', $x - 2 );
			$svg .= sprintf( '<ellipse cx="%d" cy="16" rx="3.6" ry="5" fill="%s"/>', $x, $couleur );
			$svg .= sprintf( '<ellipse cx="%.1f" cy="14" rx="1" ry="1.8" fill="#fff" fill-opacity=".55"/>', $x - 1.2 );
		}
	} else {
		$garder = 'halo-a' === $calque ? array( 0, 2 ) : array( 1, 3 );
		$defs   = '';
		$cercles = '';
		foreach ( $garder as $i ) {
			list( $x, $couleur ) = $ampoules[ $i ];
			$defs    .= sprintf( '<radialGradient id="g%1$d"><stop offset="0" stop-color="%2$s" stop-opacity=".85"/><stop offset="1" stop-color="%2$s" stop-opacity="0"/></radialGradient>', $i, $couleur );
			$cercles .= sprintf( '<circle cx="%d" cy="16" r="11" fill="url(#g%d)"/>', $x, $i );
		}
		$svg .= '<defs>' . $defs . '</defs>' . $cercles;
	}

	return $svg . '</svg>';
}

/** Bonnet posé sur le logo de l'en-tête. */
function monpilates_noel_bonnet_svg(): string {
	return '<svg xmlns="http://www.w3.org/2000/svg" width="40" height="32" viewBox="0 0 40 32">'
		. '<path d="M5 25Q12 7 27 4Q35 3 36 11Q31 9 28 13Q30 19 31 25Z" fill="#d62839"/>'
		. '<path d="M14 13Q20 7 27 5" fill="none" stroke="#fff" stroke-opacity=".25" stroke-width="2" stroke-linecap="round"/>'
		// Liseré gris clair : la fourrure reste visible sur l'en-tête blanc.
		. '<rect x="2" y="22" width="32" height="7" rx="3.5" fill="#fff" stroke="#d9dde3" stroke-width="1"/>'
		. '<circle cx="36" cy="12" r="3.6" fill="#fff" stroke="#d9dde3" stroke-width="1"/>'
		. '</svg>';
}

/** Pictogramme cadeau (trait), même dessin que celui de la page cartes cadeaux. */
function monpilates_noel_cadeau_svg( string $couleur = 'currentColor' ): string {
	return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="' . $couleur . '" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'
		. '<path d="M20 12v10H4V12"/><path d="M2 7h20v5H2z"/><path d="M12 22V7"/>'
		. '<path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"/><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/>'
		. '</svg>';
}

/**
 * Styles + script d'amorçage, en fin de <head> (après le thème et après le
 * bandeau, priorité 100) pour gagner les égalités de spécificité.
 */
function monpilates_noel_head(): void {
	if ( ! monpilates_noel_a_envoyer() ) {
		return;
	}

	$config = monpilates_noel_config();
	$on     = 'html[data-mp-noel="on"]';
	?>
<style id="mp-noel-css">
/* Tant que la période n'est pas validée côté navigateur, rien de festif ne s'affiche. */
html:not([data-mp-noel="on"]) .mp-noel-only{display:none!important}

/* ---- Bandeau du haut (monpilates-bandeau-info, variante « noel ») ---- */
.mp-notice--noel{background:linear-gradient(90deg,#7a0f1e 0%,#a4161a 50%,#7a0f1e 100%)}
.mp-notice--noel .mp-notice__titre::before{content:"";display:inline-block;width:17px;height:17px;margin:-3px 8px 0 0;vertical-align:middle;
	background:<?php echo monpilates_noel_svg_url( monpilates_noel_cadeau_svg( '#ffd166' ) ); ?> center/contain no-repeat}
.mp-notice--noel .mp-notice__detail{color:#ffe1a8}
.mp-notice--noel .mp-notice__lien{background:linear-gradient(135deg,#ffe08a,#f2b632);color:#4a1208}

/* ---- Guirlande lumineuse sous l'en-tête ---- */
.mp-noel-guirlande{position:absolute;left:0;right:0;top:100%;height:28px;margin-top:-4px;pointer-events:none;z-index:1;
	background:<?php echo monpilates_noel_svg_url( monpilates_noel_guirlande_svg( 'ampoules' ) ); ?> repeat-x 0 0/120px 28px}
.mp-noel-guirlande::before,.mp-noel-guirlande::after{content:"";position:absolute;inset:0;background-repeat:repeat-x;background-size:120px 28px;
	animation:mp-noel-scintille 2.6s ease-in-out infinite}
.mp-noel-guirlande::before{background-image:<?php echo monpilates_noel_svg_url( monpilates_noel_guirlande_svg( 'halo-a' ) ); ?>}
.mp-noel-guirlande::after{background-image:<?php echo monpilates_noel_svg_url( monpilates_noel_guirlande_svg( 'halo-b' ) ); ?>;animation-delay:-1.3s}
@keyframes mp-noel-scintille{0%,100%{opacity:1}50%{opacity:.15}}
/* Menu mobile ouvert : la guirlande passerait par-dessus. */
html:has(.mp-mobile-menu[aria-hidden="false"]) .mp-noel-guirlande{display:none}

/* ---- Bonnet sur le logo de l'en-tête ---- */
/* En % du logo (la boîte .mp-logo épouse l'image) : le bonnet suit le logo quand
   l'en-tête rétrécit au défilement et sur mobile. */
<?php echo $on; ?> .mp-header .mp-logo::after{content:"";position:absolute;top:-15%;left:21%;width:30%;height:40%;pointer-events:none;z-index:2;
	transform:rotate(-14deg);background:<?php echo monpilates_noel_svg_url( monpilates_noel_bonnet_svg() ); ?> center/contain no-repeat}

/* ---- Bouton « Cartes cadeaux » de l'en-tête et du menu mobile ---- */
<?php echo $on; ?> .mp-header .mp-cta-secondary{gap:7px;white-space:nowrap;flex-shrink:0;color:#fff!important;border-color:#ffd166!important;
	background:linear-gradient(135deg,#d62839,#a4161a)!important;box-shadow:0 3px 12px rgba(164,22,26,.35)}
<?php echo $on; ?> .mp-header .mp-cta-secondary:hover{color:#fff!important;border-color:#ffe08a!important;background:linear-gradient(135deg,#e23a4a,#b81d2e)!important}
<?php echo $on; ?> .mp-header .mp-cta-secondary::before,
<?php echo $on; ?> .mp-mobile-menu__cta-secondary::before{content:"";width:15px;height:15px;flex-shrink:0;
	background:<?php echo monpilates_noel_svg_url( monpilates_noel_cadeau_svg( '#ffd166' ) ); ?> center/contain no-repeat}
<?php echo $on; ?> .mp-mobile-menu__cta-secondary{gap:8px;color:#fff;border-color:#ffd166;background:linear-gradient(135deg,#d62839,#a4161a)}
<?php echo $on; ?> .mp-mobile-menu__cta-secondary:hover{color:#fff;border-color:#ffe08a}

/* ---- Hero : ruban et bouton cadeau ---- */
.mp-noel-ruban{display:flex;align-items:center;justify-content:center;gap:10px;width:max-content;max-width:min(100%,calc(100vw - 40px));box-sizing:border-box;margin:0 auto 18px;padding:7px 18px;
	border:1px solid rgba(255,209,102,.7);border-radius:50px;background:rgba(40,8,12,.45);
	-webkit-backdrop-filter:blur(4px);backdrop-filter:blur(4px);
	color:#ffe08a;font-family:'Inter',-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;
	font-size:13px;font-weight:600;letter-spacing:.14em;line-height:1.3;text-transform:uppercase;text-align:center}
.mp-noel-ruban__etoile{color:#ffd166;font-size:11px;letter-spacing:0}
/* Si le texte doit passer sur deux lignes, il se coupe entre ces blocs, jamais dedans. */
.mp-noel-ruban__bloc{white-space:nowrap}
.mp-noel-ruban--clair{background:#fff;color:#a4161a;border-color:#f2b632;box-shadow:0 4px 18px rgba(164,22,26,.12);-webkit-backdrop-filter:none;backdrop-filter:none}
.mp-noel-ruban--clair .mp-noel-ruban__etoile{color:#d9931c}

.hero-btn.hero-btn-noel{color:#3a2604!important;border:0!important;
	background:linear-gradient(135deg,#ffe08a 0%,#f2b632 55%,#d9931c 100%)!important;
	box-shadow:0 6px 22px rgba(242,182,50,.45)!important}
.hero-btn.hero-btn-noel:hover{color:#3a2604!important;transform:translateY(-2px);box-shadow:0 10px 28px rgba(242,182,50,.6)!important;filter:brightness(1.05)}
.hero-btn.hero-btn-noel:focus-visible{outline:2px solid #fff;outline-offset:3px}

/* ---- Neige (canvas posé par le script de pied de page) ---- */
.mp-noel-neige{position:absolute;inset:0;width:100%;height:100%;pointer-events:none}
.monpilates-hero .mp-noel-neige{z-index:2}
.mp-gift-hero .mp-noel-neige{z-index:0}

@media (max-width:640px){
	.mp-noel-ruban{font-size:11px;letter-spacing:.1em;padding:6px 14px;margin-bottom:14px}
}
@media (prefers-reduced-motion:reduce){
	.mp-noel-guirlande::before,.mp-noel-guirlande::after{animation:none}
	.hero-btn.hero-btn-noel:hover{transform:none}
}
</style>
<?php
	printf(
		'<script id="mp-noel-gate">(function(){try{var n=Date.now();if(n>=%1$d&&n<%2$d)document.documentElement.setAttribute("data-mp-noel","on")}catch(e){}})();</script>' . "\n",
		monpilates_noel_horodatage( $config['debut'] ),
		monpilates_noel_horodatage( $config['fin'] )
	);
}
add_action( 'wp_head', 'monpilates_noel_head', 101 );

/** Ruban au-dessus du slogan de l'accueil. */
function monpilates_noel_hero_ruban(): void {
	if ( ! monpilates_noel_a_envoyer() ) {
		return;
	}
	?>
	<p class="mp-noel-only mp-noel-ruban"><span class="mp-noel-ruban__etoile" aria-hidden="true">✦</span>Joyeuses fêtes depuis Larmor-Plage<span class="mp-noel-ruban__etoile" aria-hidden="true">✦</span></p>
	<?php
}
add_action( 'monpilates_hero_avant_slogan', 'monpilates_noel_hero_ruban' );

/** Bouton « Offrir une carte cadeau », entre « Réserver » et « Une question ? ». */
function monpilates_noel_hero_bouton(): void {
	if ( ! monpilates_noel_a_envoyer() ) {
		return;
	}
	?>
	<a href="<?php echo esc_url( monpilates_noel_config()['cartes_cadeaux'] ); ?>" class="hero-btn hero-btn-noel mp-noel-only">
		<?php
		// Même balise que les icônes des autres boutons du hero, pour hériter de leur taille.
		echo str_replace( '<svg ', '<svg class="hero-btn-icon-svg" aria-hidden="true" ', monpilates_noel_cadeau_svg() ); // phpcs:ignore WordPress.Security.EscapeOutput -- SVG statique.
		?>
		Offrir une carte cadeau
	</a>
	<?php
}
add_action( 'monpilates_hero_boutons', 'monpilates_noel_hero_bouton' );

/** Ruban au-dessus du titre de la page cartes cadeaux. */
function monpilates_noel_cartes_ruban(): void {
	if ( ! monpilates_noel_a_envoyer() ) {
		return;
	}
	?>
	<p class="mp-noel-only mp-noel-ruban mp-noel-ruban--clair"><span class="mp-noel-ruban__etoile" aria-hidden="true">✦</span><span><span class="mp-noel-ruban__bloc">Spécial Noël ·</span> <span class="mp-noel-ruban__bloc">envoi immédiat par e-mail</span></span><span class="mp-noel-ruban__etoile" aria-hidden="true">✦</span></p>
	<?php
}
add_action( 'monpilates_cartes_cadeaux_avant_titre', 'monpilates_noel_cartes_ruban' );

/**
 * Guirlande (ajoutée dans l'en-tête fixe, donc sans effet sur la mise en page)
 * et neige sur les heros. La neige ne tourne que si le hero est visible et
 * l'onglet actif, et jamais quand l'appareil demande moins d'animations ou en
 * mode économie de données.
 */
function monpilates_noel_footer(): void {
	if ( ! monpilates_noel_a_envoyer() ) {
		return;
	}
	?>
<script id="mp-noel-js">
(function(){
	var root = document.documentElement;
	if (root.getAttribute('data-mp-noel') !== 'on') return;

	var header = document.querySelector('.mp-header');
	if (header && !header.querySelector('.mp-noel-guirlande')) {
		var g = document.createElement('div');
		g.className = 'mp-noel-guirlande';
		g.setAttribute('aria-hidden', 'true');
		header.appendChild(g);
	}

	if (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) return;
	if (navigator.connection && navigator.connection.saveData) return;

	var zones = document.querySelectorAll('.monpilates-hero, .mp-gift-hero');
	for (var z = 0; z < zones.length; z++) neige(zones[z]);

	function neige(zone) {
		var c = document.createElement('canvas');
		c.className = 'mp-noel-neige';
		c.setAttribute('aria-hidden', 'true');
		zone.appendChild(c);
		var ctx = c.getContext('2d');
		if (!ctx) return;

		// Fond clair sur la page cartes cadeaux : flocons bleutés pour rester visibles.
		var teinte = zone.classList.contains('mp-gift-hero') ? '170,196,220' : '255,255,255';
		var w = 0, h = 0, flocons = [], visible = true, raf = 0, dernier = 0;

		function nouveau(partout) {
			return {
				x: Math.random() * w,
				y: partout ? Math.random() * h : -6,
				r: Math.random() * 2.2 + 0.8,
				d: Math.random() * 6.28,
				o: Math.random() * 0.45 + 0.45
			};
		}
		function taille() {
			var dpr = Math.min(window.devicePixelRatio || 1, 2);
			w = zone.clientWidth; h = zone.clientHeight;
			c.width = Math.round(w * dpr); c.height = Math.round(h * dpr);
			ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
			var n = Math.round(Math.min(90, Math.max(30, w * h / 14000)));
			while (flocons.length < n) flocons.push(nouveau(true));
			flocons.length = n;
		}
		function image(t) {
			raf = 0;
			var dt = dernier ? Math.min((t - dernier) / 16.7, 3) : 1;
			dernier = t;
			ctx.clearRect(0, 0, w, h);
			for (var i = 0; i < flocons.length; i++) {
				var f = flocons[i];
				f.d += 0.012 * dt;
				f.y += (0.35 + f.r * 0.32) * dt;
				f.x += Math.sin(f.d) * 0.4 * dt;
				if (f.y > h + 6) { flocons[i] = f = nouveau(false); }
				if (f.x < -6) f.x = w + 6; else if (f.x > w + 6) f.x = -6;
				ctx.beginPath();
				ctx.fillStyle = 'rgba(' + teinte + ',' + f.o + ')';
				ctx.arc(f.x, f.y, f.r, 0, 6.2832);
				ctx.fill();
			}
			lancer();
		}
		function lancer() {
			if (!raf && visible && !document.hidden) raf = requestAnimationFrame(image);
		}
		function arreter() {
			if (raf) { cancelAnimationFrame(raf); raf = 0; }
			dernier = 0;
		}

		taille();
		if (window.ResizeObserver) new ResizeObserver(taille).observe(zone);
		else window.addEventListener('resize', taille);
		if (window.IntersectionObserver) {
			new IntersectionObserver(function (e) {
				visible = e[0].isIntersecting;
				if (visible) lancer(); else arreter();
			}).observe(zone);
		}
		document.addEventListener('visibilitychange', function () {
			if (document.hidden) arreter(); else lancer();
		});
		lancer();
	}
})();
</script>
	<?php
}
add_action( 'wp_footer', 'monpilates_noel_footer', 30 );

/** Interrupteur dans Réglages → Général, pour couper le décor sans déploiement. */
function monpilates_noel_reglages(): void {
	register_setting(
		'general',
		MONPILATES_NOEL_OPTION,
		array(
			'type'              => 'string',
			'default'           => '1',
			'sanitize_callback' => 'monpilates_noel_sanitize',
		)
	);

	add_settings_field(
		MONPILATES_NOEL_OPTION,
		'D&eacute;cor de No&euml;l',
		'monpilates_noel_champ',
		'general',
		'default'
	);
}
add_action( 'admin_init', 'monpilates_noel_reglages' );

/**
 * Normalise la case à cocher en '1' (affiché) ou '' (masqué).
 *
 * @param mixed $valeur Valeur postée, ou null quand la case est décochée.
 */
function monpilates_noel_sanitize( $valeur ): string {
	return $valeur ? '1' : '';
}

/** Rendu de la case à cocher dans Réglages → Général. */
function monpilates_noel_champ(): void {
	$config  = monpilates_noel_config();
	$actif   = (bool) get_option( MONPILATES_NOEL_OPTION, '1' );
	$deb_sec = (int) ( monpilates_noel_horodatage( $config['debut'] ) / 1000 );
	$fin_sec = (int) ( monpilates_noel_horodatage( $config['fin'] ) / 1000 );
	?>
	<label for="<?php echo esc_attr( MONPILATES_NOEL_OPTION ); ?>">
		<input type="checkbox"
			id="<?php echo esc_attr( MONPILATES_NOEL_OPTION ); ?>"
			name="<?php echo esc_attr( MONPILATES_NOEL_OPTION ); ?>"
			value="1"
			<?php checked( $actif ); ?>>
		Afficher la guirlande, la neige et les touches de No&euml;l
	</label>
	<p class="description">
		Visible du <?php echo esc_html( wp_date( 'j F Y', $deb_sec ) ); ?> au
		<?php echo esc_html( wp_date( 'j F Y', $fin_sec - 1 ) ); ?> inclus, puis retir&eacute; tout seul.
		Le bandeau du haut se r&egrave;gle s&eacute;par&eacute;ment (&laquo;&nbsp;Bandeau d&rsquo;information&nbsp;&raquo;).
	</p>
	<?php
}

/** Vider le cache de pages quand on bascule l'interrupteur. */
function monpilates_noel_vider_cache(): void {
	do_action( 'wpfc_clear_all_cache', true );
}
add_action( 'update_option_' . MONPILATES_NOEL_OPTION, 'monpilates_noel_vider_cache' );
add_action( 'add_option_' . MONPILATES_NOEL_OPTION, 'monpilates_noel_vider_cache' );
