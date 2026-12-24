<?php
$blocks['extra_head'] ??= function($c) use (&$blocks) {
    echo '<link rel="stylesheet" href="/static/catalog.css?v=contextual-equipment-actions">';
};
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '
<header class="page-header">
  <div><h1>Edit ';
    echo escaped(((truth($_v = viewAttr(($c['spell'] ?? null), 'name'))) ? $_v : 'spell'));
    echo '</h1><p>Catalog version ';
    echo escaped(($c['version'] ?? null));
    echo '</p></div>
  <a class="button" href="/administration/catalog?kind=spells">Back to Spells</a>
</header>
';
    viewFile('admin_tabs.html', $c);
    echo '
';
    viewFile('rule_catalog_tabs.html', $c);
    echo '
';
    if (truth(($c['errors'] ?? null))) {
        echo '<div class="alert error" role="alert">';
        $old2 = $c; $items2 = seq(($c['errors'] ?? null));
        foreach (array_values($items2) as $i2 => $c['error']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<p>';
            echo escaped(($c['error'] ?? null));
            echo '</p>';
        }
        $c = $old2;
        echo '</div>';
    }
    echo '
<form method="post" action="/administration/catalog/spells" class="card form-card catalog-editor">
  ';
    echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
    echo '
  <input type="hidden" name="key" value="';
    echo escaped(($c['key'] ?? null));
    echo '">
  <input type="hidden" name="version" value="';
    echo escaped(($c['version'] ?? null));
    echo '">
  <div class="form-grid">
    <label class="field"><span>Spell name</span><input name="name" value="';
    echo escaped(viewAttr(($c['spell'] ?? null), 'name'));
    echo '" required maxlength="150"></label>
    <label class="field"><span>Reference URL</span><input type="url" name="url" value="';
    echo escaped(viewAttr(($c['spell'] ?? null), 'url'));
    echo '" required maxlength="1000"></label>
    <label class="field"><span>Publication source</span><input name="source" value="';
    echo escaped(method(($c['spell'] ?? null), 'get', 'source', ''));
    echo '" maxlength="2000"><span class="secondary-text">Book title and page, as listed under Source on AoN.</span></label>
  </div>
  <fieldset>
    <legend>Schools</legend>
    <div class="form-grid">
      ';
    $old1 = $c; $items1 = seq(($c['schools'] ?? null));
    foreach (array_values($items1) as $i1 => $c['school']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<label class="checkbox"><input type="checkbox" name="schools" value="';
        echo escaped(($c['school'] ?? null));
        echo '"';
        if (truth((op('In', ($c['school'] ?? null), viewAttr(($c['spell'] ?? null), 'schools'))))) {
            echo ' checked';
        }
        echo '> ';
        echo escaped(($c['school'] ?? null));
        echo '</label>';
    }
    $c = $old1;
    echo '
    </div>
  </fieldset>
  <fieldset>
    <legend>Class levels</legend>
    <p class="hint">Leave a class blank if the spell does not appear on its list. Separate multiple levels with commas.</p>
    <div class="form-grid">
      ';
    $old1 = $c; $items1 = seq(($c['classes'] ?? null));
    foreach (array_values($items1) as $i1 => $c['name']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<label class="field"><span>';
        echo escaped(($c['name'] ?? null));
        echo '</span><input name="level.';
        echo escaped(($c['name'] ?? null));
        echo '" value="';
        echo escaped(method(viewAttr(($c['spell'] ?? null), 'class_levels'), 'get', ($c['name'] ?? null), ''));
        echo '" maxlength="40" placeholder="e.g. 2, 3"></label>';
    }
    $c = $old1;
    echo '
    </div>
  </fieldset>
  <fieldset>
    <legend>Source markers</legend>
    <div class="form-grid">
      <label class="checkbox"><input type="checkbox" name="mythic"';
    if (truth(viewAttr(($c['spell'] ?? null), 'mythic'))) {
        echo ' checked';
    }
    echo '> Has Mythic version</label>
      <label class="checkbox"><input type="checkbox" name="pfs_marked"';
    if (truth(viewAttr(($c['spell'] ?? null), 'pfs_marked'))) {
        echo ' checked';
    }
    echo '> PFS Legal marker</label>
      ';
    $old1 = $c; $items1 = seq(method(($c['marker_labels'] ?? null), 'items'));
    foreach (array_values($items1) as $i1 => [$c['code'], $c['label']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<label class="checkbox"><input type="checkbox" name="markers" value="';
        echo escaped(($c['code'] ?? null));
        echo '"';
        if (truth((op('In', ($c['code'] ?? null), viewAttr(($c['spell'] ?? null), 'markers'))))) {
            echo ' checked';
        }
        echo '> ';
        echo escaped(($c['label'] ?? null));
        echo '</label>';
    }
    $c = $old1;
    echo '
    </div>
  </fieldset>
  <div class="row"><button class="button primary" type="submit">Save spell</button><a class="button" href="/administration/catalog?kind=spells">Cancel</a></div>
</form>
';
};
viewFile('base.html', $c, $blocks);
