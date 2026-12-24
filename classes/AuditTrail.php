<?php
/**
 * Audit trail
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Projects
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Projects;

use WP_Comment;
use WP_Error;

/**
 * Audit trail class
 *
 * Logs changes made through abilities as a comment on the changed post. The
 * comment meta uses the same keys as the AI attribution of the Orbis MCP
 * server, which shows the AI provider and model below the comment.
 *
 * @link https://github.com/pronamic/orbis-mcp-server
 */
final class AuditTrail {
	/**
	 * Get the JSON schema of the inputs that every ability that makes changes has.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_input_properties(): array {
		return [
			'comment' => [
				'type'        => 'string',
				'description' => \__( 'Optional explanation of the change, for example the reason. It is added to the comment that logs the change.', 'orbis-projects' ),
			],
			'ai'      => [
				'type'                 => 'object',
				'description'          => \__( 'The AI provider and model that made this change. AI assistants must always provide this, with the exact provider and model they run on, so that it is clear which changes were made by which AI model.', 'orbis-projects' ),
				'required'             => [ 'provider_id', 'model_id' ],
				'properties'           => [
					'provider_id'   => [
						'type'        => 'string',
						'description' => \__( 'ID of the AI provider, for example "anthropic", "openai" or "google".', 'orbis-projects' ),
						'minLength'   => 1,
					],
					'provider_name' => [
						'type'        => 'string',
						'description' => \__( 'Name of the AI provider, for example "Anthropic", "OpenAI" or "Google".', 'orbis-projects' ),
					],
					'model_id'      => [
						'type'        => 'string',
						'description' => \__( 'ID of the AI model, for example "claude-opus-4-1", "gpt-5" or "gemini-2.5-pro".', 'orbis-projects' ),
						'minLength'   => 1,
					],
					'model_name'    => [
						'type'        => 'string',
						'description' => \__( 'Name of the AI model, for example "Claude Opus 4.1", "GPT-5" or "Gemini 2.5 Pro".', 'orbis-projects' ),
					],
				],
				'additionalProperties' => false,
			],
		];
	}

	/**
	 * Get the JSON schema of the log comment in ability output.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_output_schema(): array {
		return [
			'type'        => [ 'object', 'null' ],
			'description' => \__( 'The comment that logs the change, null if nothing changed.', 'orbis-projects' ),
			'properties'  => [
				'id'      => [ 'type' => 'integer' ],
				'date'    => [ 'type' => 'string' ],
				'author'  => [ 'type' => 'string' ],
				'content' => [ 'type' => 'string' ],
			],
		];
	}

	/**
	 * Get the comment meta, with the ability name and the AI provider and model from the `ai` input.
	 *
	 * @param string       $ability_name Ability name.
	 * @param array<mixed> $input        Input.
	 * @return array<string, string>|WP_Error
	 */
	public static function get_meta( string $ability_name, array $input ): array|WP_Error {
		$meta = [
			'_orbis_ability_name' => $ability_name,
		];

		$ai = \is_array( $input['ai'] ?? null ) ? $input['ai'] : [];

		$keys = [
			'provider_id'   => '_orbis_ai_provider_id',
			'provider_name' => '_orbis_ai_provider_name',
			'model_id'      => '_orbis_ai_model_id',
			'model_name'    => '_orbis_ai_model_name',
		];

		foreach ( $keys as $key => $meta_key ) {
			$value = \is_string( $ai[ $key ] ?? null ) ? \sanitize_text_field( $ai[ $key ] ) : '';

			if ( '' !== $value ) {
				$meta[ $meta_key ] = $value;
			}
		}

		if ( ! \array_key_exists( '_orbis_ai_provider_id', $meta ) || ! \array_key_exists( '_orbis_ai_model_id', $meta ) ) {
			return new WP_Error(
				'orbis_projects_missing_ai',
				\__( 'The AI provider and model are required: pass the provider_id and model_id of the exact AI provider and model you run on in the ai input.', 'orbis-projects' ),
				[ 'status' => 400 ]
			);
		}

		return $meta;
	}

	/**
	 * Get the log line of a changed field.
	 *
	 * @param string $label     Label of the field.
	 * @param string $old_value Old value.
	 * @param string $new_value New value.
	 * @return string
	 */
	public static function get_change_line( string $label, string $old_value, string $new_value ): string {
		return \sprintf(
			/* translators: 1: field label, 2: old value, 3: new value */
			\__( '%1$s: %2$s → %3$s', 'orbis-projects' ),
			$label,
			'' === $old_value ? '—' : $old_value,
			'' === $new_value ? '—' : $new_value
		);
	}

	/**
	 * Get the log line of a changed field without the old and new value.
	 *
	 * For values that not every reader of the comments may see, or that are too long.
	 *
	 * @param string $label Label of the field.
	 * @return string
	 */
	public static function get_changed_line( string $label ): string {
		return \sprintf(
			/* translators: %s: field label */
			\__( '%s: changed', 'orbis-projects' ),
			$label
		);
	}

	/**
	 * Get the log line of a field of a new post.
	 *
	 * @param string $label Label of the field.
	 * @param string $value Value.
	 * @return string
	 */
	public static function get_value_line( string $label, string $value ): string {
		return \sprintf(
			/* translators: 1: field label, 2: value */
			\__( '%1$s: %2$s', 'orbis-projects' ),
			$label,
			$value
		);
	}

	/**
	 * Get the log line of a field of a new post without the value.
	 *
	 * For values that not every reader of the comments may see.
	 *
	 * @param string $label Label of the field.
	 * @return string
	 */
	public static function get_filled_in_line( string $label ): string {
		return \sprintf(
			/* translators: %s: field label */
			\__( '%s: filled in', 'orbis-projects' ),
			$label
		);
	}

	/**
	 * Add a comment that logs a change.
	 *
	 * Uses `wp_insert_comment()`, because `wp_new_comment()` rejects
	 * identical comments as duplicates. Log comments are added even when
	 * comments are closed.
	 *
	 * @param int                   $post_id Post ID.
	 * @param string                $text    Text that describes the change.
	 * @param string[]              $lines   Lines with the changed fields.
	 * @param array<mixed>          $input   Ability input, with the optional explanation in `comment`.
	 * @param array<string, string> $meta    Comment meta.
	 * @return array{id: int, date: string, author: string, content: string}|WP_Error
	 */
	public static function add( int $post_id, string $text, array $lines, array $input, array $meta ): array|WP_Error {
		$explanation = \is_string( $input['comment'] ?? null ) ? \trim( \sanitize_textarea_field( $input['comment'] ) ) : '';

		$content = \implode( "\n\n", \array_filter( [ $text, \implode( "\n", $lines ), $explanation ], static fn( string $part ): bool => '' !== $part ) );

		$user = \wp_get_current_user();

		$comment_id = \wp_insert_comment(
			\wp_slash(
				[
					'comment_post_ID'      => $post_id,
					'comment_content'      => \wp_kses_post( $content ),
					'comment_type'         => 'comment',
					'comment_approved'     => 1,
					'user_id'              => $user->ID,
					'comment_author'       => $user->display_name,
					'comment_author_email' => $user->user_email,
					'comment_author_url'   => $user->user_url,
					'comment_meta'         => $meta,
				]
			)
		);

		$comment = false === $comment_id ? null : \get_comment( $comment_id );

		if ( ! $comment instanceof WP_Comment ) {
			return new WP_Error(
				'orbis_projects_log_failed',
				/* translators: %d: post ID */
				\sprintf( \__( 'The change of post %d was saved, but the comment that logs the change could not be added. Do not repeat the change.', 'orbis-projects' ), $post_id ),
				[ 'status' => 500 ]
			);
		}

		return [
			'id'      => (int) $comment->comment_ID,
			'date'    => $comment->comment_date,
			'author'  => $comment->comment_author,
			'content' => $comment->comment_content,
		];
	}
}
