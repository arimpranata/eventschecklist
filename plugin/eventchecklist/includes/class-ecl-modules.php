<?php
/**
 * Module registry: Timeline, Desain, Files, Divisi, Vendor, Team Inti, Team Pendukung,
 * Surat Menyurat, RAB, Proposal Sponsor. Filterable with `ecl_modules`.
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Modules.
 */
class ECL_Modules {

	/**
	 * Columns stored directly in the items table (everything else lives in `meta` JSON).
	 */
	const COLUMNS = array( 'title', 'description', 'status', 'priority', 'division_id', 'vendor_id', 'assignee_id', 'start_date', 'deadline', 'target', 'progress', 'amount_plan', 'amount_actual' );

	/**
	 * Cache.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Priority options.
	 *
	 * @return array
	 */
	public static function priorities() {
		return array(
			'low'    => array( __( 'Rendah', 'eventchecklist' ), '#64748b' ),
			'medium' => array( __( 'Sedang', 'eventchecklist' ), '#0ea5e9' ),
			'high'   => array( __( 'Tinggi', 'eventchecklist' ), '#f59e0b' ),
			'urgent' => array( __( 'Mendesak', 'eventchecklist' ), '#dc2626' ),
		);
	}

	/**
	 * Event-level roles.
	 *
	 * @return array
	 */
	public static function event_roles() {
		return array(
			'chair'         => __( 'Ketua Event', 'eventchecklist' ),
			'admin'         => __( 'Admin Event', 'eventchecklist' ),
			'division_lead' => __( 'Ketua Divisi', 'eventchecklist' ),
			'team'          => __( 'Team', 'eventchecklist' ),
			'team_design'    => __( 'Team · Desain', 'eventchecklist' ),
			'team_marketing' => __( 'Team · Marketing', 'eventchecklist' ),
			'team_finance'   => __( 'Team · Akunting', 'eventchecklist' ),
			'team_sponsor'   => __( 'Team · Sponsorship', 'eventchecklist' ),
			'team_admin'     => __( 'Team · Administrasi', 'eventchecklist' ),
			'vendor'        => __( 'Vendor', 'eventchecklist' ),
			'viewer'        => __( 'Viewer', 'eventchecklist' ),
		);
	}

	/**
	 * Team positions (jabatan khusus): role key => short label.
	 * Each position works like "Team" but has its own row in Akses Menu.
	 *
	 * @return array
	 */
	public static function team_positions() {
		return array(
			'team_design'    => __( 'Desain', 'eventchecklist' ),
			'team_marketing' => __( 'Marketing', 'eventchecklist' ),
			'team_finance'   => __( 'Akunting', 'eventchecklist' ),
			'team_sponsor'   => __( 'Sponsorship', 'eventchecklist' ),
			'team_admin'     => __( 'Administrasi', 'eventchecklist' ),
		);
	}

	/**
	 * Event statuses.
	 *
	 * @return array
	 */
	public static function event_statuses() {
		return array(
			'planning'   => array( __( 'Perencanaan', 'eventchecklist' ), '#6366f1' ),
			'preparation' => array( __( 'Persiapan', 'eventchecklist' ), '#0ea5e9' ),
			'running'    => array( __( 'Berlangsung', 'eventchecklist' ), '#16a34a' ),
			'done'       => array( __( 'Selesai', 'eventchecklist' ), '#64748b' ),
			'cancelled'  => array( __( 'Dibatalkan', 'eventchecklist' ), '#dc2626' ),
		);
	}

	/**
	 * Status helper: [label, percent (-1 = closed/excluded), color].
	 *
	 * @param string $l Label.
	 * @param int    $p Percent.
	 * @param string $c Color.
	 * @return array
	 */
	private static function s( $l, $p, $c ) {
		return array(
			'label' => $l,
			'pct'   => $p,
			'color' => $c,
		);
	}

	/**
	 * All modules.
	 *
	 * Field definition keys: label, type (text|textarea|select|number|money|date|user|division|vendor|progress|url|email|tel|priority|color),
	 * options (select), col (true = DB column), req (required), help, half (layout).
	 *
	 * @return array
	 */
	public static function all() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}

		$c_title    = array( 'label' => __( 'Judul', 'eventchecklist' ), 'type' => 'text', 'col' => true, 'req' => true );
		$c_desc     = array( 'label' => __( 'Deskripsi / Catatan', 'eventchecklist' ), 'type' => 'textarea', 'col' => true );
		$c_priority = array( 'label' => __( 'Prioritas', 'eventchecklist' ), 'type' => 'priority', 'col' => true, 'half' => true );
		$c_division = array( 'label' => __( 'Divisi', 'eventchecklist' ), 'type' => 'division', 'col' => true, 'half' => true );
		$c_vendor   = array( 'label' => __( 'Vendor', 'eventchecklist' ), 'type' => 'vendor', 'col' => true, 'half' => true );
		$c_assignee = array( 'label' => __( 'Penanggung Jawab (PIC)', 'eventchecklist' ), 'type' => 'user', 'col' => true, 'half' => true );
		$c_start    = array( 'label' => __( 'Tanggal Mulai', 'eventchecklist' ), 'type' => 'date', 'col' => true, 'half' => true );
		$c_deadline = array( 'label' => __( 'Deadline', 'eventchecklist' ), 'type' => 'date', 'col' => true, 'half' => true );
		$c_target   = array( 'label' => __( 'Target / Output', 'eventchecklist' ), 'type' => 'text', 'col' => true, 'help' => __( 'Contoh: 3 opsi desain, 500 peserta, ttd Kepala Dinas', 'eventchecklist' ) );
		$c_progress = array( 'label' => __( 'Progress (%)', 'eventchecklist' ), 'type' => 'progress', 'col' => true, 'half' => true );

		$modules = array(

			'timeline'     => array(
				'label'      => __( 'Timeline', 'eventchecklist' ),
				'singular'   => __( 'Agenda / Milestone', 'eventchecklist' ),
				'icon'       => 'timeline',
				'color'      => '#6029fc',
				'desc'       => __( 'Milestone & jadwal kerja dari persiapan sampai hari H.', 'eventchecklist' ),
				'create'     => 'team',
				'progress'   => true,
				'statuses'   => array(
					'todo'     => self::s( __( 'Belum Mulai', 'eventchecklist' ), 0, '#94a3b8' ),
					'progress' => self::s( __( 'Berjalan', 'eventchecklist' ), 50, '#0ea5e9' ),
					'blocked'  => self::s( __( 'Terkendala', 'eventchecklist' ), 25, '#dc2626' ),
					'done'     => self::s( __( 'Selesai', 'eventchecklist' ), 100, '#16a34a' ),
				),
				'fields'     => array(
					'title'       => $c_title,
					'phase'       => array( 'label' => __( 'Fase', 'eventchecklist' ), 'type' => 'select', 'half' => true, 'options' => array( 'pra' => __( 'Pra-Event', 'eventchecklist' ), 'h-7' => __( 'H-7 s.d. H-1', 'eventchecklist' ), 'hari-h' => __( 'Hari H', 'eventchecklist' ), 'pasca' => __( 'Pasca Event', 'eventchecklist' ) ) ),
					'location'    => array( 'label' => __( 'Lokasi', 'eventchecklist' ), 'type' => 'text', 'half' => true ),
					'start_date'  => $c_start,
					'deadline'    => $c_deadline,
					'division_id' => $c_division,
					'assignee_id' => $c_assignee,
					'priority'    => $c_priority,
					'progress'    => $c_progress,
					'target'      => $c_target,
					'description' => $c_desc,
				),
				'columns'    => array( 'title', 'start_date', 'deadline', 'division_id', 'assignee_id', 'progress', 'status' ),
			),

			'design'       => array(
				'label'      => __( 'Daftar Desain', 'eventchecklist' ),
				'singular'   => __( 'Desain', 'eventchecklist' ),
				'icon'       => 'design',
				'color'      => '#db2777',
				'desc'       => __( 'Semua materi desain: poster, backdrop, ID card, sertifikat, konten sosial media, dll.', 'eventchecklist' ),
				'create'     => 'team',
				'approval'   => array( 'approved', 'done' ),
				'approve_by' => 'lead',
				'statuses'   => array(
					'brief'    => self::s( __( 'Brief', 'eventchecklist' ), 5, '#94a3b8' ),
					'queue'    => self::s( __( 'Antrian', 'eventchecklist' ), 10, '#a855f7' ),
					'progress' => self::s( __( 'Dikerjakan', 'eventchecklist' ), 40, '#0ea5e9' ),
					'review'   => self::s( __( 'Review', 'eventchecklist' ), 70, '#f59e0b' ),
					'revision' => self::s( __( 'Revisi', 'eventchecklist' ), 55, '#f97316' ),
					'approved' => self::s( __( 'Disetujui', 'eventchecklist' ), 90, '#22c55e' ),
					'done'     => self::s( __( 'Final / Terbit', 'eventchecklist' ), 100, '#15803d' ),
					'cancel'   => self::s( __( 'Batal', 'eventchecklist' ), -1, '#64748b' ),
				),
				'fields'     => array(
					'title'        => $c_title,
					'design_type'  => array(
						'label'   => __( 'Jenis Desain', 'eventchecklist' ),
						'type'    => 'select',
						'half'    => true,
						'req'     => true,
						'options' => array(
							'poster'      => 'Poster',
							'banner'      => 'Banner / Spanduk',
							'backdrop'    => 'Backdrop / Photobooth',
							'x-banner'    => 'X-Banner / Roll-up',
							'idcard'      => 'ID Card / Name Tag',
							'certificate' => 'Sertifikat / Piagam',
							'invitation'  => 'Undangan',
							'feed'        => 'Feed Instagram',
							'story'       => 'Story / Reels Cover',
							'video'       => 'Video / Motion',
							'logo'        => 'Logo / Identitas',
							'merch'       => 'Merchandise / Kaos',
							'signage'     => 'Signage / Penunjuk Arah',
							'stage'       => 'Panggung / LED Screen',
							'print'       => 'Materi Cetak Lainnya',
							'other'       => 'Lainnya',
						),
					),
					'channel'      => array( 'label' => __( 'Media / Platform', 'eventchecklist' ), 'type' => 'select', 'half' => true, 'options' => array( 'print' => 'Cetak', 'digital' => 'Digital / Sosmed', 'screen' => 'Layar / LED', 'both' => 'Cetak & Digital' ) ),
					'dimension'    => array( 'label' => __( 'Ukuran / Dimensi', 'eventchecklist' ), 'type' => 'text', 'half' => true, 'help' => __( 'Contoh: 3x4 m, A3, 1080x1350 px', 'eventchecklist' ) ),
					'file_format'  => array( 'label' => __( 'Format Output', 'eventchecklist' ), 'type' => 'text', 'half' => true, 'help' => __( 'Contoh: PDF CMYK 300dpi, PNG, MP4', 'eventchecklist' ) ),
					'quantity'     => array( 'label' => __( 'Jumlah Cetak', 'eventchecklist' ), 'type' => 'number', 'half' => true ),
					'revision'     => array( 'label' => __( 'Revisi ke-', 'eventchecklist' ), 'type' => 'number', 'half' => true ),
					'assignee_id'  => array( 'label' => __( 'Desainer (PIC)', 'eventchecklist' ), 'type' => 'user', 'col' => true, 'half' => true ),
					'division_id'  => array( 'label' => __( 'Divisi Pemohon', 'eventchecklist' ), 'type' => 'division', 'col' => true, 'half' => true ),
					'vendor_id'    => array( 'label' => __( 'Vendor Cetak/Produksi', 'eventchecklist' ), 'type' => 'vendor', 'col' => true, 'half' => true ),
					'priority'     => $c_priority,
					'start_date'   => array( 'label' => __( 'Brief Masuk', 'eventchecklist' ), 'type' => 'date', 'col' => true, 'half' => true ),
					'deadline'     => array( 'label' => __( 'Deadline Desain', 'eventchecklist' ), 'type' => 'date', 'col' => true, 'half' => true ),
					'publish_date' => array( 'label' => __( 'Tanggal Cetak / Tayang', 'eventchecklist' ), 'type' => 'date', 'half' => true ),
					'reference'    => array( 'label' => __( 'Link Referensi / Drive', 'eventchecklist' ), 'type' => 'url', 'half' => true ),
					'copywriting'  => array( 'label' => __( 'Copywriting / Teks Wajib', 'eventchecklist' ), 'type' => 'textarea' ),
					'target'       => $c_target,
					'description'  => array( 'label' => __( 'Brief / Catatan Revisi', 'eventchecklist' ), 'type' => 'textarea', 'col' => true ),
				),
				'columns'    => array( 'title', 'meta:design_type', 'meta:dimension', 'assignee_id', 'deadline', 'meta:revision', 'status' ),
				'board'      => true,
			),

			'file'         => array(
				'label'    => __( 'Files', 'eventchecklist' ),
				'singular' => __( 'Dokumen', 'eventchecklist' ),
				'icon'     => 'file',
				'color'    => '#0891b2',
				'desc'     => __( 'Pusat dokumen: konsep, rundown, layout, kontrak, laporan, foto.', 'eventchecklist' ),
				'create'   => 'team',
				'no_progress' => true,
				'statuses' => array(
					'draft'  => self::s( __( 'Draft', 'eventchecklist' ), 30, '#94a3b8' ),
					'review' => self::s( __( 'Review', 'eventchecklist' ), 70, '#f59e0b' ),
					'final'  => self::s( __( 'Final', 'eventchecklist' ), 100, '#16a34a' ),
					'archive' => self::s( __( 'Arsip', 'eventchecklist' ), -1, '#64748b' ),
				),
				'fields'   => array(
					'title'       => $c_title,
					'category'    => array( 'label' => __( 'Kategori', 'eventchecklist' ), 'type' => 'select', 'half' => true, 'options' => array( 'concept' => 'Konsep / TOR', 'rundown' => 'Rundown', 'layout' => 'Layout / Denah', 'contract' => 'Kontrak / MoU', 'report' => 'Laporan', 'photo' => 'Foto / Dokumentasi', 'legal' => 'Perizinan', 'other' => 'Lainnya' ) ),
					'version'     => array( 'label' => __( 'Versi', 'eventchecklist' ), 'type' => 'text', 'half' => true ),
					'division_id' => $c_division,
					'assignee_id' => $c_assignee,
					'deadline'    => $c_deadline,
					'link'        => array( 'label' => __( 'Link Eksternal', 'eventchecklist' ), 'type' => 'url', 'half' => true ),
					'description' => $c_desc,
				),
				'columns'  => array( 'title', 'meta:category', 'meta:version', 'division_id', 'assignee_id', 'status' ),
			),

			'division'     => array(
				'label'    => __( 'Divisi', 'eventchecklist' ),
				'singular' => __( 'Divisi', 'eventchecklist' ),
				'icon'     => 'division',
				'color'    => '#7c3aed',
				'desc'     => __( 'Struktur divisi, ketua divisi, dan job description.', 'eventchecklist' ),
				'create'   => 'manage',
				'roster'   => true,
				'statuses' => array(
					'active' => self::s( __( 'Aktif', 'eventchecklist' ), -1, '#16a34a' ),
					'inactive' => self::s( __( 'Nonaktif', 'eventchecklist' ), -1, '#64748b' ),
				),
				'fields'   => array(
					'title'       => array( 'label' => __( 'Nama Divisi', 'eventchecklist' ), 'type' => 'text', 'col' => true, 'req' => true ),
					'assignee_id' => array( 'label' => __( 'Ketua Divisi', 'eventchecklist' ), 'type' => 'user', 'col' => true, 'half' => true ),
					'color'       => array( 'label' => __( 'Warna Label', 'eventchecklist' ), 'type' => 'color', 'half' => true ),
					'target'      => array( 'label' => __( 'Target Divisi', 'eventchecklist' ), 'type' => 'text', 'col' => true ),
					'description' => array( 'label' => __( 'Job Description', 'eventchecklist' ), 'type' => 'textarea', 'col' => true ),
				),
				'columns'  => array( 'title', 'assignee_id', 'target', 'status' ),
			),

			'vendor'       => array(
				'label'      => __( 'Vendor', 'eventchecklist' ),
				'singular'   => __( 'Vendor', 'eventchecklist' ),
				'icon'       => 'vendor',
				'color'      => '#ea580c',
				'desc'       => __( 'Daftar vendor, nilai kontrak, pembayaran, dan progres pekerjaan.', 'eventchecklist' ),
				'create'     => 'lead',
				'restricted' => true,
				'approval'   => array( 'contract', 'paid' ),
				'approve_by' => 'manage',
				'statuses'   => array(
					'prospect'  => self::s( __( 'Prospek', 'eventchecklist' ), 10, '#94a3b8' ),
					'quotation' => self::s( __( 'Penawaran', 'eventchecklist' ), 25, '#a855f7' ),
					'nego'      => self::s( __( 'Negosiasi', 'eventchecklist' ), 40, '#f59e0b' ),
					'contract'  => self::s( __( 'Kontrak / DP', 'eventchecklist' ), 60, '#0ea5e9' ),
					'working'   => self::s( __( 'Pengerjaan', 'eventchecklist' ), 75, '#6366f1' ),
					'delivered' => self::s( __( 'Selesai Kerja', 'eventchecklist' ), 90, '#22c55e' ),
					'paid'      => self::s( __( 'Lunas', 'eventchecklist' ), 100, '#15803d' ),
					'rejected'  => self::s( __( 'Tidak Dipakai', 'eventchecklist' ), -1, '#64748b' ),
				),
				'fields'     => array(
					'title'          => array( 'label' => __( 'Nama Vendor / Perusahaan', 'eventchecklist' ), 'type' => 'text', 'col' => true, 'req' => true ),
					'service'        => array( 'label' => __( 'Kategori Layanan', 'eventchecklist' ), 'type' => 'select', 'half' => true, 'options' => array( 'venue' => 'Venue', 'catering' => 'Catering / F&B', 'sound' => 'Sound & Lighting', 'stage' => 'Panggung & Rigging', 'printing' => 'Percetakan', 'multimedia' => 'Multimedia / LED', 'decor' => 'Dekorasi', 'docs' => 'Dokumentasi', 'transport' => 'Transportasi', 'talent' => 'Talent / MC', 'security' => 'Keamanan', 'merch' => 'Merchandise', 'other' => 'Lainnya' ) ),
					'contact_person' => array( 'label' => __( 'Contact Person', 'eventchecklist' ), 'type' => 'text', 'half' => true ),
					'phone'          => array( 'label' => __( 'No. Telepon/WA', 'eventchecklist' ), 'type' => 'tel', 'half' => true ),
					'email'          => array( 'label' => __( 'Email Vendor', 'eventchecklist' ), 'type' => 'email', 'half' => true ),
					'amount_plan'    => array( 'label' => __( 'Nilai Kontrak', 'eventchecklist' ), 'type' => 'money', 'col' => true, 'half' => true ),
					'amount_actual'  => array( 'label' => __( 'Sudah Dibayar', 'eventchecklist' ), 'type' => 'money', 'col' => true, 'half' => true ),
					'division_id'    => $c_division,
					'assignee_id'    => array( 'label' => __( 'PIC Internal', 'eventchecklist' ), 'type' => 'user', 'col' => true, 'half' => true ),
					'start_date'     => array( 'label' => __( 'Mulai Kerja', 'eventchecklist' ), 'type' => 'date', 'col' => true, 'half' => true ),
					'deadline'       => array( 'label' => __( 'Deadline Pekerjaan', 'eventchecklist' ), 'type' => 'date', 'col' => true, 'half' => true ),
					'progress'       => $c_progress,
					'rating'         => array( 'label' => __( 'Rating (1-5)', 'eventchecklist' ), 'type' => 'number', 'half' => true ),
					'target'         => array( 'label' => __( 'Lingkup Pekerjaan', 'eventchecklist' ), 'type' => 'text', 'col' => true ),
					'description'    => $c_desc,
				),
				'columns'    => array( 'title', 'meta:service', 'amount_plan', 'amount_actual', 'deadline', 'progress', 'status' ),
			),

			'team_core'    => array(
				'label'    => __( 'Team Inti', 'eventchecklist' ),
				'singular' => __( 'Anggota Team Inti', 'eventchecklist' ),
				'icon'     => 'team',
				'color'    => '#2563eb',
				'desc'     => __( 'Susunan panitia inti: ketua, sekretaris, bendahara, koordinator.', 'eventchecklist' ),
				'create'   => 'manage',
				'roster'   => true,
				'statuses' => array(
					'invited'   => self::s( __( 'Diundang', 'eventchecklist' ), -1, '#94a3b8' ),
					'confirmed' => self::s( __( 'Konfirmasi', 'eventchecklist' ), -1, '#0ea5e9' ),
					'active'    => self::s( __( 'Aktif', 'eventchecklist' ), -1, '#16a34a' ),
					'inactive'  => self::s( __( 'Nonaktif', 'eventchecklist' ), -1, '#64748b' ),
				),
				'fields'   => array(
					'title'       => array( 'label' => __( 'Nama', 'eventchecklist' ), 'type' => 'text', 'col' => true, 'req' => true ),
					'position'    => array( 'label' => __( 'Jabatan', 'eventchecklist' ), 'type' => 'text', 'half' => true, 'req' => true ),
					'assignee_id' => array( 'label' => __( 'Akun Pengguna (opsional)', 'eventchecklist' ), 'type' => 'user', 'col' => true, 'half' => true ),
					'division_id' => $c_division,
					'phone'       => array( 'label' => __( 'No. Telepon/WA', 'eventchecklist' ), 'type' => 'tel', 'half' => true ),
					'target'      => array( 'label' => __( 'Tanggung Jawab Utama', 'eventchecklist' ), 'type' => 'text', 'col' => true ),
					'description' => $c_desc,
				),
				'columns'  => array( 'title', 'meta:position', 'division_id', 'meta:phone', 'status' ),
			),

			'team_support' => array(
				'label'    => __( 'Team Pendukung', 'eventchecklist' ),
				'singular' => __( 'Anggota Team Pendukung', 'eventchecklist' ),
				'icon'     => 'support',
				'color'    => '#0d9488',
				'desc'     => __( 'Volunteer, LO, crew, usher, keamanan, medis, dan shift kerja.', 'eventchecklist' ),
				'create'   => 'lead',
				'roster'   => true,
				'statuses' => array(
					'invited'   => self::s( __( 'Diundang', 'eventchecklist' ), -1, '#94a3b8' ),
					'confirmed' => self::s( __( 'Konfirmasi', 'eventchecklist' ), -1, '#0ea5e9' ),
					'briefed'   => self::s( __( 'Sudah Briefing', 'eventchecklist' ), -1, '#16a34a' ),
					'inactive'  => self::s( __( 'Batal', 'eventchecklist' ), -1, '#64748b' ),
				),
				'fields'   => array(
					'title'       => array( 'label' => __( 'Nama', 'eventchecklist' ), 'type' => 'text', 'col' => true, 'req' => true ),
					'role_name'   => array( 'label' => __( 'Peran', 'eventchecklist' ), 'type' => 'select', 'half' => true, 'options' => array( 'volunteer' => 'Volunteer', 'lo' => 'Liaison Officer (LO)', 'crew' => 'Crew', 'usher' => 'Usher / Among Tamu', 'security' => 'Keamanan', 'medic' => 'Medis', 'driver' => 'Driver', 'other' => 'Lainnya' ) ),
					'shift'       => array( 'label' => __( 'Shift / Jam Tugas', 'eventchecklist' ), 'type' => 'text', 'half' => true ),
					'division_id' => $c_division,
					'assignee_id' => array( 'label' => __( 'Koordinator', 'eventchecklist' ), 'type' => 'user', 'col' => true, 'half' => true ),
					'phone'       => array( 'label' => __( 'No. Telepon/WA', 'eventchecklist' ), 'type' => 'tel', 'half' => true ),
					'description' => $c_desc,
				),
				'columns'  => array( 'title', 'meta:role_name', 'meta:shift', 'division_id', 'status' ),
			),

			'letter'       => array(
				'label'    => __( 'Surat Menyurat', 'eventchecklist' ),
				'singular' => __( 'Surat', 'eventchecklist' ),
				'icon'     => 'letter',
				'color'    => '#9333ea',
				'desc'     => __( 'Surat masuk & keluar: undangan, izin, permohonan, MoU, SK.', 'eventchecklist' ),
				'create'   => 'team',
				'statuses' => array(
					'draft'    => self::s( __( 'Draft', 'eventchecklist' ), 10, '#94a3b8' ),
					'review'   => self::s( __( 'Review', 'eventchecklist' ), 30, '#f59e0b' ),
					'signed'   => self::s( __( 'Ditandatangani', 'eventchecklist' ), 60, '#6366f1' ),
					'sent'     => self::s( __( 'Terkirim', 'eventchecklist' ), 80, '#0ea5e9' ),
					'replied'  => self::s( __( 'Dibalas / Selesai', 'eventchecklist' ), 100, '#16a34a' ),
					'received' => self::s( __( 'Diterima (Masuk)', 'eventchecklist' ), 100, '#15803d' ),
				),
				'fields'   => array(
					'title'        => array( 'label' => __( 'Perihal', 'eventchecklist' ), 'type' => 'text', 'col' => true, 'req' => true ),
					'direction'    => array( 'label' => __( 'Jenis', 'eventchecklist' ), 'type' => 'select', 'half' => true, 'options' => array( 'out' => 'Surat Keluar', 'in' => 'Surat Masuk' ) ),
					'letter_no'    => array( 'label' => __( 'Nomor Surat', 'eventchecklist' ), 'type' => 'text', 'half' => true ),
					'letter_type'  => array( 'label' => __( 'Kategori', 'eventchecklist' ), 'type' => 'select', 'half' => true, 'options' => array( 'invitation' => 'Undangan', 'permit' => 'Izin / Perizinan', 'request' => 'Permohonan', 'sponsor' => 'Sponsorship', 'loan' => 'Peminjaman', 'notice' => 'Pemberitahuan', 'sk' => 'SK / Surat Tugas', 'mou' => 'MoU / Perjanjian', 'other' => 'Lainnya' ) ),
					'counterpart'  => array( 'label' => __( 'Tujuan / Pengirim', 'eventchecklist' ), 'type' => 'text', 'half' => true ),
					'start_date'   => array( 'label' => __( 'Tanggal Surat', 'eventchecklist' ), 'type' => 'date', 'col' => true, 'half' => true ),
					'deadline'     => array( 'label' => __( 'Batas Kirim / Balas', 'eventchecklist' ), 'type' => 'date', 'col' => true, 'half' => true ),
					'signer'       => array( 'label' => __( 'Penandatangan', 'eventchecklist' ), 'type' => 'text', 'half' => true ),
					'assignee_id'  => $c_assignee,
					'division_id'  => $c_division,
					'priority'     => $c_priority,
					'description'  => array( 'label' => __( 'Ringkasan Isi', 'eventchecklist' ), 'type' => 'textarea', 'col' => true ),
				),
				'columns'  => array( 'meta:letter_no', 'title', 'meta:direction', 'meta:counterpart', 'deadline', 'assignee_id', 'status' ),
			),

			'budget'       => array(
				'label'      => __( 'RAB', 'eventchecklist' ),
				'singular'   => __( 'Pos Anggaran', 'eventchecklist' ),
				'icon'       => 'budget',
				'color'      => '#16a34a',
				'desc'       => __( 'Rencana Anggaran Biaya: rencana vs realisasi per pos & divisi.', 'eventchecklist' ),
				'create'     => 'team',
				'restricted' => true,
				'money'      => true,
				'approval'   => array( 'approved', 'paid', 'settled' ),
				'approve_by' => 'manage',
				'statuses'   => array(
					'proposed' => self::s( __( 'Diajukan', 'eventchecklist' ), 20, '#94a3b8' ),
					'approved' => self::s( __( 'Disetujui', 'eventchecklist' ), 50, '#0ea5e9' ),
					'paid'     => self::s( __( 'Dibayar', 'eventchecklist' ), 80, '#6366f1' ),
					'settled'  => self::s( __( 'Lunas + Bukti (LPJ)', 'eventchecklist' ), 100, '#16a34a' ),
					'rejected' => self::s( __( 'Ditolak', 'eventchecklist' ), -1, '#dc2626' ),
				),
				'fields'     => array(
					'title'         => array( 'label' => __( 'Uraian', 'eventchecklist' ), 'type' => 'text', 'col' => true, 'req' => true ),
					'category'      => array( 'label' => __( 'Pos Anggaran', 'eventchecklist' ), 'type' => 'select', 'half' => true, 'options' => array( 'venue' => 'Venue & Perizinan', 'production' => 'Produksi & Dekorasi', 'equipment' => 'Peralatan (Sound, Lighting, LED)', 'publication' => 'Publikasi & Desain', 'consumption' => 'Konsumsi', 'talent' => 'Talent / Pembicara', 'logistics' => 'Logistik & Transport', 'secretariat' => 'Kesekretariatan', 'docs' => 'Dokumentasi', 'merch' => 'Merchandise & Hadiah', 'contingency' => 'Dana Tak Terduga', 'other' => 'Lainnya' ) ),
					'funding'       => array( 'label' => __( 'Sumber Dana', 'eventchecklist' ), 'type' => 'select', 'half' => true, 'options' => array( 'internal' => 'Kas Internal', 'sponsor' => 'Sponsor', 'ticket' => 'Tiket / Registrasi', 'grant' => 'Hibah / Pemerintah', 'other' => 'Lainnya' ) ),
					'qty'           => array( 'label' => __( 'Volume', 'eventchecklist' ), 'type' => 'number', 'half' => true ),
					'unit'          => array( 'label' => __( 'Satuan', 'eventchecklist' ), 'type' => 'text', 'half' => true, 'help' => __( 'pcs, paket, hari, orang', 'eventchecklist' ) ),
					'unit_price'    => array( 'label' => __( 'Harga Satuan', 'eventchecklist' ), 'type' => 'money', 'half' => true ),
					'amount_plan'   => array( 'label' => __( 'Total Rencana', 'eventchecklist' ), 'type' => 'money', 'col' => true, 'half' => true, 'help' => __( 'Otomatis = volume × harga satuan bila dikosongkan', 'eventchecklist' ) ),
					'amount_actual' => array( 'label' => __( 'Realisasi', 'eventchecklist' ), 'type' => 'money', 'col' => true, 'half' => true ),
					'division_id'   => $c_division,
					'vendor_id'     => $c_vendor,
					'assignee_id'   => $c_assignee,
					'deadline'      => array( 'label' => __( 'Jatuh Tempo Bayar', 'eventchecklist' ), 'type' => 'date', 'col' => true, 'half' => true ),
					'description'   => $c_desc,
				),
				'columns'    => array( 'title', 'meta:category', 'division_id', 'amount_plan', 'amount_actual', 'status' ),
			),

			'sponsor'      => array(
				'label'      => __( 'Proposal Sponsor', 'eventchecklist' ),
				'singular'   => __( 'Prospek Sponsor', 'eventchecklist' ),
				'icon'       => 'sponsor',
				'color'      => '#ca8a04',
				'desc'       => __( 'Pipeline sponsorship: proposal, follow up, negosiasi, deal, pembayaran.', 'eventchecklist' ),
				'create'     => 'team',
				'restricted' => true,
				'money'      => true,
				'board'      => true,
				'statuses'   => array(
					'prospect' => self::s( __( 'Prospek', 'eventchecklist' ), 5, '#94a3b8' ),
					'sent'     => self::s( __( 'Proposal Dikirim', 'eventchecklist' ), 25, '#a855f7' ),
					'followup' => self::s( __( 'Follow Up', 'eventchecklist' ), 40, '#0ea5e9' ),
					'meeting'  => self::s( __( 'Presentasi / Meeting', 'eventchecklist' ), 55, '#6366f1' ),
					'nego'     => self::s( __( 'Negosiasi', 'eventchecklist' ), 70, '#f59e0b' ),
					'deal'     => self::s( __( 'Deal / MoU', 'eventchecklist' ), 90, '#22c55e' ),
					'paid'     => self::s( __( 'Dana Diterima', 'eventchecklist' ), 100, '#15803d' ),
					'rejected' => self::s( __( 'Ditolak', 'eventchecklist' ), -1, '#dc2626' ),
				),
				'fields'     => array(
					'title'          => array( 'label' => __( 'Nama Perusahaan / Brand', 'eventchecklist' ), 'type' => 'text', 'col' => true, 'req' => true ),
					'package'        => array( 'label' => __( 'Paket', 'eventchecklist' ), 'type' => 'select', 'half' => true, 'options' => array( 'title' => 'Title Sponsor', 'platinum' => 'Platinum', 'gold' => 'Gold', 'silver' => 'Silver', 'bronze' => 'Bronze', 'inkind' => 'In-Kind / Barang', 'media' => 'Media Partner' ) ),
					'industry'       => array( 'label' => __( 'Industri', 'eventchecklist' ), 'type' => 'text', 'half' => true ),
					'contact_person' => array( 'label' => __( 'Contact Person', 'eventchecklist' ), 'type' => 'text', 'half' => true ),
					'phone'          => array( 'label' => __( 'Telepon/WA', 'eventchecklist' ), 'type' => 'tel', 'half' => true ),
					'amount_plan'    => array( 'label' => __( 'Nilai Pengajuan', 'eventchecklist' ), 'type' => 'money', 'col' => true, 'half' => true ),
					'amount_actual'  => array( 'label' => __( 'Nilai Deal / Diterima', 'eventchecklist' ), 'type' => 'money', 'col' => true, 'half' => true ),
					'start_date'     => array( 'label' => __( 'Proposal Dikirim', 'eventchecklist' ), 'type' => 'date', 'col' => true, 'half' => true ),
					'deadline'       => array( 'label' => __( 'Follow Up Berikutnya', 'eventchecklist' ), 'type' => 'date', 'col' => true, 'half' => true ),
					'assignee_id'    => array( 'label' => __( 'PIC Sponsorship', 'eventchecklist' ), 'type' => 'user', 'col' => true, 'half' => true ),
					'priority'       => $c_priority,
					'benefit'        => array( 'label' => __( 'Benefit / Kompensasi', 'eventchecklist' ), 'type' => 'textarea' ),
					'description'    => array( 'label' => __( 'Catatan Follow Up', 'eventchecklist' ), 'type' => 'textarea', 'col' => true ),
				),
				'columns'    => array( 'title', 'meta:package', 'amount_plan', 'amount_actual', 'deadline', 'assignee_id', 'status' ),
			),
		);

		self::$cache = apply_filters( 'ecl_modules', $modules );
		return self::$cache;
	}

	/**
	 * Get one module.
	 *
	 * @param string $key Module key.
	 * @return array|null
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * First status key of module.
	 *
	 * @param string $key Module.
	 * @return string
	 */
	public static function default_status( $key ) {
		$m = self::get( $key );
		return $m ? (string) array_key_first( $m['statuses'] ) : '';
	}

	/**
	 * Status info.
	 *
	 * @param string $module Module.
	 * @param string $status Status.
	 * @return array
	 */
	public static function status( $module, $status ) {
		$m = self::get( $module );
		if ( $m && isset( $m['statuses'][ $status ] ) ) {
			return $m['statuses'][ $status ];
		}
		return array( 'label' => $status ? $status : '—', 'pct' => 0, 'color' => '#64748b' );
	}

	/**
	 * Whether module counts toward event progress.
	 *
	 * @param string $module Module.
	 * @return bool
	 */
	public static function counts_progress( $module ) {
		$m = self::get( $module );
		return $m && empty( $m['roster'] ) && empty( $m['no_progress'] );
	}

	/**
	 * Computed progress of an item (0-100) or null when excluded (closed/cancelled/roster).
	 *
	 * @param object $item Item row.
	 * @return int|null
	 */
	public static function item_progress( $item ) {
		$st = self::status( $item->module, $item->status );
		if ( $st['pct'] < 0 ) {
			return null;
		}
		if ( 100 === (int) $st['pct'] ) {
			return 100;
		}
		$m = self::get( $item->module );
		if ( $m && isset( $m['fields']['progress'] ) ) {
			return max( (int) $item->progress, (int) $st['pct'] );
		}
		return (int) $st['pct'];
	}

	/**
	 * Is item finished?
	 *
	 * @param object $item Item.
	 * @return bool
	 */
	public static function is_done( $item ) {
		$st = self::status( $item->module, $item->status );
		return 100 === (int) $st['pct'] || $st['pct'] < 0;
	}

	/**
	 * Is item overdue?
	 *
	 * @param object $item Item.
	 * @return bool
	 */
	public static function is_overdue( $item ) {
		$m = self::get( $item->module );
		if ( ! $m || ! empty( $m['roster'] ) ) {
			return false;
		}
		return ! empty( $item->deadline ) && $item->deadline < ecl_today() && ! self::is_done( $item );
	}
}
