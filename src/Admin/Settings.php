<?php
namespace Invette\Survey\Admin;

use Invette\Survey\Model\SurveyModel;

class Settings {
    private $model;

    public function __construct() {
        $this->model = new SurveyModel();
    }

    public function init() {
        add_action( 'admin_init', [ $this, 'maybe_save' ] );
    }

    public function maybe_save() {
        if ( ! current_user_can( 'manage_options' ) ) return;
        if ( isset( $_POST['invette_settings_nonce'] ) && wp_verify_nonce( $_POST['invette_settings_nonce'], 'invette_save_settings' ) ) {
            $settings = array(
                'auto_show_after_purchase' => isset( $_POST['auto_show_after_purchase'] ) ? 'yes' : 'no'
            );
            $this->model->save_settings( $settings );
            add_action( 'admin_notices', function() {
                echo '<div class="updated"><p>Ustawienia zapisane.</p></div>';
            } );
        }
    }
}
