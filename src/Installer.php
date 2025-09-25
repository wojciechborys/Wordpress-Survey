<?php

namespace Invette\Survey;

class Installer
{
    public static function install()
    {
        global $wpdb;
        $table = $wpdb->prefix . 'invette_survey_responses';
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE $table (
            id bigint(20) unsigned NOT NULL auto_increment,
            survey_data longtext NOT NULL,
            respondent_name varchar(255) DEFAULT NULL,
            respondent_email varchar(255) DEFAULT NULL,
            order_id bigint(20) DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id)
        ) $charset;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);

        add_option('invette_survey_questions', json_encode([]));
    }
}
