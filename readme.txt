=== ACF Repeater for Elementor Loops ===
Contributors: web2times
Tags: elementor, elementor pro, acf, advanced custom fields, repeater, loop, loop grid, loop carousel
Requires at least: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds an "ACF Repeater" source to the Elementor Pro / Pro Elements Loop Grid & Loop Carousel widgets so you can iterate over ACF Repeater field rows.

== Description ==

This plugin extends the Elementor Pro (or Pro Elements) Loop Builder with a new data source: **ACF Repeater**. It lets you display each row of an ACF Repeater field as an item in a Loop Grid or Loop Carousel, using a standard Elementor Loop Item template.

**How it works**

1. Create a Loop Item template (Templates → Theme Builder → Loop Item → Posts) and design it using ACF dynamic tags. Instead of selecting a top-level field, select the repeater **subfield** you want to display (e.g. `subfield_name`).
2. Place a Loop Grid or Loop Carousel widget on a page.
3. In the widget's Query section, choose the **ACF Repeater** skin.
4. Select the repeater field and the source (current post, a specific post, or an options page).
5. The grid populates with one item per repeater row, and the ACF dynamic tags inside the template resolve each row's subfield values automatically.

> Note: the "ACF Repeater" source only appears in the Loop Grid / Loop Carousel widget. The Loop Item template itself is designed like any other loop item (using a normal source like Posts / Products); do **not** select ACF Repeater as the template's source type — that combination is unsupported and will break the template editor.

**Features**

* New "ACF Repeater" source/skin for Loop Grid and Loop Carousel.
* Source options: Current Post/Page, a Specific Post, or an ACF Options Page.
* Works with all ACF dynamic tags bundled in Elementor Pro (Text, Image, URL, Number, Gallery, File, Color, Date/Time).
* Supports the "Items Per Page" (posts_per_page) control and page-reload pagination.
* Compatible with Elementor Pro and the free Pro Elements fork.

== Requirements ==

* Elementor (free) installed and active.
* Elementor Pro **or** Pro Elements installed and active.
* Advanced Custom Fields Pro installed and active.

== Installation ==

1. Upload the `acf-repeater-elementor` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Make sure Elementor, Elementor Pro / Pro Elements, and ACF Pro are all active.

== Frequently Asked Questions ==

= The grid is empty. What should I check? =

Make sure the selected repeater field has at least one row on the source post (or options page). In the editor, the preview depends on the post you are editing — verify that post actually has repeater rows.

= Can I use nested repeaters? =

This first version supports a single level of repeater iteration. Subfields that are themselves repeaters will return their row array (you can display them with a nested Loop widget, or use a shortcode).

= Does AJAX "Load More" pagination work? =

Page-reload pagination works fully. AJAX "Load More" is best-effort; for large repeater datasets prefer page-reload pagination.

== Changelog ==

= 1.0.0 =
* Initial release. Adds the ACF Repeater skin to Loop Grid and Loop Carousel widgets with current post, specific post, and options page sources.
