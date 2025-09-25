<?php

namespace Invette\Survey\Model;

class Survey
{
    public static function get_questions()
    {
        $data = get_option('invette_survey_questions', '[]');
        $questions = json_decode($data, true) ?: [];

        foreach ($questions as &$group) {
            if (!empty($group['questions'])) {
                foreach ($group['questions'] as &$q) {
                    if (!empty($q['options']) && is_array($q['options'])) {
                        // usuń puste opcje
                        $q['options'] = array_values(array_filter($q['options'], function($opt) {
                            return is_array($opt) || trim($opt) !== '';
                        }));
                    }
                }
            }
        }

        return $questions;
    }

    public static function save_questions($questions)
    {
        update_option('invette_survey_questions', json_encode($questions));
    }

    public static function save_response($response)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'invette_survey_responses';

        $wpdb->insert($table, [
            'survey_data' => json_encode($response['answers']),
            'respondent_name' => $response['name'] ?? '',
            'respondent_email' => $response['email'] ?? '',
            'order_id' => $response['order_id'] ?? null,
        ]);
    }

    public static function get_responses()
    {
        global $wpdb;
        $table = $wpdb->prefix . 'invette_survey_responses';
        return $wpdb->get_results("SELECT * FROM $table ORDER BY created_at DESC", ARRAY_A);
    }
}
