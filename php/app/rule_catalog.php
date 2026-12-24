<?php

function rule_catalog__default_catalog($legacy = false) {
    return copyOf(dataset($legacy ? "legacy" : "catalog"));
}

function rule_catalog__load_catalog($db) {
    if (truth(op('NotIn', 'rule_catalog', attr($db, 'info')))) {
        $record = method($db, 'get', model('RuleCatalog'), 1);
        attr($db, 'info')['rule_catalog'] = (truth($record) ? pk_deepcopy(attr($record, 'data')) : rule_catalog__default_catalog());
    }
    return at(attr($db, 'info'), 'rule_catalog');
}

function rule_catalog__equipment($catalog) {
    return mapping([setting('pf1_data_EQUIPMENT'), at($catalog, 'weapons'), method($catalog, 'get', 'armor', mapping([]))]);
}

function rule_catalog__class_skills($catalog, $class_id, $expert_skills = UNSET_ARG) {
    if ($expert_skills === UNSET_ARG) $expert_skills = new Bag([], 'list');
    if (truth(op('Eq', $class_id, 'expert'))) {
        return pk_list($expert_skills);
    }
    return (function() use (&$catalog, &$class_id) { $_out = new Bag([], 'list'); foreach (seq(method(at($catalog, 'skills'), 'items')) as [$key, $meta]) { if (!truth(op('In', $class_id, method($meta, 'get', 'classes', new Bag([], 'list'))))) continue; $_out[] = $key; } return $_out; })();
}

function rule_catalog__effect_total($feats, $catalog, $target, $choice = null) {
    [$seen, $total] = new Bag([pk_set(), 0], 'list');
    foreach (seq($feats) as $feat) {
        $identity = new Bag([method($feat, 'get', 'name'), method($feat, 'get', 'choice', '')], 'list');
        if (truth(op('In', $identity, $seen))) {
            continue;
        }
        method($seen, 'add', $identity);
        $meta = method(at($catalog, 'feats'), 'get', method($feat, 'get', 'name'), mapping([]));
        if (truth(((truth($_v = method($target, 'startswith', 'selected_'))) ? op('NotEq', method($feat, 'get', 'choice'), $choice) : $_v))) {
            continue;
        }
        $total = op('Add', $total, method(method($meta, 'get', 'effects', mapping([])), 'get', $target, 0));
    }
    return $total;
}

function rule_catalog__character_catalog($character) {
    return ((truth($_v = method(((truth($_v = attr($character, 'sheet_data'))) ? $_v : mapping([])), 'get', 'catalog'))) ? $_v : rule_catalog__default_catalog(...['legacy' => true]));
}
