<?php
namespace Invette\Survey;

class Helpers {
    public static function sanitize_question_structure( $arr ) {
        $out = array();
        if ( ! is_array( $arr ) ) return $out;
        foreach ( $arr as $q ) {
            if ( empty( $q['id'] ) ) continue;
            $id = sanitize_key( $q['id'] );
            $type = in_array( $q['type'] ?? '', array( 'radio', 'checkbox' ) ) ? $q['type'] : 'radio';
            $label = sanitize_text_field( $q['label'] ?? '' );
            $options = array();
            if ( ! empty( $q['options'] ) && is_array( $q['options'] ) ) {
                foreach ( $q['options'] as $k => $v ) {
                    $options[ sanitize_key( $k ) ] = sanitize_text_field( $v );
                }
            }
            $allow_text = ! empty( $q['allow_text'] ) ? true : false;
            $out[] = array( 'id' => $id, 'type' => $type, 'label' => $label, 'options' => $options, 'allow_text' => $allow_text );
        }
        return $out;
    }
}
