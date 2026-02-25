# Template Data Structure

This directory contains the template definitions for the dreamSteps Installation Wizard.

## templates.json

The `templates.json` file defines all available template categories and templates in a structured JSON format.

### Structure

```json
{
  "categories": {
    "category_key": {
      "label": "Display name for the category",
      "description": "Description of the category",
      "templates": {
        "template_key": {
          "label": "Display name for the template",
          "description": "Description of what this template provides",
          "preview": "/path/to/preview/image.svg",
          "features": [
            "Feature 1",
            "Feature 2"
          ]
        }
      }
    }
  }
}
```

### Fields

- **category_key**: Machine name for the category (e.g., `blog`, `business`)
- **label**: Human-readable category name shown in the dropdown
- **description**: Category description for documentation
- **templates**: Object containing all templates in this category
- **template_key**: Machine name for the template (e.g., `personal_blog`)
- **preview**: Path to preview image (SVG recommended) or `null`
- **features**: Array of key features this template provides

### Adding New Templates

1. Add a new template to the appropriate category:

```json
"new_template": {
  "label": "My New Template",
  "description": "What this template does",
  "preview": "/modules/custom/dreamsteps_installer/templates/previews/new_template.svg",
  "features": [
    "Feature 1",
    "Feature 2"
  ]
}
```

2. Create the preview SVG file in `templates/previews/`

3. Update `TemplateSelectionForm::getTemplatesByCategory()` to include the new template

### Adding New Categories

1. Add a new category to the JSON:

```json
"new_category": {
  "label": "New Category Name",
  "description": "What types of sites this category is for",
  "templates": {
    "template_1": { ... }
  }
}
```

2. Update `TemplateSelectionForm::getTemplateCategories()` to include the new category

### Preview Images

Place SVG preview images in the `templates/previews/` directory. SVG is recommended for:
- Scalability
- Small file size
- Sharp rendering at any resolution

Naming convention: `{template_key}.svg`

Example: `personal_blog.svg`, `magazine.svg`

### Usage in Code

The form class provides helper methods to work with this data:

```php
// Load all template data
$data = $this->loadTemplateData();

// Get metadata for a specific template
$metadata = $this->getTemplateMetadata('blog', 'personal_blog');
// Returns: ['label' => '...', 'description' => '...', 'preview' => '...', 'features' => [...]]
```

### Future Enhancements

The JSON structure is designed to support future features:
- Template tags/filters
- Required modules per template
- Color schemes
- Layout configurations
- Demo content links
- Installation recipes per template
