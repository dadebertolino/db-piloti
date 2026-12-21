<?php
if (!defined('WP_UNINSTALL_PLUGIN')) exit;

// Schede (post e relativi meta). Le foto restano nella libreria media: si cancellano da lì se serve.
$ids = get_posts(array('post_type' => 'dbpl_pilota', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids'));
foreach ($ids as $id) {
    wp_delete_post($id, true);
}

foreach (wp_roles()->role_objects as $role) {
    $role->remove_cap('dbpl_manage');
}

// Cartella pubblica: JSON e foto ridimensionate.
$u   = wp_upload_dir(null, false);
$dir = trailingslashit($u['basedir']) . 'dbpl';
foreach (array_merge((array) glob($dir . '/*.webp'), (array) glob($dir . '/*.jpg')) as $f) {
    @unlink($f);
}
foreach (array('piloti.json', 'piloti.json.tmp', '.htaccess', 'index.html') as $f) {
    if (file_exists($dir . '/' . $f)) @unlink($dir . '/' . $f);
}
@rmdir($dir);
