<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '<div class="page-heading"><div><span class="overline">ACCESS BY ROLE</span><h1>Roles & permissions</h1><p>Ownership and campaign membership determine access on every request.</p></div><a href="/administration" class="button">User directory ';
    echo escaped($c['icon']('arrow'));
    echo '</a></div>';
    viewFile('admin_tabs.html', $c);
    echo '<section class="card"><div class="table-scroll"><table><thead><tr><th>Action</th><th>Player</th><th>Game Master</th><th>Admin</th></tr></thead><tbody>';
    $old1 = $c; $items1 = seq(pk_list([pk_list(['Manage own characters', 'Full access', 'Full access', 'Full access']), pk_list(['Manage another user’s characters', 'No', 'Joined members, assigned to their own campaigns', 'All characters']), pk_list(['Create and manage campaigns', 'No', 'Own campaigns', 'All campaigns']), pk_list(['Join a campaign', 'By invitation', 'By invitation', 'Full access']), pk_list(['Create or revoke invitations', 'No', 'Own campaigns', 'All campaigns']), pk_list(['Create, edit, disable or delete users', 'No', 'No', 'Full access']), pk_list(['Assign global roles', 'No', 'No', 'Full access']), pk_list(['View activity log', 'No', 'No', 'Full access']), pk_list(['Authenticator enrollment', 'Optional unless required', 'Optional unless required', 'Required'])]));
    foreach (array_values($items1) as $i1 => [$c['label'], $c['player'], $c['gm'], $c['admin']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<tr><td>';
        echo escaped(($c['label'] ?? null));
        echo '</td><td>';
        echo escaped(($c['player'] ?? null));
        echo '</td><td>';
        echo escaped(($c['gm'] ?? null));
        echo '</td><td>';
        echo escaped(($c['admin'] ?? null));
        echo '</td></tr>';
    }
    $c = $old1;
    echo '</tbody></table></div></section><div class="inline-note">';
    echo escaped($c['icon']('shield'));
    echo 'A Game Master cannot access a joined player\'s standalone characters or characters in other campaigns. Removing membership immediately removes that campaign-based access.</div>';
};
viewFile('base.html', $c, $blocks);
