<?php
/**
 * Landing page.
 *
 * @package EventchecklistTheme
 */

defined( 'ABSPATH' ) || exit;
get_header();

$features = array(
	array( 'timeline', '#6029fc', __( 'Timeline & Milestone', 'eventchecklist-theme' ), __( 'Jadwal H-60 sampai LPJ, Gantt otomatis, deadline & pengingat email.', 'eventchecklist-theme' ) ),
	array( 'design', '#db2777', __( 'Daftar Desain', 'eventchecklist-theme' ), __( 'Poster, backdrop, ID card, feed IG — brief, revisi, approval, file final siap cetak.', 'eventchecklist-theme' ) ),
	array( 'file', '#0891b2', __( 'Files', 'eventchecklist-theme' ), __( 'Pusat dokumen privat: TOR, rundown, layout, kontrak, dokumentasi.', 'eventchecklist-theme' ) ),
	array( 'division', '#7c3aed', __( 'Divisi', 'eventchecklist-theme' ), __( 'Struktur divisi, ketua divisi, job description, dan progres tiap divisi.', 'eventchecklist-theme' ) ),
	array( 'vendor', '#ea580c', __( 'Multi Vendor', 'eventchecklist-theme' ), __( 'Penawaran, kontrak, pembayaran, dan portal khusus untuk setiap vendor.', 'eventchecklist-theme' ) ),
	array( 'team', '#2563eb', __( 'Team Inti', 'eventchecklist-theme' ), __( 'Susunan panitia inti lengkap dengan jabatan dan tanggung jawab.', 'eventchecklist-theme' ) ),
	array( 'support', '#0d9488', __( 'Team Pendukung', 'eventchecklist-theme' ), __( 'Volunteer, LO, crew, keamanan, medis — beserta shift tugas.', 'eventchecklist-theme' ) ),
	array( 'letter', '#9333ea', __( 'Surat Menyurat', 'eventchecklist-theme' ), __( 'Surat masuk/keluar, nomor surat, penandatangan, dan status balasan.', 'eventchecklist-theme' ) ),
	array( 'budget', '#16a34a', __( 'RAB', 'eventchecklist-theme' ), __( 'Rencana vs realisasi per pos & divisi dengan alur persetujuan.', 'eventchecklist-theme' ) ),
	array( 'sponsor', '#ca8a04', __( 'Proposal Sponsor', 'eventchecklist-theme' ), __( 'Pipeline dari prospek, follow up, negosiasi sampai dana diterima.', 'eventchecklist-theme' ) ),
);
$roles = array(
	array( __( 'Administrator', 'eventchecklist-theme' ), __( 'Mengelola seluruh event, pengguna, peran, login sosial, dan kepatuhan data.', 'eventchecklist-theme' ) ),
	array( __( 'Admin Event', 'eventchecklist-theme' ), __( 'Membuat event, mengundang tim, menunjuk ketua & ketua divisi, menyetujui RAB.', 'eventchecklist-theme' ) ),
	array( __( 'Team Event', 'eventchecklist-theme' ), __( 'Ketua event, ketua divisi, dan anggota yang mengerjakan & memperbarui checklist.', 'eventchecklist-theme' ) ),
	array( __( 'User Biasa', 'eventchecklist-theme' ), __( 'Viewer atau vendor: hanya melihat apa yang memang menjadi bagiannya.', 'eventchecklist-theme' ) ),
);
$cta_url = is_user_logged_in() ? ect_page_url( 'app' ) : ect_page_url( 'register' );
$cta_txt = is_user_logged_in() ? __( 'Buka Dashboard', 'eventchecklist-theme' ) : ect_text( 'ect_cta_text' );
?>
<section class="ect-hero">
	<div class="ect-wrap ect-hero__in">
		<div class="ect-hero__copy" data-ect-reveal>
			<p class="ect-eyebrow"><span class="ect-dot"></span><?php echo esc_html( ect_text( 'ect_hero_eyebrow' ) ); ?></p>
			<h1><?php echo esc_html( ect_text( 'ect_hero_title' ) ); ?></h1>
			<p class="ect-lead"><?php echo esc_html( ect_text( 'ect_hero_text' ) ); ?></p>
			<div class="ect-hero__cta">
				<a class="ect-btn ect-btn--primary ect-btn--lg" href="<?php echo esc_url( $cta_url ); ?>"><?php echo esc_html( $cta_txt ); ?> →</a>
				<?php if ( ! is_user_logged_in() ) : ?>
					<a class="ect-btn ect-btn--ghost ect-btn--lg" href="<?php echo esc_url( ect_page_url( 'login' ) ); ?>"><?php esc_html_e( 'Sudah punya akun', 'eventchecklist-theme' ); ?></a>
				<?php endif; ?>
			</div>
			<p class="ect-hero__note"><?php esc_html_e( 'Daftar dengan akun Google atau email biasa.', 'eventchecklist-theme' ); ?></p>
		</div>

		<div class="ect-mock" aria-hidden="true" data-ect-reveal>
			<div class="ect-mock__side">
				<span class="ect-mock__logo"></span>
				<?php foreach ( array( '#6029fc', '#db2777', '#0891b2', '#7c3aed', '#ea580c', '#16a34a', '#ca8a04' ) as $i => $c ) : ?>
					<span class="ect-mock__nav<?php echo 1 === $i ? ' is-on' : ''; ?>" style="--c:<?php echo esc_attr( $c ); ?>"></span>
				<?php endforeach; ?>
			</div>
			<div class="ect-mock__main">
				<div class="ect-mock__hero">
					<div><small>Festival Budaya 2027</small><b>H-24</b></div>
					<div class="ect-mock__ring" style="--p:68"><span>68%</span></div>
				</div>
				<div class="ect-mock__kpis">
					<span><small><?php esc_html_e( 'Checklist', 'eventchecklist-theme' ); ?></small><b>84/126</b></span>
					<span class="is-bad"><small><?php esc_html_e( 'Terlambat', 'eventchecklist-theme' ); ?></small><b>3</b></span>
					<span><small><?php esc_html_e( 'Desain final', 'eventchecklist-theme' ); ?></small><b>11/15</b></span>
				</div>
				<div class="ect-mock__board">
					<?php
					$cols = array(
						array( __( 'Dikerjakan', 'eventchecklist-theme' ), '#0ea5e9', array( 'Backdrop panggung', 'ID card panitia' ) ),
						array( __( 'Review', 'eventchecklist-theme' ), '#f59e0b', array( 'Poster utama', 'Sertifikat' ) ),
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
</section>

<section class="ect-strip">
	<div class="ect-wrap ect-strip__in">
		<div><b>10</b><span><?php esc_html_e( 'modul checklist', 'eventchecklist-theme' ); ?></span></div>
		<div><b><?php esc_html_e( 'Multi', 'eventchecklist-theme' ); ?></b><span><?php esc_html_e( 'event & vendor', 'eventchecklist-theme' ); ?></span></div>
		<div><b>4</b><span><?php esc_html_e( 'tingkat hak akses', 'eventchecklist-theme' ); ?></span></div>
		<div><b>3</b><span><?php esc_html_e( 'jenis laporan', 'eventchecklist-theme' ); ?></span></div>
	</div>
</section>

<section class="ect-section" id="fitur">
	<div class="ect-wrap">
		<header class="ect-section__h" data-ect-reveal>
			<p class="ect-eyebrow"><?php esc_html_e( 'Fitur lengkap', 'eventchecklist-theme' ); ?></p>
			<h2><?php esc_html_e( 'Satu tempat untuk seluruh pekerjaan panitia', 'eventchecklist-theme' ); ?></h2>
			<p><?php esc_html_e( 'Setiap modul punya field lengkap: upload file, status, target, PIC, prioritas, deadline, dan riwayat diskusi.', 'eventchecklist-theme' ); ?></p>
		</header>
		<div class="ect-features">
			<?php foreach ( $features as $f ) : ?>
				<article class="ect-feature-card" style="--c:<?php echo esc_attr( $f[1] ); ?>" data-ect-reveal>
					<span class="ect-feature-card__i"><?php echo ect_icon( $f[0] ); // phpcs:ignore ?></span>
					<h3><?php echo esc_html( $f[2] ); ?></h3>
					<p><?php echo esc_html( $f[3] ); ?></p>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<section class="ect-section ect-section--alt">
	<div class="ect-wrap ect-split">
		<div data-ect-reveal>
			<p class="ect-eyebrow"><?php esc_html_e( 'Fokus desain', 'eventchecklist-theme' ); ?></p>
			<h2><?php esc_html_e( 'Tidak ada lagi materi desain yang terlewat', 'eventchecklist-theme' ); ?></h2>
			<ul class="ect-checks">
				<li><?php esc_html_e( 'Template 15 materi desain standar event, deadline dihitung otomatis dari Hari H.', 'eventchecklist-theme' ); ?></li>
				<li><?php esc_html_e( 'Board Kanban drag & drop: Brief → Dikerjakan → Review → Revisi → Disetujui → Final.', 'eventchecklist-theme' ); ?></li>
				<li><?php esc_html_e( 'Ukuran, format output, jumlah cetak, copywriting, link referensi, dan hitungan revisi.', 'eventchecklist-theme' ); ?></li>
				<li><?php esc_html_e( 'Preview draft langsung di kartu, file final ditandai siap cetak.', 'eventchecklist-theme' ); ?></li>
				<li><?php esc_html_e( 'Approval hanya oleh Ketua Divisi / Ketua Event.', 'eventchecklist-theme' ); ?></li>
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

<section class="ect-section" id="peran">
	<div class="ect-wrap">
		<header class="ect-section__h" data-ect-reveal>
			<p class="ect-eyebrow"><?php esc_html_e( 'Hak akses bertingkat', 'eventchecklist-theme' ); ?></p>
			<h2><?php esc_html_e( 'Setiap orang melihat yang perlu dilihat', 'eventchecklist-theme' ); ?></h2>
			<p><?php esc_html_e( 'Di dalam setiap event, peran diatur lagi: Ketua Event, Admin, Ketua Divisi, Team, Vendor, dan Viewer.', 'eventchecklist-theme' ); ?></p>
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
	</div>
</section>

<section class="ect-section ect-section--dark" id="laporan">
	<div class="ect-wrap ect-split">
		<div data-ect-reveal>
			<p class="ect-eyebrow"><?php esc_html_e( 'Laporan siap rapat', 'eventchecklist-theme' ); ?></p>
			<h2><?php esc_html_e( 'Laporan untuk ketua event, ketua divisi, dan setiap anggota', 'eventchecklist-theme' ); ?></h2>
			<p><?php esc_html_e( 'Ringkasan otomatis, progres per modul & divisi, Gantt timeline, daftar desain, keuangan RAB-sponsor-vendor, item terlambat, dan beban kerja per PIC. Cetak ke PDF atau ekspor ke Excel.', 'eventchecklist-theme' ); ?></p>
			<a class="ect-btn ect-btn--light ect-btn--lg" href="<?php echo esc_url( $cta_url ); ?>"><?php echo esc_html( $cta_txt ); ?> →</a>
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
		<p><?php esc_html_e( 'Buat event, pakai template checklist standar, undang tim — selesai dalam 5 menit.', 'eventchecklist-theme' ); ?></p>
		<a class="ect-btn ect-btn--light ect-btn--lg" href="<?php echo esc_url( $cta_url ); ?>"><?php echo esc_html( $cta_txt ); ?> →</a>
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
