<?php
/**
 * Social login buttons.
 *
 * @package EventChecklist
 * @var bool $register Register page.
 */

defined( 'ABSPATH' ) || exit;

$providers = ECL_Auth::enabled_providers();
if ( ! $providers ) {
	return;
}
$icons = array(
	'google'   => '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="#4285F4" d="M23.5 12.3c0-.8-.1-1.6-.2-2.3H12v4.4h6.5a5.6 5.6 0 0 1-2.4 3.6v3h3.9c2.2-2.1 3.5-5.1 3.5-8.7z"/><path fill="#34A853" d="M12 24c3.2 0 6-1.1 8-2.9l-3.9-3c-1.1.7-2.5 1.2-4.1 1.2-3.1 0-5.8-2.1-6.7-5H1.3v3.1A12 12 0 0 0 12 24z"/><path fill="#FBBC05" d="M5.3 14.3a7.2 7.2 0 0 1 0-4.6V6.6H1.3a12 12 0 0 0 0 10.8z"/><path fill="#EA4335" d="M12 4.8c1.8 0 3.3.6 4.6 1.8l3.4-3.4A12 12 0 0 0 1.3 6.6l4 3.1c.9-2.8 3.6-4.9 6.7-4.9z"/></svg>',
);
?>
<div class="ecl-social">
	<?php foreach ( $providers as $k => $p ) : ?>
		<a class="ecl-btn ecl-btn--social ecl-btn--block" href="<?php echo esc_url( ECL_Auth::start_url( $k ) ); ?>">
			<?php echo $icons[ $k ]; // phpcs:ignore ?>
			<?php /* translators: %s provider */ printf( esc_html__( 'Lanjutkan dengan %s', 'eventchecklist' ), esc_html( $p['label'] ) ); ?>
		</a>
	<?php endforeach; ?>
	<?php
	ECL_Privacy::info(
		__( 'Login Google: kami hanya menerima nama, email, dan ID akun Anda.', 'eventchecklist' ),
		'<p>' . esc_html__( 'Dengan Google, kami hanya menerima nama, alamat email, dan ID akun Google Anda untuk membuat atau masuk ke akun. Data akun diproses oleh Google LLC yang berada di luar negeri (UU 27/2022 Pasal 56). Kami tidak menerima kata sandi Google Anda dan tidak mengakses kontak, Drive, atau email Anda.', 'eventchecklist' ) . '</p>'
		. '<p>' . esc_html__( 'Dasar pemrosesan: pelaksanaan perjanjian penggunaan layanan (Pasal 20 ayat 2 huruf b). Anda dapat memutus tautan Google kapan saja melalui pengaturan akun Google, atau meminta penghapusan data melalui menu Profil.', 'eventchecklist' ) . '</p>'
	);
	?>
	<div class="ecl-or"><span><?php esc_html_e( 'atau dengan email', 'eventchecklist' ); ?></span></div>
</div>
