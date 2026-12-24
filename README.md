# Orbis Projects

## Custom capabilities

https://github.com/WordPress/WordPress-Coding-Standards/wiki/Customizable-sniff-properties#wordpresswpcapabilities-ensure-recognition-of-custom-capabilities

| Capability                     | Description                            |
| ------------------------------ | -------------------------------------- |
| `read_orbis_project_price`     | Allows user to view project price.     |
| `read_orbis_project_agreement` | Allows user to view project agreement. |
| `read_orbis_project_invoice`   | Allows user to view project invoice.   |

## Abilities

The plugin registers abilities for the WordPress Abilities API and adds them to the tools of the [Orbis MCP Server](https://github.com/pronamic/orbis-mcp-server).

| Ability | Description |
|---|---|
| `orbis-projects/search` | Search projects. |
| `orbis-projects/get` | A project with the full description and billing details. |
| `orbis-projects/create` | Create and publish a project. |
| `orbis-projects/create-from-template` | Create the next project of a project template now and move its schedule forward. |
| `orbis-projects/update` | Update the fields of a project that are passed. |
| `orbis-projects/search-templates` | Search project templates. |
| `orbis-projects/get-template` | A project template with its schedule and a preview of the next project. |
| `orbis-projects/create-template` | Create and publish a project template, optionally with a schedule. |
| `orbis-projects/update-template` | Update the fields of a project template that are passed. |

The create and update abilities require an `ai` input with the provider and model of the AI assistant and accept an optional `comment`. Every change is logged as a comment on the project or template and in a revision, both with the AI provider and model as meta (`_orbis_ability_name`, `_orbis_ai_*`). The attribution is not stored on the project template itself, because its meta is copied to the created projects. Changed prices and hourly rates are logged without the amounts, since the comments are visible for users without the `read_orbis_project_price` capability.

The invoice administration (invoiced, billed to and final invoice number) can not be changed through abilities.

## Revisions

The details of projects and project templates are stored as meta in the revisions, also for changes in the WordPress admin, and are restored with them. Left out on purpose:

- The invoice administration, because restoring a revision would undo what was registered when invoicing.
- The next creation date of project templates, because restoring an old date would create projects again.

Revisions from before the details were kept have no details, restoring them only restores the title and content.

## Templates

The plugin ships single and archive templates for projects (`orbis_project`) and project templates (`orbis_project_tmpl`), modelled after `single-orbis_project.php` and `archive-orbis_project.php` of the Orbis 5 theme. They are used unless the theme has a template with the same name.

| Template | Shown on | Content |
|---|---|---|
| `templates/archive-orbis_project.php` | Projects archive | Table with customer, project, price, time and actions |
| `templates/single-orbis_project.php` | Single project | Layout with description, sections, comments, status, details and involved persons |
| `templates/project-sections.php` | Single project | Tabs from the `orbis_project_sections` filter, the active tab is taken from the `tabs` rewrite endpoint |
| `templates/archive-orbis_project_tmpl.php` | Project templates archive | Table with customer, project template, price, time, next creation date, recurrence and actions |
| `templates/single-orbis_project_tmpl.php` | Single project template | Layout with description, comments, budget, next project, details and involved persons |
| `templates/project-template-schedule.php` | Single project template | Recurrence and a preview of the next project |
| `templates/project-persons.php` | Single project and project template | Persons connected via `orbis_projects_to_persons` |
| `templates/search-form-advanced.php` | Projects archive | Advanced search on customer and invoice number, through the `get_template_part_templates/filter_advanced` action of the theme search form |
| `templates/customer-projects.php` | Single organization and person | Projects of the customer (an Orbis contact), as a tab through the `orbis_organization_sections` filter and as a card through the `orbis_after_main_content` action on persons |

Other plugins can add content to the single template with the `orbis_before_main_content`, `orbis_after_main_content`, `orbis_before_side_content` and `orbis_after_side_content` actions.
