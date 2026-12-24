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
	 * Construct.
	 *
	 * @param ProjectUpdater $project_updater Project updater.
	 */
	public function __construct(
		/**
		 * Project updater.
		 */
		private readonly ProjectUpdater $project_updater
	) {
	}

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
		$tools[] = 'orbis-projects/create';
		$tools[] = 'orbis-projects/create-from-template';
		$tools[] = 'orbis-projects/update';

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

		$project_schema = [
			'type'       => 'object',
			'properties' => [
				'_links'            => AbilitiesHelper::get_links_schema( \__( 'HAL links of the project. Each link has an href and a title that describes what the link is for.', 'orbis-projects' ) ),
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
				'customer'          => AbilitiesHelper::get_customer_schema( \__( 'Customer of the project, an organization or person from Orbis Contacts.', 'orbis-projects' ) ),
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
				'billed_to'         => [
					'type'        => [ 'string', 'null' ],
					'description' => \__( 'Date up to and including which the project is billed. Not included in orbis-projects/search results.', 'orbis-projects' ),
				],
			] + ProjectFields::get_details_schema(),
		];

		$identifiers = [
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
					'properties'           => $identifiers,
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

		\wp_register_ability(
			'orbis-projects/create',
			[
				'label'               => \__( 'Create project', 'orbis-projects' ),
				'description'         => \__( 'Creates an Orbis project and publishes it immediately, so tasks and time registrations can be added to it. Every call creates a new project: use orbis-projects/search first to check that the project does not exist yet. Look up the customer with orbis-organizations/search or orbis-persons/search and pass its post_id as customer_post_id. Only pass the details the user gave, do not make up a price, time budget or period. A comment with the details is added to the project, with the AI provider and model. AI assistants must always pass their AI provider and model in the ai input.', 'orbis-projects' ),
				'category'            => 'orbis-projects',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'name', 'ai' ],
					'properties'           => ProjectUpdater::get_create_input_properties( 'orbis_project' ),
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'project' => $project_schema,
						'comment' => AuditTrail::get_output_schema(),
					],
				],
				'execute_callback'    => $this->create_project( ... ),
				'permission_callback' => fn () => \current_user_can( 'publish_posts' ),
				'meta'                => [
					'show_in_rest' => true,
					'annotations'  => [
						'readonly'    => false,
						'destructive' => false,
						'idempotent'  => false,
					],
				],
			]
		);

		\wp_register_ability(
			'orbis-projects/create-from-template',
			[
				'label'               => \__( 'Create project from template', 'orbis-projects' ),
				'description'         => \__( 'Creates the next project of an Orbis project template now, without waiting for the creation date, and publishes it immediately. The next creation date of the template moves forward by its recurrence, so the project is not created again on the original date. Get the template with orbis-projects/get-template first: next_project is a preview of the project that will be created and creation_date must be passed as creation_date. The template must have a creation date and recurrence and can not be archived. Use orbis-projects/update to change the created project. A comment is added to the project and the template, with the AI provider and model. AI assistants must always pass their AI provider and model in the ai input.', 'orbis-projects' ),
				'category'            => 'orbis-projects',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'creation_date', 'ai' ],
					'properties'           => AbilitiesHelper::get_template_identifiers() + [
						'creation_date' => [
							'type'        => 'string',
							'description' => \__( 'The current creation_date from orbis-projects/get-template (YYYY-MM-DD). The project is not created when the template has another creation date, so a repeated call does not create a second project.', 'orbis-projects' ),
							'pattern'     => '^[0-9]{4}-[0-9]{2}-[0-9]{2}$',
						],
					] + AuditTrail::get_input_properties(),
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'project'            => $project_schema,
						'comment'            => AuditTrail::get_output_schema(),
						'next_creation_date' => [
							'type'        => [ 'string', 'null' ],
							'description' => \__( 'Date on which the next project is created from this template.', 'orbis-projects' ),
						],
					],
				],
				'execute_callback'    => $this->create_project_from_template( ... ),
				'permission_callback' => fn () => \current_user_can( 'publish_posts' ),
				'meta'                => [
					'show_in_rest' => true,
					'annotations'  => [
						'readonly'    => false,
						'destructive' => false,
						'idempotent'  => false,
					],
				],
			]
		);

		\wp_register_ability(
			'orbis-projects/update',
			[
				'label'               => \__( 'Update project', 'orbis-projects' ),
				'description'         => \__( 'Updates an Orbis project. Pass exactly one of id, post_id or url. Only the fields in the input are changed, so only pass the fields the user asked to change. Get the project with orbis-projects/get first and pass its modified as expected_modified. Whether the project is invoiced, the date up to which it is billed and the final invoice number can not be changed. The change is kept in the revisions of the project and a comment with the old and new values is added to the project, with the AI provider and model. AI assistants must always pass their AI provider and model in the ai input.', 'orbis-projects' ),
				'category'            => 'orbis-projects',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'ai' ],
					'properties'           => $identifiers + ProjectUpdater::get_input_properties( 'orbis_project' ),
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'project' => $project_schema,
						'comment' => AuditTrail::get_output_schema(),
					],
				],
				'execute_callback'    => $this->update_project( ... ),
				'permission_callback' => fn () => \current_user_can( 'edit_posts' ),
				'meta'                => [
					'show_in_rest' => true,
					'annotations'  => [
						'readonly'    => false,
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

			if ( AbilitiesHelper::has_contacts() ) {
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
			$conditions[] = AbilitiesHelper::has_contacts() ? (string) $wpdb->prepare( 'customer.post_id = %d', $customer_post_id ) : '0 = 1';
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
		$row = $this->get_project_row( \is_array( $input ) ? $input : [] );

		return $row instanceof WP_Error ? $row : $this->format_project( $row, false );
	}

	/**
	 * Create project.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function create_project( mixed $input = [] ): array|WP_Error {
		$result = $this->project_updater->create( 'orbis_project', 'orbis-projects/create', \is_array( $input ) ? $input : [] );

		return $result instanceof WP_Error ? $result : $this->get_created_output( $result );
	}

	/**
	 * Create project from template.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function create_project_from_template( mixed $input = [] ): array|WP_Error {
		$input = \is_array( $input ) ? $input : [];

		$template = AbilitiesHelper::get_template_post( $input );

		if ( $template instanceof WP_Error ) {
			return $template;
		}

		$result = $this->project_updater->create_from_template( $template, 'orbis-projects/create-from-template', $input );

		if ( $result instanceof WP_Error ) {
			return $result;
		}

		$output = $this->get_created_output( $result );

		if ( $output instanceof WP_Error ) {
			return $output;
		}

		$output['next_creation_date'] = AbilitiesHelper::get_meta( $template->ID, '_orbis_project_template_creation_date' );

		return $output;
	}

	/**
	 * Get the ability output for a created project.
	 *
	 * @param array{post_id: int, comment: array<string, mixed>} $result Result of the project updater.
	 * @return array<string, mixed>|WP_Error
	 */
	private function get_created_output( array $result ): array|WP_Error {
		$project = $this->get_project( [ 'post_id' => $result['post_id'] ] );

		if ( $project instanceof WP_Error ) {
			return new WP_Error(
				'orbis_projects_create_incomplete',
				/* translators: %d: post ID */
				\sprintf( \__( 'The project was created with post ID %d, but it could not be retrieved. Do not create the project again.', 'orbis-projects' ), $result['post_id'] ),
				[ 'status' => 500 ]
			);
		}

		return [
			'project' => $project,
			'comment' => $result['comment'],
		];
	}

	/**
	 * Update project.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function update_project( mixed $input = [] ): array|WP_Error {
		$input = \is_array( $input ) ? $input : [];

		$row = $this->get_project_row( $input );

		if ( $row instanceof WP_Error ) {
			return $row;
		}

		$post = \get_post( (int) $row->post_id );

		if ( ! $post instanceof WP_Post ) {
			return $this->get_not_found_error( (string) $row->id );
		}

		$comment = $this->project_updater->update( $post, 'orbis-projects/update', $input );

		if ( $comment instanceof WP_Error ) {
			return $comment;
		}

		$project = $this->get_project( [ 'id' => (int) $row->id ] );

		if ( $project instanceof WP_Error ) {
			return $project;
		}

		return [
			'project' => $project,
			'comment' => $comment,
		];
	}

	/**
	 * Get the error for a project that is not found.
	 *
	 * @param string $identifier Project ID, post ID or URL.
	 * @return WP_Error
	 */
	private function get_not_found_error( string $identifier ): WP_Error {
		return new WP_Error(
			'orbis_projects_project_not_found',
			/* translators: %s: project ID, post ID or URL */
			\sprintf( \__( 'Project %s not found.', 'orbis-projects' ), $identifier ),
			[ 'status' => 404 ]
		);
	}

	/**
	 * Get the row of the project in the input.
	 *
	 * @param array<mixed> $input Input with an id, post_id or url.
	 * @return object
	 */
	private function get_project_row( array $input ): object {
		global $wpdb;

		/**
		 * WordPress database abstraction object.
		 *
		 * @var \wpdb $wpdb
		 */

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
			$post_id = AbilitiesHelper::get_post_id_by_url( $url, 'orbis_project' );
		}

		$condition = ( null === $id )
			? (string) $wpdb->prepare( 'project.post_id = %d', (int) $post_id )
			: (string) $wpdb->prepare( 'project.id = %d', $id );

		$result = $this->query_projects( [ $condition ], 'project.id ASC', 1, 0 );

		$row = $result['rows'][0] ?? null;

		if ( null === $row || ! \current_user_can( 'read_post', (int) $row->post_id ) ) {
			return $this->get_not_found_error( \implode( '', $identifiers ) );
		}

		return $row;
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

		if ( AbilitiesHelper::has_contacts() ) {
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
	 * @param bool   $excerpt Whether to shorten the description to an excerpt and leave out the open task count and billing details.
	 * @return array<string, mixed>
	 */
	private function format_project( object $row, bool $excerpt ): array {
		$post_id = (int) $row->post_id;

		$post = \get_post( $post_id );

		$content = $post instanceof WP_Post ? $post->post_content : '';

		$links = AbilitiesHelper::get_links(
			$post_id,
			\__( 'Orbis page of this project. Show this link to the user so they can open the project directly.', 'orbis-projects' ),
			\__( 'WordPress admin page to edit this project.', 'orbis-projects' )
		);

		$customer = null;

		if ( isset( $row->customer_id, $row->customer_name ) ) {
			$customer = AbilitiesHelper::format_customer( (int) $row->customer_id, null === $row->customer_post_id ? null : (int) $row->customer_post_id, (string) $row->customer_name );
		}

		$price = \current_user_can( 'read_orbis_project_price' ) ? AbilitiesHelper::get_meta( $post_id, '_orbis_price' ) : null;

		$data = [
			'_links'            => $links,
			'id'                => (int) $row->id,
			'post_id'           => $post_id,
			'name'              => (string) $row->name,
			'content'           => $excerpt ? \wp_html_excerpt( \wp_strip_all_tags( $content ), 500, '…' ) : $content,
			'customer'          => $customer,
			'status'            => (bool) $row->finished ? 'finished' : 'open',
			'start_date'        => AbilitiesHelper::get_meta( $post_id, '_orbis_project_start_date' ),
			'end_date'          => AbilitiesHelper::get_meta( $post_id, '_orbis_project_end_date' ),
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
			$data['billed_to']       = AbilitiesHelper::get_meta( $post_id, '_orbis_project_billed_to' );

			$data += ProjectFields::get_details( $post_id );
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
}
