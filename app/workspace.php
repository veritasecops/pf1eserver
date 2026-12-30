<?php

function workspace__campaign_xp_speed($form, $default = 'slow') {
    $speed = method($form, 'get', 'xp_speed', $default);
    if (truth(((truth($_v = !truth(pk_isinstance($speed, 'str')))) ? $_v : op('NotIn', $speed, setting('advancement_XP_TRACKS'))))) {
        throw pk_HTTPException(422, 'Choose Slow, Medium, or Fast XP advancement.');
    }
    return $speed;
}

function workspace__campaigns_query($account) {
    $query = pk_select(model('Campaign'));
    if (truth(op('NotEq', attr($account, 'role'), 'admin'))) {
        $query = method($query, 'outerjoin', model('Membership'), pk_and_(op('Eq', attr(model('Membership'), 'campaign_id'), attr(model('Campaign'), 'id')), op('Eq', attr(model('Membership'), 'user_id'), attr($account, 'id'))));
        $query = method($query, 'where', pk_or_(op('Eq', attr(model('Campaign'), 'owner_id'), attr($account, 'id')), method(attr(model('Membership'), 'user_id'), 'is_not', null)));
    }
    return $query;
}

function workspace__characters_query($account) {
    $query = method(pk_select(model('Character')), 'where', method(attr(model('Character'), 'is_npc'), 'is_', false));
    if (truth(op('Eq', attr($account, 'role'), 'admin'))) {
        return $query;
    }
    if (truth(op('Eq', attr($account, 'role'), 'player'))) {
        return method($query, 'where', op('Eq', attr(model('Character'), 'owner_id'), attr($account, 'id')));
    }
    return method(method(method($query, 'outerjoin', model('Campaign'), op('Eq', attr(model('Campaign'), 'id'), attr(model('Character'), 'campaign_id'))), 'outerjoin', model('Membership'), pk_and_(op('Eq', attr(model('Membership'), 'campaign_id'), attr(model('Character'), 'campaign_id')), op('Eq', attr(model('Membership'), 'user_id'), attr(model('Character'), 'owner_id')))), 'where', pk_or_(op('Eq', attr(model('Character'), 'owner_id'), attr($account, 'id')), pk_and_(op('Eq', attr(model('Campaign'), 'owner_id'), attr($account, 'id')), method(attr(model('Membership'), 'user_id'), 'is_not', null))));
}

function workspace__verify_version($form, $record) {
    if (truth(op('NotEq', security__integer($form, 'version', 1, op('Sub', op('Pow', 2, 31), 1)), attr($record, 'version')))) {
        throw pk_HTTPException(409, 'This record has changed. Reload before saving again.');
    }
}

function workspace__home($request, $db = null) {
    $ctx = security__context($request, $db);
    $account = security__authenticated($ctx);
    $campaigns = method(method($db, 'execute', method(method(workspace__campaigns_query($account), 'add_columns', method(attr(model('Campaign'), 'banner'), 'is_not', null)), 'order_by', method(attr(model('Campaign'), 'id'), 'desc'))), 'all');
    $owned = pk_list(method($db, 'scalars', method(method(pk_select(model('Character')), 'where', op('Eq', attr(model('Character'), 'owner_id'), attr($account, 'id')), method(attr(model('Character'), 'is_npc'), 'is_', false)), 'order_by', attr(model('Character'), 'name'))));
    $accessible = method($db, 'scalar', method(pk_select(pk_func_count()), 'select_from', method(workspace__characters_query($account), 'subquery')));
    return ui__render($ctx, 'dashboard.html', ...['title' => 'Your workspace', 'campaigns' => sliceOf($campaigns, null, 6, null), 'characters' => sliceOf($owned, null, 6, null), 'counts' => mapping([['characters', pk_len($owned)], ['campaigns', pk_len($campaigns)], ['managed', pk_sum((function() use (&$account, &$campaigns) { $_out = new Bag([], 'list'); foreach (seq($campaigns) as [$c, $_]) { $_out[] = op('Eq', attr($c, 'owner_id'), attr($account, 'id')); } return $_out; })())], ['accessible', $accessible]])]);
}

function workspace__campaigns_page($request, $db = null) {
    $ctx = security__context($request, $db);
    $account = security__authenticated($ctx);
    $campaigns = method(method($db, 'execute', method(method(method(workspace__campaigns_query($account), 'add_columns', attr(model('User'), 'name'), method(attr(model('Campaign'), 'banner'), 'is_not', null)), 'join', model('User'), op('Eq', attr(model('User'), 'id'), attr(model('Campaign'), 'owner_id'))), 'order_by', method(attr(model('Campaign'), 'id'), 'desc'))), 'all');
    return ui__render($ctx, 'campaigns.html', ...['title' => 'Campaigns', 'campaigns' => $campaigns]);
}

function workspace__available_campaign_characters($account) {
    $query = method(pk_select(model('Character')), 'where', method(attr(model('Character'), 'campaign_id'), 'is_', null), method(attr(model('Character'), 'is_npc'), 'is_', false));
    if (truth(op('NotEq', attr($account, 'role'), 'admin'))) {
        $query = method($query, 'where', op('Eq', attr(model('Character'), 'owner_id'), attr($account, 'id')));
    }
    return $query;
}

function workspace__campaign_character_options($ctx) {
    return method(method(attr($ctx, 'db'), 'execute', method(method(method(workspace__available_campaign_characters(attr($ctx, 'user')), 'add_columns', attr(model('User'), 'name')), 'join', model('User'), op('Eq', attr(model('User'), 'id'), attr(model('Character'), 'owner_id'))), 'order_by', attr(model('Character'), 'name'), attr(model('Character'), 'id'))), 'all');
}

function workspace__assign_campaign_character($ctx, $campaign, $form) {
    $character_id = security__integer($form, 'character_id', 1, PHP_INT_MAX);
    $character = method(attr($ctx, 'db'), 'scalar', method(method(method(workspace__available_campaign_characters(attr($ctx, 'user')), 'where', op('Eq', attr(model('Character'), 'id'), $character_id)), 'with_for_update'), 'execution_options', ...['populate_existing' => true]));
    if (truth(($character === null))) {
        throw pk_HTTPException(422, 'Choose an available character that is unassigned to a campaign.');
    }
    advancement__preserve_xp($character, 'slow');
    $character->campaign_id = attr($campaign, 'id');
    if (truth(attr($character, 'sheet_data'))) {
        $character->sheet_data = mapping([attr($character, 'sheet_data'), ['input', mapping([at(attr($character, 'sheet_data'), 'input'), ['campaign_id', attr($campaign, 'id')]])]]);
    }
    security__audit(attr($ctx, 'db'), attr($ctx, 'user'), 'campaign.character_added', ('Added ' . fmt(attr($character, 'name'), null) . ' to ' . fmt(attr($campaign, 'name'), null) . '.'));
}

function workspace__campaign_new($request, $db = null) {
    $ctx = security__context($request, $db);
    $account = security__authenticated($ctx);
    if (truth(op('Eq', attr($account, 'role'), 'player'))) {
        throw pk_HTTPException(403, 'Only Game Masters and Admins can create campaigns.');
    }
    $owners = (truth(op('Eq', attr($account, 'role'), 'admin')) ? pk_list(method($db, 'scalars', method(method(pk_select(model('User')), 'where', method(attr(model('User'), 'role'), 'in_', new Bag(['gm', 'admin'], 'list')), method(attr(model('User'), 'active'), 'is_', true)), 'order_by', attr(model('User'), 'name')))) : new Bag([], 'list'));
    return ui__render($ctx, 'campaign_form.html', ...['title' => 'Create campaign', 'campaign' => null, 'owners' => $owners, 'xp_tracks' => setting('advancement_XP_TRACKS'), 'character_options' => workspace__campaign_character_options($ctx)]);
}

function workspace__campaign_create($request, $db = null) {
    $ctx = security__context($request, $db);
    $account = security__authenticated($ctx);
    if (truth(op('Eq', attr($account, 'role'), 'player'))) {
        throw pk_HTTPException(403, 'Only Game Masters and Admins can create campaigns.');
    }
    $form = security__read_form($ctx);
    $owner_id = (truth(op('Eq', attr($account, 'role'), 'admin')) ? security__integer($form, 'owner_id', 1, PHP_INT_MAX) : attr($account, 'id'));
    $owner = method($db, 'get', model('User'), $owner_id);
    if (truth(((truth($_v = !truth($owner))) ? $_v : ((truth($_v = !truth(attr($owner, 'active')))) ? $_v : op('NotIn', attr($owner, 'role'), new Bag(['gm', 'admin'], 'set')))))) {
        throw pk_HTTPException(422, 'Choose an active Game Master or Admin as owner.');
    }
    $campaign = recordOf('Campaign', ...['xp_speed' => workspace__campaign_xp_speed($form), 'owner_id' => $owner_id, 'name' => security__field($form, 'name'), 'description' => security__field($form, 'description', 20000, false), 'setting' => security__field($form, 'setting', 150, false)]);
    method($db, 'add', $campaign);
    if (truth(method($form, 'get', 'character_id'))) {
        method($db, 'flush');
        workspace__assign_campaign_character($ctx, $campaign, $form);
    }
    security__audit($db, $account, 'campaign.created', ('Created campaign ' . fmt(attr($campaign, 'name'), null) . '.'));
    pk_commit($db);
    return ui__redirect($ctx, ('/campaigns/' . fmt(attr($campaign, 'id'), null)), 'Campaign created. You can now invite players.');
}

function workspace__campaign_page($campaign_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $campaign = security__get_campaign($ctx, $campaign_id);
    $manage = security__can_manage_campaign(attr($ctx, 'user'), $campaign);
    $characters = method(method($db, 'execute', method(method(method(method(workspace__characters_query(attr($ctx, 'user')), 'where', op('Eq', attr(model('Character'), 'campaign_id'), $campaign_id)), 'add_columns', attr(model('User'), 'name')), 'join', model('User'), op('Eq', attr(model('User'), 'id'), attr(model('Character'), 'owner_id'))), 'order_by', attr(model('Character'), 'name'))), 'all');
    $members = method(method($db, 'execute', method(method(method(pk_select(model('User'), attr(model('Membership'), 'joined_at')), 'join', model('Membership'), op('Eq', attr(model('Membership'), 'user_id'), attr(model('User'), 'id'))), 'where', op('Eq', attr(model('Membership'), 'campaign_id'), $campaign_id)), 'order_by', attr(model('User'), 'name'))), 'all');
    $invitations = (truth($manage) ? pk_list(method($db, 'scalars', method(method(method(pk_select(model('Invitation')), 'where', op('Eq', attr(model('Invitation'), 'campaign_id'), $campaign_id)), 'order_by', method(attr(model('Invitation'), 'id'), 'desc')), 'limit', 50))) : new Bag([], 'list'));
    $owner = method($db, 'get', model('User'), attr($campaign, 'owner_id'));
    [$npcs, $npc_drafts, $monster_entries] = new Bag([new Bag([], 'list'), new Bag([], 'list'), new Bag([], 'list')], 'list');
    if (truth($manage)) {
        $npcs = pk_list(method($db, 'scalars', method(method(pk_select(model('Character')), 'where', op('Eq', attr(model('Character'), 'campaign_id'), attr($campaign, 'id')), method(attr(model('Character'), 'is_npc'), 'is_', true)), 'order_by', attr(model('Character'), 'name'), attr(model('Character'), 'id'))));
        $npc_drafts = pk_list(method($db, 'scalars', method(method(pk_select(model('CharacterDraft')), 'where', op('Eq', attr(model('CharacterDraft'), 'npc_campaign_id'), attr($campaign, 'id')), op('Eq', attr(model('CharacterDraft'), 'actor_id'), attr(attr($ctx, 'user'), 'id')), op('Eq', attr(model('CharacterDraft'), 'mode'), 'create'), method(attr(model('CharacterDraft'), 'finalized_at'), 'is_', null)), 'order_by', method(attr(model('CharacterDraft'), 'updated_at'), 'desc'), attr(model('CharacterDraft'), 'id'))));
        $monster_entries = workspace__campaign_monster_entries($db, attr($campaign, 'id'));
    }
    return ui__render($ctx, 'campaign.html', ...['title' => attr($campaign, 'name'), 'campaign' => $campaign, 'manage' => $manage, 'characters' => $characters, 'members' => $members, 'invitations' => $invitations, 'owner' => $owner, 'now' => pk_utcnow(), 'banner_url' => portraits__campaign_banner_url($db, $campaign), 'default_banner_url' => setting('portraits_DEFAULT_HEADER_BACKGROUND'), 'npcs' => $npcs, 'npc_drafts' => $npc_drafts, 'draft_classes' => setting('pf1_data_CLASSES'), 'draft_races' => setting('pf1_data_RACES'), 'monster_entries' => $monster_entries, 'character_options' => workspace__campaign_character_options($ctx)]);
}

function workspace__campaign_add_character($campaign_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $form = security__read_form($ctx);
    $campaign = security__get_campaign($ctx, $campaign_id, ...['lock' => true]);
    workspace__assign_campaign_character($ctx, $campaign, $form);
    return ui__redirect($ctx, ('/campaigns/' . fmt(attr($campaign, 'id'), null)), 'Character added to the campaign.');
}

function workspace__campaign_remove_character($campaign_id, $character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    security__read_form($ctx);
    $campaign = security__get_campaign($ctx, $campaign_id, manage: true, lock: true);
    $character = $db->get(model('Character'), $character_id, true);
    if (!$character || $character->campaign_id !== $campaign_id || $character->is_npc) {
        throw new HttpFailure(404, 'Character not found in this campaign.');
    }

    advancement__preserve_xp($character, $campaign->xp_speed);
    $character->campaign_id = null;
    if (isset($character->sheet_data['input'])) {
        $character->sheet_data['input']['campaign_id'] = null;
    }
    $message = "Removed {$character->name} from the campaign.";
    $ownerId = $character->owner_id;
    if ($ownerId !== $campaign->owner_id) {
        // Accepted invites follow the account even after an email change.
        $email = $db->get(model('User'), $ownerId)->email;
        $revoked = $db->run('UPDATE invitations SET revoked = 1
            WHERE campaign_id = ? AND revoked = 0 AND
            (accepted_by = ? OR (accepted_at IS NULL AND email = ?))',
            [$campaign_id, $ownerId, $email])->rowCount();
        if ($revoked) {
            $message .= ' Invitations revoked.';
            security__audit($db, $ctx->user, 'invitation.revoked', "Revoked $revoked invitation(s) for user $ownerId in campaign $campaign_id.");
        }
        $other = $db->run('SELECT id FROM characters WHERE campaign_id = ? AND owner_id = ?
            AND is_npc = 0 AND id <> ? LIMIT 1 FOR UPDATE', [$campaign_id, $ownerId, $character_id])->fetchColumn();
        if (!$other && $db->run('DELETE FROM memberships WHERE campaign_id = ? AND user_id = ?', [$campaign_id, $ownerId])->rowCount()) {
            $message .= ' Player membership removed.';
            security__audit($db, $ctx->user, 'member.removed', "Removed user $ownerId from campaign $campaign_id.");
        }
    }
    security__audit($db, $ctx->user, 'campaign.character_removed', "Removed character $character_id from {$campaign->name}.");
    return ui__redirect($ctx, "/campaigns/$campaign_id", $message);
}

function workspace__campaign_monster_entries($db, $campaign_id) {
    $copies = method($db, 'scalars', method(pk_select(model('CampaignMonster')), 'where', op('Eq', attr(model('CampaignMonster'), 'campaign_id'), $campaign_id)));
    $entries = (function() use (&$copies) { $_out = new Bag([], 'list'); foreach (seq($copies) as $copy) { $_out[] = new Bag([$copy, at(attr($copy, 'stat_block'), 'entry')], 'list'); } return $_out; })();
    method($entries, 'sort', ...['key' => fn($item) => new Bag([method(at(at($item, 1), 'name'), 'casefold'), attr(at($item, 0), 'id')], 'list')]);
    return $entries;
}

function workspace__campaign_monster_index($campaign_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $campaign = security__get_campaign($ctx, $campaign_id, ...['manage' => true]);
    return ui__redirect($ctx, ('/campaigns/' . fmt(attr($campaign, 'id'), null) . '#monster-index'));
}

function workspace__campaign_monster_catalog($campaign_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $campaign = security__get_campaign($ctx, $campaign_id, ...['manage' => true]);
    $counts = pk_dict(method(method($db, 'execute', method(method(pk_select(attr(model('CampaignMonster'), 'monster_key'), pk_func_count()), 'where', op('Eq', attr(model('CampaignMonster'), 'campaign_id'), attr($campaign, 'id'))), 'group_by', attr(model('CampaignMonster'), 'monster_key'))), 'all'));
    $index_url = ('/campaigns/' . fmt(attr($campaign, 'id'), null) . '/monsters');
    return ui__render($ctx, 'monster_catalog.html', ...['title' => 'Add monsters', 'campaign' => $campaign, 'roster_counts' => $counts, 'max_quantity' => setting('workspace_MAX_MONSTERS_PER_ADD'), 'detail_base' => $index_url, 'index_back' => ('/campaigns/' . fmt(attr($campaign, 'id'), null) . '#monster-index'), ...pairs(monsters__monster_catalog_context(attr($request, 'query_params')))]);
}

function workspace__campaign_monster_detail($campaign_id, $key, $request, $db = null) {
    $ctx = security__context($request, $db);
    $campaign = security__get_campaign($ctx, $campaign_id, ...['manage' => true]);
    $monster = method(monsters__monsters(), 'get', $key);
    if (truth(($monster === null))) {
        throw pk_HTTPException(404, 'Monster not found.');
    }
    $index_url = ('/campaigns/' . fmt(attr($campaign, 'id'), null) . '/monsters');
    $from_catalog = op('Eq', method(attr($request, 'query_params'), 'get', 'browse'), '1');
    [$letter, $search, $page] = monsters__monster_catalog_filters(attr($request, 'query_params'));
    $entry = pk_next((function() use (&$letter, &$monster) { $_out = new Bag([], 'list'); foreach (seq(at($monster, 'rows')) as $row) { if (!truth(op('Eq', at($row, 'letter'), $letter))) continue; $_out[] = $row; } return $_out; })(), at(at($monster, 'rows'), 0));
    $query = pk_urlencode(mapping([['letter', $letter], ['q', $search], ['page', $page]]));
    return ui__render($ctx, 'monster_detail.html', ...['title' => at($entry, 'name'), 'campaign' => $campaign, 'monster' => $monster, 'entry' => $entry, 'back' => (truth($from_catalog) ? (fmt($index_url, null) . '/catalog?' . fmt($query, null)) : ('/campaigns/' . fmt(attr($campaign, 'id'), null) . '#monster-index')), 'back_label' => (truth($from_catalog) ? 'Back to catalog' : 'Back to Monster Index')]);
}

function workspace__get_monster_copy($db, $campaign, $copy_id) {
    $copy = method($db, 'scalar', method(pk_select(model('CampaignMonster')), 'where', op('Eq', attr(model('CampaignMonster'), 'id'), $copy_id), op('Eq', attr(model('CampaignMonster'), 'campaign_id'), attr($campaign, 'id'))));
    if (truth(($copy === null))) {
        throw pk_HTTPException(404, 'Monster not found in this campaign.');
    }
    return $copy;
}

function workspace__campaign_monster_copy($campaign_id, $copy_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $campaign = security__get_campaign($ctx, $campaign_id, ...['manage' => true]);
    $copy = workspace__get_monster_copy($db, $campaign, $copy_id);
    $entry = at(attr($copy, 'stat_block'), 'entry');
    return ui__render($ctx, 'monster_detail.html', ...['title' => at($entry, 'name'), 'campaign' => $campaign, 'entry' => $entry, 'monster' => attr($copy, 'stat_block'), 'edit_url' => (fmt(attr(attr($request, 'url'), 'path'), null) . '/edit'), 'back' => ('/campaigns/' . fmt(attr($campaign, 'id'), null) . '#monster-index'), 'back_label' => 'Back to Monster Index']);
}

function workspace__campaign_monster_edit($campaign_id, $copy_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $campaign = security__get_campaign($ctx, $campaign_id, ...['manage' => true]);
    $copy = workspace__get_monster_copy($db, $campaign, $copy_id);
    return ui__render($ctx, 'campaign_monster_form.html', ...['title' => 'Edit monster', 'copy' => $copy, 'detail_url' => ('/campaigns/' . fmt(attr($campaign, 'id'), null) . '/monsters/roster/' . fmt(attr($copy, 'id'), null))]);
}

function workspace__campaign_monster_update($campaign_id, $copy_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $form = security__read_form($ctx, ...['max_fields' => 500]);
    $campaign = security__get_campaign($ctx, $campaign_id, ...['manage' => true, 'lock' => true]);
    $copy = workspace__get_monster_copy($db, $campaign, $copy_id);
    workspace__verify_version($form, $copy);
    $saved = attr($copy, 'stat_block');
    $entry = mapping([at($saved, 'entry'), ['name', security__field($form, 'name')], ['cr', security__field($form, 'cr', 30, false)], ['type', security__field($form, 'type', 150, false)], ['environment', security__field($form, 'environment', 300, false)]]);
    $sections = new Bag([], 'list');
    foreach (seq(pk_enumerate(at($saved, 'sections'))) as [$i, $section]) {
        $fields = new Bag([], 'list');
        foreach (seq(pk_enumerate(at($section, 'fields'))) as [$j, [$label, $value]]) {
            $key = ('stat_' . fmt($i, null) . '_' . fmt($j, null));
            method($fields, 'append', new Bag([$label, (truth(op('In', $key, $form)) ? security__field($form, $key, 5000, false) : $value)], 'list'));
        }
        method($sections, 'append', mapping([$section, ['fields', $fields]]));
    }
    $copy->stat_block = mapping([$saved, ['entry', $entry], ['sections', $sections], ['notes', security__field($form, 'notes', 20000, false)]]);
    security__audit($db, attr($ctx, 'user'), 'campaign.monster_updated', ('Updated ' . fmt(at($entry, 'name'), null) . ' in ' . fmt(attr($campaign, 'name'), null) . '.'));
    return ui__redirect($ctx, ('/campaigns/' . fmt(attr($campaign, 'id'), null) . '/monsters/roster/' . fmt(attr($copy, 'id'), null)), 'Monster saved.');
}

function workspace__campaign_monster_add($campaign_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $form = security__read_form($ctx);
    $campaign = security__get_campaign($ctx, $campaign_id, ...['manage' => true, 'lock' => true]);
    $key = security__field($form, 'monster_key', 64);
    $monster = method(monsters__monsters(), 'get', $key);
    if (truth(($monster === null))) {
        throw pk_HTTPException(404, 'Monster not found.');
    }
    [$letter, $search, $page] = monsters__monster_catalog_filters(attr($request, 'query_params'));
    $snapshot = monsters__monster_snapshot($monster, $letter);
    $name = at(at($snapshot, 'entry'), 'name');
    $quantity = (truth(op('In', 'quantity', $form)) ? security__integer($form, 'quantity', 1, setting('workspace_MAX_MONSTERS_PER_ADD')) : 1);
    method($db, 'add_all', (function() use (&$campaign, &$key, &$quantity, &$snapshot) { $_out = new Bag([], 'list'); foreach (seq(pk_range($quantity)) as $_) { $_out[] = recordOf('CampaignMonster', ...['campaign_id' => attr($campaign, 'id'), 'monster_key' => $key, 'stat_block' => $snapshot]); } return $_out; })());
    $label = (truth(op('Eq', $quantity, 1)) ? $name : (fmt($quantity, null) . ' × ' . fmt($name, null)));
    security__audit($db, attr($ctx, 'user'), 'campaign.monster_added', ('Added ' . fmt($label, null) . ' to ' . fmt(attr($campaign, 'name'), null) . '.'));
    $query = pk_urlencode(mapping([['letter', $letter], ['q', $search], ['page', $page]]));
    return ui__redirect($ctx, ('/campaigns/' . fmt(attr($campaign, 'id'), null) . '/monsters/catalog?' . fmt($query, null)), (fmt($label, null) . ' added to the campaign.'));
}

function workspace__campaign_monster_notes($campaign_id, $copy_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $form = security__read_form($ctx);
    $campaign = security__get_campaign($ctx, $campaign_id, ...['manage' => true, 'lock' => true]);
    $copy = workspace__get_monster_copy($db, $campaign, $copy_id);
    workspace__verify_version($form, $copy);
    $copy->stat_block = mapping([attr($copy, 'stat_block'), ['notes', security__field($form, 'notes', 20000, false)]]);
    $name = at(at(attr($copy, 'stat_block'), 'entry'), 'name');
    security__audit($db, attr($ctx, 'user'), 'campaign.monster_updated', ('Updated notes for ' . fmt($name, null) . ' in ' . fmt(attr($campaign, 'name'), null) . '.'));
    return ui__redirect($ctx, ('/campaigns/' . fmt(attr($campaign, 'id'), null) . '#monster-index'), 'Monster notes saved.');
}

function workspace__campaign_monster_remove($campaign_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $form = security__read_form($ctx);
    $campaign = security__get_campaign($ctx, $campaign_id, ...['manage' => true, 'lock' => true]);
    $copy_id = security__integer($form, 'monster_id', 1, PHP_INT_MAX);
    $copy = workspace__get_monster_copy($db, $campaign, $copy_id);
    method($db, 'delete', $copy);
    $name = at(at(attr($copy, 'stat_block'), 'entry'), 'name');
    security__audit($db, attr($ctx, 'user'), 'campaign.monster_removed', ('Removed ' . fmt($name, null) . ' from ' . fmt(attr($campaign, 'name'), null) . '.'));
    return ui__redirect($ctx, ('/campaigns/' . fmt(attr($campaign, 'id'), null) . '#monster-index'), 'Monster removed from the campaign.');
}

function workspace__campaign_edit($campaign_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $campaign = security__get_campaign($ctx, $campaign_id, ...['manage' => true]);
    $owners = (truth(op('Eq', attr(attr($ctx, 'user'), 'role'), 'admin')) ? pk_list(method($db, 'scalars', method(method(pk_select(model('User')), 'where', method(attr(model('User'), 'role'), 'in_', new Bag(['gm', 'admin'], 'list')), method(attr(model('User'), 'active'), 'is_', true)), 'order_by', attr(model('User'), 'name')))) : new Bag([], 'list'));
    return ui__render($ctx, 'campaign_form.html', ...['title' => 'Edit campaign', 'campaign' => $campaign, 'owners' => $owners, 'xp_tracks' => setting('advancement_XP_TRACKS')]);
}

function workspace__campaign_update($campaign_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $form = security__read_form($ctx);
    $campaign = security__get_campaign($ctx, $campaign_id, ...['manage' => true, 'lock' => true]);
    workspace__verify_version($form, $campaign);
    $owner_id = attr($campaign, 'owner_id');
    if (truth(op('Eq', attr(attr($ctx, 'user'), 'role'), 'admin'))) {
        $owner = method($db, 'get', model('User'), security__integer($form, 'owner_id', 1, PHP_INT_MAX));
        if (truth(((truth($_v = !truth($owner))) ? $_v : ((truth($_v = !truth(attr($owner, 'active')))) ? $_v : op('NotIn', attr($owner, 'role'), new Bag(['gm', 'admin'], 'set')))))) {
            throw pk_HTTPException(422, 'Choose an active Game Master or Admin as owner.');
        }
        $owner_id = attr($owner, 'id');
    }
    $speed = workspace__campaign_xp_speed($form, attr($campaign, 'xp_speed'));
    if (truth(((truth($_v = op('NotEq', $speed, attr($campaign, 'xp_speed')))) ? $_v : op('NotEq', $owner_id, attr($campaign, 'owner_id'))))) {
        $query = method(pk_select(model('Character')), 'where', op('Eq', attr(model('Character'), 'campaign_id'), attr($campaign, 'id')));
        if (truth(op('Eq', $speed, attr($campaign, 'xp_speed')))) {
            $query = method($query, 'where', method(attr(model('Character'), 'is_npc'), 'is_', true));
        }
        foreach (seq(method($db, 'scalars', method(method($query, 'order_by', attr(model('Character'), 'id')), 'with_for_update'))) as $character) {
            if (truth(op('NotEq', $speed, attr($campaign, 'xp_speed')))) {
                advancement__preserve_xp($character, attr($campaign, 'xp_speed'));
                $character->version = op('Add', attr($character, 'version'), 1);
            }
            if (truth(((truth($_v = attr($character, 'is_npc'))) ? op('NotEq', $owner_id, attr($campaign, 'owner_id')) : $_v))) {
                $character->owner_id = $owner_id;
                if (truth(attr($character, 'sheet_data'))) {
                    $character->sheet_data = mapping([attr($character, 'sheet_data'), ['input', mapping([at(attr($character, 'sheet_data'), 'input'), ['owner_id', $owner_id]])]]);
                }
            }
        }
    }
    $campaign->owner_id = $owner_id;
    $campaign->xp_speed = $speed;
    $campaign->name = security__field($form, 'name');
    $campaign->setting = security__field($form, 'setting', 150, false);
    $campaign->description = security__field($form, 'description', 20000, false);
    security__audit($db, attr($ctx, 'user'), 'campaign.updated', ('Updated campaign ' . fmt(attr($campaign, 'name'), null) . '.'));
    return ui__redirect($ctx, ('/campaigns/' . fmt(attr($campaign, 'id'), null)), 'Campaign saved.');
}

function workspace__campaign_delete($campaign_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $form = security__read_form($ctx);
    $campaign = security__get_campaign($ctx, $campaign_id, ...['manage' => true, 'lock' => true]);
    workspace__verify_version($form, $campaign);
    if (truth(op('NotEq', security__field($form, 'confirm_name'), attr($campaign, 'name')))) {
        throw pk_HTTPException(422, 'Type the campaign\'s name to confirm deletion.');
    }
    security__audit($db, attr($ctx, 'user'), 'campaign.deleted', ('Deleted campaign ' . fmt(attr($campaign, 'name'), null) . ' and its NPCs. Player characters were detached.'));
    advancement__remove_campaign_characters($db, $campaign);
    method($db, 'delete', $campaign);
    return ui__redirect($ctx, '/campaigns', 'Campaign deleted. Player characters remain with their owners.');
}

function workspace__invite_create($campaign_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $campaign = security__get_campaign($ctx, $campaign_id, ...['manage' => true]);
    $form = security__read_form($ctx);
    $email = security__email_field($form);
    security__throttle('campaign-invitation', pk_str(attr(attr($ctx, 'user'), 'id')), 20, 60);
    $token = pk_secrets_token_urlsafe(32);
    $invitation = recordOf('Invitation', ...['campaign_id' => attr($campaign, 'id'), 'created_by' => attr(attr($ctx, 'user'), 'id'), 'email' => $email, 'token_hash' => security__digest($token), 'expires_at' => op('Add', pk_utcnow(), pk_timedelta(...['days' => 7]))]);
    method($db, 'add', $invitation);
    security__audit($db, attr($ctx, 'user'), 'invitation.created', ('Created a seven-day invitation for ' . fmt($email, null) . ' to ' . fmt(attr($campaign, 'name'), null) . '.'));
    method($db, 'flush');
    $emailed = notifications__invitation_email($db, $invitation, $campaign, $token, attr($ctx, 'user'));
    pk_commit($db);
    return ui__render($ctx, 'invitation_created.html', ...['title' => 'Invitation ready', 'campaign' => $campaign, 'invitation' => $invitation, 'invitation_path' => ('/join/' . fmt($token, null)), 'invitation_url' => notifications__application_link($db, ('/join/' . fmt($token, null))), 'emailed' => $emailed]);
}

function workspace__invite_revoke($invitation_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    security__authenticated($ctx);
    security__read_form($ctx);
    $invitation = method($db, 'get', model('Invitation'), $invitation_id);
    if (truth(!truth($invitation))) {
        throw pk_HTTPException(404, 'Invitation not found.');
    }
    $campaign = security__get_campaign($ctx, attr($invitation, 'campaign_id'), ...['manage' => true]);
    $invitation->revoked = true;
    security__audit($db, attr($ctx, 'user'), 'invitation.revoked', ('Revoked an invitation for ' . fmt(attr($invitation, 'email'), null) . ' to ' . fmt(attr($campaign, 'name'), null) . '.'));
    return ui__redirect($ctx, ('/campaigns/' . fmt(attr($campaign, 'id'), null)), 'Invitation revoked.');
}

function workspace__valid_invitation($db, $token, $lock = false) {
    $statement = method(pk_select(model('Invitation')), 'where', op('Eq', attr(model('Invitation'), 'token_hash'), security__digest($token)));
    if (truth($lock)) {
        $statement = method($statement, 'with_for_update');
    }
    $invitation = method($db, 'scalar', $statement);
    if (truth(((truth($_v = !truth($invitation))) ? $_v : ((truth($_v = attr($invitation, 'revoked'))) ? $_v : ((truth($_v = attr($invitation, 'accepted_at'))) ? $_v : op('LtE', attr($invitation, 'expires_at'), pk_utcnow())))))) {
        throw pk_HTTPException(404, 'This invitation has expired, was revoked, or has already been used.');
    }
    return $invitation;
}

function workspace__invitation_page($token, $request, $db = null) {
    $ctx = security__context($request, $db);
    attr($ctx, 'session')->next_path = (truth(op('LtE', pk_len($token), 100)) ? ('/join/' . fmt($token, null)) : '/');
    pk_commit($db);
    $account = security__authenticated($ctx);
    $invitation = workspace__valid_invitation($db, $token);
    if (truth(op('NotEq', attr($account, 'email'), attr($invitation, 'email')))) {
        throw pk_HTTPException(403, 'This invitation belongs to a different email address. Sign in with the invited account.');
    }
    $campaign = method($db, 'get', model('Campaign'), attr($invitation, 'campaign_id'));
    return ui__render($ctx, 'invitation.html', ...['title' => 'Join a campaign', 'campaign' => $campaign, 'invitation' => $invitation, 'token' => $token]);
}

function workspace__invitation_accept($token, $request, $db = null) {
    $ctx = security__context($request, $db);
    $account = security__authenticated($ctx);
    security__read_form($ctx);
    $invitation = workspace__valid_invitation($db, $token, ...['lock' => true]);
    if (truth(op('NotEq', attr($account, 'email'), attr($invitation, 'email')))) {
        throw pk_HTTPException(403, 'This invitation belongs to a different email address.');
    }
    if (truth(!truth(method($db, 'get', model('Membership'), new Bag([attr($invitation, 'campaign_id'), attr($account, 'id')], 'list'))))) {
        method($db, 'add', recordOf('Membership', ...['campaign_id' => attr($invitation, 'campaign_id'), 'user_id' => attr($account, 'id')]));
    }
    $invitation->accepted_by = attr($account, 'id');
    $invitation->accepted_at = pk_utcnow();
    attr($ctx, 'session')->next_path = '/';
    security__audit($db, $account, 'invitation.accepted', 'Joined a campaign through an email-bound invitation.');
    return ui__redirect($ctx, ('/campaigns/' . fmt(attr($invitation, 'campaign_id'), null)), 'You have joined the campaign. Assign a character when you are ready.');
}

function workspace__member_remove($campaign_id, $user_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    security__read_form($ctx);
    $campaign = security__get_campaign($ctx, $campaign_id, ...['manage' => true, 'lock' => true]);
    if (truth(op('Eq', $user_id, attr($campaign, 'owner_id')))) {
        throw pk_HTTPException(422, 'The campaign owner cannot be removed.');
    }
    method($db, 'execute', method(pk_delete(model('Membership')), 'where', op('Eq', attr(model('Membership'), 'campaign_id'), $campaign_id), op('Eq', attr(model('Membership'), 'user_id'), $user_id)));
    advancement__remove_campaign_characters($db, $campaign, $user_id);
    security__audit($db, attr($ctx, 'user'), 'member.removed', 'Removed a campaign member and detached their characters.');
    return ui__redirect($ctx, ('/campaigns/' . fmt(attr($campaign, 'id'), null)), 'Member removed. Their characters remain in their account.');
}

function workspace__characters_page($request, $db = null) {
    $ctx = security__context($request, $db);
    $account = security__authenticated($ctx);
    $query = method(method(workspace__characters_query($account), 'add_columns', attr(model('User'), 'name'), attr(model('Campaign'), 'name')), 'join', model('User'), op('Eq', attr(model('User'), 'id'), attr(model('Character'), 'owner_id')));
    if (truth(op('NotEq', attr($account, 'role'), 'gm'))) {
        $query = method($query, 'outerjoin', model('Campaign'), op('Eq', attr(model('Campaign'), 'id'), attr(model('Character'), 'campaign_id')));
    }
    $search = method(sliceOf(method(attr($request, 'query_params'), 'get', 'q', ''), null, 100, null), 'strip');
    if (truth($search)) {
        $query = method($query, 'where', pk_or_(method(attr(model('Character'), 'name'), 'ilike', ('%' . fmt($search, null) . '%')), method(attr(model('Character'), 'class_name'), 'ilike', ('%' . fmt($search, null) . '%'))));
    }
    $characters = method(method($db, 'execute', method($query, 'order_by', attr(model('Character'), 'name'))), 'all');
    $drafts = pk_list(method($db, 'scalars', method(method(pk_select(model('CharacterDraft')), 'where', op('Eq', attr(model('CharacterDraft'), 'actor_id'), attr($account, 'id')), op('Eq', attr(model('CharacterDraft'), 'mode'), 'create'), method(attr(model('CharacterDraft'), 'npc_campaign_id'), 'is_', null), method(attr(model('CharacterDraft'), 'finalized_at'), 'is_', null)), 'order_by', method(attr(model('CharacterDraft'), 'updated_at'), 'desc'), attr(model('CharacterDraft'), 'id'))));
    if (truth($search)) {
        $term = method($search, 'casefold');
        $drafts = (function() use (&$drafts, &$term) { $_out = new Bag([], 'list'); foreach (seq($drafts) as $draft) { if (!truth(((truth($_v = op('In', $term, method(((truth($_v = method(attr($draft, 'data'), 'get', 'name'))) ? $_v : 'Unnamed character'), 'casefold')))) ? $_v : op('In', $term, method(method(method(setting('pf1_data_CLASSES'), 'get', method(attr($draft, 'data'), 'get', 'class_id'), mapping([])), 'get', 'name', 'Class unassigned'), 'casefold'))))) continue; $_out[] = $draft; } return $_out; })();
    }
    return ui__render($ctx, 'characters.html', ...['title' => 'Characters', 'characters' => $characters, 'drafts' => $drafts, 'draft_races' => setting('pf1_data_RACES'), 'draft_classes' => setting('pf1_data_CLASSES'), 'search' => $search]);
}

function workspace__character_options($ctx, $include_owners = true) {
    $campaigns = pk_list(method(attr($ctx, 'db'), 'scalars', method(workspace__campaigns_query(attr($ctx, 'user')), 'order_by', attr(model('Campaign'), 'name'))));
    if (truth(((truth($_v = $include_owners)) ? op('Eq', attr(attr($ctx, 'user'), 'role'), 'admin') : $_v))) {
        $owners = pk_list(method(attr($ctx, 'db'), 'scalars', method(pk_select(model('User')), 'order_by', attr(model('User'), 'name'))));
    } else {
        $owners = new Bag([], 'list');
    }
    return mapping([['campaigns', $campaigns], ['owners', $owners]]);
}

function workspace__character_values($ctx, $form, $existing = null, $npc_campaign_id = null) {
    if (truth(((truth($_v = $existing)) ? attr($existing, 'is_npc') : $_v))) {
        $npc_campaign_id = attr($existing, 'campaign_id');
    }
    if (truth(($npc_campaign_id !== null))) {
        $campaign = security__get_campaign($ctx, $npc_campaign_id, ...['manage' => true, 'lock' => true]);
        return workspace__character_fields($form, attr($campaign, 'owner_id'), attr($campaign, 'id'), (truth($existing) ? attr($existing, 'level') : 1));
    }
    if (truth(((truth($_v = $existing)) ? op('Eq', attr(attr($ctx, 'user'), 'role'), 'admin') : $_v))) {
        $owner_id = security__integer($form, 'owner_id', 1, PHP_INT_MAX);
    } else {
        $owner_id = (truth($existing) ? attr($existing, 'owner_id') : attr(attr($ctx, 'user'), 'id'));
    }
    if (truth(!truth(method(attr($ctx, 'db'), 'get', model('User'), $owner_id)))) {
        throw pk_HTTPException(422, 'Choose a valid owner.');
    }
    $raw_campaign = method($form, 'get', 'campaign_id', '');
    $campaign_id = (truth($raw_campaign) ? security__integer($form, 'campaign_id', 1, PHP_INT_MAX) : null);
    if (truth(((truth($_v = $existing)) ? ((truth($_v = op('NotEq', attr(attr($ctx, 'user'), 'role'), 'admin'))) ? ((truth($_v = op('NotEq', attr($existing, 'owner_id'), attr(attr($ctx, 'user'), 'id')))) ? op('NotEq', $campaign_id, attr($existing, 'campaign_id')) : $_v) : $_v) : $_v))) {
        throw pk_HTTPException(403, 'Only the character\'s owner or an Admin can move it between campaigns.');
    }
    if (truth($campaign_id)) {
        $campaign = method(attr($ctx, 'db'), 'get', model('Campaign'), $campaign_id, ...['with_for_update' => true, 'populate_existing' => true]);
        if (truth(((truth($_v = !truth($campaign))) ? $_v : ((truth($_v = op('NotEq', attr(attr($ctx, 'user'), 'role'), 'admin'))) ? !truth(security__is_member(attr($ctx, 'db'), attr($ctx, 'user'), $campaign)) : $_v)))) {
            throw pk_HTTPException(404, 'Campaign not found.');
        }
        if (truth(((truth($_v = op('NotEq', attr(attr($ctx, 'user'), 'role'), 'admin'))) ? ((truth($_v = op('Eq', $owner_id, attr(attr($ctx, 'user'), 'id')))) ? !truth(security__is_member(attr($ctx, 'db'), attr($ctx, 'user'), $campaign)) : $_v) : $_v))) {
            throw pk_HTTPException(403, 'Join the campaign before assigning a character.');
        }
    }
    $level = (truth($existing) ? attr($existing, 'level') : security__integer($form, 'level', 1, 20));
    return workspace__character_fields($form, $owner_id, $campaign_id, $level);
}

function workspace__character_fields($form, $owner_id, $campaign_id, $level) {
    return mapping([['name', security__field($form, 'name')], ['owner_id', $owner_id], ['campaign_id', $campaign_id], ['ancestry', security__field($form, 'ancestry', 100, false)], ['class_name', security__field($form, 'class_name', 100, false)], ['level', $level], ['notes', security__field($form, 'notes', 20000, false)]]);
}

function workspace__character_create($request, $db = null) {
    $ctx = security__context($request, $db);
    security__authenticated($ctx);
    $form = security__read_form($ctx);
    $character = recordOf('Character', ...[...pairs(workspace__character_values($ctx, $form))]);
    $speed = (truth(attr($character, 'campaign_id')) ? advancement__track(method($db, 'get', model('Campaign'), attr($character, 'campaign_id'))) : 'slow');
    advancement__preserve_xp($character, $speed);
    method($db, 'add', $character);
    security__audit($db, attr($ctx, 'user'), 'character.created', ('Created character ' . fmt(attr($character, 'name'), null) . '.'));
    pk_commit($db);
    return ui__redirect($ctx, ('/characters/' . fmt(attr($character, 'id'), null)), 'Character created.');
}

function workspace__character_page($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $character = security__get_character($ctx, $character_id);
    return workspace__render_character($ctx, $character);
}

function workspace__render_character($ctx, $character, $values = null, $errors = UNSET_ARG) {
    if ($errors === UNSET_ARG) $errors = new Bag([], 'list');
    $owner = method(attr($ctx, 'db'), 'get', model('User'), attr($character, 'owner_id'));
    $campaign = (truth(attr($character, 'campaign_id')) ? method(attr($ctx, 'db'), 'get', model('Campaign'), attr($character, 'campaign_id')) : null);
    $gm = (truth($campaign) ? method(attr($ctx, 'db'), 'get', model('User'), attr($campaign, 'owner_id')) : null);
    $catalog = rule_catalog__load_catalog(attr($ctx, 'db'));
    if (truth(($values === null))) {
        $values = deluxe_sheet__sheet_values($character, $owner, $campaign, $gm, ...['progression_catalog' => $catalog]);
    }
    $ability_blocks = feature_links__sheet_ability_blocks($values, $character, $catalog);
    $banner = setting('portraits_DEFAULT_HEADER_BACKGROUND');
    if (truth(((truth($_v = $campaign)) ? security__is_member(attr($ctx, 'db'), attr($ctx, 'user'), $campaign) : $_v))) {
        $banner = portraits__campaign_banner_url(attr($ctx, 'db'), $campaign);
    }
    $response = ui__render($ctx, 'character.html', ...['title' => attr($character, 'name'), 'character' => $character, 'owner' => $owner, 'campaign' => $campaign, 'campaign_banner' => $banner, 'campaign_gm' => $gm, 'can_manage_class_levels' => ((truth($_v = attr($character, 'is_npc'))) ? $_v : op('Eq', attr(attr($ctx, 'user'), 'id'), attr($character, 'owner_id'))), 'can_delete' => security__can_delete_character(attr($ctx, 'user'), $character), 'portrait_url' => portraits__portrait_url(attr($ctx, 'db'), $character), 'portrait_endpoint' => ('/characters/' . fmt(attr($character, 'id'), null) . '/portrait'), 'header_background_url' => portraits__header_background_url(attr($ctx, 'db'), $character), 'default_header_background' => setting('portraits_DEFAULT_HEADER_BACKGROUND'), 'can_edit_header_background' => ((truth($_v = attr($character, 'is_npc'))) ? $_v : op('Eq', attr(attr($ctx, 'user'), 'id'), attr($character, 'owner_id'))), 'can_level_up' => ((truth($_v = ((truth($_v = attr($character, 'is_npc'))) ? $_v : op('Eq', attr(attr($ctx, 'user'), 'id'), attr($character, 'owner_id'))))) ? level_up__available($character, $campaign, $catalog) : $_v), 'backpack_items' => method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'backpack', new Bag([], 'list')), 'advancement_history' => method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'advancement_history', new Bag([], 'list')), 'armor_links' => armor__sheet_armor_links($values, $character, $catalog), 'weapon_links' => weapons__sheet_weapon_links($values, $character, $catalog), 'feature_links' => feature_links__sheet_feature_links($values, $character, $catalog), 'spell_links' => catalog_admin__character_spell_links($values, $catalog), 'ability_blocks' => $ability_blocks, 'removable_feats' => sheet_feats__removable_rows($character, $values, $catalog, $ability_blocks), 'trait_defenses' => trait_defenses__trait_defenses($character, $values), ...pairs(deluxe_sheet__view_context($character, $owner, $campaign, $gm, $values, $errors, ...['deity_catalog' => method($catalog, 'get', 'deities', mapping([])), 'progression_catalog' => $catalog]))]);
    if (truth($errors)) {
        $response->status_code = 422;
    }
    return $response;
}

function workspace__read_play_sheet($ctx, $character, $form = null) {
    $db = attr($ctx, 'db');
    if (truth(($form === null))) {
        $form = security__read_form($ctx, ...['max_fields' => 3000]);
    }
    workspace__verify_version($form, $character);
    $owner = method($db, 'get', model('User'), attr($character, 'owner_id'));
    $campaign = (truth(attr($character, 'campaign_id')) ? method($db, 'get', model('Campaign'), attr($character, 'campaign_id')) : null);
    $gm = (truth($campaign) ? method($db, 'get', model('User'), attr($campaign, 'owner_id')) : null);
    $catalog = rule_catalog__load_catalog($db);
    $current = deluxe_sheet__sheet_values($character, $owner, $campaign, $gm, ...['progression_catalog' => $catalog]);
    $locked = sheet_calculations__calculated_fields($character, $current, $catalog);
    [$values, $errors] = deluxe_sheet__parse_sheet($form, (function() use (&$current, &$locked) { $_out = new Bag([], 'map'); foreach (seq($locked) as $key) { $_out[$key] = at($current, $key); } return $_out; })(), rule_catalog__character_catalog($character), method($catalog, 'get', 'deities', mapping([])), method($current, 'get', 'deity', ''), $character, ...['progression_catalog' => $catalog]);
    if (truth(!truth($errors))) {
        foreach (seq(method(at(feature_links__sheet_ability_blocks($current, $character, $catalog), 'editable'), 'values')) as $editor) {
            [$label, $separator, $choice] = method(at($values, ('feature.' . fmt(at($editor, 'row'), null))), 'partition', ':');
            if (truth(((truth($_v = !truth($separator))) ? $_v : ((truth($_v = op('NotEq', $label, at($editor, 'label')))) ? $_v : op('Gt', pk_len(method($choice, 'strip')), 150))))) {
                method($errors, 'append', (fmt(at($editor, 'label'), null) . ': edit only the choice text, up to 150 characters.'));
            }
        }
    }
    if (truth(!truth($errors))) {
        advancement__apply_advancement($values, advancement__track($campaign));
        equipment_state__sync_equipped($character, $values, $current);
        equipment_effects__validate_armor($character, $values);
        $encoded = method(attr(attr($ctx, 'request'), 'headers'), 'get', 'x-equipment-effects');
        $keep = (truth(((truth($_v = !truth($encoded))) ? op('NotEq', at($values, 'speed.armor'), at($current, 'speed.armor')) : $_v)) ? new Bag(['speed.armor'], 'list') : new Bag([], 'list'));
        if (truth($encoded)) {
            try {
                $shown = pk_json_loads($encoded);
                $actual = equipment_effects__contributions($character, $current);
                if (truth(((truth($_v = !truth(pk_isinstance($shown, 'dict')))) ? $_v : op('NotEq', pk_set($shown), pk_set($actual))))) {
                    throw new ValueError();
                }
                foreach (seq(method($shown, 'items')) as [$key, $amount]) {
                    $value = pk_Decimal(pk_str($amount));
                    if (truth(((truth($_v = !truth(method($value, 'is_finite')))) ? $_v : op('Gt', pk_abs($value), 1000000000)))) {
                        throw new ValueError();
                    }
                    if (truth(op('NotIn', $key, setting('equipment_effects_EQUIPMENT_AC_FIELDS')))) {
                        $values[$key] = pk_format(op('Add', op('Sub', equipment_effects__number(at($values, $key)), $value), equipment_effects__number(at($actual, $key))), 'f');
                    }
                }
            } catch (ValueError|TypeError|JsonException|OutOfBoundsException $_error) {
                throw pk_HTTPException(422, 'Reload the sheet to refresh equipment modifiers.');
            }
        }
        sheet_calculations__recalculate($character, $values, ...['equipment_previous' => equipment_effects__contributions($character, $current), 'equipment_keep' => $keep, 'progression_catalog' => $catalog]);
    }
    return new Bag([$values, $errors, deluxe_sheet__baseline($character, $owner, $campaign, $gm, ...['progression_catalog' => $catalog])], 'list');
}

function workspace__character_play_sheet_calculate($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $character = security__get_character($ctx, $character_id);
    [$values, $errors, $_] = workspace__read_play_sheet($ctx, $character);
    if (truth($errors)) {
        return pk_JSONResponse(mapping([['errors', $errors]]), ...['status_code' => 422]);
    }
    $catalog = rule_catalog__load_catalog($db);
    $locked = sheet_calculations__calculated_fields($character, $values, $catalog);
    return pk_JSONResponse(mapping([['values', (function() use (&$locked, &$values) { $_out = new Bag([], 'map'); foreach (seq($locked) as $key) { $_out[$key] = at($values, $key); } return $_out; })()], ['readonly', pk_sorted($locked)], ['formulas', sheet_formulas__sheet_formulas($character, $values, $catalog)], ['trait_defenses', trait_defenses__trait_defenses($character, $values)]]), ...['headers' => mapping([['Cache-Control', 'no-store']])]);
}

function workspace__character_play_sheet($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $character = security__get_character($ctx, $character_id);
    $autosave = op('In', 'application/json', method(attr($request, 'headers'), 'get', 'accept', ''));
    $form = security__read_form($ctx, ...['max_fields' => 3000]);
    $save_id = method(attr($request, 'headers'), 'get', 'x-sheet-save-id', '');
    $fingerprint = null;
    if (truth($autosave)) {
        if (truth(!truth(pk_re_fullmatch('[a-f0-9]{32}', $save_id)))) {
            throw pk_HTTPException(422, 'Enter a valid automatic save identifier.');
        }
        method($db, 'refresh', $character, ...['with_for_update' => true]);
        $character = security__get_character($ctx, $character_id);
        $fingerprint = security__digest(pk_json_dumps(new Bag([pk_sorted((function() use (&$form) { $_out = new Bag([], 'list'); foreach (seq(method($form, 'multi_items')) as [$key, $value]) { if (!truth(op('NotEq', $key, 'csrf'))) continue; $_out[] = new Bag([$key, $value], 'list'); } return $_out; })()), method(attr($request, 'headers'), 'get', 'x-equipment-effects', '')], 'list')));
        $previous = method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'autosave', mapping([]));
        if (truth(((truth($_v = op('Eq', method($previous, 'get', 'id'), $save_id))) ? op('Eq', method($previous, 'get', 'actor'), attr(attr($ctx, 'user'), 'id')) : $_v))) {
            if (truth(op('NotEq', method($previous, 'get', 'version'), attr($character, 'version')))) {
                throw pk_HTTPException(409, 'The character changed after this automatic save.');
            }
            if (truth(op('NotEq', method($previous, 'get', 'fingerprint'), $fingerprint))) {
                throw pk_HTTPException(409, 'This save identifier was already used for different changes.');
            }
            return workspace__autosave_response($ctx, $character);
        }
    }
    [$values, $errors, $base] = workspace__read_play_sheet($ctx, $character, $form);
    if (truth($errors)) {
        if (truth($autosave)) {
            return pk_JSONResponse(mapping([['errors', $errors]]), ...['status_code' => 422]);
        }
        return workspace__render_character($ctx, $character, $values, $errors);
    }
    $core = new Bag(['name', 'ancestry', 'class_name', 'level', 'notes'], 'set');
    $metadata = (function() use (&$character) { $_out = new Bag([], 'map'); foreach (seq(new Bag(['weapon_inventory', 'weapon_purchase', 'equipment_disposal', 'advancement_history', 'backpack', 'backpack_gear_version', 'coin_operation', 'class_ability_changes', 'class_levels', 'favored_classes', 'vigilante_specialization', 'manual_class_progression', 'published_caster_levels', 'published_ac_adjustments'], 'list')) as $key) { if (!truth(op('In', $key, ((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([]))))) continue; $_out[$key] = at(attr($character, 'play_data'), $key); } return $_out; })();
    if (truth(op('In', 'backpack', $metadata))) {
        $metadata['backpack'] = (function() use (&$metadata, &$row, &$values) { $_out = new Bag([], 'list'); foreach (seq(at($metadata, 'backpack')) as $item) { $_out[] = (truth((($row = method($item, 'get', 'gear_row')) !== null)) ? mapping([$item, ['notes', at($values, ('gear.' . fmt($row, null) . '.notes'))]]) : $item); } return $_out; })();
    }
    $character->play_data = mapping([['calculation_version', 1], $metadata, (function() use (&$base, &$core, &$values) { $_out = new Bag([], 'map'); foreach (seq(method($values, 'items')) as [$key, $value]) { if (!truth(((truth($_v = op('NotIn', $key, op('BitOr', $core, new Bag(['player', 'next_level'], 'set'))))) ? ((truth($_v = op('NotEq', $value, at($base, $key)))) ? !truth(((truth($_v = method($key, 'startswith', 'gear.'))) ? method($key, 'endswith', '.notes') : $_v)) : $_v) : $_v))) continue; $_out[$key] = $value; } return $_out; })(), equipment_effects__persist_effects($character, $values), ['experience', at($values, 'experience')]]);
    foreach (seq(op('Sub', $core, new Bag(['level'], 'set'))) as $key) {
        pk_setattr($character, $key, at($values, $key));
    }
    if (truth(attr($character, 'sheet_data'))) {
        $character->sheet_data = mapping([attr($character, 'sheet_data'), ['input', mapping([at(attr($character, 'sheet_data'), 'input'), ['name', attr($character, 'name')], ['notes', attr($character, 'notes')]])]]);
    }
    if (truth($autosave)) {
        $character->play_data = mapping([attr($character, 'play_data'), ['autosave', mapping([['id', $save_id], ['actor', attr(attr($ctx, 'user'), 'id')], ['fingerprint', $fingerprint], ['version', op('Add', attr($character, 'version'), 1)]])]]);
    }
    security__audit($db, attr($ctx, 'user'), 'character.play_sheet_saved', ('Updated the deluxe play sheet for ' . fmt(attr($character, 'name'), null) . '.'));
    if (truth($autosave)) {
        pk_commit($db);
        return workspace__autosave_response($ctx, $character);
    }
    return ui__redirect($ctx, ('/characters/' . fmt(attr($character, 'id'), null)), 'Character sheet saved.');
}

function workspace__autosave_response($ctx, $character) {
    $owner = method(attr($ctx, 'db'), 'get', model('User'), attr($character, 'owner_id'));
    $campaign = (truth(attr($character, 'campaign_id')) ? method(attr($ctx, 'db'), 'get', model('Campaign'), attr($character, 'campaign_id')) : null);
    $gm = (truth($campaign) ? method(attr($ctx, 'db'), 'get', model('User'), attr($campaign, 'owner_id')) : null);
    $catalog = rule_catalog__load_catalog(attr($ctx, 'db'));
    $values = deluxe_sheet__sheet_values($character, $owner, $campaign, $gm, ...['progression_catalog' => $catalog]);
    $locked = sheet_calculations__calculated_fields($character, $values, $catalog);
    $groups = equipment_state__equipment_groups($character, $values);
    return pk_JSONResponse(mapping([['version', attr($character, 'version')], ['name', attr($character, 'name')], ['can_level_up', ((truth($_v = ((truth($_v = attr($character, 'is_npc'))) ? $_v : op('Eq', attr(attr($ctx, 'user'), 'id'), attr($character, 'owner_id'))))) ? level_up__available($character, $campaign, $catalog) : $_v)], ['equipment_groups', $groups], ['equipment_state', equipment_state__equipped_values($values)], ['combat_gear_rows', equipment_state__combat_gear_rows($character, $groups)], ['values', (function() use (&$locked, &$values) { $_out = new Bag([], 'map'); foreach (seq($locked) as $key) { $_out[$key] = at($values, $key); } return $_out; })()], ['readonly', pk_sorted($locked)], ['formulas', sheet_formulas__sheet_formulas($character, $values, $catalog)], ['equipment_fields', (function() use (&$character, &$values) { $_out = new Bag([], 'map'); foreach (seq(equipment_effects__contributions($character, $values)) as $key) { $_out[$key] = at($values, $key); } return $_out; })()], ['equipment_effects', equipment_effects__contributions($character, $values)], ['armor_links', armor__sheet_armor_links($values, $character, $catalog)], ['weapon_links', weapons__sheet_weapon_links($values, $character, $catalog)], ['feature_links', feature_links__sheet_feature_links($values, $character, $catalog)], ['trait_defenses', trait_defenses__trait_defenses($character, $values)]]), ...['headers' => mapping([['Cache-Control', 'no-store']])]);
}

function workspace__change_treasure($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $form = security__read_form($ctx);
    $character = security__get_character($ctx, $character_id);
    method($db, 'refresh', $character, ...['with_for_update' => true]);
    $character = security__get_character($ctx, $character_id);
    $request_id = pk_str(method($form, 'get', 'request_id', ''));
    if (truth(!truth(pk_re_fullmatch('[a-f0-9]{32}', $request_id)))) {
        throw pk_HTTPException(422, 'Enter a valid coin operation identifier.');
    }
    $data = ((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([]));
    $fingerprint = security__digest(pk_json_dumps(pk_sorted((function() use (&$form) { $_out = new Bag([], 'list'); foreach (seq(method($form, 'multi_items')) as [$key, $value]) { if (!truth(op('NotEq', $key, 'csrf'))) continue; $_out[] = new Bag([$key, $value], 'list'); } return $_out; })())));
    $previous = method($data, 'get', 'coin_operation', mapping([]));
    if (truth(((truth($_v = op('Eq', method($previous, 'get', 'id'), $request_id))) ? op('Eq', method($previous, 'get', 'actor'), attr(attr($ctx, 'user'), 'id')) : $_v))) {
        if (truth(((truth($_v = op('NotEq', method($previous, 'get', 'fingerprint'), $fingerprint))) ? $_v : op('NotEq', method($previous, 'get', 'version'), attr($character, 'version'))))) {
            throw pk_HTTPException(409, 'The character changed after this coin operation. Reload the sheet.');
        }
        return character_weapons__purchase_response($ctx, $character);
    }
    workspace__verify_version($form, $character);
    $coin = pk_str(method($form, 'get', 'coin', ''));
    $action = pk_str(method($form, 'get', 'action', ''));
    if (truth(((truth($_v = op('NotIn', $coin, setting('treasure_COINS')))) ? $_v : op('NotIn', $action, new Bag(['add', 'remove'], 'set'))))) {
        throw pk_HTTPException(422, 'Choose a coin type and action.');
    }
    $values = character_weapons__character_values($ctx, $character);
    $key = op('Add', 'money.', $coin);
    if (truth(op('Eq', $action, 'add'))) {
        $amount = security__integer($form, 'amount', 1, 1000000000);
        $value = op('Add', pk_Decimal(((truth($_v = at($values, $key))) ? $_v : '0')), $amount);
    } else {
        $value = pk_Decimal(0);
    }
    $changes = mapping([[$key, pk_format($value, 'f')]]);
    treasure__treasure(mapping([$values, $changes]));
    treasure__record_coin_change($db, $character, attr($ctx, 'user'), op('Add', 'chest_', $action), $values, mapping([$values, $changes]));
    $character->play_data = mapping([$data, $changes, ['coin_operation', mapping([['id', $request_id], ['actor', attr(attr($ctx, 'user'), 'id')], ['fingerprint', $fingerprint], ['version', op('Add', attr($character, 'version'), 1)]])]]);
    pk_commit($db);
    return character_weapons__purchase_response($ctx, $character);
}

function workspace__sheet_feat_rules($ctx, $character) {
    $owner = method(attr($ctx, 'db'), 'get', model('User'), attr($character, 'owner_id'));
    $campaign = (truth(attr($character, 'campaign_id')) ? method(attr($ctx, 'db'), 'get', model('Campaign'), attr($character, 'campaign_id')) : null);
    $catalog = rule_catalog__load_catalog(attr($ctx, 'db'));
    $values = deluxe_sheet__sheet_values($character, $owner, $campaign, ...['progression_catalog' => $catalog]);
    return new Bag([$values, level_up__sheet_feat_context($character, $catalog, $values)], 'list');
}

function workspace__character_spell_options($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $character = security__get_character($ctx, $character_id);
    $record = method($db, 'get', model('RuleCatalog'), 1);
    $overrides = (truth($record) ? method(attr($record, 'data'), 'get', 'spell_overrides', mapping([])) : mapping([]));
    $entries = (function() use (&$overrides) { $_out = new Bag([], 'list'); foreach (seq(method(catalog_admin__spell_defaults(), 'items')) as [$key, $spell]) { $_out[] = method($overrides, 'get', $key, $spell); } return $_out; })();
    return pk_JSONResponse(mapping([['spells', (function() use (&$entries) { $_out = new Bag([], 'list'); foreach (seq($entries) as $item) { $_out[] = mapping([['name', at($item, 'name')], ['url', weapons__safe_weapon_url(at($item, 'url'))], ['levels', at($item, 'levels')]]); } return $_out; })()], ['class_name', attr($character, 'class_name')]]), ...['headers' => mapping([['Cache-Control', 'no-store']])]);
}

function workspace__sheet_class_ability_context($ctx, $character) {
    $catalog = rule_catalog__load_catalog(attr($ctx, 'db'));
    $owner = method(attr($ctx, 'db'), 'get', model('User'), attr($character, 'owner_id'));
    $campaign = (truth(attr($character, 'campaign_id')) ? method(attr($ctx, 'db'), 'get', model('Campaign'), attr($character, 'campaign_id')) : null);
    $values = deluxe_sheet__sheet_values($character, $owner, $campaign, ...['progression_catalog' => $catalog]);
    [$entries, $profiles] = class_abilities__class_abilities($catalog, class_catalog__character_classes($character, $catalog));
    $freeform = (function() use (&$profiles) { $_out = new Bag([], 'set'); foreach (seq(method($profiles, 'items')) as [$key, $profile]) { foreach (seq(at($profile, 'levels')) as $row) { foreach (seq(level_up__feature_choices($row)) as $label) { if (!truth(((truth($_v = op('NotIn', 'feat', method($label, 'casefold')))) ? op('NotEq', feature_links__ability_name($label), 'weapon training') : $_v))) continue; $_out[] = new Bag([$key, feature_links__ability_name($label)], 'list'); } } } return $_out; })();
    $options = (function() use (&$entries, &$freeform) { $_out = new Bag([], 'map'); foreach (seq($entries) as $item) { $_out[at($item, 'id')] = mapping([$item, ['freeform', op('In', new Bag([at($item, 'class_id'), feature_links__ability_name(at($item, 'name'))], 'list'), $freeform)]]); } return $_out; })();
    $blocks = feature_links__sheet_ability_blocks($values, $character, $catalog);
    return new Bag([$catalog, $owner, $campaign, $values, $options, $blocks], 'list');
}

function workspace__character_class_ability_options($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $character = security__get_character($ctx, $character_id);
    [$_, $_, $_, $_, $options, $blocks] = workspace__sheet_class_ability_context($ctx, $character);
    $owned = (function() use (&$blocks) { $_out = new Bag([], 'set'); foreach (seq(method(at($blocks, 'catalog_entries'), 'values')) as $item) { $_out[] = at($item, 'id'); } return $_out; })();
    return pk_JSONResponse(mapping([['options', (function() use (&$options, &$owned) { $_out = new Bag([], 'list'); foreach (seq(method($options, 'items')) as [$key, $item]) { $_out[] = mapping([$item, ['owned', op('In', $key, $owned)]]); } return $_out; })()]]), ...['headers' => mapping([['Cache-Control', 'no-store']])]);
}

function workspace__character_class_ability_update($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $form = security__read_form($ctx);
    $character = security__get_character($ctx, $character_id);
    method($db, 'refresh', $character, ...['with_for_update' => true]);
    security__get_character($ctx, $character_id);
    workspace__verify_version($form, $character);
    [$catalog, $owner, $campaign, $values, $options, $blocks] = workspace__sheet_class_ability_context($ctx, $character);
    $key = security__field($form, 'ability', 500);
    $item = method($options, 'get', $key);
    if (truth(!truth($item))) {
        throw pk_HTTPException(422, 'Choose an ability from this character’s class catalog.');
    }
    $removing = method(attr(attr($request, 'url'), 'path'), 'endswith', '/remove');
    $owned = (function() use (&$blocks) { $_out = new Bag([], 'set'); foreach (seq(method(at($blocks, 'catalog_entries'), 'values')) as $entry) { $_out[] = at($entry, 'id'); } return $_out; })();
    if (truth(((truth($_v = $removing)) ? op('NotIn', $key, $owned) : $_v))) {
        throw pk_HTTPException(422, 'Choose a class ability on this sheet.');
    }
    if (truth(((truth($_v = !truth($removing))) ? op('In', $key, $owned) : $_v))) {
        throw pk_HTTPException(409, 'That class ability is already on the sheet.');
    }
    $data = mapping([((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), equipment_effects__persist_effects($character, $values)]);
    $state = method($data, 'get', 'class_ability_changes', mapping([]));
    [$added, $removed] = new Bag([pk_set(method($state, 'get', 'added', new Bag([], 'list'))), pk_set(method($state, 'get', 'removed', new Bag([], 'list')))], 'list');
    if (truth($removing)) {
        method($added, 'discard', $key);
        method($removed, 'add', $key);
    } else {
        method($added, 'add', $key);
        method($removed, 'discard', $key);
    }
    if (truth(((truth($_v = !truth($removing))) ? at($item, 'freeform') : $_v))) {
        $matching = (function() use (&$item, &$values) { $_out = new Bag([], 'list'); foreach (seq(pk_range(56)) as $row) { if (!truth(op('Eq', feature_links__ability_name(at(method(at($values, ('feature.' . fmt($row, null))), 'split', ':', 1), 0)), feature_links__ability_name(at($item, 'name'))))) continue; $_out[] = $row; } return $_out; })();
        if (truth(((truth($_v = $matching)) ? op('NotIn', ':', at($values, ('feature.' . fmt(at($matching, 0), null)))) : $_v))) {
            $data[('feature.' . fmt(at($matching, 0), null))] = op('Add', at($values, ('feature.' . fmt(at($matching, 0), null))), ': ');
        }
        if (truth(!truth($matching))) {
            $row = pk_next((function() use (&$values) { $_out = new Bag([], 'list'); foreach (seq(pk_range(56)) as $row) { if (!truth(!truth(at($values, ('feature.' . fmt($row, null)))))) continue; $_out[] = $row; } return $_out; })(), null);
            if (truth(($row === null))) {
                throw pk_HTTPException(422, 'The feats and abilities section is full.');
            }
            $data[('feature.' . fmt($row, null))] = op('Add', at($item, 'name'), ': ');
        }
    }
    $data['class_ability_changes'] = mapping([['added', pk_sorted($added)], ['removed', pk_sorted($removed)]]);
    $character->play_data = $data;
    $updated = deluxe_sheet__sheet_values($character, $owner, $campaign, ...['progression_catalog' => $catalog]);
    $character->play_data = mapping([$data, equipment_effects__persist_effects($character, $updated)]);
    $action = (truth($removing) ? 'removed' : 'added');
    security__audit($db, attr($ctx, 'user'), op('Add', 'character.class_ability_', $action), (fmt(method($action, 'capitalize'), null) . ' ' . fmt(at($item, 'name'), null) . ' for ' . fmt(attr($character, 'name'), null) . '.'));
    pk_commit($db);
    $anchor = isset(dataset('psionics')[$item['class_id']]) ? '#psionics' : '#abilities-skills';
    return pk_JSONResponse(mapping([['location', ('/characters/' . fmt(attr($character, 'id'), null) . $anchor)]]), ...['status_code' => (truth($removing) ? 200 : 201)]);
}

function workspace__character_feature_options($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $character = security__get_character($ctx, $character_id);
    [$_, $rules] = workspace__sheet_feat_rules($ctx, $character);
    return pk_JSONResponse(mapping([['options', mapping([['feat', level_up__sheet_feat_options($rules)]])], ['targets', at($rules, 'feat_targets')]]), ...['headers' => mapping([['Cache-Control', 'no-store']])]);
}

function workspace__character_feature_add($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $form = security__read_form($ctx);
    $character = security__get_character($ctx, $character_id);
    method($db, 'refresh', $character, ...['with_for_update' => true]);
    security__get_character($ctx, $character_id);
    workspace__verify_version($form, $character);
    $kind = security__field($form, 'kind', 10);
    $name = security__field($form, 'feature', 150);
    if (truth(op('NotEq', $kind, 'feat'))) {
        throw pk_HTTPException(422, 'Choose an available feat.');
    }
    $target = security__field($form, 'target', 100, ...['required' => false]);
    [$values, $rules] = workspace__sheet_feat_rules($ctx, $character);
    $errors = new Bag([], 'list');
    level_up__validate_feats($rules, new Bag([mapping([['feature', 'feat'], ['choice', $name], ['target', $target]])], 'list'), '', $errors);
    if (truth($errors)) {
        throw pk_HTTPException(422, at($errors, 0));
    }
    if (truth(($choice = method(at(at($rules, 'feat_catalog'), $name), 'get', 'choice')))) {
        $name = (fmt($name, null) . ' (' . fmt(at(at(at($rules, 'feat_targets'), $choice), $target), null) . ')');
    }
    $keys = (function() { $_out = new Bag([], 'list'); foreach (seq(pk_range(56)) as $row) { $_out[] = ('feature.' . fmt($row, null)); } return $_out; })();
    if (truth(pk_any((function() use (&$keys, &$name, &$values) { $_out = new Bag([], 'list'); foreach (seq($keys) as $key) { $_out[] = op('Eq', feature_links__normalized(at($values, $key)), feature_links__normalized($name)); } return $_out; })()))) {
        throw pk_HTTPException(409, 'That entry is already on the character sheet.');
    }
    $key = pk_next((function() use (&$keys, &$values) { $_out = new Bag([], 'list'); foreach (seq($keys) as $key) { if (!truth(!truth(at($values, $key)))) continue; $_out[] = $key; } return $_out; })(), null);
    if (truth(($key === null))) {
        throw pk_HTTPException(422, 'The feats and abilities section is full.');
    }
    $character->play_data = mapping([((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), [$key, $name]]);
    security__audit($db, attr($ctx, 'user'), 'character.feature_added', ('Added ' . fmt($name, null) . ' to ' . fmt(attr($character, 'name'), null) . '.'));
    pk_commit($db);
    return pk_JSONResponse(mapping([['location', ('/characters/' . fmt(attr($character, 'id'), null) . '#abilities-skills')]]), ...['status_code' => 201]);
}

function workspace__character_feature_remove($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $form = security__read_form($ctx);
    $character = security__get_character($ctx, $character_id);
    method($db, 'refresh', $character, ...['with_for_update' => true]);
    security__get_character($ctx, $character_id);
    workspace__verify_version($form, $character);
    $row = security__integer($form, 'row', 0, 55);
    $owner = method($db, 'get', model('User'), attr($character, 'owner_id'));
    $campaign = (truth(attr($character, 'campaign_id')) ? method($db, 'get', model('Campaign'), attr($character, 'campaign_id')) : null);
    $catalog = rule_catalog__load_catalog($db);
    $values = deluxe_sheet__sheet_values($character, $owner, $campaign, ...['progression_catalog' => $catalog]);
    $name = method(sheet_feats__removable_rows($character, $values, $catalog, feature_links__sheet_ability_blocks($values, $character, $catalog)), 'get', $row);
    if (truth(!truth($name))) {
        throw pk_HTTPException(422, 'Choose a removable feat.');
    }
    sheet_feats__remove_feat($character, $values, $catalog, $row, $name);
    security__audit($db, attr($ctx, 'user'), 'character.feat_removed', ('Removed ' . fmt($name, null) . ' from ' . fmt(attr($character, 'name'), null) . '.'));
    pk_commit($db);
    return pk_JSONResponse(mapping([['location', ('/characters/' . fmt(attr($character, 'id'), null) . '#abilities-skills')]]));
}

function workspace__level_up_character($ctx, $character_id) {
    $character = security__get_character($ctx, $character_id);
    if (truth(((truth($_v = !truth(attr($character, 'is_npc')))) ? op('NotEq', attr($character, 'owner_id'), attr(attr($ctx, 'user'), 'id')) : $_v))) {
        throw pk_HTTPException(403, 'Only the character\'s owner can advance their level.');
    }
    return $character;
}

function workspace__render_level_up($ctx, $character, $advancement, $form = null, $errors = UNSET_ARG) {
    if ($errors === UNSET_ARG) $errors = new Bag([], 'list');
    $response = ui__render($ctx, 'level_up.html', ...['title' => 'Level up', 'character' => $character, 'advancement' => $advancement, 'abilities' => setting('pf1_data_ABILITIES'), 'class_index' => setting('level_up_CLASS_INDEX'), 'feat_options' => (truth($advancement) ? level_up__feat_options($advancement) : mapping([])), 'submitted' => ((truth($_v = $form)) ? $_v : mapping([])), 'errors' => $errors]);
    if (truth($errors)) {
        $response->status_code = 422;
    }
    return $response;
}

function workspace__character_class_levels_page($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $character = workspace__level_up_character($ctx, $character_id);
    $catalog = rule_catalog__load_catalog($db);
    $levels = class_catalog__character_classes($character, $catalog);
    $options = pk_sorted((function() use (&$catalog) { $_out = new Bag([], 'list'); foreach (seq(setting('pf1_data_CLASSES')) as $key) { $_out[] = new Bag([$key, at(class_catalog__class_profile($catalog, $key), 'name')], 'list'); } return $_out; })(), ...['key' => fn($item) => method(at($item, 1), 'casefold')]);
    $data = ((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([]));
    $editable = ((truth($_v = !truth(attr($character, 'sheet_data')))) ? !truth(((truth($_v = method($data, 'get', 'advancement_history'))) ? $_v : method($data, 'get', 'manual_class_progression'))) : $_v);
    return ui__render($ctx, 'character_classes.html', ...['title' => 'Class Levels', 'character' => $character, 'levels' => $levels, 'options' => $options, 'editable' => $editable, 'can_level_up' => level_up__available($character, (truth(attr($character, 'campaign_id')) ? method($db, 'get', model('Campaign'), attr($character, 'campaign_id')) : null), $catalog)]);
}

function workspace__character_class_levels_save($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $character = workspace__level_up_character($ctx, $character_id);
    $form = security__read_form($ctx, ...['max_fields' => 100]);
    if (truth(attr($character, 'is_npc'))) {
        security__get_campaign($ctx, attr($character, 'campaign_id'), ...['manage' => true, 'lock' => true]);
    }
    method($db, 'refresh', $character, ...['with_for_update' => true]);
    $character = workspace__level_up_character($ctx, $character_id);
    workspace__verify_version($form, $character);
    $data = ((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([]));
    if (truth(method($data, 'get', 'manual_class_progression'))) {
        throw pk_HTTPException(409, 'This NPC’s published class progression is recorded on its sheet.');
    }
    if (truth(((truth($_v = attr($character, 'sheet_data'))) ? $_v : method($data, 'get', 'advancement_history')))) {
        throw pk_HTTPException(409, 'Use the level-up wizard to advance this character’s class levels.');
    }
    $levels = mapping([]);
    foreach (seq(setting('pf1_data_CLASSES')) as $key) {
        if (truth(op('NotIn', method($form, 'get', ('level.' . fmt($key, null)), ''), new Bag(['', '0'], 'list')))) {
            $levels[$key] = security__integer($form, ('level.' . fmt($key, null)), 1, 20);
        }
    }
    if (truth(op('NotEq', pk_sum(method($levels, 'values')), attr($character, 'level')))) {
        throw pk_HTTPException(422, ('Class levels must add up to character level ' . fmt(attr($character, 'level'), null) . '.'));
    }
    if (truth(pk_any((function() use (&$levels) { $_out = new Bag([], 'list'); foreach (seq(setting('level_up_EXCLUSIVE_CLASSES')) as $group) { $_out[] = op('Gt', pk_len(op('BitAnd', $group, method($levels, 'keys'))), 1); } return $_out; })()))) {
        throw pk_HTTPException(422, 'Choose only one version of each class.');
    }
    $favored = security__field($form, 'favored_class', 64);
    $second = security__field($form, 'second_favored', 64, false);
    if (truth(((truth($_v = op('NotIn', $favored, setting('pf1_data_CLASSES')))) ? $_v : ((truth($_v = $second)) ? ((truth($_v = op('NotIn', $second, setting('pf1_data_CLASSES')))) ? $_v : ((truth($_v = op('Eq', $second, $favored))) ? $_v : op('NotEq', method(attr($character, 'ancestry'), 'casefold'), 'half-elf'))) : $_v)))) {
        throw pk_HTTPException(422, 'Choose valid favored classes.');
    }
    $catalog = rule_catalog__load_catalog($db);
    $old = class_catalog__character_classes($character, $catalog);
    $order = (function() use (&$favored, &$levels, &$old) { $_out = new Bag([], 'map'); foreach (seq(pk_dict_fromkeys(new Bag([...seq($old), $favored, ...seq($levels)], 'list'))) as $key) { if (!truth(op('In', $key, $levels))) continue; $_out[$key] = at($levels, $key); } return $_out; })();
    $previous_casters = class_catalog__casting_class_keys($catalog, $old);
    $casters = class_catalog__casting_class_keys($catalog, $order);
    if (truth(((truth($_v = op('NotEq', sliceOf($previous_casters, null, 1, null), sliceOf($casters, null, 1, null)))) ? ((truth($_v = $previous_casters)) ? pk_any((function() use (&$data) { $_out = new Bag([], 'list'); foreach (seq(method($data, 'items')) as [$key, $value]) { if (!truth(method($key, 'startswith', new Bag(['spell.', 'spellbook.'], 'list')))) continue; $_out[] = $value; } return $_out; })()) : $_v) : $_v))) {
        throw pk_HTTPException(422, 'Keep the first casting class while the sheet has saved spells or slots.');
    }
    foreach (seq(sliceOf($previous_casters, 1, null, null)) as $key) {
        if (truth(((truth($_v = op('NotIn', $key, $casters))) ? pk_any((function() use (&$data, &$key) { $_out = new Bag([], 'list'); foreach (seq(method($data, 'items')) as [$field, $value]) { if (!truth(method($field, 'startswith', ('spellbook.' . fmt($key, null) . '.')))) continue; $_out[] = $value; } return $_out; })()) : $_v))) {
            throw pk_HTTPException(422, ('Clear the saved ' . fmt(at(class_catalog__class_profile($catalog, $key), 'name'), null) . ' spells and slots before removing that class.'));
        }
    }
    $favored_classes = (truth($second) ? new Bag([$favored, $second], 'list') : new Bag([$favored], 'list'));
    $saved_favored = method($data, 'get', 'favored_classes', new Bag([], 'list'));
    if (truth(op('NotEq', sliceOf($favored_classes, null, pk_len($saved_favored), null), $saved_favored))) {
        throw pk_HTTPException(422, 'Saved favored classes cannot be changed.');
    }
    $character->play_data = mapping([$data, ['class_levels', pk_list(method($order, 'items'))], ['favored_classes', $favored_classes]]);
    if (truth(op('NotEq', $order, $old))) {
        $character->class_name = (truth(op('Gt', pk_len($order), 1)) ? class_catalog__class_summary($catalog, $order) : at(class_catalog__class_profile($catalog, pk_next(pk_iter($order))), 'name'));
    }
    security__audit($db, attr($ctx, 'user'), 'character.classes_updated', ('Updated class levels for ' . fmt(attr($character, 'name'), null) . '.'));
    return ui__redirect($ctx, ('/characters/' . fmt(attr($character, 'id'), null) . '#class-progression-title'), 'Class levels saved.');
}

function workspace__character_level_up_page($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $character = workspace__level_up_character($ctx, $character_id);
    return workspace__render_level_up($ctx, $character, level_up__plan($ctx, $character, method(attr($request, 'query_params'), 'get', 'class_id'), method(attr($request, 'query_params'), 'get', 'specialization')));
}

function workspace__character_level_up_submit($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $character = workspace__level_up_character($ctx, $character_id);
    $form = security__read_form($ctx, ...['max_fields' => 200]);
    $campaign_id = attr($character, 'campaign_id');
    if (truth($campaign_id)) {
        if (truth(attr($character, 'is_npc'))) {
            security__get_campaign($ctx, $campaign_id, ...['manage' => true, 'lock' => true]);
        } else {
            method($db, 'get', model('Campaign'), $campaign_id, ...['with_for_update' => true, 'populate_existing' => true]);
        }
    }
    method($db, 'refresh', $character, ...['with_for_update' => true]);
    workspace__verify_version($form, $character);
    if (truth(((truth($_v = op('NotEq', attr($character, 'campaign_id'), $campaign_id))) ? $_v : ((truth($_v = !truth(attr($character, 'is_npc')))) ? op('NotEq', attr($character, 'owner_id'), attr(attr($ctx, 'user'), 'id')) : $_v)))) {
        throw pk_HTTPException(409, 'The character\'s campaign or owner changed. Reload the wizard.');
    }
    $advancement = level_up__plan($ctx, $character, security__field($form, 'class_id', 64, false), security__field($form, 'specialization', 16, false));
    if (truth(((truth($_v = !truth($advancement))) ? $_v : op('NotEq', security__integer($form, 'target', 2, 20), at($advancement, 'target'))))) {
        throw pk_HTTPException(409, 'The character is no longer eligible for this level. Reload the wizard.');
    }
    $errors = level_up__submit($character, $advancement, $form);
    if (truth($errors)) {
        return workspace__render_level_up($ctx, $character, $advancement, $form, $errors);
    }
    security__audit($db, attr($ctx, 'user'), 'character.level_up', (fmt(attr($character, 'name'), null) . ' advanced to level ' . fmt(attr($character, 'level'), null) . '.'));
    $location = ('/characters/' . fmt(attr($character, 'id'), null));
    if (truth(op('Lt', attr($character, 'level'), at($advancement, 'eligible_level')))) {
        $location = op('Add', $location, '/level-up');
    }
    return ui__redirect($ctx, $location, ('Advanced to level ' . fmt(attr($character, 'level'), null) . '.'));
}

function workspace__character_edit($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $character = security__get_character($ctx, $character_id);
    $options = (truth(attr($character, 'is_npc')) ? mapping([]) : workspace__character_options($ctx));
    return ui__render($ctx, 'character_form.html', ...['title' => (truth(attr($character, 'is_npc')) ? 'Edit NPC' : 'Edit character'), 'character' => $character, ...pairs($options)]);
}

function workspace__character_update($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $character = security__get_character($ctx, $character_id);
    $form = security__read_form($ctx);
    workspace__verify_version($form, $character);
    $values = workspace__character_values($ctx, $form, $character);
    if (truth(((truth($_v = pk_any((function() use (&$character) { $_out = new Bag([], 'list'); foreach (seq(new Bag(['advancement_history', 'class_levels'], 'list')) as $key) { $_out[] = method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', $key); } return $_out; })()))) ? op('NotEq', at($values, 'class_name'), attr($character, 'class_name')) : $_v))) {
        throw pk_HTTPException(422, 'Use Class Levels on the character sheet to manage classes.');
    }
    if (truth(((truth($_v = attr($character, 'sheet_data'))) ? pk_any((function() use (&$character, &$values) { $_out = new Bag([], 'list'); foreach (seq(new Bag(['ancestry', 'class_name'], 'list')) as $key) { $_out[] = op('NotEq', at($values, $key), pk_getattr($character, $key)); } return $_out; })()) : $_v))) {
        throw pk_HTTPException(422, 'Use Edit creation sheet to change race or class.');
    }
    $old_speed = (truth(attr($character, 'campaign_id')) ? advancement__track(method($db, 'get', model('Campaign'), attr($character, 'campaign_id'))) : 'slow');
    foreach (seq(method($values, 'items')) as [$key, $value]) {
        pk_setattr($character, $key, $value);
    }
    advancement__preserve_xp($character, $old_speed);
    if (truth(attr($character, 'sheet_data'))) {
        $character->sheet_data = mapping([attr($character, 'sheet_data'), ['input', mapping([at(attr($character, 'sheet_data'), 'input'), ['name', attr($character, 'name')], ['notes', attr($character, 'notes')], ['owner_id', attr($character, 'owner_id')], ['campaign_id', attr($character, 'campaign_id')]])]]);
    }
    security__audit($db, attr($ctx, 'user'), 'character.updated', ('Updated character ' . fmt(attr($character, 'name'), null) . '.'));
    return ui__redirect($ctx, ('/characters/' . fmt(attr($character, 'id'), null)), 'Character saved.');
}

function workspace__character_delete($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $character = security__get_character($ctx, $character_id);
    if (truth(!truth(security__can_delete_character(attr($ctx, 'user'), $character)))) {
        throw pk_HTTPException(403, 'Only the character\'s owner or an Admin can delete it.');
    }
    $form = security__read_form($ctx);
    workspace__verify_version($form, $character);
    if (truth(op('NotEq', security__field($form, 'confirm_name'), attr($character, 'name')))) {
        throw pk_HTTPException(422, 'Type the character\'s name to confirm deletion.');
    }
    security__audit($db, attr($ctx, 'user'), 'character.deleted', ('Deleted character ' . fmt(attr($character, 'name'), null) . '.'));
    method($db, 'delete', $character);
    if (truth(attr($character, 'is_npc'))) {
        return ui__redirect($ctx, ('/campaigns/' . fmt(attr($character, 'campaign_id'), null) . '#npcs'), 'NPC permanently deleted.');
    }
    return ui__redirect($ctx, '/characters', 'Character permanently deleted.');
}
