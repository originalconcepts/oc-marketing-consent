<?php
/**
 * עמוד הגדרות: WooCommerce ← דיוור והסכמות. אותם שדות כמו בתבנית Deliz (dcc_field_definitions),
 * נשמרים באופציה ocmc_settings.
 *
 * @package oc-marketing-consent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', function () {
	add_submenu_page(
		'woocommerce',
		'דיוור והסכמות',
		'דיוור והסכמות',
		'manage_woocommerce',
		'ocmc-settings',
		'ocmc_render_settings_page'
	);
}, 60 );

add_action( 'admin_init', function () {
	register_setting( 'ocmc', 'ocmc_settings', array(
		'type'              => 'array',
		'sanitize_callback' => 'ocmc_sanitize_settings',
	) );
} );

/** השדות שמוצגים בעמוד (בלי לשוניות ACF). */
function ocmc_fields() {
	$out = array();
	foreach ( dcc_field_definitions() as $f ) {
		if ( empty( $f['name'] ) || empty( $f['type'] ) || 'tab' === $f['type'] ) {
			continue;
		}
		$out[] = $f;
	}
	return apply_filters( 'ocmc_fields', $out );
}

function ocmc_sanitize_settings( $input ) {
	$input = is_array( $input ) ? $input : array();
	$out   = array();
	foreach ( ocmc_fields() as $f ) {
		$n = $f['name'];
		if ( 'true_false' === $f['type'] ) {
			$out[ $n ] = ! empty( $input[ $n ] ) ? 1 : 0;
		} elseif ( 'url' === $f['type'] ) {
			$out[ $n ] = isset( $input[ $n ] ) ? esc_url_raw( trim( wp_unslash( $input[ $n ] ) ) ) : '';
		} else {
			$out[ $n ] = isset( $input[ $n ] ) ? sanitize_text_field( wp_unslash( $input[ $n ] ) ) : '';
		}
	}
	return $out;
}

function ocmc_render_settings_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	?>
	<div class="wrap" dir="rtl">
		<h1>דיוור והסכמות</h1>
		<p>צ׳ק-בוקס אחד בקופה מאשר דיוור במייל וב-SMS; באזור האישי (פרטי חשבון) יש טוגל לכל ערוץ, כולל הסרה. כל שינוי נרשם ביומן ומוצג בפרופיל הלקוח. תוסף Giorgio מקבל ומעדכן את ההסכמה אוטומטית.</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'ocmc' ); ?>
			<table class="form-table" role="presentation">
			<?php foreach ( ocmc_fields() as $f ) :
				$n   = $f['name'];
				$id  = 'ocmc_' . $n;
				$key = 'ocmc_settings[' . $n . ']';
				?>
				<tr>
					<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $f['label'] ); ?></label></th>
					<td>
					<?php if ( 'true_false' === $f['type'] ) : ?>
						<input type="hidden" name="<?php echo esc_attr( $key ); ?>" value="0" />
						<label><input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>" value="1" <?php checked( dcc_opt_bool( $n, ! empty( $f['default_value'] ) ) ); ?> /> פעיל</label>
					<?php else : ?>
						<input type="<?php echo 'url' === $f['type'] ? 'url' : 'text'; ?>" class="large-text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( dcc_opt_text( $n, isset( $f['default_value'] ) ? (string) $f['default_value'] : '' ) ); ?>" />
					<?php endif; ?>
					<?php if ( ! empty( $f['instructions'] ) ) : ?>
						<p class="description"><?php echo esc_html( $f['instructions'] ); ?></p>
					<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
