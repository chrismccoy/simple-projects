<?php
/**
 * Project Index
 */

get_header();

$simple_projects_blurb_one   = simple_projects_get_mod_or_null('simple_projects_blurb_one', SIMPLE_PROJECTS_DEFAULT_BLURB_ONE);
$simple_projects_blurb_two   = simple_projects_get_mod_or_null('simple_projects_blurb_two', SIMPLE_PROJECTS_DEFAULT_BLURB_TWO);
$simple_projects_blurb_three = simple_projects_get_mod_or_null('simple_projects_blurb_three', SIMPLE_PROJECTS_DEFAULT_BLURB_THREE);
?>

  <?php if ($simple_projects_blurb_one !== null) : ?>
    <p class="mb-[10px] leading-[22px] text-[#2b2b2b]">
      <?php echo esc_html($simple_projects_blurb_one); ?>
    </p>
  <?php endif; ?>

  <?php if ($simple_projects_blurb_two !== null) : ?>
    <p class="mb-[10px] leading-[22px] text-[#2b2b2b]">
      <?php echo esc_html($simple_projects_blurb_two); ?>
    </p>
  <?php endif; ?>

  <?php if ($simple_projects_blurb_three !== null) : ?>
    <p class="mb-[10px] leading-[22px] text-[#2b2b2b]">
      <?php echo esc_html($simple_projects_blurb_three); ?>
    </p>
  <?php endif; ?>

  <section class="mt-10">
    <ul id="project-list">
      <?php
      if (have_posts()) :
          while (have_posts()) :
              the_post();
              get_template_part('template-parts/project-list-item');
          endwhile;
      else :
          get_template_part('template-parts/project-list-empty');
      endif;
      ?>
    </ul>
  </section>

  <br />

<?php get_footer(); ?>
