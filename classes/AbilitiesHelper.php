<?php
/**
 * Abilities helper
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Projects
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Projects;

use WP_Post;

/**
 * Abilities helper class
 *
 * Shared by the abilities for projects and project templates.
 */
final class AbilitiesHelper {
	/**
	 * Get the JSON schema of the HAL links.
	 *
	 * @param string $description Description.
	 * @return array<string, mixed>
	 */
	public static function get_links_schema( string $description ): array {
		$link_schema = [
			'type'       => 'object',
			'properties' => [
				'href'  => [ 'type' => 'string' ],
				'title' => [ 'type' => 'string' ],
				'type'  => [
					'type'        => 'string',
					'description' => \__( 'Media type of the link target, for example "text/html".', 'orbis-projects' ),
				],
			],
		];

		return [
			'type'        => 'object',
			'description' => $description,
			'properties'  => [
				'self' => $link_schema,
				'edit' => $link_schema,
			],
		];
	}

	/**
	 * Get the JSON schema of the customer.
	 *
	 * @param string $description Description.
	 * @return array<string, mixed>
	 */
	public static function get_customer_schema( string $description ): array {
		return [
			'type'        => [ 'object', 'null' ],
			'description' => $description,
			'properties'  => [
				'id'      => [ 'type' => 'integer' ],
				'post_id' => [ 'type' => [ 'integer', 'null' ] ],
				'name'    => [ 'type' => 'string' ],
				'url'     => [ 'type' => [ 'string', 'null' ] ],
			],
		];
	}

	/**
	 * Get the HAL links of a post.
	 *
	 * @param int    $post_id    Post ID.
	 * @param string $self_title Title of the link to the Orbis page.
	 * @param string $edit_title Title of the link to the WordPress admin page.
	 * @return array<string, array{href: string, title: string, type: string}>
	 */
	public static function get_links( int $post_id, string $self_title, string $edit_title ): array {
		$links = [
			'self' => [
				'href'  => (string) \get_permalink( $post_id ),
				'title' => $self_title,
				'type'  => 'text/html',
			],
		];

		$edit_link = \get_edit_post_link( $post_id, 'raw' );

		if ( \is_string( $edit_link ) ) {
			$links['edit'] = [
				'href'  => $edit_link,
				'title' => $edit_title,
				'type'  => 'text/html',
			];
		}

		return $links;
	}

	/**
	 * Get the customer for ability output.
	 *
	 * @param int      $id      Orbis contact ID.
	 * @param int|null $post_id Post ID of the organization or person.
	 * @param string   $name    Name.
	 * @return array{id: int, post_id: int|null, name: string, url: string|null}
	 */
	public static function format_customer( int $id, ?int $post_id, string $name ): array {
		return [
			'id'      => $id,
			'post_id' => $post_id,
			'name'    => $name,
			'url'     => null === $post_id ? null : (string) \get_permalink( $post_id ),
		];
	}

	/**
	 * Get the post ID of a project or project template by URL.
	 *
	 * When WordPress cannot resolve the URL, for example because the
	 * URL uses another host, the last segment of the path is used as slug.
	 *
	 * @param string $url       URL.
	 * @param string $post_type Post type.
	 * @return int
	 */
	public static function get_post_id_by_url( string $url, string $post_type ): int {
		// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.url_to_postid_url_to_postid -- Not a VIP site.
		$post_id = \url_to_postid( $url );

		if ( $post_id > 0 && \get_post_type( $post_id ) === $post_type ) {
			return $post_id;
		}

		$path = \wp_parse_url( $url, PHP_URL_PATH );

		if ( ! \is_string( $path ) ) {
			return 0;
		}

		$segments = \array_filter( \explode( '/', $path ), fn ( string $segment ) => '' !== $segment );

		$slug = \end( $segments );

		if ( false === $slug ) {
			return 0;
		}

		$post = \get_page_by_path( \sanitize_title( \urldecode( $slug ) ), OBJECT, $post_type );

		return $post instanceof WP_Post ? $post->ID : 0;
	}

	/**
	 * Check if the Orbis Contacts table is available for the customers.
	 *
	 * @return bool
	 */
	public static function has_contacts(): bool {
		return \class_exists( \Pronamic\Orbis\Contacts\ContactsTable::class );
	}

	/**
	 * Get a post meta value, null when empty.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     Meta key.
	 * @return string|null
	 */
	public static function get_meta( int $post_id, string $key ): ?string {
		$value = \get_post_meta( $post_id, $key, true );

		return \is_scalar( $value ) && '' !== (string) $value ? (string) $value : null;
	}
}
