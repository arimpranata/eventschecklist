<?php
/**
 * Report calculations (event, division, personal).
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reports.
 */
class ECL_Reports {

	/**
	 * Build summary.
	 *
	 * @param int   $event_id Event.
	 * @param array $filter   division_id | assignee_id.
	 * @return array
	 */
	public static function summary( $event_id, array $filter = array() ) {
		$mods      = ECL_Modules::all();
		$divisions = ECL_Repo::items( array( 'event_id' => $event_id, 'module' => 'division' ) );
		$div_map   = array();
		foreach ( $divisions as $d ) {
			$div_map[ (int) $d->id ] = $d;
		}

		$out = array(
			'overall'    => array( 'pct' => 0, 'total' => 0, 'done' => 0, 'overdue' => 0, 'active' => 0 ),
			'modules'    => array(),
			'divisions'  => array(),
			'people'     => array(),
			'upcoming'   => array(),
			'overdue'    => array(),
			'budget_cat' => array(),
			'pipeline'   => array(),
			'design'     => array( 'status' => array(), 'type' => array() ),
			'money'      => array(
				'budget_plan'   => 0,
				'budget_actual' => 0,
				'sponsor_plan'  => 0,
				'sponsor_deal'  => 0,
				'vendor_plan'   => 0,
				'vendor_paid'   => 0,
			),
			'counts'     => array(),
		);

		foreach ( $div_map as $id => $d ) {
			$out['divisions'][ $id ] = array(
				'name'    => $d->title,
				'color'   => ! empty( $d->meta['color'] ) ? $d->meta['color'] : '#7c3aed',
				'leader'  => (int) $d->assignee_id,
				'total'   => 0,
				'done'    => 0,
				'overdue' => 0,
				'sum'     => 0,
				'pct'     => 0,
				'plan'    => 0,
				'actual'  => 0,
			);
		}
		// Fallback leader: member with the "division_lead" role in that division.
		foreach ( ECL_Repo::members( $event_id ) as $mem ) {
			if ( 'division_lead' === $mem->role && $mem->user_id && isset( $out['divisions'][ (int) $mem->division_id ] ) && ! $out['divisions'][ (int) $mem->division_id ]['leader'] ) {
				$out['divisions'][ (int) $mem->division_id ]['leader'] = (int) $mem->user_id;
			}
		}
		$out['divisions'][0] = array( 'name' => __( 'Tanpa Divisi', 'eventchecklist' ), 'color' => '#94a3b8', 'leader' => 0, 'total' => 0, 'done' => 0, 'overdue' => 0, 'sum' => 0, 'pct' => 0, 'plan' => 0, 'actual' => 0 );

		$sum   = 0;
		$today = ecl_today();
		$soon  = gmdate( 'Y-m-d', strtotime( $today . ' +14 days' ) );

		foreach ( $mods as $mk => $def ) {
			if ( ! ECL_Access::can_view_module( $event_id, $mk ) ) {
				continue;
			}
			$args = ECL_Access::scope_query( $event_id, $mk, array_merge( array( 'event_id' => $event_id, 'module' => $mk ), $filter ) );
			$rows = ECL_Repo::items( $args );
			$out['counts'][ $mk ] = count( $rows );
			$m = array( 'total' => 0, 'done' => 0, 'overdue' => 0, 'pct' => 0, 'sum' => 0, 'plan' => 0, 'actual' => 0, 'counted' => ECL_Modules::counts_progress( $mk ) );

			foreach ( $rows as $it ) {
				$p = ECL_Modules::item_progress( $it );
				if ( 'budget' === $mk ) {
					$out['money']['budget_plan']   += (float) $it->amount_plan;
					$out['money']['budget_actual'] += (float) $it->amount_actual;
					$cat = ! empty( $it->meta['category'] ) ? $it->meta['category'] : 'other';
					if ( ! isset( $out['budget_cat'][ $cat ] ) ) {
						$out['budget_cat'][ $cat ] = array( 'plan' => 0, 'actual' => 0 );
					}
					if ( null !== $p ) {
						$out['budget_cat'][ $cat ]['plan']   += (float) $it->amount_plan;
						$out['budget_cat'][ $cat ]['actual'] += (float) $it->amount_actual;
					}
					$dk = isset( $out['divisions'][ (int) $it->division_id ] ) ? (int) $it->division_id : 0;
					$out['divisions'][ $dk ]['plan']   += (float) $it->amount_plan;
					$out['divisions'][ $dk ]['actual'] += (float) $it->amount_actual;
				}
				if ( 'sponsor' === $mk ) {
					if ( ! isset( $out['pipeline'][ $it->status ] ) ) {
						$out['pipeline'][ $it->status ] = array( 'count' => 0, 'plan' => 0, 'actual' => 0 );
					}
					++$out['pipeline'][ $it->status ]['count'];
					$out['pipeline'][ $it->status ]['plan']   += (float) $it->amount_plan;
					$out['pipeline'][ $it->status ]['actual'] += (float) $it->amount_actual;
					if ( null !== $p ) {
						$out['money']['sponsor_plan'] += (float) $it->amount_plan;
						$out['money']['sponsor_deal'] += (float) $it->amount_actual;
					}
				}
				if ( 'vendor' === $mk && null !== $p ) {
					$out['money']['vendor_plan'] += (float) $it->amount_plan;
					$out['money']['vendor_paid'] += (float) $it->amount_actual;
				}
				if ( 'design' === $mk ) {
					$out['design']['status'][ $it->status ] = isset( $out['design']['status'][ $it->status ] ) ? $out['design']['status'][ $it->status ] + 1 : 1;
					$t = ! empty( $it->meta['design_type'] ) ? $it->meta['design_type'] : 'other';
					if ( ! isset( $out['design']['type'][ $t ] ) ) {
						$out['design']['type'][ $t ] = array( 'total' => 0, 'done' => 0 );
					}
					++$out['design']['type'][ $t ]['total'];
					if ( 100 === $p ) {
						++$out['design']['type'][ $t ]['done'];
					}
				}

				if ( ! $m['counted'] || null === $p ) {
					continue;
				}
				++$m['total'];
				$m['sum'] += $p;
				$overdue   = ECL_Modules::is_overdue( $it );
				if ( 100 === $p ) {
					++$m['done'];
				}
				if ( $overdue ) {
					++$m['overdue'];
					$out['overdue'][] = $it;
				} elseif ( $p < 100 && $it->deadline && $it->deadline >= $today && $it->deadline <= $soon ) {
					$out['upcoming'][] = $it;
				}

				$dk = isset( $out['divisions'][ (int) $it->division_id ] ) ? (int) $it->division_id : 0;
				++$out['divisions'][ $dk ]['total'];
				$out['divisions'][ $dk ]['sum'] += $p;
				if ( 100 === $p ) {
					++$out['divisions'][ $dk ]['done'];
				}
				if ( $overdue ) {
					++$out['divisions'][ $dk ]['overdue'];
				}

				$uid = (int) $it->assignee_id;
				if ( ! isset( $out['people'][ $uid ] ) ) {
					$out['people'][ $uid ] = array( 'total' => 0, 'done' => 0, 'overdue' => 0, 'sum' => 0 );
				}
				++$out['people'][ $uid ]['total'];
				$out['people'][ $uid ]['sum'] += $p;
				if ( 100 === $p ) {
					++$out['people'][ $uid ]['done'];
				}
				if ( $overdue ) {
					++$out['people'][ $uid ]['overdue'];
				}
			}
			$m['pct']             = $m['total'] ? (int) round( $m['sum'] / $m['total'] ) : 0;
			$out['modules'][ $mk ] = $m;

			if ( $m['counted'] ) {
				$out['overall']['total']   += $m['total'];
				$out['overall']['done']    += $m['done'];
				$out['overall']['overdue'] += $m['overdue'];
				$sum                       += $m['sum'];
			}
		}

		$out['overall']['pct']    = $out['overall']['total'] ? (int) round( $sum / $out['overall']['total'] ) : 0;
		$out['overall']['active'] = $out['overall']['total'] - $out['overall']['done'];

		foreach ( $out['divisions'] as $k => $d ) {
			$out['divisions'][ $k ]['pct'] = $d['total'] ? (int) round( $d['sum'] / $d['total'] ) : 0;
			if ( 0 === $k && 0 === $d['total'] && 0.0 === (float) $d['plan'] ) {
				unset( $out['divisions'][0] );
			}
		}
		foreach ( $out['people'] as $k => $p ) {
			$out['people'][ $k ]['pct'] = $p['total'] ? (int) round( $p['sum'] / $p['total'] ) : 0;
		}
		uasort(
			$out['people'],
			static function ( $a, $b ) {
				return $b['total'] - $a['total'];
			}
		);
		$by_deadline = static function ( $a, $b ) {
			return strcmp( (string) $a->deadline, (string) $b->deadline );
		};
		usort( $out['upcoming'], $by_deadline );
		usort( $out['overdue'], $by_deadline );
		return $out;
	}

	/**
	 * Health label for a percentage vs. elapsed time.
	 *
	 * @param object $event Event.
	 * @param int    $pct   Progress.
	 * @return array [label, color]
	 */
	public static function health( $event, $pct ) {
		if ( empty( $event->start_date ) ) {
			return array( __( 'Jadwal belum ditentukan', 'eventchecklist' ), '#64748b' );
		}
		$days = ecl_days_left( $event->start_date );
		if ( $days < 0 ) {
			return array( __( 'Event telah lewat', 'eventchecklist' ), '#64748b' );
		}
		$expected = max( 0, min( 100, 100 - ( $days / 60 * 100 ) ) );
		$gap      = $pct - $expected;
		if ( $gap >= -5 ) {
			return array( __( 'On track', 'eventchecklist' ), '#16a34a' );
		}
		if ( $gap >= -20 ) {
			return array( __( 'Perlu perhatian', 'eventchecklist' ), '#f59e0b' );
		}
		return array( __( 'Berisiko terlambat', 'eventchecklist' ), '#dc2626' );
	}
}
