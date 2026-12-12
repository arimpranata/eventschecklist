<?php
/**
 * App shell: sidebar + topbar + view.
 *
 * @package EventChecklist
 * @var object|null $event
 * @var string      $template
 * @var string      $module
 * @var string      $view
 * @var array|null  $flash
 */

defined( 'ABSPATH' ) || exit;

$user    = wp_get_current_user();
$events  = $user->ID ? ECL_Repo::events_for_user( $user->ID ) : array();
$is_demo = $event && 'demo' === ECL_Access::role( $event->id );
if ( $is_demo ) {
	// Visitors switch between the public demo events.
	$events = array_filter( array_map( array( 'ECL_Repo', 'event' ), ECL_Demo::ids() ) );
}
$role    = $event ? ECL_Access::role( $event->id ) : '';
$roles   = ECL_Modules::event_roles();
$counts  = array();
if ( $event ) {
	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT module, COUNT(*) c FROM ' . ECL_Install::table( 'items' ) . ' WHERE event_id = %d GROUP BY module', $event->id ) ); // phpcs:ignore WordPress.DB
	foreach ( $rows as $r ) {
		$counts[ $r->module ] = (int) $r->c;
	}
}
$is = static function ( $cond ) {
	return $cond ? ' is-active' : '';
};
$global_role = __( 'User Biasa', 'eventchecklist' );
if ( current_user_can( 'ecl_manage_all' ) ) {
	$global_role = __( 'Administrator', 'eventchecklist' );
} elseif ( in_array( 'ecl_event_admin', $user->roles, true ) ) {
	$global_role = __( 'Admin Event', 'eventchecklist' );
} elseif ( in_array( 'ecl_event_team', $user->roles, true ) ) {
	$global_role = __( 'Team Event', 'eventchecklist' );
}
?>
<div class="ecl ecl-app<?php echo $is_demo ? ' ecl-app--demo' : ''; ?>" data-ecl-app>
	<aside class="ecl-side" id="ecl-side">
		<a class="ecl-brand" href="<?php echo esc_url( $user->ID ? ECL_Frontend::url() : home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'Dashboard', 'eventchecklist' ); ?>">
			<?php echo ecl_logo( 'white', 44 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</a>

		<?php if ( $events && $event ) : // On the dashboard the event cards are the switcher. ?>
		<label class="ecl-switch">
			<span class="screen-reader-text"><?php esc_html_e( 'Pilih event', 'eventchecklist' ); ?></span>
			<select data-ecl-nav>
				<?php if ( $user->ID ) : ?><option value="<?php echo esc_url( ECL_Frontend::url() ); ?>"><?php esc_html_e( 'Semua event', 'eventchecklist' ); ?></option><?php endif; ?>
				<?php foreach ( $events as $e ) : ?>
					<option value="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_event' => $e->id ) ) ); ?>" <?php selected( $event && (int) $event->id === (int) $e->id ); ?>><?php echo esc_html( $e->title ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<?php endif; ?>

		<nav class="ecl-nav" aria-label="<?php esc_attr_e( 'Navigasi aplikasi', 'eventchecklist' ); ?>">
			<?php if ( $user->ID ) : ?>
			<a class="ecl-nav__a<?php echo esc_attr( $is( ! $event && 'home' === $template ) ); ?>" href="<?php echo esc_url( ECL_Frontend::url() ); ?>"><?php echo ecl_icon( 'home' ); // phpcs:ignore ?> <?php esc_html_e( 'Dashboard', 'eventchecklist' ); ?></a>
			<?php else : ?>
			<a class="ecl-nav__a" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo ecl_icon( 'home' ); // phpcs:ignore ?> <?php esc_html_e( 'Beranda', 'eventchecklist' ); ?></a>
			<?php endif; ?>

			<?php if ( $event ) : ?>
				<p class="ecl-nav__h"><?php echo esc_html( $event->title ); ?></p>
				<?php if ( ECL_Access::can_menu( $event->id, 'overview' ) ) : ?>
				<a class="ecl-nav__a<?php echo esc_attr( $is( 'overview' === $template ) ); ?>" href="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_event' => $event->id ) ) ); ?>"><?php echo ecl_icon( 'report' ); // phpcs:ignore ?> <?php esc_html_e( 'Ringkasan', 'eventchecklist' ); ?></a>
				<?php endif; ?>
				<?php
				foreach ( ECL_Modules::all() as $mk => $m ) :
					if ( ! ECL_Access::can_view_module( $event->id, $mk ) ) {
						continue;
					}
					?>
					<a class="ecl-nav__a<?php echo esc_attr( $is( $module === $mk ) ); ?>" href="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_event' => $event->id, 'ecl_module' => $mk ) ) ); ?>" style="--mc:<?php echo esc_attr( $m['color'] ); ?>">
						<?php echo ecl_icon( 'team_support' === $mk ? 'support' : ( 'team_core' === $mk ? 'team' : $m['icon'] ) ); // phpcs:ignore ?>
						<?php echo esc_html( $m['label'] ); ?>
						<?php if ( ! empty( $counts[ $mk ] ) && 'vendor' !== $role ) : ?><span class="ecl-count"><?php echo (int) $counts[ $mk ]; ?></span><?php endif; ?>
					</a>
				<?php endforeach; ?>
				<?php
				$ecl_can_report  = ECL_Access::can_menu( $event->id, 'report' );
				$ecl_can_members = ECL_Access::can_menu( $event->id, 'members' );
				$ecl_can_manage  = ECL_Access::can_manage_event( $event->id );
				if ( $ecl_can_report || $ecl_can_members || $ecl_can_manage ) :
					?>
				<p class="ecl-nav__h"><?php esc_html_e( 'Kontrol', 'eventchecklist' ); ?></p>
				<?php endif; ?>
				<?php if ( $ecl_can_report ) : ?>
				<a class="ecl-nav__a<?php echo esc_attr( $is( 'report' === $template ) ); ?>" href="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_event' => $event->id, 'ecl_view' => 'report' ) ) ); ?>"><?php echo ecl_icon( 'report' ); // phpcs:ignore ?> <?php esc_html_e( 'Laporan', 'eventchecklist' ); ?></a>
				<?php endif; ?>
				<?php if ( $ecl_can_members ) : ?>
				<a class="ecl-nav__a<?php echo esc_attr( $is( 'members' === $template ) ); ?>" href="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_event' => $event->id, 'ecl_view' => 'members' ) ) ); ?>"><?php echo ecl_icon( 'users' ); // phpcs:ignore ?> <?php esc_html_e( 'Anggota & Akses', 'eventchecklist' ); ?><?php
				$ecl_req_n = ECL_Access::can_manage_event( $event->id ) ? count( ECL_Join::requests( array( 'event_id' => $event->id, 'status' => 'pending' ) ) ) : 0;
				if ( $ecl_req_n ) :
					?>
					<span class="ecl-count ecl-count--alert" title="<?php esc_attr_e( 'Permintaan bergabung', 'eventchecklist' ); ?>"><?php echo (int) $ecl_req_n; ?></span><?php endif; ?></a>
				<?php endif; ?>
				<?php if ( $ecl_can_manage ) : ?>
					<a class="ecl-nav__a<?php echo esc_attr( $is( 'event-form' === $template ) ); ?>" href="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_event' => $event->id, 'ecl_view' => 'edit' ) ) ); ?>"><?php echo ecl_icon( 'settings' ); // phpcs:ignore ?> <?php esc_html_e( 'Pengaturan Event', 'eventchecklist' ); ?></a>
				<?php endif; ?>
			<?php endif; ?>
		</nav>

		<?php if ( ! $user->ID ) : ?>
		<div class="ecl-side__foot ecl-side__foot--demo">
			<p><strong><?php esc_html_e( 'Mode demo', 'eventchecklist' ); ?></strong><?php esc_html_e( 'Hanya melihat. Data contoh.', 'eventchecklist' ); ?></p>
			<a class="ecl-btn ecl-btn--primary ecl-btn--block" href="<?php echo esc_url( ECL_Auth::page_url( 'register' ) ); ?>"><?php esc_html_e( 'Buat akun gratis', 'eventchecklist' ); ?></a>
			<a class="ecl-side__login" href="<?php echo esc_url( ECL_Auth::page_url( 'login' ) ); ?>"><?php esc_html_e( 'Sudah punya akun? Masuk', 'eventchecklist' ); ?></a>
		</div>
		<?php else : ?>
		<div class="ecl-side__foot">
			<a class="ecl-me<?php echo esc_attr( $is( 'profile' === $template ) ); ?>" href="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_view' => 'profile' ) ) ); ?>">
				<?php echo ecl_avatar( $user->ID ); // phpcs:ignore ?>
				<span><strong><?php echo esc_html( $user->display_name ); ?></strong><small><?php echo esc_html( $role && isset( $roles[ $role ] ) ? $roles[ $role ] : ( 'superadmin' === $role ? __( 'Administrator', 'eventchecklist' ) : $global_role ) ); ?></small></span>
			</a>
			<div class="ecl-side__links">
				<?php if ( current_user_can( 'ecl_manage_all' ) ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=ecl-settings' ) ); ?>" title="<?php esc_attr_e( 'Pengaturan plugin', 'eventchecklist' ); ?>"><?php echo ecl_icon( 'settings' ); // phpcs:ignore ?></a>
				<?php endif; ?>
				<a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>" title="<?php esc_attr_e( 'Keluar', 'eventchecklist' ); ?>"><?php echo ecl_icon( 'logout' ); // phpcs:ignore ?></a>
			</div>
		</div>
		<?php endif; ?>
	</aside>

	<main class="ecl-main" id="ecl-main">
		<button type="button" class="ecl-burger" data-ecl-toggle="#ecl-side" aria-controls="ecl-side" aria-label="<?php esc_attr_e( 'Menu', 'eventchecklist' ); ?>"><?php echo ecl_icon( 'menu' ); // phpcs:ignore ?></button>
		<?php if ( $is_demo ) : ?>
			<div class="ecl-demobar" role="note">
				<span class="ecl-demobar__tag"><?php esc_html_e( 'Demo', 'eventchecklist' ); ?></span>
				<p><?php esc_html_e( 'Anda melihat dashboard contoh dalam mode hanya-baca. Semua nama, angka, dan dokumen adalah data contoh.', 'eventchecklist' ); ?></p>
				<?php if ( ! $user->ID ) : ?>
				<a class="ecl-btn ecl-btn--primary ecl-btn--sm" href="<?php echo esc_url( ECL_Auth::page_url( 'register' ) ); ?>"><?php esc_html_e( 'Buat event Anda sendiri', 'eventchecklist' ); ?></a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<?php if ( $flash ) : ?>
			<div class="ecl-flash ecl-flash--<?php echo esc_attr( $flash[1] ); ?>" role="status" data-ecl-flash><?php echo esc_html( $flash[0] ); ?></div>
		<?php endif; ?>
		<?php
		$vars = get_defined_vars();
		unset( $vars['vars'] );
		ecl_template( $template, $vars );
		?>
	</main>
</div>
