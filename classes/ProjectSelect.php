<?php
/**
 * Project select
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2024 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Projects
 */

namespace Pronamic\Orbis\Projects;

/**
 * Project select class.
 *
 * Provides the options for `select.orbis-project-id-control` elements. Open
 * projects are rendered as `<option>` elements directly, so that Select2 can
 * filter them locally without REST API requests. When there are more open
 * projects than the limit, the `data-orbis-complete` attribute is `false` and
 * Select2 falls back to the REST API for terms without local results.
 *
 * @link https://github.com/pronamic/orbis.pronamic.nl/issues/155
 */
class ProjectSelect {
	/**
	 * Get the select data.
	 *
	 * @param int|null $selected_id Selected project ID, also included when the project is finished.
	 * @return array{options: array<int, array{id: int, text: string}>, complete: bool}
	 */
	public static function get_data( ?int $selected_id = null ): array {
		/**
		 * Filters the maximum number of open projects that are rendered in a
		 * project select. When there are more open projects, Select2 searches
		 * the remaining projects through the REST API.
		 *
		 * @param int $limit Limit.
		 */
		$limit = (int) \apply_filters( 'orbis_project_select_limit', 100 );

		$rows = self::get_rows( 'project.finished = 0', $limit + 1 );

		$complete = \count( $rows ) <= $limit;

		$rows = \array_slice( $rows, 0, $limit );

		$options = [];

		foreach ( $rows as $row ) {
			$options[ (int) $row->id ] = self::get_option_from_row( $row );
		}

		if ( null !== $selected_id && $selected_id > 0 && ! \array_key_exists( $selected_id, $options ) ) {
			global $wpdb;

			$selected_rows = self::get_rows( $wpdb->prepare( 'project.id = %d', $selected_id ), 1 );

			foreach ( $selected_rows as $row ) {
				$options = [ (int) $row->id => self::get_option_from_row( $row ) ] + $options;
			}
		}

		return [
			'options'  => $options,
			'complete' => $complete,
		];
	}

	/**
	 * Render the `<option>` elements.
	 *
	 * @param array{options: array<int, array{id: int, text: string}>, complete: bool} $data        Data from `ProjectSelect::get_data()`.
	 * @param int|null                                                                 $selected_id Selected project ID.
	 * @return void
	 */
	public static function render_options( array $data, ?int $selected_id = null ): void {
		echo '<option value=""></option>';

		foreach ( $data['options'] as $option ) {
			\printf(
				'<option value="%s" %s>%s</option>',
				\esc_attr( (string) $option['id'] ),
				\selected( $option['id'], $selected_id, false ),
				\esc_html( $option['text'] )
			);
		}
	}

	/**
	 * Format the option text of a project.
	 *
	 * @param int|string      $project_id     Project ID.
	 * @param string|null     $customer_name  Customer name.
	 * @param string          $title          Project title.
	 * @param int|string|null $logged_seconds Logged seconds, `null` when unknown.
	 * @param int|string|null $number_seconds Available seconds.
	 * @return string
	 */
	public static function format_text( $project_id, $customer_name, $title, $logged_seconds, $number_seconds ): string {
		$time = Duration::try_from_seconds( $number_seconds )?->format() ?? '';

		if ( null !== $logged_seconds ) {
			$time = ( Duration::try_from_seconds( $logged_seconds )?->format() ?? '' ) . ' / ' . $time;
		}

		return \sprintf(
			'%s. %s - %s ( %s )',
			$project_id,
			$customer_name,
			$title,
			$time
		);
	}

	/**
	 * Get option from database row.
	 *
	 * @param object $row Database row.
	 * @return array{id: int, text: string}
	 */
	private static function get_option_from_row( $row ): array {
		return [
			'id'   => (int) $row->id,
			'text' => self::format_text(
				$row->id,
				$row->customer_name,
				$row->title,
				$row->logged_seconds,
				$row->number_seconds
			),
		];
	}

	/**
	 * Get project rows.
	 *
	 * The logged time is calculated with a correlated subquery, so only the
	 * time registrations of the selected projects are summed.
	 *
	 * @param string $where Prepared SQL condition.
	 * @param int    $limit Limit.
	 * @return array<object>
	 */
	private static function get_rows( string $where, int $limit ): array {
		global $wpdb;

		$customer_select = 'NULL AS customer_name';
		$customer_join   = '';

		if ( \class_exists( \Pronamic\Orbis\Contacts\ContactsTable::class ) ) {
			$contacts_table = \Pronamic\Orbis\Contacts\ContactsTable::get_table_name();

			$customer_select = 'customer.name AS customer_name';
			$customer_join   = "LEFT JOIN $contacts_table AS customer ON customer.id = project.customer_id";
		}

		$logged_select = 'NULL AS logged_seconds';

		if ( \property_exists( $wpdb, 'orbis_timesheets' ) ) {
			$logged_select = "( SELECT SUM( timesheet.number_seconds ) FROM $wpdb->orbis_timesheets AS timesheet WHERE timesheet.project_id = project.id ) AS logged_seconds";
		}

		$query = <<<SQL
			SELECT
				project.id,
				project.number_seconds,
				post.post_title AS title,
				$customer_select,
				$logged_select
			FROM
				$wpdb->orbis_projects AS project
					INNER JOIN
				$wpdb->posts AS post
						ON post.ID = project.post_id
				$customer_join
			WHERE
				post.post_status = 'publish'
					AND
				$where
			ORDER BY
				project.id DESC
			LIMIT %d
			SQL;

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- The query is built from table names and a prepared condition.
		$rows = $wpdb->get_results( $wpdb->prepare( $query, $limit ) );

		return \is_array( $rows ) ? $rows : [];
	}
}
