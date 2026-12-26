<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$blocks['public_main'] ??= function($c) use (&$blocks) {
    echo '<section class="card error-page"><span class="large-icon">';
    echo escaped($c['icon']('shield'));
    echo '</span><span class="overline">REQUEST ';
    echo escaped(($c['status'] ?? null));
    echo '</span><h1>That request could not be completed.</h1><p class="intro">';
    echo escaped(($c['detail'] ?? null));
    echo '</p><div class="row center"><a class="button primary" href="/">Back to workspace ';
    echo escaped($c['icon']('arrow'));
    echo '</a><a class="button" href="/help/troubleshooting">Help</a></div></section>';
};
viewFile('base.html', $c, $blocks);
