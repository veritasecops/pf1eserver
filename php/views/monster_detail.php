<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['linked'] = $macros['linked'];
$blocks['extra_head'] ??= function($c) use (&$blocks) {
    echo '<link rel="stylesheet" href="/static/monsters.css?v=3">';
};
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '
';
    if (truth(!truth(($c['campaign'] ?? null)))) {
        viewFile('admin_tabs.html', $c);
    }
    echo '
<a class="text-button back-link" href="';
    echo escaped(($c['back'] ?? null));
    echo '">';
    echo escaped($c['icon']('back'));
    echo escaped(viewFilter('default', ($c['back_label'] ?? null), 'Back to Monsters'));
    echo '</a>
<div class="page-heading">
  <div><h1>';
    echo escaped(viewAttr(($c['entry'] ?? null), 'name'));
    echo '</h1><p>';
    echo escaped(viewFilter('join', viewFilter('select', pk_list([(truth(viewAttr(($c['entry'] ?? null), 'cr')) ? (viewString('CR ') . viewString(viewAttr(($c['entry'] ?? null), 'cr'))) : ''), viewAttr(($c['entry'] ?? null), 'type'), viewAttr(($c['entry'] ?? null), 'environment')])), ' · '));
    echo '</p></div>
  <div class="row">
    ';
    if (truth(($c['edit_url'] ?? null))) {
        echo '<a class="button primary" href="';
        echo escaped(($c['edit_url'] ?? null));
        echo '">Edit monster</a>';
    }
    echo '
    ';
    if (truth(viewAttr(($c['monster'] ?? null), 'url'))) {
        echo '<a class="button" href="';
        echo escaped(viewAttr(($c['monster'] ?? null), 'url'));
        echo '" target="_blank" rel="noopener noreferrer">View on Archives of Nethys ';
        echo escaped($c['icon']('arrow'));
        echo '</a>';
    }
    echo '
  </div>
</div>
';
    if (truth(($c['edit_url'] ?? null))) {
        echo '
<section class="card padded" aria-labelledby="campaign-monster-notes-title">
  <div class="card-heading">
    <h2 id="campaign-monster-notes-title">Campaign notes</h2>
    <a class="button small" href="';
        echo escaped(($c['edit_url'] ?? null));
        echo '#campaign-monster-notes">';
        echo escaped((truth(viewAttr(($c['monster'] ?? null), 'notes')) ? 'Edit notes' : 'Add notes'));
        echo '</a>
  </div>
  ';
        if (truth(viewAttr(($c['monster'] ?? null), 'notes'))) {
            echo '<p class="monster-notes">';
            echo escaped(viewAttr(($c['monster'] ?? null), 'notes'));
            echo '</p>';
        }
        echo '
</section>
';
    }
    echo '
';
    if (truth(viewAttr(($c['monster'] ?? null), 'sections'))) {
        echo '
<div class="monster-stat-block">
  ';
        $old2 = $c; $items2 = seq(viewAttr(($c['monster'] ?? null), 'sections'));
        foreach (array_values($items2) as $i2 => $c['section']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '
    ';
            if (truth(!truth(((truth($_v = ((truth($_v = viewAttr(($c['loop'] ?? null), 'first'))) ? (op('Eq', viewAttr(($c['section'] ?? null), 'heading'), viewAttr(($c['entry'] ?? null), 'name'))) : $_v))) ? !truth(viewAttr(($c['section'] ?? null), 'fields')) : $_v)))) {
                echo '
    <section class="card padded monster-section">
      <h2>';
                echo escaped(viewAttr(($c['section'] ?? null), 'heading'));
                echo '</h2>
      ';
                if (truth(viewAttr(($c['section'] ?? null), 'fields'))) {
                    echo '
        <ul class="monster-fields">
        ';
                    $old5 = $c; $items5 = seq($c['monster_fields'](($c['section'] ?? null)));
                    foreach (array_values($items5) as $i5 => [$c['label'], $c['value']]) {
                        $c["loop"] = (object)["index0"=>$i5,"index"=>$i5+1,"first"=>$i5===0,"last"=>$i5+1===count($items5)];
                        echo '
          ';
                        if (truth(((truth($_v = ($c['label'] ?? null))) ? $_v : ($c['value'] ?? null)))) {
                            echo '<li>';
                            if (truth(($c['label'] ?? null))) {
                                echo '<strong>';
                                echo escaped($c['linked'](($c['label'] ?? null)));
                                echo '</strong>';
                            }
                            if (truth(($c['value'] ?? null))) {
                                echo escaped($c['linked'](($c['value'] ?? null)));
                            }
                            echo '</li>';
                        }
                        echo '
        ';
                    }
                    $c = $old5;
                    echo '
        </ul>
      ';
                }
                echo '
      ';
                if (truth(((truth($_v = viewAttr(($c['section'] ?? null), 'source_detail'))) ? $_v : !truth(viewAttr(($c['section'] ?? null), 'fields'))))) {
                    echo '
        <p><a href="';
                    echo escaped(viewAttr(($c['monster'] ?? null), 'url'));
                    echo '" target="_blank" rel="noopener noreferrer">Read this section on Archives of Nethys</a></p>
      ';
                }
                echo '
    </section>
    ';
            }
            echo '
  ';
        }
        $c = $old2;
        echo '
</div>
';
    } elseif (truth(viewAttr(($c['monster'] ?? null), 'url'))) {
        echo '
<p class="card padded">Open the source page to view this monster’s stat block.</p>
';
    }
    echo '
';
};
viewFile('base.html', $c, $blocks);
