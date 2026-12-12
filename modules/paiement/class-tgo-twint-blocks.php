<?php
/**
 * TWINT sur la page de paiement en blocs (WooCommerce Blocks).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

final class TGO_Twint_Blocks extends AbstractPaymentMethodType {

	protected $name = 'tg_twint';

	public function initialize() {
		$this->settings = get_option( 'woocommerce_tg_twint_settings', array() );
	}

	private function passerelle() {
		$toutes = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
		return isset( $toutes['tg_twint'] ) ? $toutes['tg_twint'] : null;
	}

	public function is_active() {
		$p = $this->passerelle();
		return $p && 'yes' === $p->enabled;
	}

	public function get_payment_method_script_handles() {
		wp_register_script(
			'tgo-twint-blocks',
			TGO_URL . 'modules/paiement/assets/twint-blocks.js',
			array( 'wc-blocks-registry', 'wp-element', 'wp-html-entities', 'wc-settings' ),
			TGO_VERSION,
			true
		);
		return array( 'tgo-twint-blocks' );
	}

	public function get_payment_method_data() {
		$p = $this->passerelle();
		return array(
			'title'       => $p ? $p->get_title() : 'TWINT',
			'description' => $p ? $p->get_description() : '',
			'supports'    => $p ? array_values( array_filter( $p->supports, array( $p, 'supports' ) ) ) : array( 'products' ),
		);
	}
}
