<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['csrf_input'] = $macros['csrf_input'];
$blocks['extra_head'] ??= function($c) use (&$blocks) {
    echo '<link rel="stylesheet" href="/static/monsters.css?v=2">';
};
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '
';
    if (truth(($c['campaign'] ?? null))) {
        echo '
<a class="text-button back-link" href="';
        echo escaped(($c['index_back'] ?? null));
        echo '">';
        echo escaped($c['icon']('back'));
        echo 'Monster Index</a>
<div class="page-heading"><div><h1>Add monsters</h1><p>';
        echo escaped(viewAttr(($c['campaign'] ?? null), 'name'));
        echo '</p></div></div>
';
    } else {
        echo '
<div class="page-heading"><div><h1>Monsters</h1><p>Pathfinder First Edition stat blocks from the <a href="https://www.aonprd.com/Monsters.aspx" target="_blank" rel="noopener noreferrer">Archives of Nethys</a>.</p></div></div>
';
        viewFile('admin_tabs.html', $c);
        echo '
';
    }
    echo '
<section class="card" aria-label="Monsters">
  <nav class="monster-letters" aria-label="Monster index letters">
    ';
    $old1 = $c; $items1 = seq(($c['letter_links'] ?? null));
    foreach (array_values($items1) as $i1 => [$c['label'], $c['url']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '
    <a class="button small';
        if (truth((op('Eq', ($c['label'] ?? null), ($c['selected_letter'] ?? null))))) {
            echo ' primary';
        }
        echo '" href="';
        echo escaped(($c['url'] ?? null));
        echo '"';
        if (truth((op('Eq', ($c['label'] ?? null), ($c['selected_letter'] ?? null))))) {
            echo ' aria-current="page"';
        }
        echo '>';
        echo escaped(($c['label'] ?? null));
        echo '</a>
    ';
    }
    $c = $old1;
    echo '
  </nav>
  <form method="get" class="filter-bar catalog-toolbar">
    ';
    if (truth(($c['letter'] ?? null))) {
        echo '<input type="hidden" name="letter" value="';
        echo escaped(($c['letter'] ?? null));
        echo '">';
    }
    echo '
    <label class="search-input"><input type="search" name="q" value="';
    echo escaped(($c['search'] ?? null));
    echo '" aria-label="Search monsters" placeholder="Search monsters"></label>
    <button class="button" type="submit">Search</button>
  </form>
  <div class="table-scroll">
    <table class="catalog-table">
      <thead><tr><th scope="col">Monster</th><th scope="col">CR</th><th scope="col">Type</th><th scope="col">Environment</th>';
    if (truth(($c['campaign'] ?? null))) {
        echo '<th scope="col">Campaign</th>';
    }
    echo '</tr></thead>
      <tbody>
        ';
    $old1 = $c; $items1 = seq(($c['items'] ?? null));
    foreach (array_values($items1) as $i1 => [$c['key'], $c['monster']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '
        <tr>
          <th scope="row"><a class="monster-name" href="';
        echo escaped(($c['detail_base'] ?? null));
        echo '/';
        echo escaped(($c['key'] ?? null));
        echo '?';
        echo escaped(($c['back_query'] ?? null));
        if (truth(($c['campaign'] ?? null))) {
            echo '&amp;browse=1';
        }
        echo '">';
        echo escaped(viewAttr(($c['monster'] ?? null), 'name'));
        echo '</a></th>
          <td>';
        echo escaped(((truth($_v = viewAttr(($c['monster'] ?? null), 'cr'))) ? $_v : '—'));
        echo '</td><td>';
        echo escaped(((truth($_v = viewAttr(($c['monster'] ?? null), 'type'))) ? $_v : '—'));
        echo '</td><td>';
        echo escaped(((truth($_v = viewAttr(($c['monster'] ?? null), 'environment'))) ? $_v : '—'));
        echo '</td>
          ';
        if (truth(($c['campaign'] ?? null))) {
            echo '<td>
            <form class="monster-add-form" method="post" action="';
            echo escaped(($c['detail_base'] ?? null));
            echo '?';
            echo escaped(($c['back_query'] ?? null));
            echo '">
              ';
            echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
            echo '<input type="hidden" name="monster_key" value="';
            echo escaped(($c['key'] ?? null));
            echo '">
              <label>Qty <input type="number" name="quantity" min="1" max="';
            echo escaped(($c['max_quantity'] ?? null));
            echo '" step="1" value="1" required aria-label="Quantity of ';
            echo escaped(viewAttr(($c['monster'] ?? null), 'name'));
            echo '"></label>
              <button class="button small" aria-label="Add ';
            echo escaped(viewAttr(($c['monster'] ?? null), 'name'));
            echo '">Add</button>
              ';
            if (truth((op('In', ($c['key'] ?? null), ($c['roster_counts'] ?? null))))) {
                echo '<span class="badge green">';
                echo escaped(viewAttr(($c['roster_counts'] ?? null), ($c['key'] ?? null)));
                echo ' in roster</span>';
            }
            echo '
            </form>
          </td>';
        }
        echo '
        </tr>
        ';
    }
    $c = $old1;
    if (!$items1) {
        echo '<tr><td colspan="';
        echo escaped((truth(($c['campaign'] ?? null)) ? 5 : 4));
        echo '">No matching monsters.</td></tr>';
    }
    echo '
      </tbody>
    </table>
  </div>
  <div class="table-footer">
    ';
    echo escaped(($c['total'] ?? null));
    echo ' ';
    echo escaped((truth((op('Eq', ($c['total'] ?? null), 1))) ? 'monster' : 'monsters'));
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
