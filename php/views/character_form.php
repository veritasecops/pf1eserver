<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['field'] = $macros['field'];
$c['area'] = $macros['area'];
$c['csrf_input'] = $macros['csrf_input'];
$blocks['content'] ??= function($c) use (&$blocks) {
    $c['is_npc'] = ((truth($_v = ($c['character'] ?? null))) ? viewAttr(($c['character'] ?? null), 'is_npc') : $_v);
    echo '<a class="text-button back-link" href="/characters';
    echo escaped((truth(($c['character'] ?? null)) ? (viewString('/') . viewString(viewAttr(($c['character'] ?? null), 'id'))) : ''));
    echo '">';
    echo escaped($c['icon']('back'));
    echo 'Back to character';
    echo escaped((truth(!truth(($c['character'] ?? null))) ? 's' : null));
    echo '</a><div class="page-heading"><div><span class="overline">A CHARACTER OF YOUR OWN</span><h1>';
    echo escaped((truth(($c['is_npc'] ?? null)) ? 'Edit NPC' : (truth(($c['character'] ?? null)) ? 'Edit character' : 'Create a character')));
    echo '</h1><p>Manage identity and notes';
    if (truth(!truth(($c['is_npc'] ?? null)))) {
        echo ' and campaign assignment';
    }
    echo '. Use Edit creation sheet for a saved wizard sheet.</p></div></div><section class="card padded narrow"><form method="post" action="/characters';
    echo escaped((truth(($c['character'] ?? null)) ? (viewString('/') . viewString(viewAttr(($c['character'] ?? null), 'id'))) : ''));
    echo '" class="stack">';
    echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
    if (truth(($c['character'] ?? null))) {
        echo '<input type="hidden" name="version" value="';
        echo escaped(viewAttr(($c['character'] ?? null), 'version'));
        echo '">';
    }
    echo '<div class="form-grid">';
    echo escaped($c['field']('Character name', 'name', (truth(($c['character'] ?? null)) ? viewAttr(($c['character'] ?? null), 'name') : ''), required: true, attrs: 'maxlength="150"'));
    echo escaped($c['field']('Ancestry / race', 'ancestry', (truth(($c['character'] ?? null)) ? viewAttr(($c['character'] ?? null), 'ancestry') : ''), attrs: (viewString('maxlength="100"') . viewString((truth(((truth($_v = ($c['character'] ?? null))) ? viewAttr(($c['character'] ?? null), 'sheet_data') : $_v)) ? ' readonly' : '')))));
    echo escaped($c['field']('Class', 'class_name', (truth(($c['character'] ?? null)) ? viewAttr(($c['character'] ?? null), 'class_name') : ''), attrs: (viewString('maxlength="100"') . viewString((truth(((truth($_v = ($c['character'] ?? null))) ? ((truth($_v = viewAttr(($c['character'] ?? null), 'sheet_data'))) ? $_v : method(((truth($_v = viewAttr(($c['character'] ?? null), 'play_data'))) ? $_v : new Bag([])), 'get', 'class_levels')) : $_v)) ? ' readonly' : '')))));
    echo escaped($c['field']('Level', 'level', (truth(($c['character'] ?? null)) ? viewAttr(($c['character'] ?? null), 'level') : 1), 'number', true, attrs: 'min="1" max="20" readonly'));
    if (truth(!truth(($c['is_npc'] ?? null)))) {
        echo '<label class="field"><span>Campaign</span><select name="campaign_id"><option value="">No campaign</option>';
        $old2 = $c; $items2 = seq(($c['campaigns'] ?? null));
        foreach (array_values($items2) as $i2 => $c['campaign']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<option value="';
            echo escaped(viewAttr(($c['campaign'] ?? null), 'id'));
            echo '" ';
            echo escaped((truth(((truth($_v = ($c['character'] ?? null))) ? (op('Eq', viewAttr(($c['character'] ?? null), 'campaign_id'), viewAttr(($c['campaign'] ?? null), 'id'))) : $_v)) ? 'selected' : null));
            echo '>';
            echo escaped(viewAttr(($c['campaign'] ?? null), 'name'));
            echo '</option>';
        }
        $c = $old2;
        echo '</select><span class="secondary-text">Only the owner or an Admin can move an existing character between campaigns.</span></label>';
        if (truth(((truth($_v = (op('Eq', viewAttr(($c['user'] ?? null), 'role'), 'admin')))) ? ($c['character'] ?? null) : $_v))) {
            echo '<label class="field"><span>Character owner</span><select name="owner_id">';
            $old3 = $c; $items3 = seq(($c['owners'] ?? null));
            foreach (array_values($items3) as $i3 => $c['owner']) {
                $c["loop"] = (object)["index0"=>$i3,"index"=>$i3+1,"first"=>$i3===0,"last"=>$i3+1===count($items3)];
                echo '<option value="';
                echo escaped(viewAttr(($c['owner'] ?? null), 'id'));
                echo '" ';
                echo escaped((truth(((truth($_v = ((truth($_v = ($c['character'] ?? null))) ? (op('Eq', viewAttr(($c['character'] ?? null), 'owner_id'), viewAttr(($c['owner'] ?? null), 'id'))) : $_v))) ? $_v : ((truth($_v = !truth(($c['character'] ?? null)))) ? (op('Eq', viewAttr(($c['owner'] ?? null), 'id'), viewAttr(($c['user'] ?? null), 'id'))) : $_v))) ? 'selected' : null));
                echo '>';
                echo escaped(viewAttr(($c['owner'] ?? null), 'name'));
                echo '</option>';
            }
            $c = $old3;
            echo '</select><span class="secondary-text">Admins can transfer an existing character to another owner.</span></label>';
        }
    }
    echo '</div>';
    echo escaped($c['area']('Character notes', 'notes', (truth(($c['character'] ?? null)) ? viewAttr(($c['character'] ?? null), 'notes') : '')));
    echo '<div class="form-actions"><a class="button" href="/characters';
    echo escaped((truth(($c['is_npc'] ?? null)) ? (viewString('/') . viewString(viewAttr(($c['character'] ?? null), 'id'))) : ''));
    echo '">Cancel</a><button class="button primary">';
    echo escaped($c['icon']('check'));
    echo escaped((truth(($c['is_npc'] ?? null)) ? 'Save NPC' : (truth(($c['character'] ?? null)) ? 'Save character' : 'Create character')));
    echo '</button></div></form></section>';
};
viewFile('base.html', $c, $blocks);
