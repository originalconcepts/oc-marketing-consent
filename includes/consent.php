<?php
/**
 * אישורי קופה (הגדרות אתר ← הגדרות קופה):
 *  - שורת "תנאי שימוש + מדיניות פרטיות" — צ'ק-בוקס חובה. קישורים אוטומטיים לעמוד
 *    התקנון של WooCommerce ולעמוד מדיניות הפרטיות של וורדפרס (או URL ידני בהגדרות).
 *  - שורת "אישור דיוור" — צ'ק-בוקס רשות; הצגה / סימון-אוטומטי / טקסט נשלטים בהגדרות.
 * שני האישורים נשמרים על ההזמנה (+ חותמת זמן); אישור הדיוור נשמר גם על הלקוח.
 * ניהול: עמודה + פילטר ברשימת ההזמנות (legacy + HPOS), שדה בפרופיל הלקוח,
 * ופילטר "מי אישר" ברשימת המשתמשים.
 * השדות רשומים מקוד (acf_add_local_field_group) כדי שיגיעו לכל האתרים בריליס.
 *
 * @package oc-marketing-consent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ============================================================
 * 1) הגדרות — לשוניות בתוך הקבוצה הקיימת "הגדרות קופה"
 *    (מוזרקות דרך התשתית ב-inc/theme-acf-injected-tabs.php, כדי שלא תיווצר
 *     קופסה שנייה עם אותה כותרת בעמוד "הגדרות אתר")
 * ============================================================ */

/** הגדרת שדות אישורי הקופה. */
function dcc_field_definitions(): array {
	$cond_terms = array( array( array( 'field' => 'field_dcc_terms_enabled', 'operator' => '==', 'value' => '1' ) ) );
	$cond_mkt   = array( array( array( 'field' => 'field_dcc_mkt_enabled', 'operator' => '==', 'value' => '1' ) ) );

	return array(

		/* ---- טאב: תנאי שימוש ופרטיות ---- */
		array( 'key' => 'field_dcc_tab_terms', 'label' => 'תנאי שימוש ופרטיות', 'type' => 'tab', 'placement' => 'top' ),

		array(
			'key'          => 'field_dcc_terms_enabled',
			'name'         => 'dcc_terms_enabled',
			'label'        => 'הצגת שורת אישור תנאי שימוש ומדיניות פרטיות',
			'type'         => 'true_false',
			'ui'           => 1,
			'ui_on_text'   => 'פעיל',
			'ui_off_text'  => 'כבוי',
			'default_value'=> 1,
			'instructions' => 'צ׳ק-בוקס חובה בקופה — הלקוח חייב לאשר כדי להשלים הזמנה.',
		),
		array(
			'key'           => 'field_dcc_terms_text',
			'name'          => 'dcc_terms_text',
			'label'         => 'טקסט האישור',
			'type'          => 'text',
			'default_value' => 'אני מסכימ/ה ל{terms} ו{privacy} של האתר',
			'instructions'  => 'שילבו {terms} ו-{privacy} כמצייני-מיקום לקישורים.',
			'conditional_logic' => $cond_terms,
		),
		array(
			'key' => 'field_dcc_terms_label', 'name' => 'dcc_terms_label', 'label' => 'טקסט הקישור לתנאי השימוש',
			'type' => 'text', 'default_value' => 'תנאי השימוש', 'conditional_logic' => $cond_terms,
		),
		array(
			'key' => 'field_dcc_privacy_label', 'name' => 'dcc_privacy_label', 'label' => 'טקסט הקישור למדיניות הפרטיות',
			'type' => 'text', 'default_value' => 'מדיניות הפרטיות', 'conditional_logic' => $cond_terms,
		),
		array(
			'key' => 'field_dcc_terms_url', 'name' => 'dcc_terms_url', 'label' => 'קישור לתנאי שימוש (רשות)',
			'type' => 'url', 'instructions' => 'ריק = עמוד התקנון של WooCommerce אוטומטית.', 'conditional_logic' => $cond_terms,
		),
		array(
			'key' => 'field_dcc_privacy_url', 'name' => 'dcc_privacy_url', 'label' => 'קישור למדיניות פרטיות (רשות)',
			'type' => 'url', 'instructions' => 'ריק = עמוד מדיניות הפרטיות של וורדפרס אוטומטית.', 'conditional_logic' => $cond_terms,
		),

		/* ---- טאב: אישור דיוור ---- */
		array( 'key' => 'field_dcc_tab_mkt', 'label' => 'אישור דיוור', 'type' => 'tab', 'placement' => 'top' ),

		array(
			'key'          => 'field_dcc_mkt_enabled',
			'name'         => 'dcc_marketing_enabled',
			'label'        => 'הצגת שורת אישור דיוור בקופה',
			'type'         => 'true_false',
			'ui'           => 1,
			'ui_on_text'   => 'פעיל',
			'ui_off_text'  => 'כבוי',
			'default_value'=> 0,
		),
		array(
			'key'          => 'field_dcc_mkt_default',
			'name'         => 'dcc_marketing_default_checked',
			'label'        => 'סימון אוטומטי של הצ׳ק-בוקס',
			'type'         => 'true_false',
			'ui'           => 1,
			'ui_on_text'   => 'מסומן',
			'ui_off_text'  => 'לא מסומן',
			'default_value'=> 0,
			'instructions' => '⚠️ לפי חוק הספאם (סעיף 30א) ו-GDPR, אישור דיוור אמור להיות opt-in אקטיבי. סימון-מראש עלול לפסול את ההסכמה משפטית.',
			'conditional_logic' => $cond_mkt,
		),
		array(
			'key'           => 'field_dcc_mkt_text',
			'name'          => 'dcc_marketing_text',
			'label'         => 'טקסט אישור הדיוור',
			'type'          => 'text',
			'default_value' => 'אני מאשר/ת לקבל עדכונים על ההזמנה שלי ופרסומים שיווקיים מהאתר, אוכל להסיר את עצמי בכל שלב.',
			'conditional_logic' => $cond_mkt,
		),
	);
}


/* ============================================================
 * 2) קריאת הגדרות (עם ברירות-מחדל בטוחות גם לפני שמירה ידנית)
 * ============================================================ */
function dcc_opt_bool( $name, $default = false ) {
	$o = get_option( 'ocmc_settings', array() );
	if ( is_array( $o ) && array_key_exists( $name, $o ) && '' !== $o[ $name ] ) {
		return (bool) $o[ $name ];
	}
	return (bool) apply_filters( 'ocmc_default', $default, $name );
}
function dcc_opt_text( $name, $default = '' ) {
	$o = get_option( 'ocmc_settings', array() );
	if ( is_array( $o ) && isset( $o[ $name ] ) && is_string( $o[ $name ] ) && '' !== $o[ $name ] ) {
		return $o[ $name ];
	}
	return (string) apply_filters( 'ocmc_default', $default, $name );
}
function dcc_terms_url() {
	$u = dcc_opt_text( 'dcc_terms_url', '' );
	if ( $u ) {
		return $u;
	}
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		$p = wc_get_page_permalink( 'terms' );
		if ( $p && false === strpos( $p, 'page_id=0' ) ) {
			return $p;
		}
	}
	return '';
}
function dcc_privacy_url() {
	$u = dcc_opt_text( 'dcc_privacy_url', '' );
	if ( $u ) {
		return $u;
	}
	$p = function_exists( 'get_privacy_policy_url' ) ? get_privacy_policy_url() : '';
	return $p ? $p : '';
}
/** בונה את משפט התנאים עם קישורים בטוחים. */
function dcc_terms_sentence_html() {
	$text    = dcc_opt_text( 'dcc_terms_text', __( 'I agree to the {terms} and {privacy} of the site', 'oc-marketing-consent' ) );
	$t_label = dcc_opt_text( 'dcc_terms_label', __( 'Terms of use', 'oc-marketing-consent' ) );
	$p_label = dcc_opt_text( 'dcc_privacy_label', __( 'Privacy policy', 'oc-marketing-consent' ) );
	$t_url   = dcc_terms_url();
	$p_url   = dcc_privacy_url();

	$t_link = $t_url
		? '<a href="' . esc_url( $t_url ) . '" target="_blank" rel="noopener nofollow">' . esc_html( $t_label ) . '</a>'
		: esc_html( $t_label );
	$p_link = $p_url
		? '<a href="' . esc_url( $p_url ) . '" target="_blank" rel="noopener nofollow">' . esc_html( $p_label ) . '</a>'
		: esc_html( $p_label );

	$html = esc_html( $text );
	$html = str_replace( array( '{terms}', '{privacy}' ), array( $t_link, $p_link ), $html );
	return $html;
}

/* ============================================================
 * 3) רינדור בקופה (קלאסי) — מעל כפתור "בצע הזמנה"
 * ============================================================ */
add_action( 'woocommerce_review_order_before_submit', 'dcc_render_checkout_consents', 20 );
/* לקוח מחובר שרשום לדיוור (מייל או SMS) — לא שואלים אותו שוב בקופה. מי שלא רשום (ענה "לא", או הסיר את עצמו
 * באזור האישי / ב-SMS) רואה את הצ׳ק-בוקס שוב בכל הזמנה (George, 19/11). */
function dcc_customer_already_answered_marketing() {
	if ( ! is_user_logged_in() ) {
		return false;
	}
	$c = dcc_consent_get( get_current_user_id() );
	return 'yes' === $c['email'] || 'yes' === $c['sms'];
}

/* ============================================================
 * הסכמה לדיוור — שני ערוצים (מייל, SMS) + תיעוד (George, 19/11)
 * בקופה צ׳ק-בוקס אחד = שני הערוצים; באזור האישי טוגל לכל ערוץ; giorgio יכול לעדכן (הסרה ב-SMS).
 * user meta: _dcc_consent_email / _dcc_consent_sms ('yes'|'no'), _dcc_marketing_consent = 'yes' אם אחד מהם
 * (לתאימות: עמודה וסינון בניהול, ותוסף giorgio), _dcc_consent_log = יומן (זמן, ערוץ, ערך, מקור, IP, דפדפן).
 * ============================================================ */

/** מצב ההסכמה של לקוח. לקוח מלפני הפיצול — שני הערוצים לפי התשובה הכללית. */
function dcc_consent_get( $user_id ) {
	$old = (string) get_user_meta( $user_id, '_dcc_marketing_consent', true );
	$e   = (string) get_user_meta( $user_id, '_dcc_consent_email', true );
	$m   = (string) get_user_meta( $user_id, '_dcc_consent_sms', true );
	return array(
		'email' => '' !== $e ? $e : $old,
		'sms'   => '' !== $m ? $m : $old,
	);
}

/** מקור הפעולה לתיעוד: כתובת IP ודפדפן של הבקשה הנוכחית. */
function dcc_consent_request_meta() {
	$ip = class_exists( 'WC_Geolocation' ) ? WC_Geolocation::get_ip_address() : ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 200 ) : '';
	return array( 'ip' => $ip, 'ua' => $ua );
}

/**
 * קובע ערוץ (email|sms) ללקוח ומתעד. $source: checkout | account | giorgio | admin. לא עושה כלום כשאין שינוי.
 * מפעיל deliz_marketing_consent_changed( $user_id, $channel, $value, $source ) — תוסף giorgio שולח משם.
 */
function dcc_consent_set( $user_id, $channel, $value, $source, $order_id = 0, $extra = array() ) {
	$user_id = (int) $user_id;
	if ( ! $user_id || ! in_array( $channel, array( 'email', 'sms' ), true ) ) {
		return false;
	}
	$value = 'yes' === $value ? 'yes' : 'no';
	$cur   = dcc_consent_get( $user_id );
	if ( $cur[ $channel ] === $value && '' !== (string) get_user_meta( $user_id, '_dcc_consent_' . $channel, true ) ) {
		return false;
	}
	$now = current_time( 'mysql' );
	update_user_meta( $user_id, '_dcc_consent_' . $channel, $value );
	$cur[ $channel ] = $value;
	$overall         = ( 'yes' === $cur['email'] || 'yes' === $cur['sms'] ) ? 'yes' : 'no';
	update_user_meta( $user_id, '_dcc_marketing_consent', $overall );
	update_user_meta( $user_id, '_dcc_marketing_consent_time', $now );
	$req = isset( $extra['ip'] ) ? $extra : dcc_consent_request_meta();
	$log = get_user_meta( $user_id, '_dcc_consent_log', true );
	$log = is_array( $log ) ? $log : array();
	$log[] = array(
		'time'    => $now,
		'channel' => $channel,
		'value'   => $value,
		'source'  => (string) $source,
		'ip'      => isset( $req['ip'] ) ? (string) $req['ip'] : '',
		'ua'      => isset( $req['ua'] ) ? (string) $req['ua'] : '',
		'order'   => (int) $order_id,
	);
	update_user_meta( $user_id, '_dcc_consent_log', array_slice( $log, -100 ) );
	do_action( 'deliz_marketing_consent_changed', $user_id, $channel, $value, (string) $source );
	return true;
}

/**
 * מצב צ׳ק-בוקס בקופה: ווקומרס מצייר מחדש את אזור התשלום בכל עדכון קופה (update_order_review) — בלי זה
 * סימון של הלקוח היה נעלם כשמשנים שיטת משלוח/תשלום. null = ציור ראשון (משתמשים בברירת המחדל).
 */
function dcc_posted_checked( $name ) {
	static $pd = null;
	if ( null === $pd ) {
		$pd = array();
		if ( isset( $_POST['post_data'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only UI state.
			parse_str( wp_unslash( $_POST['post_data'] ), $pd ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing
		}
	}
	if ( empty( $pd['dcc_rendered'] ) ) {
		return null;
	}
	return ! empty( $pd[ $name ] );
}

/* "אני חבר מועדון" עבר לתוסף giorgio (OC_Giorgio_Club_Member, 1.13.0, 21/11) — עובד שם בכל אתר עם giorgio. */

function dcc_render_checkout_consents() {
	echo '<input type="hidden" name="dcc_rendered" value="1" />';
	static $printed_css = false;
	if ( ! $printed_css ) {
		$printed_css = true;
		echo '<style>.dcc-consent{margin:6px 0!important;line-height:1.45;font-size:13px}.dcc-consent label.checkbox{display:flex;align-items:flex-start;gap:8px;font-weight:400}.dcc-consent input.input-checkbox{margin:3px 0 0}.dcc-consent a{text-decoration:underline}</style>';
	}

	if ( dcc_opt_bool( 'dcc_terms_enabled', true ) ) {
		echo '<p class="form-row dcc-consent dcc-terms validate-required">';
		echo '<label class="checkbox">';
		echo '<input type="checkbox" class="input-checkbox" name="dcc_terms_consent" id="dcc_terms_consent" value="1"' . checked( dcc_posted_checked( 'dcc_terms_consent' ), true, false ) . ' />';
		echo '<span>' . dcc_terms_sentence_html() . '&nbsp;<abbr class="required" title="שדה חובה">*</abbr></span>';
		echo '</label></p>';
	}

	if ( dcc_opt_bool( 'dcc_marketing_enabled', false ) && ! dcc_customer_already_answered_marketing() ) {
		$was     = dcc_posted_checked( 'dcc_marketing_consent' );
		$checked = ( null === $was ? dcc_opt_bool( 'dcc_marketing_default_checked', false ) : $was ) ? ' checked="checked"' : '';
		$mtext   = dcc_opt_text( 'dcc_marketing_text', __( 'I agree to receive updates about my order and marketing messages from the site; I can unsubscribe at any time.', 'oc-marketing-consent' ) );
		echo '<p class="form-row dcc-consent dcc-marketing">';
		echo '<label class="checkbox">';
		echo '<input type="checkbox" class="input-checkbox" name="dcc_marketing_consent" id="dcc_marketing_consent" value="1"' . $checked . ' />';
		echo '<span>' . esc_html( $mtext ) . '</span>';
		echo '</label></p>';
	}
}

/* כשהשורה החדשה פעילה — מסתירים את שורת התנאים המובנית של WooCommerce
 * ("קראתי ואני מסכים…", נטענת מ-checkout/terms.php) כדי שלא תהיה כפילות.
 * ההסתרה מבטלת גם את הוולידציה המובנית — הצ׳ק-בוקס שלנו (חובה) תופס את מקומה. */
add_filter( 'woocommerce_checkout_show_terms', function ( $show ) {
	return dcc_opt_bool( 'dcc_terms_enabled', true ) ? false : $show;
} );

/* ============================================================
 * 4) ולידציה — התנאים חובה
 * ============================================================ */
add_action( 'woocommerce_checkout_process', 'dcc_validate_checkout_consents' );
function dcc_validate_checkout_consents() {
	if ( dcc_opt_bool( 'dcc_terms_enabled', true ) && empty( $_POST['dcc_terms_consent'] ) ) {
		wc_add_notice( __( 'יש לאשר את תנאי השימוש ומדיניות הפרטיות כדי להשלים את ההזמנה.', 'oc-marketing-consent' ), 'error' );
	}
}

/* ============================================================
 * 5) שמירה על ההזמנה + על הלקוח
 * ============================================================ */
add_action( 'woocommerce_checkout_create_order', 'dcc_save_consents_to_order', 20, 2 );
function dcc_save_consents_to_order( $order, $data ) {
	$now = current_time( 'mysql' );

	if ( dcc_opt_bool( 'dcc_terms_enabled', true ) ) {
		$order->update_meta_data( '_dcc_terms_consent', 'yes' );
		$order->update_meta_data( '_dcc_terms_consent_time', $now );
	}

	if ( dcc_opt_bool( 'dcc_marketing_enabled', false ) ) {
		$uid = $order->get_customer_id();
		$req = dcc_consent_request_meta();
		if ( dcc_customer_already_answered_marketing() ) {
			// התיבה לא הוצגה (הלקוח רשום) — ההזמנה נושאת את המצב השמור שלו
			$c = dcc_consent_get( get_current_user_id() );
		} else {
			$mk = ! empty( $_POST['dcc_marketing_consent'] ) ? 'yes' : 'no'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$c  = array( 'email' => $mk, 'sms' => $mk );
			if ( $uid ) {
				// מזהה ההזמנה עוד לא קיים כאן (woocommerce_checkout_create_order) — מקור "checkout"
				dcc_consent_set( $uid, 'email', $mk, 'checkout', 0, $req );
				dcc_consent_set( $uid, 'sms', $mk, 'checkout', 0, $req );
			}
		}
		$overall = ( 'yes' === $c['email'] || 'yes' === $c['sms'] ) ? 'yes' : 'no';
		$order->update_meta_data( '_dcc_marketing_consent', $overall );
		$order->update_meta_data( '_dcc_consent_email', 'yes' === $c['email'] ? 'yes' : 'no' );
		$order->update_meta_data( '_dcc_consent_sms', 'yes' === $c['sms'] ? 'yes' : 'no' );
		$order->update_meta_data( '_dcc_marketing_consent_time', $now );
		$order->update_meta_data( '_dcc_marketing_consent_ip', $req['ip'] );
		$order->update_meta_data( '_dcc_marketing_consent_ua', $req['ua'] );
	}
}

/* ============================================================
 * 6) תצוגה בעמוד ההזמנה בניהול
 * ============================================================ */
add_action( 'woocommerce_admin_order_data_after_billing_address', 'dcc_admin_order_display' );
function dcc_admin_order_display( $order ) {
	$terms = $order->get_meta( '_dcc_terms_consent' );
	$mk    = $order->get_meta( '_dcc_marketing_consent' );
	echo '<div class="dcc-order-consents" style="clear:both;margin-top:10px;padding-top:6px;border-top:1px solid #eee;">';
	echo '<p style="margin:4px 0;"><strong>אישור תנאים ופרטיות:</strong> '
		. ( 'yes' === $terms ? '<span style="color:#1d7c2a;">✓ אושר</span>' : '—' )
		. ' <small style="color:#888;">' . esc_html( $order->get_meta( '_dcc_terms_consent_time' ) ) . '</small></p>';
	if ( '' !== $mk ) {
		$ch  = static function ( $v ) {
			return 'yes' === $v ? '<span style="color:#1d7c2a;">✓</span>' : '<span style="color:#a00;">✗</span>';
		};
		$em  = (string) $order->get_meta( '_dcc_consent_email' );
		$sm  = (string) $order->get_meta( '_dcc_consent_sms' );
		$ip  = (string) $order->get_meta( '_dcc_marketing_consent_ip' );
		echo '<p style="margin:4px 0;"><strong>אישור דיוור:</strong> '
			. ( 'yes' === $mk ? '<span style="color:#1d7c2a;">✓ מאושר</span>' : '<span style="color:#a00;">✗ לא מאושר</span>' )
			. ( '' !== $em ? ' &nbsp;מייל ' . $ch( $em ) . ' &nbsp;SMS ' . $ch( $sm ) : '' )
			. ' <small style="color:#888;">' . esc_html( $order->get_meta( '_dcc_marketing_consent_time' ) ) . ( '' !== $ip ? ' · IP ' . esc_html( $ip ) : '' ) . '</small></p>';
	}
	echo '</div>';
}

/* ============================================================
 * 7) עמודת "אישור דיוור" ברשימת ההזמנות (legacy + HPOS)
 * ============================================================ */
function dcc_orders_add_column( $cols ) {
	$new = array();
	foreach ( $cols as $k => $v ) {
		$new[ $k ] = $v;
		if ( 'order_status' === $k ) {
			$new['dcc_marketing'] = 'אישור דיוור';
		}
	}
	if ( ! isset( $new['dcc_marketing'] ) ) {
		$new['dcc_marketing'] = 'אישור דיוור';
	}
	return $new;
}
add_filter( 'manage_edit-shop_order_columns', 'dcc_orders_add_column', 20 );                 // legacy
add_filter( 'manage_woocommerce_page_wc-orders_columns', 'dcc_orders_add_column', 20 );       // HPOS

function dcc_orders_render_cell( $order ) {
	$mk = $order ? $order->get_meta( '_dcc_marketing_consent' ) : '';
	if ( 'yes' === $mk ) {
		echo '<span style="color:#1d7c2a;font-weight:700;" title="מאושר דיוור">✓</span>';
	} elseif ( 'no' === $mk ) {
		echo '<span style="color:#a00;" title="לא מאושר דיוור">✗</span>';
	} else {
		echo '<span style="color:#bbb;">—</span>';
	}
}
add_action( 'manage_shop_order_posts_custom_column', function ( $col, $post_id ) {              // legacy
	if ( 'dcc_marketing' === $col ) {
		dcc_orders_render_cell( wc_get_order( $post_id ) );
	}
}, 20, 2 );
add_action( 'manage_woocommerce_page_wc-orders_custom_column', function ( $col, $order ) {      // HPOS
	if ( 'dcc_marketing' === $col ) {
		dcc_orders_render_cell( $order );
	}
}, 20, 2 );

/* ---- פילטר "אישור דיוור" מעל רשימת ההזמנות ---- */
function dcc_orders_filter_dropdown() {
	$val = isset( $_GET['dcc_marketing_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['dcc_marketing_filter'] ) ) : '';
	echo '<select name="dcc_marketing_filter" style="max-width:170px;">';
	echo '<option value="">כל ההזמנות</option>';
	echo '<option value="yes"' . selected( $val, 'yes', false ) . '>מאושר דיוור</option>';
	echo '<option value="no"' . selected( $val, 'no', false ) . '>לא מאושר דיוור</option>';
	echo '</select>';
}
add_action( 'restrict_manage_posts', function () {                                              // legacy
	global $typenow;
	if ( 'shop_order' === $typenow ) {
		dcc_orders_filter_dropdown();
	}
} );
add_action( 'woocommerce_order_list_table_restrict_manage_orders', function () {                // HPOS
	dcc_orders_filter_dropdown();
} );
add_filter( 'request', function ( $vars ) {                                                     // legacy query
	global $typenow;
	if ( 'shop_order' === $typenow && ! empty( $_GET['dcc_marketing_filter'] ) ) {
		$vars['meta_key']     = '_dcc_marketing_consent';
		$vars['meta_value']   = sanitize_text_field( wp_unslash( $_GET['dcc_marketing_filter'] ) );
		$vars['meta_compare'] = '=';
	}
	return $vars;
} );
add_filter( 'woocommerce_order_list_table_prepare_items_query_args', function ( $args ) {       // HPOS query
	if ( ! empty( $_GET['dcc_marketing_filter'] ) ) {
		$args['meta_query']   = isset( $args['meta_query'] ) ? $args['meta_query'] : array();
		$args['meta_query'][] = array(
			'key'   => '_dcc_marketing_consent',
			'value' => sanitize_text_field( wp_unslash( $_GET['dcc_marketing_filter'] ) ),
		);
	}
	return $args;
} );

/* ============================================================
 * 8) בפרופיל הלקוח בניהול: מצב לכל ערוץ + יומן ההסכמות (קריאה בלבד — שינוי רק דרך הלקוח / giorgio, כדי
 *    שכל שינוי יתועד)
 * ============================================================ */
function dcc_admin_user_consent_box( $user ) {
	if ( ! current_user_can( 'edit_users' ) ) {
		return;
	}
	$c   = dcc_consent_get( $user->ID );
	$lbl = static function ( $v ) {
		return 'yes' === $v ? '✓ מאושר' : ( 'no' === $v ? '✗ לא מאושר' : '—' );
	};
	$src = array( 'checkout' => 'קופה', 'account' => 'אזור אישי', 'giorgio' => 'giorgio', 'admin' => 'ניהול' );
	echo '<h2>אישור דיוור</h2><table class="form-table"><tr><th>מייל</th><td>' . esc_html( $lbl( $c['email'] ) ) . '</td></tr><tr><th>SMS</th><td>' . esc_html( $lbl( $c['sms'] ) ) . '</td></tr>';
	$log = get_user_meta( $user->ID, '_dcc_consent_log', true );
	if ( is_array( $log ) && $log ) {
		echo '<tr><th>יומן</th><td><table class="widefat striped" style="max-width:760px"><thead><tr><th>זמן</th><th>ערוץ</th><th>ערך</th><th>מקור</th><th>IP</th><th>הזמנה</th></tr></thead><tbody>';
		foreach ( array_reverse( array_slice( $log, -20 ) ) as $e ) {
			echo '<tr><td>' . esc_html( $e['time'] ) . '</td><td>' . esc_html( 'sms' === $e['channel'] ? 'SMS' : 'מייל' ) . '</td><td>' . esc_html( $lbl( $e['value'] ) ) . '</td><td>' . esc_html( $src[ $e['source'] ] ?? $e['source'] ) . '</td><td>' . esc_html( $e['ip'] ) . '</td><td>' . ( ! empty( $e['order'] ) ? '#' . (int) $e['order'] : '' ) . '</td></tr>';
		}
		echo '</tbody></table></td></tr>';
	}
	echo '</table>';
}
add_action( 'show_user_profile', 'dcc_admin_user_consent_box', 30 );
add_action( 'edit_user_profile', 'dcc_admin_user_consent_box', 30 );

/* ============================================================
 * 9) פילטר "מי אישר דיוור" ברשימת המשתמשים
 * ============================================================ */
add_action( 'restrict_manage_users', function ( $which ) {
	if ( 'top' !== $which ) {
		return;
	}
	$val = isset( $_GET['dcc_mkt'] ) ? sanitize_text_field( wp_unslash( $_GET['dcc_mkt'] ) ) : '';
	echo '<select name="dcc_mkt" style="float:none;margin:0 4px;">';
	echo '<option value="">אישור דיוור: הכל</option>';
	echo '<option value="yes"' . selected( $val, 'yes', false ) . '>מאושר דיוור</option>';
	echo '<option value="no"' . selected( $val, 'no', false ) . '>לא מאושר דיוור</option>';
	echo '</select>';
	submit_button( 'סנן', 'button', 'dcc_filter_users', false );
} );
add_filter( 'pre_get_users', function ( $query ) {
	global $pagenow;
	if ( ! is_admin() || 'users.php' !== $pagenow || empty( $_GET['dcc_mkt'] ) ) {
		return;
	}
	$mq   = (array) $query->get( 'meta_query' );
	$mq[] = array( 'key' => '_dcc_marketing_consent', 'value' => sanitize_text_field( wp_unslash( $_GET['dcc_mkt'] ) ) );
	$query->set( 'meta_query', $mq );
} );


/* ============================================================
 * אזור אישי › פרטי החשבון: "עדכונים ודיוור" — טוגל למייל וטוגל ל-SMS (George, 19/11)
 * אחרי כתובת האימייל ולפני שינוי הסיסמה (woocommerce_edit_account_form_fields), מופרד מהשדות.
 * ============================================================ */
/* תבניות ישנות (meat / zano) מדפיסות רק את woocommerce_edit_account_form — נרשמים לשניהם, מוצג פעם אחת. */
add_action( 'woocommerce_edit_account_form', 'ocmc_account_consent_fields', 5 );
add_action( 'woocommerce_edit_account_form_fields', 'ocmc_account_consent_fields' );
function ocmc_account_consent_fields() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	if ( ! dcc_opt_bool( 'dcc_marketing_enabled', false ) ) {
		return;
	}
	$c  = dcc_consent_get( get_current_user_id() );
	$he = 0 === strpos( determine_locale(), 'he' );
	$row = static function ( $name, $on, $title, $sub ) {
		return '<label class="dcc-acc__row"><span class="dcc-acc__txt"><strong>' . esc_html( $title ) . '</strong><small>' . esc_html( $sub ) . '</small></span>'
			. '<input type="hidden" name="' . esc_attr( $name ) . '" value="0" />'
			. '<input type="checkbox" class="dcc-acc__input" role="switch" name="' . esc_attr( $name ) . '" value="1"' . checked( $on, true, false ) . ' />'
			. '<span class="dcc-acc__switch" aria-hidden="true"></span></label>';
	};
	echo '<style>
.dcc-acc{clear:both;margin:28px 0;padding:22px 0;border-block:1px solid #e6e3de}
.dcc-acc__title{margin:0 0 4px;padding:0;font-size:17px;font-weight:700;line-height:1.3}
.dcc-acc__intro{margin:0 0 14px;font-size:13px;color:#6b6760}
.dcc-acc__row{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:12px 0;cursor:pointer}
.dcc-acc__row+.dcc-acc__row{border-top:1px solid #f0ede8}
.dcc-acc__txt{display:flex;flex-direction:column;gap:2px}
.dcc-acc__txt small{font-size:12px;color:#6b6760}
.dcc-acc__input{position:absolute;opacity:0;width:1px;height:1px}
.dcc-acc__switch{position:relative;flex:0 0 46px;width:46px;height:26px;border-radius:999px;background:#d6d2cb;transition:background .2s}
.dcc-acc__switch::after{content:"";position:absolute;top:3px;inset-inline-start:3px;width:20px;height:20px;border-radius:50%;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.25);transition:transform .2s}
.dcc-acc__input:checked+.dcc-acc__switch{background:var(--color-primary,#1c1c1c)}
.dcc-acc__input:checked+.dcc-acc__switch::after{transform:translateX(20px)}
.rtl .dcc-acc__input:checked+.dcc-acc__switch::after,[dir=rtl] .dcc-acc__input:checked+.dcc-acc__switch::after{transform:translateX(-20px)}
.dcc-acc__input:focus-visible+.dcc-acc__switch{outline:2px solid var(--color-primary,#1c1c1c);outline-offset:2px}
@media (prefers-reduced-motion:reduce){.dcc-acc__switch,.dcc-acc__switch::after{transition:none}}
</style>';
	echo '<div class="dcc-acc" role="group" aria-labelledby="dcc-acc-title"><h3 class="dcc-acc__title" id="dcc-acc-title">' . esc_html( $he ? 'עדכונים ודיוור' : 'Updates and newsletter' ) . '</h3>';
	echo '<p class="dcc-acc__intro">' . esc_html( $he ? 'מבצעים, מוצרים חדשים והטבות. עדכונים על הזמנות שביצעתם יישלחו תמיד.' : 'Offers, new products and benefits. Updates about your orders are always sent.' ) . '</p>';
	echo $row( 'dcc_consent_email', 'yes' === $c['email'], $he ? 'דיוור במייל' : 'Email', $he ? 'לכתובת האימייל שבחשבון' : 'To your account email' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
	echo $row( 'dcc_consent_sms', 'yes' === $c['sms'], $he ? 'דיוור ב-SMS' : 'SMS', $he ? 'למספר הטלפון שבחשבון' : 'To your account phone' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '<input type="hidden" name="dcc_consent_present" value="1" /></div>';
}

add_action( 'woocommerce_save_account_details', function ( $user_id ) {
	if ( ! dcc_opt_bool( 'dcc_marketing_enabled', false ) || empty( $_POST['dcc_consent_present'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checked its nonce.
		return;
	}
	foreach ( array( 'email', 'sms' ) as $ch ) {
		if ( isset( $_POST[ 'dcc_consent_' . $ch ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			dcc_consent_set( $user_id, $ch, '1' === (string) wp_unslash( $_POST[ 'dcc_consent_' . $ch ] ) ? 'yes' : 'no', 'account' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}
	}
} );
