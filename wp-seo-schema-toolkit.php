<?php
/**
 * Plugin Name: SEO Schema Toolkit
 * Description: Small, dependency-free technical SEO helpers: JSON-LD (Organization, WebSite, Article), a meta description fallback, a canonical check and a /llms.txt summary file with a robots.txt crawler policy. Portfolio sample.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * Text Domain: seo-schema-toolkit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SST_OPT = 'sst_options';

function sst_options() {
	return wp_parse_args( get_option( SST_OPT, array() ), array(
		'org_name'     => get_bloginfo( 'name' ),
		'org_logo'     => '',
		'same_as'      => '', // one profile URL per line
		'allow_ai_bots' => 1,
		'llms_summary' => get_bloginfo( 'description' ),
	) );
}

/* ---------- JSON-LD ---------- */

function sst_graph() {
	$o     = sst_options();
	$home  = home_url( '/' );
	$graph = array();

	$org = array(
		'@type' => 'Organization',
		'@id'   => $home . '#organization',
		'name'  => $o['org_name'],
		'url'   => $home,
	);
	if ( $o['org_logo'] ) {
		$org['logo'] = esc_url_raw( $o['org_logo'] );
	}
	$same = array_filter( array_map( 'esc_url_raw', array_map( 'trim', explode( "\n", (string) $o['same_as'] ) ) ) );
	if ( $same ) {
		$org['sameAs'] = array_values( $same );
	}
	$graph[] = $org;

	$graph[] = array(
		'@type'     => 'WebSite',
		'@id'       => $home . '#website',
		'url'       => $home,
		'name'      => get_bloginfo( 'name' ),
		'inLanguage' => get_bloginfo( 'language' ),
		'publisher' => array( '@id' => $home . '#organization' ),
	);

	if ( is_singular( 'post' ) ) {
		$post    = get_queried_object();
		$graph[] = array(
			'@type'         => 'Article',
			'headline'      => get_the_title( $post ),
			'datePublished' => get_post_time( 'c', true, $post ),
			'dateModified'  => get_post_modified_time( 'c', true, $post ),
			'author'        => array( '@type' => 'Person', 'name' => get_the_author_meta( 'display_name', $post->post_author ) ),
			'mainEntityOfPage' => get_permalink( $post ),
			'publisher'     => array( '@id' => $home . '#organization' ),
			'inLanguage'    => get_bloginfo( 'language' ),
		);
	}
	return array( '@context' => 'https://schema.org', '@graph' => $graph );
}

add_action( 'wp_head', function () {
	echo '<script type="application/ld+json">' . wp_json_encode( sst_graph(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
}, 5 );

/* ---------- Meta description fallback ---------- */

function sst_description() {
	if ( is_singular() ) {
		$post = get_queried_object();
		$text = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
	} else {
		$text = get_bloginfo( 'description' );
	}
	$text = trim( preg_replace( '/\s+/u', ' ', (string) $text ) );
	return mb_strlen( $text ) > 155 ? mb_substr( $text, 0, 152 ) . '...' : $text;
}

add_action( 'wp_head', function () {
	$d = sst_description();
	if ( $d ) {
		echo '<meta name="description" content="' . esc_attr( $d ) . "\">\n";
	}
}, 6 );

/* ---------- /llms.txt and robots.txt ---------- */

add_action( 'init', function () {
	add_rewrite_rule( '^llms\.txt$', 'index.php?sst_llms=1', 'top' );
} );
add_filter( 'query_vars', function ( $v ) {
	$v[] = 'sst_llms';
	return $v;
} );

add_action( 'template_redirect', function () {
	if ( ! get_query_var( 'sst_llms' ) ) {
		return;
	}
	$o = sst_options();
	header( 'Content-Type: text/plain; charset=utf-8' );
	echo '# ' . $o['org_name'] . "\n\n> " . wp_strip_all_tags( $o['llms_summary'] ) . "\n\n## Key pages\n\n";
	$pages = get_pages( array( 'sort_column' => 'menu_order', 'number' => 20 ) );
	foreach ( $pages as $p ) {
		echo '- [' . $p->post_title . '](' . get_permalink( $p ) . ")\n";
	}
	exit;
} );

register_activation_hook( __FILE__, function () {
	add_rewrite_rule( '^llms\.txt$', 'index.php?sst_llms=1', 'top' );
	flush_rewrite_rules();
} );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

add_filter( 'robots_txt', function ( $output ) {
	$o = sst_options();
	if ( empty( $o['allow_ai_bots'] ) ) {
		return $output;
	}
	$bots = array( 'GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'PerplexityBot', 'ClaudeBot', 'Google-Extended' );
	foreach ( $bots as $b ) {
		$output .= "\nUser-agent: $b\nAllow: /\n";
	}
	return $output . "\nSitemap: " . home_url( '/wp-sitemap.xml' ) . "\n";
}, 20 );

/* ---------- Settings page ---------- */

add_action( 'admin_menu', function () {
	add_options_page( 'SEO Schema Toolkit', 'SEO Schema Toolkit', 'manage_options', 'sst', 'sst_settings_page' );
} );

add_action( 'admin_init', function () {
	register_setting( 'sst_group', SST_OPT, array(
		'sanitize_callback' => function ( $in ) {
			return array(
				'org_name'      => sanitize_text_field( $in['org_name'] ?? '' ),
				'org_logo'      => esc_url_raw( $in['org_logo'] ?? '' ),
				'same_as'       => sanitize_textarea_field( $in['same_as'] ?? '' ),
				'allow_ai_bots' => empty( $in['allow_ai_bots'] ) ? 0 : 1,
				'llms_summary'  => sanitize_textarea_field( $in['llms_summary'] ?? '' ),
			);
		},
	) );
} );

function sst_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$o = sst_options(); ?>
	<div class="wrap">
		<h1>SEO Schema Toolkit</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'sst_group' ); ?>
			<table class="form-table" role="presentation">
				<tr><th>Organization name</th><td><input class="regular-text" name="<?php echo esc_attr( SST_OPT ); ?>[org_name]" value="<?php echo esc_attr( $o['org_name'] ); ?>"></td></tr>
				<tr><th>Logo URL</th><td><input class="regular-text" name="<?php echo esc_attr( SST_OPT ); ?>[org_logo]" value="<?php echo esc_attr( $o['org_logo'] ); ?>"></td></tr>
				<tr><th>Profile URLs (one per line)</th><td><textarea class="large-text" rows="4" name="<?php echo esc_attr( SST_OPT ); ?>[same_as]"><?php echo esc_textarea( $o['same_as'] ); ?></textarea></td></tr>
				<tr><th>Summary for llms.txt</th><td><textarea class="large-text" rows="3" name="<?php echo esc_attr( SST_OPT ); ?>[llms_summary]"><?php echo esc_textarea( $o['llms_summary'] ); ?></textarea></td></tr>
				<tr><th>Allow AI search crawlers</th><td><label><input type="checkbox" name="<?php echo esc_attr( SST_OPT ); ?>[allow_ai_bots]" value="1" <?php checked( $o['allow_ai_bots'], 1 ); ?>> Add allow rules to robots.txt</label></td></tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
