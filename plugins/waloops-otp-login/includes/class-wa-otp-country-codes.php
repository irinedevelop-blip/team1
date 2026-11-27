<?php
/**
 * Static ISO-3166 country -> E.164 calling-code table backing the dial-code
 * selector next to every phone input (login/register/checkout and the CF7/
 * WPForms fields). Static on purpose — no IP-geolocation *API call*, no new
 * "External services" disclosure. The default selection is resolved
 * server-side by wa_otp_login_detect_visitor_country() from a CDN-supplied
 * geo header when one is present (no browser permission prompt, no request
 * to any third party), falling back to WooCommerce's base country and then
 * the site's own locale — the visitor can always override it. This mirrors
 * wqc_detect_visitor_country_result() in WALoops Quick Checkout
 * (class-wqc-country-codes.php); the front-end JS further improves on a weak
 * fallback using the browser's IANA timezone, same as that plugin's
 * applyTimezoneCountryGuess() (see otp-frontend.js).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @return array<int, array{iso: string, name: string, dial: string}> Sorted by name.
 */
function wa_otp_login_country_codes() {
	static $countries = null;

	if ( null !== $countries ) {
		return $countries;
	}

	$countries = array(
		array( 'iso' => 'AF', 'name' => 'Afghanistan', 'dial' => '93' ),
		array( 'iso' => 'AL', 'name' => 'Albania', 'dial' => '355' ),
		array( 'iso' => 'DZ', 'name' => 'Algeria', 'dial' => '213' ),
		array( 'iso' => 'AS', 'name' => 'American Samoa', 'dial' => '1684' ),
		array( 'iso' => 'AD', 'name' => 'Andorra', 'dial' => '376' ),
		array( 'iso' => 'AO', 'name' => 'Angola', 'dial' => '244' ),
		array( 'iso' => 'AI', 'name' => 'Anguilla', 'dial' => '1264' ),
		array( 'iso' => 'AG', 'name' => 'Antigua and Barbuda', 'dial' => '1268' ),
		array( 'iso' => 'AR', 'name' => 'Argentina', 'dial' => '54' ),
		array( 'iso' => 'AM', 'name' => 'Armenia', 'dial' => '374' ),
		array( 'iso' => 'AW', 'name' => 'Aruba', 'dial' => '297' ),
		array( 'iso' => 'AU', 'name' => 'Australia', 'dial' => '61' ),
		array( 'iso' => 'AT', 'name' => 'Austria', 'dial' => '43' ),
		array( 'iso' => 'AZ', 'name' => 'Azerbaijan', 'dial' => '994' ),
		array( 'iso' => 'BS', 'name' => 'Bahamas', 'dial' => '1242' ),
		array( 'iso' => 'BH', 'name' => 'Bahrain', 'dial' => '973' ),
		array( 'iso' => 'BD', 'name' => 'Bangladesh', 'dial' => '880' ),
		array( 'iso' => 'BB', 'name' => 'Barbados', 'dial' => '1246' ),
		array( 'iso' => 'BY', 'name' => 'Belarus', 'dial' => '375' ),
		array( 'iso' => 'BE', 'name' => 'Belgium', 'dial' => '32' ),
		array( 'iso' => 'BZ', 'name' => 'Belize', 'dial' => '501' ),
		array( 'iso' => 'BJ', 'name' => 'Benin', 'dial' => '229' ),
		array( 'iso' => 'BM', 'name' => 'Bermuda', 'dial' => '1441' ),
		array( 'iso' => 'BT', 'name' => 'Bhutan', 'dial' => '975' ),
		array( 'iso' => 'BO', 'name' => 'Bolivia', 'dial' => '591' ),
		array( 'iso' => 'BA', 'name' => 'Bosnia and Herzegovina', 'dial' => '387' ),
		array( 'iso' => 'BW', 'name' => 'Botswana', 'dial' => '267' ),
		array( 'iso' => 'BR', 'name' => 'Brazil', 'dial' => '55' ),
		array( 'iso' => 'IO', 'name' => 'British Indian Ocean Territory', 'dial' => '246' ),
		array( 'iso' => 'BN', 'name' => 'Brunei', 'dial' => '673' ),
		array( 'iso' => 'BG', 'name' => 'Bulgaria', 'dial' => '359' ),
		array( 'iso' => 'BF', 'name' => 'Burkina Faso', 'dial' => '226' ),
		array( 'iso' => 'BI', 'name' => 'Burundi', 'dial' => '257' ),
		array( 'iso' => 'KH', 'name' => 'Cambodia', 'dial' => '855' ),
		array( 'iso' => 'CM', 'name' => 'Cameroon', 'dial' => '237' ),
		array( 'iso' => 'CA', 'name' => 'Canada', 'dial' => '1' ),
		array( 'iso' => 'CV', 'name' => 'Cape Verde', 'dial' => '238' ),
		array( 'iso' => 'KY', 'name' => 'Cayman Islands', 'dial' => '1345' ),
		array( 'iso' => 'CF', 'name' => 'Central African Republic', 'dial' => '236' ),
		array( 'iso' => 'TD', 'name' => 'Chad', 'dial' => '235' ),
		array( 'iso' => 'CL', 'name' => 'Chile', 'dial' => '56' ),
		array( 'iso' => 'CN', 'name' => 'China', 'dial' => '86' ),
		array( 'iso' => 'CO', 'name' => 'Colombia', 'dial' => '57' ),
		array( 'iso' => 'KM', 'name' => 'Comoros', 'dial' => '269' ),
		array( 'iso' => 'CG', 'name' => 'Congo', 'dial' => '242' ),
		array( 'iso' => 'CD', 'name' => 'Congo (DRC)', 'dial' => '243' ),
		array( 'iso' => 'CK', 'name' => 'Cook Islands', 'dial' => '682' ),
		array( 'iso' => 'CR', 'name' => 'Costa Rica', 'dial' => '506' ),
		array( 'iso' => 'HR', 'name' => 'Croatia', 'dial' => '385' ),
		array( 'iso' => 'CU', 'name' => 'Cuba', 'dial' => '53' ),
		array( 'iso' => 'CY', 'name' => 'Cyprus', 'dial' => '357' ),
		array( 'iso' => 'CZ', 'name' => 'Czech Republic', 'dial' => '420' ),
		array( 'iso' => 'DK', 'name' => 'Denmark', 'dial' => '45' ),
		array( 'iso' => 'DJ', 'name' => 'Djibouti', 'dial' => '253' ),
		array( 'iso' => 'DM', 'name' => 'Dominica', 'dial' => '1767' ),
		array( 'iso' => 'DO', 'name' => 'Dominican Republic', 'dial' => '1809' ),
		array( 'iso' => 'EC', 'name' => 'Ecuador', 'dial' => '593' ),
		array( 'iso' => 'EG', 'name' => 'Egypt', 'dial' => '20' ),
		array( 'iso' => 'SV', 'name' => 'El Salvador', 'dial' => '503' ),
		array( 'iso' => 'GQ', 'name' => 'Equatorial Guinea', 'dial' => '240' ),
		array( 'iso' => 'ER', 'name' => 'Eritrea', 'dial' => '291' ),
		array( 'iso' => 'EE', 'name' => 'Estonia', 'dial' => '372' ),
		array( 'iso' => 'SZ', 'name' => 'Eswatini', 'dial' => '268' ),
		array( 'iso' => 'ET', 'name' => 'Ethiopia', 'dial' => '251' ),
		array( 'iso' => 'FJ', 'name' => 'Fiji', 'dial' => '679' ),
		array( 'iso' => 'FI', 'name' => 'Finland', 'dial' => '358' ),
		array( 'iso' => 'FR', 'name' => 'France', 'dial' => '33' ),
		array( 'iso' => 'GF', 'name' => 'French Guiana', 'dial' => '594' ),
		array( 'iso' => 'PF', 'name' => 'French Polynesia', 'dial' => '689' ),
		array( 'iso' => 'GA', 'name' => 'Gabon', 'dial' => '241' ),
		array( 'iso' => 'GM', 'name' => 'Gambia', 'dial' => '220' ),
		array( 'iso' => 'GE', 'name' => 'Georgia', 'dial' => '995' ),
		array( 'iso' => 'DE', 'name' => 'Germany', 'dial' => '49' ),
		array( 'iso' => 'GH', 'name' => 'Ghana', 'dial' => '233' ),
		array( 'iso' => 'GI', 'name' => 'Gibraltar', 'dial' => '350' ),
		array( 'iso' => 'GR', 'name' => 'Greece', 'dial' => '30' ),
		array( 'iso' => 'GL', 'name' => 'Greenland', 'dial' => '299' ),
		array( 'iso' => 'GD', 'name' => 'Grenada', 'dial' => '1473' ),
		array( 'iso' => 'GP', 'name' => 'Guadeloupe', 'dial' => '590' ),
		array( 'iso' => 'GU', 'name' => 'Guam', 'dial' => '1671' ),
		array( 'iso' => 'GT', 'name' => 'Guatemala', 'dial' => '502' ),
		array( 'iso' => 'GN', 'name' => 'Guinea', 'dial' => '224' ),
		array( 'iso' => 'GW', 'name' => 'Guinea-Bissau', 'dial' => '245' ),
		array( 'iso' => 'GY', 'name' => 'Guyana', 'dial' => '592' ),
		array( 'iso' => 'HT', 'name' => 'Haiti', 'dial' => '509' ),
		array( 'iso' => 'HN', 'name' => 'Honduras', 'dial' => '504' ),
		array( 'iso' => 'HK', 'name' => 'Hong Kong', 'dial' => '852' ),
		array( 'iso' => 'HU', 'name' => 'Hungary', 'dial' => '36' ),
		array( 'iso' => 'IS', 'name' => 'Iceland', 'dial' => '354' ),
		array( 'iso' => 'IN', 'name' => 'India', 'dial' => '91' ),
		array( 'iso' => 'ID', 'name' => 'Indonesia', 'dial' => '62' ),
		array( 'iso' => 'IR', 'name' => 'Iran', 'dial' => '98' ),
		array( 'iso' => 'IQ', 'name' => 'Iraq', 'dial' => '964' ),
		array( 'iso' => 'IE', 'name' => 'Ireland', 'dial' => '353' ),
		array( 'iso' => 'IL', 'name' => 'Israel', 'dial' => '972' ),
		array( 'iso' => 'IT', 'name' => 'Italy', 'dial' => '39' ),
		array( 'iso' => 'JM', 'name' => 'Jamaica', 'dial' => '1876' ),
		array( 'iso' => 'JP', 'name' => 'Japan', 'dial' => '81' ),
		array( 'iso' => 'JO', 'name' => 'Jordan', 'dial' => '962' ),
		array( 'iso' => 'KZ', 'name' => 'Kazakhstan', 'dial' => '7' ),
		array( 'iso' => 'KE', 'name' => 'Kenya', 'dial' => '254' ),
		array( 'iso' => 'KI', 'name' => 'Kiribati', 'dial' => '686' ),
		array( 'iso' => 'KW', 'name' => 'Kuwait', 'dial' => '965' ),
		array( 'iso' => 'KG', 'name' => 'Kyrgyzstan', 'dial' => '996' ),
		array( 'iso' => 'LA', 'name' => 'Laos', 'dial' => '856' ),
		array( 'iso' => 'LV', 'name' => 'Latvia', 'dial' => '371' ),
		array( 'iso' => 'LB', 'name' => 'Lebanon', 'dial' => '961' ),
		array( 'iso' => 'LS', 'name' => 'Lesotho', 'dial' => '266' ),
		array( 'iso' => 'LR', 'name' => 'Liberia', 'dial' => '231' ),
		array( 'iso' => 'LY', 'name' => 'Libya', 'dial' => '218' ),
		array( 'iso' => 'LI', 'name' => 'Liechtenstein', 'dial' => '423' ),
		array( 'iso' => 'LT', 'name' => 'Lithuania', 'dial' => '370' ),
		array( 'iso' => 'LU', 'name' => 'Luxembourg', 'dial' => '352' ),
		array( 'iso' => 'MO', 'name' => 'Macau', 'dial' => '853' ),
		array( 'iso' => 'MG', 'name' => 'Madagascar', 'dial' => '261' ),
		array( 'iso' => 'MW', 'name' => 'Malawi', 'dial' => '265' ),
		array( 'iso' => 'MY', 'name' => 'Malaysia', 'dial' => '60' ),
		array( 'iso' => 'MV', 'name' => 'Maldives', 'dial' => '960' ),
		array( 'iso' => 'ML', 'name' => 'Mali', 'dial' => '223' ),
		array( 'iso' => 'MT', 'name' => 'Malta', 'dial' => '356' ),
		array( 'iso' => 'MH', 'name' => 'Marshall Islands', 'dial' => '692' ),
		array( 'iso' => 'MQ', 'name' => 'Martinique', 'dial' => '596' ),
		array( 'iso' => 'MR', 'name' => 'Mauritania', 'dial' => '222' ),
		array( 'iso' => 'MU', 'name' => 'Mauritius', 'dial' => '230' ),
		array( 'iso' => 'MX', 'name' => 'Mexico', 'dial' => '52' ),
		array( 'iso' => 'FM', 'name' => 'Micronesia', 'dial' => '691' ),
		array( 'iso' => 'MD', 'name' => 'Moldova', 'dial' => '373' ),
		array( 'iso' => 'MC', 'name' => 'Monaco', 'dial' => '377' ),
		array( 'iso' => 'MN', 'name' => 'Mongolia', 'dial' => '976' ),
		array( 'iso' => 'ME', 'name' => 'Montenegro', 'dial' => '382' ),
		array( 'iso' => 'MS', 'name' => 'Montserrat', 'dial' => '1664' ),
		array( 'iso' => 'MA', 'name' => 'Morocco', 'dial' => '212' ),
		array( 'iso' => 'MZ', 'name' => 'Mozambique', 'dial' => '258' ),
		array( 'iso' => 'MM', 'name' => 'Myanmar', 'dial' => '95' ),
		array( 'iso' => 'NA', 'name' => 'Namibia', 'dial' => '264' ),
		array( 'iso' => 'NR', 'name' => 'Nauru', 'dial' => '674' ),
		array( 'iso' => 'NP', 'name' => 'Nepal', 'dial' => '977' ),
		array( 'iso' => 'NL', 'name' => 'Netherlands', 'dial' => '31' ),
		array( 'iso' => 'NC', 'name' => 'New Caledonia', 'dial' => '687' ),
		array( 'iso' => 'NZ', 'name' => 'New Zealand', 'dial' => '64' ),
		array( 'iso' => 'NI', 'name' => 'Nicaragua', 'dial' => '505' ),
		array( 'iso' => 'NE', 'name' => 'Niger', 'dial' => '227' ),
		array( 'iso' => 'NG', 'name' => 'Nigeria', 'dial' => '234' ),
		array( 'iso' => 'NU', 'name' => 'Niue', 'dial' => '683' ),
		array( 'iso' => 'KP', 'name' => 'North Korea', 'dial' => '850' ),
		array( 'iso' => 'MK', 'name' => 'North Macedonia', 'dial' => '389' ),
		array( 'iso' => 'MP', 'name' => 'Northern Mariana Islands', 'dial' => '1670' ),
		array( 'iso' => 'NO', 'name' => 'Norway', 'dial' => '47' ),
		array( 'iso' => 'OM', 'name' => 'Oman', 'dial' => '968' ),
		array( 'iso' => 'PK', 'name' => 'Pakistan', 'dial' => '92' ),
		array( 'iso' => 'PW', 'name' => 'Palau', 'dial' => '680' ),
		array( 'iso' => 'PS', 'name' => 'Palestine', 'dial' => '970' ),
		array( 'iso' => 'PA', 'name' => 'Panama', 'dial' => '507' ),
		array( 'iso' => 'PG', 'name' => 'Papua New Guinea', 'dial' => '675' ),
		array( 'iso' => 'PY', 'name' => 'Paraguay', 'dial' => '595' ),
		array( 'iso' => 'PE', 'name' => 'Peru', 'dial' => '51' ),
		array( 'iso' => 'PH', 'name' => 'Philippines', 'dial' => '63' ),
		array( 'iso' => 'PL', 'name' => 'Poland', 'dial' => '48' ),
		array( 'iso' => 'PT', 'name' => 'Portugal', 'dial' => '351' ),
		array( 'iso' => 'PR', 'name' => 'Puerto Rico', 'dial' => '1787' ),
		array( 'iso' => 'QA', 'name' => 'Qatar', 'dial' => '974' ),
		array( 'iso' => 'RE', 'name' => 'Réunion', 'dial' => '262' ),
		array( 'iso' => 'RO', 'name' => 'Romania', 'dial' => '40' ),
		array( 'iso' => 'RU', 'name' => 'Russia', 'dial' => '7' ),
		array( 'iso' => 'RW', 'name' => 'Rwanda', 'dial' => '250' ),
		array( 'iso' => 'WS', 'name' => 'Samoa', 'dial' => '685' ),
		array( 'iso' => 'SM', 'name' => 'San Marino', 'dial' => '378' ),
		array( 'iso' => 'ST', 'name' => 'São Tomé and Príncipe', 'dial' => '239' ),
		array( 'iso' => 'SA', 'name' => 'Saudi Arabia', 'dial' => '966' ),
		array( 'iso' => 'SN', 'name' => 'Senegal', 'dial' => '221' ),
		array( 'iso' => 'RS', 'name' => 'Serbia', 'dial' => '381' ),
		array( 'iso' => 'SC', 'name' => 'Seychelles', 'dial' => '248' ),
		array( 'iso' => 'SL', 'name' => 'Sierra Leone', 'dial' => '232' ),
		array( 'iso' => 'SG', 'name' => 'Singapore', 'dial' => '65' ),
		array( 'iso' => 'SK', 'name' => 'Slovakia', 'dial' => '421' ),
		array( 'iso' => 'SI', 'name' => 'Slovenia', 'dial' => '386' ),
		array( 'iso' => 'SB', 'name' => 'Solomon Islands', 'dial' => '677' ),
		array( 'iso' => 'SO', 'name' => 'Somalia', 'dial' => '252' ),
		array( 'iso' => 'ZA', 'name' => 'South Africa', 'dial' => '27' ),
		array( 'iso' => 'KR', 'name' => 'South Korea', 'dial' => '82' ),
		array( 'iso' => 'SS', 'name' => 'South Sudan', 'dial' => '211' ),
		array( 'iso' => 'ES', 'name' => 'Spain', 'dial' => '34' ),
		array( 'iso' => 'LK', 'name' => 'Sri Lanka', 'dial' => '94' ),
		array( 'iso' => 'KN', 'name' => 'St. Kitts and Nevis', 'dial' => '1869' ),
		array( 'iso' => 'LC', 'name' => 'St. Lucia', 'dial' => '1758' ),
		array( 'iso' => 'VC', 'name' => 'St. Vincent and the Grenadines', 'dial' => '1784' ),
		array( 'iso' => 'SD', 'name' => 'Sudan', 'dial' => '249' ),
		array( 'iso' => 'SR', 'name' => 'Suriname', 'dial' => '597' ),
		array( 'iso' => 'SE', 'name' => 'Sweden', 'dial' => '46' ),
		array( 'iso' => 'CH', 'name' => 'Switzerland', 'dial' => '41' ),
		array( 'iso' => 'SY', 'name' => 'Syria', 'dial' => '963' ),
		array( 'iso' => 'TW', 'name' => 'Taiwan', 'dial' => '886' ),
		array( 'iso' => 'TJ', 'name' => 'Tajikistan', 'dial' => '992' ),
		array( 'iso' => 'TZ', 'name' => 'Tanzania', 'dial' => '255' ),
		array( 'iso' => 'TH', 'name' => 'Thailand', 'dial' => '66' ),
		array( 'iso' => 'TL', 'name' => 'Timor-Leste', 'dial' => '670' ),
		array( 'iso' => 'TG', 'name' => 'Togo', 'dial' => '228' ),
		array( 'iso' => 'TO', 'name' => 'Tonga', 'dial' => '676' ),
		array( 'iso' => 'TT', 'name' => 'Trinidad and Tobago', 'dial' => '1868' ),
		array( 'iso' => 'TN', 'name' => 'Tunisia', 'dial' => '216' ),
		array( 'iso' => 'TR', 'name' => 'Turkey', 'dial' => '90' ),
		array( 'iso' => 'TM', 'name' => 'Turkmenistan', 'dial' => '993' ),
		array( 'iso' => 'TC', 'name' => 'Turks and Caicos Islands', 'dial' => '1649' ),
		array( 'iso' => 'TV', 'name' => 'Tuvalu', 'dial' => '688' ),
		array( 'iso' => 'UG', 'name' => 'Uganda', 'dial' => '256' ),
		array( 'iso' => 'UA', 'name' => 'Ukraine', 'dial' => '380' ),
		array( 'iso' => 'AE', 'name' => 'United Arab Emirates', 'dial' => '971' ),
		array( 'iso' => 'GB', 'name' => 'United Kingdom', 'dial' => '44' ),
		array( 'iso' => 'US', 'name' => 'United States', 'dial' => '1' ),
		array( 'iso' => 'UY', 'name' => 'Uruguay', 'dial' => '598' ),
		array( 'iso' => 'UZ', 'name' => 'Uzbekistan', 'dial' => '998' ),
		array( 'iso' => 'VU', 'name' => 'Vanuatu', 'dial' => '678' ),
		array( 'iso' => 'VA', 'name' => 'Vatican City', 'dial' => '39' ),
		array( 'iso' => 'VE', 'name' => 'Venezuela', 'dial' => '58' ),
		array( 'iso' => 'VN', 'name' => 'Vietnam', 'dial' => '84' ),
		array( 'iso' => 'VG', 'name' => 'Virgin Islands (British)', 'dial' => '1284' ),
		array( 'iso' => 'VI', 'name' => 'Virgin Islands (U.S.)', 'dial' => '1340' ),
		array( 'iso' => 'YE', 'name' => 'Yemen', 'dial' => '967' ),
		array( 'iso' => 'ZM', 'name' => 'Zambia', 'dial' => '260' ),
		array( 'iso' => 'ZW', 'name' => 'Zimbabwe', 'dial' => '263' ),
	);

	return $countries;
}

/**
 * Best-effort visitor country, with no browser permission prompt and no
 * outbound API call: reads whichever geo header the site's own CDN/proxy
 * already attaches to the request (Cloudflare's CF-IPCountry is by far the
 * most common on WordPress hosting, so it's checked first), then
 * WooCommerce's configured base country when WooCommerce is active, then the
 * site's own locale (e.g. 'en_ZA' -> 'ZA') — a real per-visitor signal beats
 * a per-site one, but a per-site one still beats a hardcoded guess.
 *
 * @return array{iso: string, source: string} source is 'header' (a real geo
 *              signal), 'base_country'/'site_locale' (weak, site-wide
 *              guesses), or 'default' (hardcoded 'US', nothing resolved).
 */
function wa_otp_login_detect_visitor_country_result() {
	static $resolved = null;
	if ( null !== $resolved ) {
		return $resolved;
	}

	$valid_isos = wp_list_pluck( wa_otp_login_country_codes(), 'iso' );

	// Common CDN/reverse-proxy geo headers — set by the edge network in front
	// of the site, not sent by the visitor's own browser, but still passed
	// through sanitize/validate before use like any other $_SERVER value.
	$geo_headers = array( 'HTTP_CF_IPCOUNTRY', 'HTTP_X_COUNTRY_CODE', 'HTTP_X_APPENGINE_COUNTRY', 'HTTP_X_VERCEL_IP_COUNTRY' );
	foreach ( $geo_headers as $header ) {
		if ( empty( $_SERVER[ $header ] ) ) {
			continue;
		}
		$iso = strtoupper( sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) ) );
		if ( in_array( $iso, $valid_isos, true ) ) {
			$resolved = array( 'iso' => $iso, 'source' => 'header' );
			return $resolved;
		}
	}

	if ( function_exists( 'WC' ) && WC()->countries ) {
		$base_country = WC()->countries->get_base_country();
		if ( $base_country && in_array( $base_country, $valid_isos, true ) ) {
			$resolved = array( 'iso' => $base_country, 'source' => 'base_country' );
			return $resolved;
		}
	}

	$locale_parts = explode( '_', get_locale() );
	$locale_iso   = strtoupper( end( $locale_parts ) );
	if ( in_array( $locale_iso, $valid_isos, true ) ) {
		$resolved = array( 'iso' => $locale_iso, 'source' => 'site_locale' );
		return $resolved;
	}

	$resolved = array( 'iso' => 'US', 'source' => 'default' );
	return $resolved;
}

/**
 * @return string ISO-3166 alpha-2 code — see wa_otp_login_detect_visitor_country_result().
 */
function wa_otp_login_detect_visitor_country() {
	return wa_otp_login_detect_visitor_country_result()['iso'];
}

/**
 * Renders the <select> of dial codes shared by every phone-input template
 * (login/register/checkout styles + the CF7/WPForms field widget). Kept as
 * one function so all four call sites stay in sync automatically.
 *
 * @param string $extra_class Additional class(es) for the style-specific input look (e.g. 'wa-otp-modern__input').
 * @param string $id          Optional element id, for call sites (like the admin quick-signup form) that need to target this exact select from JS.
 */
function wa_otp_login_render_country_select( $extra_class = '', $id = '', $default_country = '' ) {
	$classes = trim( 'wa-otp-country-code ' . $extra_class );
	// An explicit ISO (e.g. from a [wa_otp_verify country:SG] form-tag option)
	// wins over the auto-detected visitor country when it is a code we know.
	$default_country = strtoupper( (string) $default_country );
	$known           = $default_country && in_array( $default_country, wp_list_pluck( wa_otp_login_country_codes(), 'iso' ), true );
	$default         = $known ? $default_country : wa_otp_login_detect_visitor_country();
	$id_attr = $id ? ' id="' . esc_attr( $id ) . '"' : '';
	echo '<select' . $id_attr . ' class="' . esc_attr( $classes ) . '" aria-label="' . esc_attr__( 'Country code', 'waloops-otp-login' ) . '">';
	foreach ( wa_otp_login_country_codes() as $country ) {
		printf(
			'<option value="%1$s" data-iso="%2$s" title="%4$s" %3$s>+%1$s %2$s</option>',
			esc_attr( $country['dial'] ),
			esc_attr( $country['iso'] ),
			selected( $country['iso'], $default, false ),
			esc_attr( $country['name'] )
		);
	}
	echo '</select>';
}
