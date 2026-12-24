<?php
$blocks['extra_head'] ??= function($c) use (&$blocks) {
    echo '<link rel="stylesheet" href="/static/catalog.css?v=contextual-equipment-actions">';
};
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '
<header class="page-header">
  <div><h1>Magic Items</h1><p>Browse the Pathfinder magic item index from <a href="https://www.aonprd.com/MagicItems.aspx" target="_blank" rel="noopener noreferrer">Archives of Nethys</a>';
    echo escaped($c['source_note']('https://www.aonprd.com/MagicItems.aspx'));
    echo '.</p></div>
</header>
';
    viewFile('admin_tabs.html', $c);
    echo '
<section class="card">
  <form method="get" class="filter-bar catalog-toolbar">
    <label class="search-input"><input name="q" value="';
    echo escaped(($c['search'] ?? null));
    echo '" aria-label="Search magic items" placeholder="Search magic items"></label>
    <select name="group" aria-label="Filter by magic item group">
      <option value="">All groups</option>
      ';
    $old1 = $c; $items1 = seq(($c['groups'] ?? null));
    foreach (array_values($items1) as $i1 => $c['label']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<option';
        if (truth((op('Eq', ($c['label'] ?? null), ($c['group'] ?? null))))) {
            echo ' selected';
        }
        echo '>';
        echo escaped(($c['label'] ?? null));
        echo '</option>';
    }
    $c = $old1;
    echo '
    </select>
    <select name="category" aria-label="Filter by magic item category">
      <option value="">All categories</option>
      ';
    $old1 = $c; $items1 = seq(($c['categories'] ?? null));
    foreach (array_values($items1) as $i1 => $c['label']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<option';
        if (truth((op('Eq', ($c['label'] ?? null), ($c['category'] ?? null))))) {
            echo ' selected';
        }
        echo '>';
        echo escaped(($c['label'] ?? null));
        echo '</option>';
    }
    $c = $old1;
    echo '
    </select>
    <button class="button primary" type="submit">Filter</button>
  </form>
  <div class="table-scroll">
    <table>
      <thead><tr><th scope="col">Name</th><th scope="col">Category</th><th scope="col">Published details</th></tr></thead>
      <tbody>
        ';
    $old1 = $c; $items1 = seq(($c['items'] ?? null));
    foreach (array_values($items1) as $i1 => $c['item']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '
        <tr>
          <th scope="row"><a class="catalog-source-link" href="';
        echo escaped(viewAttr(($c['item'] ?? null), 'url'));
        echo '" target="_blank" rel="noopener noreferrer">';
        echo escaped(viewAttr(($c['item'] ?? null), 'name'));
        echo '</a>';
        echo escaped($c['source_note'](viewAttr(($c['item'] ?? null), 'url')));
        echo '</th>
          <td>';
        echo escaped(viewAttr(($c['item'] ?? null), 'group'));
        if (truth(viewAttr(($c['item'] ?? null), 'categories'))) {
            echo '<span class="secondary-text">';
            echo escaped(viewFilter('join', viewAttr(($c['item'] ?? null), 'categories'), ' · '));
            echo '</span>';
        }
        echo '</td>
          <td>';
        $old2 = $c; $items2 = seq(method(viewAttr(($c['item'] ?? null), 'fields'), 'items'));
        foreach (array_values($items2) as $i2 => [$c['label'], $c['value']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<span class="secondary-text">';
            echo escaped(($c['label'] ?? null));
            echo ' ';
            echo escaped(($c['value'] ?? null));
            echo '</span>';
        }
        $c = $old2;
        if (!$items2) {
            echo '—';
        }
        echo '</td>
        </tr>
        ';
    }
    $c = $old1;
    if (!$items1) {
        echo '
        <tr><td colspan="3">No matching magic items.</td></tr>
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
    echo escaped((truth((op('Eq', ($c['total'] ?? null), 1))) ? 'entry' : 'entries'));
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
