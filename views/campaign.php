<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['empty'] = $macros['empty'];
$c['field'] = $macros['field'];
$c['csrf_input'] = $macros['csrf_input'];
$c['role_badge'] = $macros['role_badge'];
$blocks['extra_head'] ??= function($c) use (&$blocks) {
    echo '<link rel="stylesheet" href="/static/character-portrait.css?v=campaign-banner">';
    if (truth(($c['manage'] ?? null))) {
        echo '<link rel="stylesheet" href="/static/monsters.css?v=3">';
    }
};
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '<a class="text-button back-link" href="/campaigns">';
    echo escaped($c['icon']('back'));
    echo 'All campaigns</a><header class="campaign-hero">
<img class="character-sheet-background campaign-banner-image" data-campaign-banner src="';
    echo escaped(($c['banner_url'] ?? null));
    echo '" alt="">
<div class="campaign-hero-copy"><span class="overline">';
    echo escaped(((truth($_v = viewAttr(($c['campaign'] ?? null), 'setting'))) ? $_v : 'A WORLD OF YOUR OWN'));
    echo '</span><h1>';
    echo escaped(viewAttr(($c['campaign'] ?? null), 'name'));
    echo '</h1><p>';
    echo escaped(((truth($_v = viewAttr(($c['campaign'] ?? null), 'description'))) ? $_v : 'Your story is waiting to be written.'));
    echo '</p><span class="badge">Game Master: ';
    echo escaped(viewAttr(($c['owner'] ?? null), 'name'));
    echo '</span> <span class="badge">';
    echo escaped(viewFilter('capitalize', viewAttr(($c['campaign'] ?? null), 'xp_speed')));
    echo ' XP advancement</span></div>';
    if (truth(($c['manage'] ?? null))) {
        echo '
<div class="campaign-hero-actions">
  <a class="button" href="/campaigns/';
        echo escaped(viewAttr(($c['campaign'] ?? null), 'id'));
        echo '/edit">';
        echo escaped($c['icon']('edit'));
        echo 'Edit campaign</a>
  <div class="campaign-banner-controls" data-portrait-editor data-image-kind="campaign-banner" data-status-id="campaign-banner-status" data-maximum-side="1600" data-endpoint="/campaigns/';
        echo escaped(viewAttr(($c['campaign'] ?? null), 'id'));
        echo '/banner" data-csrf="';
        echo escaped(($c['csrf'] ?? null));
        echo '">
    <label class="button header-background-picker">';
        echo escaped($c['icon']('edit'));
        echo 'Change banner<input type="file" accept="image/jpeg,image/png,image/webp" aria-label="Change campaign banner"></label>
    <button class="button" type="button" data-portrait-remove';
        if (truth((op('Eq', ($c['banner_url'] ?? null), ($c['default_banner_url'] ?? null))))) {
            echo ' hidden';
        }
        echo '>Use default banner</button>
  </div>
</div>
';
    }
    echo '
</header>
';
    if (truth(($c['manage'] ?? null))) {
        echo '<p id="campaign-banner-status" class="character-portrait-status" role="status" hidden></p>';
    }
    echo '
<div class="detail-grid"><div class="stack"><section class="card"><div class="card-heading"><div><h2>Characters</h2><p>';
    echo escaped((truth(($c['manage'] ?? null)) ? 'Characters you can manage in this campaign.' : 'Your characters assigned to this campaign.'));
    echo '</p></div><button class="button small" type="button" aria-haspopup="dialog" aria-controls="campaign-character-dialog" data-open-dialog="campaign-character-dialog">';
    echo escaped($c['icon']('plus'));
    echo 'Add character</button></div>';
    viewFile('campaign_character_dialog.html', $c);
    if (truth(($c['characters'] ?? null))) {
        $old2 = $c; $items2 = seq(($c['characters'] ?? null));
        foreach (array_values($items2) as $i2 => [$c['character'], $c['owner_name']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<div class="list-row"><a class="row grow" href="/characters/';
            echo escaped(viewAttr(($c['character'] ?? null), 'id'));
            echo '"><span class="avatar">';
            echo escaped(viewFilter('initials', viewAttr(($c['character'] ?? null), 'name')));
            echo '</span><div class="grow"><strong>';
            echo escaped(viewAttr(($c['character'] ?? null), 'name'));
            echo '</strong><span class="secondary-text">';
            echo escaped(((truth($_v = viewAttr(($c['character'] ?? null), 'class_name'))) ? $_v : 'Adventurer'));
            echo ' ';
            echo escaped(viewAttr(($c['character'] ?? null), 'level'));
            echo ' · ';
            echo escaped(($c['owner_name'] ?? null));
            echo '</span></div>';
            echo escaped($c['icon']('arrow'));
            echo '</a>';
            if ($c['manage']) {
                $id = $c['character']->id;
                $name = escaped($c['character']->name);
                $campaignId = $c['campaign']->id;
                $ownerCharacter = $c['character']->owner_id === $c['campaign']->owner_id;
                echo '<button class="button small danger" type="button" aria-haspopup="dialog" aria-controls="remove-'.$id.'" data-open-dialog="remove-'.$id.'" aria-label="Remove '.$name.' from campaign">Remove</button>';
                echo '<dialog class="campaign-character-dialog card padded" id="remove-'.$id.'" aria-labelledby="remove-title-'.$id.'">
                    <h2 id="remove-title-'.$id.'">Remove '.$name.' from the campaign?</h2>
                    <p class="hint">The character stays in the owner’s account with all earned XP.</p>';
                if (!$ownerCharacter) {
                    echo '<p class="hint">This revokes '.escaped($c['owner_name']).'’s invitations to this campaign. If this is their last character here, it also removes their membership.</p>';
                }
                echo '<form method="post" class="form-actions" action="/campaigns/'.$campaignId.'/characters/'.$id.'/remove">';
                echo escaped($c['csrf_input']($c['csrf']));
                echo '<button class="button" form="cancel-remove-'.$id.'" autofocus>Cancel</button>
                    <button class="button danger" type="submit">'.($ownerCharacter ? 'Remove character' : 'Remove and revoke').'</button>
                    </form><form method="dialog" id="cancel-remove-'.$id.'"></form></dialog>';
            }
            echo '</div>';
        }
        $c = $old2;
    } else {
        echo escaped($c['empty']('Gather your party.', 'Assign a character to this campaign to see it here.', 'user'));
    }
    echo '</section>
';
    if (truth(($c['manage'] ?? null))) {
        echo '
';
        viewFile('campaign_npcs.html', $c);
        echo '
';
        viewFile('campaign_monsters.html', $c);
        echo '
';
    }
    echo '
<section class="card"><div class="card-heading"><h2>Joined members <span class="count">';
    echo escaped(viewFilter('length', ($c['members'] ?? null)));
    echo '</span></h2></div>';
    $old1 = $c; $items1 = seq(($c['members'] ?? null));
    foreach (array_values($items1) as $i1 => [$c['member'], $c['joined_at']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<div class="list-row"><span class="avatar">';
        echo escaped(viewFilter('initials', viewAttr(($c['member'] ?? null), 'name')));
        echo '</span><div class="grow"><strong>';
        echo escaped(viewAttr(($c['member'] ?? null), 'name'));
        echo '</strong><span class="secondary-text">';
        echo escaped((truth(($c['manage'] ?? null)) ? viewAttr(($c['member'] ?? null), 'email') : viewAttr(($c['roles'] ?? null), viewAttr(($c['member'] ?? null), 'role'))));
        echo '</span></div>';
        if (truth(($c['manage'] ?? null))) {
            echo '<form method="post" action="/campaigns/';
            echo escaped(viewAttr(($c['campaign'] ?? null), 'id'));
            echo '/members/';
            echo escaped(viewAttr(($c['member'] ?? null), 'id'));
            echo '/remove">';
            echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
            echo '<button class="button small">Remove</button></form>';
        }
        echo '</div>';
    }
    $c = $old1;
    if (!$items1) {
        echo escaped($c['empty']('Invite your first player.', 'Joined members will appear here.', 'users'));
    }
    echo '</section>';
    if (truth(($c['manage'] ?? null))) {
        echo '<section class="card"><div class="card-heading"><h2>Invitations</h2><span class="muted small">Latest 50</span></div>';
        $old2 = $c; $items2 = seq(($c['invitations'] ?? null));
        foreach (array_values($items2) as $i2 => $c['invitation']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<div class="list-row"><span class="mini-icon">';
            echo escaped($c['icon']('mail'));
            echo '</span><div class="grow"><strong>';
            echo escaped(viewAttr(($c['invitation'] ?? null), 'email'));
            echo '</strong><span class="secondary-text">Expires ';
            echo escaped(viewFilter('date', viewAttr(($c['invitation'] ?? null), 'expires_at')));
            echo '</span></div><span class="badge ';
            $invite = $c['invitation'];
            echo $invite->accepted_at && !$invite->revoked ? 'green' : '';
            echo '">';
            echo $invite->revoked ? 'Revoked' : ($invite->accepted_at ? 'Accepted' : ($invite->expires_at <= $c['now'] ? 'Expired' : 'Pending'));
            echo '</span>';
            if (truth(((truth($_v = ((truth($_v = !truth(viewAttr(($c['invitation'] ?? null), 'revoked')))) ? !truth(viewAttr(($c['invitation'] ?? null), 'accepted_at')) : $_v))) ? (op('Gt', viewAttr(($c['invitation'] ?? null), 'expires_at'), ($c['now'] ?? null))) : $_v))) {
                echo '<form method="post" action="/invitations/';
                echo escaped(viewAttr(($c['invitation'] ?? null), 'id'));
                echo '/revoke">';
                echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
                echo '<button class="button small">Revoke</button></form>';
            }
            echo '</div>';
        }
        $c = $old2;
        if (!$items2) {
            echo '<p class="muted padded">No invitations have been created.</p>';
        }
        echo '</section>';
    }
    echo '</div><aside class="stack top-aligned">';
    if (truth(($c['manage'] ?? null))) {
        echo '<section class="card padded"><span class="large-icon">';
        echo escaped($c['icon']('mail'));
        echo '</span><h2>Make room at your table.</h2><p class="hint">Create a personal invitation for the player\'s account email. Each link works once and expires after seven days.</p><form method="post" action="/campaigns/';
        echo escaped(viewAttr(($c['campaign'] ?? null), 'id'));
        echo '/invitations" class="stack">';
        echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
        echo escaped($c['field']('Player’s email address', 'email', type: 'email', required: true));
        echo '<button class="button primary">';
        echo escaped($c['icon']('plus'));
        echo 'Create invitation</button></form><p class="hint">Share the generated link yourself. An Admin creates the account if the player does not have one yet.</p></section>';
    }
    echo '<section class="card padded"><h3>Campaign access</h3><p class="hint">Characters stay owned by their users. A Game Master can manage joined members\' characters only while those characters are assigned to this campaign.</p><a class="text-button" href="/help/invitations">Invitation guide ';
    echo escaped($c['icon']('arrow'));
    echo '</a></section></aside></div>';
};
$blocks['page_scripts'] ??= function($c) use (&$blocks) {
    if (truth(($c['manage'] ?? null))) {
        echo '<script src="/static/character-portrait.js?v=campaign-banner" defer></script>';
    }
};
viewFile('base.html', $c, $blocks);
