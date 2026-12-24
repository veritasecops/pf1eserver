<?php

function class_catalog__class_profile($catalog, $key) {
    $base = at(setting('pf1_data_CLASSES'), $key);
    $progression = at(setting('pf1_data_CLASS_PROGRESSIONS'), $key);
    $result = mapping([$base, ['casting_ability', at($progression, 'caster')], ['caster_delay', at($progression, 'caster_delay')], ['spell_swap', method(setting('class_catalog_SPELL_SWAPS'), 'get', $key)], ['book', at($progression, 'book')], ['starting_book', at(mapping([[0, 0], [1, 2], [2, 3]]), at($progression, 'book'))], ['levels', at($progression, 'levels')], ['feature_references', method(setting('class_catalog_FEATURE_REFERENCES'), 'get', $key, mapping([]))], method(method($catalog, 'get', 'classes', mapping([])), 'get', $key, mapping([]))]);
    if (truth(op('NotIn', 'source', $result))) {
        $result['source'] = aon_sources__source_for(method($result, 'get', 'url', ''));
    }
    return $result;
}

function class_catalog__creation_class($catalog, $key) {
    if (truth(op('NotIn', $key, setting('pf1_data_CLASSES')))) {
        return null;
    }
    $profile = class_catalog__class_profile($catalog, $key);
    return (function() use (&$key, &$profile) { $_out = new Bag([], 'map'); foreach (seq(at(setting('pf1_data_CLASSES'), $key)) as $name) { $_out[$name] = at($profile, $name); } return $_out; })();
}

function class_catalog__class_key($character, $catalog) {
    $saved = method(((truth($_v = pk_getattr($character, 'play_data', null))) ? $_v : mapping([])), 'get', 'class_levels');
    if (truth($saved)) {
        return at(at($saved, 0), 0);
    }
    $key = method(method(((truth($_v = attr($character, 'sheet_data'))) ? $_v : mapping([])), 'get', 'input', mapping([])), 'get', 'class_id');
    if (truth(op('In', $key, setting('pf1_data_CLASSES')))) {
        return $key;
    }
    return class_catalog__class_key_for_name(attr($character, 'class_name'), $catalog);
}

function class_catalog__class_key_for_name($name, $catalog) {
    $name = method(method(((truth($_v = $name)) ? $_v : ''), 'strip'), 'casefold');
    if (truth(!truth($name))) {
        return null;
    }
    foreach (seq(method(setting('pf1_data_CLASSES'), 'items')) as [$key, $default]) {
        $profile = class_catalog__class_profile($catalog, $key);
        if (truth(op('In', $name, (function() use (&$default, &$profile) { $_out = new Bag([], 'set'); foreach (seq(new Bag([at($default, 'name'), at($profile, 'name'), ...seq(method($profile, 'get', 'aliases', new Bag([], 'list')))], 'list')) as $value) { $_out[] = method($value, 'casefold'); } return $_out; })()))) {
            return $key;
        }
    }
    return null;
}

function class_catalog__character_classes($character, $catalog) {
    $saved = method(((truth($_v = pk_getattr($character, 'play_data', null))) ? $_v : mapping([])), 'get', 'class_levels');
    if (truth($saved)) {
        return pk_dict($saved);
    }
    $key = class_catalog__class_key($character, $catalog);
    if (truth($key)) {
        return mapping([[$key, pk_getattr($character, 'level', 1)]]);
    }
    $parts = method(((truth($_v = attr($character, 'class_name'))) ? $_v : ''), 'split', '/');
    $classes = mapping([]);
    foreach (seq($parts) as $part) {
        $match = pk_re_fullmatch('\\s*(.+?)\\s+(\\d{1,2})\\s*', $part);
        if (truth(!truth($match))) {
            return mapping([]);
        }
        $name = at(pk_re_split(' of ', at($match, 1), ...['maxsplit' => 1, 'flags' => 2]), 0);
        $key = class_catalog__class_key_for_name($name, $catalog);
        $level = pk_int(at($match, 2));
        if (truth(((truth($_v = !truth($key))) ? $_v : ((truth($_v = op('In', $key, $classes))) ? $_v : !truth(op('LtE', 1, $level) && op('LtE', $level, 20)))))) {
            return mapping([]);
        }
        $classes[$key] = $level;
    }
    return (truth(op('Eq', pk_sum(method($classes, 'values')), pk_getattr($character, 'level', 1))) ? $classes : mapping([]));
}

function class_catalog__class_progression_row($character, $catalog, $key, $level, $specialization = null) {
    if (truth(!truth($level))) {
        return mapping([['bab', 0], ['saves', new Bag([0, 0, 0], 'list')]]);
    }
    $row = at(at(class_catalog__class_profile($catalog, $key), 'levels'), op('Sub', $level, 1));
    $inputs = method(((truth($_v = attr($character, 'sheet_data'))) ? $_v : mapping([])), 'get', 'input', mapping([]));
    if (truth(((truth($_v = op('Eq', $key, 'vigilante'))) ? op('Eq', ((truth($_v = $specialization)) ? $_v : method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'vigilante_specialization', method($inputs, 'get', 'vigilante_specialization'))), 'avenger') : $_v))) {
        return mapping([$row, ['bab', $level]]);
    }
    return $row;
}

function class_catalog__favored_class_keys($character, $classes) {
    $saved = method(((truth($_v = pk_getattr($character, 'play_data', null))) ? $_v : mapping([])), 'get', 'favored_classes');
    if (truth($saved)) {
        return $saved;
    }
    $inputs = method(((truth($_v = attr($character, 'sheet_data'))) ? $_v : mapping([])), 'get', 'input', mapping([]));
    $favored = ((truth($_v = method($inputs, 'get', 'favored_class'))) ? $_v : pk_next(pk_iter($classes), null));
    return (function() use (&$favored, &$inputs) { $_out = new Bag([], 'list'); foreach (seq(new Bag([$favored, method($inputs, 'get', 'second_favored')], 'list')) as $key) { if (!truth($key)) continue; $_out[] = $key; } return $_out; })();
}

function class_catalog__first_level_favored_bonus($inputs) {
    $favored = ((truth($_v = method($inputs, 'get', 'favored_class'))) ? $_v : method($inputs, 'get', 'class_id'));
    $second = (truth(op('Eq', method($inputs, 'get', 'race'), 'half-elf')) ? method($inputs, 'get', 'second_favored') : null);
    return (truth(op('In', method($inputs, 'get', 'class_id'), new Bag([$favored, $second], 'set'))) ? method($inputs, 'get', 'favored_bonus') : null);
}

function class_catalog__class_summary($catalog, $classes) {
    $name = method(' / ', 'join', (function() use (&$catalog, &$classes) { $_out = new Bag([], 'list'); foreach (seq(method($classes, 'items')) as [$key, $level]) { $_out[] = (fmt(at(class_catalog__class_profile($catalog, $key), 'name'), null) . ' ' . fmt($level, null)); } return $_out; })());
    return (truth(op('LtE', pk_len($name), 100)) ? $name : 'Multiclass character');
}

function class_catalog__combined_class_skills($character, $catalog, $classes = null) {
    $classes = (truth(($classes === null)) ? class_catalog__character_classes($character, $catalog) : $classes);
    $inputs = method(((truth($_v = attr($character, 'sheet_data'))) ? $_v : mapping([])), 'get', 'input', mapping([]));
    return (function() use (&$catalog, &$classes, &$inputs) { $_out = new Bag([], 'set'); foreach (seq($classes) as $key) { foreach (seq(rule_catalog__class_skills($catalog, $key, method($inputs, 'get', 'expert_skills', new Bag([], 'list')))) as $skill) { $_out[] = $skill; } } return $_out; })();
}

function class_catalog__casting_class_keys($catalog, $classes) {
    return (function() use (&$catalog, &$classes) { $_out = new Bag([], 'list'); foreach (seq($classes) as $key) { if (!truth(at(class_catalog__class_profile($catalog, $key), 'casting_ability'))) continue; $_out[] = $key; } return $_out; })();
}

function class_catalog__class_save_bonuses($character, $catalog) {
    if (truth(method(((truth($_v = pk_getattr($character, 'play_data', null))) ? $_v : mapping([])), 'get', 'manual_class_progression'))) {
        return null;
    }
    $rows = (function() use (&$catalog, &$character) { $_out = new Bag([], 'list'); foreach (seq(method(class_catalog__character_classes($character, $catalog), 'items')) as [$key, $level]) { if (!truth(op('LtE', 1, $level) && op('LtE', $level, 20))) continue; $_out[] = at(class_catalog__class_progression_row($character, $catalog, $key, $level), 'saves'); } return $_out; })();
    return (truth($rows) ? (function() use (&$rows) { $_out = new Bag([], 'list'); foreach (seq(pk_zip(...[...seq($rows)])) as $values) { $_out[] = pk_sum($values); } return $_out; })() : null);
}
