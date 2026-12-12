<?php
/**
 * Plugin Name:       Event Checklist Pro
 * Plugin URI:        https://github.com/arimpranata/eventschecklist
 * Description:       Event planner & checklist multi-event dan multi-vendor: timeline, daftar desain, files, divisi, vendor, team inti & pendukung, surat-menyurat, RAB, proposal sponsor, laporan untuk ketua event & ketua divisi, serta login Google/email dan tautan undangan tim.
 * Version:           1.5.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Event Checklist
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       eventchecklist
 * Domain Path:       /languages
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

define( 'ECL_VERSION', '1.5.0' );
define( 'ECL_FILE', __FILE__ );
define( 'ECL_DIR', plugin_dir_path( __FILE__ ) );
define( 'ECL_URL', plugin_dir_url( __FILE__ ) );

require_once ECL_DIR . 'includes/helpers.php';
require_once ECL_DIR . 'includes/class-ecl-install.php';
require_once ECL_DIR . 'includes/class-ecl-modules.php';
require_once ECL_DIR . 'includes/class-ecl-repo.php';
require_once ECL_DIR . 'includes/class-ecl-access.php';
require_once ECL_DIR . 'includes/class-ecl-log.php';
require_once ECL_DIR . 'includes/class-ecl-files.php';
require_once ECL_DIR . 'includes/class-ecl-auth.php';
require_once ECL_DIR . 'includes/class-ecl-seed.php';
require_once ECL_DIR . 'includes/class-ecl-actions.php';
require_once ECL_DIR . 'includes/class-ecl-join.php';
require_once ECL_DIR . 'includes/class-ecl-rest.php';
require_once ECL_DIR . 'includes/class-ecl-reports.php';
require_once ECL_DIR . 'includes/class-ecl-notify.php';
require_once ECL_DIR . 'includes/class-ecl-privacy.php';
require_once ECL_DIR . 'includes/class-ecl-policy.php';
require_once ECL_DIR . 'includes/class-ecl-demo.php';
require_once ECL_DIR . 'includes/class-ecl-admin.php';
require_once ECL_DIR . 'includes/class-ecl-updater.php';
require_once ECL_DIR . 'includes/class-ecl-frontend.php';

register_activation_hook( __FILE__, array( 'ECL_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'ECL_Install', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'eventchecklist', false, dirname( plugin_basename( ECL_FILE ) ) . '/languages' );
		ECL_Install::maybe_upgrade();
		ECL_Auth::init();
		ECL_Log::init();
		ECL_Actions::init();
		ECL_Join::init();
		ECL_Rest::init();
		ECL_Files::init();
		ECL_Notify::init();
		ECL_Privacy::init();
		ECL_Policy::init();
		ECL_Demo::init();
		ECL_Admin::init();
		ECL_Updater::init();
		ECL_Frontend::init();
	}
);
