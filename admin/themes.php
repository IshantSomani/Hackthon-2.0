<?php
/** Judging: themes ranked, or the teams in one theme. */
require_once dirname(__DIR__) . '/backend/session.php';
require_once dirname(__DIR__) . '/includes/admin/results.php';

$isTheme = true;
$groups = group_rankings($rankings, 'theme', 'theme');
require dirname(__DIR__) . '/includes/admin/result-groups.php';
