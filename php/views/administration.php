<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['role_badge'] = $macros['role_badge'];
$c['empty'] = $macros['empty'];
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '<div class="page-heading"><div><span class="overline">YOUR TABLE, WELL MANAGED</span><h1>Administration</h1><p>Manage accounts, roles, and access to your Pathkeeper instance.</p></div><a class="button primary" href="/administration/users/new">';
    echo escaped($c['icon']('plus'));
    echo 'Create user</a></div>';
    viewFile('admin_tabs.html', $c);
    echo '<section class="card"><div class="card-heading"><div><h2>User directory <span class="count">';
    echo escaped(($c['total'] ?? null));
    echo '</span></h2><p>Account access and authentication at a glance.</p></div></div><form class="filter-bar" method="get"><label class="search-input">';
    echo escaped($c['icon']('search'));
    echo '<input name="q" value="';
    echo escaped(($c['search'] ?? null));
    echo '" placeholder="Search name or email" aria-label="Search users"></label><select name="role" aria-label="Filter by role"><option value="">All roles</option>';
    $old1 = $c; $items1 = seq(method(($c['roles'] ?? null), 'items'));
    foreach (array_values($items1) as $i1 => [$c['value'], $c['label']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<option value="';
        echo escaped(($c['value'] ?? null));
        echo '" ';
        echo escaped((truth((op('Eq', ($c['role_filter'] ?? null), ($c['value'] ?? null)))) ? 'selected' : null));
        echo '>';
        echo escaped(($c['label'] ?? null));
        echo '</option>';
    }
    $c = $old1;
    echo '</select><select name="status" aria-label="Filter by status"><option value="">All accounts</option><option value="active" ';
    echo escaped((truth((op('Eq', ($c['status_filter'] ?? null), 'active'))) ? 'selected' : null));
    echo '>Active</option><option value="disabled" ';
    echo escaped((truth((op('Eq', ($c['status_filter'] ?? null), 'disabled'))) ? 'selected' : null));
    echo '>Disabled</option></select><button class="button">Filter</button>';
    if (truth(((truth($_v = ((truth($_v = ($c['search'] ?? null))) ? $_v : ($c['role_filter'] ?? null)))) ? $_v : ($c['status_filter'] ?? null)))) {
        echo '<a class="text-button" href="/administration">Clear</a>';
    }
    echo '</form>';
    if (truth(($c['users'] ?? null))) {
        echo '<div class="table-scroll"><table><thead><tr><th>User</th><th>Role</th><th>Status</th><th>Two-factor</th><th>Last sign-in</th><th></th></tr></thead><tbody>';
        $old2 = $c; $items2 = seq(($c['users'] ?? null));
        foreach (array_values($items2) as $i2 => $c['account']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<tr><td><div class="row"><span class="avatar">';
            echo escaped(viewFilter('initials', viewAttr(($c['account'] ?? null), 'name')));
            echo '</span><div><strong>';
            echo escaped(viewAttr(($c['account'] ?? null), 'name'));
            if (truth((op('Eq', viewAttr(($c['account'] ?? null), 'id'), viewAttr(($c['user'] ?? null), 'id'))))) {
                echo ' <span class="subtle">(you)</span>';
            }
            echo '</strong><span class="secondary-text">';
            echo escaped(viewAttr(($c['account'] ?? null), 'email'));
            echo '</span></div></div></td><td>';
            echo escaped($c['role_badge'](viewAttr(($c['account'] ?? null), 'role')));
            echo '</td><td><span class="status ';
            echo escaped((truth(viewAttr(($c['account'] ?? null), 'active')) ? 'active' : 'disabled'));
            echo '"><i></i>';
            echo escaped((truth(viewAttr(($c['account'] ?? null), 'active')) ? 'Active' : 'Disabled'));
            echo '</span></td><td><span class="mfa-status ';
            echo escaped((truth(viewAttr(($c['account'] ?? null), 'totp_enabled')) ? 'enabled' : null));
            echo '">';
            echo escaped($c['icon']((truth(viewAttr(($c['account'] ?? null), 'totp_enabled')) ? 'shield' : 'lock')));
            echo escaped((truth(viewAttr(($c['account'] ?? null), 'totp_enabled')) ? 'Enabled' : (truth(viewAttr(($c['account'] ?? null), 'totp_required')) ? 'Required' : 'Not enabled')));
            echo '</span></td><td class="muted">';
            echo escaped(viewFilter('date', viewAttr(($c['account'] ?? null), 'last_login')));
            echo '</td><td><a class="button small" href="/administration/users/';
            echo escaped(viewAttr(($c['account'] ?? null), 'id'));
            echo '">Manage ';
            echo escaped($c['icon']('edit'));
            echo '</a></td></tr>';
        }
        $c = $old2;
        echo '</tbody></table></div>';
    } else {
        echo escaped($c['empty']('No matching users.', 'Try another name, email, role, or status.', 'search'));
    }
    echo '<div class="table-footer"><span>';
    echo escaped(($c['total'] ?? null));
    echo ' account';
    echo escaped((truth((op('NotEq', ($c['total'] ?? null), 1))) ? 's' : null));
    echo ' · Page ';
    echo escaped(($c['page'] ?? null));
    echo ' of ';
    echo escaped(($c['pages'] ?? null));
    echo '</span><div class="row">';
    if (truth((op('Gt', ($c['page'] ?? null), 1)))) {
        echo '<a class="button small" href="?q=';
        echo escaped(viewFilter('urlencode', ($c['search'] ?? null)));
        echo '&role=';
        echo escaped(($c['role_filter'] ?? null));
        echo '&status=';
        echo escaped(($c['status_filter'] ?? null));
        echo '&page=';
        echo escaped(op('Sub', ($c['page'] ?? null), 1));
        echo '">Previous</a>';
    }
    if (truth((op('Lt', ($c['page'] ?? null), ($c['pages'] ?? null))))) {
        echo '<a class="button small" href="?q=';
        echo escaped(viewFilter('urlencode', ($c['search'] ?? null)));
        echo '&role=';
        echo escaped(($c['role_filter'] ?? null));
        echo '&status=';
        echo escaped(($c['status_filter'] ?? null));
        echo '&page=';
        echo escaped(op('Add', ($c['page'] ?? null), 1));
        echo '">Next</a>';
    }
    echo '</div></div></section><div class="inline-note">';
    echo escaped($c['icon']('shield'));
    echo 'Disabling an account revokes its sessions immediately. The last active Admin is protected from deletion, disabling, or demotion.</div>';
};
viewFile('base.html', $c, $blocks);
