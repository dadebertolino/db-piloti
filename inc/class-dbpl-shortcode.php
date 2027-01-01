<?php
/**
 * Shortcode [db_piloti]: griglia di schede con ricerca, filtri e dettaglio in finestra.
 * Legge lo stesso file JSON delle app: sul sito compare esattamente ciò che compare nell'app.
 *
 * Attributi:
 *   lingua="it|en"   lingua dei testi (di serie: quella del sito)
 *   filtri="si|no"   ricerca e filtri sopra la griglia (di serie: si)
 */

if (!defined('ABSPATH')) exit;

class DBPL_Shortcode {

    private static $count = 0;

    public static function init() {
        add_shortcode('db_piloti', array(__CLASS__, 'render'));
    }

    private static function strings($lang) {
        $it = array(
            'search' => 'Cerca pilota, pallone, matricola o nazione', 'all' => 'Tutti', 'special' => 'Special shape',
            'filters' => 'Filtra i piloti', 'none' => 'Nessun pilota corrisponde alla ricerca.', 'empty' => 'L\'elenco dei piloti sarà pubblicato a breve.',
            'country' => 'Nazione', 'reg' => 'Matricola', 'maker' => 'Costruttore', 'model' => 'Modello',
            'volume' => 'Volume', 'year' => 'Anno', 'shape' => 'Forma', 'classic' => 'Classica', 'close' => 'Chiudi',
            'count' => '%d piloti', 'number' => 'Numero',
        );
        $en = array(
            'search' => 'Search pilot, balloon, registration or country', 'all' => 'All', 'special' => 'Special shape',
            'filters' => 'Filter pilots', 'none' => 'No pilot matches your search.', 'empty' => 'The list of pilots will be published soon.',
            'country' => 'Country', 'reg' => 'Registration', 'maker' => 'Manufacturer', 'model' => 'Model',
            'volume' => 'Volume', 'year' => 'Year', 'shape' => 'Shape', 'classic' => 'Classic', 'close' => 'Close',
            'count' => '%d pilots', 'number' => 'Number',
        );
        return $lang === 'en' ? $en : $it;
    }

    /** Bandiera emoji dal codice ISO (su Windows compaiono le due lettere). */
    public static function flag($iso) {
        if (!is_string($iso) || !preg_match('/^[A-Z]{2}$/', $iso)) return '';
        return mb_chr(0x1F1E6 + ord($iso[0]) - 65, 'UTF-8') . mb_chr(0x1F1E6 + ord($iso[1]) - 65, 'UTF-8');
    }

    private static function data() {
        $file = DBPL_Pilots::public_dir()['path'] . '/piloti.json';
        if (!file_exists($file)) DBPL_Pilots::write_json();
        $d = json_decode((string) @file_get_contents($file), true);
        return is_array($d) && isset($d['piloti']) ? $d : array('foto' => '', 'piloti' => array());
    }

    public static function render($atts) {
        $a = shortcode_atts(array(
            'lingua' => strpos(get_locale(), 'en') === 0 ? 'en' : 'it',
            'filtri' => 'si',
        ), $atts, 'db_piloti');
        $lang = $a['lingua'] === 'en' ? 'en' : 'it';
        $t    = self::strings($lang);
        $d    = self::data();
        $list = $d['piloti'];
        $base = esc_url_raw($d['foto']);

        if (!$list) return '<div class="dbpl-wall"><p>' . esc_html($t['empty']) . '</p></div>';

        wp_enqueue_style('dbpl-front', DBPL_PLUGIN_URL . 'assets/css/front.css', array(), DBPL_VERSION);
        wp_enqueue_script('dbpl-front', DBPL_PLUGIN_URL . 'assets/js/front.js', array(), DBPL_VERSION, true);

        $uid  = 'dbpl-' . (++self::$count);
        $naz  = array_values(array_unique(array_filter(array_column($list, 'nazione'))));
        sort($naz);
        $has_special = (bool) array_filter($list, function ($p) { return ($p['pallone']['forma'] ?? '') === 'special'; });

        ob_start();
        ?>
        <div class="dbpl-wall" id="<?php echo esc_attr($uid); ?>" data-dbpl-wall data-lang="<?php echo esc_attr($lang); ?>">
            <?php if ($a['filtri'] !== 'no') : ?>
                <input type="search" class="dbpl-search" placeholder="<?php echo esc_attr($t['search']); ?>" aria-label="<?php echo esc_attr($t['search']); ?>" data-dbpl-q>
                <?php if ($has_special || count($naz) > 1) : ?>
                    <div class="dbpl-filters" role="group" aria-label="<?php echo esc_attr($t['filters']); ?>">
                        <button type="button" class="dbpl-chip" data-dbpl-f="tutti" aria-pressed="true"><?php echo esc_html($t['all']); ?></button>
                        <?php if ($has_special) : ?><button type="button" class="dbpl-chip" data-dbpl-f="special" aria-pressed="false"><?php echo esc_html($t['special']); ?></button><?php endif; ?>
                        <?php if (count($naz) > 1) foreach ($naz as $n) : ?>
                            <button type="button" class="dbpl-chip" data-dbpl-f="n:<?php echo esc_attr($n); ?>" aria-pressed="false"><?php echo esc_html(self::flag($n) . ' ' . $n); ?></button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <p class="dbpl-count" aria-live="polite" data-dbpl-count data-tpl="<?php echo esc_attr($t['count']); ?>"><?php echo esc_html(sprintf($t['count'], count($list))); ?></p>
            <?php endif; ?>

            <ul class="dbpl-grid">
                <?php foreach ($list as $i => $p) :
                    $b     = $p['pallone'];
                    $img   = $p['foto_pallone'] ?: $p['foto_pilota'];
                    $name  = trim($p['nome'] . ' ' . $p['cognome']);
                    $hay   = strtolower(implode(' ', array_filter(array($p['numero'], $name, $b['nome'] ?? '', $b['matricola'] ?? '', $p['nazione'] ?? ''))));
                    ?>
                    <li data-dbpl-item data-n="<?php echo esc_attr($p['nazione'] ?? ''); ?>" data-s="<?php echo ($b['forma'] ?? '') === 'special' ? '1' : '0'; ?>" data-q="<?php echo esc_attr($hay); ?>">
                        <button type="button" class="dbpl-card" data-dbpl-open="<?php echo (int) $i; ?>" aria-haspopup="dialog">
                            <span class="dbpl-card__img"><?php if ($img) : ?><img class="dbpl-card__fill" src="<?php echo esc_url($base . $img); ?>" alt="" loading="lazy" decoding="async"><img class="dbpl-card__photo" src="<?php echo esc_url($base . $img); ?>" alt="" loading="lazy" decoding="async"><?php else : ?><span aria-hidden="true">🎈</span><?php endif; ?></span>
                            <span class="dbpl-card__num"><span class="screen-reader-text"><?php echo esc_html($t['number']); ?> </span><?php echo (int) $p['numero']; ?></span>
                            <strong class="dbpl-card__pilot"><?php echo esc_html(trim(self::flag($p['nazione'] ?? '') . ' ' . $name)); ?></strong>
                            <?php if (!empty($b['nome'])) : ?><span class="dbpl-card__balloon"><?php echo esc_html($b['nome']); ?></span><?php endif; ?>
                            <?php if (($b['forma'] ?? '') === 'special') : ?><span class="dbpl-tag"><?php echo esc_html($t['special']); ?></span><?php endif; ?>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="dbpl-none" data-dbpl-none hidden><?php echo esc_html($t['none']); ?></p>

            <dialog class="dbpl-dialog" aria-labelledby="<?php echo esc_attr($uid); ?>-title" data-dbpl-dialog>
                <button type="button" class="dbpl-dialog__close" data-dbpl-close aria-label="<?php echo esc_attr($t['close']); ?>">×</button>
                <div data-dbpl-body></div>
            </dialog>
            <script type="application/json" data-dbpl-json><?php
                echo wp_json_encode(array('foto' => $base, 'piloti' => $list, 't' => $t, 'id' => $uid), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
            ?></script>
        </div>
        <?php
        return ob_get_clean();
    }
}
