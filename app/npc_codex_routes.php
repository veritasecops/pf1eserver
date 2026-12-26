<?php

function npc_codex_routes__filter_query($filters) {
    return pk_urlencode((function() use (&$filters) { $_out = new Bag([], 'map'); foreach (seq(method(mapping([['q', at($filters, 'search')], at($filters, 'selected')]), 'items')) as [$key, $value]) { if (!truth($value)) continue; $_out[$key] = $value; } return $_out; })());
}

function npc_codex_routes__page_query($filters) {
    $query = npc_codex_routes__filter_query($filters);
    return (truth($query) ? (fmt($query, null) . '&page=' . fmt(at($filters, 'page'), null)) : ('page=' . fmt(at($filters, 'page'), null)));
}

function npc_codex_routes__render_codex($ctx, $campaign = null, $key = null) {
    $items = npc_codex__codex_entries(rule_catalog__load_catalog(attr($ctx, 'db')));
    $filters = npc_codex__browse(attr(attr($ctx, 'request'), 'query_params'), $items);
    $base = (truth($campaign) ? method(setting('npc_codex_routes_CAMPAIGN_CODEX'), 'format', ...['campaign_id' => attr($campaign, 'id')]) : setting('npc_codex_routes_ADMIN_CODEX'));
    $entry = (truth(($key !== null)) ? method($items, 'get', $key) : null);
    if (truth(((truth($_v = ($key !== null))) ? ($entry === null) : $_v))) {
        throw pk_HTTPException(404, 'NPC codex entry not found.');
    }
    return ui__render($ctx, 'npc_codex.html', ...['title' => (truth($entry) ? at($entry, 'name') : 'NPC Codex'), 'campaign' => $campaign, 'base' => $base, 'entry' => $entry, 'entry_key' => $key, 'list_query' => npc_codex_routes__page_query($filters), 'query' => npc_codex_routes__filter_query($filters), 'references' => (truth($entry) ? npc_codex_links__codex_references($key, $entry) : null), 'class_label' => 'npc_codex__class_label', ...pairs($filters)]);
}

function npc_codex_routes__admin_codex($request, $key = null, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    return npc_codex_routes__render_codex($ctx, ...['key' => $key]);
}

function npc_codex_routes__render_editor($ctx, $key, $item, $version, $values = null, $error = null) {
    $return_url = npc_codex_routes__editor_return_url($ctx);
    $response = ui__render($ctx, 'npc_codex_edit.html', ...['title' => ('Edit ' . fmt(at($item, 'name'), null)), 'key' => $key, 'item' => $item, 'values' => (truth(($values === null)) ? npc_codex_editor__editor_values($item) : $values), 'version' => $version, 'sections' => setting('npc_codex_editor_SECTIONS'), 'categories' => sliceOf(setting('npc_codex_CATEGORIES'), null, -(1), null), 'abilities' => setting('pf1_data_ABILITIES'), 'alignments' => setting('pf1_data_ALIGNMENTS'), 'sizes' => setting('sheet_calculations_SIZE_MODIFIERS'), 'error' => $error, 'back_url' => ((truth($_v = $return_url)) ? $_v : (fmt(setting('npc_codex_routes_ADMIN_CODEX'), null) . '/' . fmt($key, null)))]);
    if (truth($error)) {
        $response->status_code = 422;
    }
    return $response;
}

function npc_codex_routes__editor_return_url($ctx) {
    $params = attr(attr($ctx, 'request'), 'query_params');
    if (truth(op('NotEq', method($params, 'get', 'from'), 'list'))) {
        return null;
    }
    $filters = npc_codex__browse($params, npc_codex__codex_entries(rule_catalog__load_catalog(attr($ctx, 'db'))));
    return (fmt(setting('npc_codex_routes_ADMIN_CODEX'), null) . '?' . fmt(npc_codex_routes__page_query($filters), null));
}

function npc_codex_routes__editable_entry($key, $catalog) {
    $original = method(npc_codex__entries(), 'get', $key);
    if (truth(($original === null))) {
        throw pk_HTTPException(404, 'NPC codex entry not found.');
    }
    $edit = method(method($catalog, 'get', 'npc_codex_overrides', mapping([])), 'get', $key);
    return (truth($edit) ? new Bag([at($edit, 'entry'), at($edit, 'version')], 'list') : new Bag([$original, 0], 'list'));
}

function npc_codex_routes__edit_codex_npc($key, $request, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    [$item, $version] = npc_codex_routes__editable_entry($key, rule_catalog__load_catalog($db));
    return npc_codex_routes__render_editor($ctx, $key, $item, $version);
}

function npc_codex_routes__save_codex_npc($key, $request, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    $form = security__read_form($ctx);
    $record = catalog_admin__record_for($ctx, ...['lock' => true]);
    [$item, $version] = npc_codex_routes__editable_entry($key, attr($record, 'data'));
    if (truth(op('NotEq', security__integer($form, 'version', 0, op('Sub', op('Pow', 2, 31), 1)), $version))) {
        throw pk_HTTPException(409, 'This NPC changed while you were editing it. Reload the entry and reapply your changes.');
    }
    try {
        $updated = npc_codex_editor__parse_entry($form, $item, attr($record, 'data'));
    } catch (HttpFailure $error) {
        return npc_codex_routes__render_editor($ctx, $key, $item, $version, ...['values' => $form, 'error' => attr($error, 'detail')]);
    }
    $overrides = method(attr($record, 'data'), 'get', 'npc_codex_overrides', mapping([]));
    $record->data = mapping([attr($record, 'data'), ['npc_codex_overrides', mapping([$overrides, [$key, mapping([['entry', $updated], ['version', op('Add', $version, 1)]])]])]]);
    $record->updated_by = attr(attr($ctx, 'user'), 'id');
    $record->updated_at = pk_utcnow();
    security__audit($db, attr($ctx, 'user'), 'npc_codex.updated', ('Updated ' . fmt(at($updated, 'name'), null) . ' in the NPC Codex.'));
    return ui__redirect($ctx, ((truth($_v = npc_codex_routes__editor_return_url($ctx))) ? $_v : (fmt(setting('npc_codex_routes_ADMIN_CODEX'), null) . '/' . fmt($key, null))), 'NPC Codex entry saved.');
}

function npc_codex_routes__campaign_codex($campaign_id, $request, $key = null, $db = null) {
    $ctx = security__context($request, $db);
    $campaign = security__get_campaign($ctx, $campaign_id, ...['manage' => true]);
    return npc_codex_routes__render_codex($ctx, ...['campaign' => $campaign, 'key' => $key]);
}

function npc_codex_routes__add_codex_npc($campaign_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $campaign = security__get_campaign($ctx, $campaign_id, ...['manage' => true, 'lock' => true]);
    $form = security__read_form($ctx);
    $key = security__field($form, 'npc_key', 120);
    $catalog = rule_catalog__load_catalog($db);
    $entry = method(npc_codex__codex_entries($catalog), 'get', $key);
    if (truth(($entry === null))) {
        throw pk_HTTPException(404, 'NPC codex entry not found.');
    }
    $character = npc_codex__make_character($entry, $campaign, $catalog);
    method($db, 'add', $character);
    method($db, 'flush');
    security__audit($db, attr($ctx, 'user'), 'campaign.npc_codex_added', ('Added ' . fmt(attr($character, 'name'), null) . ' to ' . fmt(attr($campaign, 'name'), null) . ' from the NPC Codex.'));
    return ui__redirect($ctx, ('/characters/' . fmt(attr($character, 'id'), null)), (fmt(attr($character, 'name'), null) . ' added to the campaign.'));
}
