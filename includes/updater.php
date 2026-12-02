<?php
/**
 * עדכון אוטומטי מ-GitHub (ריפו ציבורי originalconcepts/oc-marketing-consent), כמו giorgio.
 *
 * שחרור = GitHub Release עם תגית vX.Y.Z ו-asset בשם oc-marketing-consent.zip (תיקייה oc-marketing-consent/ בפנים).
 * וורדפרס מציג את העדכון ומתקין אותו לבד (עדכון אוטומטי דלוק לתוסף הזה; אפשר לכבות בפילטר
 * ocmc_enable_auto_update).
 *
 * @package oc-marketing-consent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class OCMC_Updater {

	const REPO      = 'originalconcepts/oc-marketing-consent';
	const BASENAME  = 'oc-marketing-consent/oc-marketing-consent.php';
	const DIRNAME   = 'oc-marketing-consent';
	const CACHE_KEY = 'ocmc_gh_release';

	public static function init() {
		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'check' ) );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'fix_dir' ), 10, 4 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'flush' ), 10, 2 );
		add_filter( 'auto_update_plugin', array( __CLASS__, 'auto' ), 10, 2 );
	}

	/** הריליס האחרון: ['tag' => '1.1.0', 'zip' => url] או false. נשמר 6 שעות (15 דק' בכישלון). */
	private static function remote() {
		if ( empty( $_GET['force-check'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$c = get_site_transient( self::CACHE_KEY );
			if ( is_array( $c ) || 'none' === $c ) {
				return is_array( $c ) ? $c : false;
			}
		}
		$res = wp_remote_get( 'https://api.github.com/repos/' . self::REPO . '/releases/latest', array(
			'timeout' => 10,
			'headers' => array(
				'Accept'     => 'application/vnd.github+json',
				'User-Agent' => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . home_url(),
			),
		) );
		$body = is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res )
			? null : json_decode( (string) wp_remote_retrieve_body( $res ), true );
		$zip  = '';
		if ( is_array( $body ) && ! empty( $body['assets'] ) ) {
			foreach ( (array) $body['assets'] as $a ) {
				if ( isset( $a['name'], $a['browser_download_url'] ) && 'oc-marketing-consent.zip' === $a['name'] ) {
					$zip = $a['browser_download_url'];
				}
			}
		}
		if ( empty( $body['tag_name'] ) || '' === $zip ) {
			set_site_transient( self::CACHE_KEY, 'none', 15 * MINUTE_IN_SECONDS );
			return false;
		}
		$data = array( 'tag' => ltrim( (string) $body['tag_name'], 'vV' ), 'zip' => $zip );
		set_site_transient( self::CACHE_KEY, $data, 6 * HOUR_IN_SECONDS );
		return $data;
	}

	public static function check( $transient ) {
		if ( ! is_object( $transient ) ) {
			return $transient;
		}
		$r = self::remote();
		if ( ! $r ) {
			return $transient;
		}
		$row = (object) array(
			'slug'        => self::DIRNAME,
			'plugin'      => self::BASENAME,
			'new_version' => $r['tag'],
			'url'         => 'https://github.com/' . self::REPO,
			'package'     => $r['zip'],
		);
		if ( version_compare( $r['tag'], OCMC_VERSION, '>' ) ) {
			$transient->response[ self::BASENAME ] = $row;
		} else {
			$row->package = '';
			$transient->no_update[ self::BASENAME ] = $row;
		}
		return $transient;
	}

	/** אם ה-zip נפתח לתיקייה בשם אחר — להחזיר אותה לשם התוסף, כדי שההפעלה לא תאבד. */
	public static function fix_dir( $source, $remote_source, $upgrader, $args = array() ) {
		global $wp_filesystem;
		if ( empty( $args['plugin'] ) || self::BASENAME !== $args['plugin'] || ! $wp_filesystem ) {
			return $source;
		}
		$want = trailingslashit( $remote_source ) . self::DIRNAME . '/';
		if ( trailingslashit( $source ) === $want ) {
			return $source;
		}
		return $wp_filesystem->move( untrailingslashit( $source ), untrailingslashit( $want ) ) ? $want : $source;
	}

	public static function flush( $upgrader, $data ) {
		if ( isset( $data['type'] ) && 'plugin' === $data['type'] ) {
			delete_site_transient( self::CACHE_KEY );
		}
	}

	public static function auto( $update, $item ) {
		if ( is_object( $item ) && isset( $item->plugin ) && self::BASENAME === $item->plugin ) {
			return (bool) apply_filters( 'ocmc_enable_auto_update', true );
		}
		return $update;
	}
}
OCMC_Updater::init();
