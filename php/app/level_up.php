<?php

function level_up__feature_choices($level) {
    $features = (truth(at($level, 'features')) ? pk_re_split(',\\s*(?![^()]*\\))', at($level, 'features')) : new Bag([], 'list'));
    return method($level, 'get', 'choices', (function() use (&$features) { $_out = new Bag([], 'list'); foreach (seq($features) as $feature) { if (!truth(((truth($_v = method(setting('level_up_CHOICES'), 'fullmatch', method($feature, 'lower')))) ? $_v : method(setting('level_up_CHOICES'), 'fullmatch', method(setting('level_up_FEATURE_SUFFIX'), 'sub', '', method($feature, 'lower')))))) continue; $_out[] = $feature; } return $_out; })());
}

function level_up__available($character, $campaign, $catalog) {
    return ((truth($_v = !truth(method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'manual_class_progression')))) ? ((truth($_v = advancement__eligible($character, $campaign))) ? pk_bool(class_catalog__character_classes($character, $catalog)) : $_v) : $_v);
}

function level_up__class_choices($catalog, $classes, $alignment) {
    $allowed = function($key) use (&$alignment, &$classes) {
        if (truth(((truth($_v = op('NotIn', $key, $classes))) ? pk_any((function() use (&$classes, &$key) { $_out = new Bag([], 'list'); foreach (seq(setting('level_up_EXCLUSIVE_CLASSES')) as $group) { $_out[] = ((truth($_v = op('In', $key, $group))) ? op('BitAnd', $group, method($classes, 'keys')) : $_v); } return $_out; })()) : $_v))) {
            return false;
        }
        if (truth(((truth($_v = !truth($alignment))) ? op('In', $key, $classes) : $_v))) {
            return true;
        }
        if (truth(op('Eq', $key, 'paladin'))) {
            return op('Eq', $alignment, 'LG');
        }
        if (truth(op('In', $key, new Bag(['monk', 'monk-unchained'], 'set')))) {
            return method($alignment, 'startswith', 'L');
        }
        if (truth(op('In', $key, new Bag(['barbarian', 'barbarian-unchained', 'bard'], 'set')))) {
            return ((truth($_v = !truth(method($alignment, 'startswith', 'L')))) ? pk_bool(((truth($_v = $alignment)) ? $_v : op('In', $key, $classes))) : $_v);
        }
        if (truth(op('In', $key, new Bag(['druid', 'shifter'], 'set')))) {
            return op('In', 'N', $alignment);
        }
        if (truth(op('Eq', $key, 'antipaladin'))) {
            return op('Eq', $alignment, 'CE');
        }
        return true;
    };
    $options = (function() use (&$allowed, &$catalog, &$classes) { $_out = new Bag([], 'list'); foreach (seq(setting('pf1_data_CLASSES')) as $key) { if (!truth(((truth($_v = $allowed($key))) ? op('Lt', method($classes, 'get', $key, 0), 20) : $_v))) continue; $_out[] = new Bag([$key, at(class_catalog__class_profile($catalog, $key), 'name'), method($classes, 'get', $key, 0)], 'list'); } return $_out; })();
    return pk_sorted($options, ...['key' => fn($item) => new Bag([!truth(at($item, 2)), method(at($item, 1), 'casefold')], 'list')]);
}

function level_up__plan($ctx, $character, $selected_class = null, $specialization = null) {
    $db = attr($ctx, 'db');
    $campaign = (truth(attr($character, 'campaign_id')) ? method($db, 'get', model('Campaign'), attr($character, 'campaign_id')) : null);
    $current_catalog = rule_catalog__load_catalog($db);
    if (truth(method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'manual_class_progression'))) {
        return null;
    }
    $classes = class_catalog__character_classes($character, $current_catalog);
    $speed = advancement__track($campaign);
    $eligible_level = advancement__level_for(advancement__saved_xp($character, $speed), $speed);
    if (truth(((truth($_v = !truth($classes))) ? $_v : op('LtE', $eligible_level, attr($character, 'level'))))) {
        return null;
    }
    $owner = method($db, 'get', model('User'), attr($character, 'owner_id'));
    $gm = (truth($campaign) ? method($db, 'get', model('User'), attr($campaign, 'owner_id')) : null);
    $values = deluxe_sheet__sheet_values($character, $owner, $campaign, $gm, ...['progression_catalog' => $current_catalog]);
    $options = level_up__class_choices($current_catalog, $classes, at($values, 'alignment'));
    if (truth(!truth($options))) {
        return null;
    }
    if (truth(((truth($_v = $selected_class)) ? op('NotIn', $selected_class, (function() use (&$options) { $_out = new Bag([], 'set'); foreach (seq($options) as $option) { $_out[] = at($option, 0); } return $_out; })()) : $_v))) {
        throw pk_HTTPException(422, 'Choose an eligible class for this level.');
    }
    $class_id = ((truth($_v = $selected_class)) ? $_v : pk_next((function() use (&$classes, &$options) { $_out = new Bag([], 'list'); foreach (seq($classes) as $key) { if (!truth(pk_any((function() use (&$key, &$options) { $_out = new Bag([], 'list'); foreach (seq($options) as $option) { $_out[] = op('Eq', at($option, 0), $key); } return $_out; })()))) continue; $_out[] = $key; } return $_out; })(), at(at($options, 0), 0)));
    $profile = class_catalog__class_profile($current_catalog, $class_id);
    $target = op('Add', attr($character, 'level'), 1);
    $class_level = op('Add', method($classes, 'get', $class_id, 0), 1);
    if (truth(((truth($_v = op('Eq', $class_id, 'vigilante'))) ? op('Eq', $class_level, 1) : $_v))) {
        $specialization = ((truth($_v = $specialization)) ? $_v : 'stalker');
        if (truth(op('NotIn', $specialization, new Bag(['stalker', 'avenger'], 'set')))) {
            throw pk_HTTPException(422, 'Choose a vigilante specialization.');
        }
    } else {
        $specialization = null;
    }
    $previous = class_catalog__class_progression_row($character, $current_catalog, $class_id, op('Sub', $class_level, 1));
    $current = class_catalog__class_progression_row($character, $current_catalog, $class_id, $class_level, ...['specialization' => $specialization]);
    $updated_classes = mapping([$classes, [$class_id, $class_level]]);
    $primary_caster = pk_next(pk_iter(class_catalog__casting_class_keys($current_catalog, $updated_classes)), null);
    $casting_progression = null;
    if (truth($primary_caster)) {
        $casting_progression = mapping([['profile', class_catalog__class_profile($current_catalog, $primary_caster)], ['previous', class_catalog__class_progression_row($character, $current_catalog, $primary_caster, method($classes, 'get', $primary_caster, 0))], ['current', class_catalog__class_progression_row($character, $current_catalog, $primary_caster, at($updated_classes, $primary_caster))], ['level', at($updated_classes, $primary_caster)], ['class_id', $primary_caster], ['advanced', op('Eq', $primary_caster, $class_id)]]);
    }
    $favored = class_catalog__favored_class_keys($character, $classes);
    $second_favored = ((truth($_v = op('Eq', method(attr($character, 'ancestry'), 'casefold'), 'half-elf'))) ? op('Eq', pk_len($favored), 1) : $_v);
    $favored_options = (truth($second_favored) ? pk_sorted((function() use (&$current_catalog, &$favored) { $_out = new Bag([], 'list'); foreach (seq(setting('pf1_data_CLASSES')) as $key) { if (!truth(op('NotIn', $key, $favored))) continue; $_out[] = new Bag([$key, at(class_catalog__class_profile($current_catalog, $key), 'name')], 'list'); } return $_out; })(), ...['key' => fn($item) => method(at($item, 1), 'casefold')]) : new Bag([], 'list'));
    $bab = op('Sub', at($current, 'bab'), at($previous, 'bab'));
    $features = (truth(at($current, 'features')) ? pk_re_split(',\\s*(?![^()]*\\))', at($current, 'features')) : new Bag([], 'list'));
    $choices = (truth(op('Mod', $target, 2)) ? new Bag(['General feat'], 'list') : new Bag([], 'list'));
    method($choices, 'extend', level_up__feature_choices($current));
    if (truth(op('Eq', $class_level, 1))) {
        method($choices, 'extend', (function() use (&$choices, &$class_id) { $_out = new Bag([], 'list'); foreach (seq(method(setting('class_catalog_FIRST_LEVEL_CHOICES'), 'get', $class_id, new Bag([], 'list'))) as $label) { if (!truth(op('NotIn', $label, $choices))) continue; $_out[] = $label; } return $_out; })());
    }
    if (truth(((truth($_v = op('Eq', $class_id, 'druid'))) ? ((truth($_v = op('Eq', $class_level, 1))) ? op('NotIn', 'Druidic', method(at($values, 'languages'), 'split', ', ')) : $_v) : $_v))) {
        $class_language = 'Druidic';
    } else {
        $class_language = '';
    }
    $catalog = rule_catalog__character_catalog($character);
    $trained = class_catalog__combined_class_skills($character, $catalog, $updated_classes);
    $rows = (function() use (&$catalog, &$current_catalog, &$trained, &$values) { $_out = new Bag([], 'list'); foreach (seq(deluxe_sheet__skill_rows($catalog)) as [$key, $item]) { $_out[] = new Bag([$key, op('Add', at($item, 'name'), (truth(method($key, 'endswith', '-2')) ? ' (second specialty)' : '')), op('In', method($key, 'removesuffix', '-2'), $trained), pk_int(pk_Decimal(((truth($_v = at($values, ('skill.' . fmt($key, null) . '.ranks')))) ? $_v : 0))), weapons__safe_weapon_url(method(method(at($current_catalog, 'skills'), 'get', method($key, 'removesuffix', '-2'), $item), 'get', 'url', '')), method($item, 'get', 'enabled', true)], 'list'); } return $_out; })();
    $old_bab = pk_sum((function() use (&$character, &$classes, &$current_catalog) { $_out = new Bag([], 'list'); foreach (seq(method($classes, 'items')) as [$key, $level]) { $_out[] = at(class_catalog__class_progression_row($character, $current_catalog, $key, $level), 'bab'); } return $_out; })());
    $feat_bab = pk_float(op('Add', pk_Decimal((truth(op('Gt', pk_len($updated_classes), 1)) ? $old_bab : ((truth($_v = at($values, 'bab'))) ? $_v : $old_bab))), $bab));
    return mapping([['class_id', $class_id], ['profile', $profile], ['target', $target], ['values', $values], ['features', $features], ['class_level', $class_level], ['class_options', $options], ['classes', $updated_classes], ['old_bab', $old_bab], ['specialization', $specialization], ['favored_classes', $favored], ['favored_options', $favored_options], ['is_favored', op('In', $class_id, $favored)], ['rank_bases', (function() use (&$classes, &$current_catalog) { $_out = new Bag([], 'list'); foreach (seq(method($classes, 'items')) as [$key, $count]) { foreach (seq(pk_range($count)) as $_) { $_out[] = at(class_catalog__class_profile($current_catalog, $key), 'ranks'); } } return $_out; })()], ['casting_progression', $casting_progression], ['automatic_feats', (truth(op('Eq', $class_level, 1)) ? at($profile, 'automatic_feats') : new Bag([], 'list'))], ['class_language', $class_language], ['choices', $choices], ['rows', $rows], ['bab', $bab], ['saves', (function() use (&$current, &$previous) { $_out = new Bag([], 'list'); foreach (seq(pk_zip(at($previous, 'saves'), at($current, 'saves'))) as [$before, $after]) { $_out[] = op('Sub', $after, $before); } return $_out; })()], ['current', $current], ['speed', $speed], ['threshold', at(at(setting('advancement_XP_TRACKS'), $speed), op('Sub', $target, 1))], ['eligible_level', $eligible_level], ['human', op('Eq', method(attr($character, 'ancestry'), 'casefold'), 'human')], ['missing', op('Add', (function() use (&$values) { $_out = new Bag([], 'list'); foreach (seq(new Bag(['con', 'int'], 'list')) as $key) { if (!truth(!truth(at($values, ('ability.' . fmt($key, null) . '.score'))))) continue; $_out[] = at(setting('pf1_data_ABILITIES'), $key); } return $_out; })(), (truth(!truth(at($values, 'hp.total'))) ? new Bag(['Maximum HP'], 'list') : new Bag([], 'list')))], ['fighter_weapon_slots', (function() use (&$choices, &$class_id) { $_out = new Bag([], 'set'); foreach (seq(pk_enumerate($choices)) as [$index, $label]) { if (!truth(((truth($_v = op('Eq', $class_id, 'fighter'))) ? method(method($label, 'casefold'), 'startswith', 'weapon training') : $_v))) continue; $_out[] = $index; } return $_out; })()], ['fighter_weapon_choices', (truth(op('Eq', $class_id, 'fighter')) ? pk_sorted(op('Sub', method(trait_rules__fighter_weapon_groups(), 'keys'), method(trait_rules__trained_weapon_groups($character), 'keys'))) : new Bag([], 'list'))], level_up__feat_context($character, $current_catalog, $values, $updated_classes, $feat_bab), ['feat_slots', (function() use (&$choices, &$class_id, &$class_level, &$profile) { $_out = new Bag([], 'map'); foreach (seq(pk_enumerate($choices)) as [$index, $label]) { if (!truth(op('In', 'feat', method($label, 'casefold')))) continue; $_out[$index] = level_up__feat_slot($class_id, $class_level, $profile, $label); } return $_out; })()], ['class_summary', (truth(op('Gt', pk_len($updated_classes), 1)) ? class_catalog__class_summary($current_catalog, $updated_classes) : '')]]);
}

function level_up__feat_context($character, $catalog, $values, $classes, $bab) {
    $feats = at($catalog, 'feats');
    $targets = feature_links__feature_targets($catalog);
    $target_keys = (function() use (&$key, &$label, &$targets) { $_out = new Bag([], 'map'); foreach (seq(method($targets, 'items')) as [$kind, $entries]) { $_out[$kind] = (function() use (&$entries) { $_out = new Bag([], 'map'); foreach (seq(method($entries, 'items')) as [$key, $label]) { $_out[method($label, 'casefold')] = $key; } return $_out; })(); } return $_out; })();
    $feat_names = (function() use (&$feats) { $_out = new Bag([], 'map'); foreach (seq($feats) as $name) { $_out[method($name, 'casefold')] = $name; } return $_out; })();
    $computed = method(((truth($_v = attr($character, 'sheet_data'))) ? $_v : mapping([])), 'get', 'computed', mapping([]));
    $owned = (function() use (&$computed) { $_out = new Bag([], 'set'); foreach (seq(method($computed, 'get', 'feats', new Bag([], 'list'))) as $entry) { $_out[] = new Bag([at($entry, 'name'), method($entry, 'get', 'choice', '')], 'list'); } return $_out; })();
    method($owned, 'update', (function() use (&$computed) { $_out = new Bag([], 'list'); foreach (seq(method($computed, 'get', 'automatic_feats', new Bag([], 'list'))) as $name) { $_out[] = new Bag([$name, ''], 'list'); } return $_out; })());
    method($owned, 'update', (function() use (&$character) { $_out = new Bag([], 'list'); foreach (seq(method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'advancement_history', new Bag([], 'list'))) as $record) { foreach (seq(at($record, 'choices')) as $entry) { if (!truth(op('In', 'feat', method(at($entry, 'feature'), 'casefold')))) continue; $_out[] = new Bag([at($entry, 'choice'), method($entry, 'get', 'target', '')], 'list'); } } return $_out; })());
    foreach (seq(pk_range(56)) as $row) {
        $label = at($values, ('feature.' . fmt($row, null)));
        $name = method($feat_names, 'get', method($label, 'casefold'));
        if (truth(((truth($_v = $name)) ? !truth(pk_any((function() use (&$name, &$owned) { $_out = new Bag([], 'list'); foreach (seq($owned) as [$existing, $_]) { $_out[] = op('Eq', $existing, $name); } return $_out; })())) : $_v))) {
            method($owned, 'add', new Bag([$name, ''], 'list'));
        } else {
            if (truth(((truth($_v = !truth($name))) ? ((truth($_v = method($label, 'endswith', ')'))) ? op('In', ' (', $label) : $_v) : $_v))) {
                [$base, $detail] = method(sliceOf($label, null, -(1), null), 'rsplit', ' (', 1);
                $name = method($feat_names, 'get', method($base, 'casefold'));
                if (truth(((truth($_v = $name)) ? ($key = method(method($target_keys, 'get', method(at($feats, $name), 'get', 'choice'), mapping([])), 'get', method($detail, 'casefold'))) : $_v))) {
                    method($owned, 'add', new Bag([$name, $key], 'list'));
                }
            }
        }
    }
    return mapping([['feat_catalog', $feats], ['owned_feats', pk_sorted($owned)], ['feat_targets', $targets], ['feat_bab', $bab], ['blocked_class_feats', feat_class_requirements__class_feat_gate($character, $catalog, $classes, $bab, $owned)], ['feat_scores', (function() use (&$values) { $_out = new Bag([], 'map'); foreach (seq(setting('pf1_data_ABILITIES')) as $key) { $_out[$key] = pk_float(pk_Decimal(((truth($_v = at($values, ('ability.' . fmt($key, null) . '.score')))) ? $_v : 0))); } return $_out; })()]]);
}

function level_up__sheet_feat_context($character, $catalog, $values) {
    $classes = class_catalog__character_classes($character, $catalog);
    $bab = pk_sum((function() use (&$catalog, &$character, &$classes) { $_out = new Bag([], 'list'); foreach (seq(method($classes, 'items')) as [$key, $level]) { $_out[] = at(class_catalog__class_progression_row($character, $catalog, $key, $level), 'bab'); } return $_out; })());
    return mapping([level_up__feat_context($character, $catalog, $values, $classes, pk_float(pk_Decimal(((truth($_v = at($values, 'bab'))) ? $_v : $bab)))), ['feat_slots', mapping([[0, '']])]]);
}

function level_up__sheet_feat_options($rules) {
    $options = level_up__feat_options($rules);
    $owned = pk_set(pk_map('tuple', at($rules, 'owned_feats')));
    $available = new Bag([], 'list');
    foreach (seq(method($options, 'items')) as [$name, $feat]) {
        $kind = at($feat, 'choice');
        $targets = (truth($kind) ? (function() use (&$kind, &$name, &$owned, &$rules) { $_out = new Bag([], 'list'); foreach (seq(method(at($rules, 'feat_targets'), 'get', $kind, mapping([]))) as $key) { if (!truth(op('NotIn', new Bag([$name, $key], 'list'), $owned))) continue; $_out[] = $key; } return $_out; })() : new Bag([''], 'list'));
        if (truth(!truth($targets))) {
            continue;
        }
        $errors = new Bag([], 'list');
        level_up__validate_feats($rules, new Bag([mapping([['feature', 'feat'], ['choice', $name], ['target', at($targets, 0)]])], 'list'), '', $errors, $options);
        if (truth(!truth($errors))) {
            method($available, 'append', mapping([['name', $name], ['url', at($feat, 'url')], ['choice', $kind], ['targets', (truth($kind) ? $targets : new Bag([], 'list'))]]));
        }
    }
    return $available;
}

function level_up__feat_slot($class_id, $class_level, $profile, $label) {
    $label = method($label, 'casefold');
    if (truth(((truth($_v = op('Eq', $class_level, 1))) ? ((truth($_v = op('Eq', $label, 'bonus feat'))) ? op('Eq', at($profile, 'bonus_feat'), 'monk') : $_v) : $_v))) {
        return 'monk';
    }
    if (truth(op('In', 'teamwork', $label))) {
        return 'teamwork';
    }
    if (truth(((truth($_v = op('In', 'combat', $label))) ? $_v : ((truth($_v = op('Eq', $label, 'bonus feat'))) ? op('In', $class_id, new Bag(['fighter', 'gunslinger', 'warpriest'], 'set')) : $_v)))) {
        return 'combat';
    }
    return '';
}

function level_up__feat_options($advancement) {
    return (function() use (&$advancement) { $_out = new Bag([], 'map'); foreach (seq(pk_sorted(method(at($advancement, 'feat_catalog'), 'items'), ...['key' => fn($entry) => method(at($entry, 0), 'casefold')])) as [$name, $item]) { if (!truth(((truth($_v = method($item, 'get', 'enabled', true))) ? op('NotIn', method($name, 'casefold'), at($advancement, 'blocked_class_feats')) : $_v))) continue; $_out[$name] = mapping([['url', weapons__safe_weapon_url(method($item, 'get', 'url', ''))], ['combat', method($item, 'get', 'combat', false)], ['teamwork', op('In', 'Teamwork', method($item, 'get', 'categories', new Bag([], 'list')))], ['monk', method($item, 'get', 'monk', false)], ['scores', (function() use (&$item) { $_out = new Bag([], 'map'); foreach (seq(setting('pf1_data_ABILITIES')) as $key) { if (!truth(method($item, 'get', $key))) continue; $_out[$key] = at($item, $key); } return $_out; })()], ['bab', method($item, 'get', 'bab', 0)], ['requires', method($item, 'get', 'requires', '')], ['repeatable', method($item, 'get', 'repeatable', false)], ['choice', method($item, 'get', 'choice', '')]]); } return $_out; })();
}

function level_up__validate_feats($advancement, $selections, $ability, $errors, $options = null) {
    if (truth(($options === null))) {
        $options = level_up__feat_options($advancement);
    }
    $owned = at($advancement, 'owned_feats');
    $slots = at($advancement, 'feat_slots');
    $selected = (function() use (&$selections, &$slots) { $_out = new Bag([], 'set'); foreach (seq(pk_enumerate($selections)) as [$index, $entry]) { if (!truth(op('In', $index, $slots))) continue; $_out[] = at($entry, 'choice'); } return $_out; })();
    $owned_names = (function() use (&$owned) { $_out = new Bag([], 'set'); foreach (seq($owned) as [$name, $_]) { $_out[] = $name; } return $_out; })();
    $taken = pk_list($owned);
    foreach (seq(method($slots, 'items')) as [$index, $slot]) {
        $entry = at($selections, $index);
        [$name, $target] = new Bag([at($entry, 'choice'), method($entry, 'get', 'target', '')], 'list');
        $feat = method($options, 'get', $name);
        if (truth(((truth($_v = !truth($feat))) ? $_v : ((truth($_v = $slot)) ? !truth(at($feat, $slot)) : $_v)))) {
            method($errors, 'append', ('Choose an available feat for ' . fmt(at($entry, 'feature'), null) . '.'));
            continue;
        }
        if (truth(((truth($_v = op('NotEq', $slot, 'monk'))) ? ((truth($_v = op('Gt', at($feat, 'bab'), at($advancement, 'feat_bab')))) ? $_v : pk_any((function() use (&$ability, &$advancement, &$feat) { $_out = new Bag([], 'list'); foreach (seq(method(at($feat, 'scores'), 'items')) as [$key, $score]) { $_out[] = op('Lt', op('Add', at(at($advancement, 'feat_scores'), $key), op('Eq', $key, $ability)), $score); } return $_out; })())) : $_v))) {
            method($errors, 'append', (fmt($name, null) . ' exceeds the character\'s ability score or base attack bonus.'));
        }
        $prerequisite = (truth(op('NotEq', $slot, 'monk')) ? at($feat, 'requires') : '');
        $visited = new Bag([$name], 'set');
        while (truth(((truth($_v = $prerequisite)) ? op('NotIn', $prerequisite, $owned_names) : $_v))) {
            if (truth(((truth($_v = op('NotIn', $prerequisite, $selected))) ? $_v : op('In', $prerequisite, $visited)))) {
                method($errors, 'append', (fmt($name, null) . ' requires ' . fmt($prerequisite, null) . '.'));
                break;
            }
            method($visited, 'add', $prerequisite);
            $prerequisite = method(method($options, 'get', $prerequisite, mapping([])), 'get', 'requires', '');
        }
        $choice = at($feat, 'choice');
        if (truth(((truth($_v = $choice)) ? op('NotIn', $target, method(at($advancement, 'feat_targets'), 'get', $choice, mapping([]))) : $_v))) {
            method($errors, 'append', ('Choose a valid ' . fmt($choice, null) . ' for ' . fmt($name, null) . '.'));
        }
        if (truth(pk_any((function() use (&$feat, &$name, &$taken, &$target) { $_out = new Bag([], 'list'); foreach (seq($taken) as [$existing, $previous]) { $_out[] = ((truth($_v = op('Eq', $existing, $name))) ? ((truth($_v = !truth(at($feat, 'repeatable')))) ? $_v : op('Eq', $previous, $target)) : $_v); } return $_out; })()))) {
            method($errors, 'append', (fmt($name, null) . ' is already selected.'));
        }
        method($taken, 'append', new Bag([$name, $target], 'list'));
    }
}

function level_up__feat_adjustments($feat, $entry, $level) {
    foreach (seq(method(method($feat, 'get', 'effects', mapping([])), 'items')) as [$effect, $amount]) {
        if (truth(op('Eq', $effect, 'hp'))) {
            $amount = (truth(op('Eq', method(at($entry, 'choice'), 'casefold'), 'toughness')) ? pk_max($level, $amount) : $amount);
            yield new Bag(['hp.total', $amount], 'list');
            yield new Bag(['hp.current', $amount], 'list');
        } else {
            if (truth(op('In', $effect, new Bag(['fortitude', 'reflex', 'will'], 'set')))) {
                yield new Bag([('save.' . fmt($effect, null) . '.misc'), $amount], 'list');
            } else {
                if (truth(op('Eq', $effect, 'initiative'))) {
                    yield new Bag(['initiative.misc', $amount], 'list');
                } else {
                    if (truth(op('Eq', $effect, 'dodge'))) {
                        yield new Bag(['ac.dodge', $amount], 'list');
                    } else {
                        if (truth(((truth($_v = op('Eq', $effect, 'selected_skill'))) ? $_v : method($effect, 'startswith', 'skill:')))) {
                            $skill = (truth(op('Eq', $effect, 'selected_skill')) ? method($entry, 'get', 'target') : at(method($effect, 'partition', ':'), 2));
                            yield new Bag([('skill.' . fmt($skill, null) . '.misc'), $amount], 'list');
                        }
                    }
                }
            }
        }
    }
}

function level_up__submit($character, $advancement, $form) {
    [$target, $profile] = new Bag([at($advancement, 'target'), at($advancement, 'profile')], 'list');
    $values = at($advancement, 'values');
    [$errors, $changes] = new Bag([new Bag([], 'list'), mapping([])], 'list');
    $text = function($key, $limit) use (&$errors, &$form) {
        $value = method(pk_str(method($form, 'get', $key, '')), 'strip');
        if (truth(op('Gt', pk_len($value), $limit))) {
            method($errors, 'append', ('Use up to ' . fmt($limit, null) . ' characters for ' . fmt(method($key, 'replace', '_', ' '), null) . '.'));
        }
        return $value;
    };
    $whole = function($key, $minimum, $maximum) use (&$errors, &$form) {
        $raw = pk_str(method($form, 'get', $key, ''));
        if (truth(((truth($_v = !truth(pk_re_fullmatch('[0-9]{1,3}', $raw)))) ? $_v : !truth(op('LtE', $minimum, pk_int($raw)) && op('LtE', pk_int($raw), $maximum))))) {
            method($errors, 'append', ('Enter ' . fmt(method($key, 'replace', '_', ' '), null) . ' between ' . fmt($minimum, null) . ' and ' . fmt($maximum, null) . '.'));
            return $minimum;
        }
        return pk_int($raw);
    };
    $number = function($key, $default = 0) use (&$values) {
        return (truth(at($values, $key)) ? pk_Decimal(at($values, $key)) : pk_Decimal($default));
    };
    $add = function($key, $amount, $default = 0) use (&$changes, &$number) {
        $changes[$key] = pk_str((truth(op('In', $key, $changes)) ? op('Add', pk_Decimal(at($changes, $key)), $amount) : op('Add', $number($key, $default), $amount)));
    };
    $roll = $whole('hit_die', 1, at($profile, 'hd'));
    $favored_classes = at($advancement, 'favored_classes');
    $second = method($form, 'get', 'second_favored', '');
    if (truth($second)) {
        if (truth(op('NotIn', $second, (function() use (&$advancement) { $_out = new Bag([], 'set'); foreach (seq(at($advancement, 'favored_options')) as [$key, $_]) { $_out[] = $key; } return $_out; })()))) {
            method($errors, 'append', 'Choose an available second favored class.');
        } else {
            $favored_classes = new Bag([...seq($favored_classes), $second], 'list');
        }
    }
    $favored = method($form, 'get', 'favored', 'none');
    if (truth(((truth($_v = op('NotIn', $favored, new Bag(['hp', 'skill', 'none'], 'set')))) ? $_v : ((truth($_v = op('NotEq', $favored, 'none'))) ? op('NotIn', at($advancement, 'class_id'), $favored_classes) : $_v)))) {
        method($errors, 'append', 'Choose a reward only for a favored class.');
    }
    $ability = (truth(op('Eq', op('Mod', $target, 4), 0)) ? method($form, 'get', 'ability', '') : '');
    if (truth(op('Eq', op('Mod', $target, 4), 0))) {
        if (truth(((truth($_v = op('NotIn', $ability, setting('pf1_data_ABILITIES')))) ? $_v : !truth(method($values, 'get', ('ability.' . fmt($ability, null) . '.score')))))) {
            method($errors, 'append', 'Choose an ability with a permanent score to increase.');
        } else {
            $add(('ability.' . fmt($ability, null) . '.score'), 1);
        }
    }
    if (truth(at($advancement, 'missing'))) {
        method($errors, 'append', 'Save the missing character sheet values before advancing.');
    }
    $old_con = op('FloorDiv', op('Sub', pk_int($number('ability.con.score', 10)), 10), 2);
    $old_int = op('FloorDiv', op('Sub', pk_int($number('ability.int.score', 10)), 10), 2);
    $con_increase = pk_int(((truth($_v = op('Eq', $ability, 'con'))) ? op('Eq', op('Mod', pk_int($number('ability.con.score', 10)), 2), 1) : $_v));
    $int_increase = pk_int(((truth($_v = op('Eq', $ability, 'int'))) ? op('Eq', op('Mod', pk_int($number('ability.int.score', 10)), 2), 1) : $_v));
    $hp = op('Add', op('Add', pk_max(1, op('Add', op('Add', $roll, $old_con), $con_increase)), pk_int(op('Eq', $favored, 'hp'))), op('Mult', $con_increase, op('Sub', $target, 1)));
    $add('hp.total', $hp);
    $add('hp.current', $hp, $number('hp.total'));
    $add('bab', at($advancement, 'bab'), at($advancement, 'old_bab'));
    $changes['skill_points.base'] = pk_str(at($profile, 'ranks'));
    if (truth(at($advancement, 'class_language'))) {
        $changes['languages'] = method(', ', 'join', pk_filter(null, new Bag([at($values, 'languages'), at($advancement, 'class_language')], 'list')));
    }
    $after = pk_max(1, op('Add', op('Add', at($profile, 'ranks'), $old_int), $int_increase));
    $retroactive = pk_sum((function() use (&$advancement, &$int_increase, &$old_int) { $_out = new Bag([], 'list'); foreach (seq(at($advancement, 'rank_bases')) as $base) { $_out[] = op('Sub', pk_max(1, op('Add', op('Add', $base, $old_int), $int_increase)), pk_max(1, op('Add', $base, $old_int))); } return $_out; })());
    $budget = op('Add', op('Add', op('Add', $after, $retroactive), at($advancement, 'human')), op('Eq', $favored, 'skill'));
    $allocated = 0;
    foreach (seq(at($advancement, 'rows')) as [$key, $_, $_, $ranks, $_, $enabled]) {
        if (truth(((truth($_v = $enabled)) ? method($form, 'get', ('rank_' . fmt($key, null)), '') : $_v))) {
            $added = $whole(('rank_' . fmt($key, null)), 0, pk_max(0, op('Sub', $target, $ranks)));
            $allocated = op('Add', $allocated, $added);
            if (truth($added)) {
                $changes[('skill.' . fmt($key, null) . '.ranks')] = pk_str(op('Add', $ranks, $added));
            }
        }
    }
    if (truth(op('NotEq', $allocated, $budget))) {
        method($errors, 'append', ('Assign exactly ' . fmt($budget, null) . ' skill ranks. You assigned ' . fmt($allocated, null) . '.'));
    }
    $selections = new Bag([], 'list');
    foreach (seq(pk_enumerate(at($advancement, 'choices'))) as [$index, $label]) {
        $entry = $text(('choice_' . fmt($index, null)), 150);
        if (truth(op('In', $index, at($advancement, 'fighter_weapon_slots')))) {
            $entry = ((truth($_v = trait_rules__weapon_group_name($entry))) ? $_v : '');
            if (truth(op('NotIn', $entry, at($advancement, 'fighter_weapon_choices')))) {
                method($errors, 'append', 'Choose a Fighter weapon group that the character has not already trained.');
            }
        } else {
            if (truth(!truth($entry))) {
                method($errors, 'append', ('Record your choice for ' . fmt($label, null) . '.'));
            }
        }
        method($selections, 'append', mapping([['feature', $label], ['choice', $entry]]));
        if (truth(op('In', $index, at($advancement, 'feat_slots')))) {
            at($selections, -(1))['target'] = $text(('target_' . fmt($index, null)), 100);
        }
    }
    level_up__validate_feats($advancement, $selections, $ability, $errors);
    if (truth(($specialization = at($advancement, 'specialization')))) {
        $changes['vigilante_specialization'] = $specialization;
        method($selections, 'append', mapping([['feature', 'Vigilante specialization'], ['choice', method($specialization, 'capitalize')]]));
    }
    $existing_features = (function() use (&$values) { $_out = new Bag([], 'set'); foreach (seq(pk_range(56)) as $i) { $_out[] = method(at($values, ('feature.' . fmt($i, null))), 'casefold'); } return $_out; })();
    $free = pk_iter((function() use (&$values) { $_out = new Bag([], 'list'); foreach (seq(pk_range(56)) as $i) { if (!truth(!truth(at($values, ('feature.' . fmt($i, null)))))) continue; $_out[] = $i; } return $_out; })());
    $automatic = (function() use (&$_, &$advancement) { $_out = new Bag([], 'list'); foreach (seq(at($advancement, 'automatic_feats')) as $name) { if (!truth(!truth(pk_any((function() use (&$advancement, &$name) { $_out = new Bag([], 'list'); foreach (seq(at($advancement, 'owned_feats')) as [$owned, $_]) { $_out[] = op('Eq', method($name, 'casefold'), method($owned, 'casefold')); } return $_out; })())))) continue; $_out[] = mapping([['feature', 'Automatic class feat'], ['choice', $name]]); } return $_out; })();
    if (truth(pk_any((function() use (&$automatic, &$selections) { $_out = new Bag([], 'list'); foreach (seq($selections) as $entry) { foreach (seq($automatic) as $granted) { $_out[] = op('Eq', at($entry, 'choice'), at($granted, 'choice')); } } return $_out; })()))) {
        method($errors, 'append', 'Choose a feat different from the feats granted automatically by this class.');
    }
    foreach (seq(new Bag([...seq($selections), ...seq($automatic)], 'list')) as $entry) {
        [$label, $choice] = new Bag([at($entry, 'feature'), at($entry, 'choice')], 'list');
        $display = (truth(op('In', 'feat', method($label, 'casefold'))) ? $choice : (fmt($label, null) . ': ' . fmt($choice, null)));
        if (truth(($target_key = method($entry, 'get', 'target')))) {
            $kind = method(method(at($advancement, 'feat_catalog'), 'get', $choice, mapping([])), 'get', 'choice');
            $display = op('Add', $display, (' (' . fmt(method(method(at($advancement, 'feat_targets'), 'get', $kind, mapping([])), 'get', $target_key, $target_key), null) . ')'));
        }
        if (truth(((truth($_v = op('NotIn', method($display, 'casefold'), $existing_features))) ? (($slot = pk_next($free, null)) !== null) : $_v))) {
            $changes[('feature.' . fmt($slot, null))] = $display;
            method($existing_features, 'add', method($display, 'casefold'));
        }
    }
    $feats = mapping([at($advancement, 'feat_catalog'), at(rule_catalog__character_catalog($character), 'feats')]);
    $feat_names = (function() use (&$feats) { $_out = new Bag([], 'map'); foreach (seq($feats) as $name) { $_out[method($name, 'casefold')] = $name; } return $_out; })();
    $history = method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'advancement_history', new Bag([], 'list'));
    $previous_feats = (function() use (&$history) { $_out = new Bag([], 'set'); foreach (seq($history) as $record) { foreach (seq(at($record, 'choices')) as $item) { if (!truth(op('In', 'feat', method(at($item, 'feature'), 'casefold')))) continue; $_out[] = method(pk_str(at($item, 'choice')), 'casefold'); } } return $_out; })();
    $previous_feats = op('BitOr', $previous_feats, (function() use (&$values) { $_out = new Bag([], 'set'); foreach (seq(pk_range(56)) as $i) { $_out[] = method(at($values, ('feature.' . fmt($i, null))), 'casefold'); } return $_out; })());
    if (truth(((truth($_v = op('In', 'toughness', $previous_feats))) ? op('Gt', $target, 3) : $_v))) {
        $add('hp.total', 1);
        $add('hp.current', 1);
        $hp = op('Add', $hp, 1);
    }
    foreach (seq(new Bag([...seq($selections), ...seq($automatic)], 'list')) as $entry) {
        $name = method(at($entry, 'choice'), 'casefold');
        if (truth(op('NotIn', 'feat', method(at($entry, 'feature'), 'casefold')))) {
            continue;
        }
        $adjustments = new Bag([], 'list');
        if (truth(((truth($_v = op('In', $name, $feat_names))) ? op('NotIn', $name, $previous_feats) : $_v))) {
            method($previous_feats, 'add', $name);
            $adjustments = (function() use (&$entry, &$feat_names, &$feats, &$name, &$target, &$values) { $_out = new Bag([], 'list'); foreach (seq(level_up__feat_adjustments(at($feats, at($feat_names, $name)), $entry, $target)) as [$key, $amount]) { if (!truth(op('In', $key, $values))) continue; $_out[] = new Bag([$key, $amount], 'list'); } return $_out; })();
        }
        $entry['sheet_adjustments'] = $adjustments;
        foreach (seq($adjustments) as [$key, $amount]) {
            $add($key, $amount);
            if (truth(op('Eq', $key, 'hp.total'))) {
                $hp = op('Add', $hp, $amount);
            }
        }
    }
    $casting = at($advancement, 'casting_progression');
    if (truth($casting)) {
        [$previous, $current] = new Bag([at($casting, 'previous'), at($casting, 'current')], 'list');
        $slots_by_level = method($current, 'get', 'slots', mapping([]));
        $caster = at(at($casting, 'profile'), 'casting_ability');
        $old_mod = op('FloorDiv', op('Sub', pk_int($number(('ability.' . fmt($caster, null) . '.score'), 10)), 10), 2);
        $new_mod = op('Add', $old_mod, pk_int(((truth($_v = op('Eq', $ability, $caster))) ? op('Eq', op('Mod', pk_int($number(('ability.' . fmt($caster, null) . '.score'), 10)), 2), 1) : $_v)));
        if (truth(((truth($_v = ((truth($_v = $slots_by_level)) ? $_v : method($current, 'get', 'known')))) ? ((truth($_v = at($casting, 'advanced'))) ? $_v : op('NotEq', $new_mod, $old_mod)) : $_v))) {
            $delay = at(at($casting, 'profile'), 'caster_delay');
            $caster_level = pk_max(1, op('Sub', at($casting, 'level'), $delay));
            $earlier_level = op('Sub', at($casting, 'level'), at($casting, 'advanced'));
            $old_caster_level = (truth(((truth($_v = method($previous, 'get', 'slots'))) ? $_v : method($previous, 'get', 'known'))) ? pk_max(1, op('Sub', $earlier_level, $delay)) : 0);
            $add('caster_level', op('Sub', $caster_level, $old_caster_level), $old_caster_level);
            $add('concentration', op('Sub', op('Add', op('Sub', $caster_level, $old_caster_level), $new_mod), $old_mod), op('Add', $old_caster_level, $old_mod));
            foreach (seq(method($slots_by_level, 'items')) as [$level, $slots]) {
                $old_slots = method(method($previous, 'get', 'slots', mapping([])), 'get', $level, 0);
                $key = ('spell.' . fmt($level, null) . '.daily');
                if (truth(((truth($_v = op('NotEq', $slots, $old_slots))) ? $_v : !truth(at($values, $key))))) {
                    $add($key, op('Sub', $slots, $old_slots), $old_slots);
                }
            }
            foreach (seq(new Bag(['0', ...seq($slots_by_level)], 'set')) as $level) {
                $add(('spell.' . fmt($level, null) . '.dc'), op('Sub', $new_mod, $old_mod), op('Add', op('Add', 10, pk_int($level)), $old_mod));
                if (truth(op('Eq', $level, '0'))) {
                    continue;
                }
                $old_bonus = pk_max(0, op('Add', op('FloorDiv', op('Sub', $old_mod, pk_int($level)), 4), 1));
                $new_bonus = pk_max(0, op('Add', op('FloorDiv', op('Sub', $new_mod, pk_int($level)), 4), 1));
                $domain = pk_int(op('Eq', at($casting, 'class_id'), 'cleric'));
                if (truth(op('In', $level, method($previous, 'get', 'slots', mapping([]))))) {
                    $add(('spell.' . fmt($level, null) . '.bonus'), op('Sub', $new_bonus, $old_bonus), op('Add', $old_bonus, $domain));
                } else {
                    $add(('spell.' . fmt($level, null) . '.bonus'), op('Add', $new_bonus, $domain));
                }
            }
        }
    }
    $entry = mapping([['level', $target], ['class', at($profile, 'name')], ['class_id', at($advancement, 'class_id')], ['class_level', at($advancement, 'class_level')], ['hit_die', $roll], ['hp', $hp], ['favored', $favored], ['ability', $ability], ['features', at($advancement, 'features')], ['choices', new Bag([...seq($selections), ...seq($automatic)], 'list')]]);
    if (truth(!truth($errors))) {
        $character->play_data = mapping([((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), ['calculation_version', 1], equipment_effects__persist_effects($character, $values), $changes, ['advancement_history', new Bag([...seq($history), $entry], 'list')], ['class_levels', pk_list(method(at($advancement, 'classes'), 'items'))], ['favored_classes', $favored_classes]]);
        $character->level = $target;
        if (truth(at($advancement, 'class_summary'))) {
            $character->class_name = at($advancement, 'class_summary');
        }
    }
    return $errors;
}
