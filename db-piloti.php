<?php
/**
 * Plugin Name:       DB Piloti
 * Plugin URI:        https://github.com/dadebertolino/db-piloti
 * Description:       Schede di piloti e mongolfiere per raduni aerostatici: numero di iscrizione, foto del pilota e del pallone, nazionalità, matricola e dati tecnici. Pubblica solo le schede con il consenso del pilota, in un file JSON statico per app e PWA e con lo shortcode [db_piloti].
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Davide Bertolino
 * Author URI:        https://www.davidebertolino.it
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       db-piloti
 *
 * Privacy capabilities (per references/PRIVACY-INTEGRATION.md):
 *  - Personal data:        YES — nome, cognome, nazionalità e foto dei piloti (post dbpl_pilota)
 *  - Third-party scripts:  NO  — tutto servito dal sito
 *  - User consent:         YES — registrato dallo staff (modulo firmato dal pilota), non raccolto online
 *  - DSAR-aware:           NO  — nessuna email salvata: accesso e cancellazione si gestiscono dalla scheda
 *  - Hub-aware:            YES — dichiara il trattamento a dbph_processing_register
 */

if (!defined('ABSPATH')) exit;

define('DBPL_VERSION', '1.0.0');
define('DBPL_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('DBPL_PLUGIN_URL', plugin_dir_url(__FILE__));
define('DBPL_PLUGIN_FILE', __FILE__);

// Shared components — GitHub auto-updater
require_once DBPL_PLUGIN_DIR . 'inc/class-updater.php';
new DB_GitHub_Updater(__FILE__, 'dadebertolino', 'db-piloti');

require_once DBPL_PLUGIN_DIR . 'inc/class-dbpl-pilots.php';
require_once DBPL_PLUGIN_DIR . 'inc/class-dbpl-admin.php';
require_once DBPL_PLUGIN_DIR . 'inc/class-dbpl-shortcode.php';
require_once DBPL_PLUGIN_DIR . 'inc/class-dbpl-privacy.php';

register_activation_hook(__FILE__, array('DBPL_Pilots', 'activate'));

add_action('init', array('DBPL_Pilots', 'register'));
add_action('plugins_loaded', function () {
    DBPL_Pilots::init();
    DBPL_Admin::init();
    DBPL_Shortcode::init();
    DBPL_Privacy::init();
});
