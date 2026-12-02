<?php
/**
 * HTTP regression tests against a disposable local WordPress installation.
 *
 * Run: wp eval-file /path/to/tests/test-markdown-endpoint.php
 *
 * @package MD_For_Agents
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit( 1 );
}

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( 1 );
}

$md_for_agents_test_ids = array();

try {
	foreach ( array( 'post', 'page' ) as $md_for_agents_test_type ) {
		$md_for_agents_test_id = wp_insert_post(
			array(
				'post_type'    => $md_for_agents_test_type,
				'post_status'  => 'publish',
				'post_title'   => 'Markdown endpoint regression',
				'post_content' => '<blockquote><p>Literal "quotes" &amp; symbols</p></blockquote><pre><code>&lt;tag&gt; "value" &amp; data</code></pre>',
			),
			true
		);
		if ( is_wp_error( $md_for_agents_test_id ) ) {
			throw new RuntimeException( $md_for_agents_test_id->get_error_message() );
		}
		$md_for_agents_test_ids[] = $md_for_agents_test_id;
		$md_for_agents_test_url   = add_query_arg( 'format', 'markdown', get_permalink( $md_for_agents_test_id ) );
		$md_for_agents_expected   = ( new MD_For_Agents_Markdown_Converter() )->convert_post( get_post( $md_for_agents_test_id ) );
		$md_for_agents_response   = wp_remote_get( $md_for_agents_test_url );
		if ( is_wp_error( $md_for_agents_response ) ) {
			throw new RuntimeException( $md_for_agents_response->get_error_message() );
		}
		if ( 200 !== wp_remote_retrieve_response_code( $md_for_agents_response )
			|| wp_remote_retrieve_body( $md_for_agents_response ) !== $md_for_agents_expected
			|| false === strpos( $md_for_agents_expected, '> Literal "quotes" & symbols' )
			|| false === strpos( $md_for_agents_expected, '<tag> "value" & data' )
			|| 'text/markdown; charset=utf-8' !== wp_remote_retrieve_header( $md_for_agents_response, 'content-type' )
			|| 'noindex' !== wp_remote_retrieve_header( $md_for_agents_response, 'x-robots-tag' ) ) {
			throw new RuntimeException( 'Public Markdown response was altered or has incorrect headers.' );
		}

		wp_update_post(
			array(
				'ID'            => $md_for_agents_test_id,
				'post_password' => 'endpoint-test-password',
			)
		);
		$md_for_agents_expected = ( new MD_For_Agents_Markdown_Converter() )->convert_post( get_post( $md_for_agents_test_id ) );
		require_once ABSPATH . WPINC . '/class-phpass.php';
		$md_for_agents_hasher = new PasswordHash( 8, true );
		$md_for_agents_cookie = 'wp-postpass_' . COOKIEHASH . '=' . $md_for_agents_hasher->HashPassword( 'endpoint-test-password' );

		// Exercise both a cold cache and an existing protected Markdown cache.
		foreach ( array( false, true ) as $md_for_agents_warm_cache ) {
			delete_transient( 'md_for_agents_' . $md_for_agents_test_id );
			if ( $md_for_agents_warm_cache ) {
				set_transient( 'md_for_agents_' . $md_for_agents_test_id, $md_for_agents_expected, HOUR_IN_SECONDS );
			}
			foreach ( array( '', 'wp-postpass_' . COOKIEHASH . '=invalid', $md_for_agents_cookie, '' ) as $md_for_agents_request_cookie ) {
				$md_for_agents_response = wp_remote_get(
					$md_for_agents_test_url,
					array( 'headers' => array( 'Cookie' => $md_for_agents_request_cookie ) )
				);
				if ( is_wp_error( $md_for_agents_response ) ) {
					throw new RuntimeException( $md_for_agents_response->get_error_message() );
				}
				$md_for_agents_allowed = $md_for_agents_cookie === $md_for_agents_request_cookie;
				if ( ( $md_for_agents_allowed ? 200 : 403 ) !== wp_remote_retrieve_response_code( $md_for_agents_response )
					|| ( $md_for_agents_allowed ? $md_for_agents_expected : '# 403 - Password required' ) !== wp_remote_retrieve_body( $md_for_agents_response )
					|| false === strpos( wp_remote_retrieve_header( $md_for_agents_response, 'cache-control' ), 'no-cache' )
					|| false === strpos( wp_remote_retrieve_header( $md_for_agents_response, 'cache-control' ), 'no-store' )
					|| false === strpos( wp_remote_retrieve_header( $md_for_agents_response, 'cache-control' ), 'private' ) ) {
					throw new RuntimeException(
						sprintf(
							'Password protection or cache isolation failed (authorized=%s, warm=%s, status=%d, cache-control=%s).',
							$md_for_agents_allowed ? 'yes' : 'no',
							$md_for_agents_warm_cache ? 'yes' : 'no',
							wp_remote_retrieve_response_code( $md_for_agents_response ),
							wp_remote_retrieve_header( $md_for_agents_response, 'cache-control' )
						)
					);
				}
			}
		}
	}
	WP_CLI::success( 'Markdown fidelity and cold/warm password protection passed for posts and pages.' );
} catch ( Throwable $md_for_agents_test_error ) {
	WP_CLI::warning( $md_for_agents_test_error->getMessage() );
	$md_for_agents_test_failed = true;
} finally {
	foreach ( $md_for_agents_test_ids as $md_for_agents_test_id ) {
		delete_transient( 'md_for_agents_' . $md_for_agents_test_id );
		wp_delete_post( $md_for_agents_test_id, true );
	}
}

if ( ! empty( $md_for_agents_test_failed ) ) {
	WP_CLI::halt( 1 );
}
