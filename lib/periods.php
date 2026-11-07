<?php
/**
 * Диапазоны периода (текущий + предыдущий) для аналитики и статистики.
 * Вынесено отдельно, чтобы использовать и в analytics.php, и в traffic.php.
 */
if (!function_exists('period_ranges')) {
    function period_ranges($period, $from, $to) {
        $today = date('Y-m-d');
        if ($period === 'custom' && $from && $to) {
            $d1 = $from; $d2 = $to;
            $len = (int)floor((strtotime($d2) - strtotime($d1)) / 86400) + 1;
            $p2 = date('Y-m-d', strtotime($d1 . ' -1 day'));
            $p1 = date('Y-m-d', strtotime($p2 . ' -' . ($len - 1) . ' day'));
        } elseif ($period === 'today') {
            $d1 = $d2 = $today;
            $p1 = $p2 = date('Y-m-d', strtotime('-1 day'));
        } elseif ($period === 'yesterday') {
            $d1 = $d2 = date('Y-m-d', strtotime('-1 day'));
            $p1 = $p2 = date('Y-m-d', strtotime('-2 day'));
        } elseif ($period === 'ytd') {
            $d1 = date('Y') . '-01-01'; $d2 = $today;
            $p1 = (date('Y') - 1) . '-01-01';
            $p2 = date('Y-m-d', strtotime('-1 year', strtotime($today)));
        } else {
            $days = in_array($period, array('7','30','90','365'), true) ? (int)$period : 30;
            $d2 = $today; $d1 = date('Y-m-d', strtotime('-' . ($days - 1) . ' day'));
            $p2 = date('Y-m-d', strtotime($d1 . ' -1 day'));
            $p1 = date('Y-m-d', strtotime('-' . ($days - 1) . ' day', strtotime($p2)));
        }
        return array('d1'=>$d1,'d2'=>$d2,'p1'=>$p1,'p2'=>$p2);
    }
}
