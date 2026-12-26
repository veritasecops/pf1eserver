<?php

function reference_links__reference_links() {
    return dataset('reference_links_reference_links');
}

function reference_links__class_reference($name) {
    return at(at(reference_links__reference_links(), 'classes'), method(method($name, 'lower'), 'replace', ' ', '-'));
}

function reference_links__is_old_reference($url) {
    return ((truth($_v = pk_isinstance($url, 'str'))) ? op('In', attr(pk_urlsplit($url), 'hostname'), new Bag(['d20pfsrd.com', 'www.d20pfsrd.com'], 'set')) : $_v);
}

function reference_links__reference_key($url) {
    $parts = pk_urlsplit($url);
    return method(op('Add', op('Add', method(pk_unquote(attr($parts, 'path')), 'rstrip', '/'), (truth(attr($parts, 'query')) ? op('Add', '?', attr($parts, 'query')) : '')), (truth(attr($parts, 'fragment')) ? op('Add', '#', attr($parts, 'fragment')) : '')), 'lower');
}

function reference_links__replace_url($url) {
    if (truth(!truth(reference_links__is_old_reference($url)))) {
        return $url;
    }
    $key = reference_links__reference_key($url);
    $links = at(reference_links__reference_links(), 'legacy_urls');
    foreach (seq(new Bag([$key, at(method($key, 'split', '#'), 0)], 'list')) as $candidate) {
        if (truth(op('In', $candidate, $links))) {
            return at($links, $candidate);
        }
    }
    throw pk_ValueError(('No verified AoN equivalent for ' . fmt($url, null)));
}

function reference_links__equipment_names() {
    return dataset('reference_links_equipment_names');
}

function reference_links__replace_references($value, $group = null, $key = null) {
    if (truth(pk_isinstance($value, 'list'))) {
        return (function() use (&$group, &$value) { $_out = new Bag([], 'list'); foreach (seq($value) as $item) { $_out[] = reference_links__replace_references($item, $group); } return $_out; })();
    }
    if (truth(pk_isinstance($value, 'dict'))) {
        $result = (function() use (&$group, &$value) { $_out = new Bag([], 'map'); foreach (seq(method($value, 'items')) as [$k, $v]) { $_out[$k] = reference_links__replace_references($v, (truth(op('In', $k, new Bag(['weapons', 'armor', 'classes'], 'set'))) ? $k : $group), $k); } return $_out; })();
        if (truth(reference_links__is_old_reference(method($value, 'get', 'url')))) {
            $links = reference_links__reference_links();
            $candidates = method(reference_links__equipment_names(), 'get', method(pk_str(method($value, 'get', 'name', '')), 'casefold'), new Bag([], 'list'));
            $kind_group = method(mapping([['weapon', 'weapons'], ['armor', 'armor'], ['shield', 'armor']]), 'get', method($value, 'get', 'kind'));
            $candidates = (function() use (&$candidates, &$group, &$kind_group) { $_out = new Bag([], 'list'); foreach (seq($candidates) as $candidate) { if (!truth(((truth($_v = !truth(((truth($_v = $group)) ? $_v : $kind_group)))) ? $_v : op('Eq', at($candidate, 0), ((truth($_v = $group)) ? $_v : $kind_group))))) continue; $_out[] = $candidate; } return $_out; })();
            $candidates = (function() use (&$candidates, &$links) { $_out = new Bag([], 'list'); foreach (seq($candidates) as [$g, $k]) { if (!truth(op('In', $k, at(at($links, 'legacy_item_urls'), $g)))) continue; $_out[] = new Bag([$g, $k], 'list'); } return $_out; })();
            if (truth(((truth($_v = op('In', $group, method($links, 'get', 'legacy_item_urls', mapping([]))))) ? op('Eq', method(at(at($links, 'legacy_item_urls'), $group), 'get', $key), reference_links__reference_key(at($value, 'url'))) : $_v))) {
                $result['url'] = at(at($links, $group), $key);
            } else {
                if (truth(((truth($_v = $candidates)) ? ((truth($_v = op('Eq', pk_len((function() use (&$candidates, &$links) { $_out = new Bag([], 'set'); foreach (seq($candidates) as [$g, $k]) { $_out[] = at(at($links, $g), $k); } return $_out; })()), 1))) ? pk_all((function() use (&$candidates, &$links, &$value) { $_out = new Bag([], 'list'); foreach (seq($candidates) as [$g, $k]) { $_out[] = op('Eq', at(at(at($links, 'legacy_item_urls'), $g), $k), reference_links__reference_key(at($value, 'url'))); } return $_out; })()) : $_v) : $_v))) {
                    [$g, $k] = at($candidates, 0);
                    $result['url'] = at(at($links, $g), $k);
                }
            }
        }
        return $result;
    }
    if (truth(pk_isinstance($value, 'str'))) {
        return pk_re_sub('https?://(?:www\\.)?d20pfsrd\\.com/[^\\s<>"\\\']*', fn($match) => reference_links__replace_url(at($match, 0)), $value, ...['flags' => 2]);
    }
    return $value;
}
