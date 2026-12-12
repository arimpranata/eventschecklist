<?php
/**
 * Helper functions.
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin option with default.
 *
 * @param string $key     Option key (without prefix).
 * @param mixed  $default Default value.
 * @return mixed
 */
function ecl_opt( $key, $default = '' ) {
	$opts = get_option( 'ecl_settings', array() );
	return ( is_array( $opts ) && isset( $opts[ $key ] ) && '' !== $opts[ $key ] ) ? $opts[ $key ] : $default;
}

/**
 * Format money (Rupiah).
 *
 * @param float $n Amount.
 * @return string
 */
function ecl_money( $n ) {
	return 'Rp ' . number_format( (float) $n, 0, ',', '.' );
}

/**
 * Format a date (Y-m-d) for display.
 *
 * @param string $date Date.
 * @param string $fmt  Format.
 * @return string
 */
function ecl_date( $date, $fmt = 'j M Y' ) {
	if ( empty( $date ) || '0000-00-00' === $date ) {
		return '—';
	}
	$ts = strtotime( $date );
	return $ts ? date_i18n( $fmt, $ts ) : '—';
}

/**
 * Today's date in site timezone (Y-m-d).
 *
 * @return string
 */
function ecl_today() {
	return current_time( 'Y-m-d' );
}

/**
 * Days between today and date (negative = past).
 *
 * @param string $date Date Y-m-d.
 * @return int|null
 */
function ecl_days_left( $date ) {
	if ( empty( $date ) ) {
		return null;
	}
	$a = new DateTime( ecl_today() );
	$b = new DateTime( $date );
	$d = (int) $a->diff( $b )->format( '%r%a' );
	return $d;
}

/**
 * Display name of a user.
 *
 * @param int $user_id User ID.
 * @return string
 */
function ecl_user_name( $user_id ) {
	if ( ! $user_id ) {
		return '—';
	}
	$u = get_userdata( (int) $user_id );
	return $u ? $u->display_name : '—';
}

/**
 * Initials avatar (no Gravatar request — avoids sending hashed emails to a third party).
 *
 * @param int    $user_id User ID.
 * @param string $name    Fallback name.
 * @return string HTML.
 */
function ecl_avatar( $user_id, $name = '' ) {
	if ( ! $name ) {
		$name = ecl_user_name( $user_id );
	}
	$parts    = preg_split( '/\s+/', trim( $name ) );
	$initials = '';
	foreach ( array_slice( (array) $parts, 0, 2 ) as $p ) {
		$initials .= function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $p, 0, 1 ) ) : strtoupper( substr( $p, 0, 1 ) );
	}
	$hue = abs( crc32( (string) $name ) ) % 360;
	return sprintf(
		'<span class="ecl-avatar" style="--h:%1$d" title="%2$s" aria-hidden="true">%3$s</span>',
		(int) $hue,
		esc_attr( $name ),
		esc_html( $initials ? $initials : '?' )
	);
}

/**
 * Status / generic badge.
 *
 * @param string $label Label.
 * @param string $color Hex color.
 * @return string
 */
function ecl_badge( $label, $color = '#64748b' ) {
	return sprintf( '<span class="ecl-badge" style="--c:%1$s">%2$s</span>', esc_attr( $color ), esc_html( $label ) );
}

/**
 * Progress bar HTML.
 *
 * @param int    $pct   Percent.
 * @param string $color Optional color.
 * @return string
 */
function ecl_bar( $pct, $color = '' ) {
	$pct = max( 0, min( 100, (int) $pct ) );
	$sty = '--w:' . $pct . '%' . ( $color ? ';--c:' . $color : '' );
	return '<span class="ecl-bar" role="progressbar" aria-valuenow="' . $pct . '" aria-valuemin="0" aria-valuemax="100" style="' . esc_attr( $sty ) . '"><span></span></span>';
}

/**
 * Small inline SVG icon set.
 *
 * @param string $name Icon key.
 * @return string
 */
function ecl_icon( $name ) {
	$paths = array(
		'timeline' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>',
		'design'   => '<path d="M12 22a10 10 0 1 1 10-10c0 2.8-2.2 4-4 4h-2a2 2 0 0 0-1 3.7A2 2 0 0 1 12 22z"/><circle cx="7.5" cy="10.5" r="1"/><circle cx="12" cy="7.5" r="1"/><circle cx="16.5" cy="10.5" r="1"/>',
		'file'     => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/>',
		'division' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
		'vendor'   => '<path d="M3 9l1.5-5h15L21 9"/><path d="M4 9v11h16V9"/><path d="M9 20v-6h6v6"/>',
		'team'     => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14.2A5 5 0 0 1 21.5 19"/>',
		'support'  => '<path d="M12 21s-7-4.4-9.3-9A5 5 0 0 1 12 6.6 5 5 0 0 1 21.3 12C19 16.6 12 21 12 21z"/>',
		'letter'   => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
		'budget'   => '<rect x="2" y="6" width="20" height="13" rx="2"/><circle cx="12" cy="12.5" r="2.5"/><path d="M6 6V4h12v2"/>',
		'sponsor'  => '<path d="M12 2l3 6.5 7 .8-5.2 4.8 1.4 7L12 17.6 5.8 21l1.4-7L2 9.3l7-.8z"/>',
		'home'     => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>',
		'report'   => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
		'users'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		'plus'     => '<path d="M12 5v14M5 12h14"/>',
		'edit'     => '<path d="M4 20h4L19 9l-4-4L4 16z"/>',
		'trash'    => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
		'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'alert'    => '<path d="M12 3l10 18H2z"/><path d="M12 10v4M12 17.5v.5"/>',
		'check'    => '<path d="M5 12l5 5 9-10"/>',
		'upload'   => '<path d="M12 16V4M6 10l6-6 6 6M4 20h16"/>',
		'download' => '<path d="M12 4v12M6 10l6 6 6-6M4 20h16"/>',
		'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
		'pin'      => '<path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>',
		'print'    => '<path d="M6 9V3h12v6M6 18H4v-7h16v7h-2M6 14h12v7H6z"/>',
		'logout'   => '<path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/>',
		'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
		'list'     => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
		'board'    => '<rect x="3" y="3" width="5" height="18" rx="1"/><rect x="10" y="3" width="5" height="12" rx="1"/><rect x="17" y="3" width="4" height="8" rx="1"/>',
		'gantt'    => '<path d="M3 5h8M7 12h10M12 19h9"/>',
		'search'   => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
		'link'     => '<path d="M10 14a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1 1"/><path d="M14 10a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1-1"/>',
		'menu'     => '<path d="M3 6h18M3 12h18M3 18h18"/>',
		'lock'     => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
		'shield'   => '<path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z"/>',
		'eye'      => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
	);
	$p = isset( $paths[ $name ] ) ? $paths[ $name ] : $paths['file'];
	return '<svg class="ecl-ico" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/**
 * Load a template from plugin (overridable from theme at /eventchecklist/{name}.php).
 *
 * @param string $name Template name without extension.
 * @param array  $vars Variables.
 */
function ecl_template( $name, array $vars = array() ) {
	$name  = sanitize_file_name( $name );
	$theme = locate_template( array( 'eventchecklist/' . $name . '.php' ) );
	$file  = $theme ? $theme : ECL_DIR . 'templates/' . $name . '.php';
	if ( ! file_exists( $file ) ) {
		return;
	}
	extract( $vars, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
	include $file;
}

/**
 * Notice version for privacy (UU PDP) texts — bump when the notice text changes.
 *
 * @return string
 */
function ecl_notice_version() {
	return (string) ecl_opt( 'notice_version', '2026-12-v2' );
}

/**
 * Brand logo <img> (light = dark text for light backgrounds, white = for dark backgrounds).
 *
 * @param string $variant light|white.
 * @param int    $height  Display height in px.
 * @return string
 */
function ecl_logo( $variant = 'light', $height = 40 ) {
	$base = 'white' === $variant ? 'logo-white' : 'logo';
	$src  = apply_filters( 'ecl_logo_url', ECL_URL . 'assets/img/' . $base . '-480.png', $variant );
	$src2 = apply_filters( 'ecl_logo_url_2x', ECL_URL . 'assets/img/' . $base . '-960.png', $variant );
	$w    = (int) round( $height * 480 / 130 );
	return sprintf(
		'<img class="ecl-logo" src="%1$s" srcset="%1$s 1x, %2$s 2x" width="%3$d" height="%4$d" alt="%5$s" decoding="async">',
		esc_url( $src ),
		esc_url( $src2 ),
		$w,
		(int) $height,
		esc_attr__( 'Event Check List', 'eventchecklist' )
	);
}
