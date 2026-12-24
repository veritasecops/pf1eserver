<?php
$macros = viewFile('components.html', $c, [], true);
$c['csrf_input'] = $macros['csrf_input'];
$c['input'] = function($label, $name, $type = 'text', $min = null, $max = null, $required = true) use (&$c) {
    $before = $c; ob_start();
    $c['label'] = $label;
    $c['name'] = $name;
    $c['type'] = $type;
    $c['min'] = $min;
    $c['max'] = $max;
    $c['required'] = $required;
    echo '
<label class="field"><span>';
    echo escaped(($c['label'] ?? null));
    echo '</span><input name="';
    echo escaped(($c['name'] ?? null));
    echo '" type="';
    echo escaped(($c['type'] ?? null));
    echo '" value="';
    echo escaped(method(($c['values'] ?? null), 'get', ($c['name'] ?? null), ''));
    echo '"';
    if (truth(!truth((($c['min'] ?? null) === null)))) {
        echo ' min="';
        echo escaped(($c['min'] ?? null));
        echo '"';
    }
    if (truth(!truth((($c['max'] ?? null) === null)))) {
        echo ' max="';
        echo escaped(($c['max'] ?? null));
        echo '"';
    }
    if (truth(($c['required'] ?? null))) {
        echo ' required';
    }
    echo '></label>
';
    $c = $before; return new SafeHtml(ob_get_clean());
};
$c['area'] = function($label, $name, $rows = 3) use (&$c) {
    $before = $c; ob_start();
    $c['label'] = $label;
    $c['name'] = $name;
    $c['rows'] = $rows;
    echo '
<label class="field"><span>';
    echo escaped(($c['label'] ?? null));
    echo '</span><textarea name="';
    echo escaped(($c['name'] ?? null));
    echo '" rows="';
    echo escaped(($c['rows'] ?? null));
    echo '">';
    echo escaped(method(($c['values'] ?? null), 'get', ($c['name'] ?? null), ''));
    echo '</textarea></label>
';
    $c = $before; return new SafeHtml(ob_get_clean());
};
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '
';
    viewFile('admin_tabs.html', $c);
    echo '
<a class="text-button back-link" href="/administration/catalog?kind=classes">Back to Character Classes</a>
<div class="page-heading"><div><h1>Edit ';
    echo escaped(viewAttr(($c['values'] ?? null), 'name'));
    echo '</h1><p>Class ID ';
    echo escaped(($c['key'] ?? null));
    echo ' · Catalog version ';
    echo escaped(($c['version'] ?? null));
    echo '</p></div></div>
';
    if (truth(($c['errors'] ?? null))) {
        echo '<div class="error" role="alert">';
        echo escaped(viewFilter('join', ($c['errors'] ?? null), ' '));
        echo '</div>';
    }
    echo '
<form method="post" action="/administration/catalog/classes" class="card padded stack">
  ';
    echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
    echo '
  <input type="hidden" name="key" value="';
    echo escaped(($c['key'] ?? null));
    echo '">
  <input type="hidden" name="version" value="';
    echo escaped(($c['version'] ?? null));
    echo '">
  <section class="stack">
    <h2>Class and character creation</h2>
    <div class="form-grid">
      ';
    echo escaped($c['input']('Class name', 'name'));
    echo '
      <label class="field"><span>Class group</span><select name="group">';
    $old1 = $c; $items1 = seq(($c['groups'] ?? null));
    foreach (array_values($items1) as $i1 => $c['group']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<option';
        if (truth((op('Eq', ($c['group'] ?? null), viewAttr(($c['values'] ?? null), 'group'))))) {
            echo ' selected';
        }
        echo '>';
        echo escaped(($c['group'] ?? null));
        echo '</option>';
    }
    $c = $old1;
    echo '</select></label>
      ';
    echo escaped($c['input']('Reference URL', 'url', 'url', required: false));
    echo '
      ';
    echo escaped($c['input']('Publication source', 'source', required: false));
    echo '
      ';
    echo escaped($c['input']('Hit Die sides', 'hd', 'number', 1, 20));
    echo '
      ';
    echo escaped($c['input']('Base skill ranks per level', 'ranks', 'number', 1, 20));
    echo '
      ';
    echo escaped($c['input']('Starting wealth dice (d6 × 10 gp)', 'wealth_dice', 'number', 0, 20));
    echo '
      ';
    echo escaped($c['input']('Starting base attack bonus', 'bab', 'number', 0, 20));
    echo '
      ';
    $old1 = $c; $items1 = seq(($c['saves'] ?? null));
    foreach (array_values($items1) as $i1 => $c['save']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo escaped($c['input']((viewString('Starting ') . viewString(viewFilter('capitalize', ($c['save'] ?? null))) . viewString(' save')), ($c['save'] ?? null), 'number', 0, 20));
    }
    $c = $old1;
    echo '
      <label class="field"><span>Starting bonus feat type</span><select name="bonus_feat">';
    $old1 = $c; $items1 = seq(($c['bonus_feats'] ?? null));
    foreach (array_values($items1) as $i1 => $c['type']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<option value="';
        echo escaped(($c['type'] ?? null));
        echo '"';
        if (truth((op('Eq', ($c['type'] ?? null), viewAttr(($c['values'] ?? null), 'bonus_feat'))))) {
            echo ' selected';
        }
        echo '>';
        echo escaped(((truth($_v = viewFilter('capitalize', ($c['type'] ?? null)))) ? $_v : 'None'));
        echo '</option>';
    }
    $c = $old1;
    echo '</select></label>
      <label class="field"><span>Spellcasting ability</span><select name="casting_ability"><option value="">None</option>';
    $old1 = $c; $items1 = seq(method(($c['abilities'] ?? null), 'items'));
    foreach (array_values($items1) as $i1 => [$c['key'], $c['label']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<option value="';
        echo escaped(($c['key'] ?? null));
        echo '"';
        if (truth((op('Eq', ($c['key'] ?? null), viewAttr(($c['values'] ?? null), 'casting_ability'))))) {
            echo ' selected';
        }
        echo '>';
        echo escaped(($c['label'] ?? null));
        echo '</option>';
    }
    $c = $old1;
    echo '</select></label>
      ';
    echo escaped($c['input']('Caster level offset (subtract from class level)', 'caster_delay', 'number', 0, 19));
    echo '
      ';
    echo escaped($c['input']('Starting spellbook entries before Intelligence bonus', 'starting_book', 'number', 0, 20));
    echo '
      ';
    echo escaped($c['input']('Spellbook or formula entries gained per level', 'book', 'number', 0, 20));
    echo '
      ';
    echo escaped($c['input']('First spell replacement level (0 for none)', 'swap_first', 'number', 0, 20));
    echo '
      ';
    echo escaped($c['input']('Levels between spell replacements (0 for none)', 'swap_frequency', 'number', 0, 20));
    echo '
      <label class="checkbox"><input type="checkbox" name="swap_lower"';
    if (truth(viewAttr(($c['values'] ?? null), 'swap_lower'))) {
        echo ' checked';
    }
    echo '> Replacement must be below the highest spell level</label>
    </div>
    ';
    echo escaped($c['area']('Creation guidance', 'choices'));
    echo '
    ';
    echo escaped($c['area']('Automatic starting feats (one per line)', 'automatic_feats'));
    echo '
    <details><summary>Class skills</summary>
      ';
    if (truth((op('Eq', ($c['key'] ?? null), 'expert')))) {
        echo '<p>Experts choose ten class skills during character creation.</p>
      ';
    } else {
        echo '<div class="form-grid">';
        $old2 = $c; $items2 = seq(($c['skills'] ?? null));
        foreach (array_values($items2) as $i2 => [$c['id'], $c['skill']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<label class="checkbox"><input type="checkbox" name="class_skills" value="';
            echo escaped(($c['id'] ?? null));
            echo '"';
            if (truth((op('In', ($c['id'] ?? null), ($c['selected_skills'] ?? null))))) {
                echo ' checked';
            }
            echo '> ';
            echo escaped(viewAttr(($c['skill'] ?? null), 'name'));
            echo '</label>';
        }
        $c = $old2;
        echo '</div>';
    }
    echo '
    </details>
  </section>
  <section class="stack">
    <h2>Level progression</h2>
    ';
    echo escaped($c['area']('Class feature reference URLs (one feature name=URL per line)', 'feature_references'));
    echo '
    <p>Enter total base attack and saves for each level. For spell counts, use spell level=count pairs such as 0=4, 1=2. A count of zero can mark a spell level available through bonus slots.</p>
    ';
    $old1 = $c; $items1 = seq(pk_range(1, 21));
    foreach (array_values($items1) as $i1 => $c['level']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '
    ';
        $c['prefix'] = (viewString('level.') . viewString(($c['level'] ?? null)) . viewString('.'));
        echo '
    <details id="class-features-';
        echo escaped(($c['level'] ?? null));
        echo '"';
        if (truth(((truth($_v = ($c['errors'] ?? null))) ? $_v : (op('Eq', ($c['feature_level'] ?? null), viewFilter('string', ($c['level'] ?? null))))))) {
            echo ' open';
        }
        echo '><summary>Level ';
        echo escaped(($c['level'] ?? null));
        echo '</summary>
      <div class="form-grid">
        ';
        echo escaped($c['input']('Base attack bonus', (viewString(($c['prefix'] ?? null)) . viewString('bab')), 'number', 0, 40));
        echo '
        ';
        $old2 = $c; $items2 = seq(($c['saves'] ?? null));
        foreach (array_values($items2) as $i2 => $c['save']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo escaped($c['input']((viewString(viewFilter('capitalize', ($c['save'] ?? null))) . viewString(' base save')), (viewString(($c['prefix'] ?? null)) . viewString(($c['save'] ?? null))), 'number', 0, 40));
        }
        $c = $old2;
        echo '
        ';
        $old2 = $c; $items2 = seq(method(($c['spell_fields'] ?? null), 'items'));
        foreach (array_values($items2) as $i2 => [$c['field'], $c['label']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo escaped($c['input'](($c['label'] ?? null), (viewString(($c['prefix'] ?? null)) . viewString(($c['field'] ?? null))), required: false));
        }
        $c = $old2;
        echo '
      </div>
      ';
        echo escaped($c['area']('Class features', (viewString(($c['prefix'] ?? null)) . viewString('features')), 2));
        echo '
      ';
        if (truth((op('Gt', ($c['level'] ?? null), 1)))) {
            echo escaped($c['area']('Required class choices (one prompt per line)', (viewString(($c['prefix'] ?? null)) . viewString('choices')), 2));
        }
        echo '
      ';
        echo escaped($c['area']('Other progression statistics (one label=value per line)', (viewString(($c['prefix'] ?? null)) . viewString('statistics')), 2));
        echo '
    </details>
    ';
    }
    $c = $old1;
    echo '
  </section>
  <div class="form-actions"><a class="button" href="/administration/catalog?kind=classes">Cancel</a><button class="button primary">Save character class</button></div>
</form>
';
};
viewFile('base.html', $c, $blocks);
