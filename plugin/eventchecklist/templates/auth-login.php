<?php
/**
 * Login form.
 *
 * @package EventChecklist
 * @var array|null $flash
 */

defined( 'ABSPATH' ) || exit;

$redirect = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : ECL_Frontend::url(); // phpcs:ignore WordPress.Security.NonceVerification
?>
<div class="ecl ecl-auth">
	<div class="ecl-auth__wrap">
	<div class="ecl-auth__card">
		<a class="ecl-brand ecl-brand--dark" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo ecl_logo( 'light', 48 ); // phpcs:ignore ?></a>
		<h1><?php esc_html_e( 'Masuk ke akun Anda', 'eventchecklist' ); ?></h1>
		<p class="ecl-sub"><?php esc_html_e( 'Kelola timeline, desain, vendor, RAB, dan sponsor event dalam satu dashboard.', 'eventchecklist' ); ?></p>
		<?php
		$ecl_inv = ECL_Join::pending_invite();
		$ecl_iev = $ecl_inv ? ECL_Repo::event( $ecl_inv->event_id ) : null;
		if ( $ecl_iev ) :
			?>
			<div class="ecl-invite-banner" role="status"><?php echo ecl_icon( 'users' ); // phpcs:ignore ?><div><strong><?php echo esc_html( $ecl_iev->title ); ?></strong><span><?php esc_html_e( 'Masuk, dan Anda langsung bergabung ke event ini sesuai undangan.', 'eventchecklist' ); ?></span></div></div>
		<?php endif; ?>
		<?php if ( ! empty( $flash ) ) : ?><div class="ecl-flash ecl-flash--<?php echo esc_attr( $flash[1] ); ?>" role="alert"><?php echo esc_html( $flash[0] ); ?></div><?php endif; ?>
		<?php ecl_template( 'auth-social', array( 'register' => false ) ); ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ecl-form">
			<input type="hidden" name="action" value="ecl_login">
			<input type="hidden" name="redirect_to" value="<?php echo esc_attr( $redirect ); ?>">
			<?php wp_nonce_field( 'ecl_login', '_ecl_nonce' ); ?>
			<div class="ecl-field"><label for="l-log"><?php esc_html_e( 'Email atau username', 'eventchecklist' ); ?></label><input id="l-log" name="log" required autocomplete="username"></div>
			<div class="ecl-field"><label for="l-pwd"><?php esc_html_e( 'Kata sandi', 'eventchecklist' ); ?></label><input type="password" id="l-pwd" name="pwd" required autocomplete="current-password"></div>
			<div class="ecl-auth__row">
				<label class="ecl-check"><input type="checkbox" name="rememberme" value="1"> <span><?php esc_html_e( 'Ingat saya', 'eventchecklist' ); ?></span></label>
				<a href="#ecl-lost" data-ecl-toggle="#ecl-lost"><?php esc_html_e( 'Lupa kata sandi?', 'eventchecklist' ); ?></a>
			</div>
			<button class="ecl-btn ecl-btn--primary ecl-btn--block ecl-btn--lg" type="submit"><?php esc_html_e( 'Masuk', 'eventchecklist' ); ?></button>
		</form>
		<form id="ecl-lost" class="ecl-form ecl-lost" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" hidden>
			<input type="hidden" name="action" value="ecl_lostpass">
			<?php wp_nonce_field( 'ecl_lostpass', '_ecl_nonce' ); ?>
			<div class="ecl-field"><label for="l-lost"><?php esc_html_e( 'Email terdaftar', 'eventchecklist' ); ?></label><input type="email" id="l-lost" name="email" required></div>
			<button class="ecl-btn ecl-btn--block" type="submit"><?php esc_html_e( 'Kirim tautan reset', 'eventchecklist' ); ?></button>
		</form>
		<?php if ( ecl_opt( 'allow_register', 1 ) ) : ?>
			<p class="ecl-auth__alt"><?php esc_html_e( 'Belum punya akun?', 'eventchecklist' ); ?> <a href="<?php echo esc_url( ECL_Auth::page_url( 'register' ) ); ?>"><?php esc_html_e( 'Daftar gratis', 'eventchecklist' ); ?></a></p>
		<?php endif; ?>
	</div>
	<?php ecl_template( 'auth-aside', array( 'mode' => 'login' ) ); ?>
	</div>
</div>
