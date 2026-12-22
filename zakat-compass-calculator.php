<?php
/**
 * Plugin Name:       Zakat Compass Calculator
 * Description:       A simple, private zakat calculator for your site. Add it to any page with the [zakat_compass] shortcode. All maths runs in the visitor's browser; nothing is sent anywhere.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Zakat Compass
 * Author URI:        https://myzakatcompass.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       zakat-compass-calculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ZCC_VERSION', '1.0.0' );
define( 'ZCC_URL', plugin_dir_url( __FILE__ ) );

/**
 * Register assets (only loaded when the shortcode is used).
 */
function zcc_register_assets() {
	wp_register_style( 'zcc-style', ZCC_URL . 'assets/zcc.css', array(), ZCC_VERSION );
	wp_register_script( 'zcc-script', ZCC_URL . 'assets/zcc.js', array(), ZCC_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'zcc_register_assets' );

/**
 * Output one number field.
 */
function zcc_field( $id, $label, $help = '' ) {
	$out  = '<div class="zcc-row">';
	$out .= '<label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
	$out .= '<input type="number" inputmode="decimal" min="0" step="any" id="' . esc_attr( $id ) . '" data-zcc="' . esc_attr( $id ) . '" value="">';
	if ( $help ) {
		$out .= '<span class="zcc-help">' . esc_html( $help ) . '</span>';
	}
	$out .= '</div>';
	return $out;
}

/**
 * Shortcode: [zakat_compass currency="PKR" nisab="silver"]
 */
function zcc_shortcode( $atts ) {
	static $count = 0;
	$count++;

	$atts = shortcode_atts(
		array(
			'currency' => 'PKR',
			'nisab'    => 'silver',
		),
		$atts,
		'zakat_compass'
	);

	$currency = substr( sanitize_text_field( $atts['currency'] ), 0, 6 );
	$nisab    = ( 'gold' === $atts['nisab'] ) ? 'gold' : 'silver';
	$p        = 'zcc' . $count . '-';

	wp_enqueue_style( 'zcc-style' );
	wp_enqueue_script( 'zcc-script' );

	$html  = '<div class="zcc-box" data-currency="' . esc_attr( $currency ) . '" role="region" aria-label="' . esc_attr__( 'Zakat calculator', 'zakat-compass-calculator' ) . '">';
	$html .= '<h3 class="zcc-title">' . esc_html__( 'Zakat Calculator', 'zakat-compass-calculator' ) . '</h3>';

	$html .= '<fieldset class="zcc-set"><legend>' . esc_html__( 'Today\'s prices (per gram)', 'zakat-compass-calculator' ) . '</legend>';
	$html .= zcc_field( $p . 'gold_price', __( 'Gold price per gram', 'zakat-compass-calculator' ) );
	$html .= zcc_field( $p . 'silver_price', __( 'Silver price per gram', 'zakat-compass-calculator' ) );
	$html .= '</fieldset>';

	$html .= '<fieldset class="zcc-set"><legend>' . esc_html__( 'What you own', 'zakat-compass-calculator' ) . '</legend>';
	$html .= zcc_field( $p . 'cash', __( 'Cash at home and in bank', 'zakat-compass-calculator' ) );
	$html .= '<div class="zcc-row"><label for="' . esc_attr( $p . 'unit' ) . '">' . esc_html__( 'Weight unit for gold and silver', 'zakat-compass-calculator' ) . '</label>';
	$html .= '<select id="' . esc_attr( $p . 'unit' ) . '" data-zcc="' . esc_attr( $p . 'unit' ) . '">';
	$html .= '<option value="gram">' . esc_html__( 'Grams', 'zakat-compass-calculator' ) . '</option>';
	$html .= '<option value="tola">' . esc_html__( 'Tola (11.664 g)', 'zakat-compass-calculator' ) . '</option>';
	$html .= '</select></div>';
	$html .= zcc_field( $p . 'gold', __( 'Gold you own', 'zakat-compass-calculator' ) );
	$html .= zcc_field( $p . 'silver', __( 'Silver you own', 'zakat-compass-calculator' ) );
	$html .= zcc_field( $p . 'business', __( 'Business stock (sale value)', 'zakat-compass-calculator' ) );
	$html .= zcc_field( $p . 'invest', __( 'Shares and investments', 'zakat-compass-calculator' ) );
	$html .= zcc_field( $p . 'owed', __( 'Money others owe you (likely to be paid)', 'zakat-compass-calculator' ) );
	$html .= '</fieldset>';

	$html .= '<fieldset class="zcc-set"><legend>' . esc_html__( 'What you owe', 'zakat-compass-calculator' ) . '</legend>';
	$html .= zcc_field( $p . 'debts', __( 'Debts and bills due now', 'zakat-compass-calculator' ) );
	$html .= '</fieldset>';

	$html .= '<div class="zcc-row"><label for="' . esc_attr( $p . 'nisab' ) . '">' . esc_html__( 'Nisab based on', 'zakat-compass-calculator' ) . '</label>';
	$html .= '<select id="' . esc_attr( $p . 'nisab' ) . '" data-zcc="' . esc_attr( $p . 'nisab' ) . '">';
	$html .= '<option value="silver"' . selected( $nisab, 'silver', false ) . '>' . esc_html__( 'Silver (612.36 g)', 'zakat-compass-calculator' ) . '</option>';
	$html .= '<option value="gold"' . selected( $nisab, 'gold', false ) . '>' . esc_html__( 'Gold (87.48 g)', 'zakat-compass-calculator' ) . '</option>';
	$html .= '</select></div>';

	$html .= '<button type="button" class="zcc-btn" data-prefix="' . esc_attr( $p ) . '">' . esc_html__( 'Calculate zakat', 'zakat-compass-calculator' ) . '</button>';
	$html .= '<div class="zcc-result" id="' . esc_attr( $p . 'result' ) . '" aria-live="polite"></div>';
	$html .= '<p class="zcc-note">' . esc_html__( 'Zakat is 2.5% of your net zakatable wealth once it reaches the nisab and a lunar year has passed. For special cases, please ask a scholar.', 'zakat-compass-calculator' ) . '</p>';

	if ( get_option( 'zcc_show_credit', 0 ) ) {
		$html .= '<p class="zcc-credit"><a href="' . esc_url( 'https://myzakatcompass.com/' ) . '">' . esc_html__( 'Powered by Zakat Compass', 'zakat-compass-calculator' ) . '</a></p>';
	}

	$html .= '</div>';
	return $html;
}
add_shortcode( 'zakat_compass', 'zcc_shortcode' );

/**
 * Settings: one checkbox for the optional credit link (off by default).
 */
function zcc_register_settings() {
	register_setting(
		'zcc_settings',
		'zcc_show_credit',
		array(
			'type'              => 'integer',
			'sanitize_callback' => 'absint',
			'default'           => 0,
		)
	);
}
add_action( 'admin_init', 'zcc_register_settings' );

function zcc_admin_menu() {
	add_options_page(
		__( 'Zakat Compass Calculator', 'zakat-compass-calculator' ),
		__( 'Zakat Calculator', 'zakat-compass-calculator' ),
		'manage_options',
		'zakat-compass-calculator',
		'zcc_settings_page'
	);
}
add_action( 'admin_menu', 'zcc_admin_menu' );

function zcc_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Zakat Compass Calculator', 'zakat-compass-calculator' ); ?></h1>
		<p><?php esc_html_e( 'Add the calculator to any page or post with this shortcode:', 'zakat-compass-calculator' ); ?> <code>[zakat_compass]</code></p>
		<p><?php esc_html_e( 'Options: currency="USD" changes the currency label, nisab="gold" uses the gold nisab by default.', 'zakat-compass-calculator' ); ?></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'zcc_settings' ); ?>
			<label>
				<input type="checkbox" name="zcc_show_credit" value="1" <?php checked( 1, (int) get_option( 'zcc_show_credit', 0 ) ); ?>>
				<?php esc_html_e( 'Show a small "Powered by Zakat Compass" link under the calculator (optional, off by default).', 'zakat-compass-calculator' ); ?>
			</label>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

function zcc_settings_link( $links ) {
	$links[] = '<a href="' . esc_url( admin_url( 'options-general.php?page=zakat-compass-calculator' ) ) . '">' . esc_html__( 'Settings', 'zakat-compass-calculator' ) . '</a>';
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'zcc_settings_link' );
