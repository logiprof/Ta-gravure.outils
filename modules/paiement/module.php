<?php
/**
 * Module « Paiement » :
 *  - moyen de paiement TWINT (paiement manuel au numéro de la boutique) ;
 *  - « Paiement à la livraison » retiré pour les commandes envoyées : il ne reste proposé
 *    que pour un retrait (retrait à l'atelier / point de retrait), s'il existe.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TGO_PAIEMENT_DIR', __DIR__ . '/' );

/** Numéro TWINT réglé dans Ta-gravure › Paiement. */
function tgo_paiement_numero() {
	$n = trim( (string) tgo_reglage( 'paiement', 'twint_numero' ) );
	return '' !== $n ? $n : '079 639 54 57';
}

/* ---------------------------------------------------------------------
 * Moyen de paiement TWINT
 * ------------------------------------------------------------------- */

add_action( 'plugins_loaded', function () {
	if ( class_exists( 'WC_Payment_Gateway' ) ) {
		require_once TGO_PAIEMENT_DIR . 'class-tgo-gateway-twint.php';
	}
}, 20 );

add_filter( 'woocommerce_payment_gateways', function ( $gateways ) {
	if ( class_exists( 'TGO_Gateway_Twint' ) ) {
		$gateways[] = 'TGO_Gateway_Twint';
	}
	return $gateways;
} );

// Paiement en blocs.
add_action( 'woocommerce_blocks_payment_method_type_registration', function ( $registry ) {
	if ( ! class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
		return;
	}
	require_once TGO_PAIEMENT_DIR . 'class-tgo-twint-blocks.php';
	$registry->register( new TGO_Twint_Blocks() );
} );

/* ---------------------------------------------------------------------
 * Pas de « Paiement à la livraison » pour les commandes envoyées
 * ------------------------------------------------------------------- */

/** Modes de livraison considérés comme un retrait (le client vient chercher sa commande). */
function tgo_paiement_modes_retrait() {
	return apply_filters( 'tgo_paiement_modes_retrait', array( 'local_pickup', 'pickup_location' ) );
}

/** Vrai si la commande en cours sera envoyée (au moins un colis avec un mode autre qu'un retrait). */
function tgo_paiement_commande_envoyee() {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return false;
	}
	if ( ! WC()->cart->needs_shipping() ) {
		return false;
	}
	$choisis = WC()->session ? (array) WC()->session->get( 'chosen_shipping_methods', array() ) : array();
	$choisis = array_filter( $choisis );
	if ( ! $choisis ) {
		return true; // mode pas encore choisi : par défaut, la commande part par la poste.
	}
	foreach ( $choisis as $methode ) {
		$type = strtok( (string) $methode, ':' );
		if ( ! in_array( $type, tgo_paiement_modes_retrait(), true ) ) {
			return true;
		}
	}
	return false;
}

add_filter( 'woocommerce_available_payment_gateways', function ( $gateways ) {
	if ( ! isset( $gateways['cod'] ) || ! tgo_paiement_regle_cod() ) {
		return $gateways;
	}
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $gateways;
	}
	// Page « Payer la commande » : on regarde la commande elle-même.
	if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-pay' ) ) {
		$commande = wc_get_order( absint( get_query_var( 'order-pay' ) ) );
		if ( $commande && tgo_paiement_commande_a_envoyer( $commande ) ) {
			unset( $gateways['cod'] );
		}
		return $gateways;
	}
	if ( tgo_paiement_commande_envoyee() ) {
		unset( $gateways['cod'] );
	}
	return $gateways;
}, 50 );

/** Même règle pour une commande existante. */
function tgo_paiement_commande_a_envoyer( $commande ) {
	$methodes = $commande->get_shipping_methods();
	if ( ! $methodes ) {
		return false;
	}
	foreach ( $methodes as $m ) {
		if ( ! in_array( $m->get_method_id(), tgo_paiement_modes_retrait(), true ) ) {
			return true;
		}
	}
	return false;
}

/** Règle « pas de paiement à la livraison pour un envoi » active ? (lu sans cache, coché par défaut). */
function tgo_paiement_regle_cod() {
	$v = get_option( 'tgo_reglages_paiement', array() );
	return ! ( is_array( $v ) && array_key_exists( 'cod_retrait', $v ) && empty( $v['cod_retrait'] ) );
}

/**
 * Le réglage de WooCommerce « Activer pour les modes de livraison » du paiement à la livraison
 * est aligné sur cette règle : la page de paiement en blocs le lit aussi pour afficher ou non
 * le moyen de paiement. L'ancien réglage est gardé pour être remis si la règle est retirée.
 */
function tgo_paiement_aligner_cod() {
	$reglages = get_option( 'woocommerce_cod_settings', array() );
	if ( ! is_array( $reglages ) ) {
		$reglages = array();
	}
	$voulu  = array_values( tgo_paiement_modes_retrait() );
	$actuel = isset( $reglages['enable_for_methods'] ) ? array_values( array_filter( (array) $reglages['enable_for_methods'] ) ) : array();
	if ( $actuel === $voulu ) {
		return;
	}
	if ( ! is_array( get_option( 'tgo_paiement_cod_avant' ) ) ) {
		update_option( 'tgo_paiement_cod_avant', array( 'enable_for_methods' => $actuel ), false );
	}
	$reglages['enable_for_methods'] = $voulu;
	update_option( 'woocommerce_cod_settings', $reglages );
}

/** Remet le réglage d'origine du paiement à la livraison. */
function tgo_paiement_restaurer_cod() {
	$avant = get_option( 'tgo_paiement_cod_avant' );
	if ( ! is_array( $avant ) ) {
		return;
	}
	$reglages = get_option( 'woocommerce_cod_settings', array() );
	if ( is_array( $reglages ) ) {
		$reglages['enable_for_methods'] = (array) $avant['enable_for_methods'];
		update_option( 'woocommerce_cod_settings', $reglages );
	}
	delete_option( 'tgo_paiement_cod_avant' );
}

function tgo_paiement_synchroniser_cod() {
	if ( tgo_paiement_regle_cod() ) {
		tgo_paiement_aligner_cod();
	} else {
		tgo_paiement_restaurer_cod();
	}
}
add_action( 'tgo_activer_module_paiement', 'tgo_paiement_synchroniser_cod' );
add_action( 'update_option_tgo_reglages_paiement', 'tgo_paiement_synchroniser_cod', 20, 0 );
add_action( 'add_option_tgo_reglages_paiement', 'tgo_paiement_synchroniser_cod', 20, 0 );
add_action( 'tgo_desactiver_module_paiement', 'tgo_paiement_restaurer_cod' );

// Site déjà équipé : la règle s'applique sans devoir réactiver le module.
add_action( 'wp_loaded', function () {
	if ( get_option( 'tgo_paiement_init' ) !== '1' ) {
		update_option( 'tgo_paiement_init', '1', false );
		tgo_paiement_synchroniser_cod();
	}
} );
