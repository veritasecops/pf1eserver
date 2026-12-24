<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['csrf_input'] = $macros['csrf_input'];
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '<div class="page-heading"><div><span class="overline">YOU’RE INVITED</span><h1>Your next adventure is calling.</h1><p>This invitation was created for ';
    echo escaped(viewAttr(($c['invitation'] ?? null), 'email'));
    echo '.</p></div></div><section class="card padded narrow"><span class="large-icon">';
    echo escaped($c['icon']('flag'));
    echo '</span><h2>';
    echo escaped(viewAttr(($c['campaign'] ?? null), 'name'));
    echo '</h2><p class="prose section-space">';
    echo escaped(((truth($_v = viewAttr(($c['campaign'] ?? null), 'description'))) ? $_v : 'Join this campaign and bring your character to the table.'));
    echo '</p><div class="notice">Joining does not move your existing characters automatically. Assign only the characters you want this Game Master to manage.</div><form method="post" action="/join/';
    echo escaped(($c['token'] ?? null));
    echo '" class="form-actions">';
    echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
    echo '<a class="button" href="/">Not now</a><button class="button primary">';
    echo escaped($c['icon']('check'));
    echo 'Accept invitation</button></form></section>';
};
viewFile('base.html', $c, $blocks);
