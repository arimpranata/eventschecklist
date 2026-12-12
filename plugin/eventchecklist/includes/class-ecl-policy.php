<?php
/**
 * Full privacy policy page (UU 27/2022), built from the plugin settings so it
 * always matches what the system really does: [ecl_privacy_policy].
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Privacy policy.
 */
class ECL_Policy {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_shortcode( 'ecl_privacy_policy', array( __CLASS__, 'render' ) );
	}

	/**
	 * Page id of the generated policy.
	 *
	 * @return int
	 */
	public static function page_id() {
		$id = (int) get_option( 'ecl_policy_page', 0 );
		return $id && 'publish' === get_post_status( $id ) ? $id : 0;
	}

	/**
	 * Create the "Kebijakan Privasi" page and make it the site's privacy page
	 * when none is published yet (or it is still WordPress' sample text).
	 */
	public static function ensure_page() {
		$id = (int) get_option( 'ecl_policy_page', 0 );
		if ( ! $id || ! get_post( $id ) ) {
			$id = wp_insert_post(
				array(
					'post_title'   => __( 'Kebijakan Privasi', 'eventchecklist' ),
					'post_name'    => 'kebijakan-privasi',
					'post_content' => '<!-- wp:shortcode -->[ecl_privacy_policy]<!-- /wp:shortcode -->',
					'post_status'  => 'publish',
					'post_type'    => 'page',
				)
			);
			if ( ! $id || is_wp_error( $id ) ) {
				return;
			}
			update_option( 'ecl_policy_page', (int) $id );
		} elseif ( 'publish' !== get_post_status( $id ) ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
		}
		$cur = (int) get_option( 'wp_page_for_privacy_policy', 0 );
		$use = ! $cur || 'publish' !== get_post_status( $cur );
		if ( ! $use && $cur !== (int) $id ) {
			$c   = (string) get_post_field( 'post_content', $cur );
			$use = false !== strpos( $c, 'Suggested text:' ) || false !== strpos( $c, 'Teks yang disarankan:' );
		}
		if ( $use ) {
			update_option( 'wp_page_for_privacy_policy', (int) $id );
		}
	}

	/**
	 * Section helper.
	 *
	 * @param string $id    Anchor.
	 * @param string $title Heading.
	 * @param string $html  Body (already escaped).
	 * @return string
	 */
	private static function sec( $id, $title, $html ) {
		return '<section class="ecl-policy__s" id="' . esc_attr( $id ) . '"><h2>' . esc_html( $title ) . '</h2>' . $html . '</section>';
	}

	/**
	 * Table helper.
	 *
	 * @param array $head Header cells.
	 * @param array $rows Rows of cells (plain text).
	 * @return string
	 */
	private static function table( array $head, array $rows ) {
		$h = '<div class="ecl-policy__tw"><table class="ecl-policy__t"><thead><tr>';
		foreach ( $head as $c ) {
			$h .= '<th scope="col">' . esc_html( $c ) . '</th>';
		}
		$h .= '</tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$h .= '<tr>';
			foreach ( $r as $i => $c ) {
				$h .= 0 === $i ? '<th scope="row">' . esc_html( $c ) . '</th>' : '<td>' . esc_html( $c ) . '</td>';
			}
			$h .= '</tr>';
		}
		return $h . '</tbody></table></div>';
	}

	/**
	 * List helper.
	 *
	 * @param array $items Items (plain text, "Label: text" gets a bold label).
	 * @return string
	 */
	private static function ul( array $items ) {
		$h = '<ul>';
		foreach ( $items as $it ) {
			$parts = explode( ': ', $it, 2 );
			$h    .= '<li>' . ( 2 === count( $parts ) ? '<strong>' . esc_html( $parts[0] ) . ':</strong> ' . esc_html( $parts[1] ) : esc_html( $it ) ) . '</li>';
		}
		return $h . '</ul>';
	}

	/**
	 * [ecl_privacy_policy]
	 *
	 * @return string
	 */
	public static function render() {
		wp_enqueue_style( 'ecl-app' );
		list( $name, $contact ) = ECL_Privacy::controller();
		$months  = (int) ecl_opt( 'retention_months', 12 );
		$days    = (int) ecl_opt( 'log_retention_days', 180 );
		$full_ip = (bool) ecl_opt( 'log_full_ip', 1 );
		$google  = '' !== (string) ecl_opt( 'google_client_id', '' );
		$version = ecl_notice_version();
		$updated = get_post_modified_time( 'U', true, self::page_id() ? self::page_id() : null );
		$site    = wp_parse_url( home_url(), PHP_URL_HOST );
		$profile = ECL_Frontend::url( array( 'ecl_view' => 'profile' ) );
		$mail    = is_email( $contact ) ? '<a href="mailto:' . esc_attr( $contact ) . '">' . esc_html( $contact ) . '</a>' : esc_html( $contact );

		$toc = array(
			'pengendali' => __( 'Siapa kami', 'eventchecklist' ),
			'data'       => __( 'Data yang kami proses', 'eventchecklist' ),
			'tujuan'     => __( 'Tujuan dan dasar pemrosesan', 'eventchecklist' ),
			'penerima'   => __( 'Siapa yang dapat melihat data', 'eventchecklist' ),
			'luar'       => __( 'Transfer ke luar negeri', 'eventchecklist' ),
			'retensi'    => __( 'Berapa lama data disimpan', 'eventchecklist' ),
			'cookie'     => __( 'Cookie', 'eventchecklist' ),
			'keamanan'   => __( 'Keamanan', 'eventchecklist' ),
			'hak'        => __( 'Hak Anda dan cara memakainya', 'eventchecklist' ),
			'anak'       => __( 'Anak', 'eventchecklist' ),
			'insiden'    => __( 'Jika terjadi kebocoran data', 'eventchecklist' ),
			'perubahan'  => __( 'Perubahan kebijakan', 'eventchecklist' ),
			'kontak'     => __( 'Kontak', 'eventchecklist' ),
		);

		$o  = '<div class="ecl ecl-policy">';
		$o .= '<div class="ecl-policy__meta"><span>' . esc_html__( 'Versi', 'eventchecklist' ) . ' <b>' . esc_html( $version ) . '</b></span>';
		$o .= '<span>' . esc_html__( 'Berlaku sejak', 'eventchecklist' ) . ' <b>' . esc_html( date_i18n( 'j F Y', $updated ? $updated : time() ) ) . '</b></span>';
		$o .= '<span>' . esc_html__( 'Dasar hukum', 'eventchecklist' ) . ' <b>UU No. 27 Tahun 2022</b></span></div>';
		$o .= '<p class="ecl-policy__lead">' . sprintf(
			/* translators: 1 controller 2 site */
			esc_html__( 'Kebijakan ini menjelaskan bagaimana %1$s mengumpulkan, memakai, menyimpan, membagikan, dan menghapus data pribadi pengguna aplikasi manajemen event di %2$s, sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP). Kami menulisnya dengan bahasa sederhana. Bila ada yang kurang jelas, hubungi kami.', 'eventchecklist' ),
			'<strong>' . esc_html( $name ) . '</strong>',
			esc_html( $site )
		) . '</p>';

		$o .= '<div class="ecl-policy__sum"><h2>' . esc_html__( 'Ringkasan', 'eventchecklist' ) . '</h2>' . self::ul(
			array(
				__( 'Kami hanya meminta data yang diperlukan untuk mengelola akun dan kepanitiaan event. Kami tidak meminta NIK, tanggal lahir, atau data pribadi spesifik.', 'eventchecklist' ),
				__( 'Data kerja event hanya terlihat oleh anggota tim event tersebut, sesuai peran dan menu yang dibuka Administrator.', 'eventchecklist' ),
				__( 'Tidak ada iklan, Pixel, pelacak analitik, atau font dari pihak ketiga.', 'eventchecklist' ),
				/* translators: %d days */
				sprintf( __( 'Riwayat akses (termasuk alamat IP) disimpan %d hari untuk keamanan, lalu dihapus otomatis.', 'eventchecklist' ), $days ),
				__( 'Anda dapat meminta salinan atau penghapusan data kapan saja dari halaman Profil. Kami menanggapi paling lambat 3 × 24 jam.', 'eventchecklist' ),
			)
		) . '</div>';

		$o .= '<nav class="ecl-policy__toc" aria-label="' . esc_attr__( 'Daftar isi', 'eventchecklist' ) . '"><strong>' . esc_html__( 'Daftar isi', 'eventchecklist' ) . '</strong><ol>';
		foreach ( $toc as $k => $l ) {
			$o .= '<li><a href="#' . esc_attr( $k ) . '">' . esc_html( $l ) . '</a></li>';
		}
		$o .= '</ol></nav>';

		// 1.
		$o .= self::sec(
			'pengendali',
			'1. ' . $toc['pengendali'],
			'<p>' . sprintf(
				/* translators: 1 controller 2 contact */
				esc_html__( '%1$s adalah pengendali data pribadi untuk akun pengguna, login, riwayat akses, dan sistem aplikasi ini. Kontak pengendali: %2$s.', 'eventchecklist' ),
				'<strong>' . esc_html( $name ) . '</strong>',
				$mail // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
			) . '</p><p>' . esc_html__( 'Data kepanitiaan yang dimasukkan penyelenggara sebuah event (misalnya susunan panitia, kontak vendor, anggaran, dan dokumen) ditentukan tujuannya oleh penyelenggara event tersebut. Untuk data itu, penyelenggara event bertindak sebagai pengendali dan kami memprosesnya atas nama mereka sebagai prosesor (UU PDP Pasal 51). Pertanyaan tentang data di sebuah event dapat diajukan ke Ketua atau Admin event itu, atau kepada kami dan akan kami teruskan.', 'eventchecklist' ) . '</p>'
		);

		// 2.
		$rows = array(
			array( __( 'Akun', 'eventchecklist' ), __( 'Nama, alamat email, kata sandi (disimpan dalam bentuk hash, tidak dapat dibaca).', 'eventchecklist' ), __( 'Anda saat mendaftar', 'eventchecklist' ) ),
		);
		if ( $google ) {
			$rows[] = array( __( 'Masuk dengan Google', 'eventchecklist' ), __( 'Nama, alamat email, dan ID akun Google. Kami tidak menerima kata sandi Google Anda.', 'eventchecklist' ), __( 'Google LLC, atas pilihan Anda', 'eventchecklist' ) );
		}
		$rows[] = array( __( 'Keanggotaan event', 'eventchecklist' ), __( 'Event yang Anda ikuti, peran, jabatan, divisi, undangan, dan permintaan bergabung beserta pesan Anda.', 'eventchecklist' ), __( 'Anda dan admin event', 'eventchecklist' ) );
		$rows[] = array( __( 'Data kerja event', 'eventchecklist' ), __( 'Tugas, status, komentar, tanggal, anggaran, serta file dan link yang diunggah, lengkap dengan nama pengunggah dan waktunya.', 'eventchecklist' ), __( 'Anggota tim event', 'eventchecklist' ) );
		$rows[] = array( __( 'Data panitia, vendor, sponsor', 'eventchecklist' ), __( 'Nama, jabatan, divisi, shift, nomor telepon/WA, dan email kontak yang diisi pengurus event.', 'eventchecklist' ), __( 'Pengurus event', 'eventchecklist' ) );
		$rows[] = array( __( 'Bukti persetujuan', 'eventchecklist' ), __( 'Waktu, versi teks pemberitahuan, konteks formulir, dan hash alamat IP (bukan IP aslinya).', 'eventchecklist' ), __( 'Sistem, saat Anda mengirim formulir', 'eventchecklist' ) );
		$rows[] = array( __( 'Riwayat akses', 'eventchecklist' ), sprintf( /* translators: %s IP wording */ __( 'Waktu masuk, gagal masuk, keluar, halaman yang dibuka, aksi yang dilakukan, %s, serta jenis browser dan sistem operasi.', 'eventchecklist' ), $full_ip ? __( 'alamat IP', 'eventchecklist' ) : __( 'alamat IP yang disamarkan', 'eventchecklist' ) ), __( 'Sistem, otomatis', 'eventchecklist' ) );
		$rows[] = array( __( 'Pengaturan', 'eventchecklist' ), __( 'Pilihan notifikasi email Anda.', 'eventchecklist' ), __( 'Anda di halaman Profil', 'eventchecklist' ) );
		$o     .= self::sec(
			'data',
			'2. ' . $toc['data'],
			self::table( array( __( 'Kelompok data', 'eventchecklist' ), __( 'Rincian', 'eventchecklist' ), __( 'Sumber', 'eventchecklist' ) ), $rows )
			. '<p><strong>' . esc_html__( 'Data pribadi spesifik.', 'eventchecklist' ) . '</strong> ' . esc_html__( 'Aplikasi ini tidak meminta data kesehatan, biometrik, catatan kejahatan, data anak, atau data keuangan pribadi (UU PDP Pasal 4 ayat 2). Mohon tidak mengunggah dokumen berisi data seperti itu, misalnya foto KTP atau rekening pribadi, kecuali benar-benar diperlukan dan sudah disetujui pemilik datanya.', 'eventchecklist' ) . '</p>'
		);

		// 3.
		$o .= self::sec(
			'tujuan',
			'3. ' . $toc['tujuan'],
			self::table(
				array( __( 'Tujuan', 'eventchecklist' ), __( 'Data yang dipakai', 'eventchecklist' ), __( 'Dasar pemrosesan (UU PDP Pasal 20 ayat 2)', 'eventchecklist' ) ),
				array(
					array( __( 'Membuat dan mengelola akun, login', 'eventchecklist' ), __( 'Akun, login Google', 'eventchecklist' ), __( 'Huruf b: pelaksanaan perjanjian layanan', 'eventchecklist' ) ),
					array( __( 'Memberi akses ke event sesuai peran', 'eventchecklist' ), __( 'Keanggotaan event', 'eventchecklist' ), __( 'Huruf b: pelaksanaan perjanjian layanan', 'eventchecklist' ) ),
					array( __( 'Koordinasi kepanitiaan dan pekerjaan event', 'eventchecklist' ), __( 'Data kerja, data panitia/vendor/sponsor', 'eventchecklist' ), __( 'Huruf b, atas nama penyelenggara event', 'eventchecklist' ) ),
					array( __( 'Notifikasi tugas, deadline, dan undangan', 'eventchecklist' ), __( 'Nama, email, tugas', 'eventchecklist' ), __( 'Huruf b; dapat dimatikan di Profil', 'eventchecklist' ) ),
					array( __( 'Bukti bahwa pemberitahuan sudah disampaikan', 'eventchecklist' ), __( 'Bukti persetujuan', 'eventchecklist' ), __( 'Huruf c: kewajiban hukum (Pasal 24)', 'eventchecklist' ) ),
					array( __( 'Keamanan sistem dan akun, audit, menyelidiki penyalahgunaan', 'eventchecklist' ), __( 'Riwayat akses', 'eventchecklist' ), __( 'Huruf f: kepentingan yang sah', 'eventchecklist' ) ),
				)
			) . '<p>' . esc_html__( 'Kami tidak memakai data Anda untuk iklan, tidak menjualnya, dan tidak membuat keputusan otomatis yang berdampak hukum bagi Anda.', 'eventchecklist' ) . '</p>'
		);

		// 4.
		$o .= self::sec(
			'penerima',
			'4. ' . $toc['penerima'],
			self::ul(
				array(
					__( 'Anggota tim event: hanya event tempat Anda bergabung, dan hanya menu yang dibuka untuk perannya. Vendor hanya melihat data vendornya sendiri dan timeline.', 'eventchecklist' ),
					__( 'Administrator situs: untuk mengelola pengguna, peran, dan keamanan, termasuk melihat riwayat akses.', 'eventchecklist' ),
					__( 'Penyedia hosting dan email situs: sebagai prosesor yang menyimpan data dan mengirim email notifikasi.', 'eventchecklist' ),
					__( 'Instansi berwenang: hanya bila diwajibkan peraturan perundang-undangan.', 'eventchecklist' ),
				)
			) . '<p>' . esc_html__( 'Dashboard demo di halaman depan hanya berisi data contoh. Tidak ada data pengguna sungguhan yang ditampilkan kepada pengunjung.', 'eventchecklist' ) . '</p>'
		);

		// 5.
		$o .= self::sec(
			'luar',
			'5. ' . $toc['luar'],
			'<p>' . ( $google
				? esc_html__( 'Jika Anda memilih Masuk dengan Google, data akun dipertukarkan dengan Google LLC yang berkedudukan di Amerika Serikat. Transfer ini dilakukan karena Anda memilih layanan tersebut dan dengan pelindungan yang diberikan penyedianya (UU PDP Pasal 56). Anda selalu dapat mendaftar dengan email biasa tanpa Google.', 'eventchecklist' )
				: esc_html__( 'Data disimpan di server hosting situs ini. Aplikasi tidak mengirim data pribadi ke layanan di luar negeri. Bila login Google diaktifkan kelak, bagian ini akan diperbarui (UU PDP Pasal 56).', 'eventchecklist' ) ) . '</p>'
		);

		// 6.
		$o .= self::sec(
			'retensi',
			'6. ' . $toc['retensi'],
			self::table(
				array( __( 'Data', 'eventchecklist' ), __( 'Masa simpan', 'eventchecklist' ) ),
				array(
					array( __( 'Akun', 'eventchecklist' ), __( 'Selama akun aktif. Dihapus bila Anda meminta penghapusan.', 'eventchecklist' ) ),
					/* translators: %d months */
					array( __( 'Data event', 'eventchecklist' ), sprintf( __( 'Hingga %d bulan setelah event selesai, lalu dihapus atau dianonimkan, kecuali wajib disimpan menurut hukum (misalnya bukti keuangan).', 'eventchecklist' ), $months ) ),
					/* translators: %d days */
					array( __( 'Riwayat akses', 'eventchecklist' ), sprintf( __( '%d hari, lalu dihapus otomatis.', 'eventchecklist' ), $days ) ),
					array( __( 'Bukti persetujuan', 'eventchecklist' ), __( 'Selama diperlukan untuk membuktikan pemenuhan kewajiban (Pasal 24), lalu dihapus bersama akun.', 'eventchecklist' ) ),
					array( __( 'Undangan yang tidak dipakai', 'eventchecklist' ), __( 'Hingga kedaluwarsa atau dicabut admin event.', 'eventchecklist' ) ),
				)
			)
		);

		// 7.
		$o .= self::sec(
			'cookie',
			'7. ' . $toc['cookie'],
			'<p>' . esc_html__( 'Kami hanya memakai cookie yang diperlukan agar situs berfungsi. Tidak ada cookie iklan atau analitik, sehingga tidak ada banner cookie.', 'eventchecklist' ) . '</p>'
			. self::table(
				array( __( 'Cookie', 'eventchecklist' ), __( 'Fungsi', 'eventchecklist' ), __( 'Masa berlaku', 'eventchecklist' ) ),
				array(
					array( 'wordpress_logged_in_*, wordpress_sec_*', __( 'Menjaga Anda tetap masuk dengan aman', 'eventchecklist' ), __( 'Sesi, atau 14 hari bila memilih "Ingat saya"', 'eventchecklist' ) ),
					array( 'wordpress_test_cookie', __( 'Memeriksa browser menerima cookie saat login', 'eventchecklist' ), __( 'Sesi', 'eventchecklist' ) ),
					array( 'ecl_join', __( 'Mengingat link undangan sampai Anda selesai mendaftar', 'eventchecklist' ), __( '1 hari', 'eventchecklist' ) ),
					array( 'ecl_fk', __( 'Menampilkan pesan hasil formulir kepada pengunjung yang belum masuk', 'eventchecklist' ), __( '1 jam', 'eventchecklist' ) ),
				)
			)
		);

		// 8.
		$o .= self::sec(
			'keamanan',
			'8. ' . $toc['keamanan'],
			self::ul(
				array(
					__( 'Koneksi terenkripsi HTTPS dan kata sandi yang disimpan sebagai hash.', 'eventchecklist' ),
					__( 'File event disimpan di folder privat. File hanya bisa dibuka lewat tautan bertanda khusus oleh anggota yang berhak.', 'eventchecklist' ),
					__( 'Hak akses bertingkat per peran dan per menu, dan halaman aplikasi tidak disimpan di cache publik.', 'eventchecklist' ),
					__( 'Riwayat akses mencatat login dan aksi penting sehingga penyalahgunaan dapat dilacak.', 'eventchecklist' ),
					__( 'Email notifikasi tidak memuat data keuangan atau data pribadi spesifik.', 'eventchecklist' ),
				)
			) . '<p>' . esc_html__( 'Langkah ini mengikuti kewajiban menjaga keamanan data pribadi (UU PDP Pasal 35 dan 39). Jagalah juga kata sandi Anda dan keluar dari perangkat bersama.', 'eventchecklist' ) . '</p>'
		);

		// 9.
		$o .= self::sec(
			'hak',
			'9. ' . $toc['hak'],
			self::table(
				array( __( 'Hak', 'eventchecklist' ), __( 'Artinya', 'eventchecklist' ), __( 'Pasal', 'eventchecklist' ) ),
				array(
					array( __( 'Mendapat informasi', 'eventchecklist' ), __( 'Mengetahui siapa yang memproses data Anda, untuk apa, dan dasar hukumnya.', 'eventchecklist' ), '5' ),
					array( __( 'Memperbaiki', 'eventchecklist' ), __( 'Melengkapi atau memperbarui data yang salah. Nama dapat diubah sendiri di Profil; untuk data lain hubungi kami.', 'eventchecklist' ), '6' ),
					array( __( 'Akses dan salinan', 'eventchecklist' ), __( 'Mendapat salinan data Anda, termasuk riwayat akses, dalam file yang dapat dibaca.', 'eventchecklist' ), '7, 13' ),
					array( __( 'Menghapus', 'eventchecklist' ), __( 'Meminta akun dan data Anda dihapus.', 'eventchecklist' ), '8' ),
					array( __( 'Menarik persetujuan', 'eventchecklist' ), __( 'Menarik persetujuan yang pernah Anda berikan.', 'eventchecklist' ), '9' ),
					array( __( 'Keberatan', 'eventchecklist' ), __( 'Menolak keputusan yang hanya didasarkan pada pemrosesan otomatis.', 'eventchecklist' ), '10' ),
					array( __( 'Menunda atau membatasi', 'eventchecklist' ), __( 'Meminta pemrosesan dihentikan sementara atau dibatasi.', 'eventchecklist' ), '11' ),
					array( __( 'Menggugat', 'eventchecklist' ), __( 'Menuntut ganti rugi atas pelanggaran pemrosesan data.', 'eventchecklist' ), '12' ),
				)
			) . '<p><strong>' . esc_html__( 'Caranya:', 'eventchecklist' ) . '</strong> '
			. sprintf(
				/* translators: 1 profile link 2 contact */
				esc_html__( 'masuk lalu buka %1$s dan pilih "Minta salinan data saya" atau "Minta penghapusan data", atau kirim permintaan ke %2$s. Kami memverifikasi permintaan lewat email agar data tidak jatuh ke orang lain, lalu menanggapinya paling lambat 3 × 24 jam (UU PDP Pasal 14, 30, 32, 40, 41).', 'eventchecklist' ),
				'<a href="' . esc_url( $profile ) . '">' . esc_html__( 'halaman Profil', 'eventchecklist' ) . '</a>',
				$mail // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
			) . '</p>'
		);

		// 10.
		$o .= self::sec(
			'anak',
			'10. ' . $toc['anak'],
			'<p>' . esc_html__( 'Layanan ini ditujukan untuk pengguna berusia 18 tahun ke atas. Kami tidak dengan sengaja mengumpulkan data anak. Bila panitia melibatkan peserta atau relawan di bawah 18 tahun, pengurus event wajib memperoleh persetujuan orang tua atau wali sebelum memasukkan datanya (UU PDP Pasal 25). Hubungi kami bila Anda mengetahui ada data anak yang terunggah tanpa persetujuan itu.', 'eventchecklist' ) . '</p>'
		);

		// 11.
		$o .= self::sec(
			'insiden',
			'11. ' . $toc['insiden'],
			'<p>' . esc_html__( 'Bila terjadi kegagalan pelindungan data pribadi, kami memberitahukannya secara tertulis kepada Anda dan lembaga pelindungan data pribadi paling lambat 3 × 24 jam, berisi data yang terungkap, kapan dan bagaimana terjadinya, serta langkah penanganan dan pemulihannya (UU PDP Pasal 46).', 'eventchecklist' ) . '</p>'
		);

		// 12.
		$o .= self::sec(
			'perubahan',
			'12. ' . $toc['perubahan'],
			'<p>' . sprintf(
				/* translators: %s version */
				esc_html__( 'Kebijakan ini dapat diperbarui bila layanan atau peraturan berubah. Versi yang berlaku saat ini adalah %s. Perubahan penting kami umumkan di dashboard dan, bila perlu, lewat email. Setiap persetujuan yang Anda berikan tercatat bersama versi teks yang berlaku saat itu.', 'eventchecklist' ),
				'<b>' . esc_html( $version ) . '</b>'
			) . '</p>'
		);

		// 13.
		$o .= self::sec(
			'kontak',
			'13. ' . $toc['kontak'],
			'<div class="ecl-policy__contact"><p><strong>' . esc_html( $name ) . '</strong><br>' . esc_html__( 'Pengendali data pribadi', 'eventchecklist' ) . '<br>' . $mail . '</p>' // phpcs:ignore WordPress.Security.EscapeOutput
			. '<p>' . esc_html__( 'Bila tanggapan kami tidak memuaskan, Anda dapat menyampaikan pengaduan kepada lembaga penyelenggara pelindungan data pribadi yang dibentuk berdasarkan UU PDP.', 'eventchecklist' ) . '</p></div>'
		);

		$o .= '<p class="ecl-policy__note">' . esc_html__( 'Kebijakan ini dibuat otomatis dari pengaturan aplikasi agar selalu sesuai dengan cara sistem bekerja. Pemilik situs tetap bertanggung jawab memastikan isinya sesuai praktik organisasinya.', 'eventchecklist' ) . '</p>';
		$o .= '</div>';
		return $o;
	}
}
