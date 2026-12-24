<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['field'] = $macros['field'];
$c['csrf_input'] = $macros['csrf_input'];
$blocks['extra_head'] ??= function($c) use (&$blocks) {
    echo '<link rel="stylesheet" href="/static/monsters.css?v=2">';
};
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '
';
    $c['entry'] = viewAttr(viewAttr(($c['copy'] ?? null), 'stat_block'), 'entry');
    echo '
<a class="text-button back-link" href="';
    echo escaped(($c['detail_url'] ?? null));
    echo '">';
    echo escaped($c['icon']('back'));
    echo 'Back to ';
    echo escaped(viewAttr(($c['entry'] ?? null), 'name'));
    echo '</a>
<div class="page-heading"><div><h1>Edit ';
    echo escaped(viewAttr(($c['entry'] ?? null), 'name'));
    echo '</h1><p>Changes apply to this monster only.</p></div></div>
<form class="stack" method="post" action="';
    echo escaped(($c['detail_url'] ?? null));
    echo '/edit">
  ';
    echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
    echo '
  <input type="hidden" name="version" value="';
    echo escaped(viewAttr(($c['copy'] ?? null), 'version'));
    echo '">
  <section class="card padded stack">
    <h2>Monster details</h2>
    <div class="form-grid">
      ';
    echo escaped($c['field']('Name', 'name', viewAttr(($c['entry'] ?? null), 'name'), required: true, attrs: 'maxlength="150"'));
    echo '
      ';
    echo escaped($c['field']('CR', 'cr', viewAttr(($c['entry'] ?? null), 'cr'), attrs: 'maxlength="30"'));
    echo '
      ';
    echo escaped($c['field']('Type', 'type', viewAttr(($c['entry'] ?? null), 'type'), attrs: 'maxlength="150"'));
    echo '
      ';
    echo escaped($c['field']('Environment', 'environment', viewAttr(($c['entry'] ?? null), 'environment'), attrs: 'maxlength="300"'));
    echo '
    </div>
    <label class="field" for="campaign-monster-notes">
      <span>Campaign notes</span>
      <textarea id="campaign-monster-notes" name="notes" rows="5" maxlength="20000">';
    echo escaped(viewAttr(viewAttr(($c['copy'] ?? null), 'stat_block'), 'notes'));
    echo '</textarea>
    </label>
  </section>
  ';
    if (truth(viewAttr(viewAttr(($c['copy'] ?? null), 'stat_block'), 'sections'))) {
        echo '
  <div class="monster-stat-block">
    ';
        $old2 = $c; $items2 = seq(viewAttr(viewAttr(($c['copy'] ?? null), 'stat_block'), 'sections'));
        foreach (array_values($items2) as $i2 => $c['section']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '
    ';
            $c['section_index'] = viewAttr(($c['loop'] ?? null), 'index0');
            echo '
    ';
            if (truth(viewAttr(($c['section'] ?? null), 'fields'))) {
                echo '
    <section class="card padded monster-section stack">
      <h2>';
                echo escaped(viewAttr(($c['section'] ?? null), 'heading'));
                echo '</h2>
      ';
                $old4 = $c; $items4 = seq(viewAttr(($c['section'] ?? null), 'fields'));
                foreach (array_values($items4) as $i4 => [$c['label'], $c['value']]) {
                    $c["loop"] = (object)["index0"=>$i4,"index"=>$i4+1,"first"=>$i4===0,"last"=>$i4+1===count($items4)];
                    echo '
      <label class="field"><span>';
                    echo escaped(((truth($_v = ($c['label'] ?? null))) ? $_v : (viewString('Text ') . viewString(viewAttr(($c['loop'] ?? null), 'index')))));
                    echo '</span><textarea name="stat_';
                    echo escaped(($c['section_index'] ?? null));
                    echo '_';
                    echo escaped(viewAttr(($c['loop'] ?? null), 'index0'));
                    echo '" rows="';
                    echo escaped((truth((op('Gt', viewFilter('length', ($c['value'] ?? null)), 100))) ? 3 : 1));
                    echo '" maxlength="5000">';
                    echo escaped(($c['value'] ?? null));
                    echo '</textarea></label>
      ';
                }
                $c = $old4;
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
    }
    echo '
  <div class="form-actions"><a class="button" href="';
    echo escaped(($c['detail_url'] ?? null));
    echo '">Cancel</a><button class="button primary">';
    echo escaped($c['icon']('check'));
    echo 'Save monster</button></div>
</form>
';
};
viewFile('base.html', $c, $blocks);
