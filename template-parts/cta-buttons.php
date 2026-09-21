<?php
/**
 * Call to action buttons template part.
 */

if (!defined('ABSPATH')) {
    exit;
}

$simple_projects_cta_primary_text   = simple_projects_get_mod_or_null('simple_projects_cta_primary_text', SIMPLE_PROJECTS_DEFAULT_CTA_PRIMARY_TEXT);
$simple_projects_cta_primary_url    = simple_projects_get_mod_or_null('simple_projects_cta_primary_url', SIMPLE_PROJECTS_DEFAULT_CTA_PRIMARY_URL);
$simple_projects_cta_secondary_text = simple_projects_get_mod_or_null('simple_projects_cta_secondary_text', SIMPLE_PROJECTS_DEFAULT_CTA_SECONDARY_TEXT);
$simple_projects_cta_secondary_url  = simple_projects_get_mod_or_null('simple_projects_cta_secondary_url', SIMPLE_PROJECTS_DEFAULT_CTA_SECONDARY_URL);

$simple_projects_show_primary_cta   = $simple_projects_cta_primary_text !== null && $simple_projects_cta_primary_url !== null;
$simple_projects_show_secondary_cta = $simple_projects_cta_secondary_text !== null && $simple_projects_cta_secondary_url !== null;
?>
<?php if ($simple_projects_show_primary_cta) : ?>
  <a href="<?php echo esc_url($simple_projects_cta_primary_url); ?>">
    <button
      class="relative inline-flex cursor-pointer items-center justify-center gap-2 overflow-hidden rounded-xl border border-white/20 bg-[linear-gradient(145deg,#1a1a1a,#2c2c2c_25%,#1f1f1f_50%,#2a2a2a_75%,#0f0f0f)] px-3 py-[9px] text-[0.95rem] tracking-[0.02em] text-white backdrop-blur-[20px] transition-all duration-[400ms] ease-[cubic-bezier(.25,.46,.45,.94)] before:absolute before:-left-1/2 before:-top-1/2 before:h-[200%] before:w-[200%] before:scale-0 before:rounded-full before:bg-[radial-gradient(circle_at_center,rgba(255,255,255,.15)_0,rgba(255,255,255,.05)_30%,transparent_70%)] before:transition-transform before:duration-[600ms] before:ease-in-out before:content-[''] after:pointer-events-none after:absolute after:inset-px after:rounded-[11px] after:bg-[linear-gradient(145deg,rgba(255,255,255,.1),transparent_50%,rgba(255,255,255,.05))] after:content-[''] hover:border-white/20 hover:shadow-[0_8px_32px_-4px_rgba(0,0,0,.25),0_4px_16px_-2px_rgba(0,0,0,.15),inset_0_1px_0_rgba(255,255,255,.2)] hover:before:scale-100 focus:shadow-[0_0_0_4px_rgba(255,255,255,.15),0_8px_32px_-4px_rgba(0,0,0,.2),inset_0_1px_0_rgba(255,255,255,.2)] focus:outline-none active:-translate-y-px max-[768px]:gap-1.5 max-[768px]:px-4 max-[768px]:py-[0.65rem] max-[768px]:text-[0.85rem] max-[480px]:rounded-[14px] max-[480px]:px-[0.9rem] max-[480px]:py-[0.6rem] max-[480px]:text-[0.8rem] -translate-y-0.5"
    >
      <?php echo esc_html($simple_projects_cta_primary_text); ?>
    </button>
  </a>
<?php endif; ?>

<?php if ($simple_projects_show_primary_cta && $simple_projects_show_secondary_cta) : ?>
  &nbsp; &nbsp;
<?php endif; ?>

<?php if ($simple_projects_show_secondary_cta) : ?>
  <a href="<?php echo esc_url($simple_projects_cta_secondary_url); ?>" target="_blank" rel="noopener noreferrer">
    <button
      class="relative inline-flex cursor-pointer items-center justify-center gap-2 overflow-hidden rounded-xl border border-black bg-white/[0.08] px-3 py-[9px] text-[0.95rem] tracking-[0.02em] text-[#1a1a1a] backdrop-blur-[20px] transition-all duration-[400ms] ease-[cubic-bezier(.25,.46,.45,.94)] before:absolute before:-left-1/2 before:-top-1/2 before:h-[200%] before:w-[200%] before:scale-0 before:rounded-full before:bg-[radial-gradient(circle_at_center,rgba(255,255,255,.15)_0,rgba(255,255,255,.05)_30%,transparent_70%)] before:transition-transform before:duration-[600ms] before:ease-in-out before:content-[''] after:pointer-events-none after:absolute after:inset-px after:rounded-[11px] after:bg-[linear-gradient(145deg,rgba(255,255,255,.15),transparent_50%,rgba(255,255,255,.08))] after:content-[''] hover:bg-white/[0.18] hover:text-black hover:before:scale-100 focus:shadow-[0_0_0_3px_rgba(255,255,255,.12),0_4px_24px_-2px_rgba(0,0,0,.1)] focus:outline-none active:translate-y-0 max-[768px]:gap-1.5 max-[768px]:px-4 max-[768px]:py-[0.65rem] max-[768px]:text-[0.85rem] max-[480px]:rounded-xl max-[480px]:px-[0.9rem] max-[480px]:py-[0.6rem] max-[480px]:text-[0.8rem] -translate-y-0.5"
    >
      <?php echo esc_html($simple_projects_cta_secondary_text); ?>
    </button>
  </a>
<?php endif; ?>
