
<?php
/**
 * Public Layout Template
 * Usage:
 * $pageTitle = "My Page Title";
 * include __DIR__ . '/public-layout.php';
 * 
 * Inside this file, put your main page HTML inside:
 * <?php start_content(); ?>
 *      ... your page content ...
 * <?php end_content(); ?>
 */

if (!function_exists('start_content')) {
    function start_content() {
        ob_start();
    }
}

if (!function_exists('end_content')) {
    function end_content() {
        $content = ob_get_clean();
        include __DIR__ . '/../../includes/header.php';
        echo $content;
        include __DIR__ . '/../../includes/footer.php';
    }
}
