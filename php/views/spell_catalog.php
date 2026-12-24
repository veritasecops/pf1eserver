<?php
$blocks['extra_head'] ??= function($c) use (&$blocks) {
    echo '<link rel="stylesheet" href="/static/catalog.css?v=contextual-equipment-actions">';
};
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '
<header class="page-header">
  <div><h1>Rules catalog</h1><p>Browse spell schools and class levels. Select a spell to open its description on Archives of Nethys.</p></div>
</header>
';
    viewFile('admin_tabs.html', $c);
    echo '
';
    viewFile('rule_catalog_tabs.html', $c);
    echo '
<section class="card" aria-label="Spells">
  <form method="get" class="filter-bar catalog-toolbar">
    <input type="hidden" name="kind" value="spells">
    <label class="search-input"><input type="search" name="q" value="';
    echo escaped(($c['search'] ?? null));
    echo '" aria-label="Search spells" placeholder="Search spells"></label>
    <select name="school" aria-label="Spell school">
      <option value="">All schools</option>
      ';
    $old1 = $c; $items1 = seq(($c['schools'] ?? null));
    foreach (array_values($items1) as $i1 => $c['label']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<option';
        if (truth((op('Eq', ($c['label'] ?? null), ($c['school'] ?? null))))) {
            echo ' selected';
        }
        echo '>';
        echo escaped(($c['label'] ?? null));
        echo '</option>';
    }
    $c = $old1;
    echo '
    </select>
    <select name="class" aria-label="Spell class">
      <option value="">All classes</option>
      ';
    $old1 = $c; $items1 = seq(($c['classes'] ?? null));
    foreach (array_values($items1) as $i1 => $c['label']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<option';
        if (truth((op('Eq', ($c['label'] ?? null), ($c['spell_class'] ?? null))))) {
            echo ' selected';
        }
        echo '>';
        echo escaped(($c['label'] ?? null));
        echo '</option>';
    }
    $c = $old1;
    echo '
    </select>
    <select name="level" aria-label="Spell level">
      <option value="">All levels</option>
      ';
    $old1 = $c; $items1 = seq(pk_range(10));
    foreach (array_values($items1) as $i1 => $c['number']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<option value="';
        echo escaped(($c['number'] ?? null));
        echo '"';
        if (truth((op('Eq', ($c['number'] ?? null), ($c['level'] ?? null))))) {
            echo ' selected';
        }
        echo '>Level ';
        echo escaped(($c['number'] ?? null));
        echo '</option>';
    }
    $c = $old1;
    echo '
    </select>
    <label class="checkbox"><input type="checkbox" name="mythic" value="1"';
    if (truth(($c['mythic'] ?? null))) {
        echo ' checked';
    }
    echo '> Has Mythic version</label>
    <button class="button" type="submit">Filter</button>
  </form>
  <div class="table-scroll">
    <table class="catalog-table">
      <thead><tr><th scope="col">Spell</th><th scope="col">School</th><th scope="col">Class levels</th><th scope="col">Source markers</th><th scope="col">Actions</th></tr></thead>
      <tbody>
        ';
    $old1 = $c; $items1 = seq(($c['items'] ?? null));
    foreach (array_values($items1) as $i1 => [$c['key'], $c['spell']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '
        <tr>
          <th scope="row"><a class="catalog-source-link" href="';
        echo escaped(viewAttr(($c['spell'] ?? null), 'url'));
        echo '" target="_blank" rel="noopener noreferrer">';
        echo escaped(viewAttr(($c['spell'] ?? null), 'name'));
        echo '</a>';
        echo escaped($c['source_note'](viewAttr(($c['spell'] ?? null), 'url')));
        echo '</th>
          <td>';
        echo escaped(viewFilter('join', viewAttr(($c['spell'] ?? null), 'schools'), ' · '));
        echo '</td>
          <td>';
        $old2 = $c; $items2 = seq(method(viewAttr(($c['spell'] ?? null), 'levels'), 'items'));
        foreach (array_values($items2) as $i2 => [$c['label'], $c['levels']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo escaped(($c['label'] ?? null));
            echo ' ';
            echo escaped(viewFilter('join', ($c['levels'] ?? null), '/'));
            if (truth(!truth(viewAttr(($c['loop'] ?? null), 'last')))) {
                echo ' · ';
            }
        }
        $c = $old2;
        if (!$items2) {
            echo '—';
        }
        echo '</td>
          <td>';
        $c['markers'] = pk_dict(labels: pk_list([]));
        echo '
            ';
        if (truth(viewAttr(($c['spell'] ?? null), 'mythic'))) {
            $c['markers']['labels'] = op('Add', viewAttr(($c['markers'] ?? null), 'labels'), pk_list(['Mythic version']));
        }
        echo '
            ';
        if (truth(viewAttr(($c['spell'] ?? null), 'pfs_marked'))) {
            $c['markers']['labels'] = op('Add', viewAttr(($c['markers'] ?? null), 'labels'), pk_list(['PFS Legal']));
        }
        echo '
            ';
        $old2 = $c; $items2 = seq(viewAttr(($c['spell'] ?? null), 'markers'));
        foreach ($items2 as $i2 => $c['marker']) { if (!truth((op('In', ($c['marker'] ?? null), ($c['marker_labels'] ?? null))))) unset($items2[$i2]); }
        foreach (array_values($items2) as $i2 => $c['marker']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            $c['markers']['labels'] = op('Add', viewAttr(($c['markers'] ?? null), 'labels'), pk_list([viewAttr(($c['marker_labels'] ?? null), ($c['marker'] ?? null))]));
        }
        $c = $old2;
        echo '
            ';
        echo escaped(((truth($_v = viewFilter('join', viewAttr(($c['markers'] ?? null), 'labels'), ' · '))) ? $_v : '—'));
        echo '
          </td>
          <td><a class="button small" href="/administration/catalog/spells/';
        echo escaped(($c['key'] ?? null));
        echo '" aria-label="Edit ';
        echo escaped(viewAttr(($c['spell'] ?? null), 'name'));
        echo '">Edit</a></td>
        </tr>
        ';
    }
    $c = $old1;
    if (!$items1) {
        echo '
        <tr><td colspan="5">No matching spells.</td></tr>
        ';
    }
    echo '
      </tbody>
    </table>
  </div>
  <div class="table-footer">
    ';
    echo escaped(($c['total'] ?? null));
    echo ' ';
    echo escaped((truth((op('Eq', ($c['total'] ?? null), 1))) ? 'spell' : 'spells'));
    echo '
    ';
    if (truth((op('Gt', ($c['pages'] ?? null), 1)))) {
        echo '
    <nav class="row" aria-label="Catalog pages">
      ';
        if (truth((op('Gt', ($c['page'] ?? null), 1)))) {
            echo '<a class="button small" href="?';
            echo escaped(($c['query'] ?? null));
            echo '&amp;page=';
            echo escaped(op('Sub', ($c['page'] ?? null), 1));
            echo '">Previous</a>';
        }
        echo '
      <span>Page ';
        echo escaped(($c['page'] ?? null));
        echo ' of ';
        echo escaped(($c['pages'] ?? null));
        echo '</span>
      ';
        if (truth((op('Lt', ($c['page'] ?? null), ($c['pages'] ?? null))))) {
            echo '<a class="button small" href="?';
            echo escaped(($c['query'] ?? null));
            echo '&amp;page=';
            echo escaped(op('Add', ($c['page'] ?? null), 1));
            echo '">Next</a>';
        }
        echo '
    </nav>
    ';
    }
    echo '
  </div>
</section>
';
};
viewFile('base.html', $c, $blocks);
