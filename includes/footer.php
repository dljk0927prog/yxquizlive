<?php
/**
 * Site-wide copyright footer (plain PHP — iFastNet / shared hosting compatible).
 * Include once before </body> on each public page.
 */
if (!empty($GLOBALS['site_footer_included'])) {
    return;
}
$GLOBALS['site_footer_included'] = true;
$site_footer_year = isset($site_footer_year) ? (int) $site_footer_year : 2026;
?>
<footer class="site-footer" role="contentinfo">
    <div class="site-footer-inner">
        <p class="site-footer-text">Copyright &copy; <?php echo $site_footer_year; ?> Desmond Liew. All Rights Reserved.</p>
    </div>
</footer>
