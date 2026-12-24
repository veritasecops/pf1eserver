<?php

function portraits__uploaded_portrait($ctx, $maximum_side = 768, $label = 'character image') {
    if (truth(!truth(method(attr(attr($ctx, 'request'), 'headers'), 'get', 'content-length')))) {
        throw pk_HTTPException(411, 'The image upload must specify its length.');
    }
    $form = security__read_form($ctx, ...['max_fields' => 4, 'max_files' => 1]);
    $upload = method($form, 'get', 'portrait');
    if (truth(!truth(pk_isinstance($upload, 'UploadFile')))) {
        throw pk_HTTPException(422, ('Choose a ' . fmt($label, null) . '.'));
    }
    try {
        $content = method($upload, 'read', op('Add', setting('portraits_MAX_UPLOAD'), 1));
    } finally {
        method($upload, 'close');
    }
    if (truth(((truth($_v = !truth($content))) ? $_v : op('Gt', strlen($content), setting('portraits_MAX_UPLOAD'))))) {
        throw pk_HTTPException(413, 'Resize the image before uploading. The image limit is 220 KB.');
    }
    return portraits__normalize_portrait($content, $maximum_side);
}

function portraits__header_background_url($db, $character) {
    $custom = method($db, 'scalar', method(pk_select(attr(model('Character'), 'id')), 'where', op('Eq', attr(model('Character'), 'id'), attr($character, 'id')), method(attr(model('Character'), 'header_background'), 'is_not', null)));
    return (truth(($custom !== null)) ? ('/characters/' . fmt(attr($character, 'id'), null) . '/header-background') : setting('portraits_DEFAULT_HEADER_BACKGROUND'));
}

function portraits__campaign_banner_url($db, $campaign) {
    $custom = method($db, 'scalar', method(pk_select(attr(model('Campaign'), 'id')), 'where', op('Eq', attr(model('Campaign'), 'id'), attr($campaign, 'id')), method(attr(model('Campaign'), 'banner'), 'is_not', null)));
    return (truth(($custom !== null)) ? ('/campaigns/' . fmt(attr($campaign, 'id'), null) . '/banner') : setting('portraits_DEFAULT_HEADER_BACKGROUND'));
}

function portraits__campaign_banner($campaign_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $campaign = security__get_campaign($ctx, $campaign_id);
    return (truth(attr($campaign, 'banner')) ? portraits__image_response(attr($campaign, 'banner')) : pk_RedirectResponse(setting('portraits_DEFAULT_HEADER_BACKGROUND')));
}

function portraits__campaign_banner_upload($campaign_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    security__get_campaign($ctx, $campaign_id, ...['manage' => true]);
    $content = portraits__uploaded_portrait($ctx, ...['maximum_side' => 1600, 'label' => 'campaign banner']);
    $campaign = security__get_campaign($ctx, $campaign_id, ...['manage' => true, 'lock' => true]);
    method($db, 'execute', method(method(pk_update(model('Campaign')), 'where', op('Eq', attr(model('Campaign'), 'id'), attr($campaign, 'id'))), 'values', ...['banner' => $content]));
    security__audit($db, attr($ctx, 'user'), 'campaign.banner_updated', ('Updated the banner for ' . fmt(attr($campaign, 'name'), null) . '.'));
    pk_commit($db);
    return mapping([['url', ('/campaigns/' . fmt(attr($campaign, 'id'), null) . '/banner?v=' . fmt(pk_secrets_token_hex(8), null))], ['custom', true]]);
}

function portraits__campaign_banner_remove($campaign_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    security__read_form($ctx);
    $campaign = security__get_campaign($ctx, $campaign_id, ...['manage' => true, 'lock' => true]);
    method($db, 'execute', method(method(pk_update(model('Campaign')), 'where', op('Eq', attr(model('Campaign'), 'id'), attr($campaign, 'id'))), 'values', ...['banner' => null]));
    security__audit($db, attr($ctx, 'user'), 'campaign.banner_reset', ('Restored the default banner for ' . fmt(attr($campaign, 'name'), null) . '.'));
    pk_commit($db);
    return mapping([['url', setting('portraits_DEFAULT_HEADER_BACKGROUND')], ['custom', false]]);
}

function portraits__background_owner($ctx, $character_id) {
    $character = security__get_character($ctx, $character_id);
    if (truth(((truth($_v = !truth(attr($character, 'is_npc')))) ? op('NotEq', attr($character, 'owner_id'), attr(attr($ctx, 'user'), 'id')) : $_v))) {
        throw pk_HTTPException(403, 'Only the character owner can change the header background.');
    }
    return $character;
}

function portraits__character_header_background($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $character = security__get_character($ctx, $character_id);
    return (truth(attr($character, 'header_background')) ? portraits__image_response(attr($character, 'header_background')) : pk_RedirectResponse(setting('portraits_DEFAULT_HEADER_BACKGROUND')));
}

function portraits__character_header_background_upload($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $character = portraits__background_owner($ctx, $character_id);
    $content = portraits__uploaded_portrait($ctx, ...['maximum_side' => 1600]);
    method($db, 'refresh', $character, ...['with_for_update' => true]);
    portraits__background_owner($ctx, $character_id);
    method($db, 'execute', method(method(pk_update(model('Character')), 'where', op('Eq', attr(model('Character'), 'id'), attr($character, 'id'))), 'values', ...['header_background' => $content]));
    security__audit($db, attr($ctx, 'user'), 'character.header_background_updated', ('Updated the header background for ' . fmt(attr($character, 'name'), null) . '.'));
    pk_commit($db);
    return mapping([['url', ('/characters/' . fmt($character_id, null) . '/header-background?v=' . fmt(pk_secrets_token_hex(8), null))], ['custom', true]]);
}

function portraits__character_header_background_remove($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $character = portraits__background_owner($ctx, $character_id);
    security__read_form($ctx);
    method($db, 'refresh', $character, ...['with_for_update' => true]);
    portraits__background_owner($ctx, $character_id);
    method($db, 'execute', method(method(pk_update(model('Character')), 'where', op('Eq', attr(model('Character'), 'id'), attr($character, 'id'))), 'values', ...['header_background' => null]));
    security__audit($db, attr($ctx, 'user'), 'character.header_background_reset', ('Restored the default header background for ' . fmt(attr($character, 'name'), null) . '.'));
    pk_commit($db);
    return mapping([['url', setting('portraits_DEFAULT_HEADER_BACKGROUND')], ['custom', false]]);
}

function portraits__portrait_url($db, $record) {
    $model = pk_type($record);
    $exists = method($db, 'scalar', method(pk_select(attr($model, 'id')), 'where', op('Eq', attr($model, 'id'), attr($record, 'id')), method(attr($model, 'portrait'), 'is_not', null)));
    if (truth(($exists === null))) {
        return null;
    }
    $prefix = (truth(pk_isinstance($record, model('Character'))) ? ('/characters/' . fmt(attr($record, 'id'), null)) : ('/api/character-drafts/' . fmt(attr($record, 'id'), null)));
    return (fmt($prefix, null) . '/portrait');
}

function portraits__image_response($content) {
    if (truth(!truth($content))) {
        throw pk_HTTPException(404, 'Character image not found.');
    }
    return pk_Response($content, ...['media_type' => 'image/jpeg', 'headers' => mapping([['Cache-Control', 'private, no-store']])]);
}

function portraits__character_portrait($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $character = security__get_character($ctx, $character_id);
    return portraits__image_response(attr($character, 'portrait'));
}

function portraits__character_portrait_upload($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $character = security__get_character($ctx, $character_id);
    $content = portraits__uploaded_portrait($ctx);
    method($db, 'refresh', $character, ...['with_for_update' => true]);
    security__get_character($ctx, $character_id);
    method($db, 'execute', method(method(pk_update(model('Character')), 'where', op('Eq', attr(model('Character'), 'id'), attr($character, 'id'))), 'values', ...['portrait' => $content]));
    security__audit($db, attr($ctx, 'user'), 'character.portrait_updated', ('Updated the portrait for ' . fmt(attr($character, 'name'), null) . '.'));
    pk_commit($db);
    return mapping([['url', ('/characters/' . fmt($character_id, null) . '/portrait?v=' . fmt(pk_secrets_token_hex(8), null))]]);
}

function portraits__character_portrait_remove($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $character = security__get_character($ctx, $character_id);
    security__read_form($ctx);
    method($db, 'refresh', $character, ...['with_for_update' => true]);
    security__get_character($ctx, $character_id);
    method($db, 'execute', method(method(pk_update(model('Character')), 'where', op('Eq', attr(model('Character'), 'id'), attr($character, 'id'))), 'values', ...['portrait' => null]));
    security__audit($db, attr($ctx, 'user'), 'character.portrait_removed', ('Removed the portrait for ' . fmt(attr($character, 'name'), null) . '.'));
    pk_commit($db);
    return mapping([['url', null]]);
}
