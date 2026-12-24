<?php

function feature_links__normalized($name) {
    return method(' ', 'join', method(method(method($name, 'replace', '’', '\''), 'casefold'), 'split'));
}

function feature_links__ability_name($name) {
    return feature_links__normalized(method(pk_re_sub('\\s+(?:\\([^)]*\\)|[+]?\\d.*)$', '', $name), 'strip'));
}

function feature_links__aon_class_feature_headings() {
    return dataset('feature_links_aon_class_feature_headings');
}

function feature_links__class_feature_reference($class_id, $profile, $name) {
    $key = feature_links__ability_name($name);
    $reference = weapons__safe_weapon_url(method(method($profile, 'get', 'feature_references', mapping([])), 'get', $key));
    if (truth($reference)) {
        return $reference;
    }
    $class_url = at(method(weapons__safe_weapon_url(method($profile, 'get', 'url', '')), 'partition', '#'), 0);
    if (truth(((truth($_v = !truth($class_url))) ? $_v : op('NotEq', $class_url, at(at(setting('pf1_data_CLASSES'), $class_id), 'url'))))) {
        return '';
    }
    $heading = method(method(feature_links__aon_class_feature_headings(), 'get', $class_id, mapping([])), 'get', $key);
    if (truth(!truth($heading))) {
        return '';
    }
    $fragment = method(pk_quote($heading, ...['safe' => '']), 'replace', '-', '%2D');
    return (fmt($class_url, null) . '#:~:text=' . fmt($fragment, null));
}

function feature_links__ability_options($character, $catalog, $include_prompts = true) {
    $features = mapping([]);
    foreach (seq(method(class_catalog__character_classes($character, $catalog), 'items')) as [$class_id, $count]) {
        $profile = class_catalog__class_profile($catalog, $class_id);
        foreach (seq(pk_enumerate(sliceOf(at($profile, 'levels'), null, $count, null))) as [$index, $level]) {
            $names = pk_re_split(',\\s*(?![^()]*\\))', at($level, 'features'));
            if (truth($include_prompts)) {
                method($names, 'extend', method($level, 'get', 'choices', new Bag([], 'list')));
                if (truth(op('Eq', $index, 0))) {
                    method($names, 'extend', method(setting('class_catalog_FIRST_LEVEL_CHOICES'), 'get', $class_id, new Bag([], 'list')));
                }
            }
            foreach (seq($names) as $name) {
                if (truth($name)) {
                    $features[feature_links__ability_name($name)] = new Bag([$name, feature_links__class_feature_reference($class_id, $profile, $name)], 'list');
                }
            }
        }
    }
    $race = pk_next((function() use (&$character) { $_out = new Bag([], 'list'); foreach (seq(method(setting('pf1_data_RACES'), 'items')) as [$key, $item]) { if (!truth(op('Eq', feature_links__normalized(at($item, 'name')), feature_links__normalized(((truth($_v = attr($character, 'ancestry'))) ? $_v : ''))))) continue; $_out[] = $key; } return $_out; })(), null);
    $race_url = (truth($race) ? op('Add', 'https://www.aonprd.com/RacesDisplay.aspx?ItemName=', pk_quote(at(at(setting('pf1_data_RACES'), $race), 'name'))) : '');
    $racial = (function() use (&$race, &$race_url) { $_out = new Bag([], 'map'); foreach (seq(method(setting('feature_links_RACIAL_ABILITIES'), 'get', $race, new Bag([], 'list'))) as $name) { $_out[feature_links__normalized($name)] = new Bag([$name, $race_url], 'list'); } return $_out; })();
    return new Bag([$features, $racial], 'list');
}

function feature_links__sheet_ability_blocks($values, $character, $catalog) {
    [$granted, $racial] = feature_links__ability_options($character, $catalog, ...['include_prompts' => false]);
    [$class_choices, $_] = feature_links__ability_options($character, $catalog);
    $class_levels = class_catalog__character_classes($character, $catalog);
    [$options, $_] = class_abilities__class_abilities($catalog, $class_levels);
    $options = (function() use (&$options) { $_out = new Bag([], 'map'); foreach (seq($options) as $item) { $_out[at($item, 'id')] = $item; } return $_out; })();
    $earned = mapping([]);
    foreach (seq(method($options, 'values')) as $item) {
        if (truth(op('LtE', at(at(at($item, 'gains'), 0), 'level'), at($class_levels, at($item, 'class_id'))))) {
            method(method($earned, 'setdefault', feature_links__ability_name(at($item, 'name')), new Bag([], 'list')), 'append', $item);
        }
    }
    $sources = (function() use (&$earned) { $_out = new Bag([], 'map'); foreach (seq(method($earned, 'items')) as [$key, $items]) { $_out[$key] = at(at($items, -(1)), 'class_id'); } return $_out; })();
    foreach (seq(method($options, 'values')) as $item) {
        method($sources, 'setdefault', feature_links__ability_name(at($item, 'name')), at($item, 'class_id'));
    }
    $state = method(((truth($_v = pk_getattr($character, 'play_data', null))) ? $_v : mapping([])), 'get', 'class_ability_changes', mapping([]));
    foreach (seq(op('BitOr', pk_set(method($state, 'get', 'added', new Bag([], 'list'))), pk_set(method($state, 'get', 'removed', new Bag([], 'list'))))) as $key) {
        if (truth(($item = method($options, 'get', $key)))) {
            $class_choices[feature_links__ability_name(at($item, 'name'))] = new Bag([at($item, 'name'), at($item, 'url')], 'list');
            if (truth(op('In', $key, method($state, 'get', 'added', new Bag([], 'list'))))) {
                $sources[feature_links__ability_name(at($item, 'name'))] = at($item, 'class_id');
            }
        }
    }
    $class_abilities = (function() use (&$granted) { $_out = new Bag([], 'map'); foreach (seq(method($granted, 'items')) as [$key, $item]) { if (!truth(op('NotIn', 'feat', method($key, 'split')))) continue; $_out[$key] = $item; } return $_out; })();
    $feat_names = (function() use (&$catalog) { $_out = new Bag([], 'set'); foreach (seq(at($catalog, 'feats')) as $name) { $_out[] = feature_links__normalized($name); } return $_out; })();
    [$recorded_class, $recorded_racial, $slots] = new Bag([mapping([]), mapping([]), pk_set()], 'list');
    $editable = mapping([]);
    foreach (seq(pk_range(56)) as $row) {
        $name = method(method($values, 'get', ('feature.' . fmt($row, null)), ''), 'strip');
        $base = pk_re_sub('\\s+\\([^)]*\\)$', '', $name);
        if (truth(((truth($_v = op('In', feature_links__normalized($name), $feat_names))) ? $_v : op('In', feature_links__normalized($base), $feat_names)))) {
            continue;
        }
        $key = feature_links__ability_name(at(method($name, 'split', ':', 1), 0));
        if (truth(op('In', $key, $racial))) {
            method(method($recorded_racial, 'setdefault', $key, new Bag([], 'list')), 'append', new Bag([$name, at(at($racial, $key), 1)], 'list'));
        } else {
            if (truth(op('In', $key, $class_choices))) {
                method(method($recorded_class, 'setdefault', $key, new Bag([], 'list')), 'append', new Bag([$name, at(at($class_choices, $key), 1)], 'list'));
                if (truth(((truth($_v = op('In', ':', $name))) ? op('NotEq', $key, 'weapon training') : $_v))) {
                    [$label, $choice] = method($name, 'split', ':', 1);
                    $editable[$name] = mapping([['row', $row], ['label', method($label, 'strip')], ['choice', method($choice, 'strip')]]);
                }
            } else {
                continue;
            }
        }
        method($slots, 'add', $row);
    }
    $entries = function($automatic, $recorded) use (&$item, &$key) {
        return (function() use (&$automatic, &$recorded) { $_out = new Bag([], 'list'); foreach (seq(pk_dict_fromkeys(new Bag([...seq($automatic), ...seq($recorded)], 'list'))) as $key) { foreach (seq((truth(op('In', $key, $recorded)) ? at($recorded, $key) : new Bag([at($automatic, $key)], 'list'))) as $item) { $_out[] = $item; } } return $_out; })();
    };
    $shared = (function() use (&$class_abilities, &$earned) { $_out = new Bag([], 'map'); foreach (seq(method($earned, 'items')) as [$key, $items]) { if (!truth(((truth($_v = op('Gt', pk_len($items), 1))) ? op('In', $key, $class_abilities) : $_v))) continue; $_out[$key] = $items; } return $_out; })();
    $visible = (function() use (&$ability, &$character, &$class_abilities, &$entries, &$recorded_class, &$shared, &$sources) { $_out = new Bag([], 'list'); foreach (seq($entries($class_abilities, $recorded_class)) as [$name, $url]) { if (!truth(((truth($_v = op('NotIn', ($ability = feature_links__ability_name(at(method($name, 'split', ':', 1), 0))), $shared))) ? !truth(class_abilities__removed_class_ability($character, at(method($name, 'split', ':', 1), 0), method($sources, 'get', $ability))) : $_v))) continue; $_out[] = new Bag([$name, $url], 'list'); } return $_out; })();
    $present = op('BitOr', (function() use (&$visible) { $_out = new Bag([], 'set'); foreach (seq($visible) as [$name, $_]) { $_out[] = feature_links__ability_name(at(method($name, 'split', ':', 1), 0)); } return $_out; })(), method($shared, 'keys'));
    foreach (seq(method($state, 'get', 'added', new Bag([], 'list'))) as $key) {
        $item = method($options, 'get', $key);
        if (truth(((truth($_v = $item)) ? ((truth($_v = op('NotIn', $key, method($state, 'get', 'removed', new Bag([], 'list'))))) ? op('NotIn', feature_links__ability_name(at($item, 'name')), $present) : $_v) : $_v))) {
            method($visible, 'append', new Bag([at($item, 'name'), at($item, 'url')], 'list'));
            method($present, 'add', feature_links__ability_name(at($item, 'name')));
        }
    }
    $catalog_entries = mapping([]);
    foreach (seq($visible) as [$name, $_]) {
        $ability = feature_links__ability_name(at(method($name, 'split', ':', 1), 0));
        $key = (fmt(method($sources, 'get', $ability), null) . ':' . fmt($ability, null));
        if (truth(($item = method($options, 'get', $key)))) {
            $catalog_entries[$name] = $item;
        }
    }
    $visible = (function() use (&$catalog_entries, &$visible) { $_out = new Bag([], 'list'); foreach (seq($visible) as [$name, $url]) { $_out[] = new Bag([$name, (truth(op('In', $name, $catalog_entries)) ? at(at($catalog_entries, $name), 'url') : $url)], 'list'); } return $_out; })();
    foreach (seq(method($shared, 'items')) as [$ability, $items]) {
        foreach (seq($items) as $item) {
            if (truth(op('In', at($item, 'id'), method($state, 'get', 'removed', new Bag([], 'list'))))) {
                continue;
            }
            $gains = (function() use (&$class_levels, &$item) { $_out = new Bag([], 'list'); foreach (seq(at($item, 'gains')) as $gain) { if (!truth(op('LtE', at($gain, 'level'), at($class_levels, at($item, 'class_id'))))) continue; $_out[] = $gain; } return $_out; })();
            $name = (fmt(at(at($gains, -(1)), 'name'), null) . ' (' . fmt(at($item, 'class_name'), null) . ')');
            method($visible, 'append', new Bag([$name, at($item, 'url')], 'list'));
            $catalog_entries[$name] = $item;
        }
        method($visible, 'extend', method($recorded_class, 'get', $ability, new Bag([], 'list')));
    }
    return mapping([['class', $visible], ['racial', $entries($racial, $recorded_racial)], ['slots', $slots], ['editable', $editable], ['catalog_entries', $catalog_entries]]);
}

function feature_links__feature_targets($catalog) {
    return mapping([['skill', (function() use (&$catalog) { $_out = new Bag([], 'map'); foreach (seq(method(at($catalog, 'skills'), 'items')) as [$key, $item]) { if (!truth(method($item, 'get', 'enabled', true))) continue; $_out[$key] = at($item, 'name'); } return $_out; })()], ['weapon', (function() use (&$catalog) { $_out = new Bag([], 'map'); foreach (seq(method(rule_catalog__equipment($catalog), 'items')) as [$key, $item]) { if (!truth(((truth($_v = op('Eq', method($item, 'get', 'kind'), 'weapon'))) ? method($item, 'get', 'enabled', true) : $_v))) continue; $_out[$key] = at($item, 'name'); } return $_out; })()]]);
}

function feature_links__sheet_feature_links($values, $character, $catalog) {
    $feats = (function() use (&$catalog) { $_out = new Bag([], 'map'); foreach (seq(method(at($catalog, 'feats'), 'items')) as [$name, $item]) { $_out[feature_links__normalized($name)] = method($item, 'get', 'url', ''); } return $_out; })();
    [$features, $racial] = feature_links__ability_options($character, $catalog);
    $links = mapping([]);
    foreach (seq(pk_range(56)) as $index) {
        $name = method(at($values, ('feature.' . fmt($index, null))), 'strip');
        $base = pk_re_sub('\\s+\\([^)]*\\)$', '', $name);
        $url = weapons__safe_weapon_url(((truth($_v = method($feats, 'get', feature_links__normalized($name)))) ? $_v : method($feats, 'get', feature_links__normalized($base))));
        $ability = feature_links__ability_name(at(method($name, 'split', ':', 1), 0));
        if (truth(((truth($_v = !truth($url))) ? op('In', $ability, $racial) : $_v))) {
            $url = at(at($racial, $ability), 1);
        }
        if (truth(((truth($_v = !truth($url))) ? op('In', $ability, $features) : $_v))) {
            $url = at(at($features, $ability), 1);
        }
        if (truth($url)) {
            $links[pk_str($index)] = mapping([['name', $name], ['url', $url]]);
        }
    }
    return $links;
}
