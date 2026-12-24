<?php

function feat_class_requirements__normalized($text) {
    return method(' ', 'join', method(method(method(method($text, 'casefold'), 'replace', '’', '\''), 'strip', ' .'), 'split'));
}

function feat_class_requirements__indexed_requirements() {
    return dataset('feat_class_requirements_indexed_requirements');
}

function feat_class_requirements__class_feat_gate($character, $catalog, $classes, $bab, $owned_feats) {
    $features = pk_set();
    $levels_by_name = mapping([]);
    foreach (seq(method($classes, 'items')) as [$key, $count]) {
        $profile = class_catalog__class_profile($catalog, $key);
        foreach (seq(new Bag([at($profile, 'name'), at(at(setting('pf1_data_CLASSES'), $key), 'name'), at(at(setting('pf1_data_CLASSES'), method($key, 'removesuffix', '-unchained')), 'name')], 'list')) as $name) {
            $levels_by_name[feat_class_requirements__normalized($name)] = pk_max($count, method($levels_by_name, 'get', feat_class_requirements__normalized($name), 0));
        }
        foreach (seq(sliceOf(at($profile, 'levels'), null, $count, null)) as $level) {
            foreach (seq(pk_re_split(',\\s*(?![^()]*\\))', at($level, 'features'))) as $feature) {
                $name = feat_class_requirements__normalized($feature);
                method($features, 'update', new Bag([$name, method(setting('feat_class_requirements_FEATURE_SUFFIX'), 'sub', '', $name)], 'list'));
            }
        }
    }
    $history = method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'advancement_history', new Bag([], 'list'));
    $discoveries = (function() use (&$history) { $_out = new Bag([], 'set'); foreach (seq($history) as $entry) { foreach (seq(at($entry, 'choices')) as $choice) { if (!truth(op('Eq', method(at($choice, 'feature'), 'casefold'), 'discovery'))) continue; $_out[] = feat_class_requirements__normalized(at($choice, 'choice')); } } return $_out; })();
    $owned = (function() use (&$owned_feats) { $_out = new Bag([], 'set'); foreach (seq($owned_feats) as [$name, $_]) { $_out[] = feat_class_requirements__normalized($name); } return $_out; })();
    $matches = function($option) use (&$bab, &$classes, &$discoveries, &$features, &$levels_by_name, &$owned) {
        $option = method(method($option, 'removeprefix', 'the '), 'removesuffix', ' feat');
        [$option, $feature_required] = pk_re_subn('\\s*class\\s*feature$', '', $option);
        if (truth(($match = method(setting('feat_class_requirements_CLASS_LEVEL'), 'fullmatch', $option)))) {
            return op('GtE', method($levels_by_name, 'get', at($match, 1), 0), pk_int(at($match, 2)));
        }
        if (truth(($match = method(setting('feat_class_requirements_BAB'), 'fullmatch', $option)))) {
            return op('GtE', $bab, pk_int(at($match, 1)));
        }
        if (truth(($match = method(setting('feat_class_requirements_DISCOVERY'), 'fullmatch', $option)))) {
            return ((truth($_v = ((truth($_v = !truth(at($match, 2)))) ? $_v : op('In', 'alchemist', $classes)))) ? op('In', at($match, 1), $discoveries) : $_v);
        }
        return ((truth($_v = op('In', $option, $features))) ? $_v : ((truth($_v = !truth($feature_required))) ? op('In', $option, $owned) : $_v));
    };
    $meets = function($clause) use (&$matches) {
        $clause = feat_class_requirements__normalized($clause);
        if (truth(($negative = method(setting('feat_class_requirements_NEGATIVE'), 'fullmatch', $clause)))) {
            return !truth($matches(at($negative, 1)));
        }
        return pk_any((function() use (&$clause, &$matches) { $_out = new Bag([], 'list'); foreach (seq(pk_re_split('\\s+or\\s+', $clause)) as $option) { $_out[] = $matches($option); } return $_out; })());
    };
    return (function() use (&$meets) { $_out = new Bag([], 'set'); foreach (seq(method(feat_class_requirements__indexed_requirements(), 'items')) as [$name, $clauses]) { if (!truth(!truth(pk_all(pk_map($meets, $clauses))))) continue; $_out[] = $name; } return $_out; })();
}
