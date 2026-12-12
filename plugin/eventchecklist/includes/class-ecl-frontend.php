<?php
/**
 * Front-end app: shortcodes, router, assets, field rendering.
 *
 * Shortcodes: [ecl_app], [ecl_login], [ecl_register], [ecl_my_tasks].
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Frontend.
 */
class ECL_Frontend {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_shortcode( 'ecl_app', array( __CLASS__, 'sc_app' ) );
		add_shortcode( 'ecl_login', array( __CLASS__, 'sc_login' ) );
		add_shortcode( 'ecl_register', array( __CLASS__, 'sc_register' ) );
		add_shortcode( 'ecl_my_tasks', array( __CLASS__, 'sc_my_tasks' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'template_redirect', array( __CLASS__, 'redirects' ) );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	/**
	 * App URL with args.
	 *
	 * @param array $args Query args.
	 * @return string
	 */
	public static function url( array $args = array() ) {
		$base = ECL_Auth::page_url( 'app' );
		return $args ? add_query_arg( $args, $base ) : $base;
	}

	/**
	 * Current page is a plugin page?
	 *
	 * @return string|false app|login|register
	 */
	public static function current_page() {
		if ( ! is_singular( 'page' ) ) {
			return false;
		}
		$pages = (array) get_option( 'ecl_pages', array() );
		$id    = get_queried_object_id();
		foreach ( $pages as $k => $pid ) {
			if ( (int) $pid === (int) $id ) {
				return $k;
			}
		}
		$post = get_post( $id );
		if ( $post && has_shortcode( $post->post_content, 'ecl_app' ) ) {
			return 'app';
		}
		if ( $post && ( has_shortcode( $post->post_content, 'ecl_login' ) || has_shortcode( $post->post_content, 'ecl_register' ) ) ) {
			return 'login';
		}
		return false;
	}

	/**
	 * Redirect logged-in users away from login/register; guests from app to login.
	 */
	public static function redirects() {
		$p = self::current_page();
		if ( $p ) {
			// Each visitor must get their own page: a cached copy of someone else's
			// dashboard (or of the login form) leaks access and breaks login.
			self::no_cache();
		}
		if ( in_array( $p, array( 'login', 'register' ), true ) && is_user_logged_in() ) {
			wp_safe_redirect( self::url() );
			exit;
		}
		if ( 'app' === $p && ! is_user_logged_in() && ! ECL_Demo::is_public( absint( self::q( 'ecl_event' ) ) ) ) {
			$req = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
			wp_safe_redirect( add_query_arg( 'redirect_to', rawurlencode( home_url( $req ) ), ECL_Auth::page_url( 'login' ) ) );
			exit;
		}
	}

	/**
	 * Tell WordPress page-cache plugins, LiteSpeed, and CDNs not to cache.
	 */
	public static function no_cache() {
		foreach ( array( 'DONOTCACHEPAGE', 'DONOTCACHEDB', 'DONOTROCKETOPTIMIZE' ) as $c ) {
			if ( ! defined( $c ) ) {
				define( $c, true );
			}
		}
		do_action( 'litespeed_control_set_nocache', 'eventchecklist private page' );
		if ( headers_sent() ) {
			return;
		}
		nocache_headers();
		header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private' );
		header( 'X-LiteSpeed-Cache-Control: no-cache' );
		header( 'CDN-Cache-Control: no-store' );
		header( 'Vary: Cookie', false );
	}

	/**
	 * Body class.
	 *
	 * @param array $c Classes.
	 * @return array
	 */
	public static function body_class( $c ) {
		$p = self::current_page();
		if ( $p ) {
			$c[] = 'ecl-page';
			$c[] = 'ecl-page-' . $p;
		}
		return $c;
	}

	/**
	 * Assets.
	 */
	public static function assets() {
		wp_register_style( 'ecl-app', ECL_URL . 'assets/css/app.css', array(), ECL_VERSION );
		wp_register_script( 'ecl-app', ECL_URL . 'assets/js/app.js', array(), ECL_VERSION, true );
		if ( self::current_page() ) {
			wp_enqueue_style( 'ecl-app' );
			$brand = ecl_opt( 'brand_color', '#6029fc' );
			wp_add_inline_style( 'ecl-app', '.ecl{--ecl-brand:' . esc_attr( $brand ) . '}' );
			wp_enqueue_script( 'ecl-app' );
			wp_localize_script(
				'ecl-app',
				'ECL',
				array(
					'rest'  => esc_url_raw( rest_url( 'ecl/v1/' ) ),
					'nonce' => wp_create_nonce( 'wp_rest' ),
					'i18n'  => array(
						'saved'   => __( 'Tersimpan', 'eventchecklist' ),
						'error'   => __( 'Gagal menyimpan', 'eventchecklist' ),
						'confirm' => __( 'Yakin? Tindakan ini tidak dapat dibatalkan.', 'eventchecklist' ),
						'rescheduled' => __( 'Jadwal diperbarui', 'eventchecklist' ),
						'undo'        => __( 'Batalkan', 'eventchecklist' ),
					),
				)
			);
		}
	}

	/**
	 * GET helper.
	 *
	 * @param string $k Key.
	 * @return string
	 */
	public static function q( $k ) {
		return isset( $_GET[ $k ] ) ? sanitize_text_field( wp_unslash( $_GET[ $k ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	}

	/**
	 * [ecl_app]
	 *
	 * @return string
	 */
	public static function sc_app() {
		wp_enqueue_style( 'ecl-app' );
		wp_enqueue_script( 'ecl-app' );
		if ( ! is_user_logged_in() && ! ECL_Demo::is_public( absint( self::q( 'ecl_event' ) ) ) ) {
			return self::sc_login();
		}
		ob_start();
		self::route();
		return ob_get_clean();
	}

	/**
	 * Router.
	 */
	private static function route() {
		$event_id = absint( self::q( 'ecl_event' ) );
		$view     = sanitize_key( self::q( 'ecl_view' ) );
		$module   = sanitize_key( self::q( 'ecl_module' ) );
		$item_id  = absint( self::q( 'ecl_item' ) );
		$do       = sanitize_key( self::q( 'ecl_do' ) );
		$event    = $event_id ? ECL_Repo::event( $event_id ) : null;
		$vars     = array(
			'event'  => $event,
			'view'   => $view,
			'module' => $module,
			'flash'  => ECL_Auth::flash(),
		);

		if ( ! is_user_logged_in() && ( ! $event || in_array( $view, array( 'profile', 'new-event', 'edit', 'members' ), true ) || 'edit' === $do || 'new' === $do ) ) {
			// Visitors only browse the public demo, read-only.
			$view = '';
			$do   = '';
			if ( ! $event ) {
				$event_id = 0;
			}
			$vars['view'] = '';
		}

		if ( $event_id && ( ! $event || ! ECL_Access::can_view_event( $event_id ) ) ) {
			$vars['event']    = null;
			$vars['template'] = 'error';
			$vars['message']  = __( 'Event tidak ditemukan atau Anda tidak memiliki akses.', 'eventchecklist' );
			ECL_Log::view( $vars );
			ecl_template( 'shell', $vars );
			return;
		}

		if ( 'profile' === $view ) {
			$vars['template'] = 'profile';
		} elseif ( 'new-event' === $view ) {
			$vars['template'] = ECL_Access::can_create_event() ? 'event-form' : 'error';
			$vars['message']  = __( 'Hanya Administrator dan Admin Event yang dapat membuat event.', 'eventchecklist' );
		} elseif ( ! $event ) {
			$vars['template'] = 'home';
		} elseif ( 'edit' === $view ) {
			$vars['template'] = ECL_Access::can_manage_event( $event->id ) ? 'event-form' : 'error';
			$vars['message']  = __( 'Anda tidak dapat mengubah event ini.', 'eventchecklist' );
		} elseif ( 'members' === $view ) {
			$vars['template'] = ECL_Access::can_menu( $event->id, 'members' ) ? 'members' : 'error';
			$vars['message']  = __( 'Menu ini tidak dibuka untuk peran Anda.', 'eventchecklist' );
		} elseif ( 'report' === $view ) {
			$vars['template'] = ECL_Access::can_menu( $event->id, 'report' ) ? 'report' : 'error';
			$vars['message']  = __( 'Menu ini tidak dibuka untuk peran Anda.', 'eventchecklist' );
		} elseif ( $module ) {
			if ( ! ECL_Access::can_view_module( $event->id, $module ) ) {
				$vars['template'] = 'error';
				$vars['message']  = __( 'Modul ini tidak tersedia untuk peran Anda.', 'eventchecklist' );
			} elseif ( $item_id ) {
				$item = ECL_Repo::item( $item_id );
				if ( ! $item || (int) $item->event_id !== (int) $event->id || ! ECL_Access::can_view_item( $item ) ) {
					$vars['template'] = 'error';
					$vars['message']  = __( 'Data tidak ditemukan.', 'eventchecklist' );
				} else {
					$vars['item']     = $item;
					$vars['template'] = ( 'edit' === $do && ECL_Access::can_edit_item( $item ) ) ? 'item-form' : 'item-view';
				}
			} elseif ( 'new' === $do ) {
				$vars['item']     = null;
				$vars['template'] = ECL_Access::can_create( $event->id, $module ) ? 'item-form' : 'error';
				$vars['message']  = __( 'Peran Anda tidak dapat menambah data di modul ini.', 'eventchecklist' );
			} else {
				$vars['template'] = 'module';
			}
		} elseif ( ECL_Access::can_menu( $event->id, 'overview' ) ) {
			$vars['template'] = 'overview';
		} else {
			// Ringkasan is closed for this role: open the first menu it may use.
			$first = ECL_Access::first_menu( $event->id );
			if ( in_array( $first, array( 'report', 'members' ), true ) ) {
				$vars['template'] = $first;
			} elseif ( $first ) {
				$vars['module']   = $first;
				$vars['template'] = 'module';
			} else {
				$vars['template'] = 'error';
				$vars['message']  = __( 'Belum ada menu event yang dibuka untuk peran Anda. Hubungi Administrator.', 'eventchecklist' );
			}
		}
		ECL_Log::view( $vars );
		ecl_template( 'shell', $vars );
	}

	/**
	 * [ecl_login]
	 *
	 * @return string
	 */
	public static function sc_login() {
		wp_enqueue_style( 'ecl-app' );
		wp_enqueue_script( 'ecl-app' );
		ob_start();
		ecl_template( 'auth-login', array( 'flash' => ECL_Auth::flash() ) );
		return ob_get_clean();
	}

	/**
	 * [ecl_register]
	 *
	 * @return string
	 */
	public static function sc_register() {
		wp_enqueue_style( 'ecl-app' );
		wp_enqueue_script( 'ecl-app' );
		ob_start();
		ecl_template( 'auth-register', array( 'flash' => ECL_Auth::flash() ) );
		return ob_get_clean();
	}

	/**
	 * [ecl_my_tasks] — compact list of current user's open tasks (for any page/widget).
	 *
	 * @return string
	 */
	public static function sc_my_tasks() {
		if ( ! is_user_logged_in() ) {
			return '';
		}
		wp_enqueue_style( 'ecl-app' );
		ob_start();
		echo '<div class="ecl ecl-embed">';
		ecl_template( 'part-my-tasks', array( 'limit' => 10 ) );
		echo '</div>';
		return ob_get_clean();
	}

	/**
	 * Open tasks assigned to current user across events.
	 *
	 * @param int $limit Limit.
	 * @return array
	 */
	public static function my_tasks( $limit = 50 ) {
		if ( ! get_current_user_id() ) {
			return array();
		}
		$events = ECL_Repo::events_for_user( get_current_user_id() );
		if ( ! $events ) {
			return array();
		}
		$ids  = wp_list_pluck( $events, 'id' );
		$rows = ECL_Repo::items( array( 'event_ids' => $ids, 'assignee_id' => get_current_user_id() ) );
		$out  = array();
		foreach ( $rows as $r ) {
			if ( ECL_Modules::counts_progress( $r->module ) && ! ECL_Modules::is_done( $r ) && ECL_Access::can_view_module( $r->event_id, $r->module ) ) {
				$out[] = $r;
			}
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return strcmp( $a->deadline ? $a->deadline : '9999', $b->deadline ? $b->deadline : '9999' );
			}
		);
		return array_slice( $out, 0, $limit );
	}

	/**
	 * Render one form field.
	 *
	 * @param string      $key   Field key.
	 * @param array       $f     Field def.
	 * @param mixed       $value Value.
	 * @param int         $event_id Event.
	 * @param bool        $disabled Disabled.
	 */
	public static function field( $key, array $f, $value, $event_id, $disabled = false ) {
		$id   = 'f_' . $key;
		$req  = ! empty( $f['req'] );
		$dis  = $disabled ? ' disabled' : '';
		$cls  = 'ecl-field' . ( ! empty( $f['half'] ) ? ' ecl-field--half' : '' );
		echo '<div class="' . esc_attr( $cls ) . '"><label for="' . esc_attr( $id ) . '">' . esc_html( $f['label'] ) . ( $req ? ' <span class="ecl-req">*</span>' : '' ) . '</label>';
		$name = 'name="' . esc_attr( $id ) . '" id="' . esc_attr( $id ) . '"' . ( $req ? ' required' : '' ) . $dis;
		switch ( $f['type'] ) {
			case 'textarea':
				echo '<textarea ' . $name . ' rows="4">' . esc_textarea( (string) $value ) . '</textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			case 'select':
				echo '<select ' . $name . '><option value="">—</option>'; // phpcs:ignore WordPress.Security.EscapeOutput
				foreach ( $f['options'] as $k => $l ) {
					echo '<option value="' . esc_attr( $k ) . '"' . selected( (string) $value, (string) $k, false ) . '>' . esc_html( $l ) . '</option>';
				}
				echo '</select>';
				break;
			case 'priority':
				echo '<select ' . $name . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
				foreach ( ECL_Modules::priorities() as $k => $l ) {
					echo '<option value="' . esc_attr( $k ) . '"' . selected( $value ? $value : 'medium', $k, false ) . '>' . esc_html( $l[0] ) . '</option>';
				}
				echo '</select>';
				break;
			case 'division':
			case 'vendor':
			case 'user':
				$opts = 'user' === $f['type'] ? ECL_Repo::member_users( $event_id ) : ECL_Repo::options( $event_id, $f['type'] );
				echo '<select ' . $name . '><option value="0">—</option>'; // phpcs:ignore WordPress.Security.EscapeOutput
				foreach ( $opts as $k => $l ) {
					echo '<option value="' . (int) $k . '"' . selected( (int) $value, (int) $k, false ) . '>' . esc_html( $l ) . '</option>';
				}
				echo '</select>';
				if ( ! $opts ) {
					echo '<small class="ecl-help">' . esc_html( 'user' === $f['type'] ? __( 'Tambahkan anggota tim terlebih dahulu.', 'eventchecklist' ) : __( 'Belum ada data — tambahkan di modul terkait.', 'eventchecklist' ) ) . '</small>';
				}
				break;
			case 'progress':
				$v = (int) $value;
				echo '<div class="ecl-range"><input type="range" min="0" max="100" step="5" ' . $name . ' value="' . esc_attr( $v ) . '" data-ecl-range><output>' . esc_html( $v ) . '%</output></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			case 'money':
				$v = ( '' === $value || null === $value || 0.0 === (float) $value ) ? '' : number_format( (float) $value, 0, ',', '.' );
				echo '<div class="ecl-money"><span>Rp</span><input type="text" inputmode="numeric" data-ecl-money ' . $name . ' value="' . esc_attr( $v ) . '"></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			case 'number':
				echo '<input type="number" step="any" ' . $name . ' value="' . esc_attr( (string) $value ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			case 'color':
				echo '<input type="color" ' . $name . ' value="' . esc_attr( $value ? $value : '#7c3aed' ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			default:
				$type = in_array( $f['type'], array( 'date', 'url', 'email', 'tel' ), true ) ? $f['type'] : 'text';
				echo '<input type="' . esc_attr( $type ) . '" ' . $name . ' value="' . esc_attr( (string) $value ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( ! empty( $f['help'] ) ) {
			echo '<small class="ecl-help">' . esc_html( $f['help'] ) . '</small>';
		}
		echo '</div>';
	}

	/**
	 * Display value of a column/field for tables & detail.
	 *
	 * @param object $item  Item.
	 * @param string $col   Column key (meta:xxx or column).
	 * @param array  $ctx   Context maps: divisions, vendors.
	 * @return string HTML.
	 */
	public static function cell( $item, $col, array $ctx = array() ) {
		$def = ECL_Modules::get( $item->module );
		$key = 0 === strpos( $col, 'meta:' ) ? substr( $col, 5 ) : $col;
		$f   = isset( $def['fields'][ $key ] ) ? $def['fields'][ $key ] : array( 'type' => 'text', 'label' => $key );
		$val = 0 === strpos( $col, 'meta:' ) || empty( $f['col'] ) ? ( isset( $item->meta[ $key ] ) ? $item->meta[ $key ] : '' ) : ( isset( $item->$key ) ? $item->$key : '' );
		if ( 'status' === $key ) {
			$st = ECL_Modules::status( $item->module, $item->status );
			return ecl_badge( $st['label'], $st['color'] );
		}
		if ( 'title' === $key ) {
			return '<strong>' . esc_html( $item->title ) . '</strong>';
		}
		switch ( $f['type'] ) {
			case 'select':
				return esc_html( isset( $f['options'][ $val ] ) ? $f['options'][ $val ] : ( $val ? $val : '—' ) );
			case 'priority':
				$p = ECL_Modules::priorities();
				return isset( $p[ $val ] ) ? ecl_badge( $p[ $val ][0], $p[ $val ][1] ) : '—';
			case 'money':
				return esc_html( (float) $val ? ecl_money( $val ) : '—' );
			case 'date':
				$html = esc_html( ecl_date( $val ) );
				if ( 'deadline' === $key && ECL_Modules::is_overdue( $item ) ) {
					$html = '<span class="ecl-late">' . $html . '</span>';
				}
				return $html;
			case 'user':
				return $val ? ecl_avatar( $val ) . ' <span>' . esc_html( ecl_user_name( $val ) ) . '</span>' : '—';
			case 'division':
				return isset( $ctx['divisions'][ $val ] ) ? esc_html( $ctx['divisions'][ $val ] ) : '—';
			case 'vendor':
				return isset( $ctx['vendors'][ $val ] ) ? esc_html( $ctx['vendors'][ $val ] ) : '—';
			case 'progress':
				$p = ECL_Modules::item_progress( $item );
				return null === $p ? '—' : ecl_bar( $p ) . '<small>' . (int) $p . '%</small>';
			case 'url':
				return $val ? '<a href="' . esc_url( $val ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( wp_parse_url( $val, PHP_URL_HOST ) ) . ' ↗</a>' : '—';
			case 'color':
				return $val ? '<span class="ecl-swatch" style="background:' . esc_attr( $val ) . '"></span>' : '—';
			case 'textarea':
				return $val ? nl2br( esc_html( $val ) ) : '—';
			default:
				return ( '' === $val || null === $val ) ? '—' : esc_html( (string) $val );
		}
	}
}
