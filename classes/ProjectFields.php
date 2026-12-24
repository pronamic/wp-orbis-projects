<?php
/**
 * Project fields
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Projects
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Projects;

use DateTimeImmutable;
use WP_Error;
use WP_Post;

/**
 * Project fields class
 *
 * Defines the fields of projects and project templates that can be changed
 * through abilities and that are kept in the revisions.
 */
final class ProjectFields {
	/**
	 * Get the fields that are stored as post meta.
	 *
	 * The invoice administration (invoiced, billed to and final invoice number)
	 * is left out on purpose, it can not be changed through abilities.
	 *
	 * @param string $post_type Post type, `orbis_project` or `orbis_project_tmpl`.
	 * @return array<string, array{meta_key: string, type: string, label: string}>
	 */
	public static function get_meta_fields( string $post_type ): array {
		// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Field definitions, not query arguments.
		$fields = [
			'customer_post_id'         => [
				'meta_key' => '_orbis_project_customer_id',
				'type'     => 'customer',
				'label'    => \__( 'Customer', 'orbis-projects' ),
			],
			'price'                    => [
				'meta_key' => '_orbis_price',
				'type'     => 'amount',
				'label'    => \__( 'Price', 'orbis-projects' ),
			],
			'hourly_rate'              => [
				'meta_key' => '_orbis_hourly_rate',
				'type'     => 'amount',
				'label'    => \__( 'Hourly Rate', 'orbis-projects' ),
			],
			'available_seconds'        => [
				'meta_key' => '_orbis_project_seconds_available',
				'type'     => 'seconds',
				'label'    => \__( 'Time', 'orbis-projects' ),
			],
			'invoicable'               => [
				'meta_key' => '_orbis_project_is_invoicable',
				'type'     => 'boolean',
				'label'    => \__( 'Invoicable', 'orbis-projects' ),
			],
			'billability'              => [
				'meta_key' => '_orbis_project_billability',
				'type'     => 'billability',
				'label'    => \__( 'Billability', 'orbis-projects' ),
			],
			'billing_method'           => [
				'meta_key' => '_orbis_project_billing_method',
				'type'     => 'billing_method',
				'label'    => \__( 'Billing method', 'orbis-projects' ),
			],
			'billing_schedule'         => [
				'meta_key' => '_orbis_project_billing_schedule',
				'type'     => 'billing_schedule',
				'label'    => \__( 'Billing schedule', 'orbis-projects' ),
			],
			'invoice_reference'        => [
				'meta_key' => '_orbis_invoice_reference',
				'type'     => 'text',
				'label'    => \__( 'Invoice reference', 'orbis-projects' ),
			],
			'invoice_line_description' => [
				'meta_key' => '_orbis_invoice_line_description',
				'type'     => 'text',
				'label'    => \__( 'Invoice Line Description', 'orbis-projects' ),
			],
		];

		if ( 'orbis_project' === $post_type ) {
			$fields['status'] = [
				'meta_key' => '_orbis_project_is_finished',
				'type'     => 'status',
				'label'    => \__( 'Status', 'orbis-projects' ),
			];

			$fields['start_date'] = [
				'meta_key' => '_orbis_project_start_date',
				'type'     => 'date',
				'label'    => \__( 'Start Date', 'orbis-projects' ),
			];

			$fields['end_date'] = [
				'meta_key' => '_orbis_project_end_date',
				'type'     => 'date',
				'label'    => \__( 'End Date', 'orbis-projects' ),
			];
		}

		if ( 'orbis_project_tmpl' === $post_type ) {
			$fields['creation_date'] = [
				'meta_key' => '_orbis_project_template_creation_date',
				'type'     => 'date',
				'label'    => \__( 'Next Creation Date', 'orbis-projects' ),
			];

			$fields['recurrence'] = [
				'meta_key' => '_orbis_project_template_creation_date_modifier',
				'type'     => 'modifier',
				'label'    => \__( 'Recurrence', 'orbis-projects' ),
			];

			$fields['start_date_modifier'] = [
				'meta_key' => '_orbis_project_template_start_date_modifier',
				'type'     => 'modifier',
				'label'    => \__( 'Start Date Offset', 'orbis-projects' ),
			];

			$fields['end_date_modifier'] = [
				'meta_key' => '_orbis_project_template_end_date_modifier',
				'type'     => 'modifier',
				'label'    => \__( 'End Date Offset', 'orbis-projects' ),
			];
		}
		// phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key

		return $fields;
	}

	/**
	 * Get the labels of the fields that are stored in the post itself.
	 *
	 * @return array<string, string>
	 */
	public static function get_post_field_labels(): array {
		return [
			'name'    => \__( 'Title', 'orbis-projects' ),
			'content' => \__( 'Description', 'orbis-projects' ),
		];
	}

	/**
	 * Get the billability options.
	 *
	 * @return array<string, string>
	 */
	private static function get_billability_options(): array {
		return [
			'billable'     => \_x( 'Billable', 'billability', 'orbis-projects' ),
			'non_billable' => \_x( 'Non-billable', 'billability', 'orbis-projects' ),
			'excluded'     => \_x( 'Excluded', 'billability', 'orbis-projects' ),
		];
	}

	/**
	 * Get the JSON schema of the fields in the input of the update abilities.
	 *
	 * @param string $post_type Post type.
	 * @return array<string, mixed>
	 */
	public static function get_input_properties( string $post_type ): array {
		$date_pattern = '^[0-9]{4}-[0-9]{2}-[0-9]{2}$';

		$properties = [
			'name'                     => [
				'type'        => 'string',
				'description' => \__( 'Name, at most 128 characters.', 'orbis-projects' ),
				'minLength'   => 1,
				'maxLength'   => 128,
			],
			'content'                  => [
				'type'        => 'string',
				'description' => \__( 'Full description, replaces the current description. It can contain HTML or block editor markup: get the current content first and keep the parts that the user did not ask to change.', 'orbis-projects' ),
			],
			'customer_post_id'         => [
				'type'        => [ 'integer', 'null' ],
				'description' => \__( 'Customer: the post ID of the organization or person, for example the post_id in the orbis-organizations/search output. Null removes the customer.', 'orbis-projects' ),
				'minimum'     => 1,
			],
			'price'                    => [
				'type'        => [ 'number', 'null' ],
				'description' => \__( 'Price in euros, rounded to 2 decimals. Null clears the price. Requires permission to see project prices.', 'orbis-projects' ),
			],
			'hourly_rate'              => [
				'type'        => [ 'number', 'null' ],
				'description' => \__( 'Hourly rate in euros, rounded to 2 decimals. Null clears the hourly rate. Requires permission to see project prices.', 'orbis-projects' ),
			],
			'available_seconds'        => [
				'type'        => 'integer',
				'description' => \__( 'Time budget in seconds, for example 5400 for 1 hour and 30 minutes.', 'orbis-projects' ),
				'minimum'     => 0,
				'maximum'     => 2147483647,
			],
			'invoicable'               => [
				'type' => 'boolean',
			],
			'billability'              => [
				'type'        => [ 'string', 'null' ],
				'description' => \__( 'Billability, null clears it.', 'orbis-projects' ),
				'enum'        => [ ...\array_keys( self::get_billability_options() ), null ],
			],
			'billing_method'           => [
				'type'        => [ 'string', 'null' ],
				'description' => \__( 'Billing method: with time_and_materials all registered time is billable at the hourly rate, with fixed_price the price is billed. Null clears it.', 'orbis-projects' ),
				'enum'        => [ ...\array_column( BillingMethod::cases(), 'value' ), null ],
			],
			'billing_schedule'         => [
				'type'        => [ 'string', 'null' ],
				'description' => \__( 'When the price of a fixed price project is billed. Null clears it.', 'orbis-projects' ),
				'enum'        => [ ...\array_column( BillingSchedule::cases(), 'value' ), null ],
			],
			'invoice_reference'        => [
				'type'        => 'string',
				'description' => \__( 'Reference for the invoice, plain text. An empty string clears it.', 'orbis-projects' ),
			],
			'invoice_line_description' => [
				'type'        => 'string',
				'description' => \__( 'Description for the invoice line, plain text. An empty string clears it.', 'orbis-projects' ),
			],
		];

		if ( 'orbis_project' === $post_type ) {
			$properties['status'] = [
				'type'        => 'string',
				'description' => \__( 'Finish the project or open it again.', 'orbis-projects' ),
				'enum'        => [ 'open', 'finished' ],
			];

			$properties['start_date'] = [
				'type'        => [ 'string', 'null' ],
				'description' => \__( 'Start date of the project period (YYYY-MM-DD). Null clears it.', 'orbis-projects' ),
				'pattern'     => $date_pattern,
			];

			$properties['end_date'] = [
				'type'        => [ 'string', 'null' ],
				'description' => \__( 'End date of the project period, inclusive (YYYY-MM-DD). Null clears it.', 'orbis-projects' ),
				'pattern'     => $date_pattern,
			];
		}

		if ( 'orbis_project_tmpl' === $post_type ) {
			$properties['name']['description'] = \__( 'Name, at most 128 characters. The name and content can contain merge tags that are replaced when a project is created: {start_date_month}, {start_date_year}, {start_date_quarter}, {start_date_week}, {end_date_month}, {end_date_year}, {end_date_quarter} and {end_date_week}.', 'orbis-projects' );

			$properties['creation_date'] = [
				'type'        => [ 'string', 'null' ],
				'description' => \__( 'Date on which the next project is created from this template (YYYY-MM-DD), not in the past. Null stops creating projects.', 'orbis-projects' ),
				'pattern'     => $date_pattern,
			];

			$properties['recurrence'] = [
				'type'        => 'string',
				'description' => \__( 'Interval between the created projects as relative PHP date format, for example "+1 month" or "+1 year". It must move the date forward. An empty string clears it, which stops creating projects.', 'orbis-projects' ),
			];

			$properties['start_date_modifier'] = [
				'type'        => 'string',
				'description' => \__( 'Start date of the created project relative to the creation date, for example "+0 days". An empty string clears it.', 'orbis-projects' ),
			];

			$properties['end_date_modifier'] = [
				'type'        => 'string',
				'description' => \__( 'End date of the created project relative to the creation date, for example "+1 month -1 day". An empty string clears it.', 'orbis-projects' ),
			];
		}

		return $properties;
	}

	/**
	 * Get the JSON schema of the billing details in the output of the get abilities.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_details_schema(): array {
		$nullable_string = [
			'type' => [ 'string', 'null' ],
		];

		return [
			'hourly_rate'              => [
				'type'        => [ 'string', 'null' ],
				'description' => \__( 'Hourly rate, null when it is not set or the current user may not see project prices. Not included in search results.', 'orbis-projects' ),
			],
			'billability'              => $nullable_string,
			'billing_schedule'         => $nullable_string,
			'invoice_reference'        => $nullable_string,
			'invoice_line_description' => $nullable_string,
		];
	}

	/**
	 * Get the billing details for the output of the get abilities.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string, string|null>
	 */
	public static function get_details( int $post_id ): array {
		return [
			'hourly_rate'              => \current_user_can( 'read_orbis_project_price' ) ? AbilitiesHelper::get_meta( $post_id, '_orbis_hourly_rate' ) : null,
			'billability'              => AbilitiesHelper::get_meta( $post_id, '_orbis_project_billability' ),
			'billing_schedule'         => AbilitiesHelper::get_meta( $post_id, '_orbis_project_billing_schedule' ),
			'invoice_reference'        => AbilitiesHelper::get_meta( $post_id, '_orbis_invoice_reference' ),
			'invoice_line_description' => AbilitiesHelper::get_meta( $post_id, '_orbis_invoice_line_description' ),
		];
	}

	/**
	 * Get the current values as strings, an empty string when not set.
	 *
	 * @param WP_Post $post Post.
	 * @return array<string, string>
	 */
	public static function get_current_values( WP_Post $post ): array {
		$values = [
			'name'    => $post->post_title,
			'content' => $post->post_content,
		];

		foreach ( self::get_meta_fields( $post->post_type ) as $key => $field ) {
			$value = AbilitiesHelper::get_meta( $post->ID, $field['meta_key'] ) ?? '';

			$values[ $key ] = match ( $field['type'] ) {
				'boolean', 'status' => BooleanHelper::from_mixed( $value ) ? '1' : '',
				'amount'            => \is_numeric( $value ) ? (string) (float) $value : $value,
				'seconds'           => (string) (int) $value,
				default             => $value,
			};
		}

		return $values;
	}

	/**
	 * Get the new values from ability input as strings, an empty string clears the field.
	 *
	 * @param string       $post_type Post type.
	 * @param array<mixed> $input     Input.
	 * @return array<string, string>|WP_Error
	 */
	public static function get_input_values( string $post_type, array $input ): array|WP_Error {
		$values = [];

		if ( \array_key_exists( 'name', $input ) ) {
			$name = \is_string( $input['name'] ) ? \trim( $input['name'] ) : '';

			if ( '' === $name || \mb_strlen( $name ) > 128 ) {
				return self::get_invalid_error( 'name', \__( 'The name is required and can have at most 128 characters.', 'orbis-projects' ) );
			}

			$values['name'] = $name;
		}

		if ( \array_key_exists( 'content', $input ) ) {
			$values['content'] = \is_string( $input['content'] ) ? $input['content'] : '';
		}

		foreach ( self::get_meta_fields( $post_type ) as $key => $field ) {
			if ( ! \array_key_exists( $key, $input ) ) {
				continue;
			}

			$value = self::parse_value( $key, $field['type'], $input[ $key ] );

			if ( $value instanceof WP_Error ) {
				return $value;
			}

			$values[ $key ] = $value;
		}

		return $values;
	}

	/**
	 * Parse an input value.
	 *
	 * @param string $key   Field key.
	 * @param string $type  Field type.
	 * @param mixed  $value Input value.
	 * @return string|WP_Error
	 */
	private static function parse_value( string $key, string $type, mixed $value ): string|WP_Error {
		if ( 'boolean' === $type ) {
			return BooleanHelper::from_mixed( $value ) ? '1' : '';
		}

		if ( 'status' === $type ) {
			return 'finished' === $value ? '1' : '';
		}

		if ( null === $value || '' === $value ) {
			return '';
		}

		$text = \is_scalar( $value ) ? \sanitize_text_field( (string) $value ) : '';

		switch ( $type ) {
			case 'customer':
				$contact_id = AbilitiesHelper::has_contacts() ? \Pronamic\Orbis\Contacts\ContactsTable::get_contact_id( (int) $text ) : null;

				if ( null === $contact_id ) {
					/* translators: %s: post ID */
					return self::get_invalid_error( $key, \sprintf( \__( 'No organization or person found with post ID %s.', 'orbis-projects' ), $text ) );
				}

				return (string) $contact_id;
			case 'amount':
				return (string) \round( (float) $text, 2 );
			case 'seconds':
				return (string) \max( 0, (int) $text );
			case 'date':
				$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $text );

				if ( false === $date || $date->format( 'Y-m-d' ) !== $text ) {
					/* translators: %s: date */
					return self::get_invalid_error( $key, \sprintf( \__( '%s is not a valid date, use the format YYYY-MM-DD.', 'orbis-projects' ), $text ) );
				}

				return $text;
			default:
				return $text;
		}
	}

	/**
	 * Get the error for an invalid field value.
	 *
	 * @param string $key     Field key.
	 * @param string $message Message.
	 * @return WP_Error
	 */
	public static function get_invalid_error( string $key, string $message ): WP_Error {
		return new WP_Error( 'orbis_projects_invalid_' . $key, $message, [ 'status' => 400 ] );
	}

	/**
	 * Format a value for display in log comments and revisions.
	 *
	 * @param string $type  Field type.
	 * @param string $value Value.
	 * @return string
	 */
	public static function format_value( string $type, string $value ): string {
		return match ( $type ) {
			'boolean'          => BooleanHelper::from_mixed( $value ) ? \__( 'Yes', 'orbis-projects' ) : \__( 'No', 'orbis-projects' ),
			'status'           => BooleanHelper::from_mixed( $value ) ? \__( 'Finished', 'orbis-projects' ) : \__( 'Open', 'orbis-projects' ),
			'amount'           => \is_numeric( $value ) ? \number_format_i18n( (float) $value, 2 ) : $value,
			'seconds'          => Duration::try_from_seconds( $value )?->format() ?? '',
			'billability'      => self::get_billability_options()[ $value ] ?? $value,
			'billing_method'   => BillingMethod::from_value( $value )?->label() ?? $value,
			'billing_schedule' => BillingSchedule::from_value( $value )?->label() ?? $value,
			'customer'         => self::get_customer_name( $value ),
			default            => $value,
		};
	}

	/**
	 * Get the name of a customer.
	 *
	 * @param string $contact_id Orbis contact ID.
	 * @return string
	 */
	private static function get_customer_name( string $contact_id ): string {
		if ( '' === $contact_id ) {
			return '';
		}

		$customer = self::get_customers( [ (int) $contact_id ] )[ (int) $contact_id ] ?? null;

		return null === $customer ? $contact_id : $customer['name'];
	}

	/**
	 * Get customers for ability output.
	 *
	 * @param int[] $contact_ids Orbis contact IDs.
	 * @return array<int, array{id: int, post_id: int|null, name: string, url: string|null}> Customers by contact ID.
	 */
	public static function get_customers( array $contact_ids ): array {
		global $wpdb;

		/**
		 * WordPress database abstraction object.
		 *
		 * @var \wpdb $wpdb
		 */

		$contact_ids = \array_filter( \array_unique( $contact_ids ) );

		if ( [] === $contact_ids || ! AbilitiesHelper::has_contacts() ) {
			return [];
		}

		$placeholders = \implode( ', ', \array_fill( 0, \count( $contact_ids ), '%d' ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Custom table, the placeholders match the number of IDs.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, post_id, name FROM %i WHERE id IN ( $placeholders );",
				\Pronamic\Orbis\Contacts\ContactsTable::get_table_name(),
				...\array_values( $contact_ids )
			)
		);
		// phpcs:enable

		$customers = [];

		foreach ( \is_array( $rows ) ? $rows : [] as $row ) {
			$customers[ (int) $row->id ] = AbilitiesHelper::format_customer(
				(int) $row->id,
				null === $row->post_id ? null : (int) $row->post_id,
				(string) $row->name
			);
		}

		return $customers;
	}
}
