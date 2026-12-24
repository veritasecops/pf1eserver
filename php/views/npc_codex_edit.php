<?php
$macros = viewFile('components.html', $c, [], true);
$c['csrf_input'] = $macros['csrf_input'];
$c['icon'] = $macros['icon'];
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '
<a class="text-button back-link" href="';
    echo escaped(($c['back_url'] ?? null));
    echo '">';
    echo escaped($c['icon']('back'));
    echo 'Back to NPC Codex</a>
<div class="page-heading"><div><h1>Edit ';
    echo escaped(viewAttr(($c['item'] ?? null), 'name'));
    echo '</h1><p>Edits apply to new campaign copies.</p></div></div>
';
    viewFile('admin_tabs.html', $c);
    echo '
<form method="post" class="card padded stack">
  ';
    echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
    echo '<input type="hidden" name="version" value="';
    echo escaped(($c['version'] ?? null));
    echo '">
  ';
    if (truth(($c['error'] ?? null))) {
        echo '<p class="error" role="alert">';
        echo escaped(($c['error'] ?? null));
        echo '</p>';
    }
    echo '
  <div class="form-grid">
    <label class="field"><span>Name</span><input name="name" value="';
    echo escaped(viewAttr(($c['values'] ?? null), 'name'));
    echo '" maxlength="150" required></label>
    <label class="field"><span>Ancestry</span><input name="ancestry" value="';
    echo escaped(viewAttr(($c['values'] ?? null), 'ancestry'));
    echo '" maxlength="100" required></label>
    <label class="field"><span>Alignment</span><select name="alignment" required>
      ';
    $old1 = $c; $items1 = seq(method(($c['alignments'] ?? null), 'items'));
    foreach (array_values($items1) as $i1 => [$c['id'], $c['label']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<option value="';
        echo escaped(($c['id'] ?? null));
        echo '"';
        if (truth((op('Eq', viewAttr(($c['values'] ?? null), 'alignment'), ($c['id'] ?? null))))) {
            echo ' selected';
        }
        echo '>';
        echo escaped(($c['label'] ?? null));
        echo '</option>';
    }
    $c = $old1;
    echo '
    </select></label>
    <label class="field"><span>Size</span><select name="size" required>
      ';
    $old1 = $c; $items1 = seq(($c['sizes'] ?? null));
    foreach (array_values($items1) as $i1 => $c['size']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<option value="';
        echo escaped(viewFilter('capitalize', ($c['size'] ?? null)));
        echo '"';
        if (truth((op('Eq', viewFilter('lower', viewAttr(($c['values'] ?? null), 'size')), ($c['size'] ?? null))))) {
            echo ' selected';
        }
        echo '>';
        echo escaped(viewFilter('capitalize', ($c['size'] ?? null)));
        echo '</option>';
    }
    $c = $old1;
    echo '
    </select></label>
    <label class="field"><span>';
    echo escaped((truth(viewAttr(($c['item'] ?? null), 'companion_level')) ? 'Hit Dice' : 'Level'));
    echo '</span><input type="number" name="level" value="';
    echo escaped(viewAttr(($c['values'] ?? null), 'level'));
    echo '" min="1" max="20" required></label>
    <label class="field"><span>Hit Points</span><input type="number" name="hp" value="';
    echo escaped(viewAttr(($c['values'] ?? null), 'hp'));
    echo '" min="1" max="10000" required></label>
    ';
    if (truth(viewAttr(($c['item'] ?? null), 'companion_level'))) {
        echo '
    <label class="field"><span>Effective druid level</span><input name="companion_level" value="';
        echo escaped(viewAttr(($c['values'] ?? null), 'companion_level'));
        echo '" maxlength="8" required></label>
    ';
    } else {
        echo '
    <label class="field"><span>Category</span><select name="category" required>
      ';
        $old2 = $c; $items2 = seq(($c['categories'] ?? null));
        foreach (array_values($items2) as $i2 => $c['category']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<option';
            if (truth((op('Eq', viewAttr(($c['values'] ?? null), 'category'), ($c['category'] ?? null))))) {
                echo ' selected';
            }
            echo '>';
            echo escaped(($c['category'] ?? null));
            echo '</option>';
        }
        $c = $old2;
        echo '
    </select></label>
    <label class="field"><span>CR</span><input name="cr" value="';
        echo escaped(viewAttr(($c['values'] ?? null), 'cr'));
        echo '" maxlength="5" required></label>
    <label class="field"><span>XP award</span><input type="number" name="xp_award" value="';
        echo escaped(viewAttr(($c['values'] ?? null), 'xp_award'));
        echo '" min="0" max="1000000000" required></label>
    ';
    }
    echo '
  </div>
  ';
    if (truth(!truth(viewAttr(($c['item'] ?? null), 'companion_level')))) {
        echo '
  <label class="field"><span>Classes</span><textarea name="classes" rows="3" maxlength="300" required>';
        echo escaped(viewAttr(($c['values'] ?? null), 'classes'));
        echo '</textarea><span class="hint">Enter one class per line, with its level after its name.</span></label>
  ';
    }
    echo '
  <div class="form-grid">
    ';
    $old1 = $c; $items1 = seq(method(($c['abilities'] ?? null), 'items'));
    foreach (array_values($items1) as $i1 => [$c['id'], $c['label']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '
    <label class="field"><span>';
        echo escaped(($c['label'] ?? null));
        echo '</span><input type="number" name="';
        echo escaped(($c['id'] ?? null));
        echo '" value="';
        echo escaped(viewAttr(($c['values'] ?? null), ($c['id'] ?? null)));
        echo '" min="1" max="100" required></label>
    ';
    }
    $c = $old1;
    echo '
  </div>
  <h2>Stat block</h2>
  <p class="hint">Enter one label and value per line, separated by a colon. Keep the AC, Fort, Speed, and Base Atk labels for campaign imports.</p>
  ';
    $old1 = $c; $items1 = seq(($c['sections'] ?? null));
    foreach (array_values($items1) as $i1 => $c['section']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '
  <label class="field"><span>';
        echo escaped(($c['section'] ?? null));
        echo '</span><textarea name="';
        echo escaped(($c['section'] ?? null));
        echo '" rows="';
        echo escaped((truth((op('In', ($c['section'] ?? null), pk_list(['Defense', 'Offense', 'Statistics'])))) ? 7 : 3));
        echo '" maxlength="7000">';
        echo escaped(viewAttr(($c['values'] ?? null), ($c['section'] ?? null)));
        echo '</textarea></label>
  ';
    }
    $c = $old1;
    echo '
  <div class="row"><button class="button primary">Save NPC</button><a class="button" href="';
    echo escaped(($c['back_url'] ?? null));
    echo '">Cancel</a></div>
</form>
';
};
viewFile('base.html', $c, $blocks);
