<?php
/**
 * Footer template.
 */

if (!defined('ABSPATH')) {
    exit;
}

$simple_projects_has_any_cta =
    (simple_projects_get_mod_or_null('simple_projects_cta_primary_text', SIMPLE_PROJECTS_DEFAULT_CTA_PRIMARY_TEXT) !== null &&
        simple_projects_get_mod_or_null('simple_projects_cta_primary_url', SIMPLE_PROJECTS_DEFAULT_CTA_PRIMARY_URL) !== null) ||
    (simple_projects_get_mod_or_null('simple_projects_cta_secondary_text', SIMPLE_PROJECTS_DEFAULT_CTA_SECONDARY_TEXT) !== null &&
        simple_projects_get_mod_or_null('simple_projects_cta_secondary_url', SIMPLE_PROJECTS_DEFAULT_CTA_SECONDARY_URL) !== null);

$simple_projects_footer_text = simple_projects_get_mod_or_null('simple_projects_footer_text', SIMPLE_PROJECTS_DEFAULT_FOOTER_TEXT);
$simple_projects_footer_email = simple_projects_get_mod_or_null('simple_projects_footer_email', SIMPLE_PROJECTS_DEFAULT_FOOTER_EMAIL);

$simple_projects_has_footer_contact = $simple_projects_footer_text !== null;
?>
      <footer>
        <?php if ($simple_projects_has_footer_contact) : ?>
          <p class="mb-[10px] leading-[22px] text-[#2b2b2b]">
            <?php echo esc_html($simple_projects_footer_text); ?>
            <?php if ($simple_projects_footer_email !== null) : ?>
              <a href="mailto:<?php echo esc_attr($simple_projects_footer_email); ?>" class="text-black underline"><?php echo esc_html($simple_projects_footer_email); ?></a>.
            <?php endif; ?>
          </p>
        <?php endif; ?>
        <?php if ($simple_projects_has_any_cta) : ?>
          <br />
          <?php get_template_part('template-parts/cta-buttons'); ?>
        <?php endif; ?>
      </footer>
    </main>

    <?php wp_footer(); ?>
  </body>
</html>
