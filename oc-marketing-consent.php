<?php
/**
 * Plugin Name: OC Marketing Consent
 * Description: הסכמה לדיוור לפי ערוץ (מייל / SMS) לאתרים שאינם על תבנית Deliz: צ׳ק-בוקס בקופה, טוגל לכל ערוץ באזור האישי, יומן (זמן, ערוץ, מקור, IP, דפדפן), עמודה וסינון בהזמנות ובמשתמשים. אותם נתונים כמו בתבנית Deliz — תוסף Giorgio קורא ומעדכן אותם (סנכרון דו-כיווני), ובאתרי Flashy ההסרה מסונכרנת גם מול Flashy.
 * Version: 1.1.0
 * Author: Original Concepts
 * Requires Plugins: woocommerce
 * Text Domain: oc-marketing-consent
 *
 * @package oc-marketing-consent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OCMC_VERSION', '1.1.0' );
define( 'OCMC_FILE', __FILE__ );

// עדכון אוטומטי מ-GitHub — לפני השומר של Deliz, כדי שגם אתר שעבר לתבנית יקבל גרסאות
require_once __DIR__ . '/includes/updater.php';

/*
 * תבנית Deliz כבר מכילה את המודול (inc/theme-checkout-consent.php, אותן פונקציות dcc_*).
 * שם התוסף לא נטען — אחרת שתי הגדרות של אותן פונקציות = שגיאה קריטית.
 */
if ( 'deliz-short' === get_template() || function_exists( 'dcc_consent_get' ) ) {
	return;
}

/*
 * ברירות מחדל לאתרים האלה: אישור דיוור פעיל (כבוי בתבנית Deliz עד שמדליקים); שורת תנאי השימוש שלנו כבויה —
 * לאתרים יש כבר שורת תקנון משלהם (woocommerce/checkout/terms.php), ולא רוצים שתיים.
 */
add_filter( 'ocmc_default', function ( $default, $name ) {
	if ( 'dcc_marketing_enabled' === $name ) {
		return true;
	}
	if ( 'dcc_terms_enabled' === $name ) {
		return false;
	}
	// טקסטים: באתר בעברית — הנוסח העברי של התבנית (אין קובץ תרגום לתוסף)
	if ( 0 === strpos( determine_locale(), 'he' ) ) {
		$he = array(
			'dcc_marketing_text' => 'אני מאשר/ת לקבל עדכונים על ההזמנה שלי ופרסומים שיווקיים מהאתר, אוכל להסיר את עצמי בכל שלב.',
			'dcc_terms_text'     => 'אני מסכימ/ה ל{terms} ול{privacy} של האתר',
			'dcc_terms_label'    => 'תנאי השימוש',
			'dcc_privacy_label'  => 'מדיניות הפרטיות',
		);
		if ( isset( $he[ $name ] ) ) {
			return $he[ $name ];
		}
	}
	return $default;
}, 5, 2 );

add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	require_once __DIR__ . '/includes/consent.php';
	require_once __DIR__ . '/includes/settings.php';
	require_once __DIR__ . '/includes/flashy.php';
}, 20 );
