<?php
/**
 * Richiesta di informazioni: modale di contatto su tutte le pagine.
 *
 * Il motore e il plugin FNZ Forms (invio, nonce, honeypot, email). Il tema mette:
 *   - la configurazione del form "richiesta" (filtro fnz_forms_config)
 *   - il resolver del contesto (filtro fnz_forms_context): il browser manda solo { type, id },
 *     etichetta, link e righe della mail le decide il server
 *   - un solo <dialog> nel footer, aperto da assets/ts/components/contact-modal.ts
 *   - i pulsanti di apertura (vedi sotto)
 *
 * PULSANTE DI CONTATTO
 *   Blocco cergi/contact-cta, da inserire dentro un blocco Pulsanti (core/buttons) accanto agli altri pulsanti.
 *   Stili: pieno, outline, link. Opzioni nel pannello laterale:
 *     Testo               il testo del pulsante
 *     Oggetto             vuoto = automatico dalla pagina. Segnaposto: {titolo} {codice} {famiglia}
 *     Collega alla pagina se attivo, la richiesta riporta la pagina da cui parte (prodotto, materiale, ...)
 *   I blocchi della scheda prodotto (PHP) usano cergi_contact_cta_html().
 *
 *   Senza JS, o senza il plugin, il pulsante resta un link a /contatti/?oggetto=...
 *
 * Dati del pulsante (attributo data-contact, JSON):
 *   { subject, context: { type, id }, band: { kind, code, title } }
 *   subject  testo del campo Oggetto
 *   context  cosa riguarda la richiesta (prodotto, materiale, settore, pagina), per la mail
 *   band     fascia colorata in cima alla modale (solo prodotto, materiale, settore)
 */

defined( 'ABSPATH' ) || exit;

const CERGI_CONTACT_FORM = 'richiesta';

// -- Plugin: configurazione ------------------------------------------------------

// Il tema stila il form da solo (assets/scss/_forms.scss): il CSS del plugin non serve.
add_filter( 'fnz_forms_enqueue_style', '__return_false' );

add_filter( 'fnz_forms_config', function ( array $cfg ): array {
	$cfg['strings'] = [
		'security_failed'  => 'Controllo di sicurezza non superato. Ricarica la pagina e riprova.',
		'form_not_found'   => 'Modulo non trovato.',
		'required_missing' => 'Campi obbligatori mancanti: %s',
		'network_error'    => 'Errore di rete. Riprova tra poco.',
		'field_required'   => 'Campo obbligatorio.',
		'field_invalid'    => 'Controlla questo valore.',
		'yes'              => 'Sì',
		'sent_via'         => 'Inviato dal sito Cergi',
		'context_heading'  => 'Riferito a',
		'default_success'  => 'Grazie, abbiamo ricevuto la tua richiesta. Ti risponderemo al più presto.',
		'default_error'    => 'Non siamo riusciti a inviare la richiesta. Riprova o scrivici a cergi@cergi.it.',
	] + ( $cfg['strings'] ?? [] );

	// Il destinatario si cambia da Impostazioni > FNZ Forms > Recipients, senza toccare il codice.
	$cfg['forms'][ CERGI_CONTACT_FORM ] = [
		'to'              => get_option( 'admin_email' ),
		'from_email'      => 'noreply@' . wp_parse_url( home_url(), PHP_URL_HOST ),
		'from_name'       => get_bloginfo( 'name' ),
		'subject'         => '[Cergi] {oggetto} - {nome}',
		'submit_label'    => 'Invia richiesta',
		'fields'          => [
			[ 'id' => 'oggetto',   'type' => 'text',     'label' => 'Oggetto',   'value' => 'Richiesta informazioni', 'readonly' => true, 'required' => true ],
			[ 'id' => 'nome',      'type' => 'text',     'label' => 'Nome',      'placeholder' => 'Il tuo nome', 'required' => true ],
			[ 'id' => 'azienda',   'type' => 'text',     'label' => 'Azienda',   'placeholder' => "Nome dell'azienda" ],
			[ 'id' => 'email',     'type' => 'email',    'label' => 'Email',     'placeholder' => 'nome@azienda.it', 'required' => true ],
			[ 'id' => 'messaggio', 'type' => 'textarea', 'label' => 'Messaggio', 'placeholder' => 'Quantità, misure, materiali: raccontaci cosa ti serve.', 'required' => true ],
			[ 'id' => 'pagina',    'type' => 'hidden',   'label' => 'Pagina di partenza', 'source' => 'page_url' ],
			[ 'type' => 'note', 'html' => 'Inviando il modulo accetti la <a href="{privacy_url}">Privacy Policy</a>.' ],
		],
	];

	return $cfg;
} );

// Il plugin e necessario, come ACF: senza, le CTA restano link alla pagina Contatti.
add_action( 'admin_notices', function () {
	if ( function_exists( 'fnz_render_form' ) || ! current_user_can( 'activate_plugins' ) ) return;

	echo '<div class="notice notice-warning"><p>'
		. esc_html__( 'FiCus Cergi: la richiesta di informazioni (modale e modulo di contatto) richiede il plugin FNZ Forms. Installalo e attivalo: finché manca, i pulsanti portano alla pagina Contatti.', 'ficus-cergi' )
		. '</p></div>';
} );

// -- Contesto ---------------------------------------------------------------------

/**
 * Il form e la modale sono utilizzabili? Servono il plugin e un form non gia presente nella pagina
 * (stesso id HTML due volte). Nella pagina che ha il form inline le CTA restano link verso di lei.
 */
function cergi_contact_available(): bool {
	static $available = null;

	if ( $available === null ) {
		$available = function_exists( 'fnz_render_form' ) && function_exists( 'fnz_forms_get_form' );

		if ( $available && is_singular() ) {
			$available = ! has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'fnz_form' );
		}
	}

	return $available;
}

/**
 * Di cosa parla la richiesta, a partire da un post. Vuoto se non ha senso (archivi, bozze).
 *
 * @return array{type:string,id:int,title:string,code:string,family:string,band:array}|array{}
 */
function cergi_contact_context( int $post_id ): array {
	$post = $post_id ? get_post( $post_id ) : null;
	if ( ! $post || $post->post_status !== 'publish' ) return [];

	$ctx = [
		'type'   => '',
		'id'     => $post->ID,
		'title'  => get_the_title( $post ),
		'code'   => '',
		'family' => '',
		'band'   => [],
	];

	switch ( $post->post_type ) {
		case 'prodotto':
			$family        = cergi_product_family( $post->ID );
			$code          = trim( (string) get_post_meta( $post->ID, 'codice', true ) );
			$ctx['type']   = 'prodotto';
			$ctx['code']   = $code;
			$ctx['family'] = $family ? $family->name : '';
			$ctx['band']   = [ 'kind' => $ctx['family'], 'code' => $code ? 'Cod. ' . $code : '', 'title' => $ctx['title'] ];
			break;

		case 'materiale':
			$ctx['type'] = 'materiale';
			$ctx['band'] = [ 'kind' => 'Materiale', 'code' => '', 'title' => $ctx['title'] ];
			break;

		case 'settore':
			$ctx['type'] = 'settore';
			$ctx['band'] = [ 'kind' => 'Settore', 'code' => '', 'title' => $ctx['title'] ];
			break;

		case 'page':
			$ctx['type'] = 'pagina';
			break;

		default:
			return [];
	}

	return $ctx;
}

/**
 * Testo del campo Oggetto. Un modello scritto nel pulsante vince; altrimenti si ricava dal contesto.
 * Segnaposto del modello: {titolo} {codice} {famiglia}.
 */
function cergi_contact_subject( string $template, array $ctx ): string {
	$template = trim( $template );

	if ( $template === '' ) {
		$template = in_array( $ctx['type'] ?? '', [ 'prodotto', 'materiale', 'settore' ], true )
			? 'Richiesta info - {titolo}'
			: 'Richiesta informazioni';
	}

	$subject = strtr( $template, [
		'{titolo}'   => $ctx['title']  ?? '',
		'{codice}'   => $ctx['code']   ?? '',
		'{famiglia}' => $ctx['family'] ?? '',
	] );

	return (string) apply_filters( 'cergi_contact_subject', trim( $subject ), $ctx );
}

// Resolver: dal { type, id } del browser ai dati fidati per la mail.
add_filter( 'fnz_forms_context', function ( $resolved, array $ctx, string $form_id ) {
	if ( $form_id !== CERGI_CONTACT_FORM ) return $resolved;

	$post_types = [ 'prodotto' => 'prodotto', 'materiale' => 'materiale', 'settore' => 'settore', 'pagina' => 'page' ];
	$post       = get_post( (int) $ctx['id'] );

	if ( ! $post || $post->post_status !== 'publish' || ( $post_types[ $ctx['type'] ] ?? '' ) !== $post->post_type ) {
		return $resolved;
	}

	$lines = [];
	if ( $post->post_type === 'prodotto' ) {
		$family = cergi_product_family( $post->ID );
		$code   = trim( (string) get_post_meta( $post->ID, 'codice', true ) );
		if ( $family ) $lines['Famiglia'] = $family->name;
		if ( $code )   $lines['Codice']   = $code;
	}

	return [
		'label' => get_the_title( $post ),
		'url'   => get_permalink( $post ),
		'lines' => $lines,
	];
}, 10, 3 );

// -- Pulsante di apertura ----------------------------------------------------------

/**
 * Oggetto e dati per aprire la modale.
 *
 * @param string $template  Modello dell'oggetto; vuoto = automatico dal contesto.
 * @param int    $post_id   Post a cui riferire la richiesta; 0 = la pagina corrente se e un contenuto singolo.
 * @param bool   $with_context  false = richiesta generica, senza riferimento a una pagina.
 * @return array{0:string,1:array}  [ oggetto, dati per data-contact ]
 */
function cergi_contact_data( string $template = '', int $post_id = 0, bool $with_context = true ): array {
	$post_id = $with_context ? ( $post_id ?: ( is_singular() ? (int) get_queried_object_id() : 0 ) ) : 0;
	$ctx     = cergi_contact_context( $post_id );
	$subject = cergi_contact_subject( $template, $ctx );

	$payload = [ 'subject' => $subject ];
	if ( ! empty( $ctx['type'] ) ) {
		$payload['context'] = [ 'type' => $ctx['type'], 'id' => $ctx['id'] ];
	}
	if ( ! empty( $ctx['band'] ) ) {
		$payload['band'] = $ctx['band'];
	}

	return [ $subject, $payload ];
}

/**
 * Link che apre la modale, per i blocchi scritti in PHP (scheda prodotto).
 *
 * @param array{label?:string,subject?:string,post_id?:int,context?:string,class?:string} $args  context: 'auto' | 'none'
 */
function cergi_contact_cta_html( array $args = [] ): string {
	$a = $args + [
		'label'   => 'Richiedi informazioni',
		'subject' => '',
		'post_id' => 0,
		'context' => 'auto',
		'class'   => 'wp-element-button',
	];

	[ $subject, $payload ] = cergi_contact_data( (string) $a['subject'], (int) $a['post_id'], $a['context'] !== 'none' );

	// Ripiego senza JS o senza plugin: la pagina Contatti con l'oggetto nell'indirizzo.
	$attrs = cergi_contact_available()
		? ' data-contact="' . esc_attr( (string) wp_json_encode( $payload, JSON_UNESCAPED_UNICODE ) ) . '" aria-haspopup="dialog"'
		: '';

	return sprintf(
		'<a class="%s" href="%s"%s>%s</a>',
		esc_attr( (string) $a['class'] ),
		esc_url( cergi_contact_url( $subject ) ),
		$attrs,
		esc_html( (string) $a['label'] )
	);
}

/**
 * Blocco cergi/contact-cta: pulsante che apre la modale. Vive dentro core/buttons (parent), come core/button.
 * Pannello opzioni generato da WordPress (supports.autoRegister), come cergi/entry-list.
 */
add_action( 'init', function () {
	register_block_type( 'cergi/contact-cta', [
		'api_version'     => 3,
		'title'           => 'Pulsante di contatto',
		'description'     => 'Pulsante che apre la modale di richiesta informazioni. Va inserito dentro un blocco Pulsanti.',
		'category'        => 'theme',
		'icon'            => 'email',
		'parent'          => [ 'core/buttons' ],
		'uses_context'    => [ 'postId' ],
		'attributes'      => [
			'label'       => [ 'type' => 'string', 'default' => 'Richiedi informazioni', 'label' => 'Testo del pulsante' ],
			'subject'     => [ 'type' => 'string', 'default' => '', 'label' => 'Oggetto (vuoto = automatico; segnaposto {titolo} {codice} {famiglia})' ],
			'withContext' => [ 'type' => 'boolean', 'default' => true, 'label' => 'Collega alla pagina' ],
		],
		'supports'        => [ 'autoRegister' => true, 'html' => false ],
		'render_callback' => function ( array $attributes, string $content, WP_Block $block ): string {
			$link = cergi_contact_cta_html( [
				'label'   => (string) ( $attributes['label'] ?? '' ),
				'subject' => (string) ( $attributes['subject'] ?? '' ),
				'post_id' => (int) ( $block->context['postId'] ?? 0 ),
				'context' => ( $attributes['withContext'] ?? true ) ? 'auto' : 'none',
				'class'   => 'wp-block-button__link wp-element-button',
			] );

			return '<div ' . get_block_wrapper_attributes( [ 'class' => 'wp-block-button' ] ) . '>' . $link . '</div>';
		},
	] );

	register_block_style( 'cergi/contact-cta', [ 'name' => 'fill', 'label' => 'Pieno', 'is_default' => true ] );
	register_block_style( 'cergi/contact-cta', [ 'name' => 'outline', 'label' => 'Outline' ] );
	register_block_style( 'cergi/contact-cta', [ 'name' => 'text-link', 'label' => 'Link' ] );
} );

// -- Modale ------------------------------------------------------------------------

add_action( 'wp_footer', function () {
	if ( is_admin() || ! cergi_contact_available() || ! fnz_forms_get_form( CERGI_CONTACT_FORM ) ) return;
	?>
	<dialog class="contact-modal" data-contact-modal aria-labelledby="contact-modal-title">
		<div class="contact-modal__bar">
			<h2 class="contact-modal__heading" id="contact-modal-title">Richiesta informazioni</h2>
			<button type="button" class="contact-modal__close" data-contact-close>Chiudi</button>
		</div>

		<div class="contact-modal__band" data-contact-band hidden>
			<div class="contact-modal__meta">
				<span data-contact-kind></span>
				<span data-contact-code></span>
			</div>
			<p class="contact-modal__title" data-contact-title></p>
		</div>

		<div class="contact-modal__body" data-contact-body>
			<?php echo do_shortcode( '[fnz_form id="' . CERGI_CONTACT_FORM . '"]' ); // Markup del plugin, con escape. ?>
		</div>

		<div class="contact-modal__done" data-contact-done hidden role="status">
			<p class="contact-modal__done-text" data-contact-done-text></p>
			<button type="button" class="wp-element-button" data-contact-close>Chiudi</button>
		</div>
	</dialog>
	<?php
}, 5 ); // Prima della priorita 20 a cui il plugin stampa il suo script.
