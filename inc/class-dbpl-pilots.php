<?php
/**
 * Modello dati: tipo di contenuto "Pilota" (un equipaggio = un pallone = un numero),
 * foto ridimensionate in una cartella pubblica propria, file JSON statico.
 *
 * Regola di pubblicazione: escono solo le schede pubblicate, con numero, nome
 * e consenso del pilota registrato. Tutto il resto resta interno.
 */

if (!defined('ABSPATH')) exit;

class DBPL_Pilots {

    const CPT          = 'dbpl_pilota';
    const CAP          = 'dbpl_manage';
    const JSON_VERSION = 1;
    const IMG_MAX      = 720;   // lato lungo delle foto pubblicate, in pixel
    const CACHE_S      = 300;   // Cache-Control del file JSON

    /** Campi della scheda: chiave => tipo. */
    public static function fields() {
        return array(
            'numero'      => 'int',
            'nome'        => 'text',
            'cognome'     => 'text',
            'nazione'     => 'iso',
            'foto_pilota' => 'attachment',
            'pallone'     => 'text',     // nome del pallone o sponsor
            'foto_pallone'=> 'attachment',
            'matricola'   => 'text',     // es. I-ABCD
            'costruttore' => 'text',
            'modello'     => 'text',
            'volume'      => 'int',      // m³
            'anno'        => 'int',
            'forma'       => 'forma',    // classica | special
            'info_it'     => 'textarea',
            'info_en'     => 'textarea',
            'consenso'    => 'bool',
            'consenso_data' => 'date',
            'consenso_rif'  => 'text',   // riferimento al modulo firmato
        );
    }

    private static $dirty = false;

    /* ---------- Tipo di contenuto ---------- */

    public static function register() {
        $cap = self::CAP;
        register_post_type(self::CPT, array(
            'labels' => array(
                'name'               => __('Piloti', 'db-piloti'),
                'singular_name'      => __('Pilota', 'db-piloti'),
                'menu_name'          => __('Piloti', 'db-piloti'),
                'all_items'          => __('Tutti i piloti', 'db-piloti'),
                'add_new'            => __('Nuovo pilota', 'db-piloti'),
                'add_new_item'       => __('Nuovo pilota', 'db-piloti'),
                'edit_item'          => __('Modifica pilota', 'db-piloti'),
                'search_items'       => __('Cerca piloti', 'db-piloti'),
                'not_found'          => __('Nessun pilota.', 'db-piloti'),
                'not_found_in_trash' => __('Nessun pilota nel cestino.', 'db-piloti'),
            ),
            'public'              => false,
            'show_ui'             => true,
            'show_in_menu'        => true,
            'show_in_admin_bar'   => false,
            'show_in_rest'        => false,
            'exclude_from_search' => true,
            'menu_position'       => 5,
            'menu_icon'           => 'dashicons-groups',
            'supports'            => false,   // il titolo lo compone il plugin: "12 · Nome Cognome"
            'map_meta_cap'        => false,
            'capabilities'        => array(
                'edit_post' => $cap, 'read_post' => $cap, 'delete_post' => $cap,
                'edit_posts' => $cap, 'edit_others_posts' => $cap, 'edit_published_posts' => $cap, 'edit_private_posts' => $cap,
                'publish_posts' => $cap, 'read_private_posts' => $cap, 'create_posts' => $cap,
                'delete_posts' => $cap, 'delete_others_posts' => $cap, 'delete_published_posts' => $cap, 'delete_private_posts' => $cap,
            ),
        ));
    }

    public static function init() {
        add_action('save_post_' . self::CPT, array(__CLASS__, 'mark_dirty'), 99);
        add_action('trashed_post', array(__CLASS__, 'maybe_dirty'));
        add_action('untrashed_post', array(__CLASS__, 'maybe_dirty'));
        add_action('deleted_post', array(__CLASS__, 'maybe_dirty'), 10, 2);
        add_action('transition_post_status', array(__CLASS__, 'on_transition'), 10, 3);
        add_action('before_delete_post', array(__CLASS__, 'delete_own_media'), 10, 2);
        add_action('shutdown', array(__CLASS__, 'flush'));
        add_filter('wp_insert_post_empty_content', array(__CLASS__, 'allow_empty'), 10, 2);
    }

    public static function mark_dirty() { self::$dirty = true; }

    public static function maybe_dirty($id, $post = null) {
        $type = $post instanceof WP_Post ? $post->post_type : get_post_type($id);
        if ($type === self::CPT) self::$dirty = true;
    }

    public static function on_transition($new, $old, $post) {
        if ($post->post_type === self::CPT && $new !== $old) self::$dirty = true;
    }

    public static function flush() {
        if (self::$dirty) self::write_json();
    }

    public static function allow_empty($maybe_empty, $postarr) {
        return (($postarr['post_type'] ?? '') === self::CPT) ? false : $maybe_empty;
    }

    /**
     * Cancellazione definitiva di una scheda (diritto all'oblio): elimina anche le foto
     * caricate dalla scheda stessa (allegati con post_parent = la scheda).
     */
    public static function delete_own_media($post_id, $post = null) {
        $post = $post instanceof WP_Post ? $post : get_post($post_id);
        if (!$post || $post->post_type !== self::CPT) return;
        foreach (array('foto_pilota', 'foto_pallone') as $k) {
            $att = (int) get_post_meta($post_id, '_dbpl_' . $k, true);
            if ($att && (int) wp_get_post_parent_id($att) === (int) $post_id) wp_delete_attachment($att, true);
        }
        self::$dirty = true;
    }

    /* ---------- Lettura, pulizia e scrittura di una scheda ---------- */

    public static function get($post) {
        $post = get_post($post);
        if (!$post || $post->post_type !== self::CPT) return null;
        $out = array('id' => $post->ID, 'status' => $post->post_status);
        foreach (self::fields() as $k => $type) {
            $v = get_post_meta($post->ID, '_dbpl_' . $k, true);
            if ($type === 'int' || $type === 'attachment') $v = $v === '' ? null : (int) $v;
            elseif ($type === 'bool') $v = (bool) $v;
            else $v = (string) $v;
            $out[$k] = $v;
        }
        if ($out['forma'] === '') $out['forma'] = 'classica';
        return $out;
    }

    /** Pulisce i dati in arrivo dal modulo. Restituisce l'array pulito (mai errori: i controlli li fa ready()). */
    public static function sanitize($in) {
        $out = array();
        foreach (self::fields() as $k => $type) {
            $v = $in[$k] ?? '';
            switch ($type) {
                case 'int':
                    $v = is_numeric($v) && (int) $v > 0 ? min(999999, (int) $v) : null;
                    break;
                case 'attachment':
                    $v = (int) $v;
                    $v = ($v > 0 && wp_attachment_is_image($v)) ? $v : null;
                    break;
                case 'iso':
                    $v = strtoupper(preg_replace('/[^A-Za-z]/', '', (string) $v));
                    $v = strlen($v) === 2 ? $v : '';
                    break;
                case 'forma':
                    $v = $v === 'special' ? 'special' : 'classica';
                    break;
                case 'textarea':
                    $v = mb_substr(sanitize_textarea_field((string) $v), 0, 600);
                    break;
                case 'bool':
                    $v = !empty($v);
                    break;
                case 'date':
                    $v = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v) ? (string) $v : '';
                    break;
                default:
                    $v = mb_substr(sanitize_text_field((string) $v), 0, 120);
            }
            $out[$k] = $v;
        }
        if ($out['anno'] !== null && ($out['anno'] < 1900 || $out['anno'] > 2100)) $out['anno'] = null;
        return $out;
    }

    public static function save_meta($id, $p) {
        foreach (self::fields() as $k => $type) {
            $v = $p[$k];
            if ($v === null || $v === '' || $v === false) delete_post_meta($id, '_dbpl_' . $k);
            else update_post_meta($id, '_dbpl_' . $k, $type === 'bool' ? 1 : $v);
        }
        self::$dirty = true;
    }

    /** Titolo interno della scheda: "12 · Mario Rossi · Città di Mondovì". */
    public static function title($p) {
        $parts = array();
        if (!empty($p['numero'])) $parts[] = $p['numero'];
        $name = trim(($p['nome'] ?? '') . ' ' . ($p['cognome'] ?? ''));
        if ($name !== '') $parts[] = $name;
        if (!empty($p['pallone'])) $parts[] = $p['pallone'];
        return $parts ? implode(' · ', $parts) : __('(scheda senza dati)', 'db-piloti');
    }

    /**
     * Cosa manca perché la scheda sia pubblicabile. Array vuoto = pronta.
     */
    public static function missing($p) {
        $miss = array();
        if (empty($p['numero'])) $miss[] = __('numero di iscrizione', 'db-piloti');
        if (($p['nome'] ?? '') === '' || ($p['cognome'] ?? '') === '') $miss[] = __('nome e cognome', 'db-piloti');
        if (empty($p['consenso'])) $miss[] = __('consenso del pilota', 'db-piloti');
        return $miss;
    }

    /** Altre schede con lo stesso numero (ID), escluse quelle nel cestino. */
    public static function duplicates($numero, $exclude_id = 0) {
        if (!$numero) return array();
        return get_posts(array(
            'post_type'    => self::CPT,
            'post_status'  => array('publish', 'draft', 'pending', 'private'),
            'numberposts'  => -1,
            'fields'       => 'ids',
            'exclude'      => array((int) $exclude_id),
            'meta_key'     => '_dbpl_numero',
            'meta_value'   => (int) $numero,
        ));
    }

    /* ---------- Foto pubblicate ---------- */

    public static function public_dir() {
        $u = wp_upload_dir(null, false);
        return array('path' => trailingslashit($u['basedir']) . 'dbpl', 'url' => trailingslashit($u['baseurl']) . 'dbpl');
    }

    public static function json_url() {
        return self::public_dir()['url'] . '/piloti.json';
    }

    /**
     * Copia ridimensionata di una foto nella cartella pubblica, senza dati EXIF (posizione GPS, fotocamera).
     * Il nome cambia se cambia la foto: le app possono tenerla in cache per sempre.
     * Restituisce il nome del file o null.
     */
    private static function publish_image($att_id, $post_id, $role, &$keep) {
        if (!$att_id) return null;
        $src = get_attached_file($att_id);
        if (!$src || !file_exists($src)) return null;
        $webp = wp_image_editor_supports(array('mime_type' => 'image/webp'));
        $ext  = $webp ? 'webp' : 'jpg';
        $hash = substr(md5($src . '|' . filemtime($src) . '|' . self::IMG_MAX), 0, 10);
        $name = sprintf('%d-%s-%s.%s', $post_id, $role, $hash, $ext);
        $path = self::public_dir()['path'] . '/' . $name;
        $keep[$name] = true;
        if (file_exists($path)) return $name;

        $ed = wp_get_image_editor($src);
        if (is_wp_error($ed)) return null;
        $size = $ed->get_size();
        if ($size['width'] > self::IMG_MAX || $size['height'] > self::IMG_MAX) $ed->resize(self::IMG_MAX, self::IMG_MAX, false);
        $ed->set_quality(80);
        // GD non copia gli EXIF; con Imagick WordPress li toglie (filtro image_strip_meta, attivo di serie).
        add_filter('image_strip_meta', '__return_true', 99);
        $saved = $ed->save($path, $webp ? 'image/webp' : 'image/jpeg');
        remove_filter('image_strip_meta', '__return_true', 99);
        return is_wp_error($saved) ? null : $name;
    }

    /* ---------- File JSON per app, PWA e shortcode ---------- */

    /** Schede pubblicabili, ordinate per numero. */
    public static function public_list(&$keep = null) {
        $keep  = is_array($keep) ? $keep : array();
        $posts = get_posts(array('post_type' => self::CPT, 'post_status' => 'publish', 'numberposts' => -1));
        $rows  = array();
        foreach ($posts as $post) {
            $p = self::get($post);
            if (!$p || self::missing($p)) continue;
            $info = ($p['info_it'] !== '' || $p['info_en'] !== '') ? array('it' => $p['info_it'], 'en' => $p['info_en'] !== '' ? $p['info_en'] : $p['info_it']) : null;
            $rows[] = array(
                'id'           => 'dbpl-' . $p['id'],
                'numero'       => $p['numero'],
                'nome'         => $p['nome'],
                'cognome'      => $p['cognome'],
                'nazione'      => $p['nazione'] !== '' ? $p['nazione'] : null,
                'foto_pilota'  => self::publish_image($p['foto_pilota'], $p['id'], 'pilota', $keep),
                'foto_pallone' => self::publish_image($p['foto_pallone'], $p['id'], 'pallone', $keep),
                'pallone'      => array(
                    'nome'        => $p['pallone'] !== '' ? $p['pallone'] : null,
                    'matricola'   => $p['matricola'] !== '' ? $p['matricola'] : null,
                    'costruttore' => $p['costruttore'] !== '' ? $p['costruttore'] : null,
                    'modello'     => $p['modello'] !== '' ? $p['modello'] : null,
                    'volume_m3'   => $p['volume'],
                    'anno'        => $p['anno'],
                    'forma'       => $p['forma'],
                ),
                'info'         => $info,
            );
        }
        usort($rows, function ($a, $b) { return $a['numero'] <=> $b['numero']; });
        return $rows;
    }

    public static function write_json() {
        self::$dirty = false;
        $d = self::public_dir();
        if (!wp_mkdir_p($d['path'])) return false;

        $ht = $d['path'] . '/.htaccess';
        if (!file_exists($ht)) {
            @file_put_contents($ht, "Options -Indexes\n<IfModule mod_headers.c>\n  Header set Access-Control-Allow-Origin \"*\"\n  <Files \"piloti.json\">\n    Header set Cache-Control \"public, max-age=" . self::CACHE_S . "\"\n  </Files>\n</IfModule>\n");
        }
        if (!file_exists($d['path'] . '/index.html')) @file_put_contents($d['path'] . '/index.html', '');

        $keep = array();
        $json = wp_json_encode(array(
            'version' => self::JSON_VERSION,
            'updated' => wp_date('c'),
            'foto'    => $d['url'] . '/',   // base delle foto: foto_pilota e foto_pallone sono nomi di file
            'piloti'  => self::public_list($keep),
        ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $tmp = $d['path'] . '/piloti.json.tmp';
        if (@file_put_contents($tmp, $json) === false) return false;
        $ok = @rename($tmp, $d['path'] . '/piloti.json');

        // Via le foto non più pubblicate (scheda in bozza, senza consenso, foto cambiata o cancellata).
        foreach (array_merge((array) glob($d['path'] . '/*.webp'), (array) glob($d['path'] . '/*.jpg')) as $f) {
            if (!isset($keep[basename($f)])) @unlink($f);
        }
        return $ok;
    }

    /* ---------- Attivazione ---------- */

    public static function activate() {
        // Stesso staff di DB Voli Oggi e DB Punti Mappa.
        $roles = apply_filters('dbpl_roles', array('administrator', 'editor'));
        foreach (wp_roles()->role_objects as $name => $role) {
            if (in_array($name, $roles, true) || $role->has_cap('dbvo_manage') || $role->has_cap('dbpm_manage')) $role->add_cap(self::CAP);
        }
        self::write_json();
    }
}
