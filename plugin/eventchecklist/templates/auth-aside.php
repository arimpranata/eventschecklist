<?php
/**
 * Side panel of the login / register pages: what the app does, the public
 * demo, and the privacy policy.
 *
 * @package EventChecklist
 * @var string $mode login|register
 */

defined( 'ABSPATH' ) || exit;

$demo   = ECL_Demo::showcase();
$points = array(
	array( 'timeline', __( 'Timeline & Gantt', 'eventchecklist' ), __( 'Jadwal H-60 sampai LPJ, geser bar untuk ubah tanggal.', 'eventchecklist' ) ),
	array( 'design', __( 'Daftar desain', 'eventchecklist' ), __( 'Brief, revisi, approval, dan file final siap cetak.', 'eventchecklist' ) ),
	array( 'budget', __( 'RAB & sponsor', 'eventchecklist' ), __( 'Rencana vs realisasi dan pipeline sponsor.', 'eventchecklist' ) ),
	array( 'users', __( 'Peran & jabatan', 'eventchecklist' ), __( 'Setiap orang hanya membuka menu yang perlu.', 'eventchecklist' ) ),
);
?>
<aside class="ecl-auth__aside" aria-label="<?php esc_attr_e( 'Tentang aplikasi', 'eventchecklist' ); ?>">
	<p class="ecl-auth__kicker"><?php echo 'register' === $mode ? esc_html__( 'Gratis untuk panitia & EO', 'eventchecklist' ) : esc_html__( 'Selamat datang kembali', 'eventchecklist' ); ?></p>
	<h2><?php esc_html_e( 'Semua persiapan event dalam satu dashboard.', 'eventchecklist' ); ?></h2>
	<ul class="ecl-auth__points">
		<?php foreach ( $points as $pt ) : ?>
			<li><span><?php echo ecl_icon( $pt[0] ); // phpcs:ignore ?></span><div><strong><?php echo esc_html( $pt[1] ); ?></strong><small><?php echo esc_html( $pt[2] ); ?></small></div></li>
		<?php endforeach; ?>
	</ul>
	<?php if ( $demo ) : ?>
		<div class="ecl-auth__demo">
			<small><?php esc_html_e( 'Lihat dulu tanpa daftar', 'eventchecklist' ); ?></small>
			<?php foreach ( $demo as $d ) : ?>
				<a href="<?php echo esc_url( $d['url'] ); ?>" style="--ev:<?php echo esc_attr( $d['event']->color ); ?>"><span><?php echo esc_html( $d['event']->title ); ?></span><b><?php echo (int) $d['pct']; ?>%</b></a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<p class="ecl-auth__legal"><?php echo ecl_icon( 'lock' ); // phpcs:ignore ?> <span><?php esc_html_e( 'Data Anda diproses sesuai UU 27/2022.', 'eventchecklist' ); ?> <a href="<?php echo esc_url( ECL_Privacy::policy_url() ); ?>"><?php esc_html_e( 'Kebijakan Privasi', 'eventchecklist' ); ?></a></span></p>
</aside>
