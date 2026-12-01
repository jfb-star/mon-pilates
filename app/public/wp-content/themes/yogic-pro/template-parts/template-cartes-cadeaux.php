<?php
/**
 * Template Name: Cartes Cadeaux Premium
 *
 * Page cartes cadeaux - Approche émotionnelle et UX premium
 * Design épuré, focus sur l'intention du cadeau
 *
 * @package Yogic Pro / Mon Pilates
 */

get_header();
?>

<div class="mp-gift-page mp-premium-page">

    <!-- ============================================================
         HERO ÉMOTIONNEL
         Connexion immédiate, on vend du temps pour soi
         ============================================================ -->
    <section class="mp-gift-hero">
        <div class="mp-gift-hero__background">
            <div class="mp-gift-hero__overlay"></div>
        </div>
        <div class="mp-gift-hero__content">
            <div class="mp-gift-hero__icon">
                <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 12v10H4V12"/>
                    <path d="M2 7h20v5H2z"/>
                    <path d="M12 22V7"/>
                    <path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"/>
                    <path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/>
                </svg>
            </div>
            <?php do_action( 'monpilates_cartes_cadeaux_avant_titre' ); ?>
            <h1 class="mp-gift-hero__title">Cartes cadeaux Pilates à Larmor-Plage</h1>
            <p class="mp-gift-hero__subtitle">
                Offrez un moment de calme. Une pause face à la mer, un cadeau qui fait vraiment du bien.
            </p>
            <a href="#cartes" class="mp-gift-hero__cta">
                <span>Choisir une carte cadeau</span>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 5v14M5 12l7 7 7-7"/>
                </svg>
            </a>
        </div>
    </section>

    <!-- ============================================================
         COMMENT ÇA MARCHE
         Le parcours complet, de l'achat à la première séance
         ============================================================ -->
    <section class="mp-gift-how">
        <div class="mp-gift-how__inner">
            <h2 class="mp-gift-section-title">Comment ça marche&nbsp;?</h2>
            <p class="mp-gift-section-subtitle">
                Une carte cadeau, c'est un nombre de séances dans un type de cours, à utiliser quand on veut.
            </p>

            <div class="mp-gift-how__steps">
                <div class="mp-gift-how__step">
                    <div class="mp-gift-how__number">1</div>
                    <h3 class="mp-gift-how__title">Vous choisissez</h3>
                    <p class="mp-gift-how__text">
                        Le cours&nbsp;: <strong>Pilates Tapis</strong> (au sol) ou <strong>Pilates Machine</strong> (sur Reformer).
                        Puis le nombre de séances&nbsp;: 1, 5 ou 10. Paiement par carte bancaire, sans créer de compte.
                    </p>
                </div>

                <div class="mp-gift-how__connector"></div>

                <div class="mp-gift-how__step">
                    <div class="mp-gift-how__number">2</div>
                    <h3 class="mp-gift-how__title">Vous la recevez tout de suite</h3>
                    <p class="mp-gift-how__text">
                        La carte arrive dans <strong>votre</strong> boîte e-mail, avec votre message personnel.
                        Vous l'imprimez ou la transférez, au moment que vous choisissez.
                    </p>
                </div>

                <div class="mp-gift-how__connector"></div>

                <div class="mp-gift-how__step">
                    <div class="mp-gift-how__number">3</div>
                    <h3 class="mp-gift-how__title">Le bénéficiaire en profite</h3>
                    <p class="mp-gift-how__text">
                        Il ou elle appelle le studio avec la référence de la carte&nbsp;: ses séances sont ajoutées
                        à son compte de réservation en ligne (Bsport). Il ne reste qu'à réserver sur le planning,
                        le cours est déjà payé. La validité démarre à la première séance.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================================================
         LES CARTES CADEAUX
         Produits WooCommerce (plugin monpilates-giftcards), par type de cours
         ============================================================ -->
    <section class="mp-gift-cards" id="cartes">
        <div class="mp-gift-cards__inner">
            <h2 class="mp-gift-section-title">Choisissez le cours à offrir</h2>
            <p class="mp-gift-section-subtitle">
                Deux cours en petit groupe, face à la mer. Pas sûr de son choix&nbsp;? Le Pilates Tapis est la porte d'entrée idéale.
            </p>

            <?php
            if ( function_exists( 'MPGC' ) && class_exists( 'WooCommerce' ) ) {
                echo do_shortcode( '[mpgc_gift_cards]' );
            } else {
            ?>
            <p class="mp-gift-section-subtitle">
                Les cartes cadeaux sont momentanément indisponibles en ligne. Contactez-nous au
                <a href="tel:+33699183216">06&nbsp;99&nbsp;18&nbsp;32&nbsp;16</a> ou à
                <a href="mailto:contact@mon-pilates.bzh">contact@mon-pilates.bzh</a>.
            </p>
            <?php } ?>

            <p class="mp-gift-private-note">
                Envie d'offrir un <strong>cours privé</strong> ou une <strong>séance duo</strong> sur appareils&nbsp;?
                <a href="mailto:contact@mon-pilates.bzh?subject=Carte%20cadeau%20cours%20priv%C3%A9">Écrivez-nous</a>
                ou appelez le <a href="tel:+33699183216">06&nbsp;99&nbsp;18&nbsp;32&nbsp;16</a>, on prépare la carte ensemble.
            </p>

            <!-- Note sur le paiement sécurisé -->
            <div class="mp-gift-payment-info">
                <div class="mp-gift-payment-info__inner">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                    <p>Paiement sécurisé par carte bancaire via Stripe. Vous recevez la carte cadeau par e-mail dès le paiement validé.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================================================
         POURQUOI OFFRIR UNE CARTE CADEAU
         Lever les freins, montrer l'universalité du cadeau
         ============================================================ -->
    <section class="mp-gift-why">
        <div class="mp-gift-why__inner">
            <h2 class="mp-gift-section-title">Un cadeau différent, un cadeau qui compte</h2>

            <div class="mp-gift-why__grid">
                <!-- Du temps pour soi -->
                <div class="mp-gift-why__card">
                    <div class="mp-gift-why__icon">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="M12 6v6l4 2"/>
                        </svg>
                    </div>
                    <h3 class="mp-gift-why__title">Du temps pour soi</h3>
                    <p class="mp-gift-why__text">
                        Dans une vie qui va vite, offrir une heure de calme, c'est offrir un vrai luxe.
                        Un moment sans écran, sans to-do list, juste pour respirer.
                    </p>
                </div>

                <!-- Accessible à tous -->
                <div class="mp-gift-why__card">
                    <div class="mp-gift-why__icon">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                    </div>
                    <h3 class="mp-gift-why__title">Accessible à tous</h3>
                    <p class="mp-gift-why__text">
                        Pas besoin d'être souple ou sportif. Le Pilates s'adapte à chacun,
                        quel que soit l'âge ou le niveau. Votre proche sera guidé en douceur.
                    </p>
                </div>

                <!-- Un cadeau utile -->
                <div class="mp-gift-why__card">
                    <div class="mp-gift-why__icon">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                            <path d="M9 12l2 2 4-4"/>
                        </svg>
                    </div>
                    <h3 class="mp-gift-why__title">Un cadeau utile et durable</h3>
                    <p class="mp-gift-why__text">
                        Pas un objet qu'on range dans un tiroir. Une expérience qui laisse une trace :
                        plus de mobilité, moins de tensions, un corps qui se sent mieux.
                    </p>
                </div>

                <!-- Face à la mer -->
                <div class="mp-gift-why__card">
                    <div class="mp-gift-why__icon">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M2 12c2-2 4-3 6-3s4 1 6 3 4 3 6 3 4-1 6-3"/>
                            <path d="M2 17c2-2 4-3 6-3s4 1 6 3 4 3 6 3 4-1 6-3"/>
                            <circle cx="12" cy="6" r="3"/>
                        </svg>
                    </div>
                    <h3 class="mp-gift-why__title">Face à la mer, à Larmor-Plage</h3>
                    <p class="mp-gift-why__text">
                        Un studio intimiste avec vue sur l'océan, au 14 Boulevard des Dunes à Larmor-Plage.
                        Le cadre idéal pour se reconnecter à soi, loin de l'agitation. Accessible depuis Lorient, Ploemeur et tout le pays de Lorient.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================================================
         RASSURANCE
         Créer la confiance, lever les derniers doutes
         ============================================================ -->
    <section class="mp-gift-trust">
        <div class="mp-gift-trust__inner">
            <h2 class="mp-gift-section-title">Un cadre pensé pour le bien-être</h2>

            <div class="mp-gift-trust__grid">
                <div class="mp-gift-trust__item">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                        <polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    <div>
                        <strong>Tous niveaux bienvenus</strong>
                        <span>Débutant complet ou pratiquant régulier, chacun est accueilli là où il en est.</span>
                    </div>
                </div>

                <div class="mp-gift-trust__item">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                        <polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    <div>
                        <strong>Enseignante certifiée FPMP</strong>
                        <span>Formation professionnelle reconnue, approche respectueuse du corps.</span>
                    </div>
                </div>

                <div class="mp-gift-trust__item">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                        <polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    <div>
                        <strong>Studio calme et intimiste</strong>
                        <span>Petit groupe de 5 personnes maximum. Pas de salle bondée, pas de musique forte.</span>
                    </div>
                </div>

                <div class="mp-gift-trust__item">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                        <polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    <div>
                        <strong>Zéro pression, zéro performance</strong>
                        <span>Ici, on ne compare pas. On écoute son corps, on progresse à son rythme.</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================================================
         RENVOI CARTE CADEAU
         Pour ceux qui n'ont pas reçu leur carte
         ============================================================ -->
    <section class="mp-gift-resend">
        <div class="mp-gift-resend__inner">
            <?php
            // Utiliser le shortcode si le plugin est actif
            if ( function_exists( 'MPGC' ) ) {
                echo do_shortcode( '[mpgc_resend_form]' );
            } else {
            ?>
            <div class="mpgc-resend-section">
                <div class="mpgc-resend-box">
                    <div class="mpgc-resend-icon" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg></div>
                    <h3 class="mpgc-resend-title">Vous n'avez pas reçu votre carte cadeau ?</h3>
                    <p class="mpgc-resend-description">
                        Contactez-nous directement au <a href="tel:+33699183216">06 99 18 32 16</a>
                        ou par email à <a href="mailto:contact@mon-pilates.bzh">contact@mon-pilates.bzh</a>
                    </p>
                </div>
            </div>
            <?php } ?>
        </div>
    </section>

    <!-- ============================================================
         CTA FINAL
         Dernier élan émotionnel
         ============================================================ -->
    <section class="mp-gift-final">
        <div class="mp-gift-final__inner">
            <p class="mp-gift-final__quote">
                Un cadeau qui fait du bien au corps, à l'esprit, et au cœur.
            </p>
            <div class="mp-gift-final__actions">
                <a href="#cartes" class="mp-gift-final__cta-primary">
                    <span>Offrir une carte cadeau</span>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M5 12h14M12 5l7 7-7 7"/>
                    </svg>
                </a>
                <a href="<?php echo esc_url(mp_get_planning_url()); ?>" class="mp-gift-final__cta-secondary">
                    Voir le planning des cours
                </a>
            </div>
        </div>
    </section>

</div>

<?php get_footer(); ?>
