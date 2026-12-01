<?php
/**
 * Plugin Name: Mon Pilates — E-mail du code de connexion
 * Description: Remplace l'e-mail du code de double authentification de Limit Login Attempts Reloaded (HTML + logo intégré + « Nous avons détecté une tentative de connexion… ») par un message texte simple. L'original n'arrivait jamais sur Gmail, sans même passer par le spam ; un message texte envoyé par le même chemin arrive en boîte de réception.
 * Author: JFB
 * Version: 1.0.0
 *
 * Constat du 01/12/2026 : le SMTP OVH accepte l'e-mail de LLAR (250 queued) mais
 * il n'est jamais distribué, aucun retour d'erreur. Une copie à l'identique et une
 * copie avec version texte sans logo disparaissent aussi : c'est le contenu qui
 * est filtré, pas la forme.
 *
 * On ne touche pas au plugin : on intercepte son appel à wp_mail(), on récupère le
 * code dans le HTML et on réécrit sujet, corps et en-têtes. Si le format de LLAR
 * change et que le code n'est plus trouvé, l'e-mail d'origine part tel quel.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Est-ce l'e-mail de code de LLAR ? On s'appuie sur le balisage de son gabarit
 * (views/emails/mfa-verification.php), indépendant de la langue du sujet.
 */
function monpilates_code_connexion_est_llar( array $args ): bool {
	$message = is_string( $args['message'] ?? null ) ? $args['message'] : '';

	return false !== strpos( $message, 'class="code-value"' )
		&& false !== strpos( $message, 'Limit Login Attempts Reloaded' );
}

/**
 * Réécrit l'e-mail du code.
 *
 * @param array $args Arguments de wp_mail() : to, subject, message, headers, attachments.
 */
function monpilates_code_connexion_reecrire( $args ) {
	if ( ! is_array( $args ) || ! monpilates_code_connexion_est_llar( $args ) ) {
		return $args;
	}

	if ( ! preg_match( '#class="code-value"[^>]*>\s*([A-Za-z0-9]{4,12})\s*<#', $args['message'], $m ) ) {
		return $args;
	}
	$code = $m[1];

	$ttl     = defined( 'LLA_MFA_FLOW_OTP_TTL' ) ? (int) LLA_MFA_FLOW_OTP_TTL : 180;
	$minutes = max( 1, (int) ceil( ( $ttl > 0 ? $ttl : 180 ) / 60 ) );
	$site    = wp_parse_url( home_url(), PHP_URL_HOST );

	$args['subject'] = 'Mon Pilates : votre code de connexion';
	$args['message'] = "Bonjour,\n\n"
		. "Voici votre code pour accéder à l'administration du site {$site} :\n\n"
		. "{$code}\n\n"
		. sprintf( "Il est valable %d minute%s.\n\n", $minutes, $minutes > 1 ? 's' : '' )
		. "Si vous n'êtes pas à l'origine de cette demande, ignorez simplement ce message.\n\n"
		. 'Mon Pilates – Larmor-Plage';
	// Sans Content-Type, wp_mail() envoie en text/plain.
	$args['headers'] = array();

	// LLAR ajoute son logo en image intégrée juste avant l'envoi : on le retire,
	// sinon PHPMailer repasse le message en multipart.
	remove_action(
		'phpmailer_init',
		array( 'LLAR\Core\MfaFlow\Providers\Email\LlarMfaProvider', 'phpmailer_embed_otp_logo' ),
		10
	);

	return $args;
}
add_filter( 'wp_mail', 'monpilates_code_connexion_reecrire', 20 );
