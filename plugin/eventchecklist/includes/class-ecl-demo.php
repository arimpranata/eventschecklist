<?php
/**
 * Public demo: two showcase events filled with sample data that visitors
 * can open read-only, without an account.
 *
 * Only events created here (stored in the ecl_demo_events option) can ever be
 * public, so a real event can never be exposed by mistake. Demo data holds no
 * real people: names are samples and contact fields stay empty.
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Demo.
 */
class ECL_Demo {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_post_ecl_demo', array( __CLASS__, 'handle' ) );
	}

	/**
	 * Demo event ids.
	 *
	 * @return int[]
	 */
	public static function ids() {
		return array_values( array_filter( array_map( 'absint', (array) get_option( 'ecl_demo_events', array() ) ) ) );
	}

	/**
	 * Is the public demo switched on?
	 *
	 * @return bool
	 */
	public static function enabled() {
		return (bool) ecl_opt( 'demo_public', 1 ) && self::ids();
	}

	/**
	 * Is this a demo event?
	 *
	 * @param int $event_id Event.
	 * @return bool
	 */
	public static function is_demo( $event_id ) {
		return in_array( (int) $event_id, self::ids(), true );
	}

	/**
	 * May anyone open this event read-only?
	 *
	 * @param int $event_id Event.
	 * @return bool
	 */
	public static function is_public( $event_id ) {
		return $event_id && self::enabled() && self::is_demo( $event_id );
	}

	/**
	 * Is the current visitor looking at a demo they are not a member of?
	 *
	 * @param int $event_id Event.
	 * @return bool
	 */
	public static function is_visitor( $event_id ) {
		return 'demo' === ECL_Access::role( $event_id );
	}

	/**
	 * Public demo events with headline numbers (for the landing page).
	 *
	 * @return array
	 */
	public static function showcase() {
		if ( ! self::enabled() ) {
			return array();
		}
		$out = array();
		foreach ( self::ids() as $id ) {
			$e = ECL_Repo::event( $id );
			if ( ! $e ) {
				continue;
			}
			$sum    = ECL_Reports::summary( $id );
			$counts = array();
			foreach ( array( 'timeline', 'design', 'division', 'vendor', 'sponsor', 'budget' ) as $m ) {
				$counts[ $m ] = count( ECL_Repo::items( array( 'event_id' => $id, 'module' => $m ) ) );
			}
			$out[] = array(
				'event'   => $e,
				'pct'     => (int) $sum['overall']['pct'],
				'done'    => (int) $sum['overall']['done'],
				'total'   => (int) $sum['overall']['total'],
				'overdue' => (int) $sum['overall']['overdue'],
				'counts'  => $counts,
				'url'     => ECL_Frontend::url( array( 'ecl_event' => $id ) ),
				'report'  => ECL_Frontend::url( array( 'ecl_event' => $id, 'ecl_view' => 'report' ) ),
				'gantt'   => ECL_Frontend::url( array( 'ecl_event' => $id, 'ecl_module' => 'timeline' ) ),
				'design'  => ECL_Frontend::url( array( 'ecl_event' => $id, 'ecl_module' => 'design' ) ),
			);
		}
		return $out;
	}

	/**
	 * Admin action: create / refresh / remove the demo events.
	 */
	public static function handle() {
		check_admin_referer( 'ecl_demo' );
		if ( ! current_user_can( 'ecl_manage_all' ) ) {
			wp_die( esc_html__( 'Tidak diizinkan.', 'eventchecklist' ), 403 );
		}
		$do   = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
		$back = admin_url( 'admin.php?page=ecl-settings#ecla-demo' );
		if ( 'remove' === $do ) {
			self::remove();
			$msg = 'demo-removed';
		} else {
			self::remove();
			self::create();
			$msg = 'demo-created';
		}
		wp_safe_redirect( add_query_arg( 'ecl_msg', $msg, $back ) );
		exit;
	}

	/**
	 * Delete every demo event and its data.
	 */
	public static function remove() {
		foreach ( self::ids() as $id ) {
			if ( ECL_Repo::event( $id ) ) {
				ECL_Repo::delete_event( $id );
			}
		}
		delete_option( 'ecl_demo_events' );
	}

	/**
	 * Event definitions.
	 *
	 * @return array
	 */
	private static function definitions() {
		return array(
			array(
				'title'       => 'Bali Authentic Gastronomy 2026',
				'description' => 'Festival gastronomi yang merayakan kuliner autentik Bali: pasar kuliner UMKM, demo masak bersama chef lokal, kelas bumbu base genep, talkshow pangan lokal, dan panggung seni. (Data contoh untuk demo dashboard.)',
				'venue'       => 'Lapangan Renon, Denpasar',
				'start_date'  => '2026-01-30',
				'end_date'    => '2026-02-01',
				'status'      => 'done',
				'color'       => '#e8461e',
				'cutoff'      => 40,  // Days after H: everything due by then is done.
				'leftover'    => 2,   // A few items left open so the report shows real states.
				'sponsors'    => array(
					array( 'Mitra Perbankan Daerah', 'title', 'Perbankan', 250000000, 250000000, 'paid' ),
					array( 'Resort Partner Nusa Dua', 'platinum', 'Hospitality', 150000000, 150000000, 'paid' ),
					array( 'Brand Kopi Bali', 'gold', 'F&B', 75000000, 75000000, 'paid' ),
					array( 'Provider Telekomunikasi', 'gold', 'Telekomunikasi', 75000000, 60000000, 'paid' ),
					array( 'Produsen Air Mineral Lokal', 'silver', 'F&B', 40000000, 0, 'rejected' ),
				),
			),
			array(
				'title'       => 'Sanur Village Festival 2027',
				'description' => 'Perayaan masyarakat desa pesisir yang memaknai ruang kreatif Sanur: seni, budaya, kuliner, olahraga pantai, dan aktivitas warga dalam satu festival. (Data contoh untuk demo dashboard.)',
				'venue'       => 'Pantai Mertasari, Sanur',
				'start_date'  => '2027-08-20',
				'end_date'    => '2027-08-22',
				'status'      => 'preparation',
				'color'       => '#0b4aa2',
				'cutoff'      => -38,
				'leftover'    => 3,
				'sponsors'    => array(
					array( 'Mitra Perbankan Daerah', 'title', 'Perbankan', 350000000, 300000000, 'deal' ),
					array( 'Hotel Partner Sanur', 'platinum', 'Hospitality', 200000000, 0, 'nego' ),
					array( 'Maskapai Partner', 'gold', 'Transportasi', 100000000, 0, 'meeting' ),
					array( 'Brand Minuman Isotonik', 'silver', 'F&B', 50000000, 0, 'followup' ),
					array( 'Dealer Motor Listrik', 'silver', 'Otomotif', 50000000, 0, 'sent' ),
					array( 'Platform Pembayaran Digital', 'bronze', 'Fintech', 25000000, 0, 'prospect' ),
				),
			),
		);
	}

	/**
	 * Create both demo events with sample data.
	 */
	public static function create() {
		$ids = array();
		foreach ( self::definitions() as $d ) {
			$ids[] = self::build( $d );
		}
		update_option( 'ecl_demo_events', $ids, false );
		ECL_Access::flush();
	}

	/**
	 * Date relative to H.
	 *
	 * @param string $day Event date.
	 * @param int    $off Offset days.
	 * @return string
	 */
	private static function h( $day, $off ) {
		return gmdate( 'Y-m-d', strtotime( $day . ' ' . ( $off >= 0 ? '+' : '' ) . (int) $off . ' days' ) );
	}

	/**
	 * Build one demo event.
	 *
	 * @param array $d Definition.
	 * @return int Event id.
	 */
	private static function build( array $d ) {
		$owner = get_current_user_id();
		$id    = ECL_Repo::save_event(
			array(
				'title'          => $d['title'],
				'description'    => $d['description'],
				'venue'          => $d['venue'],
				'start_date'     => $d['start_date'],
				'end_date'       => $d['end_date'],
				'status'         => $d['status'],
				'color'          => $d['color'],
				'allow_requests' => 0,
				'owner_id'       => $owner,
			)
		);
		ECL_Templates_Seed::seed( $id, $d['start_date'] );

		$day  = $d['start_date'];
		$divs = ECL_Repo::options( $id, 'division' );
		$div  = array_flip( $divs );
		$pick = static function ( $name ) use ( $div ) {
			foreach ( $div as $label => $did ) {
				if ( false !== stripos( $label, $name ) ) {
					return (int) $did;
				}
			}
			return 0;
		};
		$add = static function ( $module, $title, $extra = array(), $meta = array() ) use ( $id, $owner ) {
			return ECL_Repo::save_item(
				array_merge(
					array(
						'event_id'   => $id,
						'module'     => $module,
						'title'      => $title,
						'status'     => ECL_Modules::default_status( $module ),
						'created_by' => $owner,
						'meta'       => $meta,
					),
					$extra
				)
			);
		};

		// Sample committee (fictional names, no contact data).
		global $wpdb;
		$t = ECL_Install::table( 'items' );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$t} WHERE event_id = %d AND module = 'team_core'", $id ) ); // phpcs:ignore WordPress.DB
		$core = array(
			array( 'Ni Luh Putu Sari', 'Ketua Panitia', 'Kesekretariatan', 'Arah acara, keputusan akhir, relasi pemangku kepentingan.' ),
			array( 'I Wayan Darma', 'Wakil Ketua', 'Acara', 'Koordinasi antar divisi dan rapat mingguan.' ),
			array( 'Kadek Ayu Lestari', 'Sekretaris', 'Kesekretariatan', 'Surat menyurat, notulen, dan arsip.' ),
			array( 'Komang Adi Saputra', 'Bendahara', 'Kesekretariatan', 'RAB, pembayaran vendor, dan LPJ keuangan.' ),
			array( 'Gede Yoga Pratama', 'Koordinator Acara', 'Acara', 'Rundown, talent, dan panggung.' ),
			array( 'Made Rina Wulandari', 'Koordinator Publikasi', 'Publikasi', 'Materi desain, media sosial, media partner.' ),
			array( 'Putu Eka Wijaya', 'Koordinator Sponsorship', 'Sponsorship', 'Proposal, presentasi, dan kewajiban sponsor.' ),
			array( 'Ketut Surya Atmaja', 'Koordinator Logistik', 'Logistik', 'Venue, vendor produksi, dan loading.' ),
		);
		foreach ( $core as $c ) {
			$add( 'team_core', $c[0], array( 'status' => 'active', 'division_id' => $pick( $c[2] ), 'target' => $c[3] ), array( 'position' => $c[1] ) );
		}
		$support = array(
			array( 'Tim Volunteer Registrasi (12 orang)', 'volunteer', '07.00–13.00', 'Acara' ),
			array( 'Tim Volunteer Area Kuliner (16 orang)', 'volunteer', '10.00–22.00', 'Konsumsi' ),
			array( 'Liaison Officer Tamu VIP (6 orang)', 'lo', 'Sesuai jadwal tamu', 'Sponsorship' ),
			array( 'Crew Panggung (10 orang)', 'crew', '06.00–23.00', 'Logistik' ),
			array( 'Pecalang & Keamanan (20 orang)', 'security', '3 shift', 'Keamanan' ),
			array( 'Tim Medis & Ambulans', 'medic', 'Standby penuh', 'Keamanan' ),
		);
		foreach ( $support as $s ) {
			$add( 'team_support', $s[0], array( 'status' => 'confirmed', 'division_id' => $pick( $s[3] ) ), array( 'role_name' => $s[1], 'shift' => $s[2] ) );
		}

		// Vendors.
		$vendors = array(
			array( 'Vendor Sound & Lighting', 'sound', 185000000, 'Sound system 20.000 W, lighting panggung, LED screen 6x3 m', -20, 'logistik' ),
			array( 'Tenda & Dekorasi Bali', 'decor', 120000000, '40 tenda kuliner 3x3 m, dekorasi gapura & area utama', -10, 'logistik' ),
			array( 'Catering Nusantara', 'catering', 65000000, 'Konsumsi panitia & tamu 3 hari', -3, 'konsumsi' ),
			array( 'Percetakan Denpasar', 'printing', 38000000, 'Spanduk, backdrop, ID card, signage', -12, 'publikasi' ),
			array( 'Dokumentasi & Live Streaming', 'documentation', 45000000, 'Foto, video aftermovie, siaran langsung 3 hari', 0, 'publikasi' ),
		);
		$vmap = array();
		foreach ( $vendors as $v ) {
			$vmap[ $v[0] ] = $add(
				'vendor',
				$v[0],
				array( 'amount_plan' => $v[2], 'deadline' => self::h( $day, $v[4] ), 'start_date' => self::h( $day, $v[4] - 30 ), 'division_id' => $pick( $v[5] ), 'target' => $v[3] ),
				array( 'service' => $v[1] )
			);
		}

		// Budget amounts for the seeded posts + vendors.
		$plan = array(
			'Sewa venue'                     => 75000000,
			'Sound system & lighting'        => 185000000,
			'Cetak materi publikasi'         => 38000000,
			'Konsumsi panitia & tamu'        => 65000000,
			'Honor talent / pembicara'       => 120000000,
			'Dana tak terduga (5–10%)'       => 40000000,
		);
		foreach ( ECL_Repo::items( array( 'event_id' => $id, 'module' => 'budget' ) ) as $b ) {
			if ( isset( $plan[ $b->title ] ) ) {
				ECL_Repo::save_item( array( 'amount_plan' => $plan[ $b->title ], 'deadline' => self::h( $day, -14 ) ), (int) $b->id );
			}
		}
		$add( 'budget', 'Tenda & dekorasi area kuliner', array( 'amount_plan' => 120000000, 'deadline' => self::h( $day, -10 ), 'division_id' => $pick( 'logistik' ), 'vendor_id' => $vmap['Tenda & Dekorasi Bali'] ), array( 'category' => 'production', 'funding' => 'sponsor', 'qty' => 40, 'unit' => 'tenda' ) );
		$add( 'budget', 'Dokumentasi & live streaming', array( 'amount_plan' => 45000000, 'deadline' => self::h( $day, 0 ), 'division_id' => $pick( 'publikasi' ), 'vendor_id' => $vmap['Dokumentasi & Live Streaming'] ), array( 'category' => 'publication', 'funding' => 'sponsor', 'qty' => 1, 'unit' => 'paket' ) );

		// Sponsors.
		foreach ( $d['sponsors'] as $s ) {
			$add(
				'sponsor',
				$s[0],
				array( 'amount_plan' => $s[3], 'amount_actual' => $s[4], 'status' => $s[5], 'start_date' => self::h( $day, -55 ), 'deadline' => self::h( $day, -30 ), 'division_id' => $pick( 'sponsor' ) ),
				array( 'package' => $s[1], 'industry' => $s[2] )
			);
		}

		// Documents.
		$files = array(
			array( 'TOR & konsep acara', 'concept', 'v3', -58 ),
			array( 'Rundown 3 hari', 'rundown', 'v5', -7 ),
			array( 'Layout & denah area', 'layout', 'v4', -15 ),
			array( 'Kontrak vendor sound & lighting', 'contract', 'final', -20 ),
		);
		foreach ( $files as $f ) {
			$add( 'file', $f[0], array( 'deadline' => self::h( $day, $f[3] ), 'division_id' => $pick( 'acara' ) ), array( 'category' => $f[1], 'version' => $f[2] ) );
		}

		self::progress( $id, $day, (int) $d['cutoff'], (int) $d['leftover'] );
		return $id;
	}

	/**
	 * Set statuses as if the committee had worked up to "cutoff" days from H.
	 *
	 * @param int    $id       Event.
	 * @param string $day      H.
	 * @param int    $cutoff   Offset from H.
	 * @param int    $leftover Items due before the cutoff left unfinished (shown as late).
	 */
	private static function progress( $id, $day, $cutoff, $leftover ) {
		$cut  = self::h( $day, $cutoff );
		$soon = self::h( $day, $cutoff + 21 );
		$rows = ECL_Repo::items( array( 'event_id' => $id ) );
		usort(
			$rows,
			static function ( $a, $b ) {
				return strcmp( (string) $b->deadline, (string) $a->deadline );
			}
		);
		$left = $leftover;
		foreach ( $rows as $r ) {
			$m = ECL_Modules::get( $r->module );
			if ( ! $m || 'sponsor' === $r->module || ! empty( $m['roster'] ) || ! $r->deadline ) {
				continue;
			}
			$st   = array_filter(
				$m['statuses'],
				static function ( $s ) {
					return $s['pct'] >= 0;
				}
			);
			$keys = array_keys( $st );
			$done = end( $keys );
			$mid  = $keys[ (int) floor( count( $keys ) / 2 ) ];
			$data = array();
			if ( $r->deadline <= $cut ) {
				if ( $left > 0 && 'file' !== $r->module ) {
					$data['status'] = $mid;
					--$left;
				} else {
					$data['status'] = $done;
					if ( ! empty( $m['money'] ) || 'vendor' === $r->module ) {
						$data['amount_actual'] = (int) round( (float) $r->amount_plan * 0.97 );
					}
				}
			} elseif ( $r->deadline <= $soon ) {
				$data['status'] = $mid;
				if ( 'vendor' === $r->module ) {
					$data['amount_actual'] = (int) round( (float) $r->amount_plan * 0.3 );
				}
			}
			if ( 'design' === $r->module && isset( $data['status'] ) ) {
				$meta             = is_array( $r->meta ) ? $r->meta : array();
				$meta['revision'] = $data['status'] === $done ? 2 : 1;
				$data['meta']     = $meta;
			}
			if ( $data ) {
				ECL_Repo::save_item( $data, (int) $r->id );
			}
		}
	}
}
