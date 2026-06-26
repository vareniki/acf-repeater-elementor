# AGENTS.md

This file provides guidance to Codex (Codex.ai/code) and other AI agents when working with the **ACF Repeater for Elementor Loops** plugin.

## Project Overview

This project is a WordPress plugin called **ACF Repeater for Elementor Loops** (slug: `acf-repeater-elementor`). Its core purpose is to extend the Elementor Pro / Pro Elements Loop Builder by adding two new data sources/skins to the **Loop Grid** and **Loop Carousel** widgets:
1. **ACF Repeater**: Iterates over rows of an Advanced Custom Fields (ACF) Repeater field.
2. **JSON Array**: Iterates over a custom JSON array structure (either raw string or dynamically fetched).

It solves the limitation in Elementor Pro where loop widgets can only query top-level WordPress objects (posts, terms, users, etc.) by bridging Elementor's Loop Builder query pipeline to custom arrays (ACF repeater rows and JSON data).

## Directory Structure

```
acf-repeater-elementor/
├── acf-repeater-elementor.php    # Main plugin entry point, performs bootstrap checks
├── readme.txt                     # WordPress readme metadata and documentation
└── includes/                      # Plugin logic and classes
    ├── class-plugin.php                     # Main plugin lifecycle and skin/tag registration
    ├── class-repeater-query.php             # Mock query wrapper that satisfies WP_Query requirements
    ├── class-subfield-resolver.php          # Hooks into ACF loading filters to serve subfield values
    ├── class-json-resolver.php              # Singleton managing current JSON row context
    ├── class-json-property-tag.php          # Dynamic tag to read property keys from JSON using dot-notation
    ├── class-skin-loop-acf-repeater.php     # Skin registration & query/render logic for ACF Repeaters
    ├── class-skin-loop-json.php             # Skin registration & query/render logic for JSON Arrays
    ├── class-template-editor-integration.php# Editor hooks to find repeaters and register enhanced tags
    ├── class-enhanced-acf-tag-base.php     # Trait for enhanced ACF dynamic tags
    # Enhanced ACF dynamic tag subclasses mapping to Elementor Pro's native ACF tags:
    ├── class-enhanced-acf-color.php
    ├── class-enhanced-acf-date-time.php
    ├── class-enhanced-acf-file.php
    ├── class-enhanced-acf-gallery.php
    ├── class-enhanced-acf-image.php
    ├── class-enhanced-acf-number.php
    ├── class-enhanced-acf-text.php
    └── class-enhanced-acf-url.php
```

## Key Modules & Architecture

### 1. Bootstrapping & Registration (`acf-repeater-elementor.php` & `class-plugin.php`)
- Checks for active plugins: **Elementor**, **Advanced Custom Fields Pro**, and **Elementor Pro / Pro Elements**.
- Registers custom loop skins for `loop-grid` and `loop-carousel` widgets via the `elementor/widget/loop-grid/skins_init` and `elementor/widget/loop-carousel/skins_init` hooks.
- Registers a new dynamic tags group called `acf_repeater`.

### 2. ACF Repeater Loop Skin (`class-skin-loop-acf-repeater.php`)
- Registers controls for choosing:
  - `acf_repeater_field`: Selected ACF Repeater field (grouped by field groups).
  - `acf_repeater_source`: `current_post`, `specific_post`, or `options_page`.
  - `acf_repeater_post_id`: The ID of the post/page (if `specific_post` is selected).
  - `acf_repeater_options_page`: Selected ACF Options Page slug (if `options_page` is selected).
- Implements `query_posts()` returning a custom `Repeater_Query` instance representing the size of the repeater array.
- Intercepts rendering within `render()` to start a subfield resolution loop:
  1. Calls `Subfield_Resolver::instance()->begin()` to load field configurations.
  2. Loops over each row index.
  3. Temporarily sets the current row index on the repeater field in ACF.
  4. Calls `render_loop_item()` for each row, restoring ACF context afterwards via `end()`.

### 3. Subfield & ACF Tag Resolution (`class-subfield-resolver.php` & Enhanced Tags)
- **`Subfield_Resolver`**: Hooks into the ACF filter `acf/pre_load_value` to intercept values queried during loop rendering. Since native Elementor ACF tags are designed for top-level fields, we rewrite them to load values correctly.
- **Enhanced Tags trait (`class-enhanced-acf-tag-base.php`)**:
  - Automatically detects when a Loop Item template is edited and injects repeater subfields into the key selection dropdown dropdown (formatted as `acf_repeater_subfield:{parent_key}:{subfield_name}`).
  - Resolves values dynamically during rendering using ACF's `get_sub_field()`.

### 4. JSON Array Loop Skin (`class-skin-loop-json.php` & `class-json-resolver.php`)
- Enables iterating over arbitrary JSON arrays.
- Implements a `json_data` control that accepts raw JSON or dynamic content.
- Tracks the active row in `Json_Resolver`.
- **`Json_Property_Tag` (`class-json-property-tag.php`)**:
  - Dynamically extracts values from the current JSON row array.
  - Supports nested arrays via dot notation (e.g. `nested.property.key`).
  - Supports image format wrappers so that Elementor image controls can parse URLs, attachment IDs, or image object arrays directly from JSON data.

## Guidelines for Modifying this Codebase

- **Elementor Pro Compatibility**: Subclasses in `includes/class-enhanced-acf-*.php` extend classes namespace `\ElementorPro\Modules\DynamicTags\ACF\Tags`. Ensure any modifications respect the parent signature of those classes.
- **ACF Hook Order**: `Subfield_Resolver` uses the filter `acf/pre_load_value` to bypass database lookups for subfields. Keep in mind that subfield queries inside loops must run within the `begin()` and `end()` resolver stack.
- **Loop Editor Preview**: Editor rendering must support fallback views when no data or rows exist, avoiding PHP notices or empty containers in Elementor's editor layout interface.
