<?php
/**
 * Project revisions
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
 * Project revisions class
 *
 * Keeps the details of projects and project templates in the revisions.
 */
final class ProjectRevisions {
	/**
	 * Whether the revision that is being restored has no project details.
	 *
	 * @var bool
	 */
	private bool $is_restoring_without_details = false;

	/**
	 * Construct.
	 *
	 * @param AdminProjectPostType $project_post_type Project post type.
	 */
	public function __construct(
		/**
		 * Project post type.
		 */
		private readonly AdminProjectPostType $project_post_type
	) {
	}

	/**
	 * Setup.
	 *
	 * @return void
	 */
	public function setup(): void {
		// After the post types, only post types with revisions support can have revisioned meta.
		\add_action( 'init', $this->register_post_meta( ... ), 11 );

		\add_filter( '_wp_post_revision_fields', $this->revision_fields( ... ), 10, 2 );

		\add_filter( 'wp_post_revision_meta_keys', $this->revision_meta_keys( ... ) );

		// WordPress restores the meta on priority 10.
		\add_action( 'wp_restore_post_revision', $this->before_restore_meta( ... ), 5, 2 );
		\add_action( 'wp_restore_post_revision', $this->after_restore_meta( ... ), 20 );
	}

	/**
	 * Get the fields that are kept in the revisions.
	 *
	 * The next creation date of project templates is left out: the scheduler
	 * moves it forward, restoring an old date would create projects again. The
	 * invoice administration is left out for the same reason, see `ProjectFields`.
	 *
	 * @param string $post_type Post type.
	 * @return array<string, array{type: string, label: string}> Fields by meta key.
	 */
	private function get_fields( string $post_type ): array {
		$fields = [];

		foreach ( ProjectFields::get_meta_fields( $post_type ) as $key => $field ) {
			if ( 'creation_date' === $key ) {
				continue;
			}

			$fields[ $field['meta_key'] ] = [
				'type'  => $field['type'],
				'label' => $field['label'],
			];
		}

		return $fields;
	}

	/**
	 * Register post meta.
	 *
	 * @return void
	 */
	private function register_post_meta(): void {
		$types = [];

		foreach ( [ 'orbis_project', 'orbis_project_tmpl' ] as $post_type ) {
			foreach ( $this->get_fields( $post_type ) as $meta_key => $field ) {
				\register_post_meta(
					$post_type,
					$meta_key,
					[
						'type'              => 'string',
						'single'            => true,
						'revisions_enabled' => true,
					]
				);

				$types[ $meta_key ] = $field['type'];
			}
		}

		foreach ( $types as $meta_key => $type ) {
			\add_filter(
				'_wp_post_revision_field_' . $meta_key,
				static fn ( mixed $value ): string => ProjectFields::format_value( $type, \is_scalar( $value ) ? (string) $value : '' )
			);
		}
	}

	/**
	 * Revision fields.
	 *
	 * Adds the project details to the revisions screen. The values are read
	 * from the revisioned meta by the `WP_Post` magic getter.
	 *
	 * WordPress keeps the filtered fields in a static variable, so the fields
	 * are removed again for other post types.
	 *
	 * @param array<string, string> $fields Fields.
	 * @param mixed                 $post   Post array.
	 * @return array<string, string>
	 */
	private function revision_fields( array $fields, mixed $post ): array {
		$fields = \array_diff_key( $fields, $this->get_fields( 'orbis_project' ), $this->get_fields( 'orbis_project_tmpl' ) );

		$post_type = \is_array( $post ) ? ( $post['post_type'] ?? null ) : null;

		if ( 'orbis_project' !== $post_type && 'orbis_project_tmpl' !== $post_type ) {
			return $fields;
		}

		return $fields + \array_map( static fn ( array $field ): string => $field['label'], $this->get_fields( $post_type ) );
	}

	/**
	 * Revision meta keys.
	 *
	 * @param string[] $keys Meta keys.
	 * @return string[]
	 */
	private function revision_meta_keys( array $keys ): array {
		if ( ! $this->is_restoring_without_details ) {
			return $keys;
		}

		return \array_values( \array_diff( $keys, \array_keys( $this->get_fields( 'orbis_project' ) + $this->get_fields( 'orbis_project_tmpl' ) ) ) );
	}

	/**
	 * Before the meta of a revision is restored.
	 *
	 * WordPress deletes the revisioned meta before it copies the meta of the
	 * revision. Revisions from before the project details were kept in the
	 * revisions have no meta, restoring them would delete the project details.
	 *
	 * @param int $post_id     Post ID.
	 * @param int $revision_id Revision ID.
	 * @return void
	 */
	private function before_restore_meta( $post_id, $revision_id ): void {
		$post_type = \get_post_type( $post_id );

		if ( 'orbis_project' !== $post_type && 'orbis_project_tmpl' !== $post_type ) {
			return;
		}

		$this->is_restoring_without_details = true;

		foreach ( \array_keys( $this->get_fields( $post_type ) ) as $meta_key ) {
			if ( \metadata_exists( 'post', $revision_id, $meta_key ) ) {
				$this->is_restoring_without_details = false;

				return;
			}
		}
	}

	/**
	 * After the meta of a revision is restored.
	 *
	 * WordPress restores the meta after the post is saved, so the projects
	 * table and the latest revision still have the values from before.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	private function after_restore_meta( $post_id ): void {
		$this->is_restoring_without_details = false;

		$post = \get_post( $post_id );

		if ( ! $post instanceof WP_Post || ! \in_array( $post->post_type, [ 'orbis_project', 'orbis_project_tmpl' ], true ) ) {
			return;
		}

		// Only syncs published projects, project templates are not in the projects table.
		$this->project_post_type->save_project_sync( $post->ID, $post );

		\wp_save_post_revision( $post->ID );
	}
}
