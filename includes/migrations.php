<?php
/**
 * Changements ponctuels appliqués une seule fois au site, après une mise à jour.
 * Chaque changement a un identifiant ; ceux déjà faits sont notés dans l'option « tgo_migrations ».
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Ajoute 1 à chaque nombre d'un délai exprimé en jours (« 2 à 4 jours ouvrés » → « 3 à 5 jours ouvrés »). */
function tgo_delai_plus_un_jour( $texte ) {
	$texte = (string) $texte;
	if ( '' === trim( $texte ) || ! preg_match( '/jour/iu', $texte ) ) {
		return $texte;
	}
	return preg_replace_callback( '/\d+/', function ( $m ) {
		return (string) ( (int) $m[0] + 1 );
	}, $texte );
}

function tgo_migrations_liste() {
	return array(
		// 1.1.0 : tous les délais de gravure et d'acheminement augmentent d'un jour.
		'delais-plus-un-jour-2026-12' => 'tgo_migration_delais_plus_un_jour',
	);
}

function tgo_migration_delais_plus_un_jour() {
	// Réglages de l'extension « ta-gravure – Livraison » (WooCommerce › Livraison ta-gravure).
	$o = get_option( 'tg_livraison', array() );
	$o = is_array( $o ) ? $o : array();
	// Valeurs affichées jusqu'ici quand le réglage n'a jamais été enregistré.
	$defauts = array(
		'delai_gravure' => '2 à 4 jours ouvrés',
		'delai_envoi'   => '1 à 2 jours ouvrés',
	);
	foreach ( $defauts as $cle => $defaut ) {
		$actuel    = ( isset( $o[ $cle ] ) && '' !== trim( (string) $o[ $cle ] ) ) ? $o[ $cle ] : $defaut;
		$o[ $cle ] = tgo_delai_plus_un_jour( $actuel );
	}
	update_option( 'tg_livraison', $o );

	// Délais de gravure propres à certains produits (fiche produit › onglet « Livraison »).
	global $wpdb;
	$lignes = $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_tg_liv_delai' AND meta_value <> ''" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( (array) $lignes as $l ) {
		$nouveau = tgo_delai_plus_un_jour( $l->meta_value );
		if ( $nouveau !== $l->meta_value ) {
			update_post_meta( (int) $l->post_id, '_tg_liv_delai', $nouveau );
		}
	}
	return true;
}

function tgo_migrations_executer() {
	$faites = get_option( 'tgo_migrations', array() );
	$faites = is_array( $faites ) ? $faites : array();
	$change = false;
	foreach ( tgo_migrations_liste() as $id => $fonction ) {
		if ( isset( $faites[ $id ] ) || ! function_exists( $fonction ) ) {
			continue;
		}
		// Noté avant de s'exécuter : jamais deux fois, même si deux visites arrivent en même temps.
		$faites[ $id ] = gmdate( 'c' );
		update_option( 'tgo_migrations', $faites, false );
		call_user_func( $fonction );
		$change = true;
	}
	if ( $change ) {
		// Pages en cache (LiteSpeed) : la page « Livraison » et les fiches produits doivent montrer les nouveaux délais.
		do_action( 'litespeed_purge_all' );
	}
}
add_action( 'init', 'tgo_migrations_executer', 30 );
