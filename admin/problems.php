<?php
/** Judging: the top team for each problem, or the teams in one problem. */
require_once dirname(__DIR__) . '/backend/session.php';
require_once dirname(__DIR__) . '/includes/admin/results.php';

$isTheme = false;
$groups = group_rankings($rankings, 'ps_no', 'ps_name');
uasort($groups, static fn($a, $b) => strnatcasecmp($a['key'], $b['key']));
require dirname(__DIR__) . '/includes/admin/result-groups.php';
