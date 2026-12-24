<?php
/**
 * Project template schedule
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Projects
 */

namespace Pronamic\Orbis\Projects;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $orbis_projects_plugin;

$template_post_id = (int) \get_the_ID();

// Archived project templates no longer create projects.
$next_project = '' === \get_post_meta( $template_post_id, '_orbis_archived_at', true )
	? $orbis_projects_plugin->project_scheduler->get_next_project_preview( $template_post_id )
	: null;

$recurrence = (string) \get_post_meta( $template_post_id, '_orbis_project_template_creation_date_modifier', true );

$date_format = (string) \get_option( 'date_format' );
$format_date = static fn( $date ) => null === $date ? \__( 'N/A', 'orbis-projects' ) : (string) \wp_date( $date_format, $date->getTimestamp() );

?>
<div class="card mb-3">
	<div class="card-header"><?php \esc_html_e( 'Next Project', 'orbis-projects' ); ?></div>

	<div class="card-body">
		<dl>
			<dt><?php \esc_html_e( 'Recurrence', 'orbis-projects' ); ?></dt>
			<dd><?php echo \esc_html( '' === $recurrence ? \__( 'N/A', 'orbis-projects' ) : $recurrence ); ?></dd>

			<dt><?php \esc_html_e( 'Creation Date', 'orbis-projects' ); ?></dt>
			<dd><?php echo \esc_html( $format_date( $next_project['creation_date'] ?? null ) ); ?></dd>

			<?php if ( null !== $next_project ) : ?>

				<dt><?php \esc_html_e( 'Title', 'orbis-projects' ); ?></dt>
				<dd><?php echo \esc_html( $next_project['title'] ); ?></dd>

				<dt><?php \esc_html_e( 'Start Date', 'orbis-projects' ); ?></dt>
				<dd><?php echo \esc_html( $format_date( $next_project['start_date'] ) ); ?></dd>

				<dt><?php \esc_html_e( 'End Date', 'orbis-projects' ); ?></dt>
				<dd><?php echo \esc_html( $format_date( $next_project['end_date'] ) ); ?></dd>

			<?php endif; ?>
		</dl>
	</div>
</div>
