<?php
/**
 * Flashy (אתרים עם תוסף wp-flashy-marketing-automation פעיל):
 *  1. קופה: צ׳ק-בוקס הדיוור של Flashy (מסומן מראש בחלק מהאתרים) לא מוצג — יש אחד, שלנו. התשובה שלנו נמסרת
 *     ל-Flashy כאילו הלקוח סימן את התיבה שלו, כך שהזרימה של Flashy (יצירת איש קשר + רשימה) נשארת כמו שהיא.
 *  2. אתר → Flashy: הסרה/הצטרפות באזור האישי או מ-Giorgio מעדכנת את Flashy (הסרה משני הערוצים = חסימה גלובלית
 *     ב-Flashy; הסרה ממייל בלבד = יציאה מהרשימה; הצטרפות = הוספה לרשימה).
 *  3. Flashy → אתר: Webhook ‏contact_unsubscribed ‏(POST ‏/wp-json/ocmc/v1/flashy?k=…) — מאתרים את הלקוח לפי המייל
 *     ומסמנים "לא" בשני הערוצים (Flashy לא אומר מאיזה ערוץ הוסר); משם Giorgio מתעדכן דרך dcc_consent_set.
 *
 * @package oc-marketing-consent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const OCMC_FLASHY_API = 'https://api.flashy.app';

function ocmc_flashy_active() {
	return (bool) apply_filters( 'ocmc_flashy_active', defined( 'FLASHY_VERSION' ) || function_exists( 'flashy' ) || class_exists( 'Flashy' ) );
}

function ocmc_flashy_key() {
	return trim( (string) get_option( 'flashy_key', '' ) );
}

/** סוד לכתובת ה-Webhook (Flashy לא חותם על הבקשות). */
function ocmc_flashy_secret() {
	$s = (string) get_option( 'ocmc_flashy_secret', '' );
	if ( '' === $s ) {
		$s = wp_generate_password( 32, false, false );
		update_option( 'ocmc_flashy_secret', $s, false );
	}
	return $s;
}

function ocmc_flashy_webhook_url() {
	return add_query_arg( 'k', ocmc_flashy_secret(), rest_url( 'ocmc/v1/flashy' ) );
}

/** בקשה ל-API של Flashy. מחזיר מערך מפוענח או WP_Error. */
function ocmc_flashy_request( $method, $path, $body = null ) {
	$key = ocmc_flashy_key();
	if ( '' === $key ) {
		return new WP_Error( 'ocmc_flashy_no_key', 'Flashy API key missing' );
	}
	$args = array(
		'method'  => $method,
		'timeout' => 10,
		'headers' => array(
			'x-api-key'    => $key,
			'Content-Type' => 'application/json',
			'Accept'       => 'application/json',
		),
	);
	if ( null !== $body ) {
		$args['body'] = wp_json_encode( $body );
	}
	$res = wp_remote_request( OCMC_FLASHY_API . $path, $args );
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	$data = json_decode( (string) wp_remote_retrieve_body( $res ), true );
	if ( $code < 200 || $code >= 300 ) {
		return new WP_Error( 'ocmc_flashy_http', 'Flashy HTTP ' . $code, $data );
	}
	return is_array( $data ) ? $data : array();
}

function ocmc_flashy_log( $msg ) {
	$log   = get_option( 'ocmc_flashy_log', array() );
	$log   = is_array( $log ) ? $log : array();
	$log[] = gmdate( 'Y-m-d H:i:s' ) . ' ' . $msg;
	update_option( 'ocmc_flashy_log', array_slice( $log, -100 ), false );
}

if ( ! ocmc_flashy_active() ) {
	return;
}

/* ---------- 1. קופה: תיבה אחת ---------- */

/** מסיר את התיבה של Flashy מהקופה (בכל מקום שהיא נרשמה). */
function ocmc_flashy_remove_checkout_box() {
	global $wp_filter;
	foreach ( array( 'woocommerce_review_order_before_submit', 'woocommerce_after_order_notes', 'woocommerce_checkout_after_terms_and_conditions', 'woocommerce_checkout_before_terms_and_conditions', 'woocommerce_after_checkout_billing_form' ) as $hook ) {
		if ( empty( $wp_filter[ $hook ] ) ) {
			continue;
		}
		foreach ( $wp_filter[ $hook ]->callbacks as $prio => $cbs ) {
			foreach ( $cbs as $cb ) {
				$f = $cb['function'];
				if ( is_array( $f ) && isset( $f[1] ) && 'add_accept_marketing' === $f[1] ) {
					remove_action( $hook, $f, $prio );
				}
			}
		}
	}
}
add_action( 'wp_loaded', 'ocmc_flashy_remove_checkout_box', 99 );
add_action( 'woocommerce_review_order_before_submit', 'ocmc_flashy_remove_checkout_box', -1000 );
add_action( 'woocommerce_checkout_before_customer_details', 'ocmc_flashy_remove_checkout_box', -1000 );

/** התשובה שלנו = התשובה ל-Flashy (לפני ש-Flashy קורא את $_POST בסיום ההזמנה). */
add_action( 'woocommerce_checkout_process', function () {
	if ( ! dcc_opt_bool( 'dcc_marketing_enabled', true ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checked the checkout nonce.
	if ( ! empty( $_POST['dcc_marketing_consent'] ) ) {
		$_POST['flashy_accept_marketing'] = '1';
	} else {
		unset( $_POST['flashy_accept_marketing'] );
	}
}, 1 );

/* ---------- 2. אתר → Flashy ---------- */

add_action( 'deliz_marketing_consent_changed', function ( $user_id, $channel = '', $value = '', $source = '' ) {
	if ( 'flashy' === $source || 'checkout' === $source ) {
		return; // מ-Flashy עצמו — לא מחזירים; בקופה — הזרימה של Flashy כבר מטפלת
	}
	$user = get_userdata( (int) $user_id );
	if ( ! $user || ! is_email( $user->user_email ) ) {
		return;
	}
	$email = $user->user_email;
	$c     = dcc_consent_get( $user->ID );
	$list  = (string) get_option( 'flashy_list_id', '' );

	update_user_meta( $user->ID, 'flashy_accept_marketing', 'yes' === $c['email'] ? '1' : '' );

	if ( 'no' === $c['email'] && 'no' === $c['sms'] ) {
		$r = ocmc_flashy_request( 'POST', '/contact/' . rawurlencode( $email ) . '/block?primary_key=email' );
		ocmc_flashy_log( 'block ' . $user->ID . ' ' . ( is_wp_error( $r ) ? $r->get_error_message() : 'ok' ) );
		return;
	}
	if ( 'email' === $channel && '' !== $list ) {
		$on = 'yes' === $c['email'];
		$r  = ocmc_flashy_request( 'POST', '/contact?overwrite=true', array(
			'primary_key' => 'email',
			'contact'     => array(
				'email' => $email,
				'lists' => array( $list => $on ),
			),
		) );
		ocmc_flashy_log( ( $on ? 'subscribe ' : 'unsubscribe ' ) . $user->ID . ' ' . ( is_wp_error( $r ) ? $r->get_error_message() : 'ok' ) );
	}
}, 20, 4 );

/* ---------- 3. Flashy → אתר ---------- */

add_action( 'rest_api_init', function () {
	register_rest_route( 'ocmc/v1', '/flashy', array(
		'methods'             => 'POST',
		'permission_callback' => function ( WP_REST_Request $r ) {
			return hash_equals( ocmc_flashy_secret(), (string) $r->get_param( 'k' ) );
		},
		'callback'            => 'ocmc_flashy_webhook',
	) );
} );

/** לקוח לפי מייל: משתמש באותו מייל, אחרת לקוח עם אותו מייל חיוב. */
function ocmc_find_user_by_email( $email ) {
	$u = get_user_by( 'email', $email );
	if ( $u ) {
		return (int) $u->ID;
	}
	$ids = get_users( array(
		'meta_key'   => 'billing_email', // phpcs:ignore WordPress.DB.SlowDBQuery
		'meta_value' => $email,          // phpcs:ignore WordPress.DB.SlowDBQuery
		'fields'     => 'ID',
		'number'     => 1,
	) );
	return $ids ? (int) $ids[0] : 0;
}

function ocmc_flashy_webhook( WP_REST_Request $request ) {
	$events = $request->get_json_params();
	$events = is_array( $events ) ? $events : array();
	if ( isset( $events['event'] ) ) {
		$events = array( $events );
	}
	$done = 0;
	foreach ( $events as $ev ) {
		if ( ! is_array( $ev ) || ( $ev['event'] ?? '' ) !== 'contact_unsubscribed' || empty( $ev['contact_id'] ) ) {
			continue;
		}
		$c = ocmc_flashy_request( 'GET', '/contact/' . rawurlencode( (string) $ev['contact_id'] ) . '?primary_key=contact_id' );
		if ( is_wp_error( $c ) ) {
			ocmc_flashy_log( 'webhook lookup failed ' . $ev['contact_id'] . ' ' . $c->get_error_message() );
			continue;
		}
		$email = isset( $c['data']['email'] ) ? sanitize_email( $c['data']['email'] ) : '';
		$uid   = $email ? ocmc_find_user_by_email( $email ) : 0;
		if ( ! $uid ) {
			ocmc_flashy_log( 'webhook: no site customer for contact ' . $ev['contact_id'] );
			continue;
		}
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$extra = array( 'ip' => $ip, 'ua' => 'Flashy' );
		dcc_consent_set( $uid, 'email', 'no', 'flashy', 0, $extra );
		dcc_consent_set( $uid, 'sms', 'no', 'flashy', 0, $extra );
		update_user_meta( $uid, 'flashy_accept_marketing', '' );
		ocmc_flashy_log( 'webhook: unsubscribed user ' . $uid );
		$done++;
	}
	return new WP_REST_Response( array( 'ok' => true, 'updated' => $done ), 200 );
}
