<?php
$macros = viewFile('components.html', $c, [], true);
$c['csrf_input'] = $macros['csrf_input'];
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '
<a class="text-button back-link" href="/characters/';
    echo escaped(viewAttr(($c['character'] ?? null), 'id'));
    echo '#class-progression-title">Back to character sheet</a>
<div class="page-heading"><div><h1>Class Levels</h1><p>';
    echo escaped(viewAttr(($c['character'] ?? null), 'name'));
    echo ' · Character level ';
    echo escaped(viewAttr(($c['character'] ?? null), 'level'));
    echo '</p></div>
';
    if (truth(($c['can_level_up'] ?? null))) {
        echo '<a class="button primary" href="/characters/';
        echo escaped(viewAttr(($c['character'] ?? null), 'id'));
        echo '/level-up">Level Up</a>';
    }
    echo '</div>
';
    if (truth(($c['editable'] ?? null))) {
        echo '
<form method="post" class="card padded narrow stack">
  ';
        echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
        echo '
  <input type="hidden" name="version" value="';
        echo escaped(viewAttr(($c['character'] ?? null), 'version'));
        echo '">
  <p>Enter the class levels this character already has. They must add up to ';
        echo escaped(viewAttr(($c['character'] ?? null), 'level'));
        echo '. Record any class choices and existing spell lists on the character sheet.</p>
  ';
        $c['favored'] = method(((truth($_v = viewAttr(($c['character'] ?? null), 'play_data'))) ? $_v : new Bag([])), 'get', 'favored_classes', sliceOf(viewFilter('list', ($c['levels'] ?? null)), null, 1));
        echo '
  <label class="field"><span>Favored class</span><select name="favored_class" required>
    <option value="">Choose a favored class</option>
    ';
        $old2 = $c; $items2 = seq(($c['options'] ?? null));
        foreach (array_values($items2) as $i2 => [$c['key'], $c['name']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<option value="';
            echo escaped(($c['key'] ?? null));
            echo '"';
            if (truth((op('Eq', ($c['key'] ?? null), viewAttr(($c['favored'] ?? null), 0))))) {
                echo ' selected';
            }
            echo '>';
            echo escaped(($c['name'] ?? null));
            echo '</option>';
        }
        $c = $old2;
        echo '
  </select></label>
  ';
        if (truth((op('Eq', viewFilter('lower', viewAttr(($c['character'] ?? null), 'ancestry')), 'half-elf')))) {
            echo '
  <label class="field"><span>Second favored class</span><select name="second_favored">
    <option value="">Choose later</option>
    ';
            $old3 = $c; $items3 = seq(($c['options'] ?? null));
            foreach (array_values($items3) as $i3 => [$c['key'], $c['name']]) {
                $c["loop"] = (object)["index0"=>$i3,"index"=>$i3+1,"first"=>$i3===0,"last"=>$i3+1===count($items3)];
                echo '<option value="';
                echo escaped(($c['key'] ?? null));
                echo '"';
                if (truth(((truth($_v = (op('Gt', viewFilter('length', ($c['favored'] ?? null)), 1)))) ? (op('Eq', ($c['key'] ?? null), viewAttr(($c['favored'] ?? null), 1))) : $_v))) {
                    echo ' selected';
                }
                echo '>';
                echo escaped(($c['name'] ?? null));
                echo '</option>';
            }
            $c = $old3;
            echo '
  </select></label>
  ';
        }
        echo '
  <div class="form-grid">
    ';
        $old2 = $c; $items2 = seq(($c['options'] ?? null));
        foreach (array_values($items2) as $i2 => [$c['key'], $c['name']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '
    <label class="field"><span>';
            echo escaped(($c['name'] ?? null));
            echo '</span><input name="level.';
            echo escaped(($c['key'] ?? null));
            echo '" type="number" min="0" max="';
            echo escaped(viewFilter('min', pk_list([viewAttr(($c['character'] ?? null), 'level'), 20])));
            echo '" value="';
            echo escaped(method(($c['levels'] ?? null), 'get', ($c['key'] ?? null), ''));
            echo '"></label>
    ';
        }
        $c = $old2;
        echo '
  </div>
  <div><button class="button primary">Save class levels</button></div>
</form>
';
    } else {
        echo '
<section class="card padded narrow">
  ';
        if (truth(method(((truth($_v = viewAttr(($c['character'] ?? null), 'play_data'))) ? $_v : new Bag([])), 'get', 'manual_class_progression'))) {
            echo '
  <p>';
            echo escaped(viewAttr(($c['character'] ?? null), 'class_name'));
            echo '</p>
  <p>Edit published statistics on the character sheet.</p>
  ';
        } else {
            echo '
  <p>Add another class or advance an existing one in the Level Up wizard when this character reaches the next XP threshold.</p>
  <ul>';
            $old3 = $c; $items3 = seq(($c['options'] ?? null));
            foreach ($items3 as $i3 => [$c['key'], $c['name']]) { if (!truth((op('In', ($c['key'] ?? null), ($c['levels'] ?? null))))) unset($items3[$i3]); }
            foreach (array_values($items3) as $i3 => [$c['key'], $c['name']]) {
                $c["loop"] = (object)["index0"=>$i3,"index"=>$i3+1,"first"=>$i3===0,"last"=>$i3+1===count($items3)];
                echo '<li>';
                echo escaped(($c['name'] ?? null));
                echo ' ';
                echo escaped(viewAttr(($c['levels'] ?? null), ($c['key'] ?? null)));
                echo '</li>';
            }
            $c = $old3;
            echo '</ul>
  ';
        }
        echo '
</section>
';
    }
    echo '
';
};
viewFile('base.html', $c, $blocks);
