<?php
/**
 * Dichiarazione del trattamento al registro unificato (DB Privacy Hub, se presente).
 * Nessuna email salvata: niente esportatore/cancellatore DSAR; i diritti si esercitano
 * modificando, nascondendo o cancellando la scheda (la cancellazione elimina anche le foto).
 */

if (!defined('ABSPATH')) exit;

class DBPL_Privacy {

    public static function init() {
        add_filter('dbph_processing_register', array(__CLASS__, 'declare_processing'));
        add_filter('dbseo_processing_register', array(__CLASS__, 'declare_processing'));
    }

    public static function declare_processing($register) {
        $n = (int) wp_count_posts(DBPL_Pilots::CPT)->publish;
        if (!$n) return $register;
        $register[] = array(
            'id'             => 'dbpl_piloti',
            'label'          => __('Schede dei piloti del raduno (DB Piloti)', 'db-piloti'),
            'status'         => 'active',
            'purpose'        => __('Presentare al pubblico piloti e mongolfiere partecipanti, sul sito e nell\'app dell\'evento.', 'db-piloti'),
            'legal_basis'    => __('Consenso del pilota (art. 6.1.a GDPR), raccolto con modulo firmato e registrato nella scheda.', 'db-piloti'),
            'data_collected' => __('Nome, cognome, nazionalità, foto del pilota e del pallone, numero di iscrizione, dati tecnici del pallone. Data e riferimento del modulo di consenso (non pubblicati).', 'db-piloti'),
            'retention'      => __('Fino alla revoca del consenso o alla cancellazione della scheda; la cancellazione elimina anche le foto caricate dalla scheda.', 'db-piloti'),
            'transfers'      => __('Nessuno. Le schede pubblicate sono leggibili da chiunque sul sito e nell\'app dell\'evento.', 'db-piloti'),
        );
        return $register;
    }
}
