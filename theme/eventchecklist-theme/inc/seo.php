<?php
/**
 * Brand assets and SEO: logo, favicon fallback, Rank Math integration
 * (noindex for app pages, sitemap exclusions, default description and
 * share image, FAQ schema), with a minimal fallback when no SEO plugin
 * is active.
 *
 * @package EventchecklistTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is an SEO plugin handling meta tags?
 *
 * @return bool
 */
function ect_seo_plugin_active() {
	return defined( 'RANK_MATH_VERSION' ) || defined( 'WPSEO_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

/**
 * Theme asset URL.
 *
 * @param string $file File under assets/img.
 * @return string
 */
function ect_img( $file ) {
	return get_template_directory_uri() . '/assets/img/' . $file;
}

/**
 * Brand logo markup. Uses the Customizer logo when one is set.
 *
 * @param string $variant light|white.
 * @param int    $height  Display height.
 * @return string
 */
function ect_logo( $variant = 'light', $height = 40 ) {
	if ( 'light' === $variant && has_custom_logo() ) {
		return get_custom_logo();
	}
	$base = 'white' === $variant ? 'logo-white' : 'logo';
	return sprintf(
		'<a href="%1$s" class="ect-logo__link" rel="home"><img src="%2$s" srcset="%2$s 1x, %3$s 2x" width="%4$d" height="%5$d" alt="%6$s" decoding="async"></a>',
		esc_url( home_url( '/' ) ),
		esc_url( ect_img( $base . '-480.png' ) ),
		esc_url( ect_img( $base . '-960.png' ) ),
		(int) round( $height * 480 / 130 ),
		(int) $height,
		esc_attr( get_bloginfo( 'name' ) )
	);
}

/**
 * Favicon / app icon when no Site Icon is set in the Customizer.
 */
function ect_favicon() {
	if ( has_site_icon() ) {
		return;
	}
	printf( '<link rel="icon" href="%1$s" sizes="192x192">' . "\n", esc_url( ect_img( 'icon-192.png' ) ) );
	printf( '<link rel="apple-touch-icon" href="%1$s">' . "\n", esc_url( ect_img( 'icon-512.png' ) ) );
	echo '<meta name="theme-color" content="#6029fc">' . "\n";
}
add_action( 'wp_head', 'ect_favicon', 2 );
add_action( 'admin_head', 'ect_favicon', 2 );
add_action( 'login_head', 'ect_favicon', 2 );

/**
 * App, login and register pages: private screens that should not be indexed.
 *
 * @return bool
 */
function ect_is_private_page() {
	if ( ! is_singular( 'page' ) ) {
		return false;
	}
	if ( is_page_template( 'page-templates/template-app.php' ) ) {
		return true;
	}
	$pages = (array) get_option( 'ecl_pages', array() );
	return in_array( get_queried_object_id(), array_map( 'intval', $pages ), true );
}

/**
 * Robots for private pages and app query URLs (core robots API).
 *
 * @param array $robots Directives.
 * @return array
 */
function ect_wp_robots( $robots ) {
	if ( ect_is_private_page() || isset( $_GET['ecl_file'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
		unset( $robots['max-image-preview'] );
	}
	return $robots;
}
add_filter( 'wp_robots', 'ect_wp_robots', 20 );

/**
 * Same rule for Rank Math, which prints its own robots tag.
 *
 * @param array $robots Directives.
 * @return array
 */
function ect_rank_math_robots( $robots ) {
	if ( ect_is_private_page() ) {
		$robots['index']  = 'noindex';
		$robots['follow'] = 'nofollow';
	}
	return $robots;
}
add_filter( 'rank_math/frontend/robots', 'ect_rank_math_robots' );

/**
 * Keep private pages out of sitemaps (WordPress core and Rank Math).
 *
 * @param array $args Query args.
 * @return array
 */
function ect_core_sitemap_exclude( $args ) {
	$pages = array_filter( array_map( 'intval', (array) get_option( 'ecl_pages', array() ) ) );
	if ( $pages ) {
		$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), $pages );
	}
	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'ect_core_sitemap_exclude' );

/**
 * Rank Math sitemap entry filter: drop the app/login/register pages.
 *
 * @param array|false $url    Entry.
 * @param string      $type   Type.
 * @param object      $object Post.
 * @return array|false
 */
function ect_rank_math_sitemap_entry( $url, $type, $object ) {
	if ( 'post' === $type && is_object( $object ) && isset( $object->ID ) ) {
		$pages = array_map( 'intval', (array) get_option( 'ecl_pages', array() ) );
		if ( in_array( (int) $object->ID, $pages, true ) ) {
			return false;
		}
	}
	return $url;
}
add_filter( 'rank_math/sitemap/entry', 'ect_rank_math_sitemap_entry', 10, 3 );

/**
 * Default description (used when Rank Math has none for the page).
 *
 * @return string
 */
function ect_default_description() {
	return ect_text( 'ect_hero_text' );
}

/**
 * Rank Math: fall back to the landing description on the front page.
 *
 * @param string $desc Description.
 * @return string
 */
function ect_rank_math_description( $desc ) {
	if ( '' === trim( (string) $desc ) && is_front_page() ) {
		return ect_default_description();
	}
	return $desc;
}
add_filter( 'rank_math/frontend/description', 'ect_rank_math_description' );

/**
 * Rank Math: default share image when the page has none.
 *
 * @param string $img Image URL.
 * @return string
 */
function ect_rank_math_share_image( $img ) {
	return $img ? $img : ect_img( 'social-card.jpg' );
}
add_filter( 'rank_math/opengraph/facebook/image', 'ect_rank_math_share_image' );
add_filter( 'rank_math/opengraph/twitter/image', 'ect_rank_math_share_image' );

/**
 * Minimal meta when no SEO plugin is active.
 */
function ect_basic_meta() {
	if ( ect_seo_plugin_active() || ect_is_private_page() ) {
		return;
	}
	$desc = is_front_page() ? ect_default_description() : ( is_singular() ? wp_strip_all_tags( get_the_excerpt() ) : get_bloginfo( 'description' ) );
	$url  = is_front_page() ? home_url( '/' ) : ( is_singular() ? get_permalink() : '' );
	if ( $desc ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( wp_trim_words( $desc, 30, '…' ) ) );
	}
	printf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( get_bloginfo( 'name' ) ) );
	printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( wp_get_document_title() ) );
	if ( $desc ) {
		printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( wp_trim_words( $desc, 30, '…' ) ) );
	}
	if ( $url ) {
		printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $url ) );
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $url ) );
	}
	printf( '<meta property="og:image" content="%s">' . "\n", esc_url( ect_img( 'social-card.jpg' ) ) );
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
}
add_action( 'wp_head', 'ect_basic_meta', 3 );

/**
 * FAQ shown on the landing page (also used for FAQPage structured data).
 *
 * @return array[] [question, answer]
 */
function ect_faqs() {
	return apply_filters(
		'ect_faqs',
		array(
			array(
				__( 'Apa itu Event Check List?', 'eventchecklist-theme' ),
				__( 'Event Check List adalah aplikasi event planner berbasis web untuk panitia, EO, dan komunitas. Semua persiapan event, mulai dari timeline, daftar desain, vendor, divisi, surat-menyurat, RAB, sampai proposal sponsor, dikelola dalam satu dashboard.', 'eventchecklist-theme' ),
			),
			array(
				__( 'Bisakah dipakai untuk beberapa event sekaligus?', 'eventchecklist-theme' ),
				__( 'Bisa. Setiap event punya anggota, peran, dan data sendiri. Anda bisa berpindah event dari sidebar dan melihat progres semua event di halaman utama.', 'eventchecklist-theme' ),
			),
			array(
				__( 'Bagaimana cara mengundang anggota panitia?', 'eventchecklist-theme' ),
				__( 'Admin event bisa mengundang lewat email atau membagikan tautan undangan dengan peran tertentu, misalnya Team atau Vendor. Orang yang membuka tautan langsung terdaftar di event tersebut setelah membuat akun.', 'eventchecklist-theme' ),
			),
			array(
				__( 'Apakah ada timeline atau Gantt chart?', 'eventchecklist-theme' ),
				__( 'Ada. Timeline dan Daftar Desain bisa dilihat sebagai garis waktu. Geser bar untuk memindahkan jadwal, tarik ujungnya untuk mengubah tanggal mulai atau deadline.', 'eventchecklist-theme' ),
			),
			array(
				__( 'Siapa yang bisa melihat RAB dan proposal sponsor?', 'eventchecklist-theme' ),
				__( 'Hanya ketua, admin, dan tim inti event. Vendor hanya melihat item yang terkait dengan vendornya, dan pengamat tidak melihat data keuangan.', 'eventchecklist-theme' ),
			),
			array(
				__( 'Bisakah saya mencoba sebelum mendaftar?', 'eventchecklist-theme' ),
				__( 'Bisa. Buka dashboard demo di halaman depan untuk menjelajahi event contoh secara hanya-baca: timeline, daftar desain, RAB, sponsor, vendor, dan laporan. Tidak perlu akun.', 'eventchecklist-theme' ),
			),
			array(
				__( 'Bagaimana data pribadi panitia dilindungi?', 'eventchecklist-theme' ),
				__( 'Data setiap event hanya terlihat oleh anggotanya sesuai peran, file disimpan privat, dan akses tercatat. Setiap formulir memuat pemberitahuan UU PDP, dan pengguna bisa meminta salinan atau penghapusan data dari halaman Profil. Rinciannya ada di Kebijakan Privasi.', 'eventchecklist-theme' ),
			),
			array(
				__( 'Bagaimana cara mendaftar?', 'eventchecklist-theme' ),
				__( 'Daftar dengan akun Google atau email biasa. Setelah masuk, Anda bisa membuat event, menerima undangan, atau mengajukan permintaan bergabung ke event yang membuka pendaftaran tim.', 'eventchecklist-theme' ),
			),
		)
	);
}

/**
 * FAQPage entity.
 *
 * @return array
 */
function ect_faq_schema() {
	$items = array();
	foreach ( ect_faqs() as $f ) {
		$items[] = array(
			'@type'          => 'Question',
			'name'           => $f[0],
			'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $f[1] ),
		);
	}
	return array(
		'@type'      => 'FAQPage',
		'@id'        => home_url( '/#faq' ),
		'mainEntity' => $items,
	);
}

/**
 * Add the FAQ to Rank Math's JSON-LD graph on the front page.
 *
 * @param array $data Graph data.
 * @return array
 */
function ect_rank_math_jsonld( $data ) {
	if ( is_front_page() ) {
		$data['ect_faq'] = ect_faq_schema();
	}
	return $data;
}
add_filter( 'rank_math/json_ld', 'ect_rank_math_jsonld', 99 );

/**
 * Print the FAQ schema when Rank Math is not active.
 */
function ect_print_faq_schema() {
	if ( defined( 'RANK_MATH_VERSION' ) || ! is_front_page() ) {
		return;
	}
	$schema = array_merge( array( '@context' => 'https://schema.org' ), ect_faq_schema() );
	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_head', 'ect_print_faq_schema', 30 );

/**
 * Rank Math breadcrumbs on inner pages, when enabled in Rank Math.
 */
function ect_breadcrumbs() {
	if ( function_exists( 'rank_math_the_breadcrumbs' ) && ! is_front_page() ) {
		echo '<nav class="ect-crumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'eventchecklist-theme' ) . '">';
		rank_math_the_breadcrumbs();
		echo '</nav>';
	}
}

/**
 * Front-page <title> carries the main keyword when no SEO plugin manages titles.
 *
 * @param array $parts Title parts.
 * @return array
 */
function ect_front_title( $parts ) {
	if ( ect_seo_plugin_active() || ! is_front_page() ) {
		return $parts;
	}
	$tag            = get_bloginfo( 'description' );
	$parts['title'] = get_bloginfo( 'name' );
	$parts['tagline'] = $tag ? $tag : __( 'Aplikasi Event Planner & Checklist Panitia', 'eventchecklist-theme' );
	return $parts;
}
add_filter( 'document_title_parts', 'ect_front_title' );
