<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['empty'] = $macros['empty'];
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '<div class="page-heading"><div><span class="overline">THE WORLDS YOU SHARE</span><h1>Campaigns</h1><p>';
    echo escaped((truth((op('Eq', viewAttr(($c['user'] ?? null), 'role'), 'admin'))) ? 'All campaigns on this instance.' : 'Campaigns you run or have joined.'));
    echo '</p></div>';
    if (truth((op('NotEq', viewAttr(($c['user'] ?? null), 'role'), 'player')))) {
        echo '<a class="button primary" href="/campaigns/new">';
        echo escaped($c['icon']('plus'));
        echo 'Create campaign</a>';
    }
    echo '</div>';
    if (truth(($c['campaigns'] ?? null))) {
        echo '<div class="three-grid">';
        $old2 = $c; $items2 = seq(($c['campaigns'] ?? null));
        foreach (array_values($items2) as $i2 => [$c['campaign'], $c['owner_name'], $c['has_banner']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<a class="card campaign-card" href="/campaigns/';
            echo escaped(viewAttr(($c['campaign'] ?? null), 'id'));
            echo '">';
            $c['cover_role'] = (truth((op('Eq', viewAttr(($c['campaign'] ?? null), 'owner_id'), viewAttr(($c['user'] ?? null), 'id')))) ? 'Owner' : (truth((op('Eq', viewAttr(($c['user'] ?? null), 'role'), 'admin'))) ? 'Admin access' : 'Joined'));
            viewFile('campaign_cover.html', $c);
            echo '<div class="card-body"><h3>';
            echo escaped(viewAttr(($c['campaign'] ?? null), 'name'));
            echo '</h3><p>';
            echo escaped(((truth($_v = viewAttr(($c['campaign'] ?? null), 'description'))) ? $_v : 'Your next adventure starts here.'));
            echo '</p><footer><span>';
            echo escaped(((truth($_v = viewAttr(($c['campaign'] ?? null), 'setting'))) ? $_v : 'Setting to be discovered'));
            echo '<span class="secondary-text">Game Master: ';
            echo escaped(($c['owner_name'] ?? null));
            echo '</span></span>';
            echo escaped($c['icon']('arrow'));
            echo '</footer></div></a>';
        }
        $c = $old2;
        echo '</div>';
    } else {
        echo '<section class="card">';
        echo escaped($c['empty']('Find your next adventure.', 'Game Masters can create campaigns. Players join through a personal invitation link.'));
        echo '</section>';
    }
    echo '<div class="inline-note">';
    echo escaped($c['icon']('mail'));
    echo 'Invitations are tied to your account\'s email. Open the link shared by your Game Master, sign in, and accept it.</div>';
};
viewFile('base.html', $c, $blocks);
