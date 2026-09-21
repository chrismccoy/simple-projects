<?php
/**
 * Demo content importer for the Simple Projects theme.
 *
 * Usage: wp eval-file demo/demo-import.php [reset|purge|verify] [count=N] [seed=N] [no-comments]
 */

defined('ABSPATH') || exit;

if (!defined('WP_CLI') || !WP_CLI) {
    return;
}

/**
 * Fills an empty site with demo projects, images and settings for this theme.
 */
final class Simple_Projects_Demo_Import
{
    const FLAG_META = '_simple_projects_demo';
    const BACKUP_OPTION = '_simple_projects_demo_settings_backup';
    const CACHE_DIR = 'simple-projects-demo-cache';
    const TARGET_PROJECTS = 50;

    const BACKED_UP_OPTIONS = [
        'theme_mods_simple-projects',
        'site_logo',
        'sidebars_widgets',
        'sticky_posts',
        'blogname',
        'blogdescription',
        'site_icon',
        'show_on_front',
        'page_on_front',
        'page_for_posts',
    ];

    const BRAND = [
        'name' => 'Rowan Vega',
        'tagline' => 'Small, fast tools for the web.',
        'site_tagline' => 'Independent web developer, working out of Porto.',
        'heading' => "Hey, I'm Rowan Vega",
        'blurb_one' => 'Independent web developer and toolmaker.',
        'blurb_two' => 'Fifty small things shipped since 2016, and most of them still running.',
        'blurb_three' => 'Right now I am building a lesson planner for music teachers.',
        'cta_primary_text' => 'Start a Project',
        'cta_primary_url' => 'https://example.com/rowan-vega/start-a-project',
        'cta_secondary_text' => 'Follow on GitHub',
        'cta_secondary_url' => 'https://github.com/rowanvega',
        'footer_text' => 'I take on two build projects a quarter. If you have one that needs a careful pair of hands, write to me at',
        'footer_email' => 'rowan@example.com',
        'project_limit' => 60,
        'icon_letter' => 'R',
        'icon_background' => '#1a1a1a',
        'icon_foreground' => '#ffffff',
    ];

    /**
     * Whether the run deletes the existing demo content first.
     */
    private $reset = false;

    /**
     * Whether the run only deletes the demo content.
     */
    private $purge_only = false;

    /**
     * Whether the run only checks the existing demo content.
     */
    private $verify_only = false;

    /**
     * How many projects to import.
     */
    private $count = self::TARGET_PROJECTS;

    /**
     * Seed for every repeatable random choice.
     */
    private $seed = 1;

    /**
     * Midnight UTC today, the anchor every date is measured back from.
     */
    private $anchor = 0;

    /**
     * Number of images that could not be downloaded.
     */
    private $failed_downloads = 0;

    /**
     * Number of images added to the media library.
     */
    private $images = 0;

    /**
     * File hashes of the photos already used.
     */
    private $seen_hashes = [];

    /**
     * Picsum photo IDs already used.
     */
    private $seen_photo_ids = [];

    /**
     * Picsum photo ID of the last download.
     */
    private $last_photo_id = '';

    /**
     * Problems found by verify.
     */
    private $problems = [];

    /**
     * Runs the importer from the positional arguments of wp eval-file.
     */
    public static function main(array $args): void
    {
        $importer = new self($args);
        $importer->run();
    }

    /**
     * Reads the positional arguments.
     */
    private function __construct(array $args)
    {
        foreach ($args as $arg) {
            if ($arg === 'reset') {
                $this->reset = true;
            } elseif ($arg === 'purge') {
                $this->purge_only = true;
            } elseif ($arg === 'verify') {
                $this->verify_only = true;
            } elseif ($arg === 'no-comments') {
                continue;
            } elseif (strpos($arg, 'count=') === 0) {
                $this->count = max(1, (int) substr($arg, 6));
            } elseif (strpos($arg, 'seed=') === 0) {
                $this->seed = max(1, (int) substr($arg, 5));
            } else {
                WP_CLI::error(sprintf('Unknown argument: %s', $arg));
            }
        }

        $this->count = min($this->count, self::TARGET_PROJECTS);
        $this->anchor = (int) strtotime(gmdate('Y-m-d 00:00:00') . ' UTC');
    }

    /**
     * Runs the requested mode.
     */
    public function run(): void
    {
        if (is_multisite()) {
            WP_CLI::error('This importer does not support multisite: users are network wide and wp_delete_user() only removes them from one site.');
        }

        if (get_stylesheet() !== 'simple-projects' && get_template() !== 'simple-projects') {
            WP_CLI::error('The Simple Projects theme is not active.');
        }

        $this->bootstrap();

        if ($this->verify_only) {
            $this->verify();

            return;
        }

        if ($this->purge_only) {
            $this->purge();
            WP_CLI::success('Demo content purged and the original settings restored.');

            return;
        }

        if ($this->demo_content_exists() && !$this->reset) {
            WP_CLI::error('Demo content already exists. Run with "reset" to delete it and import again, or with "purge" to delete it and stop.');
        }

        if ($this->reset) {
            $this->purge();
        }

        wp_defer_term_counting(true);
        wp_defer_comment_counting(true);

        $this->backup_settings();
        $this->delete_default_content();

        $project_ids = $this->import_projects();

        $this->import_media_and_settings();

        wp_defer_term_counting(false);
        wp_defer_comment_counting(false);

        WP_CLI::success(sprintf(
            'Imported %1$d projects and %2$d images, %3$d failed downloads, seed %4$d.',
            count($project_ids),
            $this->images,
            $this->failed_downloads,
            $this->seed
        ));

        foreach ($this->skipped_features() as $note) {
            WP_CLI::log('Skipped: ' . $note);
        }
    }

    /**
     * Loads the admin includes the importer needs and prepares the runtime.
     */
    private function bootstrap(): void
    {
        if (!defined('WP_IMPORTING')) {
            define('WP_IMPORTING', true); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- A core constant, set so the import schedules no pings or enclosure checks.
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/user.php';

        if (!get_current_user_id()) {
            $administrators = get_users([
                'role' => 'administrator',
                'number' => 1,
                'orderby' => 'ID',
                'order' => 'ASC',
                'fields' => 'ID',
            ]);

            if (!$administrators) {
                WP_CLI::error('No administrator found to run the import as.');
            }

            wp_set_current_user((int) $administrators[0]);
        }

        add_action('http_api_debug', [$this, 'capture_photo_id'], 10, 5);
    }

    /**
     * Remembers the picsum photo ID of the last download.
     */
    public function capture_photo_id($response, $context, $http_class, $args, $url): void
    {
        unset($context, $http_class, $args);

        $request_url = (string) $url;

        if (is_wp_error($response) || strpos($request_url, 'picsum.photos') === false) {
            return;
        }

        $this->last_photo_id = (string) wp_remote_retrieve_header($response, 'picsum-id');
    }

    /**
     * Everything this theme has no place for.
     */
    private function skipped_features(): array
    {
        return [
            'post formats, taxonomies, authors and comments (the theme registers none and no template shows them)',
            'nav menus, widget areas and page templates (the theme registers none)',
            'galleries, video, audio, GIFs and downloadable files (no template reads them)',
            'featured images (the post type does not support thumbnails and no template prints one)',
            'post bodies and excerpts (the simple_project post type supports only title)',
            'a custom logo (the theme does not support custom-logo)',
        ];
    }

    /**
     * Seeds the generator for one item, then throws the first draw away.
     */
    private function seed_item(string $type, int $index): void
    {
        mt_srand(crc32($this->seed . ':' . $type . ':' . $index)); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_seeding_mt_srand -- A repeatable sequence is the point of the seed argument.
        mt_rand(); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- Discarded so a skipped item cannot shift later items.
    }

    /**
     * Returns a repeatable number between two bounds.
     */
    private function pick(int $min, int $max): int
    {
        return mt_rand($min, $max); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- Seeded on purpose so a run is repeatable.
    }

    /**
     * Post types the importer may have flagged an item in.
     */
    private function flaggable_post_types(): array
    {
        return array_values(get_post_types());
    }

    /**
     * IDs of every item this importer created.
     */
    private function flagged_ids(string $post_type = ''): array
    {
        $ids = get_posts([
            'post_type' => $post_type !== '' ? $post_type : $this->flaggable_post_types(),
            'post_status' => 'any',
            'numberposts' => -1,
            'orderby' => 'ID',
            'order' => 'ASC',
            'fields' => 'ids',
            'suppress_filters' => true,
            'meta_key' => self::FLAG_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- The flag is the only way to find the demo content.
        ]);

        return array_map('intval', $ids);
    }

    /**
     * Whether a previous import is still in place.
     */
    private function demo_content_exists(): bool
    {
        return get_option(self::BACKUP_OPTION, null) !== null || $this->flagged_ids() !== [];
    }

    /**
     * Saves every setting the import touches, once.
     */
    private function backup_settings(): void
    {
        if (get_option(self::BACKUP_OPTION, null) !== null) {
            WP_CLI::log('Keeping the settings backup from an earlier run.');

            return;
        }

        $backup = [];

        foreach (self::BACKED_UP_OPTIONS as $option) {
            $value = get_option($option, null);
            $backup[$option] = [
                'existed' => $value !== null,
                'value' => $value,
            ];
        }

        add_option(self::BACKUP_OPTION, $backup, '', false);
    }

    /**
     * Puts every backed up setting back exactly as it was.
     */
    private function restore_settings(): void
    {
        $backup = get_option(self::BACKUP_OPTION, null);

        if (!is_array($backup)) {
            return;
        }

        $order = ['theme_mods_simple-projects', 'site_logo', 'theme_mods_simple-projects'];

        foreach (array_merge($order, self::BACKED_UP_OPTIONS) as $option) {
            if (!isset($backup[$option])) {
                continue;
            }

            $this->restore_option($option, $backup[$option]);
        }

        delete_option(self::BACKUP_OPTION);
    }

    /**
     * Restores one option, or deletes it when it did not exist before.
     */
    private function restore_option(string $option, array $record): void
    {
        if (!$record['existed']) {
            delete_option($option);

            return;
        }

        $value = $record['value'];

        if ($option === 'theme_mods_simple-projects' && is_array($value)) {
            $current = get_option($option, []);

            if (is_array($current) && isset($current['custom_css_post_id']) && !isset($value['custom_css_post_id'])) {
                $value['custom_css_post_id'] = $current['custom_css_post_id'];
            }
        }

        update_option($option, $value);
    }

    /**
     * Removes core's untouched default content so it cannot outrank the demo.
     */
    private function delete_default_content(): void
    {
        $defaults = [
            [
                'title' => 'Hello world!',
                'name' => 'hello-world',
                'type' => 'post',
            ],
            [
                'title' => 'Sample Page',
                'name' => 'sample-page',
                'type' => 'page',
            ],
        ];

        foreach ($defaults as $default) {
            $posts = get_posts([
                'post_type' => $default['type'],
                'post_status' => 'any',
                'name' => $default['name'],
                'numberposts' => 1,
                'suppress_filters' => true,
            ]);

            if (!$posts) {
                continue;
            }

            $post = $posts[0];

            if ($post->post_title !== $default['title'] || $post->post_modified !== $post->post_date) {
                WP_CLI::log(sprintf('Leaving "%s" alone: it has been edited.', $post->post_title));

                continue;
            }

            wp_delete_post($post->ID, true);
            WP_CLI::log(sprintf('Deleted the default %s "%s".', $default['type'], $default['title']));
        }

        $this->delete_default_comment();
    }

    /**
     * Removes core's untouched default comment.
     */
    private function delete_default_comment(): void
    {
        $comments = get_comments([
            'author_email' => 'wapuu@wordpress.example',
            'status' => 'all',
            'number' => 5,
        ]);

        foreach ($comments as $comment) {
            if ($comment->comment_author !== 'A WordPress Commenter') {
                continue;
            }

            if (strpos($comment->comment_content, 'Hi, this is a comment.') !== 0) {
                continue;
            }

            wp_delete_comment((int) $comment->comment_ID, true);
            WP_CLI::log('Deleted the default comment.');
        }
    }

    /**
     * Creates the demo projects and their meta.
     */
    private function import_projects(): array
    {
        $projects = array_slice($this->projects(), 0, $this->count);
        $progress = WP_CLI\Utils\make_progress_bar('Importing projects', count($projects));
        $ids = [];

        foreach ($projects as $index => $project) {
            $this->seed_item('project', $index);

            $timestamp = $this->project_timestamp($index);
            $post_id = wp_insert_post([
                'post_type' => SIMPLE_PROJECT_CPT,
                'post_title' => $project['title'],
                'post_status' => 'publish',
                'post_author' => get_current_user_id(),
                'post_date_gmt' => gmdate('Y-m-d H:i:s', $timestamp),
                'post_date' => get_date_from_gmt(gmdate('Y-m-d H:i:s', $timestamp)),
                'comment_status' => 'closed',
                'ping_status' => 'closed',
            ], true);

            if (is_wp_error($post_id)) {
                WP_CLI::warning(sprintf('Could not create "%s": %s', $project['title'], $post_id->get_error_message()));
                $progress->tick();

                continue;
            }

            update_post_meta($post_id, self::FLAG_META, '1');
            $this->save_project_fields((int) $post_id, $index, $project);
            $ids[] = (int) $post_id;
            $progress->tick();
        }

        $progress->finish();

        return $ids;
    }

    /**
     * Writes the project fields through the theme's own metabox save handler.
     */
    private function save_project_fields(int $post_id, int $index, array $project): void
    {
        $fields = $this->project_fields($index, $project);
        $fields[SIMPLE_PROJECT_NONCE_FIELD] = wp_create_nonce(SIMPLE_PROJECT_NONCE_ACTION);

        $original_post = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nothing is read from the request; the original superglobal is put back below.
        $_POST = wp_slash($fields); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The handler's own nonce is created on the line above.

        simple_projects_save_project_metabox($post_id, get_post($post_id));

        $_POST = $original_post;
    }

    /**
     * The metabox field values for one project, in $_POST shape.
     */
    private function project_fields(int $index, array $project): array
    {
        $variant = $this->variant($index);

        $fields = [
            'simple_project_blurb' => $variant['blurb'] ? $project['blurb'] : '',
            'simple_project_description' => $variant['description'] ? $project['description'] : '',
            'simple_project_icon' => $variant['icon'] ? $project['icon'] : '',
            'simple_project_live_url' => $variant['url'] ? $this->project_url($project) : '',
        ];

        if ($variant['pinned']) {
            $fields['simple_project_pinned'] = '1';
        }

        return $fields;
    }

    /**
     * Which of the field states a project at this position shows.
     */
    private function variant(int $index): array
    {
        return [
            'pinned' => $index === 0 || $index % 21 === 15,
            'url' => $index % 7 !== 2,
            'description' => $index % 11 !== 3,
            'icon' => $index % 9 !== 4,
            'blurb' => $index % 13 !== 5,
        ];
    }

    /**
     * The live URL for one project.
     */
    private function project_url(array $project): string
    {
        return 'https://example.com/' . sanitize_title($project['title']);
    }

    /**
     * A repeatable publish time, newest first, all of them at or before the anchor.
     */
    private function project_timestamp(int $index): int
    {
        if ($index < 17) {
            $days = ($index * 7) / 17;
        } else {
            $days = 7 + (($index - 17) * 113) / 33;
        }

        $offset = (int) round($days * DAY_IN_SECONDS) + $this->pick(60, 6 * HOUR_IN_SECONDS);

        return $this->anchor - $offset;
    }

    /**
     * Adds the site level images, then writes every setting.
     */
    private function import_media_and_settings(): void
    {
        $avatar_id = $this->sideload_avatar();
        $icon_id = $this->create_site_icon();

        $this->import_settings($avatar_id, $icon_id);
    }

    /**
     * Downloads the header avatar and returns its attachment ID.
     */
    private function sideload_avatar(): int
    {
        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->seed_item('avatar', $attempt);
            $photo_seed = 'rowan-vega-avatar-' . $this->pick(1000, 9999);
            $cached = $this->cached_download(
                sprintf('https://picsum.photos/seed/%s/160/160.jpg', $photo_seed),
                $photo_seed . '-160x160.jpg'
            );

            if ($cached === '') {
                continue;
            }

            $hash = (string) md5_file($cached);

            if (isset($this->seen_hashes[$hash]) || ($this->last_photo_id !== '' && isset($this->seen_photo_ids[$this->last_photo_id]))) {
                continue;
            }

            $this->seen_hashes[$hash] = true;

            if ($this->last_photo_id !== '') {
                $this->seen_photo_ids[$this->last_photo_id] = true;
            }

            return $this->sideload_cached($cached, $photo_seed . '.jpg', 'image/jpeg', [
                'post_title' => self::BRAND['name'] . ' portrait',
                'post_excerpt' => 'The photo shown beside the greeting at the top of the page.',
            ], self::BRAND['name']);
        }

        WP_CLI::warning('Could not download the header avatar; the theme keeps its default avatar URL.');

        return 0;
    }

    /**
     * Draws the site icon with GD and adds it to the media library.
     */
    private function create_site_icon(): int
    {
        if (!function_exists('imagecreatetruecolor')) {
            WP_CLI::warning('PHP has no GD extension, so no site icon was drawn.');

            return 0;
        }

        $size = 512;
        $image = imagecreatetruecolor($size, $size);
        $background = $this->allocate_hex($image, self::BRAND['icon_background']);
        $foreground = $this->allocate_hex($image, self::BRAND['icon_foreground']);

        imagefilledrectangle($image, 0, 0, $size - 1, $size - 1, $background);
        $this->draw_letter($image, self::BRAND['icon_letter'], $size, $foreground);

        $file = wp_tempnam('simple-projects-site-icon.png');
        imagepng($image, $file);

        return $this->sideload_cached($file, 'rowan-vega-site-icon.png', 'image/png', [
            'post_title' => self::BRAND['name'] . ' site icon',
            'post_excerpt' => 'The browser tab icon for ' . self::BRAND['name'] . '.',
        ], self::BRAND['name'] . ' monogram', true);
    }

    /**
     * Allocates a hex colour on a GD image.
     */
    private function allocate_hex($image, string $hex): int
    {
        $hex = ltrim($hex, '#');

        return (int) imagecolorallocate(
            $image,
            (int) hexdec(substr($hex, 0, 2)),
            (int) hexdec(substr($hex, 2, 2)),
            (int) hexdec(substr($hex, 4, 2))
        );
    }

    /**
     * Draws one large letter in the middle of a square image.
     */
    private function draw_letter($image, string $letter, int $size, int $colour): void
    {
        $font = $this->find_font();

        if ($font !== '' && function_exists('imagettfbbox')) {
            $points = (int) round($size * 0.6);
            $box = imagettfbbox($points, 0, $font, $letter);
            $width = abs($box[2] - $box[0]);
            $height = abs($box[7] - $box[1]);
            $x = (int) round(($size - $width) / 2) - $box[0];
            $y = (int) round(($size + $height) / 2);

            imagettftext($image, $points, 0, $x, $y, $colour, $font, $letter);

            return;
        }

        $tile = imagecreatetruecolor(9, 15);
        $transparent = (int) imagecolorallocate($tile, 0, 0, 0);
        imagefilledrectangle($tile, 0, 0, 8, 14, $transparent);
        imagecolortransparent($tile, $transparent);
        imagestring($tile, 5, 0, 0, $letter, $colour);

        $target = (int) round($size * 0.6);
        $width = (int) round($target * 9 / 15);
        $left = (int) round(($size - $width) / 2);
        $top = (int) round(($size - $target) / 2);

        imagecopyresized($image, $tile, $left, $top, 0, 0, $width, $target, 9, 15);
    }

    /**
     * Finds a bold TrueType font, or an empty string when there is none.
     */
    private function find_font(): string
    {
        $candidates = [
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
            '/usr/share/fonts/liberation-sans/LiberationSans-Bold.ttf',
            '/Library/Fonts/Arial Bold.ttf',
            '/System/Library/Fonts/Supplemental/Arial Bold.ttf',
        ];

        foreach ($candidates as $candidate) {
            if (is_readable($candidate)) {
                return $candidate;
            }
        }

        return '';
    }

    /**
     * Downloads a URL into the cache folder and returns the cached path.
     */
    private function cached_download(string $url, string $cache_name): string
    {
        $directory = rtrim(sys_get_temp_dir(), '/') . '/' . self::CACHE_DIR;

        if (!is_dir($directory) && !wp_mkdir_p($directory)) {
            WP_CLI::warning(sprintf('Could not create the download cache at %s.', $directory));

            return '';
        }

        $cached = $directory . '/' . $cache_name;

        if (is_readable($cached) && filesize($cached) > 0) {
            return $cached;
        }

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $temporary = download_url($url, 60);

            if (!is_wp_error($temporary)) {
                if (copy($temporary, $cached)) {
                    wp_delete_file($temporary);

                    return $cached;
                }

                wp_delete_file($temporary);
            }

            WP_CLI::warning(sprintf(
                'Download attempt %1$d of 3 failed for %2$s: %3$s',
                $attempt,
                $url,
                is_wp_error($temporary) ? $temporary->get_error_message() : 'could not be cached'
            ));
        }

        ++$this->failed_downloads;

        return '';
    }

    /**
     * Copies a cached file into the media library and flags the attachment.
     */
    private function sideload_cached(string $path, string $file_name, string $type, array $post_data, string $alt, bool $move = false): int
    {
        $temporary = $move ? $path : wp_tempnam($file_name);

        if (!$move && !copy($path, $temporary)) {
            WP_CLI::warning(sprintf('Could not copy %s out of the cache.', $file_name));

            return 0;
        }

        $post_data = array_merge($post_data, [
            'post_date_gmt' => gmdate('Y-m-d H:i:s', $this->anchor),
            'post_date' => get_date_from_gmt(gmdate('Y-m-d H:i:s', $this->anchor)),
        ]);

        $attachment_id = media_handle_sideload(
            [
                'name' => $file_name,
                'type' => $type,
                'tmp_name' => $temporary,
            ],
            0,
            null,
            $post_data
        );

        if (is_wp_error($attachment_id)) {
            WP_CLI::warning(sprintf('Could not add %1$s to the media library: %2$s', $file_name, $attachment_id->get_error_message()));

            if (file_exists($temporary)) {
                wp_delete_file($temporary);
            }

            return 0;
        }

        update_post_meta($attachment_id, self::FLAG_META, '1');
        update_post_meta($attachment_id, '_wp_attachment_image_alt', $alt);
        ++$this->images;

        return (int) $attachment_id;
    }

    /**
     * Writes every Customizer setting through the Customizer itself.
     */
    private function import_settings(int $avatar_id, int $icon_id): void
    {
        require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';

        $GLOBALS['wp_customize'] = new WP_Customize_Manager(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Customizer settings are not registered under wp eval-file, so the manager has to be built here.
        $manager = $GLOBALS['wp_customize'];

        do_action('customize_register', $manager); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- A core hook, fired so the theme's settings are registered outside the Customizer.

        foreach ($this->setting_values($avatar_id, $icon_id) as $id => $value) {
            $setting = $manager->get_setting($id);

            if (!$setting instanceof WP_Customize_Setting) {
                WP_CLI::warning(sprintf('No registered Customizer setting for "%s"; wrote it as a theme mod instead.', $id));
                set_theme_mod($id, $value);

                continue;
            }

            $manager->set_post_value($id, $value);
            $setting->save();
        }

        do_action('customize_save_after', $manager); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- A core hook, fired because themes build derived values on it.
    }

    /**
     * Every setting the importer writes, with its demo value.
     */
    private function setting_values(int $avatar_id, int $icon_id): array
    {
        $values = [
            'blogname' => self::BRAND['name'],
            'blogdescription' => self::BRAND['site_tagline'],
            'show_on_front' => 'posts',
            'simple_projects_heading_text' => self::BRAND['heading'],
            'simple_projects_tagline_text' => self::BRAND['tagline'],
            'simple_projects_blurb_one' => self::BRAND['blurb_one'],
            'simple_projects_blurb_two' => self::BRAND['blurb_two'],
            'simple_projects_blurb_three' => self::BRAND['blurb_three'],
            'simple_projects_cta_primary_text' => self::BRAND['cta_primary_text'],
            'simple_projects_cta_primary_url' => self::BRAND['cta_primary_url'],
            'simple_projects_cta_secondary_text' => self::BRAND['cta_secondary_text'],
            'simple_projects_cta_secondary_url' => self::BRAND['cta_secondary_url'],
            'simple_projects_project_limit' => self::BRAND['project_limit'],
            'simple_projects_footer_text' => self::BRAND['footer_text'],
            'simple_projects_footer_email' => self::BRAND['footer_email'],
        ];

        if ($icon_id) {
            $values['site_icon'] = $icon_id;
        }

        if ($avatar_id) {
            $values['simple_projects_avatar_url'] = (string) wp_get_attachment_url($avatar_id);
        }

        return $values;
    }

    /**
     * Deletes everything the importer created and restores the settings.
     */
    private function purge(): void
    {
        $attachments = $this->flagged_ids('attachment');

        foreach ($attachments as $attachment_id) {
            wp_delete_attachment($attachment_id, true);
        }

        $posts = array_diff($this->flagged_ids(), $attachments);

        foreach ($posts as $post_id) {
            wp_delete_post($post_id, true);
        }

        $users = get_users([
            'meta_key' => self::FLAG_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- The flag is the only way to find the demo users.
            'fields' => 'ID',
        ]);

        foreach ($users as $user_id) {
            wp_delete_user((int) $user_id);
        }

        $this->restore_settings();

        WP_CLI::log(sprintf('Deleted %1$d demo posts and %2$d demo attachments.', count($posts), count($attachments)));
    }

    /**
     * Checks every demo item and setting against the data model.
     */
    private function verify(): void
    {
        $ids = $this->flagged_ids(SIMPLE_PROJECT_CPT);

        if (!$ids) {
            WP_CLI::error('No demo projects found. Run the importer first.');
        }

        $by_title = [];

        foreach ($this->projects() as $index => $project) {
            $by_title[$project['title']] = $index;
        }

        foreach ($ids as $post_id) {
            $title = get_the_title($post_id);

            if (!isset($by_title[$title])) {
                $this->problems[] = sprintf('Project %1$d ("%2$s") is not one of the demo projects.', $post_id, $title);

                continue;
            }

            $this->verify_project($post_id, $by_title[$title]);
        }

        $this->verify_settings();

        if ($this->problems) {
            foreach ($this->problems as $problem) {
                WP_CLI::log('FAIL: ' . $problem);
            }

            WP_CLI::error(sprintf('%d problems found.', count($this->problems)));
        }

        WP_CLI::success(sprintf('Verified %d demo projects, their meta and every setting.', count($ids)));
    }

    /**
     * Checks one project's meta against the variant it was created for.
     */
    private function verify_project(int $post_id, int $index): void
    {
        $projects = $this->projects();
        $project = $projects[$index];
        $variant = $this->variant($index);
        $label = sprintf('Project %1$d ("%2$s")', $post_id, $project['title']);

        $expected = [
            SIMPLE_PROJECT_META_BLURB => $variant['blurb'] ? $project['blurb'] : '',
            SIMPLE_PROJECT_META_DESC => $variant['description'] ? $project['description'] : '',
            SIMPLE_PROJECT_META_ICON => $variant['icon'] ? simple_projects_normalize_icon_class($project['icon']) : '',
            SIMPLE_PROJECT_META_URL => $variant['url'] ? $this->project_url($project) : '',
            SIMPLE_PROJECT_META_PINNED => $variant['pinned'] ? '1' : '',
        ];

        foreach ($expected as $meta_key => $value) {
            $stored = get_post_meta($post_id, $meta_key, true);

            if ((string) $stored !== $value) {
                $this->problems[] = sprintf(
                    '%1$s: %2$s holds "%3$s" but should hold "%4$s".',
                    $label,
                    $meta_key,
                    is_scalar($stored) ? (string) $stored : gettype($stored),
                    $value
                );
            }
        }

        if ($variant['url']) {
            $stored_url = (string) get_post_meta($post_id, SIMPLE_PROJECT_META_URL, true);

            if (!filter_var($stored_url, FILTER_VALIDATE_URL) || strpos($stored_url, 'https://') !== 0) {
                $this->problems[] = $label . ': the live URL is not a valid https URL.';
            }
        }

        $post = get_post($post_id);

        if ($post->post_status !== 'publish') {
            $this->problems[] = $label . ': it is not published.';
        }

        if (strtotime($post->post_date_gmt . ' UTC') > $this->anchor) {
            $this->problems[] = $label . ': it is dated after the anchor.';
        }
    }

    /**
     * Checks that every setting holds a usable demo value.
     */
    private function verify_settings(): void
    {
        foreach ($this->setting_values(0, 0) as $id => $value) {
            if (strpos($id, 'simple_projects_') === 0) {
                $stored = get_theme_mod($id);
            } else {
                $stored = get_option($id);
            }

            if ((string) $stored !== (string) $value) {
                $this->problems[] = sprintf('Setting %1$s holds "%2$s" but should hold "%3$s".', $id, (string) $stored, (string) $value);
            }
        }

        $icon_id = (int) get_option('site_icon');

        if (!$icon_id || get_post_type($icon_id) !== 'attachment') {
            $this->problems[] = 'The site icon is not set to an attachment.';
        }

        $avatar = (string) get_theme_mod('simple_projects_avatar_url');

        if (strpos($avatar, (string) wp_get_upload_dir()['baseurl']) !== 0) {
            $this->problems[] = 'The avatar URL does not point at an uploaded image.';
        }

        if (get_theme_mod('simple_projects_project_limit') !== self::BRAND['project_limit']) {
            $this->problems[] = 'The project limit is not the demo value.';
        }
    }

    /**
     * The demo projects, in the order they are imported.
     */
    private function projects(): array
    {
        return [
            [
                'title' => 'Ledgerline',
                'description' => 'A Plain Text Accounting App for Freelancers',
                'blurb' => 'Built with Svelte and a small Rust core',
                'icon' => 'fa-receipt',
            ],
            [
                'title' => 'Quietloop',
                'description' => 'A Focus Timer That Never Nags You',
                'blurb' => 'Web Audio, no notifications, no account',
                'icon' => 'fa-stopwatch',
            ],
            [
                'title' => 'Fernpost',
                'description' => 'A Static Blog Generator for Photographers',
                'blurb' => 'One Go binary, reads EXIF, builds 4,000 photos in six seconds',
                'icon' => 'fa-camera-retro',
            ],
            [
                'title' => 'Tidepool',
                'description' => 'A Tide and Swell Board for the Atlantic Coast',
                'blurb' => 'Reads the public buoy feeds hourly and caches them flat',
                'icon' => 'fa-water',
            ],
            [
                'title' => 'Bramblecase',
                'description' => 'A Reading List That Lives in One Text File',
                'blurb' => 'Plain Markdown in, tidy HTML out',
                'icon' => 'fa-book',
            ],
            [
                'title' => 'Slate and Chalk',
                'description' => 'A Lesson Planner for Music Teachers',
                'blurb' => 'Laravel, with printable week views',
                'icon' => 'fa-chalkboard',
            ],
            [
                'title' => 'Moth',
                'description' => 'A Log Tailer for People Who Dislike Log Tailers',
                'blurb' => 'One binary, colour rules in YAML',
                'icon' => 'fa-terminal',
            ],
            [
                'title' => 'Pantry',
                'description' => 'A Shopping List That Learns Your Aisles',
                'blurb' => 'Offline first, syncs when the signal comes back',
                'icon' => 'fa-basket-shopping',
            ],
            [
                'title' => 'Wayfinder',
                'description' => 'A Route Planner for Long Cycle Tours',
                'blurb' => 'Elevation profiles from open elevation data',
                'icon' => 'fa-bicycle',
            ],
            [
                'title' => 'Kettle',
                'description' => 'A Deployment Runner for Small Servers',
                'blurb' => 'Shell underneath, with a log you can read',
                'icon' => 'fa-mug-hot',
            ],
            [
                'title' => 'Brightwork',
                'description' => 'A Lighting Cue Sheet for Small Theatres',
                'blurb' => 'Exports to PDF and to the desk',
                'icon' => 'fa-lightbulb',
            ],
            [
                'title' => 'Junco',
                'description' => 'A Bird Sighting Log With Offline Maps',
                'blurb' => 'Everything stays on the phone until you export it',
                'icon' => 'fa-dove',
            ],
            [
                'title' => 'Hinge',
                'description' => 'A Changelog Writer That Reads Your Commits',
                'blurb' => 'Groups by tag and never invents a line',
                'icon' => 'fa-timeline',
            ],
            [
                'title' => 'Salt Flat',
                'description' => 'A Self Hosted Analytics Endpoint',
                'blurb' => 'One table, no cookies, three kilobytes of script',
                'icon' => 'fa-gauge',
            ],
            [
                'title' => 'Copperpot',
                'description' => 'A Recipe Scaler for Restaurant Kitchens',
                'blurb' => 'Handles grams, ounces and stubborn fractions',
                'icon' => 'fa-utensils',
            ],
            [
                'title' => 'Foldercase',
                'description' => 'A Bulk File Renamer With a Dry Run You Trust',
                'blurb' => 'Shows every change before it touches a file',
                'icon' => 'fa-folder',
            ],
            [
                'title' => 'Nightjar',
                'description' => 'A Dark Mode Audit Tool for Design Systems',
                'blurb' => 'Walks your tokens and flags weak contrast',
                'icon' => 'fa-moon',
            ],
            [
                'title' => 'Sparrowmail',
                'description' => 'A Newsletter Sender for Lists Under a Thousand',
                'blurb' => 'Plain SMTP, and no tracking pixels',
                'icon' => 'fa-envelope',
            ],
            [
                'title' => 'Trellis',
                'description' => 'A Planting Calendar for Kitchen Gardens',
                'blurb' => 'Frost dates from thirty years of records',
                'icon' => 'fa-leaf',
            ],
            [
                'title' => 'Bellhop',
                'description' => 'A Status Page You Can Read on a Watch',
                'blurb' => 'Server rendered, two kilobytes, no JavaScript',
                'icon' => 'fa-bell',
            ],
            [
                'title' => 'Stonecrop',
                'description' => 'A Plant Care Reminder Without an Account',
                'blurb' => 'Local storage and a very small service worker',
                'icon' => 'fa-droplet',
            ],
            [
                'title' => 'Paperweight',
                'description' => 'A Print Stylesheet Kit for Long Documents',
                'blurb' => 'Widows, orphans and running heads handled',
                'icon' => 'fa-print',
            ],
            [
                'title' => 'Rivet',
                'description' => 'A Form Builder That Outputs Plain HTML',
                'blurb' => 'No runtime; copy the markup and go',
                'icon' => 'fa-screwdriver',
            ],
            [
                'title' => 'Kelp',
                'description' => 'A Feed Reader for People With Forty Feeds',
                'blurb' => 'Keyboard first, marks read as you scroll',
                'icon' => 'fa-newspaper',
            ],
            [
                'title' => 'Toolcrib',
                'description' => 'An Inventory Tracker for a Shared Workshop',
                'blurb' => 'QR labels that print on a cheap label printer',
                'icon' => 'fa-toolbox',
            ],
            [
                'title' => 'Anchorpoint',
                'description' => 'A Climbing Log With Route Photos',
                'blurb' => 'SQLite on the phone, sync over the wire',
                'icon' => 'fa-anchor',
            ],
            [
                'title' => 'Drydock',
                'description' => 'A Local Environment Switcher for PHP Versions',
                'blurb' => 'Wraps the parts of Docker you actually use',
                'icon' => 'fa-ship',
            ],
            [
                'title' => 'Lanternfish',
                'description' => 'A Colour Palette Extractor for Photographers',
                'blurb' => 'Median cut, running in a web worker',
                'icon' => 'fa-fish',
            ],
            [
                'title' => 'Mortise',
                'description' => 'A Cut List Calculator for Cabinet Work',
                'blurb' => 'Accounts for blade width, at last',
                'icon' => 'fa-ruler',
            ],
            [
                'title' => 'Foghorn',
                'description' => 'An Uptime Checker That Tells You Once',
                'blurb' => 'Backs off instead of shouting all night',
                'icon' => 'fa-bullhorn',
            ],
            [
                'title' => 'Sundial',
                'description' => 'A Timezone Picker for Scheduling Calls',
                'blurb' => 'Shows working hours, not just offsets',
                'icon' => 'fa-sun',
            ],
            [
                'title' => 'Grackle',
                'description' => 'A Broken Link Crawler for Big Old Sites',
                'blurb' => 'Polite by default, and resumable',
                'icon' => 'fa-crow',
            ],
            [
                'title' => 'Pocketsquare',
                'description' => 'An Expense Splitter for Shared Houses',
                'blurb' => 'Settles up in the fewest transfers',
                'icon' => 'fa-wallet',
            ],
            [
                'title' => 'Loomwork',
                'description' => 'A Pattern Chart Editor for Hand Weavers',
                'blurb' => 'SVG out, prints at any loom width',
                'icon' => 'fa-grip',
            ],
            [
                'title' => 'Hearth',
                'description' => 'A Home Energy Log Fed by Photos of the Meter',
                'blurb' => 'Reads the dials on device, charts in the browser',
                'icon' => 'fa-fire',
            ],
            [
                'title' => 'Postmark',
                'description' => 'A Mail Merge Tool for Paper Letters',
                'blurb' => 'CSV in, addressed PDFs out',
                'icon' => 'fa-stamp',
            ],
            [
                'title' => 'Ironwood',
                'description' => 'A Timber Reference With Working Properties',
                'blurb' => 'Offline, 240 species, no adverts',
                'icon' => 'fa-tree',
            ],
            [
                'title' => 'Basalt',
                'description' => 'A Web Server Config Generator',
                'blurb' => 'Caddy and Nginx from one short file',
                'icon' => 'fa-server',
            ],
            [
                'title' => 'Quillcase',
                'description' => 'A Manuscript Word Count Tracker',
                'blurb' => 'Daily targets that forgive a bad week',
                'icon' => 'fa-pen',
            ],
            [
                'title' => 'Beacon',
                'description' => 'A Talk Timer for Conference Speakers',
                'blurb' => 'Big digits, gentle colours, no buzzer',
                'icon' => 'fa-clock',
            ],
            [
                'title' => 'Rookery',
                'description' => 'A Photo Gallery for Long Trips',
                'blurb' => 'Loads a thousand images calmly',
                'icon' => 'fa-images',
            ],
            [
                'title' => 'Fathom',
                'description' => 'A Dive Log Reader for Weekend Divers',
                'blurb' => 'Parses four dive computer formats',
                'icon' => 'fa-compass',
            ],
            [
                'title' => 'Thistle',
                'description' => 'A Wildflower Identifier for Hill Walks',
                'blurb' => 'Works with no signal, 600 species',
                'icon' => 'fa-mountain',
            ],
            [
                'title' => 'Coldframe',
                'description' => 'A Greenhouse Temperature Logger',
                'blurb' => 'A cheap probe, a tiny board and one web page',
                'icon' => 'fa-thermometer',
            ],
            [
                'title' => 'Gantry',
                'description' => 'A Build Queue for a Single Shared Runner',
                'blurb' => 'Fair ordering and honest waiting times',
                'icon' => 'fa-gears',
            ],
            [
                'title' => 'Marlinspike',
                'description' => 'A Knot Reference for Sailing Instructors',
                'blurb' => 'Step photos and printable cards',
                'icon' => 'fa-sailboat',
            ],
            [
                'title' => 'Pica',
                'description' => 'A Typographic Scale Generator for Print',
                'blurb' => 'Ratios that land on whole points',
                'icon' => 'fa-pencil',
            ],
            [
                'title' => 'Halyard',
                'description' => 'A Crew Roster for Weekend Regattas',
                'blurb' => 'Drag the names, print the sheet',
                'icon' => 'fa-users',
            ],
            [
                'title' => 'Emberfall',
                'description' => 'A Campfire Ban Map for the Summer',
                'blurb' => 'Pulls fifty county feeds every morning',
                'icon' => 'fa-campground',
            ],
            [
                'title' => 'Nettlebed',
                'description' => 'A Seed Swap Board for One Village',
                'blurb' => 'Moderated, no accounts, listings expire in a month',
                'icon' => 'fa-jar',
            ],
        ];
    }
}

Simple_Projects_Demo_Import::main(isset($args) && is_array($args) ? $args : []);
