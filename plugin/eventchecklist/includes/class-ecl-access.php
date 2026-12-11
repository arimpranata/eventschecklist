<?php
/**
 * Permission rules.
 *
 * Global roles : Administrator > Admin Event > Team Event > User Biasa.
 * Event roles  : chair (Ketua Event), admin, division_lead (Ketua Divisi), team, vendor, viewer.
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
		'vendor'        => 20,
		'viewer'        => 10,
	);

	/**
	 * Clear cache (after membership changes).
	 */
	public static function flush() {
		self::$cache = array();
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
		if ( ! $user_id || ! $event_id ) {
			return null;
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
		$role = self::role( $event_id );
		if ( 'vendor' === $role ) {
			// Vendors see the event timeline and the items linked to their vendor record.
			return in_array( $module, array( 'timeline', 'design', 'file', 'vendor' ), true );
		}
		if ( ! empty( $m['restricted'] ) ) {
			return self::level( $event_id ) >= self::LEVEL['team'];
		}
		return true;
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
		if ( 'team' === $c->role ) {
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
		if ( ! $c ) {
			return false;
		}
		if ( 'me' === $scope ) {
			return true;
		}
		if ( self::can_manage_event( $event_id ) ) {
			return true;
		}
		if ( 'division' === $scope && in_array( $c->role, array( 'division_lead', 'team' ), true ) ) {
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
