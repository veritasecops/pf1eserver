<?php

function feats__table_feats() {
    return dataset('feats_table_feats');
}

function feats__merge_feat_index($feats) {
    $existing = (function() use (&$feats) { $_out = new Bag([], 'map'); foreach (seq($feats) as $name) { $_out[method($name, 'casefold')] = $name; } return $_out; })();
    $merged = pk_dict($feats);
    foreach (seq(method(feats__table_feats(), 'items')) as [$name, $metadata]) {
        $key = method($existing, 'get', method($name, 'casefold'));
        $categories = new Bag(['General', ...seq(method($metadata, 'get', 'categories', new Bag([], 'list')))], 'list');
        if (truth(($key === null))) {
            $merged[$name] = mapping([['enabled', true], ['hint', setting('feats_REVIEW_HINT')], $metadata, ['categories', $categories]]);
        } else {
            $provenance = (function() use (&$metadata) { $_out = new Bag([], 'map'); foreach (seq(new Bag(['mastery', 'pfs_marked', 'url'], 'list')) as $field) { if (!truth(op('In', $field, $metadata))) continue; $_out[$field] = at($metadata, $field); } return $_out; })();
            $merged[$key] = mapping([$provenance, ['categories', $categories], at($feats, $key)]);
            if (truth(!truth(method(at($merged, $key), 'get', 'url')))) {
                at($merged, $key)['url'] = at($metadata, 'url');
            }
        }
    }
    return $merged;
}
