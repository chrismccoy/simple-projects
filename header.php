<?php
/**
 * Header template.
 */

$simple_projects_heading_text = simple_projects_get_mod_or_null('simple_projects_heading_text', SIMPLE_PROJECTS_DEFAULT_HEADING_TEXT);
$simple_projects_tagline_text = simple_projects_get_mod_or_null('simple_projects_tagline_text', get_bloginfo('description'));
?>
<!doctype html>
<html <?php language_attributes(); ?> class="max-w-[100vw] overflow-x-hidden leading-[normal]">
  <head>
    <meta charset="<?php bloginfo('charset'); ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <?php wp_head(); ?>
  </head>

  <body <?php body_class('max-w-[100vw] overflow-x-hidden bg-white font-sans text-black antialiased'); ?>>
    <?php wp_body_open(); ?>

    <main class="mx-auto max-w-[700px] p-5">
      <header class="mb-8 flex items-center gap-4">
        <div class="inline-flex items-center rounded-xl border border-[#e5e7eb] p-0.5 shadow-sm">
          <img
            src="<?php echo esc_url(get_theme_mod('simple_projects_avatar_url', simple_projects_get_default_avatar_url())); ?>"
            height="80"
            width="80"
            alt="<?php bloginfo('name'); ?>"
            class="max-w-none rounded-[10px] object-cover"
          />
        </div>
        <div>
          <?php if ($simple_projects_heading_text !== null) : ?>
            <h1 class="text-[1.4rem] font-bold">
              <?php echo esc_html($simple_projects_heading_text); ?>
            </h1>
          <?php endif; ?>
          <?php if ($simple_projects_tagline_text !== null) : ?>
            <p class="mb-[10px] leading-[22px] text-[#666]">
              <?php echo esc_html($simple_projects_tagline_text); ?>
            </p>
          <?php endif; ?>
        </div>
      </header>
