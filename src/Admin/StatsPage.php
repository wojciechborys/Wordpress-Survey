<?php

namespace Invette\Survey\Admin;

use Invette\Survey\Model\Survey;

class StatsPage
{
    public function init()
    {
        add_action('admin_menu', function () {
            add_submenu_page(
                'invette-survey',
                'Statystyki',
                'Statystyki',
                'manage_options',
                'invette-survey-stats',
                [$this, 'render']
            );
        });
    }

    public function render()
    {
        $date_from = isset($_GET['date_from']) ? sanitize_text_field($_GET['date_from']) : '';
        $date_to   = isset($_GET['date_to']) ? sanitize_text_field($_GET['date_to']) : '';

        $responses = Survey::get_responses();

        // Filtrowanie po dacie
        if ($date_from || $date_to) {
            $responses = array_filter($responses, function ($resp) use ($date_from, $date_to) {
                $ts = strtotime($resp['created_at']);
                if ($date_from && $ts < strtotime($date_from . ' 00:00:00')) return false;
                if ($date_to && $ts > strtotime($date_to . ' 23:59:59')) return false;
                return true;
            });
        }

        // Agregacja statystyk
        $stats = [];
        $freeText = [];

        $processQuestion = function ($question) use (&$stats, &$freeText, &$processQuestion) {
            if (!is_array($question)) return;

            // Jeśli zagnieżdżona tablica → rekurencja
            if (isset($question[0]) && is_array($question[0])) {
                foreach ($question as $inner) {
                    $processQuestion($inner);
                }
                return;
            }

            $qText   = $question[0] ?? '';
            $answers = $question[1] ?? [];

            if (!is_array($answers)) {
                $answers = [$answers];
            }

            foreach ($answers as $ans) {
                if (empty($ans)) continue;
                $stats[$qText][$ans] = ($stats[$qText][$ans] ?? 0) + 1;
            }

            if (isset($question['free_text']) && is_array($question['free_text'])) {
                foreach ($question['free_text'] as $txt) {
                    if (!empty($txt)) {
                        $freeText[$qText][] = $txt;
                    }
                }
            }
        };

        foreach ($responses as $resp) {
            $decoded = json_decode($resp['survey_data'], true);
            if (!is_array($decoded)) continue;

            foreach ($decoded as $question) {
                $processQuestion($question);
            }
        }

        // Paginacja
        $per_page = 20;
        $page     = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $total    = count($responses);
        $pages    = ceil($total / $per_page);
        $offset   = ($page - 1) * $per_page;
        $responses_paged = array_slice($responses, $offset, $per_page);
        ?>
        <div class="wrap">
            <h1>Invette Survey – Statystyki</h1>

            <!-- Filtr dat -->
            <form method="get">
                <input type="hidden" name="page" value="invette-survey-stats">
                <label for="date_from">Od: </label>
                <input type="date" id="date_from" name="date_from" value="<?php echo esc_attr($date_from); ?>">
                <label for="date_to">Do: </label>
                <input type="date" id="date_to" name="date_to" value="<?php echo esc_attr($date_to); ?>">
                <button type="submit" class="button">Filtruj</button>
            </form>

            <hr>

            <!-- Statystyki grupowane -->
            <h2>Wyniki ankiety</h2>
            <?php foreach ($stats as $question => $answers): ?>
                <div class="postbox" style="margin-bottom:20px; padding:15px;">
                    <h3>
                        <?php echo esc_html($question); ?>
                        <span style="color:#555; font-weight:normal;">
                            (<?php echo array_sum($answers); ?> odpowiedzi)
                        </span>
                    </h3>
                    <ul>
                        <?php foreach ($answers as $ans => $count): ?>
                            <li><?php echo esc_html($ans); ?> — <?php echo intval($count); ?> głosy</li>
                        <?php endforeach; ?>
                    </ul>

                    <?php if (!empty($freeText[$question])): ?>
                        <div style="margin-top:10px;">
                            <strong>Odpowiedzi tekstowe:</strong>
                            <ul style="list-style: disc; margin-left:20px;">
                                <?php foreach ($freeText[$question] as $txt): ?>
                                    <li><?php echo esc_html($txt); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <!-- Lista wszystkich odpowiedzi -->
            <h2>Lista odpowiedzi</h2>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Imię</th>
                        <th>Email</th>
                        <th>Zamówienie</th>
                        <th>Data</th>
                        <th>Odpowiedzi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($responses_paged as $resp): ?>
                        <tr>
                            <td><?php echo intval($resp['id']); ?></td>
                            <td><?php echo esc_html($resp['respondent_name']); ?></td>
                            <td><?php echo esc_html($resp['respondent_email']); ?></td>
                            <td><?php echo esc_html($resp['order_id']); ?></td>
                            <td><?php echo esc_html($resp['created_at']); ?></td>
                            <td><?php echo \Invette\Survey\SurveyFormatter::renderResponse($resp['survey_data']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Paginacja -->
            <div class="tablenav">
                <div class="tablenav-pages">
                    <?php if ($pages > 1): ?>
                        <?php for ($i = 1; $i <= $pages; $i++): ?>
                            <?php if ($i === $page): ?>
                                <span class="tablenav-page-num current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a class="tablenav-page-num" href="<?php echo esc_url(add_query_arg(['paged' => $i])); ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }

}
