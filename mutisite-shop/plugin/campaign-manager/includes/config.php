<?php
declare(strict_types=1);

namespace MutisiteShop\Campaigns;

defined('ABSPATH') || exit;

function submitted_rule(string $month, string $day, string $time, string $existing, string $default_time): string {
    $time = trim($time) !== '' ? trim($time) : $default_time;
    if (!ctype_digit($month) || !ctype_digit($day) || !checkdate((int) $month, (int) $day, 2000)
        || !preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $time)) {
        return '';
    }
    $minute = sprintf('%02d-%02d %s', (int) $month, (int) $day, $time);
    return $minute === substr($existing, 0, 11) ? $existing : $minute . ':00';
}

function submitted_fixed_timestamp(string $date, string $time, string $default_time, \DateTimeZone $zone): int {
    $date = trim($date);
    $time = trim($time) !== '' ? trim($time) : $default_time;
    if (!preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $date, $m)
        || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])
        || !preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $time)) {
        return 0;
    }
    $sec = $time === '23:59' ? ':59' : ':00';
    return (new \DateTimeImmutable($date . ' ' . $time . $sec, $zone))->getTimestamp();
}

function schedule_from_input(array $input, array $existing, bool $publishing, int $now): array {
    $text = static fn(string $key): string => is_string($input[$key] ?? null) ? $input[$key] : '';
    $zone = campaign_timezone($existing);
    $mode = $text('schedule_mode') === 'annual' ? 'annual' : 'fixed';
    $annual = $mode === 'annual';

    $start = 0;
    $end = 0;
    $start_rule = '';
    $end_rule = '';
    $committed = false;

    if ($annual) {
        $previous_start = $existing['start_rule'] ?? '';
        $previous_end = $existing['end_rule'] ?? '';
        $start_rule = submitted_rule($text('start_month'), $text('start_day'), $text('start_time'), $previous_start, '00:00');
        $end_rule = submitted_rule($text('end_month'), $text('end_day'), $text('end_time'), $previous_end, '23:59');
        $same_dates = $start_rule !== '' && $start_rule === $previous_start && $end_rule === $previous_end;
        $keep_window = $same_dates && !empty($existing['committed']) && !empty($existing['annual']);
        $window = $keep_window ? ['start' => $existing['start'], 'end' => $existing['end']] : next_start($start_rule, $end_rule, $zone, $now);
        if ($window) {
            $start = $window['start'];
            $end = $window['end'];
            $committed = $keep_window || $publishing;
        }
    } else {
        $start = submitted_fixed_timestamp($text('fixed_start_date'), $text('fixed_start_time'), '00:00', $zone);
        $end = submitted_fixed_timestamp($text('fixed_end_date'), $text('fixed_end_time'), '23:59', $zone);
        if ($start > 0 && $end > $start) {
            $start_rule = date_at($start, $zone)->format('m-d H:i:s');
            $end_rule = date_at($end, $zone)->format('m-d H:i:s');
            $committed = $publishing || !empty($existing['committed']);
        }
    }

    return [
        'start' => $start,
        'end' => $end,
        'start_rule' => $start_rule,
        'end_rule' => $end_rule,
        'committed' => $committed,
        'schedule_zone' => $zone->getName(),
        'schedule_mode' => $mode,
        'annual' => $annual,
    ];
}

function commit_schedule(array $campaign, int $now): array {
    if ($campaign['committed']) {
        return $campaign;
    }
    if ($campaign['annual']) {
        $zone = campaign_timezone($campaign);
        $window = next_start($campaign['start_rule'], $campaign['end_rule'], $zone, $now);
        return $window ? array_replace($campaign, $window, ['committed' => true, 'schedule_zone' => $zone->getName()]) : $campaign;
    }
    $campaign['committed'] = $campaign['start'] > 0 && $campaign['end'] > $campaign['start'];
    return $campaign;
}

function sanitize_cta_url(string $url): string {
    $url = trim($url);
    return preg_match('~^(?:https?://|/(?!/)|#)~i', $url) ? esc_url_raw($url, ['https', 'http']) : '';
}
