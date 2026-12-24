<?php
/**
 * Project template abilities controller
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
 * Project template abilities controller class
 *
 * The ability category is registered in `AbilitiesController`.
 */
final class ProjectTemplateAbilitiesController {
	/**
	 * Construct.
	 *
	 * @param ProjectUpdater   $project_updater   Project updater.
	 * @param ProjectScheduler $project_scheduler Project scheduler.
	 */
	public function __construct(
		/**
		 * Project updater.
		 */
		private readonly ProjectUpdater $project_updater,
		/**
		 * Project scheduler.
		 */
		private readonly ProjectScheduler $project_scheduler
	) {
	}

	/**
	 * Setup.
	 *
	 * @return void
	 */
	public function setup(): void {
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
		$tools[] = 'orbis-projects/search-templates';
		$tools[] = 'orbis-projects/get-template';
		$tools[] = 'orbis-projects/update-template';

		return $tools;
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

		$template_schema = [
			'type'       => 'object',
			'properties' => [
				'_links'              => AbilitiesHelper::get_links_schema( \__( 'HAL links of the project template. Each link has an href and a title that describes what the link is for.', 'orbis-projects' ) ),
				'post_id'             => [ 'type' => 'integer' ],
				'name'                => [
					'type'        => 'string',
					'description' => \__( 'Name of the project template, can contain merge tags such as {start_date_month}.', 'orbis-projects' ),
				],
				'content'             => [
					'type'        => 'string',
					'description' => \__( 'Description of the project template. In orbis-projects/search-templates results this is shortened to a plain text excerpt without markup.', 'orbis-projects' ),
				],
				'customer'            => AbilitiesHelper::get_customer_schema( \__( 'Customer of the created projects, an organization or person from Orbis Contacts.', 'orbis-projects' ) ),
				'archived'            => [
					'type'        => 'boolean',
					'description' => \__( 'No projects are created from archived project templates.', 'orbis-projects' ),
				],
				'creation_date'       => [
					'type'        => [ 'string', 'null' ],
					'description' => \__( 'Date on which the next project is created from this template.', 'orbis-projects' ),
				],
				'recurrence'          => [
					'type'        => [ 'string', 'null' ],
					'description' => \__( 'Interval between the created projects as relative PHP date format.', 'orbis-projects' ),
				],
				'start_date_modifier' => [
					'type'        => [ 'string', 'null' ],
					'description' => \__( 'Start date of the created project relative to the creation date.', 'orbis-projects' ),
				],
				'end_date_modifier'   => [
					'type'        => [ 'string', 'null' ],
					'description' => \__( 'End date of the created project relative to the creation date.', 'orbis-projects' ),
				],
				'next_project'        => [
					'type'        => [ 'object', 'null' ],
					'description' => \__( 'Preview of the next project, null when no project will be created from this template.', 'orbis-projects' ),
					'properties'  => [
						'name'       => [ 'type' => 'string' ],
						'start_date' => $nullable_string,
						'end_date'   => $nullable_string,
					],
				],
				'available_seconds'   => [
					'type'        => 'integer',
					'description' => \__( 'Time budget of the created projects in seconds.', 'orbis-projects' ),
				],
				'invoicable'          => [ 'type' => 'boolean' ],
				'billing_method'      => $nullable_string,
				'price'               => [
					'type'        => [ 'string', 'null' ],
					'description' => \__( 'Price of the created projects, null when it is not set or the current user may not see project prices.', 'orbis-projects' ),
				],
				'created'             => [ 'type' => 'string' ],
				'modified'            => [ 'type' => 'string' ],
				'comment_count'       => [ 'type' => 'integer' ],
			] + ProjectFields::get_details_schema(),
		];

		$identifiers = [
			'post_id' => [
				'type'        => 'integer',
				'description' => \__( 'Post ID of the project template, the post_id in the orbis-projects/search-templates output.', 'orbis-projects' ),
				'minimum'     => 1,
			],
			'url'     => [
				'type'        => 'string',
				'description' => \__( 'URL of the Orbis page of the project template, for example a link the user pasted.', 'orbis-projects' ),
				'minLength'   => 1,
			],
		];

		$readonly_meta = [
			'show_in_rest' => true,
			'annotations'  => [
				'readonly'    => true,
				'destructive' => false,
				'idempotent'  => true,
			],
		];

		\wp_register_ability(
			'orbis-projects/search-templates',
			[
				'label'               => \__( 'Search project templates', 'orbis-projects' ),
				'description'         => \__( 'Searches Orbis project templates, from which projects are created periodically, and returns the matching templates with their customer, schedule and time budget. Archived templates are left out by default. Use orbis-projects/get-template for the full description and billing details, and orbis-projects/search for the projects themselves.', 'orbis-projects' ),
				'category'            => 'orbis-projects',
				'input_schema'        => [
					'type'                 => 'object',
					'default'              => [],
					'properties'           => [
						'search'           => [
							'type'        => 'string',
							'description' => \__( 'Search term, matched against the name of the project template and the customer name.', 'orbis-projects' ),
						],
						'archived'         => [
							'type'        => [ 'boolean', 'null' ],
							'description' => \__( 'Limit the results to archived (true) or not archived (false) project templates, null for both.', 'orbis-projects' ),
							'default'     => false,
						],
						'customer_post_id' => [
							'type'        => 'integer',
							'description' => \__( 'Limit the results to project templates of this customer: the post ID of the organization or person, for example the post_id in the orbis-organizations/search output.', 'orbis-projects' ),
							'minimum'     => 1,
						],
						'orderby'          => [
							'type'        => 'string',
							'description' => \__( 'Sort the project templates by creation date of the template, modification date or name.', 'orbis-projects' ),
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
							'description' => \__( 'Maximum number of project templates to return.', 'orbis-projects' ),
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
						'total'     => [ 'type' => 'integer' ],
						'page'      => [ 'type' => 'integer' ],
						'per_page'  => [ 'type' => 'integer' ],
						'templates' => [
							'type'  => 'array',
							'items' => $template_schema,
						],
					],
				],
				'execute_callback'    => $this->search_templates( ... ),
				'permission_callback' => fn () => \current_user_can( 'edit_posts' ),
				'meta'                => $readonly_meta,
			]
		);

		\wp_register_ability(
			'orbis-projects/get-template',
			[
				'label'               => \__( 'Get project template', 'orbis-projects' ),
				'description'         => \__( 'Returns a single Orbis project template with the full description, billing details, schedule and a preview of the next project. Pass exactly one of post_id or url.', 'orbis-projects' ),
				'category'            => 'orbis-projects',
				'input_schema'        => [
					'type'                 => 'object',
					'properties'           => $identifiers,
					'additionalProperties' => false,
				],
				'output_schema'       => $template_schema,
				'execute_callback'    => $this->get_template( ... ),
				'permission_callback' => fn () => \current_user_can( 'edit_posts' ),
				'meta'                => $readonly_meta,
			]
		);

		\wp_register_ability(
			'orbis-projects/update-template',
			[
				'label'               => \__( 'Update project template', 'orbis-projects' ),
				'description'         => \__( 'Updates an Orbis project template. Pass exactly one of post_id or url. The changes apply to projects that are created from the template from now on, existing projects do not change. Only the fields in the input are changed, so only pass the fields the user asked to change. Get the template with orbis-projects/get-template first, pass its modified as expected_modified and check next_project in the output after changing the schedule. The change is kept in the revisions of the template and a comment with the old and new values is added to the template, with the AI provider and model. AI assistants must always pass their AI provider and model in the ai input.', 'orbis-projects' ),
				'category'            => 'orbis-projects',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'ai' ],
					'properties'           => $identifiers + ProjectUpdater::get_input_properties( 'orbis_project_tmpl' ),
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'template' => $template_schema,
						'comment'  => AuditTrail::get_output_schema(),
					],
				],
				'execute_callback'    => $this->update_template( ... ),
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
	 * Search project templates.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>
	 */
	private function search_templates( mixed $input = [] ): array {
		global $wpdb;

		/**
		 * WordPress database abstraction object.
		 *
		 * @var \wpdb $wpdb
		 */

		$input = \is_array( $input ) ? $input : [];

		$conditions = [
			"post.post_type = 'orbis_project_tmpl'",
			"post.post_status = 'publish'",
		];

		$search = \is_string( $input['search'] ?? null ) ? \trim( $input['search'] ) : '';

		if ( '' !== $search ) {
			$like = '%' . $wpdb->esc_like( $search ) . '%';

			$search_conditions = [
				(string) $wpdb->prepare( 'post.post_title LIKE %s', $like ),
			];

			if ( AbilitiesHelper::has_contacts() ) {
				$search_conditions[] = $this->get_customer_condition( (string) $wpdb->prepare( 'customer.name LIKE %s', $like ) );
			}

			$conditions[] = '( ' . \implode( ' OR ', $search_conditions ) . ' )';
		}

		if ( \is_int( $input['customer_post_id'] ?? null ) ) {
			$conditions[] = AbilitiesHelper::has_contacts()
				? $this->get_customer_condition( (string) $wpdb->prepare( 'customer.post_id = %d', $input['customer_post_id'] ) )
				: '0 = 1';
		}

		$archived = \array_key_exists( 'archived', $input ) ? $input['archived'] : false;

		if ( \is_bool( $archived ) ) {
			$conditions[] = ( $archived ? 'EXISTS' : 'NOT EXISTS' ) . " ( SELECT 1 FROM $wpdb->postmeta AS archived_meta WHERE archived_meta.post_id = post.ID AND archived_meta.meta_key = '_orbis_archived_at' AND archived_meta.meta_value != '' )";
		}

		$orderby = \is_string( $input['orderby'] ?? null ) ? $input['orderby'] : 'created';

		$order = \is_string( $input['order'] ?? null ) ? $input['order'] : ( 'name' === $orderby ? 'asc' : 'desc' );

		$order = 'asc' === $order ? 'ASC' : 'DESC';

		$order_sql = match ( $orderby ) {
			'modified' => "post.post_modified $order, post.ID $order",
			'name'     => "post.post_title $order, post.ID $order",
			default    => "post.post_date $order, post.ID $order",
		};

		$per_page = \is_int( $input['per_page'] ?? null ) ? \max( 1, \min( 100, $input['per_page'] ) ) : 50;
		$page     = \is_int( $input['page'] ?? null ) ? \max( 1, $input['page'] ) : 1;
		$offset   = ( $page - 1 ) * $per_page;

		$where = \implode( ' AND ', $conditions );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The conditions and order are prepared above, the limit and offset are integers.
		$total = (int) $wpdb->get_var( "SELECT COUNT( post.ID ) FROM $wpdb->posts AS post WHERE $where;" );

		$post_ids = $wpdb->get_col( "SELECT post.ID FROM $wpdb->posts AS post WHERE $where ORDER BY $order_sql LIMIT $per_page OFFSET $offset;" );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$post_ids = \array_map( intval( ... ), $post_ids );

		\_prime_post_caches( $post_ids );

		return [
			'total'     => $total,
			'page'      => $page,
			'per_page'  => $per_page,
			'templates' => $this->format_templates( \array_filter( \array_map( \get_post( ... ), $post_ids ) ), true ),
		];
	}

	/**
	 * Get the SQL condition for the customer of a project template.
	 *
	 * Project templates have no row in the projects table, so the customer
	 * is found through the post meta.
	 *
	 * @param string $condition Prepared SQL condition on the `customer` table.
	 * @return string
	 */
	private function get_customer_condition( string $condition ): string {
		global $wpdb;

		/**
		 * WordPress database abstraction object.
		 *
		 * @var \wpdb $wpdb
		 */

		$contacts_table = \Pronamic\Orbis\Contacts\ContactsTable::get_table_name();

		return <<<SQL
			EXISTS (
				SELECT
					1
				FROM
					$wpdb->postmeta AS customer_meta
						INNER JOIN
					$contacts_table AS customer
							ON customer.id = CAST( customer_meta.meta_value AS UNSIGNED )
				WHERE
					customer_meta.post_id = post.ID
						AND
					customer_meta.meta_key = '_orbis_project_customer_id'
						AND
					$condition
			)
			SQL;
	}

	/**
	 * Get project template.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function get_template( mixed $input = [] ): array|WP_Error {
		$post = $this->get_template_post( \is_array( $input ) ? $input : [] );

		return $post instanceof WP_Error ? $post : $this->format_templates( [ $post ], false )[0];
	}

	/**
	 * Update project template.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function update_template( mixed $input = [] ): array|WP_Error {
		$input = \is_array( $input ) ? $input : [];

		$post = $this->get_template_post( $input );

		if ( $post instanceof WP_Error ) {
			return $post;
		}

		$comment = $this->project_updater->update( $post, 'orbis-projects/update-template', $input );

		if ( $comment instanceof WP_Error ) {
			return $comment;
		}

		$template = $this->get_template( [ 'post_id' => $post->ID ] );

		if ( $template instanceof WP_Error ) {
			return $template;
		}

		return [
			'template' => $template,
			'comment'  => $comment,
		];
	}

	/**
	 * Get the post of the project template in the input.
	 *
	 * @param array<mixed> $input Input with a post_id or url.
	 * @return WP_Post|WP_Error
	 */
	private function get_template_post( array $input ): WP_Post|WP_Error {
		$post_id = \is_int( $input['post_id'] ?? null ) ? $input['post_id'] : 0;
		$url     = \is_string( $input['url'] ?? null ) ? \trim( $input['url'] ) : '';

		if ( ( $post_id > 0 ) === ( '' !== $url ) ) {
			return new WP_Error(
				'orbis_projects_invalid_identifier',
				\__( 'Pass exactly one of post_id or url.', 'orbis-projects' ),
				[ 'status' => 400 ]
			);
		}

		$post = \get_post( '' === $url ? $post_id : AbilitiesHelper::get_post_id_by_url( $url, 'orbis_project_tmpl' ) );

		if (
			! $post instanceof WP_Post
				||
			'orbis_project_tmpl' !== $post->post_type
				||
			'publish' !== $post->post_status
				||
			! \current_user_can( 'read_post', $post->ID )
		) {
			return new WP_Error(
				'orbis_projects_template_not_found',
				/* translators: %s: post ID or URL */
				\sprintf( \__( 'Project template %s not found.', 'orbis-projects' ), '' === $url ? (string) $post_id : $url ),
				[ 'status' => 404 ]
			);
		}

		return $post;
	}

	/**
	 * Format project templates for ability output.
	 *
	 * @param WP_Post[] $posts   Posts.
	 * @param bool      $excerpt Whether to shorten the description to an excerpt and leave out the billing details.
	 * @return array<int, array<string, mixed>>
	 */
	private function format_templates( array $posts, bool $excerpt ): array {
		$customer_ids = [];

		foreach ( $posts as $post ) {
			$customer_ids[ $post->ID ] = (int) AbilitiesHelper::get_meta( $post->ID, '_orbis_project_customer_id' );
		}

		$customers = ProjectFields::get_customers( $customer_ids );

		$templates = [];

		foreach ( $posts as $post ) {
			$templates[] = $this->format_template( $post, $customers[ $customer_ids[ $post->ID ] ] ?? null, $excerpt );
		}

		return $templates;
	}

	/**
	 * Format project template for ability output.
	 *
	 * @param WP_Post                   $post     Post.
	 * @param array<string, mixed>|null $customer Customer.
	 * @param bool                      $excerpt  Whether to shorten the description to an excerpt and leave out the billing details.
	 * @return array<string, mixed>
	 */
	private function format_template( WP_Post $post, ?array $customer, bool $excerpt ): array {
		$archived   = null !== AbilitiesHelper::get_meta( $post->ID, '_orbis_archived_at' );
		$recurrence = AbilitiesHelper::get_meta( $post->ID, '_orbis_project_template_creation_date_modifier' );

		// The scheduler skips archived project templates and project templates without recurrence.
		$preview = ( $archived || null === $recurrence ) ? null : $this->project_scheduler->get_next_project_preview( $post->ID );

		$next_project = null === $preview ? null : [
			'name'       => $preview['title'],
			'start_date' => $preview['start_date']?->format( 'Y-m-d' ),
			'end_date'   => $preview['end_date']?->format( 'Y-m-d' ),
		];

		$data = [
			'_links'              => AbilitiesHelper::get_links(
				$post->ID,
				\__( 'Orbis page of this project template. Show this link to the user so they can open the project template directly.', 'orbis-projects' ),
				\__( 'WordPress admin page to edit this project template.', 'orbis-projects' )
			),
			'post_id'             => $post->ID,
			'name'                => $post->post_title,
			'content'             => $excerpt ? \wp_html_excerpt( \wp_strip_all_tags( $post->post_content ), 500, '…' ) : $post->post_content,
			'customer'            => $customer,
			'archived'            => $archived,
			'creation_date'       => AbilitiesHelper::get_meta( $post->ID, '_orbis_project_template_creation_date' ),
			'recurrence'          => $recurrence,
			'start_date_modifier' => AbilitiesHelper::get_meta( $post->ID, '_orbis_project_template_start_date_modifier' ),
			'end_date_modifier'   => AbilitiesHelper::get_meta( $post->ID, '_orbis_project_template_end_date_modifier' ),
			'next_project'        => $next_project,
			'available_seconds'   => (int) AbilitiesHelper::get_meta( $post->ID, '_orbis_project_seconds_available' ),
			'invoicable'          => BooleanHelper::from_mixed( AbilitiesHelper::get_meta( $post->ID, '_orbis_project_is_invoicable' ) ),
			'billing_method'      => AbilitiesHelper::get_meta( $post->ID, '_orbis_project_billing_method' ),
			'price'               => \current_user_can( 'read_orbis_project_price' ) ? AbilitiesHelper::get_meta( $post->ID, '_orbis_price' ) : null,
		];

		if ( ! $excerpt ) {
			$data += ProjectFields::get_details( $post->ID );
		}

		$data['created']       = $post->post_date;
		$data['modified']      = $post->post_modified;
		$data['comment_count'] = (int) $post->comment_count;

		return $data;
	}
}
