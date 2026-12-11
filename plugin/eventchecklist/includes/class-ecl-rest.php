<?php
/**
 * REST API (namespace ecl/v1) — quick status/progress updates and summaries.
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

/**
 * REST.
 */
class ECL_Rest {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * Routes.
	 */
	public static function routes() {
		register_rest_route(
			'ecl/v1',
			'/items/(?P<id>\d+)',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'update_item' ),
				'permission_callback' => static function ( $req ) {
					$item = ECL_Repo::item( (int) $req['id'] );
					return $item && ECL_Access::can_update_item( $item );
				},
				'args'                => array(
					'status'   => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_key' ),
					'progress' => array( 'type' => 'integer' ),
				),
			)
		);
		register_rest_route(
			'ecl/v1',
			'/events/(?P<id>\d+)/summary',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'summary' ),
				'permission_callback' => static function ( $req ) {
					return ECL_Access::can_view_report( (int) $req['id'], 'event' );
				},
			)
		);
	}

	/**
	 * Update status / progress.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function update_item( WP_REST_Request $req ) {
		$item = ECL_Repo::item( (int) $req['id'] );
		$data = array();
		$st   = $req->get_param( 'status' );
		if ( $st ) {
			if ( ! ECL_Access::can_set_status( $item, $st ) ) {
				return new WP_Error( 'ecl_forbidden', __( 'Status ini memerlukan persetujuan Ketua/Admin.', 'eventchecklist' ), array( 'status' => 403 ) );
			}
			$data['status'] = $st;
		}
		if ( null !== $req->get_param( 'progress' ) ) {
			$data['progress'] = max( 0, min( 100, (int) $req->get_param( 'progress' ) ) );
		}
		if ( ! $data ) {
			return new WP_Error( 'ecl_empty', 'Nothing to update', array( 'status' => 400 ) );
		}
		ECL_Repo::save_item( $data, $item->id );
		if ( isset( $data['status'] ) && $data['status'] !== $item->status ) {
			ECL_Repo::log(
				$item->event_id,
				$item->id,
				sprintf(
					/* translators: 1 old 2 new */
					__( 'mengubah status %1$s → %2$s', 'eventchecklist' ),
					ECL_Modules::status( $item->module, $item->status )['label'],
					ECL_Modules::status( $item->module, $data['status'] )['label']
				)
			);
		}
		$fresh = ECL_Repo::item( $item->id );
		$st    = ECL_Modules::status( $fresh->module, $fresh->status );
		return rest_ensure_response(
			array(
				'id'       => (int) $fresh->id,
				'status'   => $fresh->status,
				'label'    => $st['label'],
				'color'    => $st['color'],
				'progress' => ECL_Modules::item_progress( $fresh ),
			)
		);
	}

	/**
	 * Event summary JSON.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response
	 */
	public static function summary( WP_REST_Request $req ) {
		return rest_ensure_response( ECL_Reports::summary( (int) $req['id'] ) );
	}
}
