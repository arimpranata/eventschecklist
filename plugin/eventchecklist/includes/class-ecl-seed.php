<?php
/**
 * Standard event checklist template (seeded on event creation when chosen).
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Seeder.
 */
class ECL_Templates_Seed {

	/**
	 * Date relative to event day (H-n).
	 *
	 * @param string|null $day Event date.
	 * @param int         $off Offset days.
	 * @return string|null
	 */
	private static function h( $day, $off ) {
		if ( ! $day ) {
			return null;
		}
		return gmdate( 'Y-m-d', strtotime( $day . ' ' . ( $off >= 0 ? '+' : '' ) . $off . ' days' ) );
	}

	/**
	 * Seed.
	 *
	 * @param int         $event_id Event.
	 * @param string|null $day      Event start date.
	 */
	public static function seed( $event_id, $day ) {
		$me  = get_current_user_id();
		$add = static function ( $module, $title, $extra = array(), $meta = array() ) use ( $event_id, $me ) {
			return ECL_Repo::save_item(
				array_merge(
					array(
						'event_id'   => $event_id,
						'module'     => $module,
						'title'      => $title,
						'status'     => ECL_Modules::default_status( $module ),
						'created_by' => $me,
						'meta'       => $meta,
					),
					$extra
				)
			);
		};

		$div = array();
		$divisions = array(
			'acara'     => array( 'Acara', '#6029fc', 'Konsep acara, rundown, talent, MC, gladi.' ),
			'pubdes'    => array( 'Publikasi & Desain', '#db2777', 'Materi desain, sosial media, media partner, dokumentasi.' ),
			'sponsor'   => array( 'Sponsorship & Humas', '#ca8a04', 'Proposal sponsor, relasi mitra, tamu VIP.' ),
			'logistik'  => array( 'Logistik & Perlengkapan', '#ea580c', 'Venue, vendor produksi, sound, transport.' ),
			'konsumsi'  => array( 'Konsumsi', '#16a34a', 'Catering panitia, tamu, dan peserta.' ),
			'keamanan'  => array( 'Keamanan & Perizinan', '#dc2626', 'Izin keramaian, keamanan, medis, crowd control.' ),
			'sekretariat' => array( 'Kesekretariatan & Keuangan', '#0891b2', 'Surat menyurat, administrasi, RAB, LPJ.' ),
		);
		foreach ( $divisions as $k => $d ) {
			$div[ $k ] = $add( 'division', $d[0], array( 'status' => 'active', 'description' => $d[2] ), array( 'color' => $d[1] ) );
		}

		foreach ( array( 'Ketua Panitia', 'Wakil Ketua', 'Sekretaris', 'Bendahara' ) as $pos ) {
			$add( 'team_core', $pos . ' (isi nama)', array( 'status' => 'invited' ), array( 'position' => $pos ) );
		}

		$timeline = array(
			array( 'Finalisasi konsep, TOR & tema event', -60, 'acara', 'pra' ),
			array( 'Susun struktur panitia & job description', -58, 'sekretariat', 'pra' ),
			array( 'Penyusunan RAB awal', -55, 'sekretariat', 'pra' ),
			array( 'Proposal sponsor siap kirim', -50, 'sponsor', 'pra' ),
			array( 'Booking venue & tanda tangan kontrak', -45, 'logistik', 'pra' ),
			array( 'Pengajuan izin keramaian', -30, 'keamanan', 'pra' ),
			array( 'Launching publikasi & pendaftaran', -30, 'pubdes', 'pra' ),
			array( 'Konfirmasi talent / pembicara', -21, 'acara', 'pra' ),
			array( 'Technical meeting vendor', -10, 'logistik', 'h-7' ),
			array( 'Final rundown & script MC', -7, 'acara', 'h-7' ),
			array( 'Briefing seluruh panitia & volunteer', -3, 'acara', 'h-7' ),
			array( 'Loading & setting venue', -1, 'logistik', 'h-7' ),
			array( 'Gladi resik', -1, 'acara', 'h-7' ),
			array( 'Hari H — pelaksanaan event', 0, 'acara', 'hari-h' ),
			array( 'Evaluasi panitia', 3, 'sekretariat', 'pasca' ),
			array( 'LPJ & laporan sponsor', 14, 'sekretariat', 'pasca' ),
		);
		foreach ( $timeline as $t ) {
			$add( 'timeline', $t[0], array( 'deadline' => self::h( $day, $t[1] ), 'start_date' => self::h( $day, $t[1] - 3 ), 'division_id' => $div[ $t[2] ] ), array( 'phase' => $t[3] ) );
		}

		$designs = array(
			array( 'Logo & key visual event', 'logo', 'Vector + PNG', -50, 'digital', 'high' ),
			array( 'Desain proposal sponsor', 'print', 'A4 PDF', -52, 'digital', 'high' ),
			array( 'Poster utama', 'poster', 'A3 & 1080x1350 px', -32, 'both', 'high' ),
			array( 'Feed Instagram — teaser', 'feed', '1080x1350 px', -35, 'digital', 'medium' ),
			array( 'Story countdown H-7 s.d. H-1', 'story', '1080x1920 px', -9, 'digital', 'medium' ),
			array( 'Spanduk / banner jalan', 'banner', '1x5 m', -20, 'print', 'medium' ),
			array( 'X-Banner registrasi', 'x-banner', '60x160 cm', -12, 'print', 'medium' ),
			array( 'Backdrop panggung', 'backdrop', '6x3 m', -12, 'print', 'high' ),
			array( 'Photobooth', 'backdrop', '3x2 m', -12, 'print', 'low' ),
			array( 'ID card panitia & tamu', 'idcard', '9x13 cm', -10, 'print', 'medium' ),
			array( 'Sertifikat peserta / narasumber', 'certificate', 'A4 landscape', -7, 'both', 'medium' ),
			array( 'Undangan tamu VIP', 'invitation', 'A5 / PDF digital', -21, 'both', 'high' ),
			array( 'Signage & penunjuk arah', 'signage', 'A3', -7, 'print', 'low' ),
			array( 'Bumper video & LED screen', 'video', '1920x1080 MP4', -5, 'screen', 'medium' ),
			array( 'Kaos / merchandise panitia', 'merch', 'Front & back', -21, 'print', 'medium' ),
		);
		foreach ( $designs as $d ) {
			$add(
				'design',
				$d[0],
				array(
					'start_date'  => self::h( $day, $d[3] - ( 'high' === $d[5] ? 10 : 6 ) ), // Brief masuk: lead time before the deadline.
					'deadline'    => self::h( $day, $d[3] ),
					'division_id' => $div['pubdes'],
					'priority'    => $d[5],
				),
				array( 'design_type' => $d[1], 'dimension' => $d[2], 'channel' => $d[4], 'revision' => 0 )
			);
		}

		$letters = array(
			array( 'Permohonan izin keramaian ke Kepolisian', 'permit', -32 ),
			array( 'Permohonan peminjaman venue', 'loan', -46 ),
			array( 'Surat pengantar proposal sponsor', 'sponsor', -50 ),
			array( 'Undangan tamu VIP / pejabat', 'invitation', -14 ),
			array( 'SK susunan panitia', 'sk', -57 ),
		);
		foreach ( $letters as $l ) {
			$add( 'letter', $l[0], array( 'deadline' => self::h( $day, $l[2] ), 'division_id' => $div['sekretariat'] ), array( 'direction' => 'out', 'letter_type' => $l[1] ) );
		}

		$budget = array(
			array( 'Sewa venue', 'venue', 'logistik' ),
			array( 'Sound system & lighting', 'equipment', 'logistik' ),
			array( 'Cetak materi publikasi', 'publication', 'pubdes' ),
			array( 'Konsumsi panitia & tamu', 'consumption', 'konsumsi' ),
			array( 'Honor talent / pembicara', 'talent', 'acara' ),
			array( 'Dana tak terduga (5–10%)', 'contingency', 'sekretariat' ),
		);
		foreach ( $budget as $b ) {
			$add( 'budget', $b[0], array( 'division_id' => $div[ $b[2] ] ), array( 'category' => $b[1], 'funding' => 'internal', 'qty' => 1, 'unit' => 'paket' ) );
		}
	}
}
