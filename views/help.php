<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$blocks['public_content'] ??= function($c) use (&$blocks) {
    echo '<header class="public-header"><a class="brand dark-text" href="/help"><img src="/static/mark.svg" width="34" height="34" alt=""><strong>Pathkeeper <span class="subtle">HELP & GUIDES</span></strong></a><a class="button" href="/">Back to workspace ';
    echo escaped($c['icon']('arrow'));
    echo '</a></header><main class="public-content"><div class="help-layout"><aside class="help-sidebar" aria-label="Help navigation"><a href="/help" class="';
    echo escaped((truth((op('Eq', ($c['path'] ?? null), '/help'))) ? 'active' : null));
    echo '">';
    echo escaped($c['icon']('help'));
    echo 'Help overview</a>';
    $old1 = $c; $items1 = seq(viewFilter('groupby', ($c['guides'] ?? null), 'category'));
    foreach (array_values($items1) as $i1 => [$c['category'], $c['items']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<h3>';
        echo escaped(($c['category'] ?? null));
        echo '</h3>';
        $old2 = $c; $items2 = seq(($c['items'] ?? null));
        foreach (array_values($items2) as $i2 => $c['item']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<a href="/help/';
            echo escaped(viewAttr(($c['item'] ?? null), 'slug'));
            echo '" class="';
            echo escaped((truth(((truth($_v = ($c['guide'] ?? null))) ? (op('Eq', viewAttr(($c['guide'] ?? null), 'slug'), viewAttr(($c['item'] ?? null), 'slug'))) : $_v)) ? 'active' : null));
            echo '">';
            echo escaped(viewAttr(($c['item'] ?? null), 'title'));
            echo '</a>';
        }
        $c = $old2;
    }
    $c = $old1;
    echo '</aside><div><form class="help-search" action="/help"><input id="help-search" type="search" name="q" value="';
    echo escaped(($c['query'] ?? null));
    echo '" placeholder="Search help, setup, permissions…" aria-label="Search help"><button class="button primary">';
    echo escaped($c['icon']('search'));
    echo 'Search</button></form><div class="help-toolbar"><a class="text-button" href="/help/manual.md">';
    echo escaped($c['icon']('book'));
    echo 'Download manual</a><a class="text-button" href="/help/print">Print full manual</a>';
    if (truth(((truth($_v = ($c['guide'] ?? null))) ? $_v : (($c['manual'] ?? null) !== null)))) {
        echo '<button class="text-button" type="button" data-print>';
        echo escaped($c['icon']('copy'));
        echo 'Print ';
        echo escaped((truth(($c['guide'] ?? null)) ? 'article' : 'manual'));
        echo '</button>';
    }
    echo '</div>';
    if (truth(($c['guide'] ?? null))) {
        echo '<article class="card help-article"><span class="overline">';
        echo escaped(viewAttr(($c['guide'] ?? null), 'category'));
        echo '</span><h1>';
        echo escaped(viewAttr(($c['guide'] ?? null), 'title'));
        echo '</h1><p class="intro">';
        echo escaped(viewAttr(($c['guide'] ?? null), 'summary'));
        echo '</p><nav class="help-toc" aria-label="On this page">';
        $old2 = $c; $items2 = seq(($c['toc'] ?? null));
        foreach (array_values($items2) as $i2 => [$c['anchor'], $c['title']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<a href="#';
            echo escaped(($c['anchor'] ?? null));
            echo '">';
            echo escaped(($c['title'] ?? null));
            echo '</a>';
        }
        $c = $old2;
        echo '</nav><div class="help-body">';
        echo escaped(viewFilter('safe', ($c['body'] ?? null)));
        echo '</div><div class="help-meta section-space">Pathkeeper 0.2 · PHP / MySQL</div></article>';
    } elseif (truth((($c['manual'] ?? null) !== null))) {
        $old2 = $c; $items2 = seq(($c['manual'] ?? null));
        foreach (array_values($items2) as $i2 => [$c['article'], $c['body_html']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<article class="card help-article manual-section"><span class="overline">';
            echo escaped(viewAttr(($c['article'] ?? null), 'category'));
            echo '</span><h1>';
            echo escaped(viewAttr(($c['article'] ?? null), 'title'));
            echo '</h1><div class="help-body">';
            echo escaped(viewFilter('safe', ($c['body_html'] ?? null)));
            echo '</div></article>';
        }
        $c = $old2;
    } else {
        echo '<div class="help-intro"><span class="overline">MAKE YOURSELF AT HOME</span><h1>';
        echo escaped((truth(($c['query'] ?? null)) ? 'Search results' : 'A guide for every role.'));
        echo '</h1><p>';
        if (truth(($c['query'] ?? null))) {
            echo escaped(viewFilter('length', ($c['results'] ?? null)));
            echo ' matching guide(s) for “';
            echo escaped(($c['query'] ?? null));
            echo '”.';
        } else {
            echo 'From installing your instance to inviting your first player, start here.';
        }
        echo '</p></div><div class="help-grid">';
        $old2 = $c; $items2 = seq(($c['results'] ?? null));
        foreach (array_values($items2) as $i2 => $c['article']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<a class="card help-card" href="/help/';
            echo escaped(viewAttr(($c['article'] ?? null), 'slug'));
            echo '">';
            echo escaped($c['icon']('book'));
            echo '<span class="overline section-space">';
            echo escaped(viewAttr(($c['article'] ?? null), 'category'));
            echo '</span><h2>';
            echo escaped(viewAttr(($c['article'] ?? null), 'title'));
            echo '</h2><p>';
            echo escaped(viewAttr(($c['article'] ?? null), 'summary'));
            echo '</p></a>';
        }
        $c = $old2;
        if (!$items2) {
            echo '<section class="card padded"><h2>No matching guides.</h2><p class="hint">Try “TOTP”, “password”, “invitation”, “Admin”, or “installation”.</p><a href="/help" class="text-button">Browse all guides</a></section>';
        }
        echo '</div>';
    }
    echo '</div></div></main>';
};
viewFile('base.html', $c, $blocks);
