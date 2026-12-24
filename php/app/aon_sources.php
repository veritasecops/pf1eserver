<?php

function aon_sources__reference_key($url) {
    if (truth(!truth(pk_isinstance($url, 'str')))) {
        return '';
    }
    try {
        $parts = pk_urlsplit($url);
    } catch (ValueError|TypeError|JsonException|OutOfBoundsException $_error) {
        return '';
    }
    if (truth(op('NotIn', attr($parts, 'hostname'), new Bag(['www.aonprd.com', 'aonprd.com'], 'set')))) {
        return '';
    }
    return op('Add', 'www.aonprd.com', method(pk_unquote_plus(op('Add', op('Add', attr($parts, 'path'), (truth(attr($parts, 'query')) ? op('Add', '?', attr($parts, 'query')) : '')), (truth(attr($parts, 'fragment')) ? op('Add', '#', attr($parts, 'fragment')) : ''))), 'casefold'));
}

function aon_sources__published_sources() {
    return dataset('aon_sources_published_sources');
}

function aon_sources__source_for($url) {
    return method(aon_sources__published_sources(), 'get', aon_sources__reference_key($url), '');
}

function aon_sources__source_note($url, $overrides = null) {
    $source = method(((truth($_v = $overrides)) ? $_v : mapping([])), 'get', aon_sources__reference_key($url), aon_sources__source_for($url));
    return (truth($source) ? method(pk_Markup('<small class="aon-source secondary-text" data-reference-source>Source: {}</small>'), 'format', pk_escape($source)) : '');
}

function aon_sources__catalog_sources($catalog) {
    $result = mapping([]);
    $visit = function($item) use (&$result, &$visit) {
        if (truth(pk_isinstance($item, 'dict'))) {
            if (truth(((truth($_v = pk_isinstance(method($item, 'get', 'url'), 'str'))) ? op('In', 'source', $item) : $_v))) {
                $key = aon_sources__reference_key(at($item, 'url'));
                if (truth($key)) {
                    $result[$key] = at($item, 'source');
                }
            }
            foreach (seq(method($item, 'values')) as $child) {
                $visit($child);
            }
        } else {
            if (truth(pk_isinstance($item, 'list'))) {
                foreach (seq($item) as $child) {
                    $visit($child);
                }
            }
        }
    };
    $visit($catalog);
    return $result;
}

function aon_sources__reference_sources($request, $db = null) {
    security__authenticated(security__context($request, $db));
    $urls = method(attr($request, 'query_params'), 'getlist', 'url');
    if (truth(((truth($_v = op('Gt', pk_len($urls), 100))) ? $_v : pk_any((function() use (&$urls) { $_out = new Bag([], 'list'); foreach (seq($urls) as $url) { $_out[] = op('Gt', pk_len($url), 2000); } return $_out; })())))) {
        throw pk_HTTPException(422, 'Request up to 100 reference URLs.');
    }
    $record = method($db, 'get', model('RuleCatalog'), 1);
    $overrides = (truth($record) ? aon_sources__catalog_sources(attr($record, 'data')) : mapping([]));
    return (function() use (&$overrides, &$urls) { $_out = new Bag([], 'map'); foreach (seq($urls) as $url) { $_out[$url] = method($overrides, 'get', aon_sources__reference_key($url), aon_sources__source_for($url)); } return $_out; })();
}
