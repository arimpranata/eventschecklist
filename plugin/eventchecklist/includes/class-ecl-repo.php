<?php
/**
 * Data access layer.
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Repository.
 */
class ECL_Repo {

	/**
	 * Table helper.
	 *
	 * @param string $n Name.
	 * @return string
	 */
	private static function t( $n ) {
		return ECL_Install::table( $n );
	}

	/**
	 * Now (mysql, site tz).
	 *
	 * @return string
	 */
	private static function now() {
		return current_time( 'mysql' );
	}

	/* ------------------------------------------------------------------ Events */

	/**
	 * Get event.
	 *
	 * @param int $id ID.
	 * @return object|null
	 */
	public static function event( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'events' ) . ' WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Events visible to a user.
	 *
	 * @param int $user_id User.
	 * @return array
	 */
	public static function events_for_user( $user_id ) {
		global $wpdb;
		if ( user_can( $user_id, 'ecl_manage_all' ) ) {
			return $wpdb->get_results( 'SELECT * FROM ' . self::t( 'events' ) . ' ORDER BY start_date IS NULL, start_date ASC, id DESC' ); // phpcs:ignore WordPress.DB
		}
		return $wpdb->get_results( // phpcs:ignore WordPress.DB
			$wpdb->prepare(
				'SELECT DISTINCT e.* FROM ' . self::t( 'events' ) . ' e LEFT JOIN ' . self::t( 'members' ) . ' m ON m.event_id = e.id AND m.user_id = %d
				 WHERE e.owner_id = %d OR m.id IS NOT NULL ORDER BY e.start_date IS NULL, e.start_date ASC, e.id DESC',
				$user_id,
				$user_id
			)
		);
	}

	/**
	 * Insert / update event.
	 *
	 * @param array $data Data.
	 * @param int   $id   ID (0 = insert).
	 * @return int
	 */
	public static function save_event( array $data, $id = 0 ) {
		global $wpdb;
		$data['updated_at'] = self::now();
		if ( $id ) {
			$wpdb->update( self::t( 'events' ), $data, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
			return (int) $id;
		}
		$data['created_at'] = self::now();
		$wpdb->insert( self::t( 'events' ), $data ); // phpcs:ignore WordPress.DB
		return (int) $wpdb->insert_id;
	}

	/**
	 * Delete event and all its data.
	 *
	 * @param int $id Event.
	 */
	public static function delete_event( $id ) {
		global $wpdb;
		foreach ( self::files( array( 'event_id' => $id ) ) as $f ) {
			ECL_Files::delete( $f );
		}
		foreach ( array( 'items', 'members', 'activity' ) as $t ) {
			$wpdb->delete( self::t( $t ), array( 'event_id' => $id ) ); // phpcs:ignore WordPress.DB
		}
		ECL_Join::purge_event( $id );
		$wpdb->delete( self::t( 'events' ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
	}

	/* ----------------------------------------------------------------- Members */

	/**
	 * Members of event.
	 *
	 * @param int $event_id Event.
	 * @return array
	 */
	public static function members( $event_id ) {
		global $wpdb;
		$rows  = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'members' ) . ' WHERE event_id = %d ORDER BY id', $event_id ) ); // phpcs:ignore WordPress.DB
		$order = array_flip( array_keys( ECL_Modules::event_roles() ) );
		usort(
			$rows,
			static function ( $a, $b ) use ( $order ) {
				$x = isset( $order[ $a->role ] ) ? $order[ $a->role ] : 99;
				$y = isset( $order[ $b->role ] ) ? $order[ $b->role ] : 99;
				return $x === $y ? $a->id - $b->id : $x - $y;
			}
		);
		return $rows;
	}

	/**
	 * Member row for user in event.
	 *
	 * @param int $event_id Event.
	 * @param int $user_id  User.
	 * @return object|null
	 */
	public static function member( $event_id, $user_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'members' ) . ' WHERE event_id = %d AND user_id = %d LIMIT 1', $event_id, $user_id ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Member by id.
	 *
	 * @param int $id ID.
	 * @return object|null
	 */
	public static function member_by_id( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'members' ) . ' WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Add or update member.
	 *
	 * @param array $data Data.
	 * @param int   $id   Member id.
	 * @return int
	 */
	public static function save_member( array $data, $id = 0 ) {
		global $wpdb;
		if ( $id ) {
			$wpdb->update( self::t( 'members' ), $data, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
			return (int) $id;
		}
		$data['created_at'] = self::now();
		$wpdb->insert( self::t( 'members' ), $data ); // phpcs:ignore WordPress.DB
		return (int) $wpdb->insert_id;
	}

	/**
	 * Delete member.
	 *
	 * @param int $id Member id.
	 */
	public static function delete_member( $id ) {
		global $wpdb;
		$wpdb->delete( self::t( 'members' ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Attach pending invites (by email) to a user account.
	 *
	 * @param int $user_id User.
	 */
	public static function claim_invites( $user_id ) {
		global $wpdb;
		$u = get_userdata( $user_id );
		if ( ! $u ) {
			return;
		}
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . self::t( 'members' ) . ' SET user_id = %d WHERE user_id = 0 AND email = %s', $user_id, strtolower( $u->user_email ) ) ); // phpcs:ignore WordPress.DB
		// Invited as Team/Ketua/Admin before registering: lift the global role too,
		// otherwise the dashboard keeps showing "User Biasa".
		foreach ( $wpdb->get_col( $wpdb->prepare( 'SELECT role FROM ' . self::t( 'members' ) . ' WHERE user_id = %d', $user_id ) ) as $role ) { // phpcs:ignore WordPress.DB
			ECL_Join::ensure_global_role( $user_id, $role );
		}
		ECL_Access::flush();
	}

	/**
	 * Users (id => name) that are members of an event, for assignee dropdowns.
	 *
	 * @param int $event_id Event.
	 * @return array
	 */
	public static function member_users( $event_id ) {
		$out = array();
		$ev  = self::event( $event_id );
		if ( $ev && $ev->owner_id ) {
			$out[ (int) $ev->owner_id ] = ecl_user_name( $ev->owner_id );
		}
		foreach ( self::members( $event_id ) as $m ) {
			if ( $m->user_id ) {
				$out[ (int) $m->user_id ] = ecl_user_name( $m->user_id );
			}
		}
		asort( $out );
		return $out;
	}

	/* ------------------------------------------------------------------- Items */

	/**
	 * Decode meta.
	 *
	 * @param object $row Row.
	 * @return object
	 */
	private static function hydrate( $row ) {
		if ( $row ) {
			$row->meta = $row->meta ? json_decode( $row->meta, true ) : array();
			if ( ! is_array( $row->meta ) ) {
				$row->meta = array();
			}
		}
		return $row;
	}

	/**
	 * Get item.
	 *
	 * @param int $id ID.
	 * @return object|null
	 */
	public static function item( $id ) {
		global $wpdb;
		return self::hydrate( $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'items' ) . ' WHERE id = %d', $id ) ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Query items.
	 *
	 * @param array $args event_id, module, status, division_id, vendor_id, assignee_id, search, modules (array), due_before, orderby.
	 * @return array
	 */
	public static function items( array $args ) {
		global $wpdb;
		$where  = array( '1=1' );
		$params = array();
		foreach ( array( 'event_id', 'division_id', 'vendor_id', 'assignee_id' ) as $k ) {
			if ( isset( $args[ $k ] ) && '' !== $args[ $k ] && null !== $args[ $k ] ) {
				$where[]  = "$k = %d";
				$params[] = (int) $args[ $k ];
			}
		}
		if ( isset( $args['id_only'] ) ) {
			$where[]  = 'id = %d';
			$params[] = (int) $args['id_only'];
		}
		if ( ! empty( $args['event_ids'] ) ) {
			$ids     = array_map( 'intval', (array) $args['event_ids'] );
			$where[] = 'event_id IN (' . implode( ',', $ids ) . ')';
		}
		if ( ! empty( $args['module'] ) ) {
			$where[]  = 'module = %s';
			$params[] = $args['module'];
		}
		if ( ! empty( $args['modules'] ) ) {
			$mods    = array_map( 'sanitize_key', (array) $args['modules'] );
			$where[] = "module IN ('" . implode( "','", $mods ) . "')";
		}
		if ( ! empty( $args['status'] ) ) {
			$where[]  = 'status = %s';
			$params[] = $args['status'];
		}
		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[]  = '(title LIKE %s OR description LIKE %s OR meta LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}
		if ( ! empty( $args['has_deadline'] ) ) {
			$where[] = 'deadline IS NOT NULL';
		}
		$order = 'sort ASC, (deadline IS NULL), deadline ASC, id ASC';
		if ( ! empty( $args['orderby'] ) && 'recent' === $args['orderby'] ) {
			$order = 'updated_at DESC';
		}
		$sql = 'SELECT * FROM ' . self::t( 'items' ) . ' WHERE ' . implode( ' AND ', $where ) . ' ORDER BY ' . $order;
		if ( ! empty( $args['limit'] ) ) {
			$sql .= ' LIMIT ' . (int) $args['limit'];
		}
		$rows = $params ? $wpdb->get_results( $wpdb->prepare( $sql, $params ) ) : $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB
		return array_map( array( __CLASS__, 'hydrate' ), (array) $rows );
	}

	/**
	 * Save item.
	 *
	 * @param array $data Data (meta as array).
	 * @param int   $id   ID.
	 * @return int
	 */
	public static function save_item( array $data, $id = 0 ) {
		global $wpdb;
		if ( isset( $data['meta'] ) && is_array( $data['meta'] ) ) {
			$data['meta'] = wp_json_encode( $data['meta'] );
		}
		foreach ( array( 'start_date', 'deadline' ) as $d ) {
			if ( array_key_exists( $d, $data ) && empty( $data[ $d ] ) ) {
				$data[ $d ] = null;
			}
		}
		$data['updated_at'] = self::now();
		if ( $id ) {
			$wpdb->update( self::t( 'items' ), $data, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
			return (int) $id;
		}
		$data['created_at'] = self::now();
		$wpdb->insert( self::t( 'items' ), $data ); // phpcs:ignore WordPress.DB
		return (int) $wpdb->insert_id;
	}

	/**
	 * Delete item (and its files/activity).
	 *
	 * @param int $id Item.
	 */
	public static function delete_item( $id ) {
		global $wpdb;
		foreach ( self::files( array( 'item_id' => $id ) ) as $f ) {
			ECL_Files::delete( $f );
		}
		$wpdb->delete( self::t( 'activity' ), array( 'item_id' => $id ) ); // phpcs:ignore WordPress.DB
		$wpdb->delete( self::t( 'items' ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Map id => title for divisions or vendors of event.
	 *
	 * @param int    $event_id Event.
	 * @param string $module   division|vendor.
	 * @return array
	 */
	public static function options( $event_id, $module ) {
		$out = array();
		foreach ( self::items( array( 'event_id' => $event_id, 'module' => $module ) ) as $r ) {
			$out[ (int) $r->id ] = $r->title;
		}
		return $out;
	}

	/* ------------------------------------------------------------------- Files */

	/**
	 * Query files.
	 *
	 * @param array $args event_id|item_id.
	 * @return array
	 */
	public static function files( array $args ) {
		global $wpdb;
		if ( ! empty( $args['item_id'] ) ) {
			return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'files' ) . ' WHERE item_id = %d ORDER BY id DESC', $args['item_id'] ) ); // phpcs:ignore WordPress.DB
		}
		if ( ! empty( $args['event_id'] ) ) {
			return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'files' ) . ' WHERE event_id = %d ORDER BY id DESC', $args['event_id'] ) ); // phpcs:ignore WordPress.DB
		}
		return array();
	}

	/**
	 * File by id.
	 *
	 * @param int $id ID.
	 * @return object|null
	 */
	public static function file( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'files' ) . ' WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Insert file row.
	 *
	 * @param array $data Data.
	 * @return int
	 */
	public static function add_file( array $data ) {
		global $wpdb;
		$data['created_at'] = self::now();
		$wpdb->insert( self::t( 'files' ), $data ); // phpcs:ignore WordPress.DB
		return (int) $wpdb->insert_id;
	}

	/**
	 * Delete file row.
	 *
	 * @param int $id ID.
	 */
	public static function delete_file_row( $id ) {
		global $wpdb;
		$wpdb->delete( self::t( 'files' ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Count files per item for an event.
	 *
	 * @param int $event_id Event.
	 * @return array item_id => count
	 */
	public static function file_counts( $event_id ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT item_id, COUNT(*) c FROM ' . self::t( 'files' ) . ' WHERE event_id = %d GROUP BY item_id', $event_id ) ); // phpcs:ignore WordPress.DB
		$out  = array();
		foreach ( $rows as $r ) {
			$out[ (int) $r->item_id ] = (int) $r->c;
		}
		return $out;
	}

	/* ---------------------------------------------------------------- Activity */

	/**
	 * Log activity / comment.
	 *
	 * @param int    $event_id Event.
	 * @param int    $item_id  Item.
	 * @param string $message  Message.
	 * @param string $type     log|comment.
	 */
	public static function log( $event_id, $item_id, $message, $type = 'log' ) {
		global $wpdb;
		$wpdb->insert( // phpcs:ignore WordPress.DB
			self::t( 'activity' ),
			array(
				'event_id'   => (int) $event_id,
				'item_id'    => (int) $item_id,
				'user_id'    => get_current_user_id(),
				'type'       => $type,
				'message'    => $message,
				'created_at' => self::now(),
			)
		);
	}

	/**
	 * Activity list.
	 *
	 * @param array $args event_id|item_id, limit.
	 * @return array
	 */
	public static function activity( array $args ) {
		global $wpdb;
		$limit = isset( $args['limit'] ) ? (int) $args['limit'] : 30;
		if ( ! empty( $args['item_id'] ) ) {
			return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'activity' ) . ' WHERE item_id = %d ORDER BY id DESC LIMIT %d', $args['item_id'], $limit ) ); // phpcs:ignore WordPress.DB
		}
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'activity' ) . ' WHERE event_id = %d ORDER BY id DESC LIMIT %d', $args['event_id'], $limit ) ); // phpcs:ignore WordPress.DB
	}

	/* ---------------------------------------------------------------- Consents */

	/**
	 * Record consent proof (UU PDP Pasal 24).
	 *
	 * @param int    $user_id User.
	 * @param string $email   Email.
	 * @param string $context Context (register, oauth_google, ...).
	 * @param string $purpose Purpose key.
	 * @param bool   $granted Granted.
	 */
	public static function consent( $user_id, $email, $context, $purpose, $granted = true ) {
		global $wpdb;
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$wpdb->insert( // phpcs:ignore WordPress.DB
			self::t( 'consents' ),
			array(
				'user_id'        => (int) $user_id,
				'email'          => strtolower( (string) $email ),
				'context'        => substr( sanitize_key( $context ), 0, 40 ),
				'purpose'        => substr( sanitize_key( $purpose ), 0, 60 ),
				'granted'        => $granted ? 1 : 0,
				'notice_version' => ecl_notice_version(),
				'ip_hash'        => $ip ? hash( 'sha256', $ip . wp_salt( 'auth' ) ) : '',
				'created_at'     => self::now(),
			)
		);
	}
}
