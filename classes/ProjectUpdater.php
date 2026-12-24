<?php
/**
 * Project updater
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Projects
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Projects;

use WP_Error;
use WP_Post;

/**
 * Project updater class
 *
 * Creates and updates projects and project templates from ability input. Every change is
 * logged as a comment and as a revision with the AI provider and model.
 */
final class ProjectUpdater {
	/**
	 * Construct.
	 *
	 * @param ProjectScheduler $project_scheduler Project scheduler.
	 */
	public function __construct(
		/**
		 * Project scheduler.
		 */
		private readonly ProjectScheduler $project_scheduler
	) {
	}

	/**
	 * Get the JSON schema of the input properties of an update ability, without the identifiers.
	 *
	 * @param string $post_type Post type.
	 * @return array<string, mixed>
	 */
	public static function get_input_properties( string $post_type ): array {
		return ProjectFields::get_input_properties( $post_type ) + [
			'expected_modified' => [
				'type'        => 'string',
				'description' => \__( 'The modified date from the get ability. The update is refused when there was a change in the meantime.', 'orbis-projects' ),
			],
		] + AuditTrail::get_input_properties();
	}

	/**
	 * Get the JSON schema of the input properties of a create ability.
	 *
	 * @param string $post_type Post type.
	 * @return array<string, mixed>
	 */
	public static function get_create_input_properties( string $post_type ): array {
		$properties = ProjectFields::get_input_properties( $post_type );

		if ( 'orbis_project_tmpl' === $post_type ) {
			$properties['content']['description'] = \__( 'Description of the created projects. It can contain HTML or block editor markup and the same merge tags as the name.', 'orbis-projects' );

			return $properties + AuditTrail::get_input_properties();
		}

		$properties['content']['description'] = \__( 'Description of the project. It can contain HTML or block editor markup.', 'orbis-projects' );
		$properties['status']['description']  = \__( 'Status of the project, only pass "finished" for a project that is already completed.', 'orbis-projects' );
		$properties['status']['default']      = 'open';

		return $properties + AuditTrail::get_input_properties();
	}

	/**
	 * Create a project or project template.
	 *
	 * @param string       $post_type    Post type, `orbis_project` or `orbis_project_tmpl`.
	 * @param string       $ability_name Ability name.
	 * @param array<mixed> $input        Ability input.
	 * @return array{post_id: int, comment: array{id: int, date: string, author: string, content: string}}|WP_Error
	 */
	public function create( string $post_type, string $ability_name, array $input ): array|WP_Error {
		$attribution = AuditTrail::get_meta( $ability_name, $input );

		if ( $attribution instanceof WP_Error ) {
			return $attribution;
		}

		if ( ! \current_user_can( 'publish_posts' ) ) {
			return new WP_Error( 'orbis_projects_cannot_create', \__( 'You are not allowed to create projects or project templates.', 'orbis-projects' ), [ 'status' => 403 ] );
		}

		$price_error = $this->validate_price_permission( $input );

		if ( null !== $price_error ) {
			return $price_error;
		}

		// The name is required, a missing name gives the same error as an empty name.
		$values = ProjectFields::get_input_values( $post_type, $input + [ 'name' => '' ] );

		if ( $values instanceof WP_Error ) {
			return $values;
		}

		$fields = ProjectFields::get_meta_fields( $post_type );

		$all_values = $values + \array_fill_keys( \array_keys( $fields ), '' );

		$error = 'orbis_project_tmpl' === $post_type
			? $this->validate_schedule( $values, $all_values )
			: $this->validate_period( $values, $all_values );

		if ( null !== $error ) {
			return $error;
		}

		$meta  = [];
		$lines = [];

		foreach ( $fields as $key => $field ) {
			$value = $all_values[ $key ];

			if ( '' === $value ) {
				continue;
			}

			$meta[ $field['meta_key'] ] = $value;

			// The comments are visible for users who may not see project prices.
			$lines[] = 'amount' === $field['type']
				? AuditTrail::get_filled_in_line( $field['label'] )
				: AuditTrail::get_value_line( $field['label'], ProjectFields::format_value( $field['type'], $value ) );
		}

		// The meta is saved before the `save_post` action, which adds the project to the projects table.
		$post_id = \wp_insert_post(
			\wp_slash(
				[
					'post_type'    => $post_type,
					'post_status'  => 'publish',
					'post_title'   => $values['name'],
					'post_content' => $values['content'] ?? '',
					'meta_input'   => $meta,
				]
			),
			true
		);

		if ( $post_id instanceof WP_Error ) {
			return $post_id;
		}

		$this->save_first_revision( $post_id, $attribution );

		$text = 'orbis_project_tmpl' === $post_type
			? \__( 'Project template created.', 'orbis-projects' )
			: \__( 'Project created.', 'orbis-projects' );

		$comment = AuditTrail::add( $post_id, $text, $lines, $input, $attribution );

		if ( '1' === ( $values['status'] ?? '' ) ) {
			\do_action( 'orbis_project_finished_update', $post_id, true );
		}

		if ( $comment instanceof WP_Error ) {
			return $comment;
		}

		return [
			'post_id' => $post_id,
			'comment' => $comment,
		];
	}

	/**
	 * Create the next project of a project template and move the schedule of the template forward.
	 *
	 * @param WP_Post      $template     Project template.
	 * @param string       $ability_name Ability name.
	 * @param array<mixed> $input        Ability input, with the expected creation date of the template in `creation_date`.
	 * @return array{post_id: int, comment: array{id: int, date: string, author: string, content: string}}|WP_Error
	 */
	public function create_from_template( WP_Post $template, string $ability_name, array $input ): array|WP_Error {
		$attribution = AuditTrail::get_meta( $ability_name, $input );

		if ( $attribution instanceof WP_Error ) {
			return $attribution;
		}

		// The schedule of the template changes as well, the same capability is required in the WordPress admin.
		if ( ! \current_user_can( 'publish_posts' ) || ! \current_user_can( 'edit_post', $template->ID ) ) {
			return new WP_Error( 'orbis_projects_cannot_create', \__( 'You are not allowed to create projects or project templates.', 'orbis-projects' ), [ 'status' => 403 ] );
		}

		if ( null !== AbilitiesHelper::get_meta( $template->ID, '_orbis_archived_at' ) ) {
			return new WP_Error( 'orbis_projects_template_archived', \__( 'This project template is archived.', 'orbis-projects' ), [ 'status' => 400 ] );
		}

		$creation_date = AbilitiesHelper::get_meta( $template->ID, '_orbis_project_template_creation_date' );

		if ( null === $creation_date ) {
			return new WP_Error( 'orbis_projects_template_no_creation_date', \__( 'This project template has no creation date set.', 'orbis-projects' ), [ 'status' => 400 ] );
		}

		if ( null === AbilitiesHelper::get_meta( $template->ID, '_orbis_project_template_creation_date_modifier' ) ) {
			return new WP_Error( 'orbis_projects_template_no_recurrence', \__( 'This project template has no recurrence set.', 'orbis-projects' ), [ 'status' => 400 ] );
		}

		$expected_date = $input['creation_date'] ?? null;

		// Prevents that a repeated call creates the project of the next period as well.
		if ( $expected_date !== $creation_date ) {
			return new WP_Error(
				'orbis_projects_template_creation_date_mismatch',
				\sprintf(
					/* translators: 1: expected creation date, 2: current creation date */
					\__( 'The next creation date of the project template is not %1$s but %2$s, the project may already have been created. Get the template again and check with the user before creating another project.', 'orbis-projects' ),
					\is_string( $expected_date ) ? $expected_date : '—',
					$creation_date
				),
				[ 'status' => 409 ]
			);
		}

		$post_id = $this->project_scheduler->create_project_from_template( $template->ID, $creation_date );

		if ( null === $post_id ) {
			return new WP_Error( 'orbis_projects_template_not_created', \__( 'No project was created from this template.', 'orbis-projects' ), [ 'status' => 500 ] );
		}

		$this->save_first_revision( $post_id, $attribution );

		$comment = AuditTrail::add(
			$post_id,
			/* translators: %s: name of or link to the project or template */
			\sprintf( \__( 'Project created from template: %s.', 'orbis-projects' ), $template->post_title ),
			[],
			$input,
			$attribution
		);

		$template_comment = AuditTrail::add(
			$template->ID,
			/* translators: %s: name of or link to the project or template */
			\sprintf( \__( 'Project created from template: %s.', 'orbis-projects' ), \get_post_field( 'post_title', $post_id, 'raw' ) ),
			[
				AuditTrail::get_change_line(
					\__( 'Next Creation Date', 'orbis-projects' ),
					$creation_date,
					AbilitiesHelper::get_meta( $template->ID, '_orbis_project_template_creation_date' ) ?? ''
				),
			],
			$input,
			$attribution
		);

		if ( $comment instanceof WP_Error ) {
			return $comment;
		}

		if ( $template_comment instanceof WP_Error ) {
			return $template_comment;
		}

		return [
			'post_id' => $post_id,
			'comment' => $comment,
		];
	}

	/**
	 * Save the first revision of a new project, WordPress does not save a revision of new posts.
	 *
	 * @param int                   $post_id     Post ID.
	 * @param array<string, string> $attribution Attribution meta.
	 * @return void
	 */
	private function save_first_revision( int $post_id, array $attribution ): void {
		$revision_id = \wp_save_post_revision( $post_id );

		if ( \is_int( $revision_id ) && $revision_id > 0 ) {
			$this->save_revision_attribution( $revision_id, $attribution );
		}
	}

	/**
	 * Validate that the current user may change the prices in the input.
	 *
	 * @param array<mixed> $input Ability input.
	 * @return WP_Error|null
	 */
	private function validate_price_permission( array $input ): ?WP_Error {
		if ( ! \array_key_exists( 'price', $input ) && ! \array_key_exists( 'hourly_rate', $input ) ) {
			return null;
		}

		if ( \current_user_can( 'read_orbis_project_price' ) ) {
			return null;
		}

		return new WP_Error( 'orbis_projects_cannot_edit_price', \__( 'You are not allowed to change project prices.', 'orbis-projects' ), [ 'status' => 403 ] );
	}

	/**
	 * Save the attribution on a revision.
	 *
	 * The attribution is not saved on the post itself, because the meta of
	 * project templates is copied to the projects created from it. Uses
	 * `update_metadata()`, `update_post_meta()` would store the meta of a
	 * revision on its parent post.
	 *
	 * @param int                   $revision_id Revision ID.
	 * @param array<string, string> $attribution Attribution meta.
	 * @return void
	 */
	private function save_revision_attribution( int $revision_id, array $attribution ): void {
		foreach ( $attribution as $meta_key => $meta_value ) {
			\update_metadata( 'post', $revision_id, $meta_key, \wp_slash( $meta_value ) );
		}
	}

	/**
	 * Update a project or project template.
	 *
	 * @param WP_Post      $post         Post.
	 * @param string       $ability_name Ability name.
	 * @param array<mixed> $input        Ability input.
	 * @return array{id: int, date: string, author: string, content: string}|WP_Error|null The comment that logs the change, null if nothing changed.
	 */
	public function update( WP_Post $post, string $ability_name, array $input ): array|WP_Error|null {
		$attribution = AuditTrail::get_meta( $ability_name, $input );

		if ( $attribution instanceof WP_Error ) {
			return $attribution;
		}

		if ( ! \current_user_can( 'edit_post', $post->ID ) ) {
			return new WP_Error( 'orbis_projects_cannot_edit', \__( 'You are not allowed to edit this project or project template.', 'orbis-projects' ), [ 'status' => 403 ] );
		}

		$price_error = $this->validate_price_permission( $input );

		if ( null !== $price_error ) {
			return $price_error;
		}

		$expected_modified = $input['expected_modified'] ?? null;

		if ( \is_string( $expected_modified ) && $expected_modified !== $post->post_modified ) {
			return new WP_Error(
				'orbis_projects_modified',
				\sprintf(
					/* translators: 1: expected modification date, 2: current modification date */
					\__( 'There was a change after %1$s (last change: %2$s). Get the current version again and apply the change to that version.', 'orbis-projects' ),
					$expected_modified,
					$post->post_modified
				),
				[ 'status' => 409 ]
			);
		}

		$values = ProjectFields::get_input_values( $post->post_type, $input );

		if ( $values instanceof WP_Error ) {
			return $values;
		}

		if ( [] === $values ) {
			return new WP_Error( 'orbis_projects_nothing_to_update', \__( 'No fields to update, pass at least one field.', 'orbis-projects' ), [ 'status' => 400 ] );
		}

		$current = ProjectFields::get_current_values( $post );

		$values = \array_filter( $values, static fn ( string $value, string $key ): bool => $value !== $current[ $key ], \ARRAY_FILTER_USE_BOTH );

		if ( [] === $values ) {
			return null;
		}

		$error = 'orbis_project_tmpl' === $post->post_type
			? $this->validate_schedule( $values, \array_merge( $current, $values ) )
			: $this->validate_period( $values, \array_merge( $current, $values ) );

		if ( null !== $error ) {
			return $error;
		}

		return $this->save( $post, $values, $current, $input, $attribution );
	}

	/**
	 * Validate the period of a project.
	 *
	 * @param array<string, string> $changes Changed values.
	 * @param array<string, string> $values  All values after the change.
	 * @return WP_Error|null
	 */
	private function validate_period( array $changes, array $values ): ?WP_Error {
		if ( ! \array_key_exists( 'start_date', $changes ) && ! \array_key_exists( 'end_date', $changes ) ) {
			return null;
		}

		if ( '' !== $values['start_date'] && '' !== $values['end_date'] && $values['end_date'] < $values['start_date'] ) {
			return ProjectFields::get_invalid_error( 'end_date', \__( 'The end date can not be before the start date.', 'orbis-projects' ) );
		}

		return null;
	}

	/**
	 * Validate the schedule of a project template.
	 *
	 * @param array<string, string> $changes Changed values.
	 * @param array<string, string> $values  All values after the change.
	 * @return WP_Error|null
	 */
	private function validate_schedule( array $changes, array $values ): ?WP_Error {
		$today = (string) \wp_date( 'Y-m-d' );

		if ( '' !== ( $changes['creation_date'] ?? '' ) && $changes['creation_date'] < $today ) {
			return ProjectFields::get_invalid_error( 'creation_date', \__( 'The next creation date can not be in the past.', 'orbis-projects' ) );
		}

		$base_date = '' === $values['creation_date'] ? $today : $values['creation_date'];

		foreach ( [ 'recurrence', 'start_date_modifier', 'end_date_modifier' ] as $key ) {
			$modifier = $changes[ $key ] ?? '';

			if ( '' !== $modifier && null === $this->project_scheduler->get_modified_date( $base_date, $modifier ) ) {
				/* translators: %s: date modifier */
				return ProjectFields::get_invalid_error( $key, \sprintf( \__( '"%s" is not a valid relative date, use for example "+1 month".', 'orbis-projects' ), $modifier ) );
			}
		}

		$recurrence = $changes['recurrence'] ?? '';

		if ( '' !== $recurrence ) {
			/*
			 * Check the date after next as well: an absolute date only moves the
			 * date forward once, after that a project would be created every day.
			 */
			$next_date       = (string) $this->project_scheduler->get_modified_date( $base_date, $recurrence );
			$date_after_next = (string) $this->project_scheduler->get_modified_date( $next_date, $recurrence );

			if ( $next_date <= $base_date || $date_after_next <= $next_date ) {
				return ProjectFields::get_invalid_error( 'recurrence', \__( 'The recurrence must move the creation date forward, use for example "+1 month".', 'orbis-projects' ) );
			}
		}

		$has_changed_offset = \array_key_exists( 'start_date_modifier', $changes ) || \array_key_exists( 'end_date_modifier', $changes );

		if ( $has_changed_offset && '' !== $values['start_date_modifier'] && '' !== $values['end_date_modifier'] ) {
			$start_date = $this->project_scheduler->get_modified_date( $base_date, $values['start_date_modifier'] );
			$end_date   = $this->project_scheduler->get_modified_date( $base_date, $values['end_date_modifier'] );

			if ( null !== $start_date && null !== $end_date && $end_date < $start_date ) {
				return ProjectFields::get_invalid_error( 'end_date_modifier', \__( 'The end date can not be before the start date.', 'orbis-projects' ) );
			}
		}

		return null;
	}

	/**
	 * Save the changed values.
	 *
	 * @param WP_Post               $post        Post.
	 * @param array<string, string> $values      Changed values.
	 * @param array<string, string> $current     Current values.
	 * @param array<mixed>          $input       Ability input.
	 * @param array<string, string> $attribution Attribution meta.
	 * @return array{id: int, date: string, author: string, content: string}|WP_Error
	 */
	private function save( WP_Post $post, array $values, array $current, array $input, array $attribution ): array|WP_Error {
		$fields = ProjectFields::get_meta_fields( $post->post_type );
		$labels = ProjectFields::get_post_field_labels();

		// Save the current state first, the latest revision may not have the current meta.
		\wp_save_post_revision( $post->ID );

		$postarr = [ 'ID' => $post->ID ];
		$lines   = [];

		foreach ( $values as $key => $value ) {
			if ( 'name' === $key ) {
				$postarr['post_title'] = $value;

				$lines[] = AuditTrail::get_change_line( $labels[ $key ], $current[ $key ], $value );

				continue;
			}

			if ( 'content' === $key ) {
				$postarr['post_content'] = $value;

				$lines[] = AuditTrail::get_changed_line( $labels[ $key ] );

				continue;
			}

			$field = $fields[ $key ];

			// Booleans are stored as empty string when false, like the meta box does.
			if ( '' === $value && ! \in_array( $field['type'], [ 'boolean', 'status' ], true ) ) {
				\delete_post_meta( $post->ID, $field['meta_key'] );
			} else {
				\update_post_meta( $post->ID, $field['meta_key'], \wp_slash( $value ) );
			}

			// The comments are visible for users who may not see project prices.
			$lines[] = 'amount' === $field['type']
				? AuditTrail::get_changed_line( $field['label'] )
				: AuditTrail::get_change_line( $field['label'], ProjectFields::format_value( $field['type'], $current[ $key ] ), ProjectFields::format_value( $field['type'], $value ) );
		}

		$revision_id = null;

		$capture_revision = static function ( $id ) use ( &$revision_id ): void {
			$revision_id = (int) $id;
		};

		\add_action( '_wp_put_post_revision', $capture_revision );

		/*
		 * Always update the post after saving the meta, also when only meta
		 * changed: this syncs the projects table, saves a revision with the
		 * new meta and updates the modified date.
		 */
		$result = \wp_update_post( \wp_slash( $postarr ), true );

		\remove_action( '_wp_put_post_revision', $capture_revision );

		if ( $result instanceof WP_Error ) {
			return $result;
		}

		if ( null !== $revision_id ) {
			$this->save_revision_attribution( $revision_id, $attribution );
		}

		$text = 'orbis_project_tmpl' === $post->post_type
			? \__( 'Project template updated.', 'orbis-projects' )
			: \__( 'Project updated.', 'orbis-projects' );

		$comment = AuditTrail::add( $post->ID, $text, $lines, $input, $attribution );

		if ( \array_key_exists( 'status', $values ) ) {
			\do_action( 'orbis_project_finished_update', $post->ID, '1' === $values['status'] );
		}

		return $comment;
	}
}
