<?php
/**
 * Loads theme setup, asset enqueueing, customizer, and the project list post type
 */

if (!defined('ABSPATH')) {
    exit;
}

const SIMPLE_PROJECTS_THEME_VERSION = '1.0.0';

const SIMPLE_PROJECT_CPT = 'simple_project';
const SIMPLE_PROJECT_NONCE_ACTION = 'simple_project_save';
const SIMPLE_PROJECT_NONCE_FIELD = 'simple_project_nonce';
const SIMPLE_PROJECT_META_BLURB = '_simple_project_blurb';
const SIMPLE_PROJECT_META_DESC = '_simple_project_description';
const SIMPLE_PROJECT_META_ICON = '_simple_project_icon';
const SIMPLE_PROJECT_META_URL = '_simple_project_live_url';
const SIMPLE_PROJECT_META_PINNED = '_simple_project_pinned';
const SIMPLE_PROJECT_DEFAULT_ICON = 'fa-solid fa-palette';
const SIMPLE_PROJECT_PINNED_ICON = 'fa-solid fa-thumbtack';

/**
 * Registers the `simple_project`
 */
function simple_projects_register_project_content_types(): void
{
    register_post_type(SIMPLE_PROJECT_CPT, [
        'label' => __('Projects', 'simple-projects'),
        'labels' => [
            'name' => __('Projects', 'simple-projects'),
            'singular_name' => __('Project', 'simple-projects'),
            'add_new_item' => __('Add New Project', 'simple-projects'),
            'edit_item' => __('Edit Project', 'simple-projects'),
        ],
        'public' => true,
        'publicly_queryable' => false,
        'show_in_rest' => true,
        'has_archive' => false,
        'exclude_from_search' => true,
        'menu_icon' => 'dashicons-hammer',
        'supports' => ['title'],
        'rewrite' => false,
        'capability_type' => 'post',
    ]);

}
add_action('init', 'simple_projects_register_project_content_types');

/**
 * Registers the project post meta fields and exposes them to REST.
 */
function simple_projects_register_project_meta(): void
{
    $meta_keys = [
        SIMPLE_PROJECT_META_BLURB => 'sanitize_text_field',
        SIMPLE_PROJECT_META_DESC => 'sanitize_text_field',
        SIMPLE_PROJECT_META_ICON => 'simple_projects_normalize_icon_class',
        SIMPLE_PROJECT_META_URL => 'esc_url_raw',
        SIMPLE_PROJECT_META_PINNED => 'sanitize_text_field',
    ];

    foreach ($meta_keys as $meta_key => $sanitize_callback) {
        register_post_meta(SIMPLE_PROJECT_CPT, $meta_key, [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'sanitize_callback' => $sanitize_callback,
            'auth_callback' => fn (): bool => current_user_can('edit_posts'),
        ]);
    }
}
add_action('init', 'simple_projects_register_project_meta');

/**
 * Clean up the header
 */
function simple_projects_cleanup_header() : void {
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
	remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
	remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );
	remove_filter( 'wp_robots', 'wp_robots_max_image_preview_large' );
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action('wp_head', 'wp_generator');
	remove_action ('wp_head', 'rsd_link');
	remove_action( 'wp_head', 'wp_shortlink_wp_head');
	remove_action('wp_head', 'rest_output_link_wp_head', 10);
	remove_action('template_redirect', 'rest_output_link_header', 11, 0);
	add_filter( 'xmlrpc_enabled', '__return_false' );
	add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );
	add_filter( 'wp_speculation_rules_configuration', '__return_null' );
}

add_action('init', 'simple_projects_cleanup_header');

/**
 * Redirects every request the theme has no template for to the index.
 */
function simple_projects_redirect_404() {
    if ( is_front_page() || is_home() ) {
        return;
    }

    if ( is_404() || is_singular() || is_feed() ) {
        wp_safe_redirect( home_url(), 302 );
        exit;
    }
}

add_action( 'template_redirect', 'simple_projects_redirect_404' );

/**
 * Adds the "Project Details" metabox to the `simple_project` edit screen.
 */
function simple_projects_register_project_metabox(): void
{
    add_meta_box(
        'simple_project_details',
        __('Project Details', 'simple-projects'),
        'simple_projects_render_project_metabox',
        SIMPLE_PROJECT_CPT,
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'simple_projects_register_project_metabox');

/**
 * Renders the project details metabox markup.
 */
function simple_projects_render_project_metabox(WP_Post $post): void
{
    wp_nonce_field(SIMPLE_PROJECT_NONCE_ACTION, SIMPLE_PROJECT_NONCE_FIELD);

    $blurb = get_post_meta($post->ID, SIMPLE_PROJECT_META_BLURB, true);
    $description = get_post_meta($post->ID, SIMPLE_PROJECT_META_DESC, true);
    $icon = get_post_meta($post->ID, SIMPLE_PROJECT_META_ICON, true);
    $live_url = get_post_meta($post->ID, SIMPLE_PROJECT_META_URL, true);
    $pinned = get_post_meta($post->ID, SIMPLE_PROJECT_META_PINNED, true);

    ?>
    <p>
      <label for="simple_project_blurb"><strong><?php esc_html_e('Blurb', 'simple-projects'); ?></strong></label><br />
      <input type="text" id="simple_project_blurb" name="simple_project_blurb"
        value="<?php echo esc_attr($blurb); ?>"
        placeholder="<?php esc_attr_e('Built with Tailwind and the REST API', 'simple-projects'); ?>"
        style="width:100%;margin-top:6px;" />
      <span class="description"><?php esc_html_e('Small grey line under the title.', 'simple-projects'); ?></span>
    </p>
    <p>
      <label for="simple_project_description"><strong><?php esc_html_e('Description', 'simple-projects'); ?></strong></label><br />
      <input type="text" id="simple_project_description" name="simple_project_description"
        value="<?php echo esc_attr($description); ?>"
        placeholder="<?php esc_attr_e('A WordPress Theme for Galleries and Videos', 'simple-projects'); ?>"
        style="width:100%;margin-top:6px;" />
      <span class="description"><?php esc_html_e('Shown after — next to the title.', 'simple-projects'); ?></span>
    </p>
    <p class="simple_projects_field">
      <label class="simple_projects_field-label" for="simple_project_icon"><strong><?php esc_html_e('Font Awesome Icon', 'simple-projects'); ?></strong></label>
      <span class="simple_projects_field-row">
        <span class="simple_projects_input-wrap<?php echo $icon ? ' simple_projects_has-icon' : ''; ?>">
          <i class="simple_projects_input-icon <?php echo esc_attr(simple_projects_normalize_icon_class($icon)); ?>" aria-hidden="true"></i>
          <input type="text" id="simple_project_icon" name="simple_project_icon"
            value="<?php echo esc_attr($icon); ?>"
            placeholder="<?php esc_attr_e('No icon selected', 'simple-projects'); ?>"
            class="simple_projects_icon-input" readonly />
        </span>
        <button type="button" class="button button-primary simple_projects_open-picker"><?php esc_html_e('Pick', 'simple-projects'); ?></button>
        <button type="button" class="button simple_projects_clear-icon"><?php esc_html_e('Clear', 'simple-projects'); ?></button>
      </span>
      <span class="description"><?php esc_html_e('Shown in the badge beside the project title. Leave empty for the default palette icon.', 'simple-projects'); ?></span>
    </p>
    <p>
      <label for="simple_project_live_url"><strong><?php esc_html_e('Live URL', 'simple-projects'); ?></strong></label><br />
      <input type="url" id="simple_project_live_url" name="simple_project_live_url"
        value="<?php echo esc_attr($live_url); ?>"
        placeholder="<?php esc_attr_e('https://example.com', 'simple-projects'); ?>"
        style="width:100%;margin-top:6px;" />
      <span class="description"><?php esc_html_e('Optional. If left blank, the title is shown without a link.', 'simple-projects'); ?></span>
    </p>
    <p>
      <label for="simple_project_pinned">
        <input type="checkbox" id="simple_project_pinned" name="simple_project_pinned" value="1"
          <?php checked($pinned, '1'); ?> />
        <strong><?php esc_html_e('Pin to top', 'simple-projects'); ?></strong>
      </label><br />
      <span class="description"><?php esc_html_e('Pinned projects are listed above the rest, newest first, and show a thumbtack icon.', 'simple-projects'); ?></span>
    </p>
    <?php
}

/**
 * Saves the project details metabox field values as post meta.
 */
function simple_projects_save_project_metabox(int $post_id, WP_Post $post): void
{
    if (
        !isset($_POST[SIMPLE_PROJECT_NONCE_FIELD]) ||
        !wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST[SIMPLE_PROJECT_NONCE_FIELD])),
            SIMPLE_PROJECT_NONCE_ACTION
        )
    ) {
        return;
    }

    if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($post_id)) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $text_fields = [
        'simple_project_blurb' => SIMPLE_PROJECT_META_BLURB,
        'simple_project_description' => SIMPLE_PROJECT_META_DESC,
    ];

    foreach ($text_fields as $post_key => $meta_key) {
        if (isset($_POST[$post_key])) {
            update_post_meta(
                $post_id,
                $meta_key,
                sanitize_text_field(wp_unslash($_POST[$post_key]))
            );
        }
    }

    if (isset($_POST['simple_project_icon'])) {
        $icon_class = simple_projects_normalize_icon_class(wp_unslash($_POST['simple_project_icon']));

        if ($icon_class === '') {
            delete_post_meta($post_id, SIMPLE_PROJECT_META_ICON);
        } else {
            update_post_meta($post_id, SIMPLE_PROJECT_META_ICON, $icon_class);
        }
    }

    if (isset($_POST['simple_project_live_url'])) {
        update_post_meta(
            $post_id,
            SIMPLE_PROJECT_META_URL,
            esc_url_raw(wp_unslash($_POST['simple_project_live_url']))
        );
    }

    if (isset($_POST['simple_project_pinned'])) {
        update_post_meta($post_id, SIMPLE_PROJECT_META_PINNED, '1');
    } else {
        delete_post_meta($post_id, SIMPLE_PROJECT_META_PINNED);
    }
}
add_action('save_post_' . SIMPLE_PROJECT_CPT, 'simple_projects_save_project_metabox', 10, 2);

/**
 * Reduces a picked value to a safe Font Awesome class list.
 */
function simple_projects_sanitize_icon_class($value): string
{
    $value = is_string($value) ? $value : '';
    $value = preg_replace('/[^A-Za-z0-9 _-]/', '', $value);
    $value = preg_replace('/\s+/', ' ', $value);

    return sanitize_text_field(trim($value));
}

/**
 * Returns a render ready Font Awesome class string.
 */
function simple_projects_normalize_icon_class($value): string
{
    $icon = simple_projects_sanitize_icon_class($value);

    if ($icon === '') {
        return '';
    }

    $styles = [
        'fa',
        'fas',
        'far',
        'fab',
        'fal',
        'fad',
        'fa-solid',
        'fa-regular',
        'fa-brands',
        'fa-light',
        'fa-thin',
        'fa-duotone',
    ];

    if (!array_intersect($styles, explode(' ', $icon))) {
        $icon = 'fa-solid ' . $icon;
    }

    return $icon;
}

/**
 * Whether the current admin screen is editing a project.
 */
function simple_projects_is_project_edit_screen(): bool
{
    if (!function_exists('get_current_screen')) {
        return false;
    }

    $screen = get_current_screen();

    return $screen instanceof WP_Screen && $screen->post_type === SIMPLE_PROJECT_CPT;
}

/**
 * Loads the icon picker assets on the project edit screens only.
 */
function simple_projects_enqueue_icon_picker_assets(string $hook): void
{
    if (($hook !== 'post.php' && $hook !== 'post-new.php') || !simple_projects_is_project_edit_screen()) {
        return;
    }

    $picker_css_path = get_theme_file_path('assets/css/icon-picker.css');
    $picker_js_path = get_theme_file_path('assets/js/icon-picker.js');

    wp_enqueue_style(
        'simple-projects-font-awesome',
        'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css',
        [],
        '6.7.2'
    );

    wp_enqueue_style(
        'simple-projects-icon-picker',
        get_theme_file_uri('assets/css/icon-picker.css'),
        ['simple-projects-font-awesome'],
        file_exists($picker_css_path) ? (string) filemtime($picker_css_path) : SIMPLE_PROJECTS_THEME_VERSION
    );

    wp_enqueue_script(
        'simple-projects-icon-picker',
        get_theme_file_uri('assets/js/icon-picker.js'),
        ['jquery'],
        file_exists($picker_js_path) ? (string) filemtime($picker_js_path) : SIMPLE_PROJECTS_THEME_VERSION,
        true
    );

    wp_localize_script(
        'simple-projects-icon-picker',
        'simpleProjectsIconPicker',
        [
            'i18n' => [
                'noResults' => esc_html__('No icons found.', 'simple-projects'),
            ],
        ]
    );
}
add_action('admin_enqueue_scripts', 'simple_projects_enqueue_icon_picker_assets');

/**
 * Prints the icon picker modal in the footer of the project edit screens.
 */
function simple_projects_render_icon_picker_modal(): void
{
    if (!simple_projects_is_project_edit_screen()) {
        return;
    }
    ?>
    <div id="simple_projects_icon-picker-modal" class="simple_projects_modal-overlay" style="display:none;">
      <div class="simple_projects_modal-box">
        <div class="simple_projects_modal-header">
          <h3><?php esc_html_e('Select Icon', 'simple-projects'); ?></h3>
          <button type="button" class="simple_projects_modal-close" aria-label="<?php esc_attr_e('Close', 'simple-projects'); ?>">&times;</button>
        </div>
        <div class="simple_projects_modal-search">
          <input type="text" id="simple_projects_icon-search-input" placeholder="<?php esc_attr_e('Search icons... (e.g. film, code, rocket)', 'simple-projects'); ?>" />
        </div>
        <div class="simple_projects_modal-body">
          <div id="simple_projects_icon-grid" class="simple_projects_icon-grid"></div>
        </div>
      </div>
    </div>
    <?php
}
add_action('admin_footer-post.php', 'simple_projects_render_icon_picker_modal');
add_action('admin_footer-post-new.php', 'simple_projects_render_icon_picker_modal');

/**
 * Returns the Font Awesome icon class for a project post, falling back
 * to a default icon when none is set.
 */
function simple_projects_get_project_icon(int $post_id): string
{
    $icon = get_post_meta($post_id, SIMPLE_PROJECT_META_ICON, true);

    return $icon !== '' ? $icon : SIMPLE_PROJECT_DEFAULT_ICON;
}

/**
 * Points the main front page query at the project list
 */
function simple_projects_set_project_list_query(WP_Query $query): void
{
    if (is_admin() || !$query->is_main_query() || !$query->is_home()) {
        return;
    }

    $query->set('post_type', SIMPLE_PROJECT_CPT);
    $query->set('post_status', 'publish');
    $query->set('posts_per_page', simple_projects_get_project_limit());
    $query->set('orderby', 'date');
    $query->set('order', 'DESC');
    $query->set('ignore_sticky_posts', true);
    $query->set('no_found_rows', true);
}
add_action('pre_get_posts', 'simple_projects_set_project_list_query');

/**
 * Floats pinned projects to the top of the front page list
 */
function simple_projects_sort_pinned_projects(array $posts, WP_Query $query): array
{
    if (is_admin() || !$query->is_main_query() || !$query->is_home() || count($posts) < 2) {
        return $posts;
    }

    update_meta_cache('post', wp_list_pluck($posts, 'ID'));

    $pinned = [];
    $unpinned = [];

    foreach ($posts as $post) {
        if (get_post_meta($post->ID, SIMPLE_PROJECT_META_PINNED, true)) {
            $pinned[] = $post;
        } else {
            $unpinned[] = $post;
        }
    }

    return array_merge($pinned, $unpinned);
}
add_filter('the_posts', 'simple_projects_sort_pinned_projects', 10, 2);

/**
 * Whether any project in the rendered list is pinned.
 */
function simple_projects_project_list_has_pinned(): bool
{
    static $has_pinned = [];

    global $wp_query;

    $posts = $wp_query instanceof WP_Query ? $wp_query->posts : [];
    $cache_key = implode(',', wp_list_pluck($posts, 'ID'));

    if (isset($has_pinned[$cache_key])) {
        return $has_pinned[$cache_key];
    }

    $has_pinned[$cache_key] = false;

    foreach ($posts as $post) {
        if (get_post_meta($post->ID, SIMPLE_PROJECT_META_PINNED, true)) {
            $has_pinned[$cache_key] = true;
            break;
        }
    }

    return $has_pinned[$cache_key];
}

/**
 * Redirects search requests to the front page. The theme is a single page with
 * no search form, so a search route has nothing to render.
 */
function simple_projects_redirect_search_requests(): void
{
    if (is_search() && !is_admin()) {
        wp_safe_redirect(home_url('/'), 302);
        exit;
    }
}
add_action('template_redirect', 'simple_projects_redirect_search_requests');

function simple_projects_get_default_avatar_url(): string
{
    return get_theme_file_uri(SIMPLE_PROJECTS_DEFAULT_AVATAR_PATH);
}

/**
 * Registers theme support features.
 */
function simple_projects_theme_setup(): void
{
    load_theme_textdomain('simple-projects', get_template_directory() . '/languages');
    add_theme_support('title-tag');
    add_theme_support('html5', [
        'search-form',
        'comment-form',
        'comment-list',
        'gallery',
        'caption',
    ]);
}
add_action('after_setup_theme', 'simple_projects_theme_setup');

/**
 * Enqueues theme stylesheets and web fonts.
 */
function simple_projects_enqueue_assets(): void
{
    wp_dequeue_style( 'wp-block-library' );
    wp_dequeue_style( 'classic-theme-styles' );

   $simple_projects_css_path = get_template_directory() . '/assets/css/theme.css';
    $simple_projects_css_version = file_exists($simple_projects_css_path)
        ? (string) filemtime($simple_projects_css_path)
        : SIMPLE_PROJECTS_THEME_VERSION;

    wp_enqueue_style(
        'simple-projects-app',
        get_template_directory_uri() . '/assets/css/theme.css',
        [],
        $simple_projects_css_version
    );

    if (is_home() || is_front_page()) {
        wp_enqueue_style(
            'font-awesome',
            'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css',
            [],
            '6.7.2'
        );
    }

    wp_enqueue_style(
        'bricolage-grotesque',
        'https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&display=swap',
        [],
        null
    );
}
add_action('wp_enqueue_scripts', 'simple_projects_enqueue_assets');

const SIMPLE_PROJECTS_DEFAULT_AVATAR_PATH = '/assets/img/avatar-placeholder.png';
const SIMPLE_PROJECTS_DEFAULT_HEADING_TEXT = "Hey, I'm Your Name";
const SIMPLE_PROJECTS_DEFAULT_BLURB_ONE = 'Web Developer';
const SIMPLE_PROJECTS_DEFAULT_BLURB_TWO = 'A short line about the work you do.';
const SIMPLE_PROJECTS_DEFAULT_BLURB_THREE = 'Currently working on a few side projects.';
const SIMPLE_PROJECTS_DEFAULT_CTA_PRIMARY_TEXT = 'Work With Me';
const SIMPLE_PROJECTS_DEFAULT_CTA_PRIMARY_URL = '#';
const SIMPLE_PROJECTS_DEFAULT_CTA_SECONDARY_TEXT = 'Follow on Github';
const SIMPLE_PROJECTS_DEFAULT_CTA_SECONDARY_URL = 'https://github.com/';
const SIMPLE_PROJECTS_DEFAULT_FOOTER_TEXT = 'If you have any questions or if you want to turn your idea into a product feel free to drop me a line at';
const SIMPLE_PROJECTS_DEFAULT_FOOTER_EMAIL = 'you@example.com';
const SIMPLE_PROJECTS_DEFAULT_PROJECT_LIMIT = 100;
const SIMPLE_PROJECTS_PROJECT_LIMIT_MAX = 500;

/**
 * Returns a theme mod value, or null if unset/explicitly blank.
 */
function simple_projects_get_mod_or_null(string $key, string $default): ?string
{
    $value = get_theme_mod($key, $default);

    return $value !== '' ? $value : null;
}

/**
 * Alters a project list limit to a whole number between 1 and the ceiling,
 * falling back to the default
 */
function simple_projects_sanitize_project_limit($value): int
{
    $limit = (int) $value;

    if ($limit < 1) {
        return SIMPLE_PROJECTS_DEFAULT_PROJECT_LIMIT;
    }

    return min($limit, SIMPLE_PROJECTS_PROJECT_LIMIT_MAX);
}

/**
 * Returns the number of projects the front page lists.
 */
function simple_projects_get_project_limit(): int
{
    return simple_projects_sanitize_project_limit(
        get_theme_mod('simple_projects_project_limit', SIMPLE_PROJECTS_DEFAULT_PROJECT_LIMIT)
    );
}

/**
 * Registers all Customizer sections, settings, and controls.
 */
function simple_projects_customize_register(WP_Customize_Manager $wp_customize): void
{
    $wp_customize->add_panel('simple_projects_theme_panel', [
        'title' => __('Simple Projects', 'simple-projects'),
        'description' => __('Every setting this theme adds, grouped in one place.', 'simple-projects'),
        'priority' => 30,
    ]);

    $wp_customize->add_section('simple_projects_header_section', [
        'title' => __('Site Header', 'simple-projects'),
        'priority' => 30,
        'panel' => 'simple_projects_theme_panel',
    ]);

    $wp_customize->add_setting('simple_projects_avatar_url', [
        'default' => simple_projects_get_default_avatar_url(),
        'sanitize_callback' => 'esc_url_raw',
        'transport' => 'refresh',
    ]);

    $wp_customize->add_control('simple_projects_avatar_url', [
        'label' => __('Avatar Image URL', 'simple-projects'),
        'description' => __('Image shown at the top of the site.', 'simple-projects'),
        'section' => 'simple_projects_header_section',
        'type' => 'url',
    ]);

    $wp_customize->add_setting('simple_projects_heading_text', [
        'default' => SIMPLE_PROJECTS_DEFAULT_HEADING_TEXT,
        'sanitize_callback' => 'sanitize_text_field',
        'transport' => 'refresh',
    ]);

    $wp_customize->add_control('simple_projects_heading_text', [
        'label' => __('Heading', 'simple-projects'),
        'description' => __('The greeting line at the top of the page. This replaces the site title, so the greeting and the name are both edited here. Leave empty to hide the heading.', 'simple-projects'),
        'section' => 'simple_projects_header_section',
        'type' => 'text',
    ]);

    $wp_customize->add_setting('simple_projects_tagline_text', [
        'default' => get_bloginfo('description'),
        'sanitize_callback' => 'sanitize_text_field',
        'transport' => 'refresh',
    ]);

    $wp_customize->add_control('simple_projects_tagline_text', [
        'label' => __('Tagline', 'simple-projects'),
        'description' => __('The grey line under the heading. Falls back to the site tagline from Settings > General until you set one here. Leave empty to hide the line.', 'simple-projects'),
        'section' => 'simple_projects_header_section',
        'type' => 'text',
    ]);

    $wp_customize->add_section('simple_projects_blurbs_section', [
        'title' => __('Intro Blurbs', 'simple-projects'),
        'priority' => 31,
        'panel' => 'simple_projects_theme_panel',
    ]);

    $wp_customize->add_setting('simple_projects_blurb_one', [
        'default' => SIMPLE_PROJECTS_DEFAULT_BLURB_ONE,
        'sanitize_callback' => 'sanitize_text_field',
        'transport' => 'refresh',
    ]);

    $wp_customize->add_control('simple_projects_blurb_one', [
        'label' => __('Blurb 1 (tagline under name)', 'simple-projects'),
        'section' => 'simple_projects_blurbs_section',
        'type' => 'text',
    ]);

    $wp_customize->add_setting('simple_projects_blurb_two', [
        'default' => SIMPLE_PROJECTS_DEFAULT_BLURB_TWO,
        'sanitize_callback' => 'sanitize_text_field',
        'transport' => 'refresh',
    ]);

    $wp_customize->add_control('simple_projects_blurb_two', [
        'label' => __('Blurb 2 (project count line)', 'simple-projects'),
        'section' => 'simple_projects_blurbs_section',
        'type' => 'text',
    ]);

    $wp_customize->add_setting('simple_projects_blurb_three', [
        'default' => SIMPLE_PROJECTS_DEFAULT_BLURB_THREE,
        'sanitize_callback' => 'sanitize_text_field',
        'transport' => 'refresh',
    ]);

    $wp_customize->add_control('simple_projects_blurb_three', [
        'label' => __('Blurb 3 (current work line)', 'simple-projects'),
        'section' => 'simple_projects_blurbs_section',
        'type' => 'text',
    ]);

    $wp_customize->add_section('simple_projects_cta_section', [
        'title' => __('Call-to-Action Buttons', 'simple-projects'),
        'priority' => 32,
        'panel' => 'simple_projects_theme_panel',
    ]);

    $wp_customize->add_setting('simple_projects_cta_primary_text', [
        'default' => SIMPLE_PROJECTS_DEFAULT_CTA_PRIMARY_TEXT,
        'sanitize_callback' => 'sanitize_text_field',
        'transport' => 'refresh',
    ]);

    $wp_customize->add_control('simple_projects_cta_primary_text', [
        'label' => __('Primary Button Text', 'simple-projects'),
        'section' => 'simple_projects_cta_section',
        'type' => 'text',
    ]);

    $wp_customize->add_setting('simple_projects_cta_primary_url', [
        'default' => SIMPLE_PROJECTS_DEFAULT_CTA_PRIMARY_URL,
        'sanitize_callback' => 'sanitize_text_field',
        'transport' => 'refresh',
    ]);

    $wp_customize->add_control('simple_projects_cta_primary_url', [
        'label' => __('Primary Button URL', 'simple-projects'),
        'description' => __('Use # for no link.', 'simple-projects'),
        'section' => 'simple_projects_cta_section',
        'type' => 'text',
    ]);

    $wp_customize->add_setting('simple_projects_cta_secondary_text', [
        'default' => SIMPLE_PROJECTS_DEFAULT_CTA_SECONDARY_TEXT,
        'sanitize_callback' => 'sanitize_text_field',
        'transport' => 'refresh',
    ]);

    $wp_customize->add_control('simple_projects_cta_secondary_text', [
        'label' => __('Secondary Button Text', 'simple-projects'),
        'section' => 'simple_projects_cta_section',
        'type' => 'text',
    ]);

    $wp_customize->add_setting('simple_projects_cta_secondary_url', [
        'default' => SIMPLE_PROJECTS_DEFAULT_CTA_SECONDARY_URL,
        'sanitize_callback' => 'esc_url_raw',
        'transport' => 'refresh',
    ]);

    $wp_customize->add_control('simple_projects_cta_secondary_url', [
        'label' => __('Secondary Button URL', 'simple-projects'),
        'section' => 'simple_projects_cta_section',
        'type' => 'url',
    ]);

    $wp_customize->add_section('simple_projects_projects_section', [
        'title' => __('Project List', 'simple-projects'),
        'priority' => 33,
        'panel' => 'simple_projects_theme_panel',
    ]);

    $wp_customize->add_setting('simple_projects_project_limit', [
        'default' => SIMPLE_PROJECTS_DEFAULT_PROJECT_LIMIT,
        'sanitize_callback' => 'simple_projects_sanitize_project_limit',
        'transport' => 'refresh',
    ]);

    $wp_customize->add_control('simple_projects_project_limit', [
        'label' => __('Maximum Projects Shown', 'simple-projects'),
        'description' => sprintf(
            __('How many projects the front page lists. Leave this empty to fall back to the default of %1$d. Values above %2$d are capped, so the page never loads an unbounded number of posts.', 'simple-projects'),
            SIMPLE_PROJECTS_DEFAULT_PROJECT_LIMIT,
            SIMPLE_PROJECTS_PROJECT_LIMIT_MAX
        ),
        'section' => 'simple_projects_projects_section',
        'type' => 'number',
        'input_attrs' => [
            'min' => 1,
            'max' => SIMPLE_PROJECTS_PROJECT_LIMIT_MAX,
            'step' => 1,
        ],
    ]);

    $wp_customize->add_section('simple_projects_footer_section', [
        'title' => __('Footer Contact', 'simple-projects'),
        'priority' => 34,
        'panel' => 'simple_projects_theme_panel',
    ]);

    $wp_customize->add_setting('simple_projects_footer_text', [
        'default' => SIMPLE_PROJECTS_DEFAULT_FOOTER_TEXT,
        'sanitize_callback' => 'sanitize_text_field',
        'transport' => 'refresh',
    ]);

    $wp_customize->add_control('simple_projects_footer_text', [
        'label' => __('Contact Sentence', 'simple-projects'),
        'description' => __('The email address below is appended to the end of this sentence. Leave this empty to hide the contact line entirely.', 'simple-projects'),
        'section' => 'simple_projects_footer_section',
        'type' => 'text',
    ]);

    $wp_customize->add_setting('simple_projects_footer_email', [
        'default' => SIMPLE_PROJECTS_DEFAULT_FOOTER_EMAIL,
        'sanitize_callback' => 'sanitize_email',
        'transport' => 'refresh',
    ]);

    $wp_customize->add_control('simple_projects_footer_email', [
        'label' => __('Contact Email Address', 'simple-projects'),
        'description' => __('Optional. Leave empty, or enter an invalid address, and the sentence shows on its own with no link.', 'simple-projects'),
        'section' => 'simple_projects_footer_section',
        'type' => 'email',
    ]);
}
add_action('customize_register', 'simple_projects_customize_register');
