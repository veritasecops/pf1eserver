<?php
$c['character_picker'] = function($options, $optional = false) use (&$c) {
    $before = $c; ob_start();
    $c['options'] = $options;
    $c['optional'] = $optional;
    if (truth(($c['options'] ?? null))) {
        echo '
<label class="field"><span>Existing character';
        if (truth(($c['optional'] ?? null))) {
            echo ' (optional)';
        }
        echo '</span>
  <select name="character_id"';
        if (truth(!truth(($c['optional'] ?? null)))) {
            echo ' required';
        }
        echo '>
    <option value="">';
        echo escaped((truth(($c['optional'] ?? null)) ? 'Skip for now' : 'Choose a character'));
        echo '</option>
    ';
        $old2 = $c; $items2 = seq(($c['options'] ?? null));
        foreach (array_values($items2) as $i2 => [$c['character'], $c['owner_name']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '
    <option value="';
            echo escaped(viewAttr(($c['character'] ?? null), 'id'));
            echo '">';
            echo escaped(viewAttr(($c['character'] ?? null), 'name'));
            echo ' · ';
            echo escaped(((truth($_v = viewAttr(($c['character'] ?? null), 'class_name'))) ? $_v : 'Adventurer'));
            echo ' ';
            echo escaped(viewAttr(($c['character'] ?? null), 'level'));
            echo ' · ';
            echo escaped(($c['owner_name'] ?? null));
            echo '</option>
    ';
        }
        $c = $old2;
        echo '
  </select>
</label>
';
    } else {
        echo '
<p class="hint">No unassigned characters are available to add.</p>
';
    }
    $c = $before; return new SafeHtml(ob_get_clean());
};
