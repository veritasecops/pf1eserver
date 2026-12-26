<?php

function sheet_feats__removable_rows($character, $values, $catalog, $ability_blocks) {
    $computed = method(((truth($_v = attr($character, 'sheet_data'))) ? $_v : mapping([])), 'get', 'computed', mapping([]));
    $fixed = (function() use (&$computed) { $_out = new Bag([], 'set'); foreach (seq(method($computed, 'get', 'feats', new Bag([], 'list'))) as $entry) { $_out[] = feature_links__normalized(op('Add', at($entry, 'name'), (truth(method($entry, 'get', 'choice')) ? (' (' . fmt(at($entry, 'choice'), null) . ')') : ''))); } return $_out; })();
    method($fixed, 'update', (function() use (&$computed) { $_out = new Bag([], 'list'); foreach (seq(method($computed, 'get', 'automatic_feats', new Bag([], 'list'))) as $name) { $_out[] = feature_links__normalized($name); } return $_out; })());
    $feat_names = (function() use (&$catalog) { $_out = new Bag([], 'map'); foreach (seq(at($catalog, 'feats')) as $name) { $_out[feature_links__normalized($name)] = $name; } return $_out; })();
    method($feat_names, 'update', (function() use (&$character) { $_out = new Bag([], 'map'); foreach (seq(at(rule_catalog__character_catalog($character), 'feats')) as $name) { $_out[feature_links__normalized($name)] = $name; } return $_out; })());
    $rows = mapping([]);
    foreach (seq(pk_range(56)) as $row) {
        if (truth(op('In', $row, at($ability_blocks, 'slots')))) {
            continue;
        }
        $label = feature_links__normalized(at($values, ('feature.' . fmt($row, null))));
        if (truth(op('In', $label, $fixed))) {
            continue;
        }
        $name = method($feat_names, 'get', $label);
        if (truth(((truth($_v = !truth($name))) ? ((truth($_v = method($label, 'endswith', ')'))) ? op('In', ' (', $label) : $_v) : $_v))) {
            $name = method($feat_names, 'get', at(method($label, 'rsplit', ' (', 1), 0));
        }
        if (truth($name)) {
            $rows[$row] = $name;
        }
    }
    return $rows;
}

function sheet_feats__remove_feat($character, $values, $catalog, $row, $name) {
    $data = pk_dict(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])));
    $history = method($data, 'get', 'advancement_history', new Bag([], 'list'));
    $feats = mapping([at($catalog, 'feats'), at(rule_catalog__character_catalog($character), 'feats')]);
    $targets = feature_links__feature_targets($catalog);
    $label = at($values, ('feature.' . fmt($row, null)));
    $matches = new Bag([], 'list');
    foreach (seq(pk_enumerate($history)) as [$record_index, $record]) {
        foreach (seq(pk_enumerate(at($record, 'choices'))) as [$choice_index, $choice]) {
            if (truth(((truth($_v = op('NotIn', 'feat', method(at($choice, 'feature'), 'casefold')))) ? $_v : op('NotEq', feature_links__normalized(at($choice, 'choice')), feature_links__normalized($name))))) {
                continue;
            }
            $display = at($choice, 'choice');
            if (truth(($target = method($choice, 'get', 'target')))) {
                $kind = method(method($feats, 'get', $name, mapping([])), 'get', 'choice');
                $display = op('Add', $display, (' (' . fmt(method(method($targets, 'get', $kind, mapping([])), 'get', $target, $target), null) . ')'));
            }
            method($matches, 'append', new Bag([$record_index, $choice_index, $choice, op('Eq', feature_links__normalized($display), feature_links__normalized($label))], 'list'));
        }
    }
    $rules = level_up__sheet_feat_context($character, $catalog, $values);
    $copies = pk_sum((function() use (&$name, &$rules) { $_out = new Bag([], 'list'); foreach (seq(at($rules, 'owned_feats')) as [$feat, $_]) { $_out[] = op('Eq', feature_links__normalized($feat), feature_links__normalized($name)); } return $_out; })());
    if (truth(op('LtE', $copies, 1))) {
        $dependent = pk_next((function() use (&$feats, &$name, &$rules) { $_out = new Bag([], 'list'); foreach (seq(at($rules, 'owned_feats')) as [$feat, $_]) { if (!truth(op('Eq', feature_links__normalized(method(method($feats, 'get', $feat, mapping([])), 'get', 'requires', '')), feature_links__normalized($name)))) continue; $_out[] = $feat; } return $_out; })(), null);
        if (truth($dependent)) {
            throw pk_HTTPException(422, ('Remove ' . fmt($dependent, null) . ' first. It requires ' . fmt($name, null) . '.'));
        }
    }
    $found = pk_next((function() use (&$matches) { $_out = new Bag([], 'list'); foreach (seq($matches) as $match) { if (!truth(at($match, 3))) continue; $_out[] = $match; } return $_out; })(), null);
    if (truth($found)) {
        [$record_index, $choice_index, $choice, $_] = $found;
        $record = at($history, $record_index);
        $updated = mapping([$record, ['choices', (function() use (&$choice_index, &$record) { $_out = new Bag([], 'list'); foreach (seq(pk_enumerate(at($record, 'choices'))) as [$i, $item]) { if (!truth(op('NotEq', $i, $choice_index))) continue; $_out[] = $item; } return $_out; })()]]);
        $later = sliceOf($history, op('Add', $record_index, 1), null, null);
        $applied = method($choice, 'get', 'sheet_adjustments');
        if (truth(((truth($_v = ($applied === null))) ? op('Eq', $found, at($matches, 0)) : $_v))) {
            $applied = level_up__feat_adjustments(method($feats, 'get', $name, mapping([])), $choice, at($record, 'level'));
        }
        if (truth(($applied !== null))) {
            $adjustments = pk_Counter();
            foreach (seq($applied) as [$key, $amount]) {
                $adjustments[$key] = op('Add', at($adjustments, $key), $amount);
            }
            $updated['hp'] = op('Sub', at($updated, 'hp'), at($adjustments, 'hp.total'));
            if (truth(((truth($_v = op('Eq', feature_links__normalized($name), 'toughness'))) ? at($adjustments, 'hp.total') : $_v))) {
                $growth = pk_sum((function() use (&$later) { $_out = new Bag([], 'list'); foreach (seq($later) as $item) { $_out[] = op('Gt', at($item, 'level'), 3); } return $_out; })());
                $adjustments['hp.total'] = op('Add', at($adjustments, 'hp.total'), $growth);
                $adjustments['hp.current'] = op('Add', at($adjustments, 'hp.current'), $growth);
                $later = (function() use (&$later) { $_out = new Bag([], 'list'); foreach (seq($later) as $item) { $_out[] = (truth(op('Gt', at($item, 'level'), 3)) ? mapping([$item, ['hp', op('Sub', at($item, 'hp'), 1)]]) : $item); } return $_out; })();
            }
            foreach (seq(method($adjustments, 'items')) as [$key, $amount]) {
                if (truth(((truth($_v = $amount)) ? op('In', $key, $values) : $_v))) {
                    $data[$key] = pk_str(op('Sub', pk_Decimal(((truth($_v = at($values, $key))) ? $_v : 0)), $amount));
                }
            }
        }
        if (truth(op('Eq', $found, at($matches, 0)))) {
            $later = (function() use (&$later, &$name) { $_out = new Bag([], 'list'); foreach (seq($later) as $item) { $_out[] = mapping([$item, ['choices', (function() use (&$item, &$name) { $_out = new Bag([], 'list'); foreach (seq(at($item, 'choices')) as $entry) { $_out[] = (truth(((truth($_v = op('In', 'feat', method(at($entry, 'feature'), 'casefold')))) ? ((truth($_v = op('Eq', feature_links__normalized(at($entry, 'choice')), feature_links__normalized($name)))) ? op('NotIn', 'sheet_adjustments', $entry) : $_v) : $_v)) ? mapping([$entry, ['sheet_adjustments', new Bag([], 'list')]]) : $entry); } return $_out; })()]]); } return $_out; })();
        }
        $data['advancement_history'] = new Bag([...seq(sliceOf($history, null, $record_index, null)), $updated, ...seq($later)], 'list');
    }
    $data[('feature.' . fmt($row, null))] = '';
    $character->play_data = $data;
}
