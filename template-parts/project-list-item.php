<?php
/**
 * Project showcase list item template part.
 */

if (!defined('ABSPATH')) {
    exit;
}

$simple_projects_project_blurb       = get_post_meta(get_the_ID(), SIMPLE_PROJECT_META_BLURB, true);
$simple_projects_project_description = get_post_meta(get_the_ID(), SIMPLE_PROJECT_META_DESC, true);
$simple_projects_project_icon        = simple_projects_get_project_icon(get_the_ID());
$simple_projects_project_url         = get_post_meta(get_the_ID(), SIMPLE_PROJECT_META_URL, true);
$simple_projects_project_pinned      = get_post_meta(get_the_ID(), SIMPLE_PROJECT_META_PINNED, true);
$simple_projects_list_has_pinned     = simple_projects_project_list_has_pinned();

// The connector line sits under the project icon, which shifts right only when
// the list reserves a pin slot.
$simple_projects_line_offset = $simple_projects_list_has_pinned ? 'before:left-[3.5rem]' : 'before:left-4';
?>
<li class="relative flex gap-5 before:absolute <?php echo esc_attr($simple_projects_line_offset); ?> before:z-[9] before:h-full before:border-[0.5px] before:border-[#e5e7eb] before:content-[''] last:before:hidden">
  <div class="z-[9999] flex shrink-0 items-start gap-2">
    <?php if ($simple_projects_project_pinned) : ?>
      <div class="flex h-8 w-8 items-center justify-center rounded-xl border border-[#e5e7eb] bg-white shadow-sm">
        <i class="<?php echo esc_attr(SIMPLE_PROJECT_PINNED_ICON); ?> text-[14px] leading-none text-zinc-800" aria-hidden="true"></i>
        <span class="sr-only"><?php esc_html_e('Pinned', 'simple-projects'); ?></span>
      </div>
    <?php elseif ($simple_projects_list_has_pinned) : ?>
      <div class="h-8 w-8" aria-hidden="true"></div>
    <?php endif; ?>
    <div class="flex h-8 w-8 items-center justify-center rounded-xl border border-[#e5e7eb] bg-white shadow-sm">
      <i class="<?php echo esc_attr($simple_projects_project_icon); ?> text-[14px] leading-none text-zinc-800" aria-hidden="true"></i>
    </div>
  </div>
  <div class="min-w-0 flex-1 pb-6">
    <p class="mb-[10px] leading-[22px] text-[#2b2b2b]">
      <?php if ($simple_projects_project_url) : ?>
        <a href="<?php echo esc_url($simple_projects_project_url); ?>" target="_blank" rel="noopener noreferrer" class="font-semibold text-black underline"><?php echo esc_html(get_the_title()); ?></a>
      <?php else : ?>
        <span class="font-semibold text-black"><?php echo esc_html(get_the_title()); ?></span>
      <?php endif; ?>
      <?php if ($simple_projects_project_description) : ?>
        - <?php echo esc_html($simple_projects_project_description); ?>
      <?php endif; ?>
    </p>
    <?php if ($simple_projects_project_blurb) : ?>
      <div class="mb-5 flex flex-wrap items-center">
        <div class="flex items-center text-[13px] text-[#666]">
          <div><?php echo esc_html($simple_projects_project_blurb); ?></div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</li>
