<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['empty'] = $macros['empty'];
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '<div class="page-heading"><div><span class="overline">INSTANCE ACTIVITY</span><h1>Activity log</h1><p>The latest 100 account, security, campaign, and character events.</p></div><a href="/administration" class="button">';
    echo escaped($c['icon']('users'));
    echo 'User directory</a></div>';
    viewFile('admin_tabs.html', $c);
    echo '<section class="card">';
    if (truth(($c['events'] ?? null))) {
        echo '<div class="table-scroll"><table><thead><tr><th>When (UTC)</th><th>Who</th><th>Event</th><th>Details</th></tr></thead><tbody>';
        $old2 = $c; $items2 = seq(($c['events'] ?? null));
        foreach (array_values($items2) as $i2 => [$c['event'], $c['name']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<tr><td class="nowrap muted">';
            echo escaped(method(viewAttr(($c['event'] ?? null), 'created_at'), 'strftime', '%b %d, %H:%M:%S'));
            echo '</td><td>';
            echo escaped(((truth($_v = ($c['name'] ?? null))) ? $_v : 'Server / removed account'));
            echo '</td><td><span class="badge">';
            echo escaped(viewAttr(($c['event'] ?? null), 'event'));
            echo '</span></td><td class="wrappable">';
            echo escaped(viewAttr(($c['event'] ?? null), 'detail'));
            echo '</td></tr>';
        }
        $c = $old2;
        echo '</tbody></table></div>';
    } else {
        echo escaped($c['empty']('No activity yet.', 'Account and campaign actions will appear here.', 'activity'));
    }
    echo '</section><p class="hint section-space">Passwords, authenticator secrets, recovery codes, and invitation tokens are never included in this log.</p>';
};
viewFile('base.html', $c, $blocks);
