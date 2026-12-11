<?php
/**
 * Profile & privacy rights.
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

$u      = wp_get_current_user();
$muted  = (bool) get_user_meta( $u->ID, 'ecl_mute_email', true );
$linked = array();
foreach ( array( 'google' ) as $p ) {
	if ( get_user_meta( $u->ID, 'ecl_' . $p . '_id', true ) ) {
		$linked[] = ucfirst( $p );
	}
}
?>
<header class="ecl-head"><div><p class="ecl-eyebrow"><?php esc_html_e( 'Akun', 'eventchecklist' ); ?></p><h1><?php esc_html_e( 'Profil Saya', 'eventchecklist' ); ?></h1></div></header>
<div class="ecl-grid ecl-grid--detail">
	<form class="ecl-card ecl-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="ecl_profile">
		<?php wp_nonce_field( 'ecl_profile', '_ecl_nonce' ); ?>
		<div class="ecl-fields">
			<div class="ecl-field ecl-field--half"><label for="p-name"><?php esc_html_e( 'Nama tampilan', 'eventchecklist' ); ?></label><input id="p-name" name="display_name" value="<?php echo esc_attr( $u->display_name ); ?>" required></div>
			<div class="ecl-field ecl-field--half"><label for="p-email"><?php esc_html_e( 'Email', 'eventchecklist' ); ?></label><input id="p-email" value="<?php echo esc_attr( $u->user_email ); ?>" disabled></div>
			<div class="ecl-field"><label for="p-pass"><?php esc_html_e( 'Kata sandi baru (opsional)', 'eventchecklist' ); ?></label><input type="password" id="p-pass" name="new_password" minlength="8" autocomplete="new-password"></div>
			<label class="ecl-check ecl-field"><input type="checkbox" name="notify_email" value="1" <?php checked( ! $muted ); ?>><span><?php esc_html_e( 'Kirim email penugasan, komentar, dan pengingat deadline', 'eventchecklist' ); ?></span></label>
			<p class="ecl-field ecl-muted"><?php esc_html_e( 'Metode login:', 'eventchecklist' ); ?> <?php echo esc_html( $linked ? 'Email + ' . implode( ', ', $linked ) : 'Email' ); ?></p>
		</div>
		<div class="ecl-actions"><button class="ecl-btn ecl-btn--primary" type="submit"><?php esc_html_e( 'Simpan profil', 'eventchecklist' ); ?></button></div>
	</form>
	<aside class="ecl-stack">
		<section class="ecl-card">
			<h2 class="ecl-card__t"><?php esc_html_e( 'Hak atas data pribadi', 'eventchecklist' ); ?></h2>
			<p class="ecl-muted"><?php esc_html_e( 'Sesuai UU 27/2022 tentang Pelindungan Data Pribadi, Anda dapat meminta salinan atau penghapusan data. Permintaan dikonfirmasi lewat email dan diproses maksimal 3 × 24 jam.', 'eventchecklist' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ecl-stack ecl-stack--tight">
				<input type="hidden" name="action" value="ecl_privacy_request">
				<?php wp_nonce_field( 'ecl_privacy_request', '_ecl_nonce' ); ?>
				<button class="ecl-btn ecl-btn--block" name="request_type" value="export_personal_data"><?php echo ecl_icon( 'download' ); // phpcs:ignore ?> <?php esc_html_e( 'Minta salinan data saya', 'eventchecklist' ); ?></button>
				<button class="ecl-btn ecl-btn--block ecl-btn--ghost-danger" name="request_type" value="remove_personal_data" data-ecl-confirm-btn><?php echo ecl_icon( 'trash' ); // phpcs:ignore ?> <?php esc_html_e( 'Minta penghapusan data', 'eventchecklist' ); ?></button>
			</form>
			<p><a href="<?php echo esc_url( ECL_Privacy::policy_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Baca Kebijakan Privasi', 'eventchecklist' ); ?></a></p>
		</section>
		<?php
		$ecl_hist  = ECL_Log::rows( array( 'user_id' => $u->ID ), 40 );
		$ecl_types = ECL_Log::types();
		$ecl_hist  = array_slice(
			array_values(
				array_filter(
					$ecl_hist,
					static function ( $r ) {
						return in_array( $r->type, array( 'login', 'login_failed', 'logout' ), true );
					}
				)
			),
			0,
			8
		);
		?>
		<section class="ecl-card">
			<h2 class="ecl-card__t"><?php esc_html_e( 'Riwayat masuk akun', 'eventchecklist' ); ?></h2>
			<?php if ( ! $ecl_hist ) : ?>
				<p class="ecl-muted"><?php esc_html_e( 'Belum ada catatan.', 'eventchecklist' ); ?></p>
			<?php else : ?>
				<ul class="ecl-loginlog">
					<?php foreach ( $ecl_hist as $r ) : ?>
						<li class="is-<?php echo esc_attr( $r->type ); ?>">
							<strong><?php echo esc_html( $ecl_types[ $r->type ][0] ?? $r->type ); ?><?php echo $r->object ? ' · ' . esc_html( $r->object ) : ''; ?></strong>
							<small><?php echo esc_html( mysql2date( 'j M Y H:i', $r->created_at ) ); ?> · <?php echo esc_html( trim( $r->device . ' · ' . $r->ip, ' ·' ) ); ?></small>
						</li>
					<?php endforeach; ?>
				</ul>
				<p class="ecl-muted ecl-small"><?php esc_html_e( 'Tidak mengenali aktivitas ini? Ganti kata sandi dan hubungi admin.', 'eventchecklist' ); ?></p>
			<?php endif; ?>
		</section>
	</aside>
</div>
