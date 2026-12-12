<?php
/**
 * Moyen de paiement « TWINT » : le client envoie le montant par TWINT au numéro de la boutique.
 * La commande passe « En attente » jusqu'à ce que la boutique confirme la réception du paiement.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TGO_Gateway_Twint extends WC_Payment_Gateway {

	/** @var string */
	public $instructions;

	public function __construct() {
		$this->id                 = 'tg_twint';
		$this->icon               = '';
		$this->has_fields         = false;
		$this->method_title       = 'TWINT (ta-gravure)';
		$this->method_description = 'Le client paie par TWINT au numéro de la boutique. La commande reste « En attente » jusqu\'à ce que vous confirmiez la réception du paiement (passez-la alors « En cours »). Le numéro se règle dans Ta-gravure › Paiement ; {numero} est remplacé par ce numéro dans les textes ci-dessous.';
		$this->supports           = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();

		$this->title        = $this->get_option( 'title' );
		$this->description  = $this->remplacer( $this->get_option( 'description' ) );
		$this->instructions = $this->remplacer( $this->get_option( 'instructions' ) );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		add_action( 'woocommerce_thankyou_' . $this->id, array( $this, 'page_merci' ) );
		add_action( 'woocommerce_email_before_order_table', array( $this, 'instructions_email' ), 10, 3 );
	}

	public function init_form_fields() {
		$this->form_fields = array(
			'enabled'      => array(
				'title'   => 'Activer/Désactiver',
				'type'    => 'checkbox',
				'label'   => 'Activer le paiement par TWINT',
				'default' => 'yes',
			),
			'title'        => array(
				'title'       => 'Titre',
				'type'        => 'text',
				'description' => 'Nom du moyen de paiement vu par le client.',
				'default'     => 'TWINT',
				'desc_tip'    => true,
			),
			'description'  => array(
				'title'       => 'Description',
				'type'        => 'textarea',
				'description' => 'Texte affiché sous « TWINT » sur la page de paiement.',
				'default'     => 'Après avoir validé la commande, envoyez le montant total par TWINT au {numero}, en indiquant votre numéro de commande. Nous lançons la gravure dès réception du paiement.',
				'desc_tip'    => true,
			),
			'instructions' => array(
				'title'       => 'Instructions',
				'type'        => 'textarea',
				'description' => 'Affichées sur la page de remerciement et dans l\'e-mail de confirmation de commande.',
				'default'     => 'Merci de payer le montant total par TWINT au {numero}, en indiquant votre numéro de commande dans le message. Nous lançons la gravure dès réception du paiement.',
				'desc_tip'    => true,
			),
		);
	}

	/** Remplace {numero} par le numéro TWINT de la boutique. */
	public function remplacer( $texte ) {
		return str_replace( '{numero}', tgo_paiement_numero(), (string) $texte );
	}

	/** Bloc d'instructions, avec le montant et le numéro de commande. */
	private function bloc_instructions( $commande, $html = true ) {
		$lignes = array(
			'Numéro TWINT'           => tgo_paiement_numero(),
			'Montant'                => wp_strip_all_tags( html_entity_decode( wc_price( $commande->get_total(), array( 'currency' => $commande->get_currency() ) ), ENT_QUOTES, 'UTF-8' ) ),
			'Message à indiquer'     => 'Commande ' . $commande->get_order_number(),
		);
		if ( ! $html ) {
			$txt = $this->instructions . "\n\n";
			foreach ( $lignes as $k => $v ) {
				$txt .= $k . ' : ' . $v . "\n";
			}
			return $txt . "\n";
		}
		$out  = '<div class="tg-twint-instructions" style="margin:0 0 24px;padding:16px 18px;border:1px solid #E3D6C1;border-radius:12px;background:#FFFBF4;color:#33403B">';
		$out .= '<p style="margin:0 0 10px"><strong style="color:#173A2E">Paiement par TWINT</strong></p>';
		$out .= wpautop( wptexturize( esc_html( $this->instructions ) ) );
		$out .= '<table role="presentation" style="border-collapse:collapse;margin-top:6px">';
		foreach ( $lignes as $k => $v ) {
			$out .= '<tr><td style="padding:2px 14px 2px 0;color:#6b706d">' . esc_html( $k ) . '</td><td style="padding:2px 0"><strong>' . esc_html( $v ) . '</strong></td></tr>';
		}
		$out .= '</table></div>';
		return $out;
	}

	public function page_merci( $order_id ) {
		$commande = wc_get_order( $order_id );
		if ( $commande && $commande->has_status( array( 'on-hold', 'pending' ) ) ) {
			echo $this->bloc_instructions( $commande ); // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans bloc_instructions().
		}
	}

	public function instructions_email( $commande, $sent_to_admin, $plain_text = false ) {
		if ( $sent_to_admin || ! $commande instanceof WC_Order || $this->id !== $commande->get_payment_method() || ! $commande->has_status( array( 'on-hold', 'pending' ) ) ) {
			return;
		}
		echo $plain_text ? wp_strip_all_tags( $this->bloc_instructions( $commande, false ) ) : $this->bloc_instructions( $commande ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	public function process_payment( $order_id ) {
		$commande = wc_get_order( $order_id );
		if ( ! $commande ) {
			return array( 'result' => 'failure' );
		}
		if ( $commande->get_total() > 0 ) {
			$commande->update_status( apply_filters( 'tgo_twint_statut_commande', 'on-hold', $commande ), 'En attente du paiement TWINT au ' . tgo_paiement_numero() . '.' );
		} else {
			$commande->payment_complete();
		}
		wc_maybe_reduce_stock_levels( $order_id );
		if ( WC()->cart ) {
			WC()->cart->empty_cart();
		}
		return array(
			'result'   => 'success',
			'redirect' => $this->get_return_url( $commande ),
		);
	}
}
