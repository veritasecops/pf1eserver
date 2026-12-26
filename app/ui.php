<?php

function ui__render($ctx, $template, ...$_kw) {
    $values = new Bag(array_filter($_kw, "is_string", ARRAY_FILTER_USE_KEY));
    $message = attr(attr($ctx, 'session'), 'flash');
    if (truth($message)) {
        attr($ctx, 'session')->flash = null;
        pk_commit(attr($ctx, 'db'));
    }
    $user = (truth(op('Eq', attr(attr($ctx, 'session'), 'phase'), 'authenticated')) ? attr($ctx, 'user') : null);
    $record = (truth($user) ? method(attr($ctx, 'db'), 'get', model('RuleCatalog'), 1) : null);
    $sources = (truth($record) ? aon_sources__catalog_sources(attr($record, 'data')) : mapping([]));
    return pk_templates_TemplateResponse(...['request' => attr($ctx, 'request'), 'name' => $template, 'context' => mapping([['user', $user], ['csrf', attr(attr($ctx, 'session'), 'csrf')], ['flash', $message], ['source_note', fn($url) => aon_sources__source_note($url, $sources)], ['limited', pk_bool(((truth($_v = $user)) ? ((truth($_v = attr($user, 'must_change_password'))) ? $_v : ((truth($_v = ((truth($_v = attr($user, 'totp_required'))) ? !truth(attr($user, 'totp_enabled')) : $_v))) ? $_v : ((truth($_v = attr($user, 'email_verification_required'))) ? !truth(attr($user, 'email_verified_at')) : $_v))) : $_v))], ['path', attr(attr(attr($ctx, 'request'), 'url'), 'path')], ['next_path', attr(attr($ctx, 'session'), 'next_path')], $values])]);
}

function ui__redirect($ctx, $path, $message = null) {
    if (truth($message)) {
        security__flash($ctx, $message);
    }
    pk_commit(attr($ctx, 'db'));
    return pk_RedirectResponse($path, ...['status_code' => 303]);
}
