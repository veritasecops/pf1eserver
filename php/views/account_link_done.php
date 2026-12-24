<?php
$blocks['auth_heading'] ??= function($c) use (&$blocks) {
    echo escaped(($c['title'] ?? null));
    echo '.';
};
$blocks['auth_intro'] ??= function($c) use (&$blocks) {
    echo escaped(($c['message'] ?? null));
};
$blocks['auth_form'] ??= function($c) use (&$blocks) {
    echo '<a class="button primary full-button" href="';
    echo escaped(viewFilter('default', ($c['continue_path'] ?? null), '/'));
    echo '">Continue ';
    echo escaped($c['icon']('arrow'));
    echo '</a>';
};
$blocks['auth_after'] ??= function($c) use (&$blocks) {
    echo '<a class="text-button" href="/login">Sign in</a>';
};
viewFile('login.html', $c, $blocks);
