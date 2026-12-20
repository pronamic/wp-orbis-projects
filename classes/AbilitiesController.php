<?php
/**
 * Abilities controller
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
 * Abilities controller class
 *
 * @link https://developer.wordpress.org/news/2025/11/introducing-the-wordpress-abilities-api/
 */
final class AbilitiesController {
	/**
	 * Setup.
	 *
	 * @return void
	 */
	public function setup(): void {
		\add_action( 'wp_abilities_api_categories_init', $this->register_ability_categories( ... ) );
		\add_action( 'wp_abilities_api_init', $this->register_abilities( ... ) );

		\add_filter( 'orbis_mcp_server_tools', $this->mcp_server_tools( ... ) );
	}

	/**
	 * Add abilities to the Orbis MCP server tools.
	 *
	 * @link https://github.com/pronamic/orbis-mcp-server
	 * @param string[] $tools Ability names.
	 * @return string[]
	 */
	private function mcp_server_tools( array $tools ): array {
		$tools[] = 'orbis-projects/search';
		$tools[] = 'orbis-projects/get';

		return $tools;
	}

	/**
	 * Register ability categories.
	 *
	 * @return void
	 */
	private function register_ability_categories(): void {
		\wp_register_ability_category(
			'orbis-projects',
			[
				'label'       => \__( 'Orbis Projects', 'orbis-projects' ),
				'description' => \__( 'Abilities for working with Orbis projects.', 'orbis-projects' ),
			]
		);
	}

	/**
	 * Register abilities.
	 *
	 * @return void
	 */
	private function register_abilities(): void {
		$nullable_string = [
			'type' => [ 'string', 'null' ],
		];

		$nullable_integer = [
			'type' => [ 'integer', 'null' ],
		];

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

		$project_schema = [
			'type'       => 'object',
			'properties' => [
				'_links'            => [
					'type'        => 'object',
					'description' => \__( 'HAL links of the project. Each link has an href and a title that describes what the link is for.', 'orbis-projects' ),
					'properties'  => [
						'self' => $link_schema,
						'edit' => $link_schema,
					],
				],
				'id'                => [
					'type'        => 'integer',
					'description' => \__( 'Orbis project ID, the project_id to use in orbis-tasks/search and orbis-tasks/create.', 'orbis-projects' ),
				],
				'post_id'           => [ 'type' => 'integer' ],
				'name'              => [ 'type' => 'string' ],
				'content'           => [
					'type'        => 'string',
					'description' => \__( 'Description of the project. In orbis-projects/search results this is shortened to a plain text excerpt without markup.', 'orbis-projects' ),
				],
				'customer'          => [
					'type'        => [ 'object', 'null' ],
					'description' => \__( 'Customer of the project, an organization or person from Orbis Contacts.', 'orbis-projects' ),
					'properties'  => [
						'id'      => [ 'type' => 'integer' ],
						'post_id' => $nullable_integer,
						'name'    => [ 'type' => 'string' ],
						'url'     => $nullable_string,
					],
				],
				'status'            => [
					'type' => 'string',
					'enum' => [ 'open', 'finished' ],
				],
				'start_date'        => $nullable_string,
				'end_date'          => $nullable_string,
				'available_seconds' => [
					'type'        => 'integer',
					'description' => \__( 'Time budget of the project in seconds.', 'orbis-projects' ),
				],
				'logged_seconds'    => [
					'type'        => [ 'integer', 'null' ],
					'description' => \__( 'Time registered on the project in seconds, null when Orbis Timesheets is not active.', 'orbis-projects' ),
				],
				'invoicable'        => [ 'type' => 'boolean' ],
				'invoiced'          => [ 'type' => 'boolean' ],
				'invoice_number'    => $nullable_string,
				'billing_method'    => $nullable_string,
				'price'             => [
					'type'        => [ 'string', 'null' ],
					'description' => \__( 'Price of the project, null when it is not set or the current user may not see project prices.', 'orbis-projects' ),
				],
				'open_task_count'   => [
					'type'        => [ 'integer', 'null' ],
					'description' => \__( 'Number of open tasks of the project, null when Orbis Tasks is not active. Not included in orbis-projects/search results. Use orbis-tasks/search with the project_id for the tasks.', 'orbis-projects' ),
				],
				'created'           => [ 'type' => 'string' ],
				'modified'          => [ 'type' => 'string' ],
				'comment_count'     => [ 'type' => 'integer' ],
			],
		];

		\wp_register_ability(
			'orbis-projects/search',
			[
				'label'               => \__( 'Search projects', 'orbis-projects' ),
				'description'         => \__( 'Searches Orbis projects and returns the matching projects with their customer, status, time budget, registered time and invoice details. Examples: the latest 10 projects of a customer are search with the customer name, orderby "created" and per_page 10; open projects to register time on are status "open". Use orbis-projects/get for the full description and the number of open tasks of a project, orbis-tasks/search with the project_id for the tasks of a project and orbis/search-comments for the comments of a project.', 'orbis-projects' ),
				'category'            => 'orbis-projects',
				'input_schema'        => [
					'type'                 => 'object',
					'default'              => [],
					'properties'           => [
						'search'           => [
							'type'        => 'string',
							'description' => \__( 'Search term, matched against the project name and the customer name. A number also matches the Orbis project ID.', 'orbis-projects' ),
						],
						'status'           => [
							'type'        => 'string',
							'description' => \__( 'Limit the results to open projects, finished projects or any project.', 'orbis-projects' ),
							'enum'        => [ 'open', 'finished', 'any' ],
							'default'     => 'any',
						],
						'customer_post_id' => [
							'type'        => 'integer',
							'description' => \__( 'Limit the results to projects of this customer: the post ID of the organization or person, for example the post_id in the orbis-organizations/search output.', 'orbis-projects' ),
							'minimum'     => 1,
						],
						'orderby'          => [
							'type'        => 'string',
							'description' => \__( 'Sort the projects by creation date, modification date or name.', 'orbis-projects' ),
							'enum'        => [ 'created', 'modified', 'name' ],
							'default'     => 'created',
						],
						'order'            => [
							'type'        => 'string',
							'description' => \__( 'Sort order. Defaults to ascending for the name and descending for the dates.', 'orbis-projects' ),
							'enum'        => [ 'asc', 'desc' ],
						],
						'per_page'         => [
							'type'        => 'integer',
							'description' => \__( 'Maximum number of projects to return.', 'orbis-projects' ),
							'minimum'     => 1,
							'maximum'     => 100,
							'default'     => 50,
						],
						'page'             => [
							'type'        => 'integer',
							'description' => \__( 'Page of results to return.', 'orbis-projects' ),
							'minimum'     => 1,
							'default'     => 1,
						],
					],
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'total'    => [ 'type' => 'integer' ],
						'page'     => [ 'type' => 'integer' ],
						'per_page' => [ 'type' => 'integer' ],
						'projects' => [
							'type'  => 'array',
							'items' => $project_schema,
						],
					],
				],
				'execute_callback'    => $this->search_projects( ... ),
				'permission_callback' => fn () => \current_user_can( 'edit_posts' ),
				'meta'                => [
					'show_in_rest' => true,
					'annotations'  => [
						'readonly'    => true,
						'destructive' => false,
						'idempotent'  => true,
					],
				],
			]
		);

		\wp_register_ability(
			'orbis-projects/get',
			[
				'label'               => \__( 'Get project', 'orbis-projects' ),
				'description'         => \__( 'Returns a single Orbis project with the full description and the number of open tasks. Pass exactly one of id, post_id or url: a link to an Orbis project page that the user pastes can be passed as url.', 'orbis-projects' ),
				'category'            => 'orbis-projects',
				'input_schema'        => [
					'type'                 => 'object',
					'properties'           => [
						'id'      => [
							'type'        => 'integer',
							'description' => \__( 'Orbis project ID, the id in the orbis-projects/search output.', 'orbis-projects' ),
							'minimum'     => 1,
						],
						'post_id' => [
							'type'        => 'integer',
							'description' => \__( 'Post ID of the project, the post_id in the orbis-projects/search output.', 'orbis-projects' ),
							'minimum'     => 1,
						],
						'url'     => [
							'type'        => 'string',
							'description' => \__( 'URL of the Orbis page of the project, for example a link the user pasted.', 'orbis-projects' ),
							'minLength'   => 1,
						],
					],
					'additionalProperties' => false,
				],
				'output_schema'       => $project_schema,
				'execute_callback'    => $this->get_project( ... ),
				'permission_callback' => fn () => \current_user_can( 'edit_posts' ),
				'meta'                => [
					'show_in_rest' => true,
					'annotations'  => [
						'readonly'    => true,
						'destructive' => false,
						'idempotent'  => true,
					],
				],
			]
		);
	}

	/**
	 * Search projects.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>
	 */
	private function search_projects( mixed $input = [] ): array {
		global $wpdb;

		/**
		 * WordPress database abstraction object.
		 *
		 * @var \wpdb $wpdb
		 */

		$input = \is_array( $input ) ? $input : [];

		$conditions = [];

		$search = \is_string( $input['search'] ?? null ) ? \trim( $input['search'] ) : '';

		if ( '' !== $search ) {
			$like = '%' . $wpdb->esc_like( $search ) . '%';

			$search_conditions = [
				(string) $wpdb->prepare( 'project.name LIKE %s', $like ),
				(string) $wpdb->prepare( 'post.post_title LIKE %s', $like ),
			];

			if ( $this->has_contacts() ) {
				$search_conditions[] = (string) $wpdb->prepare( 'customer.name LIKE %s', $like );
			}

			if ( \ctype_digit( $search ) ) {
				$search_conditions[] = (string) $wpdb->prepare( 'project.id = %d', (int) $search );
			}

			$conditions[] = '( ' . \implode( ' OR ', $search_conditions ) . ' )';
		}

		$status = \is_string( $input['status'] ?? null ) ? $input['status'] : 'any';

		switch ( $status ) {
			case 'open':
				$conditions[] = 'NOT project.finished';

				break;
			case 'finished':
				$conditions[] = 'project.finished';

				break;
		}

		$customer_post_id = \is_int( $input['customer_post_id'] ?? null ) ? $input['customer_post_id'] : null;

		if ( null !== $customer_post_id ) {
			$conditions[] = $this->has_contacts() ? (string) $wpdb->prepare( 'customer.post_id = %d', $customer_post_id ) : '0 = 1';
		}

		$orderby = \is_string( $input['orderby'] ?? null ) ? $input['orderby'] : 'created';

		$order = \is_string( $input['order'] ?? null ) ? $input['order'] : ( 'name' === $orderby ? 'asc' : 'desc' );

		$order = 'asc' === $order ? 'ASC' : 'DESC';

		$order_sql = match ( $orderby ) {
			'modified' => "post.post_modified $order, project.id $order",
			'name'     => "project.name $order, project.id $order",
			default    => "post.post_date $order, project.id $order",
		};

		$per_page = \is_int( $input['per_page'] ?? null ) ? \max( 1, \min( 100, $input['per_page'] ) ) : 50;
		$page     = \is_int( $input['page'] ?? null ) ? \max( 1, $input['page'] ) : 1;

		$result = $this->query_projects( $conditions, $order_sql, $per_page, ( $page - 1 ) * $per_page );

		return [
			'total'    => $result['total'],
			'page'     => $page,
			'per_page' => $per_page,
			'projects' => \array_map( fn ( object $row ) => $this->format_project( $row, true ), $result['rows'] ),
		];
	}

	/**
	 * Get project.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function get_project( mixed $input = [] ): array|WP_Error {
		global $wpdb;

		/**
		 * WordPress database abstraction object.
		 *
		 * @var \wpdb $wpdb
		 */

		$input = \is_array( $input ) ? $input : [];

		$id      = \is_int( $input['id'] ?? null ) ? $input['id'] : null;
		$post_id = \is_int( $input['post_id'] ?? null ) ? $input['post_id'] : null;
		$url     = \is_string( $input['url'] ?? null ) ? \trim( $input['url'] ) : '';

		$identifiers = \array_filter( [ (string) $id, (string) $post_id, $url ] );

		if ( 1 !== \count( $identifiers ) ) {
			return new WP_Error(
				'orbis_projects_invalid_identifier',
				\__( 'Pass exactly one of id, post_id or url.', 'orbis-projects' ),
				[ 'status' => 400 ]
			);
		}

		if ( '' !== $url ) {
			$post_id = $this->get_post_id_by_url( $url );
		}

		$condition = ( null === $id )
			? (string) $wpdb->prepare( 'project.post_id = %d', (int) $post_id )
			: (string) $wpdb->prepare( 'project.id = %d', $id );

		$result = $this->query_projects( [ $condition ], 'project.id ASC', 1, 0 );

		$row = $result['rows'][0] ?? null;

		if ( null === $row || ! \current_user_can( 'read_post', (int) $row->post_id ) ) {
			return new WP_Error(
				'orbis_projects_project_not_found',
				/* translators: %s: project ID, post ID or URL */
				\sprintf( \__( 'Project %s not found.', 'orbis-projects' ), \implode( '', $identifiers ) ),
				[ 'status' => 404 ]
			);
		}

		return $this->format_project( $row, false );
	}

	/**
	 * Query projects.
	 *
	 * @param string[] $conditions Prepared SQL conditions.
	 * @param string   $order_sql  SQL order by clause.
	 * @param int      $limit      Limit.
	 * @param int      $offset     Offset.
	 * @return array{total: int, rows: object[]}
	 */
	private function query_projects( array $conditions, string $order_sql, int $limit, int $offset ): array {
		global $wpdb;

		/**
		 * WordPress database abstraction object.
		 *
		 * @var \wpdb $wpdb
		 */

		$fields = [
			'project.id',
			'project.post_id',
			'project.name',
			'project.number_seconds',
			'project.invoicable',
			'project.invoiced',
			'project.invoice_number',
			'project.finished',
			'project.billing_method',
		];

		$join = "$wpdb->orbis_projects AS project INNER JOIN $wpdb->posts AS post ON post.ID = project.post_id";

		if ( $this->has_contacts() ) {
			$contacts_table = \Pronamic\Orbis\Contacts\ContactsTable::get_table_name();

			$fields[] = 'customer.id AS customer_id';
			$fields[] = 'customer.post_id AS customer_post_id';
			$fields[] = 'customer.name AS customer_name';

			$join .= " LEFT JOIN $contacts_table AS customer ON customer.id = project.customer_id";
		}

		/**
		 * The logged time is summed with a correlated subquery instead of a join,
		 * so other joins can not cause double counted time registrations.
		 */
		if ( \property_exists( $wpdb, 'orbis_timesheets' ) ) {
			$fields[] = "( SELECT SUM( logged_time.number_seconds ) FROM $wpdb->orbis_timesheets AS logged_time WHERE logged_time.project_id = project.id ) AS logged_seconds";
		}

		$conditions = \array_merge(
			[
				"post.post_type = 'orbis_project'",
				"post.post_status = 'publish'",
			],
			$conditions
		);

		$fields = \implode( ', ', $fields );
		$where  = \implode( ' AND ', $conditions );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The conditions and order are prepared above, the limit and offset are integers.
		$total = (int) $wpdb->get_var( "SELECT COUNT( project.id ) FROM $join WHERE $where;" );

		$rows = $wpdb->get_results( "SELECT $fields FROM $join WHERE $where ORDER BY $order_sql LIMIT $limit OFFSET $offset;" );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$rows = \is_array( $rows ) ? $rows : [];

		\_prime_post_caches( \array_map( fn ( object $row ) => (int) $row->post_id, $rows ) );

		return [
			'total' => $total,
			'rows'  => $rows,
		];
	}

	/**
	 * Format project row for ability output.
	 *
	 * @param object $row     Database row.
	 * @param bool   $excerpt Whether to shorten the description to an excerpt and leave out the open task count.
	 * @return array<string, mixed>
	 */
	private function format_project( object $row, bool $excerpt ): array {
		$post_id = (int) $row->post_id;

		$post = \get_post( $post_id );

		$content = $post instanceof WP_Post ? $post->post_content : '';

		$links = [
			'self' => [
				'href'  => (string) \get_permalink( $post_id ),
				'title' => \__( 'Orbis page of this project. Show this link to the user so they can open the project directly.', 'orbis-projects' ),
				'type'  => 'text/html',
			],
		];

		$edit_link = \get_edit_post_link( $post_id, 'raw' );

		if ( \is_string( $edit_link ) ) {
			$links['edit'] = [
				'href'  => $edit_link,
				'title' => \__( 'WordPress admin page to edit this project.', 'orbis-projects' ),
				'type'  => 'text/html',
			];
		}

		$customer = null;

		if ( isset( $row->customer_id, $row->customer_name ) ) {
			$customer_post_id = null === $row->customer_post_id ? null : (int) $row->customer_post_id;

			$customer = [
				'id'      => (int) $row->customer_id,
				'post_id' => $customer_post_id,
				'name'    => (string) $row->customer_name,
				'url'     => null === $customer_post_id ? null : (string) \get_permalink( $customer_post_id ),
			];
		}

		$price = \current_user_can( 'read_orbis_project_price' ) ? $this->get_meta( $post_id, '_orbis_price' ) : null;

		$data = [
			'_links'            => $links,
			'id'                => (int) $row->id,
			'post_id'           => $post_id,
			'name'              => (string) $row->name,
			'content'           => $excerpt ? \wp_html_excerpt( \wp_strip_all_tags( $content ), 500, '…' ) : $content,
			'customer'          => $customer,
			'status'            => (bool) $row->finished ? 'finished' : 'open',
			'start_date'        => $this->get_meta( $post_id, '_orbis_project_start_date' ),
			'end_date'          => $this->get_meta( $post_id, '_orbis_project_end_date' ),
			'available_seconds' => (int) $row->number_seconds,
			'logged_seconds'    => \property_exists( $row, 'logged_seconds' ) ? (int) $row->logged_seconds : null,
			'invoicable'        => (bool) $row->invoicable,
			'invoiced'          => (bool) $row->invoiced,
			'invoice_number'    => ( null === $row->invoice_number || '' === $row->invoice_number ) ? null : (string) $row->invoice_number,
			'billing_method'    => ( null === $row->billing_method || '' === $row->billing_method ) ? null : (string) $row->billing_method,
			'price'             => $price,
		];

		if ( ! $excerpt ) {
			$data['open_task_count'] = $this->get_open_task_count( (int) $row->id );
		}

		$data['created']       = $post instanceof WP_Post ? $post->post_date : '';
		$data['modified']      = $post instanceof WP_Post ? $post->post_modified : '';
		$data['comment_count'] = $post instanceof WP_Post ? (int) $post->comment_count : 0;

		return $data;
	}

	/**
	 * Get the number of open tasks of a project, null when Orbis Tasks is not active.
	 *
	 * @param int $project_id Orbis project ID.
	 * @return int|null
	 */
	private function get_open_task_count( int $project_id ): ?int {
		global $wpdb;

		/**
		 * WordPress database abstraction object.
		 *
		 * @var \wpdb $wpdb
		 */

		if ( ! \property_exists( $wpdb, 'orbis_tasks' ) ) {
			return null;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				<<<'SQL'
					SELECT
						COUNT( task.id )
					FROM
						%i AS task
							INNER JOIN
						%i AS post
								ON post.ID = task.post_id
					WHERE
						task.project_id = %d
							AND
						NOT task.completed
							AND
						post.post_status = 'publish'
					;
					SQL,
				$wpdb->orbis_tasks,
				$wpdb->posts,
				$project_id
			)
		);
	}

	/**
	 * Get the post ID of a project by URL.
	 *
	 * When WordPress cannot resolve the URL, for example because the
	 * URL uses another host, the last segment of the path is used as slug.
	 *
	 * @param string $url URL.
	 * @return int
	 */
	private function get_post_id_by_url( string $url ): int {
		// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.url_to_postid_url_to_postid -- Not a VIP site.
		$post_id = \url_to_postid( $url );

		if ( $post_id > 0 && 'orbis_project' === \get_post_type( $post_id ) ) {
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

		$post = \get_page_by_path( \sanitize_title( \urldecode( $slug ) ), OBJECT, 'orbis_project' );

		return $post instanceof WP_Post ? $post->ID : 0;
	}

	/**
	 * Check if the Orbis Contacts table is available for the project customers.
	 *
	 * @return bool
	 */
	private function has_contacts(): bool {
		return \class_exists( \Pronamic\Orbis\Contacts\ContactsTable::class );
	}

	/**
	 * Get a post meta value, null when empty.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     Meta key.
	 * @return string|null
	 */
	private function get_meta( int $post_id, string $key ): ?string {
		$value = \get_post_meta( $post_id, $key, true );

		return \is_scalar( $value ) && '' !== (string) $value ? (string) $value : null;
	}
}
