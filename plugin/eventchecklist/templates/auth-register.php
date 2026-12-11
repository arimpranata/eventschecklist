<?php
/**
 * Register form (email + Google/Facebook) with UU PDP notice.
 *
 * @package EventChecklist
 * @var array|null $flash
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="ecl ecl-auth">
	<div class="ecl-auth__card">
		<a class="ecl-brand ecl-brand--dark" href="<?php echo esc_url( home_url( '/' ) ); ?>"><span class="ecl-brand__mark"><?php echo ecl_icon( 'check' ); // phpcs:ignore ?></span><span><strong><?php esc_html_e( 'Event', 'eventchecklist' ); ?></strong><?php esc_html_e( 'Checklist', 'eventchecklist' ); ?></span></a>
		<h1><?php esc_html_e( 'Buat akun', 'eventchecklist' ); ?></h1>
		<p class="ecl-sub"><?php esc_html_e( 'Gabung ke tim event Anda. Admin event akan memberi akses sesuai peran.', 'eventchecklist' ); ?></p>
		<?php if ( ! empty( $flash ) ) : ?><div class="ecl-flash ecl-flash--<?php echo esc_attr( $flash[1] ); ?>" role="alert"><?php echo esc_html( $flash[0] ); ?></div><?php endif; ?>
		<?php if ( ! ecl_opt( 'allow_register', 1 ) ) : ?>
			<p><?php esc_html_e( 'Pendaftaran sedang ditutup. Hubungi administrator.', 'eventchecklist' ); ?></p>
		<?php else : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ecl-form" data-ecl-register>
			<input type="hidden" name="action" value="ecl_register">
			<?php wp_nonce_field( 'ecl_register', '_ecl_nonce' ); ?>
			<label class="ecl-check ecl-age">
				<input type="checkbox" name="pdp_consent_age" value="1" required data-ecl-age>
				<span><?php esc_html_e( 'Saya berusia 18 tahun atau lebih, atau telah mendapat persetujuan orang tua/wali untuk mendaftar.', 'eventchecklist' ); ?></span>
			</label>
			<?php ecl_template( 'auth-social', array( 'register' => true ) ); ?>
			<div class="ecl-field"><label for="r-name"><?php esc_html_e( 'Nama lengkap', 'eventchecklist' ); ?></label><input id="r-name" name="display_name" required autocomplete="name"></div>
			<div class="ecl-field"><label for="r-email"><?php esc_html_e( 'Email', 'eventchecklist' ); ?></label><input type="email" id="r-email" name="email" required autocomplete="email"></div>
			<div class="ecl-field"><label for="r-pass"><?php esc_html_e( 'Kata sandi', 'eventchecklist' ); ?></label><input type="password" id="r-pass" name="password" required minlength="8" autocomplete="new-password"><small class="ecl-help"><?php esc_html_e( 'Minimal 8 karakter.', 'eventchecklist' ); ?></small></div>
			<div class="ecl-hp" aria-hidden="true"><label>Website<input name="ecl_website" tabindex="-1" autocomplete="off"></label></div>
			<?php ECL_Privacy::notice( 'register', __( 'Daftar', 'eventchecklist' ) ); ?>
			<button class="ecl-btn ecl-btn--primary ecl-btn--block ecl-btn--lg" type="submit"><?php esc_html_e( 'Daftar', 'eventchecklist' ); ?></button>
		</form>
		<?php endif; ?>
		<p class="ecl-auth__alt"><?php esc_html_e( 'Sudah punya akun?', 'eventchecklist' ); ?> <a href="<?php echo esc_url( ECL_Auth::page_url( 'login' ) ); ?>"><?php esc_html_e( 'Masuk', 'eventchecklist' ); ?></a></p>
	</div>
</div>
