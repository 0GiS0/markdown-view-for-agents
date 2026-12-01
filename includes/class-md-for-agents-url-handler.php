<?php
/**
 * Handles requests with ?format=markdown and serves the post as plain Markdown.
 *
 * @package MD_For_Agents
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles markdown-format front-end requests.
 */
class MD_For_Agents_URL_Handler {

	/**
	 * Markdown converter instance.
	 *
	 * @var MD_For_Agents_Markdown_Converter
	 */
	private $converter;

	/**
	 * Register the markdown request handler.
	 *
	 * @param MD_For_Agents_Markdown_Converter $converter Markdown converter instance.
	 */
	public function __construct( MD_For_Agents_Markdown_Converter $converter ) {
		$this->converter = $converter;
		add_action( 'template_redirect', array( $this, 'handle_markdown_request' ) );
	}

	/**
	 * Intercept the request if ?format=markdown is present and serve markdown.
	 */
	public function handle_markdown_request() {
		if ( ! isset( $_GET['format'] ) || 'markdown' !== $_GET['format'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}

		if ( ! is_singular( array( 'post', 'page' ) ) ) {
			return;
		}

		$post = get_queried_object();

		if ( ! $post || ! ( $post instanceof WP_Post ) ) {
			status_header( 404 );
			echo '# 404 — Post not found';
			exit;
		}

		// Explicit directives also protect shared caches on WordPress before 6.8.
		if ( ! empty( $post->post_password ) ) {
			nocache_headers();
			header( 'Cache-Control: no-cache, must-revalidate, max-age=0, no-store, private' );
		}

		if ( post_password_required( $post ) ) {
			status_header( 403 );
			header( 'Content-Type: text/markdown; charset=utf-8' );
			header( 'X-Robots-Tag: noindex' );
			echo '# 403 - Password required';
			exit;
		}

		$markdown = $this->converter->convert_post( $post );

		// Serve as plain text markdown.
		status_header( 200 );
		header( 'Content-Type: text/markdown; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );

		// This is a text/markdown response, not an HTML document.
		echo $markdown; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML escaping would corrupt the Markdown response.
		exit;
	}
}
