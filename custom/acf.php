<?php
/**
 * ACF Customizations.
 **/
function wicket_acf_init()
{
    // Check function exists.
    if (function_exists('acf_add_options_page')) {
        $parent = acf_add_options_page([
            /* translators: Admin page title for the theme options. */
            'page_title' => _x('Options', 'label', 'wicket-theme'),
            'redirect'   => true,
            'position'   => '75',
            'icon_url'   => 'dashicons-screenoptions',
        ]);

        acf_add_options_page([
            'page_title'  => _x('Global Settings', 'label', 'wicket-theme'),
            /* translators: Admin submenu title: global theme settings. */
            'menu_title'  => _x('Global', 'label', 'wicket-theme'),
            'parent_slug' => $parent['menu_slug'],
        ]);
        acf_add_options_page([
            'page_title'  => _x('Header Settings', 'label', 'wicket-theme'),
            /* translators: Admin submenu title: site header settings. */
            'menu_title'  => _x('Header', 'label', 'wicket-theme'),
            'parent_slug' => $parent['menu_slug'],
        ]);
        acf_add_options_page([
            'page_title'  => _x('Footer Settings', 'label', 'wicket-theme'),
            /* translators: Admin submenu title: site footer settings. */
            'menu_title'  => _x('Footer', 'label', 'wicket-theme'),
            'parent_slug' => $parent['menu_slug'],
        ]);
        acf_add_options_page([
            'page_title'  => _x('Global Search Settings', 'label', 'wicket-theme'),
            'menu_title'  => _x('Global Search', 'label', 'wicket-theme'),
            'parent_slug' => $parent['menu_slug'],
        ]);
        acf_add_options_page([
            'page_title'  => _x('Theme Styling', 'label', 'wicket-theme'),
            'menu_title'  => _x('Theme Styling', 'label', 'wicket-theme'),
            'parent_slug' => $parent['menu_slug'],
        ]);
    }
}
add_action('acf/init', 'wicket_acf_init');

// Disable Options Page UI functionality
add_filter('acf/settings/enable_options_pages_ui', '__return_false');

// Don't output empty message on blocks
add_filter('acf/blocks/no_fields_assigned_message', '__return_empty_string');

// Resets row index starting number to 0
add_filter('acf/settings/row_index_offset', '__return_zero');

/**
 * Keys of the ACF fields shipped in the parent theme's acf-json folder.
 *
 * @return array<string, true>
 */
function wicket_acf_theme_field_keys(): array
{
    static $keys = null;
    if ($keys !== null) {
        return $keys;
    }

    $keys = [];
    $collect = function (array $fields) use (&$collect, &$keys): void {
        foreach ($fields as $field) {
            if (!empty($field['key'])) {
                $keys[$field['key']] = true;
            }
            $collect($field['sub_fields'] ?? []);
            foreach ($field['layouts'] ?? [] as $layout) {
                $collect($layout['sub_fields'] ?? []);
            }
        }
    };

    foreach (glob(get_template_directory() . '/acf-json/*.json') ?: [] as $file) {
        $group = json_decode((string) file_get_contents($file), true);
        if (is_array($group)) {
            $collect($group['fields'] ?? []);
        }
    }

    return $keys;
}

/**
 * Short strings (1 to 3 words) get a context; full sentences do not.
 * Keep in sync with .ci/acf-i18n-strings.php.
 */
function wicket_acf_translate_text(string $text, string $context): string
{
    // The .pot and .po keys use LF; an ACF value saved with CRLF would never match them.
    $text = str_replace("\r\n", "\n", $text);
    $plain = preg_replace(['#<[^>]+>#', '#%(\d+\$)?[sdfu]#', '#&[a-z]+;#'], ' ', $text);

    return preg_match_all("/[\p{L}\p{N}][\p{L}\p{N}'’.-]*/u", $plain) <= 3
        ? _x($text, $context, 'wicket-theme')
        : __($text, 'wicket-theme');
}

/**
 * Translate the theme's own ACF fields only; ACF's l10n_textdomain setting is site-wide.
 * The .pot picks these strings up from languages/acf-strings.php.
 */
function wicket_acf_translate_theme_field($field)
{
    if (!is_array($field) || empty($field['key']) || !isset(wicket_acf_theme_field_keys()[$field['key']])) {
        return $field;
    }

    foreach (['label' => 'label', 'instructions' => 'help text', 'placeholder' => 'field placeholder', 'prepend' => 'field affix', 'append' => 'field affix', 'message' => 'help text', 'button_label' => 'button label', 'ui_on_text' => 'label', 'ui_off_text' => 'label'] as $setting => $context) {
        if (!empty($field[$setting]) && is_string($field[$setting])) {
            $field[$setting] = wicket_acf_translate_text($field[$setting], $context);
        }
    }

    if (!empty($field['choices']) && is_array($field['choices'])) {
        foreach ($field['choices'] as $value => $label) {
            if (is_string($label) && $label !== '') {
                $field['choices'][$value] = wicket_acf_translate_text($label, 'label');
            }
        }
    }

    return $field;
}
add_filter('acf/prepare_field', 'wicket_acf_translate_theme_field');

function wicket_acf_prepare_copyright_field($field)
{
    $field['prepend'] = '© ' . date('Y');
    if ($field['value'] === '') {
        $field['value'] = get_bloginfo('name');
    }

    return $field;
}
add_filter('acf/prepare_field/key=field_651ad74e60f09', 'wicket_acf_prepare_copyright_field');

function wicket_acf_load_footer_menu_field_choices($field)
{
    $field['choices'] = [];
    $menus = get_terms('nav_menu', ['hide_empty' => true]);

    if (is_array($menus)) {
        $field['choices'][0] = _x('-- Select Menu --', 'label', 'wicket-theme');
        foreach ($menus as $menu) {
            $field['choices'][$menu->term_id] = $menu->name;
        }
    }

    return $field;
}
add_filter('acf/load_field/key=field_65203a1fff220', 'wicket_acf_load_footer_menu_field_choices');

// Add ACF field for selecting post types
function wicket_acf_load_post_types_field_choices($field)
{
    $field['choices'] = [];
    $post_types = get_post_types(['public' => true], 'objects');

    if (is_array($post_types)) {
        $field['choices'][0] = _x('-- Select Post Type --', 'label', 'wicket-theme');
        foreach ($post_types as $post_type) {
            $field['choices'][$post_type->name] = $post_type->label;
        }
    }

    return $field;
}
add_filter('acf/load_field/key=field_65c2245631b3e', 'wicket_acf_load_post_types_field_choices');
add_filter('acf/load_field/key=field_6602a59e4176f', 'wicket_acf_load_post_types_field_choices');

// Add ACF field for selecting taxonomies
function wicket_acf_load_taxonomies_field_choices($field)
{
    $field['choices'] = [];
    $taxonomies = get_taxonomies(['public' => true], 'objects');

    // Add WooCommerce product attributes
    if (class_exists('WooCommerce')) {
        $attributes = wc_get_attribute_taxonomies();
        if (is_array($attributes)) {
            foreach ($attributes as $attribute) {
                $taxonomies[] = (object) [
                    'name' => 'pa_' . $attribute->attribute_name,
                    'label' => $attribute->attribute_label,
                ];
            }
        }
    }

    if (is_array($taxonomies)) {
        $field['choices'][0] = _x('-- Select Taxonomy --', 'label', 'wicket-theme');
        foreach ($taxonomies as $taxonomy) {
            $field['choices'][$taxonomy->name] = $taxonomy->label;
        }
    }

    return $field;
}
add_filter('acf/load_field/key=field_6602a771ef4a9', 'wicket_acf_load_taxonomies_field_choices');
add_filter('acf/load_field/key=field_67727460a5358', 'wicket_acf_load_taxonomies_field_choices');

// Add ACF field for selecting taxonomy terms
function wicket_acf_load_taxonomy_terms_field_choices($field)
{
    $field['choices'] = [];
    $taxonomies = get_taxonomies(['public' => true], 'objects');
    if (is_array($taxonomies)) {
        $field['choices']['0'] = _x('-- Select Taxonomy Term --', 'label', 'wicket-theme');
        foreach ($taxonomies as $taxonomy) {
            $terms = get_terms($taxonomy->name, ['hide_empty' => false]);
            if (is_array($terms)) {
                foreach ($terms as $term) {
                    $field['choices'][$term->term_id] = $taxonomy->label . ' -> ' . $term->name;
                }
            }
        }
    }

    return $field;
}
add_filter('acf/load_field/key=field_660be4668327f', 'wicket_acf_load_taxonomy_terms_field_choices');

// Add image preview to ACF featured image field
function wicket_acf_prepare_featured_image_field($field)
{
    $post_id = get_the_ID();
    $featured_image_id = get_post_thumbnail_id($post_id);
    if ($featured_image_id) {
        $featured_image_url = wp_get_attachment_image_url($featured_image_id, 'thumbnail');

        $image_classes = ['banner__image-preview', 'mt-4', 'w-10'];
        if ($field['value'] === 'featured-image') {
            $image_classes[] = 'block';
        } else {
            $image_classes[] = 'hidden';
        }

        echo '<img class="' . implode(' ', $image_classes) . '" src="' . $featured_image_url . '" alt="' . esc_attr_x('Featured Image', 'accessibility label', 'wicket-theme') . '">';
    }
    // Add script to remove the "Add Image" button
    ?>
	<script>		const imageFieldWrapper = document.getElementsByClassName('banner__image-field'); const imageField = imageFieldWrapper[0].querySelector('select'); const imagePreview = document.querySelector('.banner__image-preview'); imageField.addEventListener('change', function () { imagePreview.style.display = this.value === 'featured-image' ? 'block' : 'none'; });</script>
	<?php
}
add_filter('acf/render_field/key=field_65aa70754a630', 'wicket_acf_prepare_featured_image_field');
