<?php
$blocks['extra_head'] ??= function($c) use (&$blocks) {
    echo '<link rel="stylesheet" href="/static/catalog.css?v=contextual-equipment-actions">';
};
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '
<header class="page-header"><div><h1>Class Abilities</h1><p>Browse abilities by class and level. Open an ability to read its rules on Archives of Nethys.</p></div></header>
';
    viewFile('admin_tabs.html', $c);
    echo '
';
    viewFile('rule_catalog_tabs.html', $c);
    echo '
<section class="card" aria-label="Class abilities">
  <form method="get" class="filter-bar catalog-toolbar">
    <input type="hidden" name="kind" value="class-abilities">
    <label class="search-input"><input type="search" name="q" value="';
    echo escaped(($c['search'] ?? null));
    echo '" aria-label="Search class abilities" placeholder="Search class abilities"></label>
    <select name="class" aria-label="Class"><option value="">All classes</option>';
    $old1 = $c; $items1 = seq(($c['classes'] ?? null));
    foreach (array_values($items1) as $i1 => [$c['key'], $c['profile']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<option value="';
        echo escaped(($c['key'] ?? null));
        echo '"';
        if (truth((op('Eq', ($c['key'] ?? null), ($c['selected_class'] ?? null))))) {
            echo ' selected';
        }
        echo '>';
        echo escaped(viewAttr(($c['profile'] ?? null), 'name'));
        echo '</option>';
    }
    $c = $old1;
    echo '</select>
    <select name="level" aria-label="Class level"><option value="">All levels</option>';
    $old1 = $c; $items1 = seq(pk_range(1, 21));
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
    echo '</select>
    <button class="button" type="submit">Search</button>
  </form>
  ';
    if (truth(($c['selected_profile'] ?? null))) {
        echo '<p class="inline-note"><a href="';
        echo escaped(viewAttr(($c['selected_profile'] ?? null), 'url'));
        echo '" target="_blank" rel="noopener noreferrer">';
        echo escaped(viewAttr(($c['selected_profile'] ?? null), 'name'));
        echo ' class rules</a>';
        echo escaped($c['source_note'](viewAttr(($c['selected_profile'] ?? null), 'url')));
        echo '</p>';
    }
    echo '
  <div class="table-scroll"><table class="catalog-table"><thead><tr><th scope="col">Ability</th><th scope="col">Class</th><th scope="col">Levels and progression</th><th scope="col">Actions</th></tr></thead><tbody>
  ';
    $old1 = $c; $items1 = seq(($c['items'] ?? null));
    foreach (array_values($items1) as $i1 => $c['item']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '
  ';
        $c['edit_level'] = ((truth($_v = ($c['level'] ?? null))) ? $_v : viewAttr(viewAttr(viewAttr(($c['item'] ?? null), 'gains'), 0), 'level'));
        echo '
  <tr><th scope="row">';
        if (truth(viewAttr(($c['item'] ?? null), 'url'))) {
            echo '<a class="catalog-source-link" href="';
            echo escaped(viewAttr(($c['item'] ?? null), 'url'));
            echo '" target="_blank" rel="noopener noreferrer">';
            echo escaped(viewAttr(($c['item'] ?? null), 'name'));
            echo '</a>';
        } else {
            echo escaped(viewAttr(($c['item'] ?? null), 'name'));
        }
        echo '</th><td><a href="';
        echo escaped(viewAttr(($c['item'] ?? null), 'class_url'));
        echo '" target="_blank" rel="noopener noreferrer">';
        echo escaped(viewAttr(($c['item'] ?? null), 'class_name'));
        echo '</a><span class="secondary-text">';
        echo escaped(viewAttr(($c['item'] ?? null), 'group'));
        echo '</span></td><td>';
        $old2 = $c; $items2 = seq(viewAttr(($c['item'] ?? null), 'gains'));
        foreach (array_values($items2) as $i2 => $c['gain']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo escaped(viewAttr(($c['gain'] ?? null), 'level'));
            echo ': ';
            echo escaped(viewAttr(($c['gain'] ?? null), 'name'));
            if (truth(!truth(viewAttr(($c['loop'] ?? null), 'last')))) {
                echo '<br>';
            }
        }
        $c = $old2;
        if (truth(viewAttr(($c['item'] ?? null), 'source'))) {
            echo '<span class="secondary-text">';
            echo escaped(viewAttr(($c['item'] ?? null), 'source'));
            echo '</span>';
        }
        echo '</td>
    <td><a class="button small" href="/administration/catalog/classes/';
        echo escaped(viewAttr(($c['item'] ?? null), 'class_id'));
        echo '?feature_level=';
        echo escaped(($c['edit_level'] ?? null));
        echo '#class-features-';
        echo escaped(($c['edit_level'] ?? null));
        echo '" aria-label="Edit ';
        echo escaped(viewAttr(($c['item'] ?? null), 'name'));
        echo ' for ';
        echo escaped(viewAttr(($c['item'] ?? null), 'class_name'));
        echo '">Edit</a></td>
  </tr>
  ';
    }
    $c = $old1;
    if (!$items1) {
        echo '<tr><td colspan="4">No matching class abilities.</td></tr>';
    }
    echo '
  </tbody></table></div>
  <div class="table-footer">';
    echo escaped(($c['total'] ?? null));
    echo ' ';
    echo escaped((truth((op('Eq', ($c['total'] ?? null), 1))) ? 'ability' : 'abilities'));
    if (truth((op('Gt', ($c['pages'] ?? null), 1)))) {
        echo '<nav class="row" aria-label="Catalog pages">';
        if (truth((op('Gt', ($c['page'] ?? null), 1)))) {
            echo '<a class="button small" href="?';
            echo escaped(($c['query'] ?? null));
            echo '&amp;page=';
            echo escaped(op('Sub', ($c['page'] ?? null), 1));
            echo '">Previous</a>';
        }
        echo '<span>Page ';
        echo escaped(($c['page'] ?? null));
        echo ' of ';
        echo escaped(($c['pages'] ?? null));
        echo '</span>';
        if (truth((op('Lt', ($c['page'] ?? null), ($c['pages'] ?? null))))) {
            echo '<a class="button small" href="?';
            echo escaped(($c['query'] ?? null));
            echo '&amp;page=';
            echo escaped(op('Add', ($c['page'] ?? null), 1));
            echo '">Next</a>';
        }
        echo '</nav>';
    }
    echo '</div>
</section>
';
};
viewFile('base.html', $c, $blocks);
