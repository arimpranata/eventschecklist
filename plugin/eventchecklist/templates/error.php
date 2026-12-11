<?php
/**
 * Error / no access.
 *
 * @package EventChecklist
 * @var string $message
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="ecl-empty ecl-empty--page">
	<?php echo ecl_icon( 'alert' ); // phpcs:ignore ?>
	<h1><?php esc_html_e( 'Tidak dapat dibuka', 'eventchecklist' ); ?></h1>
	<p><?php echo esc_html( isset( $message ) ? $message : '' ); ?></p>
	<a class="ecl-btn" href="<?php echo esc_url( ECL_Frontend::url() ); ?>"><?php esc_html_e( 'Kembali ke Dashboard', 'eventchecklist' ); ?></a>
</section>
