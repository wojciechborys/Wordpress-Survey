<?php

namespace Invette\Survey\Frontend;

use Invette\Survey\Model\Survey;

class Shortcode
{
    public function init()
    {
        add_shortcode('invette_survey', [$this, 'render']);
        add_action('init', [$this, 'handle_submit']);
        add_action('wp_enqueue_scripts', [$this, 'load_assets']);
        add_action('woocommerce_thankyou', [$this, 'render_on_thankyou'], 1, 1);
    }

    public function load_assets()
    {
        wp_enqueue_style(
            'invette-survey-frontend-styles',
            INVETTE_SURVEY_URL . 'assets/css/frontend.css',
            [],
            '1.0.0'
        );
        wp_enqueue_script(
            'invette-survey-frontend',
            INVETTE_SURVEY_URL . 'assets/js/frontend.js',
            ['jquery'],
            '1.0.0',
            true
        );
    }

    public function render($atts = [], $content = null, $order_id = null)
    {
  
        if (isset($_GET['survey_submitted']) && $_GET['survey_submitted'] == 1) {
            return '<p class="invette-survey-thankyou">Dziękujemy za wypełnienie ankiety!</p>';
        }

        $groups = Survey::get_questions();

        if (empty($groups)) {
            return '<p>Brak dostępnych pytań w ankiecie.</p>';
        }

        ob_start(); ?>
        <form method="post" class="invette-survey-form">
            <?php wp_nonce_field('invette_survey_submit'); ?>
            <input type="hidden" name="invette_survey_submit" value="1">
            <?php if ($order_id): ?>
                <input type="hidden" name="order_id" value="<?php echo esc_attr($order_id); ?>">
            <?php endif; ?>

            <?php foreach ($groups as $gi => $group): ?>
                <div class="invette-survey-group">
                    <?php if (!empty($group['title'])): ?>
                        <h3 class="invette-survey-group__title"><?php echo esc_html($group['title']); ?></h3>
                    <?php endif; ?>

                    <?php if (!empty($group['note'])): ?>
                        <p class="invette-survey-group__note">
                            <?php echo esc_html($group['note']); ?>
                        </p>
                    <?php endif; ?>

                    <?php if (!empty($group['questions'])): ?>
                        <?php foreach ($group['questions'] as $qi => $q): ?>
                            <div class="invette-question">
                                <p><strong><?php echo esc_html($q['label']); ?></strong></p>

                                <?php if ($q['type'] === 'radio' && !empty($q['options'])): ?>
                                    <?php foreach ($q['options'] as $oi => $opt): ?>
                                        <?php
                                        $label = is_array($opt) ? ($opt['label'] ?? '') : $opt;
                                        $allow_text = is_array($opt) ? !empty($opt['allow_text']) : false;
                                        $input_id = "option-{$gi}-{$qi}-{$oi}";
                                        ?>
                                        <div class="invette-option">
                                            <label>
                                                <input type="<?php echo $q['type'] === 'checkbox' ? 'checkbox' : 'radio'; ?>"
                                                    name="answers[<?php echo $gi; ?>][<?php echo $qi; ?>][]"
                                                    value="<?php echo esc_attr($label); ?>"
                                                    data-has-text="<?php echo $allow_text ? '1' : '0'; ?>"
                                                    data-target="free-text-<?php echo $input_id; ?>"
                                                    class="invette-option-input">
                                                <span><?php echo esc_html($label); ?></span>
                                            </label>
                                            <?php if ($allow_text): ?>
                                                <input type="text"
                                                    id="free-text-<?php echo $input_id; ?>"
                                                    name="answers[<?php echo $gi; ?>][<?php echo $qi; ?>][free_text][<?php echo $oi; ?>]"
                                                    class="free-text-input"
                                                    placeholder="Wpisz własną odpowiedź"
                                                    style="display:none;">
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>

                                <?php elseif ($q['type'] === 'checkbox' && !empty($q['options'])): ?>
                                    <?php foreach ($q['options'] as $oi => $opt): ?>
                                        <?php
                                        $label = is_array($opt) ? ($opt['label'] ?? '') : $opt;
                                        $allow_text = is_array($opt) ? !empty($opt['allow_text']) : false;
                                        $input_id = "option-{$gi}-{$qi}-{$oi}";
                                        ?>
                                        <div class="invette-option">
                                            <label>
                                                <input type="<?php echo $q['type'] === 'checkbox' ? 'checkbox' : 'radio'; ?>"
                                                    name="answers[<?php echo $gi; ?>][<?php echo $qi; ?>][]"
                                                    value="<?php echo esc_attr($label); ?>"
                                                    data-has-text="<?php echo $allow_text ? '1' : '0'; ?>"
                                                    data-target="free-text-<?php echo $input_id; ?>"
                                                    class="invette-option-input">
                                                <span><?php echo esc_html($label); ?></span>
                                            </label>
                                            <?php if ($allow_text): ?>
                                                <input type="text"
                                                    id="free-text-<?php echo $input_id; ?>"
                                                    name="answers[<?php echo $gi; ?>][<?php echo $qi; ?>][free_text][<?php echo $oi; ?>]"
                                                    class="free-text-input"
                                                    placeholder="Wpisz własną odpowiedź"
                                                    style="display:none;">
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <input type="text" name="answers[<?php echo $gi; ?>][<?php echo $qi; ?>]" class="regular-text"><br>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <p><input type="submit" class="button button-primary" value="Wyślij"></p>
        </form>
        <?php
        return ob_get_clean();
    }

    public function render_on_thankyou($order_id)
    {
        echo $this->render([], null, $order_id);
    }

    public function handle_submit()
    {
        if (!isset($_POST['invette_survey_submit'])) {
            return;
        }

        if (!isset($_POST['_wpnonce']) || !wp_verify_nonce($_POST['_wpnonce'], 'invette_survey_submit')) {
            return;
        }

        $raw_answers = isset($_POST['answers']) ? wp_unslash($_POST['answers']) : [];

        $groups = Survey::get_questions();

        $extractAnswers = function ($submitted) {
            $answers = [];
            $free_text = [];

            if ($submitted === null || $submitted === '') {
                return ['answers' => [], 'free_text' => []];
            }

            if (!is_array($submitted)) {
                $v = trim((string)$submitted);
                if ($v !== '') {
                    $answers[] = sanitize_text_field($v);
                }
                return ['answers' => $answers, 'free_text' => []];
            }

            foreach ($submitted as $k => $v) {
                if ($k === 'free_text') {
                    if (is_array($v)) {
                        foreach ($v as $fk => $fv) {
                            $fv = trim((string)$fv);
                            if ($fv !== '') {
                                $free_text[$fk] = sanitize_text_field($fv);
                            }
                        }
                    } else {
                        $fv = trim((string)$v);
                        if ($fv !== '') {
                            $free_text[] = sanitize_text_field($fv);
                        }
                    }
                    continue;
                }

                if (is_int($k) || ctype_digit((string)$k)) {
                    if (is_array($v)) {
                        foreach ($v as $vv) {
                            $vv = trim((string)$vv);
                            if ($vv !== '') $answers[] = sanitize_text_field($vv);
                        }
                    } else {
                        $vv = trim((string)$v);
                        if ($vv !== '') $answers[] = sanitize_text_field($vv);
                    }
                    continue;
                }

                if (is_scalar($v)) {
                    $vv = trim((string)$v);
                    if ($vv !== '') $answers[] = sanitize_text_field($vv);
                } elseif (is_array($v)) {
                    foreach ($v as $vv) {
                        if (is_scalar($vv)) {
                            $vv = trim((string)$vv);
                            if ($vv !== '') $answers[] = sanitize_text_field($vv);
                        }
                    }
                }
            }

            $answers = array_values(array_unique(array_map('strval', $answers)));

            return ['answers' => $answers, 'free_text' => $free_text];
        };

        $payload = [];

        if (!empty($groups) && is_array($groups)) {
            foreach ($groups as $gi => $group) {
                if (empty($group['questions']) || !is_array($group['questions'])) {
                    continue;
                }

                foreach ($group['questions'] as $qi => $q) {
                    $label = $q['label'] ?? '';

                    $submitted = $raw_answers[$gi][$qi] ?? null;

                    $ex = $extractAnswers($submitted);

  
                    $entry = [];
                    $entry[0] = (string) $label;              // pytanie
                    $entry[1] = array_values($ex['answers']); // odpowiedzi (list)
                    if (!empty($ex['free_text'])) {
                        $entry['free_text'] = $ex['free_text'];
                    }

                    $payload[] = $entry;
                }
            }
        }

        // Dane respondenta
        $response = [
            'answers'  => $payload,
            'name'     => sanitize_text_field(wp_get_current_user()->display_name ?? ''),
            'email'    => sanitize_email(wp_get_current_user()->user_email ?? ''),
            'order_id' => isset($_POST['order_id']) ? sanitize_text_field(wp_unslash($_POST['order_id'])) : (isset($_GET['order_id']) ? sanitize_text_field(wp_unslash($_GET['order_id'])) : null),
        ];

        // Zapis
        Survey::save_response($response);

        wp_redirect(add_query_arg('survey_submitted', 1, wp_get_referer()));
        exit;
    }

}
