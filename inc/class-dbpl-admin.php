<?php
/**
 * Amministrazione: scheda del pilota (equipaggio, pallone, curiosità, consenso),
 * elenco ordinato per numero, avvisi su doppioni e dati mancanti.
 */

if (!defined('ABSPATH')) exit;

class DBPL_Admin {

    public static function init() {
        add_action('add_meta_boxes_' . DBPL_Pilots::CPT, array(__CLASS__, 'meta_boxes'));
        add_action('save_post_' . DBPL_Pilots::CPT, array(__CLASS__, 'save_post'), 10, 2);
        add_filter('wp_insert_post_data', array(__CLASS__, 'post_data'), 10, 2);
        add_filter('redirect_post_location', array(__CLASS__, 'redirect_after_save'), 10, 2);
        add_action('admin_notices', array(__CLASS__, 'notices'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'assets'));
        add_filter('manage_' . DBPL_Pilots::CPT . '_posts_columns', array(__CLASS__, 'columns'));
        add_action('manage_' . DBPL_Pilots::CPT . '_posts_custom_column', array(__CLASS__, 'column'), 10, 2);
        add_filter('manage_edit-' . DBPL_Pilots::CPT . '_sortable_columns', array(__CLASS__, 'sortable'));
        add_action('pre_get_posts', array(__CLASS__, 'order_by_number'));
        add_filter('views_edit-' . DBPL_Pilots::CPT, array(__CLASS__, 'list_help'));
        add_filter('post_row_actions', array(__CLASS__, 'row_actions'), 10, 2);
    }

    private static function is_our_screen() {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        return $screen && $screen->post_type === DBPL_Pilots::CPT;
    }

    public static function assets() {
        if (!self::is_our_screen()) return;
        wp_enqueue_style('dbpl-db-admin-ui', DBPL_PLUGIN_URL . 'assets/css/db-admin-ui.css', array(), DBPL_VERSION);
        wp_enqueue_style('dbpl-admin', DBPL_PLUGIN_URL . 'assets/css/admin.css', array('dbpl-db-admin-ui'), DBPL_VERSION);
        if (get_current_screen()->base !== 'post') return;
        global $post;
        wp_enqueue_media($post ? array('post' => $post->ID) : array()); // foto caricate qui = allegate alla scheda
        wp_enqueue_script('dbpl-admin', DBPL_PLUGIN_URL . 'assets/js/admin.js', array('jquery'), DBPL_VERSION, true);
        wp_localize_script('dbpl-admin', 'DBPL', array(
            't' => array(
                'choose'  => __('Scegli la foto', 'db-piloti'),
                'use'     => __('Usa questa foto', 'db-piloti'),
            ),
        ));
    }

    /* ---------- Scheda ---------- */

    public static function meta_boxes() {
        add_meta_box('dbpl_crew', __('Pilota', 'db-piloti'), array(__CLASS__, 'box_crew'), DBPL_Pilots::CPT, 'normal', 'high');
        add_meta_box('dbpl_balloon', __('Pallone', 'db-piloti'), array(__CLASS__, 'box_balloon'), DBPL_Pilots::CPT, 'normal', 'high');
        add_meta_box('dbpl_info', __('Curiosità', 'db-piloti'), array(__CLASS__, 'box_info'), DBPL_Pilots::CPT, 'normal', 'default');
        add_meta_box('dbpl_consent', __('Consenso alla pubblicazione', 'db-piloti'), array(__CLASS__, 'box_consent'), DBPL_Pilots::CPT, 'side', 'high');
    }

    private static function data($post) {
        $p = DBPL_Pilots::get($post);
        if (!$p) {
            $p = array_fill_keys(array_keys(DBPL_Pilots::fields()), '');
            $p['forma'] = 'classica';
        }
        return $p;
    }

    private static function text($name, $label, $value, $attrs = '') {
        printf(
            '<p class="db-field"><label for="dbpl_%1$s">%2$s</label><input type="text" id="dbpl_%1$s" name="dbpl[%1$s]" value="%3$s" %4$s></p>',
            esc_attr($name), esc_html($label), esc_attr((string) $value), $attrs // $attrs: solo stringhe fisse del plugin
        );
    }

    private static function photo($name, $label, $att_id) {
        $img = $att_id ? wp_get_attachment_image($att_id, 'medium', false, array('alt' => '')) : '';
        ?>
        <div class="db-field dbpl-photo" data-dbpl-photo>
            <label><?php echo esc_html($label); ?></label>
            <div class="dbpl-photo__preview" data-dbpl-preview><?php echo $img ? $img : '<span>' . esc_html__('Nessuna foto', 'db-piloti') . '</span>'; ?></div>
            <input type="hidden" name="dbpl[<?php echo esc_attr($name); ?>]" value="<?php echo esc_attr((string) $att_id); ?>" data-dbpl-id>
            <button type="button" class="db-btn" data-dbpl-pick><?php esc_html_e('Scegli o carica', 'db-piloti'); ?></button>
            <button type="button" class="button-link dbpl-photo__remove" data-dbpl-remove <?php echo $att_id ? '' : 'hidden'; ?>><?php esc_html_e('Togli', 'db-piloti'); ?></button>
        </div>
        <?php
    }

    public static function box_crew($post) {
        $p = self::data($post);
        wp_nonce_field('dbpl_save_' . $post->ID, 'dbpl_nonce');
        echo '<div class="db-admin dbpl-admin">';
        echo '<div class="dbpl-row">';
        self::text('numero', __('Numero di iscrizione', 'db-piloti'), $p['numero'], 'inputmode="numeric" pattern="[0-9]*" class="dbpl-num" required');
        echo '<div class="dbpl-grow db-grid-2">';
        self::text('nome', __('Nome', 'db-piloti'), $p['nome'], 'required');
        self::text('cognome', __('Cognome', 'db-piloti'), $p['cognome'], 'required');
        echo '</div></div>';
        self::text('nazione', __('Nazionalità (codice a 2 lettere: IT, FR, DE, CH…)', 'db-piloti'), $p['nazione'], 'maxlength="2" list="dbpl-nazioni" class="dbpl-iso" autocomplete="off"');
        echo '<datalist id="dbpl-nazioni">';
        foreach (array('IT', 'FR', 'DE', 'CH', 'AT', 'GB', 'BE', 'NL', 'LU', 'ES', 'PT', 'SI', 'HR', 'HU', 'CZ', 'SK', 'PL', 'LT', 'DK', 'SE', 'NO', 'FI', 'IE', 'SM', 'LI', 'MC', 'US', 'CA', 'BR', 'AU', 'JP') as $c) {
            echo '<option value="' . esc_attr($c) . '">';
        }
        echo '</datalist>';
        self::photo('foto_pilota', __('Foto del pilota', 'db-piloti'), $p['foto_pilota']);
        echo '</div>';
    }

    public static function box_balloon($post) {
        $p = self::data($post);
        echo '<div class="db-admin dbpl-admin">';
        self::text('pallone', __('Nome del pallone o sponsor', 'db-piloti'), $p['pallone']);
        self::photo('foto_pallone', __('Foto del pallone', 'db-piloti'), $p['foto_pallone']);
        echo '<div class="db-grid-2">';
        self::text('matricola', __('Matricola (es. I-ABCD)', 'db-piloti'), $p['matricola'], 'autocapitalize="characters"');
        self::text('costruttore', __('Costruttore', 'db-piloti'), $p['costruttore'], 'list="dbpl-costruttori"');
        self::text('modello', __('Modello (es. Z-105)', 'db-piloti'), $p['modello']);
        self::text('volume', __('Volume (m³)', 'db-piloti'), $p['volume'], 'inputmode="numeric" pattern="[0-9]*"');
        self::text('anno', __('Anno di costruzione', 'db-piloti'), $p['anno'], 'inputmode="numeric" pattern="[0-9]*" maxlength="4"');
        echo '</div>';
        echo '<datalist id="dbpl-costruttori">';
        foreach (array('Cameron Balloons', 'Ultramagic', 'Kubicek Balloons', 'Lindstrand', 'Schroeder Fire Balloons', 'Thunder & Colt', 'Lindstrand Technologies') as $c) {
            echo '<option value="' . esc_attr($c) . '">';
        }
        echo '</datalist>';
        ?>
        <fieldset class="db-field dbpl-forma">
            <legend><strong><?php esc_html_e('Forma', 'db-piloti'); ?></strong></legend>
            <label><input type="radio" name="dbpl[forma]" value="classica" <?php checked($p['forma'], 'classica'); ?>> <?php esc_html_e('Classica', 'db-piloti'); ?></label>
            <label><input type="radio" name="dbpl[forma]" value="special" <?php checked($p['forma'], 'special'); ?>> <?php esc_html_e('Special shape', 'db-piloti'); ?></label>
        </fieldset>
        <?php
        echo '</div>';
    }

    public static function box_info($post) {
        $p = self::data($post);
        ?>
        <div class="db-admin dbpl-admin db-grid-2">
            <p class="db-field"><label for="dbpl_info_it"><?php esc_html_e('Curiosità (italiano)', 'db-piloti'); ?></label>
                <textarea id="dbpl_info_it" name="dbpl[info_it]" rows="3" maxlength="600"><?php echo esc_textarea($p['info_it']); ?></textarea></p>
            <p class="db-field"><label for="dbpl_info_en"><?php esc_html_e('Curiosità (inglese)', 'db-piloti'); ?></label>
                <textarea id="dbpl_info_en" name="dbpl[info_en]" rows="3" maxlength="600"><?php echo esc_textarea($p['info_en']); ?></textarea></p>
        </div>
        <?php
    }

    public static function box_consent($post) {
        $p = self::data($post);
        ?>
        <div class="db-admin dbpl-admin dbpl-consent">
            <p><label class="dbpl-consent__check"><input type="checkbox" name="dbpl[consenso]" value="1" <?php checked(!empty($p['consenso'])); ?>>
                <?php esc_html_e('Il pilota ha firmato il modulo che autorizza la pubblicazione di foto e dati', 'db-piloti'); ?></label></p>
            <p class="db-field"><label for="dbpl_consenso_data"><?php esc_html_e('Data del modulo', 'db-piloti'); ?></label>
                <input type="date" id="dbpl_consenso_data" name="dbpl[consenso_data]" value="<?php echo esc_attr($p['consenso_data']); ?>"></p>
            <p class="db-field"><label for="dbpl_consenso_rif"><?php esc_html_e('Riferimento (es. n. protocollo, cartella)', 'db-piloti'); ?></label>
                <input type="text" id="dbpl_consenso_rif" name="dbpl[consenso_rif]" value="<?php echo esc_attr($p['consenso_rif']); ?>" maxlength="120"></p>
            <p class="db-help"><?php esc_html_e('Senza consenso la scheda resta interna: non compare né nell\'app né sul sito. Se il pilota ritira il consenso, togli la spunta: foto e dati spariscono entro pochi minuti.', 'db-piloti'); ?></p>
            <?php $by = get_post_meta($post->ID, '_dbpl_consenso_by', true); if ($by) : ?><p class="db-help"><?php echo esc_html($by); ?></p><?php endif; ?>
        </div>
        <?php
    }

    private static function posted() {
        $raw = isset($_POST['dbpl']) && is_array($_POST['dbpl']) ? wp_unslash($_POST['dbpl']) : array();
        return DBPL_Pilots::sanitize($raw);
    }

    private static function valid_request($post_id) {
        if (!isset($_POST['dbpl_nonce'])) return false;
        if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['dbpl_nonce'])), 'dbpl_save_' . $post_id)) return false;
        return current_user_can(DBPL_Pilots::CAP);
    }

    /** Titolo composto dai campi; scheda incompleta = resta in bozza. */
    public static function post_data($data, $postarr) {
        if (($data['post_type'] ?? '') !== DBPL_Pilots::CPT) return $data;
        $id = (int) ($postarr['ID'] ?? 0);
        if (!$id || !self::valid_request($id)) return $data;
        $p = self::posted();
        $data['post_title'] = wp_slash(DBPL_Pilots::title($p));
        if ($data['post_status'] === 'publish' && DBPL_Pilots::missing($p)) {
            $data['post_status'] = 'draft';
            self::flash('error', sprintf(__('Scheda salvata in bozza: per pubblicarla mancano %s.', 'db-piloti'), implode(', ', DBPL_Pilots::missing($p))));
        }
        return $data;
    }

    public static function save_post($post_id, $post) {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (wp_is_post_revision($post_id) || !self::valid_request($post_id)) return;
        $p   = self::posted();
        $old = DBPL_Pilots::get($post_id);
        DBPL_Pilots::save_meta($post_id, $p);

        // Chi ha registrato il consenso e quando (traccia interna, non pubblicata).
        if ($p['consenso'] && (!$old || empty($old['consenso']))) {
            $u = wp_get_current_user();
            update_post_meta($post_id, '_dbpl_consenso_by', sprintf(__('Consenso registrato da %1$s il %2$s.', 'db-piloti'), $u->display_name, wp_date('j/n/Y H:i')));
        } elseif (!$p['consenso']) {
            delete_post_meta($post_id, '_dbpl_consenso_by');
        }

        // Foto caricate dalla scheda: legate alla scheda, così si cancellano con lei.
        foreach (array('foto_pilota', 'foto_pallone') as $k) {
            if ($p[$k] && !wp_get_post_parent_id($p[$k])) wp_update_post(array('ID' => $p[$k], 'post_parent' => $post_id));
        }

        $dup = DBPL_Pilots::duplicates($p['numero'], $post_id);
        if ($dup) {
            self::flash('warning', sprintf(__('Il numero %1$d è già usato da: %2$s. Ogni pallone deve avere il suo numero.', 'db-piloti'), $p['numero'], implode(', ', array_map('get_the_title', $dup))));
        }
    }

    /* ---------- Avvisi dopo il salvataggio ---------- */

    private static function flash($type, $msg) {
        $key  = 'dbpl_flash_' . get_current_user_id();
        $list = get_transient($key) ?: array();
        $list[] = array($type, $msg);
        set_transient($key, $list, 60);
    }

    public static function redirect_after_save($location, $post_id) {
        return get_post_type($post_id) === DBPL_Pilots::CPT && get_transient('dbpl_flash_' . get_current_user_id())
            ? add_query_arg('dbpl_flash', 1, $location) : $location;
    }

    public static function notices() {
        if (!self::is_our_screen()) return;
        if (!empty($_GET['dbpl_flash'])) {
            $key = 'dbpl_flash_' . get_current_user_id();
            foreach ((array) get_transient($key) as $n) {
                if (!is_array($n)) continue;
                printf('<div class="notice notice-%1$s"><p>%2$s</p></div>', esc_attr($n[0]), esc_html($n[1]));
            }
            delete_transient($key);
        }
        // Scheda aperta: ricorda cosa manca.
        $screen = get_current_screen();
        if ($screen->base === 'post' && isset($_GET['post'])) {
            $p = DBPL_Pilots::get((int) $_GET['post']);
            if ($p && $p['status'] === 'publish' && !DBPL_Pilots::missing($p)) {
                echo '<div class="notice notice-success"><p>' . esc_html__('Scheda visibile nell\'app e sul sito.', 'db-piloti') . '</p></div>';
            } elseif ($p && DBPL_Pilots::missing($p)) {
                echo '<div class="notice notice-info"><p>' . esc_html(sprintf(__('Non visibile: mancano %s.', 'db-piloti'), implode(', ', DBPL_Pilots::missing($p)))) . '</p></div>';
            }
        }
    }

    /* ---------- Elenco ---------- */

    public static function columns($cols) {
        return array(
            'cb'           => $cols['cb'] ?? '',
            'dbpl_num'     => __('N.', 'db-piloti'),
            'dbpl_foto'    => __('Foto', 'db-piloti'),
            'title'        => __('Pilota · pallone', 'db-piloti'),
            'dbpl_naz'     => __('Nazione', 'db-piloti'),
            'dbpl_tec'     => __('Pallone', 'db-piloti'),
            'dbpl_vis'     => __('Pubblicazione', 'db-piloti'),
        );
    }

    public static function column($col, $post_id) {
        $p = DBPL_Pilots::get($post_id);
        if (!$p) return;
        switch ($col) {
            case 'dbpl_num':
                echo $p['numero'] ? '<strong class="dbpl-badge">' . esc_html($p['numero']) . '</strong>' : '—';
                break;
            case 'dbpl_foto':
                foreach (array('foto_pilota', 'foto_pallone') as $k) {
                    if ($p[$k]) echo wp_get_attachment_image($p[$k], array(48, 48), false, array('class' => 'dbpl-thumb', 'alt' => ''));
                }
                break;
            case 'dbpl_naz':
                echo esc_html($p['nazione'] ?: '—');
                break;
            case 'dbpl_tec':
                $bits = array_filter(array($p['matricola'], trim($p['costruttore'] . ' ' . $p['modello']), $p['volume'] ? $p['volume'] . ' m³' : ''));
                echo esc_html(implode(' · ', $bits) ?: '—');
                if ($p['forma'] === 'special') echo ' <span class="dbpl-tag">' . esc_html__('special', 'db-piloti') . '</span>';
                break;
            case 'dbpl_vis':
                $miss = DBPL_Pilots::missing($p);
                if ($p['status'] === 'publish' && !$miss) echo '<span class="dbpl-ok">' . esc_html__('Visibile', 'db-piloti') . '</span>';
                elseif ($miss) echo '<span class="dbpl-no">' . esc_html(sprintf(__('Manca: %s', 'db-piloti'), implode(', ', $miss))) . '</span>';
                else echo '<span class="dbpl-no">' . esc_html__('Bozza', 'db-piloti') . '</span>';
                break;
        }
    }

    public static function sortable($cols) {
        $cols['dbpl_num'] = 'dbpl_num';
        return $cols;
    }

    /** Elenco ordinato per numero (anche le schede ancora senza numero restano visibili). */
    public static function order_by_number($q) {
        if (!is_admin() || !$q->is_main_query() || $q->get('post_type') !== DBPL_Pilots::CPT) return;
        $by = $q->get('orderby');
        if ($by && $by !== 'dbpl_num') return;
        $q->set('meta_query', array(
            'relation' => 'OR',
            'num'      => array('key' => '_dbpl_numero', 'type' => 'NUMERIC', 'compare' => 'EXISTS'),
            'no_num'   => array('key' => '_dbpl_numero', 'compare' => 'NOT EXISTS'),
        ));
        $q->set('orderby', array('num' => $q->get('order') === 'DESC' ? 'DESC' : 'ASC', 'date' => 'DESC'));
    }

    public static function list_help($views) {
        echo '<div class="db-admin dbpl-admin dbpl-listhelp"><p>'
            . esc_html__('Sito: shortcode', 'db-piloti') . ' <code>[db_piloti]</code> · '
            . esc_html__('App e PWA:', 'db-piloti') . ' <code>' . esc_html(DBPL_Pilots::json_url()) . '</code></p></div>';
        return $views;
    }

    public static function row_actions($actions, $post) {
        if ($post->post_type === DBPL_Pilots::CPT) unset($actions['inline hide-if-no-js']); // la modifica rapida salterebbe i controlli
        return $actions;
    }
}
