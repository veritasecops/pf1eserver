<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['csrf_input'] = $macros['csrf_input'];
$c['role_badge'] = $macros['role_badge'];
echo '
<!doctype html><html lang="en" data-base-path="' . escaped(sitePrefix()) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#3b100c"><meta name="description" content="Pathkeeper, your Pathfinder First Edition campaign workspace."><title>';
echo escaped(($c['title'] ?? null));
echo ' · Pathkeeper</title><link rel="icon" href="/static/mark.svg"><link rel="stylesheet" href="/static/style.css?v=campaign-character-dialog">';
if (isset($blocks['extra_head'])) { $blocks['extra_head']($c); } else {
}
echo '<link rel="stylesheet" href="/static/medieval.css?v=campaign-card-banners"><link rel="stylesheet" href="/static/dropdown.css?v=20261105"><script src="/static/dropdown.js?v=20261105" defer></script><script src="/static/app.js?v=campaign-character-dialog" defer></script>';
if (truth(($c['user'] ?? null))) {
    echo '<link rel="stylesheet" href="/static/aon-sources.css?v=1"><script src="/static/aon-sources.js?v=2" defer></script><link rel="stylesheet" href="/static/character-dice.css?v=floating-sheet-tools"><script src="/static/dice-tray.js?v=tray-rebounds" defer></script><script src="/static/character-dice.js?v=20261105-global" defer></script>';
}
if (($c['user']->role??'')==='admin' && str_starts_with($c['path'],'/rulebooks')) echo '<script type="module" src="/static/books/prepare.js?v=task-cleanup"></script>';
echo '</head><body>
';
if (truth(($c['user'] ?? null))) {
    echo '
<div class="app-layout"><aside class="sidebar" id="sidebar"><a class="brand" href="/"><img src="/static/mark.svg" width="36" height="36" alt=""><span><strong>Pathkeeper</strong><span class="secondary-text">PATHFINDER · FIRST EDITION</span></span></a><div class="nav-section">YOUR WORKSPACE</div><nav aria-label="Main navigation"><a class="nav-link ';
    echo escaped((truth((op('Eq', ($c['path'] ?? null), '/'))) ? 'selected' : null));
    echo '" href="/">';
    echo escaped($c['icon']('home'));
    echo 'Overview</a><a class="nav-link ';
    echo escaped((truth(method(($c['path'] ?? null), 'startswith', '/characters')) ? 'selected' : null));
    echo '" href="/characters">';
    echo escaped($c['icon']('user'));
    echo 'Characters</a><a class="nav-link ';
    echo escaped((truth(((truth($_v = method(($c['path'] ?? null), 'startswith', '/campaigns'))) ? $_v : method(($c['path'] ?? null), 'startswith', '/join'))) ? 'selected' : null));
    echo '" href="/campaigns">';
    echo escaped($c['icon']('flag'));
    echo 'Campaigns</a><a class="nav-link ';
    echo escaped((truth(method(($c['path'] ?? null), 'startswith', '/rulebooks')) ? 'selected' : null));
    echo '" href="/rulebooks">';
    echo escaped($c['icon']('book'));
    echo 'Rulebooks</a>';
    if (truth((op('Eq', viewAttr(($c['user'] ?? null), 'role'), 'admin')))) {
        echo '<div class="nav-section">MANAGEMENT</div><a class="nav-link ';
        echo escaped((truth(((truth($_v = method(($c['path'] ?? null), 'startswith', '/administration'))) ? !truth(method(($c['path'] ?? null), 'endswith', '/audit')) : $_v)) ? 'selected' : null));
        echo '" href="/administration">';
        echo escaped($c['icon']('users'));
        echo 'Administration</a><a class="nav-link ';
        echo escaped((truth(method(($c['path'] ?? null), 'endswith', '/audit')) ? 'selected' : null));
        echo '" href="/administration/audit">';
        echo escaped($c['icon']('activity'));
        echo 'Activity log</a>';
    }
    echo '<div class="nav-section">YOUR ACCOUNT</div><a class="nav-link ';
    echo escaped((truth((op('Eq', ($c['path'] ?? null), '/account'))) ? 'selected' : null));
    echo '" href="/account">';
    echo escaped($c['icon']('user'));
    echo 'My profile</a><a class="nav-link ';
    echo escaped((truth(((truth($_v = method(($c['path'] ?? null), 'startswith', '/account/security'))) ? $_v : (op('Eq', ($c['path'] ?? null), '/account/password')))) ? 'selected' : null));
    echo '" href="/account/security">';
    echo escaped($c['icon']('shield'));
    echo 'Account security</a></nav><div class="sidebar-bottom"><a class="nav-link" href="/help">';
    echo escaped($c['icon']('help'));
    echo 'Help & guides</a><a class="sidebar-profile" href="/account"><span class="avatar">';
    echo escaped(viewFilter('initials', viewAttr(($c['user'] ?? null), 'name')));
    echo '</span><span><strong>';
    echo escaped(viewAttr(($c['user'] ?? null), 'name'));
    echo '</strong><span class="secondary-text">';
    echo escaped(viewAttr(($c['roles'] ?? null), viewAttr(($c['user'] ?? null), 'role')));
    echo '</span></span></a><div class="build-tag">PATHFINDER 1E · FOUNDATION 0.2</div></div></aside><div class="main-layout"><header class="topbar"><div class="row"><button class="icon-button mobile-menu" data-toggle-menu aria-label="Open navigation">';
    echo escaped($c['icon']('menu'));
    echo '</button><span class="breadcrumb">Workspace <span>›</span> <strong>';
    echo escaped(($c['title'] ?? null));
    echo '</strong></span></div><div class="row">';
    echo escaped($c['role_badge'](viewAttr(($c['user'] ?? null), 'role')));
    echo '<a class="icon-button" href="/account/security" aria-label="Account security" title="Account security">';
    echo escaped($c['icon']('shield'));
    echo '</a><form method="post" action="/logout">';
    echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
    echo '<button class="icon-button" title="Sign out" aria-label="Sign out">';
    echo escaped($c['icon']('logout'));
    echo '</button></form></div></header><main class="content" id="main-content">';
    if (truth(($c['limited'] ?? null))) {
        echo '<div class="notice">';
        echo escaped($c['icon']('shield'));
        if (truth(viewAttr(($c['user'] ?? null), 'must_change_password'))) {
            echo 'Change your temporary password to continue.';
        } elseif (truth(((truth($_v = viewAttr(($c['user'] ?? null), 'totp_required'))) ? !truth(viewAttr(($c['user'] ?? null), 'totp_enabled')) : $_v))) {
            echo 'Set up your authenticator to finish securing this account.';
        } else {
            echo 'Verify your email address to continue.';
        }
        echo '</div>';
    }
    if (truth(($c['flash'] ?? null))) {
        echo '<div class="flash ';
        echo escaped(viewAttr(($c['flash'] ?? null), 'kind'));
        echo '" role="status">';
        echo escaped($c['icon']('check'));
        echo escaped(viewAttr(($c['flash'] ?? null), 'message'));
        echo '</div>';
    }
    if (isset($blocks['content'])) { $blocks['content']($c); } else {
    }
    echo '</main></div></div>
';
} else {
    echo '
';
    if (isset($blocks['public_content'])) { $blocks['public_content']($c); } else {
        echo '<header class="public-header"><a class="brand dark-text" href="/"><img src="/static/mark.svg" width="34" height="34" alt=""><strong>Pathkeeper</strong></a><a class="button" href="/login">Sign in ';
        echo escaped($c['icon']('arrow'));
        echo '</a></header><main class="public-content">';
        if (isset($blocks['public_main'])) { $blocks['public_main']($c); } else {
        }
        echo '</main>';
    }
    echo '
';
}
echo '
';
if (truth(($c['user'] ?? null))) {
    echo '
<div class="floating-sheet-tools" role="group" aria-label="Quick tools">
  ';
    if (isset($blocks['floating_sheet_tools'])) { $blocks['floating_sheet_tools']($c); } else {
    }
    echo '
  ';
    viewFile('dice_launcher.html', $c);
    echo '
</div>
';
    viewFile('character_dice.html', $c);
    echo '
';
}
echo '
<div class="toast" id="toast" role="status" hidden></div>';
if (isset($blocks['page_scripts'])) { $blocks['page_scripts']($c); } else {
}
echo '</body></html>';
