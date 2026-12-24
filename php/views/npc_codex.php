<?php
$macros = viewFile('components.html', $c, [], true);
$c['csrf_input'] = $macros['csrf_input'];
$c['icon'] = $macros['icon'];
$c['linked'] = $macros['linked'];
$c['add_button'] = function($key, $name) use (&$c) {
    $before = $c; ob_start();
    $c['key'] = $key;
    $c['name'] = $name;
    echo '
<form method="post" action="';
    echo escaped(($c['base'] ?? null));
    echo '">
  ';
    echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
    echo '<input type="hidden" name="npc_key" value="';
    echo escaped(($c['key'] ?? null));
    echo '">
  <button class="button small" aria-label="Add ';
    echo escaped(($c['name'] ?? null));
    echo '">';
    echo escaped($c['icon']('plus'));
    echo 'Add NPC</button>
</form>
';
    $c = $before; return new SafeHtml(ob_get_clean());
};
$blocks['extra_head'] ??= function($c) use (&$blocks) {
    echo '<link rel="stylesheet" href="/static/catalog.css?v=codex-links">';
};
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '
';
    if (truth(($c['entry'] ?? null))) {
        echo '
<a class="text-button back-link" href="';
        echo escaped(($c['base'] ?? null));
        echo '?';
        echo escaped(($c['list_query'] ?? null));
        echo '">';
        echo escaped($c['icon']('back'));
        echo 'Back to NPC Codex</a>
';
    } elseif (truth(($c['campaign'] ?? null))) {
        echo '
<a class="text-button back-link" href="/campaigns/';
        echo escaped(viewAttr(($c['campaign'] ?? null), 'id'));
        echo '#npcs">';
        echo escaped($c['icon']('back'));
        echo 'Back to ';
        echo escaped(viewAttr(($c['campaign'] ?? null), 'name'));
        echo ' NPCs</a>
';
    }
    echo '
<div class="page-heading">
  <div>
    <h1>';
    echo escaped((truth(($c['entry'] ?? null)) ? viewAttr(($c['entry'] ?? null), 'name') : 'NPC Codex'));
    echo '</h1>
    ';
    if (truth(($c['entry'] ?? null))) {
        echo '<p>';
        echo escaped($c['linked'](viewAttr(($c['references'] ?? null), 'ancestry')));
        echo ' · ';
        echo escaped($c['linked'](viewAttr(($c['references'] ?? null), 'classes')));
        if (truth(viewAttr(($c['entry'] ?? null), 'cr'))) {
            echo ' · CR ';
            echo escaped(viewAttr(($c['entry'] ?? null), 'cr'));
            echo ' · ';
            echo escaped(method('{:,}', 'format', viewAttr(($c['entry'] ?? null), 'xp_award')));
            echo ' XP';
        } else {
            echo ' · Effective druid level ';
            echo escaped(viewAttr(($c['entry'] ?? null), 'companion_level'));
        }
        echo '</p>
    <p>Pathfinder RPG NPC Codex, p. ';
        echo escaped(viewAttr(($c['entry'] ?? null), 'page'));
        echo '
      ';
        if (truth(viewAttr(($c['references'] ?? null), 'source'))) {
            echo ' · <a href="';
            echo escaped(viewAttr(($c['references'] ?? null), 'source'));
            echo '" target="_blank" rel="noopener noreferrer">View on Archives of Nethys ';
            echo escaped($c['icon']('arrow'));
            echo '</a>';
        }
        echo '
    </p>
    ';
    } elseif (truth(($c['campaign'] ?? null))) {
        echo '<p>Add a copy to ';
        echo escaped(viewAttr(($c['campaign'] ?? null), 'name'));
        echo '.</p>';
    }
    echo '
  </div>
  ';
    if (truth(((truth($_v = ($c['entry'] ?? null))) ? ($c['campaign'] ?? null) : $_v))) {
        echo escaped($c['add_button'](($c['entry_key'] ?? null), viewAttr(($c['entry'] ?? null), 'name')));
        echo '
  ';
    } elseif (truth(($c['entry'] ?? null))) {
        echo '<a class="button primary" href="';
        echo escaped(($c['base'] ?? null));
        echo '/';
        echo escaped(($c['entry_key'] ?? null));
        echo '/edit">Edit NPC</a>';
    }
    echo '
</div>
';
    if (truth(!truth(($c['campaign'] ?? null)))) {
        viewFile('admin_tabs.html', $c);
    }
    echo '
';
    if (truth(($c['entry'] ?? null))) {
        echo '
<div class="stack">
  ';
        $old2 = $c; $items2 = seq(method(viewAttr(($c['references'] ?? null), 'sections'), 'items'));
        foreach ($items2 as $i2 => [$c['section'], $c['fields']]) { if (!truth(($c['fields'] ?? null))) unset($items2[$i2]); }
        foreach (array_values($items2) as $i2 => [$c['section'], $c['fields']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '
  <section class="card padded">
    <h2>';
            echo escaped(($c['section'] ?? null));
            echo '</h2>
    <dl>
      ';
            $old3 = $c; $items3 = seq(($c['fields'] ?? null));
            foreach (array_values($items3) as $i3 => [$c['label'], $c['detail']]) {
                $c["loop"] = (object)["index0"=>$i3,"index"=>$i3+1,"first"=>$i3===0,"last"=>$i3+1===count($items3)];
                echo '
      <dt><strong>';
                echo escaped($c['linked'](($c['label'] ?? null)));
                echo '</strong></dt><dd>';
                echo escaped($c['linked'](($c['detail'] ?? null)));
                echo '</dd>
      ';
            }
            $c = $old3;
            echo '
    </dl>
  </section>
  ';
        }
        $c = $old2;
        echo '
</div>
';
    } else {
        echo '
<section class="card">
  <form method="get" class="filter-bar catalog-toolbar">
    <label class="field"><span>Search NPCs</span><input type="search" name="q" value="';
        echo escaped(($c['search'] ?? null));
        echo '" maxlength="100" placeholder="Name, ancestry, or class"></label>
    ';
        $old2 = $c; $items2 = seq(pk_list([pk_list(['category', 'Category', 'All categories']), pk_list(['ancestry', 'Ancestry', 'All ancestries']), pk_list(['level', 'Level', 'All levels']), pk_list(['cr', 'CR', 'All CRs'])]));
        foreach (array_values($items2) as $i2 => [$c['key'], $c['label'], $c['placeholder']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '
    <label class="field"><span>';
            echo escaped(($c['label'] ?? null));
            echo '</span><select name="';
            echo escaped(($c['key'] ?? null));
            echo '"><option value="">';
            echo escaped(($c['placeholder'] ?? null));
            echo '</option>
      ';
            $old3 = $c; $items3 = seq(viewAttr(($c['filter_options'] ?? null), ($c['key'] ?? null)));
            foreach (array_values($items3) as $i3 => $c['option']) {
                $c["loop"] = (object)["index0"=>$i3,"index"=>$i3+1,"first"=>$i3===0,"last"=>$i3+1===count($items3)];
                echo '<option value="';
                echo escaped(($c['option'] ?? null));
                echo '"';
                if (truth((op('Eq', viewAttr(($c['selected'] ?? null), ($c['key'] ?? null)), ($c['option'] ?? null))))) {
                    echo ' selected';
                }
                echo '>';
                echo escaped((truth(((truth($_v = (op('Eq', ($c['key'] ?? null), 'cr')))) ? (op('Eq', ($c['option'] ?? null), 'none')) : $_v)) ? 'No CR' : ($c['option'] ?? null)));
                echo '</option>';
            }
            $c = $old3;
            echo '
    </select></label>
    ';
        }
        $c = $old2;
        echo '
    <button class="button">Search</button>
  </form>
  <div class="table-scroll" tabindex="0" role="region" aria-label="NPC Codex entries">
    <table class="catalog-table">
      <thead><tr><th scope="col">Name</th><th scope="col">Ancestry</th><th scope="col">Class</th><th scope="col">Level</th><th scope="col">CR</th><th scope="col">Actions</th></tr></thead>
      <tbody>
        ';
        $old2 = $c; $items2 = seq(($c['items'] ?? null));
        foreach (array_values($items2) as $i2 => [$c['key'], $c['item']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '
        <tr>
          <th scope="row"><a href="';
            echo escaped(($c['base'] ?? null));
            echo '/';
            echo escaped(($c['key'] ?? null));
            echo '?';
            echo escaped(($c['list_query'] ?? null));
            echo '">';
            echo escaped(viewAttr(($c['item'] ?? null), 'name'));
            echo '</a></th>
          <td>';
            echo escaped(viewAttr(($c['item'] ?? null), 'ancestry'));
            echo '</td><td>';
            echo escaped($c['class_label'](($c['item'] ?? null)));
            echo '</td>
          <td>';
            echo escaped((truth(viewAttr(($c['item'] ?? null), 'companion_level')) ? viewAttr(($c['item'] ?? null), 'companion_level') : viewAttr(($c['item'] ?? null), 'level')));
            echo '</td><td>';
            echo escaped(((truth($_v = viewAttr(($c['item'] ?? null), 'cr'))) ? $_v : '—'));
            echo '</td>
          <td>';
            if (truth(($c['campaign'] ?? null))) {
                echo escaped($c['add_button'](($c['key'] ?? null), viewAttr(($c['item'] ?? null), 'name')));
                echo '
            ';
            } else {
                echo '<a class="button small" href="';
                echo escaped(($c['base'] ?? null));
                echo '/';
                echo escaped(($c['key'] ?? null));
                echo '/edit?from=list&amp;';
                echo escaped(($c['list_query'] ?? null));
                echo '" aria-label="Edit ';
                echo escaped(viewAttr(($c['item'] ?? null), 'name'));
                echo '">Edit NPC</a>';
            }
            echo '</td>
        </tr>
        ';
        }
        $c = $old2;
        if (!$items2) {
            echo '<tr><td colspan="6">No matching NPCs.</td></tr>';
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
    <nav class="row" aria-label="NPC Codex pages">
      ';
            if (truth((op('Gt', ($c['page'] ?? null), 1)))) {
                echo '<a class="button small" href="?';
                if (truth(($c['query'] ?? null))) {
                    echo escaped(($c['query'] ?? null));
                    echo '&amp;';
                }
                echo 'page=';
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
                if (truth(($c['query'] ?? null))) {
                    echo escaped(($c['query'] ?? null));
                    echo '&amp;';
                }
                echo 'page=';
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
    }
    echo '
';
};
viewFile('base.html', $c, $blocks);
