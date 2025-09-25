<?php

namespace Invette\Survey\Admin;

use Invette\Survey\Model\Survey;

class AdminPage
{
    public function init()
    {
        add_action('admin_menu', function () {
            add_menu_page(
                'Ankieta po zakupie',
                'Ankieta po zakupie',
                'manage_options',
                'invette-survey',
                [$this, 'render'],
                'dashicons-feedback',
                30
            );
        });

        add_action('admin_enqueue_scripts', function ($hook) {
            if ($hook === 'toplevel_page_invette-survey') {
                wp_enqueue_script('jquery-ui-sortable'); 
                wp_enqueue_script(
                    'invette-survey-admin',
                    INVETTE_SURVEY_URL . 'assets/js/admin.js',
                    ['jquery'],
                    '1.0.0',
                    true
                );
                wp_enqueue_style(
                    'invette-survey-admin-styles',
                    INVETTE_SURVEY_URL . 'assets/css/admin.css',
                    [],
                    '1.0.0'
                );
            }
        });
    }

    public function render()
    {
        if (isset($_POST['invette_survey_save'])) {
            $groups = $_POST['groups'] ?? [];
            Survey::save_questions($groups);
            echo '<div class="updated"><p>Zapisano ankietę.</p></div>';
        }

        $groups = Survey::get_questions();
        ?>
        <div class="wrap">
            <h1>Invette Survey – Edycja ankiety</h1>

            <form method="post" id="invette-survey-form">
                <div id="invette-survey-groups">
                    <?php foreach ($groups as $gi => $group): ?>
                        <div class="invette-group" data-gi="<?php echo intval($gi); ?>">
                            <h2>
                                <input type="text"
                                    class="regular-text group-title"
                                    value="<?php echo esc_attr($group['title'] ?? ''); ?>"
                                    placeholder="Tytuł grupy">
                                <button type="button" class="button remove-group">Usuń grupę</button>
                            </h2>

                            <p>
                                <input type="text"
                                    class="regular-text group-note"
                                    name="groups[<?php echo $gi; ?>][note]"
                                    value="<?php echo esc_attr($group['note'] ?? ''); ?>"
                                    placeholder="Krótka notatka dot. grupy">
                            </p>

                            <div class="invette-questions">
                                <?php foreach ($group['questions'] as $qi => $q): ?>
                                    <div class="invette-question" data-qi="<?php echo intval($qi); ?>">
                                        <input type="text"
                                            class="regular-text question-label"
                                            value="<?php echo esc_attr($q['label'] ?? ''); ?>"
                                            placeholder="Treść pytania">

                                        <select class="question-type"
                                                name="groups[<?php echo $gi; ?>][questions][<?php echo $qi; ?>][type]">
                                            <option value="radio" <?php selected($q['type'] ?? '', 'radio'); ?>>Radio</option>
                                            <option value="checkbox" <?php selected($q['type'] ?? '', 'checkbox'); ?>>Checkbox</option>
                                            <option value="text" <?php selected($q['type'] ?? '', 'text'); ?>>Text</option>
                                        </select>

                                        <div class="invette-options">
                                            <?php if (!empty($q['options']) && is_array($q['options'])): ?>
                                                <?php foreach ($q['options'] as $oi => $opt): ?>
                                                    <?php
                                                    $label = is_array($opt) ? ($opt['label'] ?? '') : $opt;
                                                    $allow_text = is_array($opt) ? !empty($opt['allow_text']) : false;
                                                    ?>
                                                    <div class="invette-option">
                                                        <span class="drag-handle">☰</span>
                                                        <input type="text"
                                                            name="groups[<?php echo $gi; ?>][questions][<?php echo $qi; ?>][options][<?php echo $oi; ?>][label]"
                                                            value="<?php echo esc_attr($label); ?>"
                                                            placeholder="Opcja">

                                                        <label style="margin-left:10px;">
                                                            <input type="checkbox"
                                                                name="groups[<?php echo $gi; ?>][questions][<?php echo $qi; ?>][options][<?php echo $oi; ?>][allow_text]"
                                                                value="1" <?php echo $allow_text ? 'checked' : ''; ?>
                                                                class="allow-text-checkbox">
                                                            Pozwól na własną odpowiedź
                                                        </label>

                                                        <button type="button" class="button remove-option">Usuń</button>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>

                                        </div>

                                        <p>
                                            <button type="button" class="button add-option">+ Dodaj opcję</button>
                                            <button type="button" class="button remove-question">Usuń pytanie</button>
                                        </p>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <p><button type="button" class="button add-question">+ Dodaj pytanie</button></p>
                        </div>
                    <?php endforeach; ?>
                </div>

                <p>
                    <button type="button" class="button button-secondary" id="add-group">+ Dodaj grupę</button>
                </p>

                <p>
                    <input type="submit" name="invette_survey_save" class="button button-primary" value="Zapisz ankietę">
                </p>
            </form>
        </div>

        <script type="text/html" id="tmpl-invette-group">
            <div class="invette-group">
                <h2>
                    <input type="text" class="regular-text group-title" placeholder="Tytuł grupy">
                    <button type="button" class="button remove-group">Usuń grupę</button>
                </h2>
                <div class="invette-questions"></div>
                <p><button type="button" class="button add-question">+ Dodaj pytanie</button></p>
            </div>
        </script>

        <script type="text/html" id="tmpl-invette-question">
            <div class="invette-question">
                <input type="text" class="regular-text question-label" placeholder="Treść pytania">
                <select class="question-type" name="groups[__gi__][questions][__qi__][type]">
                    <option value="radio">Radio</option>
                    <option value="checkbox">Checkbox</option>
                    <option value="text">Text</option>
                </select>

                <div class="invette-options">
                    <div class="invette-option">
                        <input type="text" class="option-input" placeholder="Nowa opcja">
                        <button type="button" class="button remove-option">Usuń</button>
                    </div>
                </div>

                <p>
                    <button type="button" class="button add-option">+ Dodaj opcję</button>
                    <button type="button" class="button remove-question">Usuń pytanie</button>
                </p>
            </div>
        </script>

        <?php
    }
}
