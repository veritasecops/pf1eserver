<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['empty'] = $macros['empty'];
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '<div class="page-heading adventure-heading"><div><span class="overline">WELCOME TO YOUR WORKSPACE</span><h1>Your next chapter awaits.</h1><p>Good to see you, ';
    echo escaped(viewAttr(method(viewAttr(($c['user'] ?? null), 'name'), 'split'), 0));
    echo '. Bring your people and your stories together.</p></div>';
    if (truth((op('Eq', viewAttr(($c['user'] ?? null), 'role'), 'admin')))) {
        echo '<a class="button primary" href="/administration">';
        echo escaped($c['icon']('users'));
        echo 'Manage users</a>';
    }
    echo '</div><div class="stat-grid">';
    $old1 = $c; $items1 = seq(pk_list([pk_list(['user', viewAttr(($c['counts'] ?? null), 'characters'), 'Characters you own', '/characters']), pk_list(['flag', viewAttr(($c['counts'] ?? null), 'campaigns'), 'Accessible campaigns', '/campaigns']), pk_list(['shield', viewAttr(($c['counts'] ?? null), 'managed'), 'Campaigns you run', '/campaigns']), pk_list(['users', viewAttr(($c['counts'] ?? null), 'accessible'), 'Characters you can manage', '/characters'])]));
    foreach (array_values($items1) as $i1 => [$c['symbol'], $c['value'], $c['label'], $c['href']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<a class="stat-card" href="';
        echo escaped(($c['href'] ?? null));
        echo '"><span class="stat-icon">';
        echo escaped($c['icon'](($c['symbol'] ?? null)));
        echo '</span><span><strong>';
        echo escaped(($c['value'] ?? null));
        echo '</strong><span class="secondary-text">';
        echo escaped(($c['label'] ?? null));
        echo '</span></span></a>';
    }
    $c = $old1;
    echo '</div><div class="section-heading"><div><h2>Your campaigns</h2><p>Your worlds, kept together.</p></div><a href="/campaigns" class="text-button">View campaigns ';
    echo escaped($c['icon']('arrow'));
    echo '</a></div>';
    if (truth(($c['campaigns'] ?? null))) {
        echo '<div class="three-grid">';
        $old2 = $c; $items2 = seq(($c['campaigns'] ?? null));
        foreach (array_values($items2) as $i2 => [$c['campaign'], $c['has_banner']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<a class="card campaign-card" href="/campaigns/';
            echo escaped(viewAttr(($c['campaign'] ?? null), 'id'));
            echo '">';
            $c['cover_role'] = (truth((op('Eq', viewAttr(($c['campaign'] ?? null), 'owner_id'), viewAttr(($c['user'] ?? null), 'id')))) ? 'Game Master' : (truth((op('Eq', viewAttr(($c['user'] ?? null), 'role'), 'admin'))) ? 'Admin access' : 'Member'));
            viewFile('campaign_cover.html', $c);
            echo '<div class="card-body"><h3>';
            echo escaped(viewAttr(($c['campaign'] ?? null), 'name'));
            echo '</h3><p>';
            echo escaped(((truth($_v = viewAttr(($c['campaign'] ?? null), 'description'))) ? $_v : 'A world ready for a new adventure.'));
            echo '</p><footer>';
            echo escaped(((truth($_v = viewAttr(($c['campaign'] ?? null), 'setting'))) ? $_v : 'A new world'));
            echo escaped($c['icon']('arrow'));
            echo '</footer></div></a>';
        }
        $c = $old2;
        echo '</div>';
    } else {
        echo '<section class="card">';
        echo escaped($c['empty']('A new world is waiting.', 'Create a campaign as a Game Master, or ask for an invitation from your table.'));
        if (truth((op('NotEq', viewAttr(($c['user'] ?? null), 'role'), 'player')))) {
            echo '<div class="empty-action"><a class="button primary" href="/campaigns/new">';
            echo escaped($c['icon']('plus'));
            echo 'Create campaign</a></div>';
        }
        echo '</section>';
    }
    echo '<div class="section-heading space-top"><div><h2>Your characters</h2><p>Every hero starts with a name.</p></div><a class="button" href="/characters/new">';
    echo escaped($c['icon']('plus'));
    echo 'Add character</a></div>';
    if (truth(($c['characters'] ?? null))) {
        echo '<div class="three-grid">';
        $old2 = $c; $items2 = seq(($c['characters'] ?? null));
        foreach (array_values($items2) as $i2 => $c['c']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<a class="card character-card" href="/characters/';
            echo escaped(viewAttr(($c['c'] ?? null), 'id'));
            echo '"><span class="avatar large">';
            echo escaped(viewFilter('initials', viewAttr(($c['c'] ?? null), 'name')));
            echo '</span><div><h3>';
            echo escaped(viewAttr(($c['c'] ?? null), 'name'));
            echo '</h3><p>';
            echo escaped(((truth($_v = viewAttr(($c['c'] ?? null), 'ancestry'))) ? $_v : 'Adventurer'));
            echo ' · ';
            echo escaped(((truth($_v = viewAttr(($c['c'] ?? null), 'class_name'))) ? $_v : 'Unassigned class'));
            echo '</p><span class="badge">Level ';
            echo escaped(viewAttr(($c['c'] ?? null), 'level'));
            echo '</span></div></a>';
        }
        $c = $old2;
        echo '</div>';
    } else {
        echo '<section class="card">';
        echo escaped($c['empty']('Who will you become?', 'Create a character, then assign them to a campaign you have joined.', 'user'));
        echo '</section>';
    }
    echo '<div class="foundation-note">';
    echo escaped($c['icon']('spark'));
    echo 'Build a first-level character with guided creation and visual dice, then bring the character to one of your campaigns.</div>';
};
viewFile('base.html', $c, $blocks);
