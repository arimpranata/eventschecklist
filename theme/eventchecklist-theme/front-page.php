<?php
/**
 * Landing page.
 *
 * @package EventchecklistTheme
 */

defined( 'ABSPATH' ) || exit;
get_header();

$showcase = ( ect_has_plugin() && class_exists( 'ECL_Demo' ) ) ? ECL_Demo::showcase() : array();
$cta_url  = is_user_logged_in() ? ect_page_url( 'app' ) : ect_page_url( 'register' );
$cta_txt  = is_user_logged_in() ? __( 'Buka Dashboard', 'eventchecklist-theme' ) : ect_text( 'ect_cta_text' );
$demo_url = $showcase ? $showcase[ count( $showcase ) - 1 ]['url'] : '';
$hero_ev  = $showcase ? $showcase[ count( $showcase ) - 1 ] : null;
$privacy  = ect_privacy_url();

$features = array(
	array( 'timeline', '#6029fc', __( 'Timeline & Milestone', 'eventchecklist-theme' ), __( 'Jadwal H-60 sampai LPJ dalam tabel, board, dan Gantt.', 'eventchecklist-theme' ), array( __( 'Fase pra-event, H-7, Hari H, pasca', 'eventchecklist-theme' ), __( 'Geser bar untuk ubah tanggal', 'eventchecklist-theme' ), __( 'Pengingat deadline lewat email', 'eventchecklist-theme' ) ) ),
	array( 'design', '#db2777', __( 'Daftar Desain', 'eventchecklist-theme' ), __( 'Semua materi publikasi dari brief sampai file final.', 'eventchecklist-theme' ), array( __( '15 materi standar siap pakai', 'eventchecklist-theme' ), __( 'Ukuran, format, jumlah cetak, revisi', 'eventchecklist-theme' ), __( 'Approval ketua divisi', 'eventchecklist-theme' ) ) ),
	array( 'file', '#0891b2', __( 'Files', 'eventchecklist-theme' ), __( 'Pusat dokumen privat untuk seluruh panitia.', 'eventchecklist-theme' ), array( __( 'TOR, rundown, layout, kontrak', 'eventchecklist-theme' ), __( 'Unggah file atau tempel link Drive', 'eventchecklist-theme' ), __( 'Versi dan status final', 'eventchecklist-theme' ) ) ),
	array( 'division', '#7c3aed', __( 'Divisi', 'eventchecklist-theme' ), __( 'Struktur panitia dengan job description jelas.', 'eventchecklist-theme' ), array( __( 'Ketua divisi dan target', 'eventchecklist-theme' ), __( 'Progres tiap divisi', 'eventchecklist-theme' ), __( 'Laporan per divisi', 'eventchecklist-theme' ) ) ),
	array( 'vendor', '#ea580c', __( 'Multi Vendor', 'eventchecklist-theme' ), __( 'Penawaran, kontrak, dan pembayaran vendor.', 'eventchecklist-theme' ), array( __( 'Nilai kontrak vs sudah dibayar', 'eventchecklist-theme' ), __( 'Portal khusus untuk tiap vendor', 'eventchecklist-theme' ), __( 'Rating setelah event', 'eventchecklist-theme' ) ) ),
	array( 'team', '#2563eb', __( 'Team Inti', 'eventchecklist-theme' ), __( 'Susunan panitia inti dan tanggung jawabnya.', 'eventchecklist-theme' ), array( __( 'Jabatan dan divisi', 'eventchecklist-theme' ), __( 'Status konfirmasi', 'eventchecklist-theme' ), __( 'Terhubung ke akun pengguna', 'eventchecklist-theme' ) ) ),
	array( 'support', '#0d9488', __( 'Team Pendukung', 'eventchecklist-theme' ), __( 'Volunteer, LO, crew, keamanan, dan medis.', 'eventchecklist-theme' ), array( __( 'Shift dan jam tugas', 'eventchecklist-theme' ), __( 'Koordinator per tim', 'eventchecklist-theme' ), __( 'Status briefing', 'eventchecklist-theme' ) ) ),
	array( 'letter', '#9333ea', __( 'Surat Menyurat', 'eventchecklist-theme' ), __( 'Surat masuk dan keluar dalam satu daftar.', 'eventchecklist-theme' ), array( __( 'Nomor surat dan penandatangan', 'eventchecklist-theme' ), __( 'Izin keramaian, undangan, SK', 'eventchecklist-theme' ), __( 'Status kirim dan balasan', 'eventchecklist-theme' ) ) ),
	array( 'budget', '#16a34a', __( 'RAB', 'eventchecklist-theme' ), __( 'Rencana vs realisasi per pos dan divisi.', 'eventchecklist-theme' ), array( __( 'Volume × harga satuan otomatis', 'eventchecklist-theme' ), __( 'Alur persetujuan pembayaran', 'eventchecklist-theme' ), __( 'Siap untuk LPJ', 'eventchecklist-theme' ) ) ),
	array( 'sponsor', '#ca8a04', __( 'Proposal Sponsor', 'eventchecklist-theme' ), __( 'Pipeline dari prospek sampai dana diterima.', 'eventchecklist-theme' ), array( __( 'Paket title sampai bronze', 'eventchecklist-theme' ), __( 'Board drag & drop', 'eventchecklist-theme' ), __( 'Nilai pengajuan vs deal', 'eventchecklist-theme' ) ) ),
);
$steps = array(
	array( __( 'Buat event', 'eventchecklist-theme' ), __( 'Isi nama, tanggal, dan venue. Pilih template: 7 divisi, 16 milestone, 15 materi desain, surat, dan pos RAB langsung terisi dengan deadline dihitung dari Hari H.', 'eventchecklist-theme' ) ),
	array( __( 'Undang tim', 'eventchecklist-theme' ), __( 'Kirim undangan email atau bagikan link dengan peran dan jabatan: Desain, Marketing, Akunting, Sponsorship, Administrasi, Vendor.', 'eventchecklist-theme' ) ),
	array( __( 'Kerjakan bersama', 'eventchecklist-theme' ), __( 'Setiap orang melihat tugasnya, memperbarui status, mengunggah file, dan berdiskusi di setiap item. Item terlambat ditandai merah.', 'eventchecklist-theme' ) ),
	array( __( 'Laporkan', 'eventchecklist-theme' ), __( 'Laporan progres, keuangan, dan beban kerja siap dibawa ke rapat. Cetak ke PDF atau ekspor ke Excel.', 'eventchecklist-theme' ) ),
);
$roles = array(
	array( __( 'Administrator', 'eventchecklist-theme' ), __( 'Mengelola semua event, pengguna, peran, akses menu, login Google, dan kepatuhan data.', 'eventchecklist-theme' ) ),
	array( __( 'Ketua & Admin Event', 'eventchecklist-theme' ), __( 'Membuat event, mengundang tim, menunjuk ketua divisi, menyetujui RAB, vendor, dan desain.', 'eventchecklist-theme' ) ),
	array( __( 'Team Event', 'eventchecklist-theme' ), __( 'Ketua divisi dan anggota yang mengerjakan checklist, dengan jabatan khusus dan menu sesuai tugasnya.', 'eventchecklist-theme' ) ),
	array( __( 'Vendor & Viewer', 'eventchecklist-theme' ), __( 'Vendor hanya melihat pekerjaannya sendiri; viewer hanya melihat tanpa data keuangan.', 'eventchecklist-theme' ) ),
);
$jabatan = array( __( 'Desain', 'eventchecklist-theme' ), __( 'Marketing', 'eventchecklist-theme' ), __( 'Akunting', 'eventchecklist-theme' ), __( 'Sponsorship', 'eventchecklist-theme' ), __( 'Administrasi', 'eventchecklist-theme' ) );
$trust = array(
	array( 'shield', __( 'Akses per peran & menu', 'eventchecklist-theme' ), __( 'Administrator menentukan menu yang boleh dibuka tiap peran dan jabatan. Menu tertutup juga diblokir bila alamatnya dibuka langsung.', 'eventchecklist-theme' ) ),
	array( 'lock', __( 'File privat', 'eventchecklist-theme' ), __( 'Dokumen event disimpan di folder privat dan hanya bisa dibuka anggota yang berhak lewat tautan bertanda khusus.', 'eventchecklist-theme' ) ),
	array( 'eye', __( 'Riwayat akses', 'eventchecklist-theme' ), __( 'Login, halaman yang dibuka, dan setiap aksi tercatat untuk audit dan keamanan, lalu dihapus otomatis.', 'eventchecklist-theme' ) ),
	array( 'check', __( 'Siap UU PDP', 'eventchecklist-theme' ), __( 'Pemberitahuan di setiap formulir, bukti persetujuan, ekspor dan hapus data pribadi, serta Kebijakan Privasi lengkap.', 'eventchecklist-theme' ) ),
);
?>
<section class="ect-hero">
	<div class="ect-wrap ect-hero__in">
		<div class="ect-hero__copy" data-ect-reveal>
			<p class="ect-eyebrow"><span class="ect-dot"></span><?php echo esc_html( ect_text( 'ect_hero_eyebrow' ) ); ?></p>
			<h1><?php echo esc_html( ect_text( 'ect_hero_title' ) ); ?></h1>
			<p class="ect-lead"><?php echo esc_html( ect_text( 'ect_hero_text' ) ); ?></p>
			<div class="ect-hero__cta">
				<?php if ( $demo_url && ! is_user_logged_in() ) : ?>
					<a class="ect-btn ect-btn--primary ect-btn--lg" href="<?php echo esc_url( $demo_url ); ?>"><?php esc_html_e( 'Coba dashboard demo', 'eventchecklist-theme' ); ?> →</a>
					<a class="ect-btn ect-btn--ghost ect-btn--lg" href="<?php echo esc_url( $cta_url ); ?>"><?php echo esc_html( $cta_txt ); ?></a>
				<?php else : ?>
					<a class="ect-btn ect-btn--primary ect-btn--lg" href="<?php echo esc_url( $cta_url ); ?>"><?php echo esc_html( $cta_txt ); ?> →</a>
					<?php if ( $demo_url ) : ?>
						<a class="ect-btn ect-btn--ghost ect-btn--lg" href="#demo"><?php esc_html_e( 'Lihat event demo', 'eventchecklist-theme' ); ?></a>
					<?php elseif ( ! is_user_logged_in() ) : ?>
						<a class="ect-btn ect-btn--ghost ect-btn--lg" href="<?php echo esc_url( ect_page_url( 'login' ) ); ?>"><?php esc_html_e( 'Sudah punya akun', 'eventchecklist-theme' ); ?></a>
					<?php endif; ?>
				<?php endif; ?>
			</div>
			<ul class="ect-hero__ticks">
				<li><?php esc_html_e( 'Coba tanpa daftar', 'eventchecklist-theme' ); ?></li>
				<li><?php esc_html_e( 'Daftar dengan Google atau email', 'eventchecklist-theme' ); ?></li>
				<li><?php esc_html_e( 'Data privat per event', 'eventchecklist-theme' ); ?></li>
			</ul>
		</div>

		<div class="ect-mock" aria-hidden="true" data-ect-reveal>
			<div class="ect-mock__side">
				<span class="ect-mock__logo"></span>
				<?php foreach ( array( '#6029fc', '#db2777', '#0891b2', '#7c3aed', '#ea580c', '#16a34a', '#ca8a04' ) as $i => $c ) : ?>
					<span class="ect-mock__nav<?php echo 1 === $i ? ' is-on' : ''; ?>" style="--c:<?php echo esc_attr( $c ); ?>"></span>
				<?php endforeach; ?>
			</div>
			<div class="ect-mock__main">
				<?php
				$m_title = $hero_ev ? $hero_ev['event']->title : 'Festival Budaya 2027';
				$m_pct   = $hero_ev ? $hero_ev['pct'] : 68;
				$m_left  = $hero_ev && $hero_ev['event']->start_date ? (int) floor( ( strtotime( $hero_ev['event']->start_date ) - strtotime( current_time( 'Y-m-d' ) ) ) / DAY_IN_SECONDS ) : 24;
				?>
				<div class="ect-mock__hero" style="<?php echo $hero_ev ? '--ev:' . esc_attr( $hero_ev['event']->color ) : ''; ?>">
					<div><small><?php echo esc_html( $m_title ); ?></small><b><?php echo $m_left >= 0 ? 'H-' . (int) $m_left : esc_html__( 'Selesai', 'eventchecklist-theme' ); ?></b></div>
					<div class="ect-mock__ring" style="--p:<?php echo (int) $m_pct; ?>"><span><?php echo (int) $m_pct; ?>%</span></div>
				</div>
				<div class="ect-mock__kpis">
					<span><small><?php esc_html_e( 'Checklist', 'eventchecklist-theme' ); ?></small><b><?php echo $hero_ev ? (int) $hero_ev['done'] . '/' . (int) $hero_ev['total'] : '84/126'; ?></b></span>
					<span class="is-bad"><small><?php esc_html_e( 'Terlambat', 'eventchecklist-theme' ); ?></small><b><?php echo $hero_ev ? (int) $hero_ev['overdue'] : 3; ?></b></span>
					<span><small><?php esc_html_e( 'Sponsor', 'eventchecklist-theme' ); ?></small><b><?php echo $hero_ev ? (int) $hero_ev['counts']['sponsor'] : 6; ?></b></span>
				</div>
				<div class="ect-mock__board">
					<?php
					$cols = array(
						array( __( 'Dikerjakan', 'eventchecklist-theme' ), '#0ea5e9', array( 'Backdrop panggung', 'ID card panitia' ) ),
						array( __( 'Review', 'eventchecklist-theme' ), '#f59e0b', array( 'Poster utama', 'Undangan VIP' ) ),
						array( __( 'Final', 'eventchecklist-theme' ), '#16a34a', array( 'Logo & key visual', 'Feed teaser' ) ),
					);
					foreach ( $cols as $col ) :
						?>
						<div class="ect-mock__col" style="--c:<?php echo esc_attr( $col[1] ); ?>">
							<em><?php echo esc_html( $col[0] ); ?></em>
							<?php foreach ( $col[2] as $card ) : ?><span><?php echo esc_html( $card ); ?></span><?php endforeach; ?>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
	</div>
	<?php if ( $showcase ) : ?>
	<div class="ect-wrap ect-usedby" data-ect-reveal>
		<span><?php esc_html_e( 'Dipakai untuk mengelola', 'eventchecklist-theme' ); ?></span>
		<?php foreach ( $showcase as $s ) : ?>
			<a href="#demo" style="--ev:<?php echo esc_attr( $s['event']->color ); ?>"><?php echo esc_html( $s['event']->title ); ?></a>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>
</section>

<section class="ect-strip">
	<div class="ect-wrap ect-strip__in">
		<div><b>10</b><span><?php esc_html_e( 'modul checklist', 'eventchecklist-theme' ); ?></span></div>
		<div><b>60+</b><span><?php esc_html_e( 'item template siap pakai', 'eventchecklist-theme' ); ?></span></div>
		<div><b>11</b><span><?php esc_html_e( 'peran & jabatan', 'eventchecklist-theme' ); ?></span></div>
		<div><b>3</b><span><?php esc_html_e( 'jenis laporan', 'eventchecklist-theme' ); ?></span></div>
	</div>
</section>

<?php if ( $showcase ) : ?>
<section class="ect-section" id="demo">
	<div class="ect-wrap">
		<header class="ect-section__h" data-ect-reveal>
			<p class="ect-eyebrow"><?php esc_html_e( 'Studi kasus & demo langsung', 'eventchecklist-theme' ); ?></p>
			<h2><?php esc_html_e( 'Event besar di Bali, dikelola dari satu dashboard', 'eventchecklist-theme' ); ?></h2>
			<p><?php esc_html_e( 'Buka dashboard kedua event ini tanpa mendaftar. Jelajahi timeline, daftar desain, RAB, sponsor, vendor, dan laporannya seperti yang dilihat panitia.', 'eventchecklist-theme' ); ?></p>
		</header>
		<div class="ect-cases">
			<?php
			foreach ( $showcase as $s ) :
				$e      = $s['event'];
				$past   = $e->start_date && $e->start_date < current_time( 'Y-m-d' );
				$range  = $e->start_date ? date_i18n( 'j M', strtotime( $e->start_date ) ) . ( $e->end_date && $e->end_date !== $e->start_date ? '–' . date_i18n( 'j M Y', strtotime( $e->end_date ) ) : date_i18n( ' Y', strtotime( $e->start_date ) ) ) : '';
				$status = $past ? __( 'Selesai', 'eventchecklist-theme' ) : __( 'Sedang dipersiapkan', 'eventchecklist-theme' );
				?>
				<article class="ect-case" style="--ev:<?php echo esc_attr( $e->color ); ?>" data-ect-reveal>
					<div class="ect-case__top">
						<span class="ect-case__status<?php echo $past ? ' is-done' : ''; ?>"><?php echo esc_html( $status ); ?></span>
						<h3><?php echo esc_html( $e->title ); ?></h3>
						<p class="ect-case__meta"><?php echo esc_html( $range ); ?><?php echo $e->venue ? ' · ' . esc_html( $e->venue ) : ''; ?></p>
						<div class="ect-case__ring" style="--p:<?php echo (int) $s['pct']; ?>"><span><b><?php echo (int) $s['pct']; ?>%</b><small><?php esc_html_e( 'progres', 'eventchecklist-theme' ); ?></small></span></div>
					</div>
					<div class="ect-case__body">
						<p><?php echo esc_html( preg_replace( '/\s*\(Data contoh[^)]*\)\s*$/', '', wp_strip_all_tags( (string) $e->description ) ) ); ?></p>
						<dl class="ect-case__stats">
							<div><dt><?php esc_html_e( 'Checklist selesai', 'eventchecklist-theme' ); ?></dt><dd><?php echo (int) $s['done']; ?><small>/<?php echo (int) $s['total']; ?></small></dd></div>
							<div><dt><?php esc_html_e( 'Milestone', 'eventchecklist-theme' ); ?></dt><dd><?php echo (int) $s['counts']['timeline']; ?></dd></div>
							<div><dt><?php esc_html_e( 'Materi desain', 'eventchecklist-theme' ); ?></dt><dd><?php echo (int) $s['counts']['design']; ?></dd></div>
							<div><dt><?php esc_html_e( 'Divisi', 'eventchecklist-theme' ); ?></dt><dd><?php echo (int) $s['counts']['division']; ?></dd></div>
							<div><dt><?php esc_html_e( 'Vendor', 'eventchecklist-theme' ); ?></dt><dd><?php echo (int) $s['counts']['vendor']; ?></dd></div>
							<div><dt><?php esc_html_e( 'Sponsor', 'eventchecklist-theme' ); ?></dt><dd><?php echo (int) $s['counts']['sponsor']; ?></dd></div>
						</dl>
						<div class="ect-case__cta">
							<a class="ect-btn ect-btn--primary" href="<?php echo esc_url( $s['url'] ); ?>"><?php esc_html_e( 'Buka dashboard demo', 'eventchecklist-theme' ); ?> →</a>
							<a class="ect-btn ect-btn--ghost" href="<?php echo esc_url( $s['report'] ); ?>"><?php esc_html_e( 'Lihat laporan', 'eventchecklist-theme' ); ?></a>
						</div>
						<p class="ect-case__links">
							<a href="<?php echo esc_url( $s['gantt'] ); ?>"><?php esc_html_e( 'Timeline', 'eventchecklist-theme' ); ?></a>
							<a href="<?php echo esc_url( $s['design'] ); ?>"><?php esc_html_e( 'Daftar desain', 'eventchecklist-theme' ); ?></a>
						</p>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
		<p class="ect-cases__note"><?php esc_html_e( 'Mode demo hanya-baca. Nama panitia, angka anggaran, dan dokumen di dalamnya adalah data contoh.', 'eventchecklist-theme' ); ?></p>
	</div>
</section>
<?php endif; ?>

<section class="ect-section ect-section--alt" id="cara-kerja">
	<div class="ect-wrap">
		<header class="ect-section__h" data-ect-reveal>
			<p class="ect-eyebrow"><?php esc_html_e( 'Cara kerja', 'eventchecklist-theme' ); ?></p>
			<h2><?php esc_html_e( 'Dari ide sampai LPJ dalam empat langkah', 'eventchecklist-theme' ); ?></h2>
		</header>
		<ol class="ect-steps">
			<?php foreach ( $steps as $i => $st ) : ?>
				<li data-ect-reveal><span><?php echo (int) ( $i + 1 ); ?></span><h3><?php echo esc_html( $st[0] ); ?></h3><p><?php echo esc_html( $st[1] ); ?></p></li>
			<?php endforeach; ?>
		</ol>
	</div>
</section>

<section class="ect-section" id="fitur">
	<div class="ect-wrap">
		<header class="ect-section__h" data-ect-reveal>
			<p class="ect-eyebrow"><?php esc_html_e( 'Fitur lengkap', 'eventchecklist-theme' ); ?></p>
			<h2><?php esc_html_e( 'Sepuluh modul untuk seluruh pekerjaan panitia', 'eventchecklist-theme' ); ?></h2>
			<p><?php esc_html_e( 'Setiap item punya PIC, divisi, prioritas, deadline, status, lampiran file atau link, dan diskusi.', 'eventchecklist-theme' ); ?></p>
		</header>
		<div class="ect-features">
			<?php foreach ( $features as $f ) : ?>
				<article class="ect-feature-card" style="--c:<?php echo esc_attr( $f[1] ); ?>" data-ect-reveal>
					<span class="ect-feature-card__i"><?php echo ect_icon( $f[0] ); // phpcs:ignore ?></span>
					<h3><?php echo esc_html( $f[2] ); ?></h3>
					<p><?php echo esc_html( $f[3] ); ?></p>
					<ul><?php foreach ( $f[4] as $li ) : ?><li><?php echo esc_html( $li ); ?></li><?php endforeach; ?></ul>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<section class="ect-section ect-section--alt">
	<div class="ect-wrap ect-split">
		<div class="ect-gantt" aria-hidden="true" data-ect-reveal>
			<div class="ect-gantt__h"><span><?php esc_html_e( 'Jul', 'eventchecklist-theme' ); ?></span><span><?php esc_html_e( 'Agu', 'eventchecklist-theme' ); ?></span><span><?php esc_html_e( 'Sep', 'eventchecklist-theme' ); ?></span></div>
			<?php
			$bars = array(
				array( 'Proposal sponsor', 2, 30, '#ca8a04' ),
				array( 'Booking venue', 10, 22, '#ea580c' ),
				array( 'Izin keramaian', 28, 20, '#dc2626' ),
				array( 'Publikasi & pendaftaran', 30, 40, '#db2777' ),
				array( 'Technical meeting', 60, 10, '#0891b2' ),
				array( 'Gladi resik', 72, 6, '#6029fc' ),
				array( 'Hari H', 78, 8, '#16a34a' ),
			);
			foreach ( $bars as $b ) :
				?>
				<div class="ect-gantt__r"><span><?php echo esc_html( $b[0] ); ?></span><i><b style="--l:<?php echo (int) $b[1]; ?>%;--w:<?php echo (int) $b[2]; ?>%;--c:<?php echo esc_attr( $b[3] ); ?>"></b></i></div>
			<?php endforeach; ?>
			<span class="ect-gantt__today" style="--l:46%"><?php esc_html_e( 'Hari ini', 'eventchecklist-theme' ); ?></span>
		</div>
		<div data-ect-reveal>
			<p class="ect-eyebrow"><?php esc_html_e( 'Garis waktu visual', 'eventchecklist-theme' ); ?></p>
			<h2><?php esc_html_e( 'Lihat seluruh jadwal, ubah dengan sekali geser', 'eventchecklist-theme' ); ?></h2>
			<ul class="ect-checks">
				<li><?php esc_html_e( 'Timeline dan Daftar Desain tampil sebagai Gantt per milestone.', 'eventchecklist-theme' ); ?></li>
				<li><?php esc_html_e( 'Geser bar untuk memindahkan jadwal, tarik ujungnya untuk mengubah tanggal mulai atau deadline.', 'eventchecklist-theme' ); ?></li>
				<li><?php esc_html_e( 'Garis "hari ini" dan warna status langsung menunjukkan yang terlambat.', 'eventchecklist-theme' ); ?></li>
				<li><?php esc_html_e( 'Pengingat email otomatis untuk PIC sebelum deadline.', 'eventchecklist-theme' ); ?></li>
			</ul>
		</div>
	</div>
</section>

<section class="ect-section">
	<div class="ect-wrap ect-split">
		<div data-ect-reveal>
			<p class="ect-eyebrow"><?php esc_html_e( 'Fokus desain', 'eventchecklist-theme' ); ?></p>
			<h2><?php esc_html_e( 'Tidak ada lagi materi desain yang terlewat', 'eventchecklist-theme' ); ?></h2>
			<ul class="ect-checks">
				<li><?php esc_html_e( 'Template 15 materi desain standar event, deadline dihitung otomatis dari Hari H.', 'eventchecklist-theme' ); ?></li>
				<li><?php esc_html_e( 'Board Kanban drag & drop: Brief → Dikerjakan → Review → Revisi → Disetujui → Final.', 'eventchecklist-theme' ); ?></li>
				<li><?php esc_html_e( 'Ukuran, format output, jumlah cetak, copywriting, link referensi, dan hitungan revisi.', 'eventchecklist-theme' ); ?></li>
				<li><?php esc_html_e( 'Approval hanya oleh Ketua Divisi atau Ketua Event.', 'eventchecklist-theme' ); ?></li>
			</ul>
		</div>
		<div class="ect-pipeline" data-ect-reveal>
			<?php
			$pipe = array(
				array( 'Brief', '#94a3b8', 2 ),
				array( 'Antrian', '#a855f7', 1 ),
				array( 'Dikerjakan', '#0ea5e9', 4 ),
				array( 'Review', '#f59e0b', 3 ),
				array( 'Revisi', '#f97316', 1 ),
				array( 'Disetujui', '#22c55e', 2 ),
				array( 'Final', '#15803d', 6 ),
			);
			foreach ( $pipe as $p ) :
				?>
				<div style="--c:<?php echo esc_attr( $p[1] ); ?>;--w:<?php echo (int) ( $p[2] / 6 * 100 ); ?>%"><span><?php echo esc_html( $p[0] ); ?></span><i></i><b><?php echo (int) $p[2]; ?></b></div>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<section class="ect-section ect-section--alt">
	<div class="ect-wrap ect-split">
		<div class="ect-money" aria-hidden="true" data-ect-reveal>
			<div class="ect-money__kpi"><span><small><?php esc_html_e( 'Rencana RAB', 'eventchecklist-theme' ); ?></small><b>Rp688 jt</b></span><span><small><?php esc_html_e( 'Realisasi', 'eventchecklist-theme' ); ?></small><b>Rp412 jt</b></span><span class="is-ok"><small><?php esc_html_e( 'Sponsor deal', 'eventchecklist-theme' ); ?></small><b>Rp300 jt</b></span></div>
			<?php
			$posts = array(
				array( 'Sound & lighting', 185, 120 ),
				array( 'Talent & pembicara', 120, 60 ),
				array( 'Tenda & dekorasi', 120, 110 ),
				array( 'Sewa venue', 75, 75 ),
				array( 'Konsumsi', 65, 20 ),
			);
			foreach ( $posts as $p ) :
				?>
				<div class="ect-money__r"><span><?php echo esc_html( $p[0] ); ?></span><i><b style="--w:<?php echo (int) round( $p[2] / 185 * 100 ); ?>%"></b><em style="--w:<?php echo (int) round( $p[1] / 185 * 100 ); ?>%"></em></i><small>Rp<?php echo (int) $p[1]; ?> jt</small></div>
			<?php endforeach; ?>
		</div>
		<div data-ect-reveal>
			<p class="ect-eyebrow"><?php esc_html_e( 'Keuangan event', 'eventchecklist-theme' ); ?></p>
			<h2><?php esc_html_e( 'RAB, vendor, dan sponsor saling terhubung', 'eventchecklist-theme' ); ?></h2>
			<ul class="ect-checks">
				<li><?php esc_html_e( 'Rencana vs realisasi per pos anggaran dan per divisi, dengan status Diajukan → Disetujui → Dibayar → Lunas + bukti.', 'eventchecklist-theme' ); ?></li>
				<li><?php esc_html_e( 'Nilai kontrak dan pembayaran tiap vendor, terhubung ke pos RAB.', 'eventchecklist-theme' ); ?></li>
				<li><?php esc_html_e( 'Pipeline sponsor dari prospek, presentasi, negosiasi, MoU, sampai dana diterima.', 'eventchecklist-theme' ); ?></li>
				<li><?php esc_html_e( 'Hanya peran yang diberi akses (misalnya jabatan Akunting) yang bisa membuka data keuangan.', 'eventchecklist-theme' ); ?></li>
			</ul>
		</div>
	</div>
</section>

<section class="ect-section" id="peran">
	<div class="ect-wrap">
		<header class="ect-section__h" data-ect-reveal>
			<p class="ect-eyebrow"><?php esc_html_e( 'Hak akses bertingkat', 'eventchecklist-theme' ); ?></p>
			<h2><?php esc_html_e( 'Setiap orang melihat yang perlu dilihat', 'eventchecklist-theme' ); ?></h2>
			<p><?php esc_html_e( 'Di setiap event, peran diatur lagi: Ketua Event, Admin, Ketua Divisi, Team dengan jabatan khusus, Vendor, dan Viewer.', 'eventchecklist-theme' ); ?></p>
		</header>
		<div class="ect-roles">
			<?php foreach ( $roles as $i => $r ) : ?>
				<article class="ect-role" data-ect-reveal>
					<span class="ect-role__n"><?php echo (int) ( $i + 1 ); ?></span>
					<h3><?php echo esc_html( $r[0] ); ?></h3>
					<p><?php echo esc_html( $r[1] ); ?></p>
				</article>
			<?php endforeach; ?>
		</div>
		<div class="ect-jabatan" data-ect-reveal>
			<strong><?php esc_html_e( 'Jabatan Team:', 'eventchecklist-theme' ); ?></strong>
			<?php foreach ( $jabatan as $j ) : ?><span><?php echo esc_html( $j ); ?></span><?php endforeach; ?>
			<em><?php esc_html_e( 'Administrator memilih menu yang boleh dibuka tiap jabatan.', 'eventchecklist-theme' ); ?></em>
		</div>
	</div>
</section>

<section class="ect-section ect-section--dark" id="laporan">
	<div class="ect-wrap ect-split">
		<div data-ect-reveal>
			<p class="ect-eyebrow"><?php esc_html_e( 'Laporan siap rapat', 'eventchecklist-theme' ); ?></p>
			<h2><?php esc_html_e( 'Laporan untuk ketua event, ketua divisi, dan setiap anggota', 'eventchecklist-theme' ); ?></h2>
			<p><?php esc_html_e( 'Ringkasan otomatis, progres per modul dan divisi, Gantt timeline, daftar desain, keuangan RAB-sponsor-vendor, item terlambat, dan beban kerja per PIC. Cetak ke PDF atau ekspor ke Excel.', 'eventchecklist-theme' ); ?></p>
			<?php if ( $showcase ) : ?>
				<a class="ect-btn ect-btn--light ect-btn--lg" href="<?php echo esc_url( $showcase[0]['report'] ); ?>"><?php esc_html_e( 'Lihat contoh laporan', 'eventchecklist-theme' ); ?> →</a>
			<?php else : ?>
				<a class="ect-btn ect-btn--light ect-btn--lg" href="<?php echo esc_url( $cta_url ); ?>"><?php echo esc_html( $cta_txt ); ?> →</a>
			<?php endif; ?>
		</div>
		<div class="ect-report" data-ect-reveal>
			<?php
			$bars = array(
				array( 'Timeline', 72, '#818cf8' ),
				array( 'Desain', 64, '#f472b6' ),
				array( 'Surat', 80, '#c084fc' ),
				array( 'RAB', 45, '#4ade80' ),
				array( 'Sponsor', 38, '#facc15' ),
				array( 'Vendor', 58, '#fb923c' ),
			);
			foreach ( $bars as $b ) :
				?>
				<div class="ect-report__row"><span><?php echo esc_html( $b[0] ); ?></span><i style="--w:<?php echo (int) $b[1]; ?>%;--c:<?php echo esc_attr( $b[2] ); ?>"></i><b><?php echo (int) $b[1]; ?>%</b></div>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<section class="ect-section" id="keamanan">
	<div class="ect-wrap">
		<header class="ect-section__h" data-ect-reveal>
			<p class="ect-eyebrow"><?php esc_html_e( 'Keamanan & privasi', 'eventchecklist-theme' ); ?></p>
			<h2><?php esc_html_e( 'Data panitia aman, akses tercatat', 'eventchecklist-theme' ); ?></h2>
			<p><?php esc_html_e( 'Dirancang untuk memenuhi UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi sejak awal.', 'eventchecklist-theme' ); ?></p>
		</header>
		<div class="ect-trust">
			<?php foreach ( $trust as $t ) : ?>
				<article data-ect-reveal><span><?php echo ect_icon( $t[0] ); // phpcs:ignore ?></span><h3><?php echo esc_html( $t[1] ); ?></h3><p><?php echo esc_html( $t[2] ); ?></p></article>
			<?php endforeach; ?>
		</div>
		<?php if ( $privacy ) : ?>
			<p class="ect-trust__cta" data-ect-reveal><a class="ect-btn ect-btn--ghost" href="<?php echo esc_url( $privacy ); ?>"><?php esc_html_e( 'Baca Kebijakan Privasi', 'eventchecklist-theme' ); ?> →</a></p>
		<?php endif; ?>
	</div>
</section>

<section class="ect-section ect-section--alt" id="faq">
	<div class="ect-wrap ect-faq">
		<header class="ect-section__h" data-ect-reveal>
			<p class="ect-eyebrow"><?php esc_html_e( 'Pertanyaan umum', 'eventchecklist-theme' ); ?></p>
			<h2><?php esc_html_e( 'Tentang aplikasi checklist event ini', 'eventchecklist-theme' ); ?></h2>
		</header>
		<div class="ect-faq__list">
			<?php foreach ( ect_faqs() as $i => $f ) : ?>
				<details class="ect-faq__item"<?php echo 0 === $i ? ' open' : ''; ?>>
					<summary><h3><?php echo esc_html( $f[0] ); ?></h3></summary>
					<p><?php echo esc_html( $f[1] ); ?></p>
				</details>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<section class="ect-section">
	<div class="ect-wrap ect-cta" data-ect-reveal>
		<h2><?php esc_html_e( 'Siap menyiapkan event berikutnya?', 'eventchecklist-theme' ); ?></h2>
		<p><?php esc_html_e( 'Buat event, pakai template checklist standar, undang tim. Selesai dalam 5 menit.', 'eventchecklist-theme' ); ?></p>
		<div class="ect-cta__btns">
			<a class="ect-btn ect-btn--light ect-btn--lg" href="<?php echo esc_url( $cta_url ); ?>"><?php echo esc_html( $cta_txt ); ?> →</a>
			<?php if ( $demo_url ) : ?>
				<a class="ect-btn ect-btn--outline ect-btn--lg" href="<?php echo esc_url( $demo_url ); ?>"><?php esc_html_e( 'Coba demo dulu', 'eventchecklist-theme' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</section>

<?php
// Optional page content (blocks) below the landing.
if ( is_page() && have_posts() ) {
	while ( have_posts() ) {
		the_post();
		if ( get_the_content() ) {
			echo '<section class="ect-wrap ect-page ect-prose">';
			the_content();
			echo '</section>';
		}
	}
}
get_footer();
