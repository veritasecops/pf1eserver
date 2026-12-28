<?php
$blocks['extra_head'] ??= function($c) use (&$blocks) {
    echo '<link rel="stylesheet" href="/static/rulebooks.css?v=upload-progress">';
};
$blocks['page_scripts'] ??= function($c) use (&$blocks) {
    if (truth(($c['can_upload'] ?? null))) {
        echo '<script type="module" src="/static/rulebook-upload.js?v=task-cleanup"></script>';
    }
    echo '<script src="/static/rulebook-index-status.js?v=1" defer></script>';
};
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '
<header class="page-header">
  <h1>Rulebook library</h1>
</header>
<form method="get" class="filter-bar standalone" aria-label="Filter rulebooks">
  <input type="search" name="q" maxlength="200" aria-label="Search rulebook text" placeholder="Search rulebook text">
  <select name="category" aria-label="Category">
    <option value="">All categories</option>
    ';
    $old1 = $c; $items1 = seq(method(($c['categories'] ?? null), 'items'));
    foreach (array_values($items1) as $i1 => [$c['key'], $c['label']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<option value="';
        echo escaped(($c['key'] ?? null));
        echo '"';
        if (truth((op('Eq', ($c['key'] ?? null), ($c['category'] ?? null))))) {
            echo ' selected';
        }
        echo '>';
        echo escaped(($c['label'] ?? null));
        echo '</option>';
    }
    $c = $old1;
    echo '
  </select>
  <button class="button" type="submit">Filter</button>
  ';
    if (truth(($c['can_upload'] ?? null))) {
        echo '
  <button class="button primary" type="button" data-open-dialog="rulebook-upload-dialog" aria-haspopup="dialog">Upload PDF</button>
  ';
    }
    echo '
</form>
';
    if (truth(($c['books'] ?? null))) {
        echo '
<ul class="rulebook-grid" aria-label="Rulebooks">
  ';
        $old2 = $c; $items2 = seq(($c['books'] ?? null));
        foreach (array_values($items2) as $i2 => $c['book']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '
  <li>
    <a class="rulebook-card" href="/rulebooks/';
            echo escaped(viewAttr(($c['book'] ?? null), 'id'));
            echo '/read">
      <span class="rulebook-cover"><img src="/rulebooks/';
            echo escaped(viewAttr(($c['book'] ?? null), 'id'));
            echo '/cover" alt="" loading="lazy" decoding="async"></span>
      <strong>';
            echo escaped(viewAttr(($c['book'] ?? null), 'title'));
            echo '</strong>
    </a>
    ';
            $c['index'] = method(($c['indexes'] ?? null), 'get', viewAttr(($c['book'] ?? null), 'id'));
            echo '
    <p class="rulebook-index-status secondary-text" data-rulebook-index="';
            echo escaped(viewAttr(($c['book'] ?? null), 'id'));
            echo '" data-index-active="';
            echo escaped((truth(((truth($_v = !truth(($c['index'] ?? null)))) ? $_v : (op('In', viewAttr(($c['index'] ?? null), 'status'), pk_list(['queued', 'indexing']))))) ? 'true' : 'false'));
            echo '" role="status"';
            if (truth(((truth($_v = ($c['index'] ?? null))) ? (op('Eq', viewAttr(($c['index'] ?? null), 'status'), 'ready')) : $_v))) {
                echo ' hidden';
            }
            echo '>';
            if (truth(((truth($_v = !truth(($c['index'] ?? null)))) ? $_v : (op('NotEq', viewAttr(($c['index'] ?? null), 'status'), 'ready'))))) {
                echo escaped($c['index_status_text'](($c['index'] ?? null)));
            }
            echo '</p>
  </li>
  ';
        }
        $c = $old2;
        echo '
</ul>
';
    } else {
        echo '
<section class="card rulebook-empty"><p>';
        echo escaped((truth(($c['category'] ?? null)) ? 'No rulebooks in this category have been shared with your role.' : 'No rulebooks have been shared with your role yet.'));
        echo '</p></section>
';
    }
    echo '
';
    if (truth(($c['can_upload'] ?? null))) {
        echo '
<dialog class="rulebook-upload-dialog" id="rulebook-upload-dialog" aria-labelledby="rulebook-upload-title">
  <h2 id="rulebook-upload-title">Upload rulebook</h2>
  ';
        $save = $c;
        $c['modal'] = true;
        viewFile('rulebook_upload_form.html', $c);
        $c = $save;
        echo '
</dialog>
';
    }
    echo '
';
};
viewFile('base.html', $c, $blocks);
