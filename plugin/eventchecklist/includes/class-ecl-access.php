<?php
/**
 * Permission rules.
 *
 * Global roles : Administrator > Admin Event > Team Event > User Biasa.
 * Event roles  : chair (Ketua Event), admin, division_lead (Ketua Divisi), team, vendor, viewer.
 *                Team positions (team_design, team_marketing, team_finance, team_sponsor,
 *                team_admin) have the same rights as team, with their own menu access.
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Access control.
 */
class ECL_Access {

	/**
	 * Role cache.
	 *
	 * @var array
	 */
	private static $cache = array();

	/**
	 * Role levels for comparisons.
	 */
	const LEVEL = array(
		'superadmin'    => 100,
		'chair'         => 90,
		'admin'         => 80,
		'division_lead' => 60,
		'team'          => 40,
		'team_design'    => 40,
		'team_marketing' => 40,
		'team_finance'   => 40,
		'team_sponsor'   => 40,
		'team_admin'     => 40,
		'vendor'        => 20,
		'viewer'        => 10,
		'demo'          => 5,
	);

	/**
	 * Modules a vendor can ever see (their items are scoped to their vendor record).
	 */
	const VENDOR_MODULES = array( 'timeline', 'design', 'file', 'vendor' );

	/**
	 * Default menus of each team position, on top of TEAM_COMMON.
	 */
	const POSITION_MENUS = array(
		'team_design'    => array( 'design', 'vendor' ),
		'team_marketing' => array( 'design', 'sponsor', 'vendor' ),
		'team_finance'   => array( 'budget', 'vendor', 'sponsor', 'letter' ),
		'team_sponsor'   => array( 'sponsor', 'letter', 'design' ),
		'team_admin'     => array( 'letter', 'vendor' ),
	);

	/**
	 * Menus every team position opens by default.
	 */
	const TEAM_COMMON = array( 'overview', 'timeline', 'file', 'division', 'team_core', 'team_support', 'report', 'members' );

	/**
	 * Base role for rights: team positions count as "team".
	 *
	 * @param string|null $role Event role.
	 * @return string|null
	 */
	public static function base( $role ) {
		return is_string( $role ) && 0 === strpos( $role, 'team_' ) ? 'team' : $role;
	}

	/**
	 * Is the role Team or one of its positions?
	 *
	 * @param string|null $role Event role.
	 * @return bool
	 */
	public static function is_team( $role ) {
		return 'team' === self::base( $role );
	}

	/**
	 * Menu matrix cache.
	 *
	 * @var array|null
	 */
	private static $matrix = null;

	/**
	 * Clear cache (after membership changes).
	 */
	public static function flush() {
		self::$cache  = array();
		self::$matrix = null;
	}

	/**
	 * Event dashboard menus: key => label.
	 *
	 * @return array
	 */
	public static function menus() {
		$out = array( 'overview' => __( 'Ringkasan', 'eventchecklist' ) );
		foreach ( ECL_Modules::all() as $k => $m ) {
			$out[ $k ] = $m['label'];
		}
		$out['report']  = __( 'Laporan', 'eventchecklist' );
		$out['members'] = __( 'Anggota & Akses', 'eventchecklist' );
		return $out;
	}

	/**
	 * Is this menu locked off for the role (cannot be enabled)?
	 *
	 * @param string $role Event role.
	 * @param string $menu Menu key.
	 * @return bool
	 */
	public static function menu_locked( $role, $menu ) {
		return 'vendor' === $role && ECL_Modules::get( $menu ) && ! in_array( $menu, self::VENDOR_MODULES, true );
	}

	/**
	 * Built-in default: may this role open this menu?
	 *
	 * @param string $role Event role.
	 * @param string $menu Menu key.
	 * @return bool
	 */
	public static function menu_default( $role, $menu ) {
		if ( self::menu_locked( $role, $menu ) ) {
			return false;
		}
		if ( isset( self::POSITION_MENUS[ $role ] ) ) {
			return in_array( $menu, self::TEAM_COMMON, true ) || in_array( $menu, self::POSITION_MENUS[ $role ], true );
		}
		$m = ECL_Modules::get( $menu );
		if ( $m && ! empty( $m['restricted'] ) && 'vendor' !== $role ) {
			return isset( self::LEVEL[ $role ] ) && self::LEVEL[ $role ] >= self::LEVEL['team'];
		}
		return true;
	}

	/**
	 * Menu matrix: role => [menu => bool]. Saved by the Administrator in
	 * Event Check List → Akses Menu; anything not saved falls back to the default.
	 *
	 * @return array
	 */
	public static function menu_matrix() {
		if ( null !== self::$matrix ) {
			return self::$matrix;
		}
		$saved = (array) get_option( 'ecl_menu_access', array() );
		$out   = array();
		foreach ( array_keys( ECL_Modules::event_roles() ) as $role ) {
			foreach ( array_keys( self::menus() ) as $menu ) {
				if ( self::menu_locked( $role, $menu ) ) {
					$out[ $role ][ $menu ] = false;
				} elseif ( isset( $saved[ $role ][ $menu ] ) ) {
					$out[ $role ][ $menu ] = (bool) $saved[ $role ][ $menu ];
				} else {
					$out[ $role ][ $menu ] = self::menu_default( $role, $menu );
				}
			}
		}
		self::$matrix = $out;
		return $out;
	}

	/**
	 * May the current user open this menu of the event?
	 * The Administrator (and anyone with ecl_manage_all) always can.
	 *
	 * @param int    $event_id Event.
	 * @param string $menu     Menu key (overview, module key, report, members).
	 * @return bool
	 */
	public static function can_menu( $event_id, $menu ) {
		$role = self::role( $event_id );
		if ( ! $role ) {
			return false;
		}
		if ( 'superadmin' === $role ) {
			return true;
		}
		if ( 'demo' === $role ) {
			// Public demo: every page except the member list, read-only.
			return 'members' !== $menu;
		}
		$mx = self::menu_matrix();
		return ! empty( $mx[ $role ][ $menu ] );
	}

	/**
	 * First menu the user may open (landing when Ringkasan is closed).
	 *
	 * @param int $event_id Event.
	 * @return string Menu key or ''.
	 */
	public static function first_menu( $event_id ) {
		foreach ( array_keys( self::menus() ) as $menu ) {
			if ( self::can_menu( $event_id, $menu ) ) {
				return $menu;
			}
		}
		return '';
	}

	/**
	 * Membership context of a user in an event.
	 *
	 * @param int      $event_id Event.
	 * @param int|null $user_id  User (default current).
	 * @return object|null {role, division_id, vendor_id}
	 */
	public static function ctx( $event_id, $user_id = null ) {
		$user_id = null === $user_id ? get_current_user_id() : (int) $user_id;
		if ( ! $event_id ) {
			return null;
		}
		if ( ! $user_id ) {
			// Visitors may look around the public demo events, read-only.
			return ECL_Demo::is_public( $event_id ) ? (object) array( 'role' => 'demo', 'division_id' => 0, 'vendor_id' => 0 ) : null;
		}
		$key = $event_id . ':' . $user_id;
		if ( array_key_exists( $key, self::$cache ) ) {
			return self::$cache[ $key ];
		}
		$ctx = null;
		if ( user_can( $user_id, 'ecl_manage_all' ) ) {
			$ctx = (object) array( 'role' => 'superadmin', 'division_id' => 0, 'vendor_id' => 0 );
		} else {
			$m  = ECL_Repo::member( $event_id, $user_id );
			$ev = ECL_Repo::event( $event_id );
			if ( $m ) {
				$ctx = (object) array( 'role' => $m->role, 'division_id' => (int) $m->division_id, 'vendor_id' => (int) $m->vendor_id );
			}
			if ( $ev && (int) $ev->owner_id === $user_id ) {
				$ctx = (object) array( 'role' => 'admin', 'division_id' => $ctx ? $ctx->division_id : 0, 'vendor_id' => 0 );
				if ( $m && 'chair' === $m->role ) {
					$ctx->role = 'chair';
				}
			}
			if ( ! $ctx && ECL_Demo::is_public( $event_id ) ) {
				$ctx = (object) array( 'role' => 'demo', 'division_id' => 0, 'vendor_id' => 0 );
			}
		}
		self::$cache[ $key ] = $ctx;
		return $ctx;
	}

	/**
	 * Role key in event.
	 *
	 * @param int $event_id Event.
	 * @return string|null
	 */
	public static function role( $event_id ) {
		$c = self::ctx( $event_id );
		return $c ? $c->role : null;
	}

	/**
	 * Level of current user in event.
	 *
	 * @param int $event_id Event.
	 * @return int
	 */
	public static function level( $event_id ) {
		$r = self::role( $event_id );
		return $r && isset( self::LEVEL[ $r ] ) ? self::LEVEL[ $r ] : 0;
	}

	/**
	 * Can access the app at all.
	 *
	 * @return bool
	 */
	public static function can_use_app() {
		return is_user_logged_in() && ( current_user_can( 'ecl_access_app' ) || current_user_can( 'read' ) );
	}

	/**
	 * Can create events (Administrator, Admin Event).
	 *
	 * @return bool
	 */
	public static function can_create_event() {
		return current_user_can( 'ecl_create_events' );
	}

	/**
	 * View event.
	 *
	 * @param int $event_id Event.
	 * @return bool
	 */
	public static function can_view_event( $event_id ) {
		return null !== self::ctx( $event_id );
	}

	/**
	 * Manage event (edit, members, approvals, delete) — superadmin, chair, admin.
	 *
	 * @param int $event_id Event.
	 * @return bool
	 */
	public static function can_manage_event( $event_id ) {
		return self::level( $event_id ) >= self::LEVEL['admin'];
	}

	/**
	 * Can view a module.
	 *
	 * @param int    $event_id Event.
	 * @param string $module   Module.
	 * @return bool
	 */
	public static function can_view_module( $event_id, $module ) {
		$m = ECL_Modules::get( $module );
		if ( ! $m || ! self::can_view_event( $event_id ) ) {
			return false;
		}
		// Which menus each role may open is set by the Administrator (menu_matrix).
		// Vendors can never go beyond the timeline and their own vendor items.
		if ( 'vendor' === self::role( $event_id ) && ! in_array( $module, self::VENDOR_MODULES, true ) ) {
			return false;
		}
		return self::can_menu( $event_id, $module );
	}

	/**
	 * Restrict item queries for limited roles (vendor sees only own items except timeline).
	 *
	 * @param int    $event_id Event.
	 * @param string $module   Module.
	 * @param array  $args     Query args.
	 * @return array
	 */
	public static function scope_query( $event_id, $module, array $args ) {
		$c = self::ctx( $event_id );
		if ( $c && 'vendor' === $c->role && 'timeline' !== $module ) {
			if ( 'vendor' === $module ) {
				$args['id_only'] = $c->vendor_id;
			} else {
				$args['vendor_id'] = $c->vendor_id ? $c->vendor_id : -1;
			}
		}
		return $args;
	}

	/**
	 * Can user see a specific item.
	 *
	 * @param object $item Item.
	 * @return bool
	 */
	public static function can_view_item( $item ) {
		if ( ! $item || ! self::can_view_module( $item->event_id, $item->module ) ) {
			return false;
		}
		$c = self::ctx( $item->event_id );
		if ( 'vendor' === $c->role && 'timeline' !== $item->module ) {
			return 'vendor' === $item->module ? (int) $item->id === $c->vendor_id : (int) $item->vendor_id === $c->vendor_id;
		}
		return true;
	}

	/**
	 * Can create in module.
	 *
	 * @param int    $event_id Event.
	 * @param string $module   Module.
	 * @return bool
	 */
	public static function can_create( $event_id, $module ) {
		$m = ECL_Modules::get( $module );
		if ( ! $m || ! self::can_view_module( $event_id, $module ) ) {
			return false;
		}
		$need = array(
			'manage' => self::LEVEL['admin'],
			'lead'   => self::LEVEL['division_lead'],
			'team'   => self::LEVEL['team'],
		);
		$req  = isset( $need[ $m['create'] ] ) ? $need[ $m['create'] ] : self::LEVEL['admin'];
		return self::level( $event_id ) >= $req;
	}

	/**
	 * Full edit of item.
	 *
	 * @param object $item Item.
	 * @return bool
	 */
	public static function can_edit_item( $item ) {
		if ( ! self::can_view_item( $item ) ) {
			return false;
		}
		if ( self::can_manage_event( $item->event_id ) ) {
			return true;
		}
		$c   = self::ctx( $item->event_id );
		$me  = get_current_user_id();
		$own = (int) $item->created_by === $me || (int) $item->assignee_id === $me;
		$m   = ECL_Modules::get( $item->module );
		if ( ! empty( $m['roster'] ) && 'manage' === $m['create'] ) {
			return false;
		}
		if ( 'division_lead' === $c->role ) {
			return $own || ( $c->division_id && (int) $item->division_id === $c->division_id );
		}
		if ( self::is_team( $c->role ) ) {
			return $own || ( $c->division_id && (int) $item->division_id === $c->division_id && in_array( $item->module, array( 'timeline', 'design', 'file', 'letter' ), true ) );
		}
		return false;
	}

	/**
	 * Limited update (status, progress, files, comments) — includes vendors on their own items.
	 *
	 * @param object $item Item.
	 * @return bool
	 */
	public static function can_update_item( $item ) {
		if ( self::can_edit_item( $item ) ) {
			return true;
		}
		$c = self::ctx( $item->event_id );
		return $c && 'vendor' === $c->role && 'timeline' !== $item->module && self::can_view_item( $item );
	}

	/**
	 * May set this status (approval statuses need lead/manager).
	 *
	 * @param object $item   Item.
	 * @param string $status Target status.
	 * @return bool
	 */
	public static function can_set_status( $item, $status ) {
		$m = ECL_Modules::get( $item->module );
		if ( ! $m || ! isset( $m['statuses'][ $status ] ) || ! self::can_update_item( $item ) ) {
			return false;
		}
		if ( ! empty( $m['approval'] ) && in_array( $status, $m['approval'], true ) && $status !== $item->status ) {
			$need = ( isset( $m['approve_by'] ) && 'lead' === $m['approve_by'] ) ? self::LEVEL['division_lead'] : self::LEVEL['admin'];
			return self::level( $item->event_id ) >= $need;
		}
		return true;
	}

	/**
	 * Delete item.
	 *
	 * @param object $item Item.
	 * @return bool
	 */
	public static function can_delete_item( $item ) {
		if ( self::can_manage_event( $item->event_id ) ) {
			return true;
		}
		return self::can_edit_item( $item ) && (int) $item->created_by === get_current_user_id();
	}

	/**
	 * Report access.
	 *
	 * @param int    $event_id    Event.
	 * @param string $scope       event|division|me.
	 * @param int    $division_id Division id.
	 * @return bool
	 */
	public static function can_view_report( $event_id, $scope, $division_id = 0 ) {
		$c = self::ctx( $event_id );
		if ( ! $c || ! self::can_menu( $event_id, 'report' ) ) {
			return false;
		}
		if ( 'me' === $scope ) {
			return true;
		}
		if ( self::can_manage_event( $event_id ) || 'demo' === $c->role ) {
			return true;
		}
		if ( 'division' === $scope && in_array( self::base( $c->role ), array( 'division_lead', 'team' ), true ) ) {
			return $c->division_id && (int) $division_id === $c->division_id;
		}
		return false;
	}

	/**
	 * Roles that the current user may grant in event.
	 *
	 * @param int $event_id Event.
	 * @return array
	 */
	public static function grantable_roles( $event_id ) {
		$roles = ECL_Modules::event_roles();
		if ( 'superadmin' !== self::role( $event_id ) && 'chair' !== self::role( $event_id ) ) {
			unset( $roles['chair'] );
		}
		return $roles;
	}
}
