<?php
$c['role_choices'] = function($selected) use (&$c) {
    $before = $c; ob_start();
    $c['selected'] = $selected;
    echo '
<fieldset>
  <legend>Access roles</legend>
  ';
    $old1 = $c; $items1 = seq(method(($c['access_roles'] ?? null), 'items'));
    foreach (array_values($items1) as $i1 => [$c['key'], $c['label']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '
  <label class="checkbox"><input type="checkbox" name="access_role[]" value="';
        echo escaped(($c['key'] ?? null));
        echo '"';
        if (truth((op('In', ($c['key'] ?? null), ($c['selected'] ?? null))))) {
            echo ' checked';
        }
        echo '> ';
        echo escaped(($c['label'] ?? null));
        echo '</label>
  ';
    }
    $c = $old1;
    echo '
</fieldset>
';
    $c = $before; return new SafeHtml(ob_get_clean());
};
echo '
';
$c['category_choice'] = function($selected, $required = false) use (&$c) {
    $before = $c; ob_start();
    $c['selected'] = $selected;
    $c['required'] = $required;
    echo '
<label class="field"><span>Category</span><select name="category"';
    if (truth(($c['required'] ?? null))) {
        echo ' required';
    }
    echo '>
  <option value="">';
    echo escaped((truth(($c['required'] ?? null)) ? 'Choose a category' : 'Uncategorized'));
    echo '</option>
  ';
    $old1 = $c; $items1 = seq(method(($c['categories'] ?? null), 'items'));
    foreach (array_values($items1) as $i1 => [$c['key'], $c['label']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<option value="';
        echo escaped(($c['key'] ?? null));
        echo '"';
        if (truth((op('Eq', ($c['key'] ?? null), ($c['selected'] ?? null))))) {
            echo ' selected';
        }
        echo '>';
        echo escaped(($c['label'] ?? null));
        echo '</option>';
    }
    $c = $old1;
    echo '
</select></label>
';
    $c = $before; return new SafeHtml(ob_get_clean());
};
