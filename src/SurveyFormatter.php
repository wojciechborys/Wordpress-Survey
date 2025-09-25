<?php

namespace Invette\Survey;

class SurveyFormatter
{
    /**
     * Renderuje JSON-owe dane odpowiedzi ankiety w czytelnej formie HTML.
     *
     * @param string $json
     * @return string
     */
    public static function renderResponse($jsonOrArray): string
    {
        if (is_string($jsonOrArray)) {
            $data = json_decode($jsonOrArray, true);
        } else {
            $data = $jsonOrArray;
        }

        if (!is_array($data)) {
            return '<pre>' . esc_html((string)$jsonOrArray) . '</pre>';
        }

        if (count($data) === 1 && is_array(reset($data))) {
            $first = reset($data);
            $allInnerAreArrays = true;
            foreach ($first as $it) {
                if (!is_array($it)) { $allInnerAreArrays = false; break; }
            }
            if ($allInnerAreArrays) {
                $data = $first;
            }
        }

        $normalized = [];
        $n = count($data);
        $i = 0;

        while ($i < $n) {
            $entry = $data[$i];

            if (!is_array($entry)) {
                $normalized[] = [
                    'question' => is_scalar($entry) ? (string)$entry : '',
                    'answers'  => [],
                    'free_text'=> []
                ];
                $i++;
                continue;
            }

            $hasQuestionKey = array_key_exists(0, $entry) || array_key_exists('0', $entry);
            $hasAnswersKey = array_key_exists(1, $entry) && is_array($entry[1]);

            $nextIsAnswers = false;
            if (($i + 1) < $n && is_array($data[$i + 1])) {
                $next = $data[$i + 1];
                $numericCount = 0;
                foreach ($next as $k => $v) {
                    if ($k === 'free_text') continue;
                    if (is_int($k) || ctype_digit((string)$k)) $numericCount++;
                }
                if ($numericCount > 0) $nextIsAnswers = true;
            }

            if ($hasQuestionKey && !$hasAnswersKey && $nextIsAnswers) {
                $questionText = $entry[0] ?? $entry['0'] ?? '';
                $answersArray = [];
                foreach ($data[$i + 1] as $k => $v) {
                    if ($k === 'free_text') continue;
                    if (is_int($k) || ctype_digit((string)$k)) $answersArray[] = $v;
                }
                $freeText = [];
                if (isset($entry['free_text']) && is_array($entry['free_text'])) {
                    $freeText = array_values($entry['free_text']);
                }
                if (isset($data[$i + 1]['free_text']) && is_array($data[$i + 1]['free_text'])) {
                    $freeText = array_merge($freeText, array_values($data[$i + 1]['free_text']));
                }
                $normalized[] = ['question' => $questionText, 'answers' => $answersArray, 'free_text' => $freeText];
                $i += 2;
                continue;
            }

            $questionText = $entry[0] ?? $entry['0'] ?? '';
            $answersArray = [];

            if (isset($entry[1]) && is_array($entry[1])) {
                $answersArray = $entry[1];
            } else {
                foreach ($entry as $k => $v) {
                    if ($k === 'free_text') continue;
                    if ($k === 0 || $k === '0') continue;
                    if (is_int($k) || ctype_digit((string)$k)) {
                        $answersArray[] = $v;
                    }
                }
            }

            $freeText = [];
            if (isset($entry['free_text']) && is_array($entry['free_text'])) {
                $freeText = array_values($entry['free_text']);
            }

            $normalized[] = ['question' => $questionText, 'answers' => $answersArray, 'free_text' => $freeText];
            $i++;
        }

        $flatten = function ($arr) use (&$flatten) {
            $out = [];
            if (!is_array($arr)) return [$arr];
            foreach ($arr as $v) {
                if (is_array($v)) $out = array_merge($out, $flatten($v));
                else $out[] = $v;
            }
            return $out;
        };

        // render do HTML
        $output = '<ul class="invette-survey-response">';
        foreach ($normalized as $q) {
            $qText = is_array($q['question']) ? '' : (string)$q['question'];

            $parts = [];
            $answersFlat = $flatten($q['answers']);
            foreach ($answersFlat as $a) {
                if ($a !== null && $a !== '') $parts[] = (string)$a;
            }
            if (!empty($q['free_text'])) {
                foreach ($q['free_text'] as $ft) {
                    if ($ft !== null && $ft !== '') $parts[] = (string)$ft;
                }
            }

            $output .= '<li>';
            $output .= '<strong>' . esc_html($qText) . ':</strong> ';
            $output .= esc_html(implode(', ', $parts));
            $output .= '</li>';
        }
        $output .= '</ul>';

        return $output;
    }

}
