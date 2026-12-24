<?php

function class_abilities__class_abilities($catalog, $class_ids = null) {
    $entries = new Bag([], 'list');
    $classes = mapping([]);
    foreach (seq((truth(($class_ids === null)) ? setting('pf1_data_CLASSES') : $class_ids)) as $class_id) {
        $profile = class_catalog__class_profile($catalog, $class_id);
        $classes[$class_id] = $profile;
        $grouped = mapping([]);
        foreach (seq(pk_enumerate(at($profile, 'levels'), 1)) as [$level, $row]) {
            foreach (seq(pk_re_split(',\\s*(?![^()]*\\))', at($row, 'features'))) as $label) {
                $label = method($label, 'strip');
                if (truth(((truth($_v = !truth($label))) ? $_v : op('In', $label, new Bag(['—', '-', '–'], 'set'))))) {
                    continue;
                }
                $key = feature_links__ability_name($label);
                $item = method($grouped, 'setdefault', $key, mapping([['name', method(pk_re_sub('\\s+(?:\\([^)]*\\)|[+]?\\d.*)$', '', $label), 'strip')], ['gains', new Bag([], 'list')]]));
                method(at($item, 'gains'), 'append', mapping([['level', $level], ['name', $label]]));
            }
        }
        $reference = weapons__safe_weapon_url(method($profile, 'get', 'url', ''));
        foreach (seq(method($grouped, 'values')) as $item) {
            method($entries, 'append', mapping([$item, ['id', (fmt($class_id, null) . ':' . fmt(feature_links__ability_name(at($item, 'name')), null))], ['class_id', $class_id], ['class_name', at($profile, 'name')], ['group', at($profile, 'group')], ['class_url', $reference], ['url', feature_links__class_feature_reference($class_id, $profile, at($item, 'name'))], ['source', method($profile, 'get', 'source', '')]]));
        }
    }
    return new Bag([$entries, $classes], 'list');
}

function class_abilities__removed_class_ability($character, $name, $class_id = null) {
    $state = method(((truth($_v = pk_getattr($character, 'play_data', null))) ? $_v : mapping([])), 'get', 'class_ability_changes', mapping([]));
    if (truth(!truth(method($state, 'get', 'removed')))) {
        return false;
    }
    if (truth(($class_id === null))) {
        $class_id = class_catalog__class_key($character, rule_catalog__character_catalog($character));
    }
    return op('In', (fmt($class_id, null) . ':' . fmt(feature_links__ability_name($name), null)), at($state, 'removed'));
}
