<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '<div class="page-heading"><div><span class="overline">AUTHENTICATOR CONNECTED</span><h1>Save your recovery codes.</h1><p>Each code replaces one authenticator code when you need it.</p></div></div><section class="card padded narrow"><div class="notice">';
    echo escaped($c['icon']('key'));
    echo 'These codes are shown only now. Save them before leaving this page.</div><div class="recovery-grid" id="recovery-codes">';
    $old1 = $c; $items1 = seq(($c['codes'] ?? null));
    foreach (array_values($items1) as $i1 => $c['code']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<code>';
        echo escaped(($c['code'] ?? null));
        echo '</code>';
    }
    $c = $old1;
    echo '</div><p class="hint">Each code works once. Only hashes are stored on the server. Anyone with your password and one of these codes can sign in as you.</p><div class="row wrap section-space"><button class="button" type="button" data-download-recovery>';
    echo escaped($c['icon']('copy'));
    echo 'Download codes</button><a class="button primary" href="';
    echo escaped(($c['next_path'] ?? null));
    echo '">Continue to workspace ';
    echo escaped($c['icon']('arrow'));
    echo '</a></div></section>';
};
viewFile('base.html', $c, $blocks);
