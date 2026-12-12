<?php
/**
 * Register form (email + Google) with UU PDP notice.
 *
 * @package EventChecklist
 * @var array|null $flash
 */

defined( 'ABSPATH' ) || exit;

$invite    = ECL_Join::pending_invite();
$inv_event = $invite ? ECL_Repo::event( $invite->event_id ) : null;
$open      = $invite ? array() : ECL_Join::open_events();
$ev_roles  = ECL_Modules::event_roles();
?>
<div class="ecl ecl-auth">
	<div class="ecl-auth__wrap">
	<div class="ecl-auth__card">
		<a class="ecl-brand ecl-brand--dark" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo ecl_logo( 'light', 48 ); // phpcs:ignore ?></a>
		<h1><?php esc_html_e( 'Buat akun', 'eventchecklist' ); ?></h1>
		<?php if ( $inv_event ) : ?>
			<div class="ecl-invite-banner" role="status">
				<?php echo ecl_icon( 'users' ); // phpcs:ignore ?>
				<div>
					<strong><?php echo esc_html( $inv_event->title ); ?></strong>
					<span>
						<?php
						/* translators: %s role */
						printf( esc_html__( 'Anda diundang bergabung sebagai %s. Buat akun atau masuk, dan Anda langsung terdaftar di event ini.', 'eventchecklist' ), '<b>' . esc_html( $ev_roles[ $invite->role ] ?? $invite->role ) . '</b>' ); // phpcs:ignore WordPress.Security.EscapeOutput
						?>
					</span>
				</div>
			</div>
		<?php else : ?>
			<p class="ecl-sub"><?php esc_html_e( 'Gabung ke tim event Anda. Admin event akan memberi akses sesuai peran.', 'eventchecklist' ); ?></p>
		<?php endif; ?>
		<?php if ( ! empty( $flash ) ) : ?><div class="ecl-flash ecl-flash--<?php echo esc_attr( $flash[1] ); ?>" role="alert"><?php echo esc_html( $flash[0] ); ?></div><?php endif; ?>
		<?php if ( ! ecl_opt( 'allow_register', 1 ) ) : ?>
			<p><?php esc_html_e( 'Pendaftaran sedang ditutup. Hubungi administrator.', 'eventchecklist' ); ?></p>
		<?php else : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ecl-form" data-ecl-register>
			<input type="hidden" name="action" value="ecl_register">
			<?php wp_nonce_field( 'ecl_register', '_ecl_nonce' ); ?>
			<?php ecl_template( 'auth-social', array( 'register' => true ) ); ?>
			<div class="ecl-field"><label for="r-name"><?php esc_html_e( 'Nama lengkap', 'eventchecklist' ); ?></label><input id="r-name" name="display_name" required autocomplete="name"></div>
			<div class="ecl-field"><label for="r-email"><?php esc_html_e( 'Email', 'eventchecklist' ); ?></label><input type="email" id="r-email" name="email" required autocomplete="email"></div>
			<div class="ecl-field"><label for="r-pass"><?php esc_html_e( 'Kata sandi', 'eventchecklist' ); ?></label><input type="password" id="r-pass" name="password" required minlength="8" autocomplete="new-password"><small class="ecl-help"><?php esc_html_e( 'Minimal 8 karakter.', 'eventchecklist' ); ?></small></div>
			<?php if ( $open ) : ?>
			<details class="ecl-join-opt">
				<summary><?php esc_html_e( 'Ingin bergabung ke event tertentu? (opsional)', 'eventchecklist' ); ?></summary>
				<div class="ecl-field"><label for="r-ev"><?php esc_html_e( 'Event', 'eventchecklist' ); ?></label>
					<select id="r-ev" name="join_event"><option value="0">— <?php esc_html_e( 'Tidak sekarang', 'eventchecklist' ); ?> —</option>
						<?php foreach ( $open as $o ) : ?><option value="<?php echo (int) $o->id; ?>"><?php echo esc_html( $o->title . ( $o->start_date ? ' · ' . ecl_date( $o->start_date ) : '' ) ); ?></option><?php endforeach; ?>
					</select>
				</div>
				<div class="ecl-field"><label for="r-role"><?php esc_html_e( 'Bergabung sebagai', 'eventchecklist' ); ?></label>
					<select id="r-role" name="join_role"><?php foreach ( ECL_Join::request_roles() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
				</div>
				<div class="ecl-field"><label for="r-msg"><?php esc_html_e( 'Pesan untuk admin event', 'eventchecklist' ); ?></label><textarea id="r-msg" name="join_message" rows="2" maxlength="500" placeholder="<?php esc_attr_e( 'Contoh: Saya dari divisi Publikasi, diajak oleh Dimas.', 'eventchecklist' ); ?>"></textarea>
					<small class="ecl-help"><?php esc_html_e( 'Nama, email, peran, dan pesan ini dikirim ke Ketua/Admin event tersebut untuk ditinjau.', 'eventchecklist' ); ?></small></div>
			</details>
			<?php endif; ?>
			<div class="ecl-hp" aria-hidden="true"><label>Website<input name="ecl_website" tabindex="-1" autocomplete="off"></label></div>
			<?php ECL_Privacy::notice( 'register', __( 'Daftar', 'eventchecklist' ) ); ?>
			<p class="ecl-help ecl-adult"><?php esc_html_e( 'Layanan ini ditujukan untuk pengguna berusia 18 tahun ke atas.', 'eventchecklist' ); ?></p>
			<button class="ecl-btn ecl-btn--primary ecl-btn--block ecl-btn--lg" type="submit"><?php esc_html_e( 'Daftar', 'eventchecklist' ); ?></button>
		</form>
		<?php endif; ?>
		<p class="ecl-auth__alt"><?php esc_html_e( 'Sudah punya akun?', 'eventchecklist' ); ?> <a href="<?php echo esc_url( ECL_Auth::page_url( 'login' ) ); ?>"><?php echo $inv_event ? esc_html__( 'Masuk untuk bergabung', 'eventchecklist' ) : esc_html__( 'Masuk', 'eventchecklist' ); ?></a></p>
	</div>
	<?php ecl_template( 'auth-aside', array( 'mode' => 'register' ) ); ?>
	</div>
</div>
