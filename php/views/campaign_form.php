<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['field'] = $macros['field'];
$c['area'] = $macros['area'];
$c['csrf_input'] = $macros['csrf_input'];
$macros = viewFile('campaign_character_picker.html', $c, [], true);
$c['character_picker'] = $macros['character_picker'];
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '<a class="text-button back-link" href="/campaigns';
    echo escaped((truth(($c['campaign'] ?? null)) ? (viewString('/') . viewString(viewAttr(($c['campaign'] ?? null), 'id'))) : ''));
    echo '">';
    echo escaped($c['icon']('back'));
    echo 'Back to campaign';
    echo escaped((truth(!truth(($c['campaign'] ?? null))) ? 's' : null));
    echo '</a><div class="page-heading"><div><span class="overline">SHAPE YOUR WORLD</span><h1>';
    echo escaped((truth(($c['campaign'] ?? null)) ? 'Edit campaign' : 'Create a campaign'));
    echo '</h1><p>A place for your party and the stories you will tell.</p></div></div><section class="card padded narrow"><form method="post" action="/campaigns';
    echo escaped((truth(($c['campaign'] ?? null)) ? (viewString('/') . viewString(viewAttr(($c['campaign'] ?? null), 'id'))) : ''));
    echo '" class="stack">';
    echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
    if (truth(($c['campaign'] ?? null))) {
        echo '<input type="hidden" name="version" value="';
        echo escaped(viewAttr(($c['campaign'] ?? null), 'version'));
        echo '">';
    }
    echo escaped($c['field']('Campaign name', 'name', (truth(($c['campaign'] ?? null)) ? viewAttr(($c['campaign'] ?? null), 'name') : ''), required: true, attrs: 'maxlength="150"'));
    echo escaped($c['field']('Setting / world', 'setting', (truth(($c['campaign'] ?? null)) ? viewAttr(($c['campaign'] ?? null), 'setting') : ''), attrs: 'maxlength="150"'));
    echo escaped($c['area']('Description', 'description', (truth(($c['campaign'] ?? null)) ? viewAttr(($c['campaign'] ?? null), 'description') : '')));
    echo '<label class="field"><span>XP advancement speed</span><select name="xp_speed" required>';
    $old1 = $c; $items1 = seq(($c['xp_tracks'] ?? null));
    foreach (array_values($items1) as $i1 => $c['speed']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<option value="';
        echo escaped(($c['speed'] ?? null));
        echo '"';
        if (truth((op('Eq', ($c['speed'] ?? null), (truth(($c['campaign'] ?? null)) ? viewAttr(($c['campaign'] ?? null), 'xp_speed') : 'slow'))))) {
            echo ' selected';
        }
        echo '>';
        echo escaped(viewFilter('capitalize', ($c['speed'] ?? null)));
        echo '</option>';
    }
    $c = $old1;
    echo '</select><span class="secondary-text">This determines how much XP characters need to reach each level.</span></label>';
    if (truth((op('Eq', viewAttr(($c['user'] ?? null), 'role'), 'admin')))) {
        echo '<label class="field"><span>Campaign owner</span><select name="owner_id" required>';
        $old2 = $c; $items2 = seq(($c['owners'] ?? null));
        foreach (array_values($items2) as $i2 => $c['owner']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<option value="';
            echo escaped(viewAttr(($c['owner'] ?? null), 'id'));
            echo '" ';
            echo escaped((truth(((truth($_v = ((truth($_v = ($c['campaign'] ?? null))) ? (op('Eq', viewAttr(($c['campaign'] ?? null), 'owner_id'), viewAttr(($c['owner'] ?? null), 'id'))) : $_v))) ? $_v : ((truth($_v = !truth(($c['campaign'] ?? null)))) ? (op('Eq', viewAttr(($c['owner'] ?? null), 'id'), viewAttr(($c['user'] ?? null), 'id'))) : $_v))) ? 'selected' : null));
            echo '>';
            echo escaped(viewAttr(($c['owner'] ?? null), 'name'));
            echo ' · ';
            echo escaped(viewAttr(($c['roles'] ?? null), viewAttr(($c['owner'] ?? null), 'role')));
            echo '</option>';
        }
        $c = $old2;
        echo '</select><span class="secondary-text">Admins can transfer campaigns to an active Game Master or Admin.</span></label>';
    }
    if (truth(!truth(($c['campaign'] ?? null)))) {
        echo escaped($c['character_picker'](($c['character_options'] ?? null), optional: true));
    }
    echo '<div class="form-actions"><a class="button" href="/campaigns">Cancel</a><button class="button primary">';
    echo escaped($c['icon']('check'));
    echo escaped((truth(($c['campaign'] ?? null)) ? 'Save campaign' : 'Create campaign'));
    echo '</button></div></form></section>';
    if (truth(($c['campaign'] ?? null))) {
        echo '<section class="card padded narrow danger-card section-space"><h2>Delete campaign</h2><p class="hint">Permanently delete the campaign, its NPCs and NPC drafts, invitations, and memberships. Player characters stay with their owners and become unassigned.</p><form method="post" action="/campaigns/';
        echo escaped(viewAttr(($c['campaign'] ?? null), 'id'));
        echo '/delete" class="stack">';
        echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
        echo '<input type="hidden" name="version" value="';
        echo escaped(viewAttr(($c['campaign'] ?? null), 'version'));
        echo '">';
        echo escaped($c['field']('Type the campaign name to confirm', 'confirm_name', required: true));
        echo '<div class="form-actions"><button class="button danger">';
        echo escaped($c['icon']('trash'));
        echo 'Delete campaign</button></div></form></section>';
    }
};
viewFile('base.html', $c, $blocks);
