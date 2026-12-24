<?php
/**
 * Archive project templates
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Projects
 */

namespace Pronamic\Orbis\Projects;

use Pronamic\WordPress\Money\Money;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $orbis_projects_plugin;

$can_read_price = \current_user_can( 'read_orbis_project_price' );

$date_format = (string) \get_option( 'date_format' );

\get_header();

?>
<div class="card">
	<?php \get_template_part( 'templates/search_form' ); ?>

	<?php if ( \have_posts() ) : ?>

		<div class="table-responsive">
			<table class="table table-striped table-condense table-hover">
				<thead>
					<tr>
						<th><?php \esc_html_e( 'Customer', 'orbis-projects' ); ?></th>
						<th><?php \esc_html_e( 'Project Template', 'orbis-projects' ); ?></th>

						<?php if ( $can_read_price ) : ?>

							<th><?php \esc_html_e( 'Price', 'orbis-projects' ); ?></th>

						<?php endif; ?>

						<th><?php \esc_html_e( 'Time', 'orbis-projects' ); ?></th>
						<th><?php \esc_html_e( 'Next Creation Date', 'orbis-projects' ); ?></th>
						<th><?php \esc_html_e( 'Recurrence', 'orbis-projects' ); ?></th>
						<th><span class="visually-hidden"><?php \esc_html_e( 'Actions', 'orbis-projects' ); ?></span></th>
					</tr>
				</thead>
				<tbody>
					<?php

					while ( \have_posts() ) :
						\the_post();

						$template_post_id = (int) \get_the_ID();

						$project_template = new Project( \get_post() );

						$is_archived = '' !== \get_post_meta( $template_post_id, '_orbis_archived_at', true );

						// Archived project templates no longer create projects.
						$next_project = $is_archived ? null : $orbis_projects_plugin->project_scheduler->get_next_project_preview( $template_post_id );

						?>

						<tr id="post-<?php \the_ID(); ?>" <?php \post_class(); ?>>
							<td>
								<?php

								if ( $project_template->has_customer() ) {
									\printf(
										'<a href="%s">%s</a>',
										\esc_url( (string) \get_permalink( $project_template->get_customer_post_id() ) ),
										\esc_html( $project_template->get_customer_name() )
									);
								}

								?>
							</td>
							<td>
								<a href="<?php \the_permalink(); ?>"><?php \the_title(); ?></a>

								<?php if ( $is_archived ) : ?>

									<span class="badge text-bg-secondary"><?php \esc_html_e( 'Archived', 'orbis-projects' ); ?></span>

								<?php endif; ?>

								<?php \get_template_part( 'templates/table-cell-comments' ); ?>
							</td>

							<?php if ( $can_read_price ) : ?>

								<td>
									<?php

									$price = $project_template->get_price();

									if ( ! empty( $price ) ) {
										$money = new Money( $price, 'EUR' );

										echo \esc_html( $money->format_i18n() );
									}

									?>
								</td>

							<?php endif; ?>

							<td class="project-time">
								<?php echo \esc_html( $project_template->get_available_time()?->format() ?? '' ); ?>
							</td>
							<td>
								<?php echo \esc_html( null === $next_project ? '' : (string) \wp_date( $date_format, $next_project['creation_date']->getTimestamp() ) ); ?>
							</td>
							<td>
								<?php echo \esc_html( (string) \get_post_meta( $template_post_id, '_orbis_project_template_creation_date_modifier', true ) ); ?>
							</td>
							<td>
								<?php \get_template_part( 'templates/table-cell-actions' ); ?>
							</td>
						</tr>

					<?php endwhile; ?>
				</tbody>
			</table>
		</div>

	<?php else : ?>

		<div class="card-body">
			<?php \get_template_part( 'templates/content-none' ); ?>
		</div>

	<?php endif; ?>
</div>

<?php

if ( \function_exists( 'orbis_content_nav' ) ) {
	\orbis_content_nav();
} else {
	\the_posts_pagination();
}

\get_footer();
