# Orbis Projects

## Custom capabilities

https://github.com/WordPress/WordPress-Coding-Standards/wiki/Customizable-sniff-properties#wordpresswpcapabilities-ensure-recognition-of-custom-capabilities

| Capability                     | Description                            |
| ------------------------------ | -------------------------------------- |
| `read_orbis_project_price`     | Allows user to view project price.     |
| `read_orbis_project_agreement` | Allows user to view project agreement. |
| `read_orbis_project_invoice`   | Allows user to view project invoice.   |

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
