/* TWINT (ta-gravure) sur la page de paiement en blocs. */
( function () {
	var registry = window.wc && window.wc.wcBlocksRegistry;
	var settingsApi = window.wc && window.wc.wcSettings;
	var el = window.wp && window.wp.element && window.wp.element.createElement;
	if ( ! registry || ! settingsApi || ! el ) {
		return;
	}
	var data = settingsApi.getSetting( 'tg_twint_data', {} );
	var decode = ( window.wp.htmlEntities && window.wp.htmlEntities.decodeEntities ) || function ( s ) { return s; };
	var titre = decode( data.title || 'TWINT' );

	var Contenu = function () {
		return el( 'div', { className: 'tg-twint-description' }, decode( data.description || '' ) );
	};
	var Libelle = function ( props ) {
		var L = props.components && props.components.PaymentMethodLabel;
		return L ? el( L, { text: titre } ) : el( 'span', null, titre );
	};

	registry.registerPaymentMethod( {
		name: 'tg_twint',
		label: el( Libelle, null ),
		content: el( Contenu, null ),
		edit: el( Contenu, null ),
		canMakePayment: function () { return true; },
		ariaLabel: titre,
		supports: { features: data.supports || [ 'products' ] }
	} );
} )();
