<?php

function character_rules__defaults($owner_id) {
    return mapping([['psionics', mapping([])], ['name', ''], ['owner_id', $owner_id], ['campaign_id', null], ['method', 'point_buy'], ['point_budget', 15], ['abilities', (function() { $_out = new Bag([], 'map'); foreach (seq(setting('pf1_data_ABILITIES')) as $key) { $_out[$key] = 10; } return $_out; })()], ['ability_roll', ''], ['assignments', pk_list(pk_range(6))], ['race', 'human'], ['flex_ability', 'str'], ['class_id', ''], ['favored_bonus', 'hp'], ['vigilante_specialization', 'stalker'], ['favored_class', ''], ['second_favored', ''], ['skills', mapping([])], ['expert_skills', new Bag([], 'list')], ['skill_specialties', ''], ['feats', new Bag([], 'list')], ['bonus_feat', mapping([])], ['adaptability', 'perception'], ['wealth_method', 'average'], ['wealth_roll', ''], ['manual_gold', 0], ['equipment', mapping([])], ['equipment_prices', mapping([])], ['armor', ''], ['shield', ''], ['weapon', ''], ['extra_spending', 0], ['inventory_notes', ''], ['alignment', 'N'], ['age', ''], ['gender', ''], ['appearance', ''], ['personality', ''], ['languages', ''], ['deity', ''], ['notes', ''], ['spells', new Bag([], 'list')], ['cantrips', new Bag([], 'list')], ['spell_notes', '']]);
}

function character_rules__bounded_int($value, $low, $high, $name) {
    if (truth(((truth($_v = pk_isinstance($value, 'bool'))) ? $_v : ((truth($_v = !truth(pk_isinstance($value, 'int')))) ? $_v : !truth(op('LtE', $low, $value) && op('LtE', $value, $high)))))) {
        throw pk_HTTPException(422, (fmt($name, null) . ' must be a whole number between ' . fmt($low, null) . ' and ' . fmt($high, null) . '.'));
    }
    return $value;
}

function character_rules__clean($payload, $owner_id, $catalog = null) {
    $catalog = ((truth($_v = $catalog)) ? $_v : rule_catalog__default_catalog());
    [$SKILLS, $EQUIPMENT] = new Bag([at($catalog, 'skills'), rule_catalog__equipment($catalog)], 'list');
    if (truth(!truth(pk_isinstance($payload, 'dict')))) {
        throw pk_HTTPException(422, 'Enter a character draft object.');
    }
    $data = character_rules__defaults($owner_id);
    if (truth(op('Sub', pk_set($payload), pk_set($data)))) {
        throw pk_HTTPException(422, 'The draft contains unsupported fields. Reload the wizard.');
    }
    method($data, 'update', pk_deepcopy($payload));
    foreach (seq(method(mapping([['name', 150], ['skill_specialties', 1000], ['inventory_notes', 3000], ['age', 30], ['gender', 80], ['appearance', 2000], ['personality', 2000], ['languages', 500], ['deity', 100], ['notes', 10000], ['spell_notes', 3000]]), 'items')) as [$key, $maximum]) {
        if (truth(((truth($_v = !truth(pk_isinstance(at($data, $key), 'str')))) ? $_v : op('Gt', pk_len(at($data, $key)), $maximum)))) {
            throw pk_HTTPException(422, (fmt(method(method($key, 'replace', '_', ' '), 'capitalize'), null) . ' is too long or invalid.'));
        }
        $data[$key] = method(at($data, $key), 'strip');
    }
    foreach (seq(method(mapping([['method', new Bag(['point_buy', 'standard', 'classic', 'heroic', 'manual'], 'set')], ['race', setting('pf1_data_RACES')], ['class_id', new Bag(['', ...seq(setting('pf1_data_CLASSES'))], 'set')], ['favored_class', new Bag(['', ...seq(setting('pf1_data_CLASSES'))], 'set')], ['second_favored', new Bag(['', ...seq(setting('pf1_data_CLASSES'))], 'set')], ['flex_ability', setting('pf1_data_ABILITIES')], ['favored_bonus', new Bag(['hp', 'skill', 'none'], 'set')], ['wealth_method', new Bag(['average', 'rolled', 'manual'], 'set')], ['vigilante_specialization', new Bag(['stalker', 'avenger'], 'set')], ['alignment', setting('pf1_data_ALIGNMENTS')]]), 'items')) as [$key, $choices]) {
        if (truth(((truth($_v = !truth(pk_isinstance(at($data, $key), 'str')))) ? $_v : op('NotIn', at($data, $key), $choices)))) {
            throw pk_HTTPException(422, ('Choose a valid ' . fmt(method($key, 'replace', '_', ' '), null) . '.'));
        }
    }
    $data['psionics'] = psionics__choices($data['class_id'], $data['psionics']);
    $data['owner_id'] = character_rules__bounded_int(at($data, 'owner_id'), 1, PHP_INT_MAX, 'Owner');
    if (truth((at($data, 'campaign_id') !== null))) {
        $data['campaign_id'] = character_rules__bounded_int(at($data, 'campaign_id'), 1, PHP_INT_MAX, 'Campaign');
    }
    if (truth(((truth($_v = (pk_type(at($data, 'point_budget')) !== 'int'))) ? $_v : op('NotIn', at($data, 'point_budget'), new Bag([10, 15, 20, 25], 'set'))))) {
        throw pk_HTTPException(422, 'Choose a 10, 15, 20, or 25 point budget.');
    }
    foreach (seq(new Bag(['manual_gold', 'extra_spending'], 'list')) as $key) {
        $data[$key] = character_rules__bounded_int(at($data, $key), 0, 100000000, method($key, 'replace', '_', ' '));
    }
    if (truth(((truth($_v = !truth(pk_isinstance(at($data, 'abilities'), 'dict')))) ? $_v : op('NotEq', pk_set(at($data, 'abilities')), pk_set(setting('pf1_data_ABILITIES')))))) {
        throw pk_HTTPException(422, 'Enter all six ability scores.');
    }
    $data['abilities'] = (function() use (&$data) { $_out = new Bag([], 'map'); foreach (seq(setting('pf1_data_ABILITIES')) as $key) { $_out[$key] = character_rules__bounded_int(at(at($data, 'abilities'), $key), 1, 30, at(setting('pf1_data_ABILITIES'), $key)); } return $_out; })();
    foreach (seq(new Bag(['ability_roll', 'wealth_roll'], 'list')) as $key) {
        if (truth(((truth($_v = !truth(pk_isinstance(at($data, $key), 'str')))) ? $_v : op('Gt', pk_len(at($data, $key)), 32)))) {
            throw pk_HTTPException(422, 'Choose a valid saved roll.');
        }
    }
    if (truth(((truth($_v = !truth(pk_isinstance(at($data, 'assignments'), 'list')))) ? $_v : ((truth($_v = op('NotEq', pk_len(at($data, 'assignments')), 6))) ? $_v : pk_any((function() use (&$data) { $_out = new Bag([], 'list'); foreach (seq(at($data, 'assignments')) as $value) { $_out[] = ((truth($_v = (pk_type($value) !== 'int'))) ? $_v : !truth(op('LtE', 0, $value) && op('LtE', $value, 5))); } return $_out; })()))))) {
        throw pk_HTTPException(422, 'Assign six rolled scores.');
    }
    if (truth(((truth($_v = !truth(pk_isinstance(at($data, 'skills'), 'dict')))) ? $_v : op('Sub', pk_set(at($data, 'skills')), pk_set($SKILLS))))) {
        throw pk_HTTPException(422, 'Choose skills from the skill list.');
    }
    $data['skills'] = (function() use (&$data) { $_out = new Bag([], 'map'); foreach (seq(method(at($data, 'skills'), 'items')) as [$key, $value]) { $_out[$key] = character_rules__bounded_int($value, 0, 1, 'First-level skill ranks'); } return $_out; })();
    $expert_skills = at($data, 'expert_skills');
    if (truth(((truth($_v = !truth(pk_isinstance($expert_skills, 'list')))) ? $_v : ((truth($_v = op('Gt', pk_len($expert_skills), 10))) ? $_v : ((truth($_v = pk_any((function() use (&$SKILLS, &$expert_skills) { $_out = new Bag([], 'list'); foreach (seq($expert_skills) as $key) { $_out[] = ((truth($_v = !truth(pk_isinstance($key, 'str')))) ? $_v : op('NotIn', $key, $SKILLS)); } return $_out; })()))) ? $_v : op('NotEq', pk_len(pk_set($expert_skills)), pk_len($expert_skills))))))) {
        throw pk_HTTPException(422, 'Select up to ten different Expert class skills.');
    }
    if (truth(op('NotEq', at($data, 'class_id'), 'expert'))) {
        $data['expert_skills'] = new Bag([], 'list');
    }
    if (truth(((truth($_v = !truth(pk_isinstance(at($data, 'adaptability'), 'str')))) ? $_v : op('NotIn', at($data, 'adaptability'), $SKILLS)))) {
        throw pk_HTTPException(422, 'Choose a skill for half-elf adaptability.');
    }
    if (truth(((truth($_v = !truth(pk_isinstance(at($data, 'feats'), 'list')))) ? $_v : op('Gt', pk_len(at($data, 'feats')), 2)))) {
        throw pk_HTTPException(422, 'Too many general feats for first level.');
    }
    if (truth(!truth(pk_isinstance(at($data, 'bonus_feat'), 'dict')))) {
        throw pk_HTTPException(422, 'Choose a class bonus feat.');
    }
    foreach (seq(op('Add', at($data, 'feats'), (truth(at($data, 'bonus_feat')) ? new Bag([at($data, 'bonus_feat')], 'list') : new Bag([], 'list')))) as $entry) {
        if (truth(((truth($_v = !truth(pk_isinstance($entry, 'dict')))) ? $_v : op('Sub', pk_set($entry), new Bag(['name', 'choice'], 'set'))))) {
            throw pk_HTTPException(422, 'Enter a feat name and optional choice.');
        }
        if (truth(pk_any((function() use (&$entry) { $_out = new Bag([], 'list'); foreach (seq(new Bag(['name', 'choice'], 'list')) as $key) { $_out[] = ((truth($_v = !truth(pk_isinstance(method($entry, 'get', $key, ''), 'str')))) ? $_v : op('Gt', pk_len(method($entry, 'get', $key, '')), 100)); } return $_out; })()))) {
            throw pk_HTTPException(422, 'Feat names and choices must be 100 characters or fewer.');
        }
    }
    if (truth(((truth($_v = !truth(pk_isinstance(at($data, 'equipment'), 'dict')))) ? $_v : op('Sub', pk_set(at($data, 'equipment')), pk_set($EQUIPMENT))))) {
        throw pk_HTTPException(422, 'Choose equipment from the catalog; record other gear in notes.');
    }
    $data['equipment'] = (function() use (&$data) { $_out = new Bag([], 'map'); foreach (seq(method(at($data, 'equipment'), 'items')) as [$key, $value]) { $_out[$key] = character_rules__bounded_int($value, 0, 100, 'Equipment quantity'); } return $_out; })();
    if (truth(((truth($_v = !truth(pk_isinstance(at($data, 'equipment_prices'), 'dict')))) ? $_v : op('Sub', pk_set(at($data, 'equipment_prices')), pk_set($EQUIPMENT))))) {
        throw pk_HTTPException(422, 'Choose agreed prices for catalog equipment only.');
    }
    $data['equipment_prices'] = (function() use (&$data) { $_out = new Bag([], 'map'); foreach (seq(method(at($data, 'equipment_prices'), 'items')) as [$key, $value]) { $_out[$key] = character_rules__bounded_int($value, 0, 100000000, 'Agreed equipment price'); } return $_out; })();
    if (truth(op('Gt', method(at($data, 'equipment'), 'get', 'outfit', 0), 1))) {
        throw pk_HTTPException(422, 'Only one starting outfit is free.');
    }
    foreach (seq(new Bag([new Bag(['armor', 'armor'], 'list'), new Bag(['shield', 'shield'], 'list'), new Bag(['weapon', 'weapon'], 'list')], 'list')) as [$key, $kind]) {
        if (truth(((truth($_v = !truth(pk_isinstance(at($data, $key), 'str')))) ? $_v : ((truth($_v = at($data, $key))) ? ((truth($_v = op('NotIn', at($data, $key), $EQUIPMENT))) ? $_v : op('NotEq', at(at($EQUIPMENT, at($data, $key)), 'kind'), $kind)) : $_v)))) {
            throw pk_HTTPException(422, ('Choose a valid ' . fmt($key, null) . '.'));
        }
    }
    foreach (seq(new Bag(['spells', 'cantrips'], 'list')) as $key) {
        if (truth(((truth($_v = !truth(pk_isinstance(at($data, $key), 'list')))) ? $_v : ((truth($_v = op('Gt', pk_len(at($data, $key)), 80))) ? $_v : pk_any((function() use (&$data, &$key) { $_out = new Bag([], 'list'); foreach (seq(at($data, $key)) as $value) { $_out[] = ((truth($_v = !truth(pk_isinstance($value, 'str')))) ? $_v : !truth(op('LtE', 1, pk_len(method($value, 'strip'))) && op('LtE', pk_len(method($value, 'strip')), 100))); } return $_out; })()))))) {
            throw pk_HTTPException(422, 'Enter spell names of 1–100 characters, one per line.');
        }
        $data[$key] = (function() use (&$data, &$key) { $_out = new Bag([], 'list'); foreach (seq(at($data, $key)) as $value) { $_out[] = method($value, 'strip'); } return $_out; })();
    }
    return $data;
}

function character_rules__calculate($data, $rolls, $catalog = null) {
    $catalog = ((truth($_v = $catalog)) ? $_v : rule_catalog__default_catalog());
    [$FEATS, $SKILLS, $EQUIPMENT] = new Bag([at($catalog, 'feats'), at($catalog, 'skills'), rule_catalog__equipment($catalog)], 'list');
    $MONK_BONUS = (function() use (&$FEATS) { $_out = new Bag([], 'list'); foreach (seq(method($FEATS, 'items')) as [$name, $meta]) { if (!truth(method($meta, 'get', 'monk'))) continue; $_out[] = $name; } return $_out; })();
    [$errors, $warnings] = new Bag([new Bag([], 'list'), new Bag([], 'list')], 'list');
    $error = function($step, $message) use (&$errors) {
        method($errors, 'append', mapping([['step', $step], ['message', $message]]));
    };
    [$race, $cls] = new Bag([at(setting('pf1_data_RACES'), at($data, 'race')), class_catalog__creation_class($catalog, at($data, 'class_id'))], 'list');
    $base = pk_dict(at($data, 'abilities'));
    $method = at($data, 'method');
    if (truth(op('In', $method, new Bag(['standard', 'classic', 'heroic'], 'set')))) {
        $roll = method($rolls, 'get', at($data, 'ability_roll'));
        if (truth(((truth($_v = !truth($roll))) ? $_v : ((truth($_v = op('NotEq', at($roll, 'purpose'), 'ability'))) ? $_v : op('NotEq', method(at($roll, 'result'), 'get', 'method'), $method))))) {
            $error(2, 'Roll a set of six ability scores using the selected method.');
        } else {
            if (truth(op('NotEq', pk_len(pk_set(at($data, 'assignments'))), 6))) {
                $error(2, 'Use each rolled score exactly once.');
            } else {
                $base = (function() use (&$data, &$roll) { $_out = new Bag([], 'map'); foreach (seq(pk_enumerate(setting('pf1_data_ABILITIES'))) as [$index, $key]) { $_out[$key] = at(at(at(at($roll, 'result'), 'groups'), at(at($data, 'assignments'), $index)), 'total'); } return $_out; })();
            }
        }
    }
    $point_spent = pk_sum((function() use (&$base) { $_out = new Bag([], 'list'); foreach (seq(method($base, 'values')) as $value) { $_out[] = method(setting('pf1_data_POINT_COST'), 'get', $value, 0); } return $_out; })());
    if (truth(op('Eq', $method, 'point_buy'))) {
        if (truth(pk_any((function() use (&$base) { $_out = new Bag([], 'list'); foreach (seq(method($base, 'values')) as $value) { $_out[] = op('NotIn', $value, setting('pf1_data_POINT_COST')); } return $_out; })()))) {
            $error(2, 'Point-buy scores must be between 7 and 18 before racial adjustments.');
        }
        if (truth(op('Gt', $point_spent, at($data, 'point_budget')))) {
            $error(2, 'The ability scores exceed the selected point budget.');
        } else {
            if (truth(op('Lt', $point_spent, at($data, 'point_budget')))) {
                method($warnings, 'append', (fmt(op('Sub', at($data, 'point_budget'), $point_spent), null) . ' ability points remain unspent.'));
            }
        }
    }
    if (truth(op('Eq', $method, 'manual'))) {
        method($warnings, 'append', 'Manual ability scores require your GM\'s approval.');
    }
    $racial = (function() use (&$data, &$race) { $_out = new Bag([], 'map'); foreach (seq(setting('pf1_data_ABILITIES')) as $key) { $_out[$key] = op('Add', method(at($race, 'mods'), 'get', $key, 0), (truth(((truth($_v = method($race, 'get', 'flex'))) ? op('Eq', at($data, 'flex_ability'), $key) : $_v)) ? 2 : 0)); } return $_out; })();
    $scores = (function() use (&$base, &$racial) { $_out = new Bag([], 'map'); foreach (seq(setting('pf1_data_ABILITIES')) as $key) { $_out[$key] = op('Add', at($base, $key), at($racial, $key)); } return $_out; })();
    if (truth(op('Lt', pk_min(method($scores, 'values')), 1))) {
        $error(3, 'A racial adjustment reduces an ability below 1.');
    }
    $modifiers = (function() use (&$scores) { $_out = new Bag([], 'map'); foreach (seq(method($scores, 'items')) as [$key, $value]) { $_out[$key] = op('FloorDiv', op('Sub', $value, 10), 2); } return $_out; })();
    if (truth(!truth(at($data, 'name')))) {
        $error(10, 'Give your character a name.');
    }
    if (truth(!truth($cls))) {
        $error(4, 'Choose a class.');
    } else {
        if (truth(((truth($_v = op('Eq', at($data, 'class_id'), 'antipaladin'))) ? op('NotEq', at($data, 'alignment'), 'CE') : $_v))) {
            $error(10, 'A standard antipaladin must be chaotic evil.');
        }
        if (truth(((truth($_v = op('Eq', at($data, 'class_id'), 'paladin'))) ? op('NotEq', at($data, 'alignment'), 'LG') : $_v))) {
            $error(10, 'A standard paladin must be lawful good.');
        }
        if (truth(((truth($_v = op('In', at($data, 'class_id'), new Bag(['monk', 'monk-unchained'], 'set')))) ? !truth(method(at($data, 'alignment'), 'startswith', 'L')) : $_v))) {
            $error(10, 'A standard monk must have a lawful alignment.');
        }
        if (truth(((truth($_v = op('In', at($data, 'class_id'), new Bag(['barbarian', 'barbarian-unchained'], 'set')))) ? method(at($data, 'alignment'), 'startswith', 'L') : $_v))) {
            $error(10, 'A standard barbarian cannot have a lawful alignment.');
        }
        if (truth(((truth($_v = op('In', at($data, 'class_id'), new Bag(['druid', 'shifter'], 'set')))) ? op('NotIn', 'N', at($data, 'alignment')) : $_v))) {
            $error(10, 'A standard druid or shifter must have a neutral alignment component.');
        }
    }
    $general_slots = op('Add', 1, op('Eq', at($data, 'race'), 'human'));
    $feat_entries = (function() use (&$data) { $_out = new Bag([], 'list'); foreach (seq(at($data, 'feats')) as $entry) { if (!truth(method(method($entry, 'get', 'name', ''), 'strip'))) continue; $_out[] = $entry; } return $_out; })();
    if (truth(op('NotEq', pk_len($feat_entries), $general_slots))) {
        $error(6, ('Choose ' . fmt($general_slots, null) . ' general feat' . fmt((truth(op('NotEq', $general_slots, 1)) ? 's' : ''), null) . '.'));
    }
    $bonus = (truth($cls) ? at($cls, 'bonus_feat') : '');
    if (truth(((truth($_v = $bonus)) ? !truth(method(method(at($data, 'bonus_feat'), 'get', 'name', ''), 'strip')) : $_v))) {
        $error(6, 'Choose the class bonus feat.');
    }
    if (truth(((truth($_v = $bonus)) ? method(at($data, 'bonus_feat'), 'get', 'name') : $_v))) {
        $feat_entries = op('Add', $feat_entries, new Bag([at($data, 'bonus_feat')], 'list'));
    }
    $automatic = (truth($cls) ? at($cls, 'automatic_feats') : new Bag([], 'list'));
    if (truth(op('Eq', at($data, 'race'), 'half-elf'))) {
        $feat_entries = op('Add', $feat_entries, new Bag([mapping([['name', 'Skill Focus'], ['choice', at($data, 'adaptability')]])], 'list'));
    }
    $feat_names = op('Add', (function() use (&$feat_entries) { $_out = new Bag([], 'list'); foreach (seq($feat_entries) as $entry) { $_out[] = method(at($entry, 'name'), 'strip'); } return $_out; })(), $automatic);
    $seen = pk_set();
    $bab = (truth($cls) ? at($cls, 'bab') : 0);
    if (truth(((truth($_v = op('Eq', at($data, 'class_id'), 'vigilante'))) ? op('Eq', method($data, 'get', 'vigilante_specialization', 'stalker'), 'avenger') : $_v))) {
        $bab = 1;
    }
    foreach (seq($feat_entries) as $entry) {
        [$name, $choice] = new Bag([method(at($entry, 'name'), 'strip'), method(method($entry, 'get', 'choice', ''), 'strip')], 'list');
        $metadata = method($FEATS, 'get', $name);
        $identity = new Bag([$name, (truth(method(((truth($_v = $metadata)) ? $_v : mapping([])), 'get', 'repeatable')) ? $choice : '')], 'list');
        if (truth(((truth($_v = op('In', $identity, $seen))) ? $_v : op('In', $name, $automatic)))) {
            $error(6, (fmt($name, null) . ' is already included; choose another feat.'));
        }
        method($seen, 'add', $identity);
        $monk_bonus = ((truth($_v = op('Eq', $bonus, 'monk'))) ? op('Eq', $entry, at($data, 'bonus_feat')) : $_v);
        if (truth(!truth($metadata))) {
            method($warnings, 'append', ('Confirm ' . fmt($name, null) . ' and its prerequisites with your GM; custom feat effects are recorded but not calculated.'));
            continue;
        }
        if (truth(!truth(method($metadata, 'get', 'enabled', true)))) {
            $error(6, (fmt($name, null) . ' is archived; choose another feat.'));
        }
        if (truth(!truth($monk_bonus))) {
            foreach (seq(setting('pf1_data_ABILITIES')) as $ability) {
                if (truth(((truth($_v = ($modifiers !== null))) ? op('Lt', at($scores, $ability), method($metadata, 'get', $ability, 0)) : $_v))) {
                    $error(6, (fmt($name, null) . ' needs ' . fmt(at(setting('pf1_data_ABILITIES'), $ability), null) . ' ' . fmt(at($metadata, $ability), null) . '.'));
                }
            }
            if (truth(op('Lt', $bab, method($metadata, 'get', 'bab', 0)))) {
                $error(6, (fmt($name, null) . ' needs base attack bonus +' . fmt(at($metadata, 'bab'), null) . '.'));
            }
            if (truth(((truth($_v = method($metadata, 'get', 'requires'))) ? op('NotIn', at($metadata, 'requires'), $feat_names) : $_v))) {
                $error(6, (fmt($name, null) . ' requires ' . fmt(at($metadata, 'requires'), null) . '.'));
            }
        }
        if (truth(((truth($_v = op('Eq', method($metadata, 'get', 'choice'), 'skill'))) ? op('NotIn', $choice, $SKILLS) : $_v))) {
            $error(6, ('Choose a skill for ' . fmt($name, null) . '.'));
        }
        if (truth(((truth($_v = op('Eq', method($metadata, 'get', 'choice'), 'weapon'))) ? ((truth($_v = op('NotIn', $choice, $EQUIPMENT))) ? $_v : op('NotEq', at(at($EQUIPMENT, $choice), 'kind'), 'weapon')) : $_v))) {
            $error(6, 'Choose a weapon for Weapon Focus.');
        }
    }
    if (truth(((truth($_v = op('Eq', $bonus, 'combat'))) ? ((truth($_v = op('In', method(at($data, 'bonus_feat'), 'get', 'name'), $FEATS))) ? !truth(method(at($FEATS, at(at($data, 'bonus_feat'), 'name')), 'get', 'combat')) : $_v) : $_v))) {
        $error(6, 'A fighter\'s class bonus feat must be a combat feat.');
    }
    if (truth(((truth($_v = op('Eq', $bonus, 'monk'))) ? op('NotIn', method(at($data, 'bonus_feat'), 'get', 'name'), $MONK_BONUS) : $_v))) {
        $error(6, 'Choose one of the first-level monk bonus feats.');
    }
    if (truth(op('In', $bonus, new Bag(['teamwork', 'technique'], 'set')))) {
        method($warnings, 'append', ('Confirm the class ' . fmt($bonus, null) . ' feat and its prerequisites with your GM.'));
    }
    $effects = fn($target, $choice = null) => rule_catalog__effect_total(op('Add', $feat_entries, (function() use (&$automatic) { $_out = new Bag([], 'list'); foreach (seq($automatic) as $name) { $_out[] = mapping([['name', $name]]); } return $_out; })()), $catalog, $target, $choice);
    $favored = ((truth($_v = method($data, 'get', 'favored_class'))) ? $_v : at($data, 'class_id'));
    $second = method($data, 'get', 'second_favored');
    if (truth(((truth($_v = $second)) ? ((truth($_v = op('NotEq', at($data, 'race'), 'half-elf'))) ? $_v : op('Eq', $second, $favored)) : $_v))) {
        $error(4, 'Choose a different second favored class for a half-elf.');
    }
    $favored_bonus = class_catalog__first_level_favored_bonus($data);
    $hp = op('Add', op('Add', pk_max(1, op('Add', (truth($cls) ? at($cls, 'hd') : 0), at($modifiers, 'con'))), op('Eq', $favored_bonus, 'hp')), $effects('hp'));
    $skill_budget = op('Add', op('Add', pk_max(1, op('Add', (truth($cls) ? at($cls, 'ranks') : 0), at($modifiers, 'int'))), op('Eq', at($data, 'race'), 'human')), op('Eq', $favored_bonus, 'skill'));
    foreach (seq(method(at($data, 'skills'), 'items')) as [$key, $ranks]) {
        if (truth(((truth($_v = $ranks)) ? !truth(method(at($SKILLS, $key), 'get', 'enabled', true)) : $_v))) {
            $error(5, (fmt(at(at($SKILLS, $key), 'name'), null) . ' is archived; remove its rank.'));
        }
    }
    foreach (seq($feat_entries) as $entry) {
        $choice = method($entry, 'get', 'choice', '');
        $kind = method(method($FEATS, 'get', method($entry, 'get', 'name'), mapping([])), 'get', 'choice');
        if (truth(((truth($_v = op('Eq', $kind, 'skill'))) ? ((truth($_v = op('In', $choice, $SKILLS))) ? !truth(method(at($SKILLS, $choice), 'get', 'enabled', true)) : $_v) : $_v))) {
            $error(6, 'Choose an available skill for the feat.');
        }
        if (truth(((truth($_v = op('Eq', $kind, 'weapon'))) ? ((truth($_v = op('In', $choice, $EQUIPMENT))) ? !truth(method(at($EQUIPMENT, $choice), 'get', 'enabled', true)) : $_v) : $_v))) {
            $error(6, 'Choose an available weapon for the feat.');
        }
    }
    $ranks_used = pk_sum(method(at($data, 'skills'), 'values'));
    if (truth(op('NotEq', $ranks_used, $skill_budget))) {
        $error(5, ('Allocate exactly ' . fmt($skill_budget, null) . ' skill ranks; ' . fmt($ranks_used, null) . ' are assigned.'));
    }
    if (truth(((truth($_v = op('Eq', at($data, 'class_id'), 'expert'))) ? op('NotEq', pk_len(method($data, 'get', 'expert_skills', new Bag([], 'list'))), 10) : $_v))) {
        $error(4, 'Choose ten Expert class skills.');
    }
    $class_skills = pk_set(rule_catalog__class_skills($catalog, at($data, 'class_id'), method($data, 'get', 'expert_skills', new Bag([], 'list'))));
    $gold = (truth($cls) ? op('Mult', at($cls, 'wealth_dice'), 3500) : 0);
    if (truth(((truth($_v = $cls)) ? ((truth($_v = !truth(at($cls, 'wealth_dice')))) ? op('NotEq', at($data, 'wealth_method'), 'manual') : $_v) : $_v))) {
        $error(8, 'Enter GM-approved starting wealth for this NPC class.');
    }
    if (truth(op('Eq', at($data, 'wealth_method'), 'rolled'))) {
        $wealth = method($rolls, 'get', at($data, 'wealth_roll'));
        if (truth(((truth($_v = !truth($wealth))) ? $_v : ((truth($_v = op('NotEq', at($wealth, 'purpose'), 'wealth'))) ? $_v : ((truth($_v = op('NotEq', method(at($wealth, 'result'), 'get', 'class_id'), at($data, 'class_id')))) ? $_v : op('NotEq', pk_len(method(at($wealth, 'result'), 'get', 'dice', new Bag([], 'list'))), (truth($cls) ? at($cls, 'wealth_dice') : 0))))))) {
            $error(8, 'Roll starting wealth for the selected class.');
        } else {
            $gold = at(at($wealth, 'result'), 'gold_cp');
        }
    } else {
        if (truth(op('Eq', at($data, 'wealth_method'), 'manual'))) {
            $gold = at($data, 'manual_gold');
            method($warnings, 'append', 'Manual starting wealth requires your GM\'s approval.');
        }
    }
    $equipment = (function() use (&$EQUIPMENT, &$data) { $_out = new Bag([], 'list'); foreach (seq(method(at($data, 'equipment'), 'items')) as [$key, $quantity]) { if (!truth($quantity)) continue; $_out[] = mapping([['id', $key], ['quantity', $quantity], at($EQUIPMENT, $key), ['cost', (truth((at(at($EQUIPMENT, $key), 'cost') !== null)) ? at(at($EQUIPMENT, $key), 'cost') : method(method($data, 'get', 'equipment_prices', mapping([])), 'get', $key))]]); } return $_out; })();
    foreach (seq($equipment) as $item) {
        if (truth(!truth(method($item, 'get', 'enabled', true)))) {
            $error(8, (fmt(at($item, 'name'), null) . ' is archived; remove it from starting equipment.'));
        }
    }
    $spent = op('Add', pk_sum((function() use (&$equipment) { $_out = new Bag([], 'list'); foreach (seq($equipment) as $item) { $_out[] = op('Mult', ((truth($_v = at($item, 'cost'))) ? $_v : 0), at($item, 'quantity')); } return $_out; })()), at($data, 'extra_spending'));
    foreach (seq($equipment) as $item) {
        if (truth((method($item, 'get', 'cost') === null))) {
            method($warnings, 'append', (fmt(at($item, 'name'), null) . ' has a special or variable price (' . fmt(method($item, 'get', 'cost_text', 'see reference'), null) . '); enter its actual cost under Other equipment cost.'));
        }
        if (truth((method($item, 'get', 'weight') === null))) {
            method($warnings, 'append', (fmt(at($item, 'name'), null) . ' has an unspecified weight; its weight is excluded from the inventory total. Record the actual weight on the sheet.'));
        }
    }
    if (truth(op('Gt', $spent, $gold))) {
        $error(8, 'Equipment costs exceed starting wealth.');
    }
    foreach (seq(new Bag(['armor', 'shield', 'weapon'], 'list')) as $slot) {
        if (truth(((truth($_v = at($data, $slot))) ? !truth(method(at($data, 'equipment'), 'get', at($data, $slot))) : $_v))) {
            $error(8, ('Add the equipped ' . fmt($slot, null) . ' to inventory first.'));
        }
    }
    [$armor, $shield, $weapon] = (function() use (&$EQUIPMENT, &$data) { $_out = new Bag([], 'list'); foreach (seq(new Bag(['armor', 'shield', 'weapon'], 'list')) as $key) { $_out[] = method($EQUIPMENT, 'get', at($data, $key), mapping([])); } return $_out; })();
    $dex_ac = pk_min(at($modifiers, 'dex'), method($armor, 'get', 'max_dex', 100), method($shield, 'get', 'max_dex', 100));
    $acp = op('Add', method($armor, 'get', 'acp', 0), method($shield, 'get', 'acp', 0));
    $small = op('Eq', at($race, 'size'), 'Small');
    $dodge = $effects('dodge');
    $monk_ac = (truth(((truth($_v = op('In', at($data, 'class_id'), new Bag(['monk', 'monk-unchained'], 'set')))) ? ((truth($_v = !truth($armor))) ? !truth($shield) : $_v) : $_v)) ? at($modifiers, 'wis') : 0);
    $ac = op('Add', op('Add', op('Add', op('Add', op('Add', op('Add', 10, method($armor, 'get', 'armor', 0)), method($shield, 'get', 'shield', 0)), $dex_ac), $small), $dodge), $monk_ac);
    $skill_totals = mapping([]);
    foreach (seq(method($SKILLS, 'items')) as [$key, $metadata]) {
        $ranks = method(at($data, 'skills'), 'get', $key, 0);
        $bonus_value = method($metadata, 'get', 'bonus', 0);
        $bonus_value = op('Add', $bonus_value, trait_rules__racial_skill_bonus(at($data, 'race'), $key));
        if (truth(((truth($_v = op('Eq', $key, 'stealth'))) ? $small : $_v))) {
            $bonus_value = op('Add', $bonus_value, 4);
        }
        if (truth(((truth($_v = op('Eq', $key, 'fly'))) ? $small : $_v))) {
            $bonus_value = op('Add', $bonus_value, 2);
        }
        $bonus_value = op('Add', $bonus_value, op('Add', $effects(op('Add', 'skill:', $key)), $effects('selected_skill', $key)));
        $skill_totals[$key] = op('Add', op('Add', op('Add', op('Add', $ranks, at($modifiers, at($metadata, 'ability'))), (truth(((truth($_v = $ranks)) ? op('In', $key, $class_skills) : $_v)) ? 3 : 0)), $bonus_value), (truth(at($metadata, 'armor')) ? $acp : 0));
    }
    $saves = (function() use (&$cls, &$data, &$effects, &$modifiers) { $_out = new Bag([], 'map'); foreach (seq(pk_enumerate(new Bag([new Bag(['fortitude', 'con', 'Great Fortitude'], 'list'), new Bag(['reflex', 'dex', 'Lightning Reflexes'], 'list'), new Bag(['will', 'wis', 'Iron Will'], 'list')], 'list'))) as [$index, [$key, $ability, $feat]]) { $_out[$key] = op('Add', op('Add', op('Add', (truth($cls) ? at(at($cls, 'saves'), $index) : 0), at($modifiers, $ability)), op('Eq', at($data, 'race'), 'halfling')), $effects($key)); } return $_out; })();
    $initiative = op('Add', at($modifiers, 'dex'), $effects('initiative'));
    $attack_mod = (truth(((truth($_v = method($weapon, 'get', 'ranged'))) ? $_v : ((truth($_v = method($weapon, 'get', 'finesse'))) ? pk_any((function() use (&$FEATS, &$feat_names) { $_out = new Bag([], 'list'); foreach (seq($feat_names) as $name) { $_out[] = method(method($FEATS, 'get', $name, mapping([])), 'get', 'finesse'); } return $_out; })()) : $_v))) ? at($modifiers, 'dex') : at($modifiers, 'str'));
    $weapon_focus = $effects('selected_weapon', at($data, 'weapon'));
    $damage_mod = (truth(method($weapon, 'get', 'ranged')) ? 0 : at($modifiers, 'str'));
    if (truth(((truth($_v = method($weapon, 'get', 'ranged'))) ? method($weapon, 'get', 'add_strength') : $_v))) {
        $damage_mod = at($modifiers, 'str');
    }
    $composite_penalty = 0;
    if (truth(method($weapon, 'get', 'bow'))) {
        $rating = method($weapon, 'get', 'strength_rating');
        $damage_mod = (truth(($rating !== null)) ? pk_min(at($modifiers, 'str'), $rating) : pk_min(0, at($modifiers, 'str')));
        if (truth(((truth($_v = ($rating !== null))) ? op('Lt', at($modifiers, 'str'), $rating) : $_v))) {
            $composite_penalty = -(2);
        }
    }
    if (truth(((truth($_v = method($weapon, 'get', 'two_handed'))) ? ((truth($_v = !truth(method($weapon, 'get', 'ranged')))) ? op('Gt', $damage_mod, 0) : $_v) : $_v))) {
        $damage_mod = pk_floor(op('Mult', $damage_mod, 1.5));
    }
    if (truth(op('In', method($weapon, 'get', 'damage'), new Bag(['—', 'see text', 'See text', ''], 'set')))) {
        $damage_mod = 0;
    }
    if (truth(((truth($_v = $armor)) ? $_v : $shield))) {
        method($warnings, 'append', 'Confirm armor/shield proficiency and spell failure; nonproficiency and spell failure are not applied automatically.');
    }
    if (truth($weapon)) {
        method($warnings, 'append', 'Attack assumes weapon proficiency. Conditional combat actions and temporary effects are applied during play.');
    }
    if (truth(((truth($_v = op('In', at($data, 'class_id'), new Bag(['druid', 'shifter'], 'set')))) ? op('In', at($data, 'armor'), new Bag(['chain-shirt', 'scale-mail', 'studded-leather'], 'set')) : $_v))) {
        method($warnings, 'append', 'Review the class\'s restrictions on metal armor with your GM.');
    }
    $caster = (truth($cls) ? at($cls, 'caster') : '');
    $progression = (truth($cls) ? class_catalog__class_profile($catalog, at($data, 'class_id')) : mapping([]));
    $starting_known = (truth($progression) ? method(at(at($progression, 'levels'), 0), 'get', 'known', mapping([])) : mapping([]));
    $spell_count = method($starting_known, 'get', '1');
    if (truth(method($progression, 'get', 'starting_book'))) {
        $spell_count = op('Add', at($progression, 'starting_book'), pk_max(0, at($modifiers, 'int')));
    }
    if (truth($caster)) {
        if (truth(op('Lt', at($scores, $caster), 11))) {
            method($warnings, 'append', (fmt(at(setting('pf1_data_ABILITIES'), $caster), null) . ' is below 11; you cannot cast first-level spells using the normal class rules.'));
        }
        method($warnings, 'append', 'Confirm spell names, class lists, opposition schools, domain/mystery additions, and prepared spells with your GM.');
    }
    $speed = op('Add', at($race, 'speed'), (truth(((truth($_v = op('In', at($data, 'class_id'), new Bag(['barbarian', 'barbarian-unchained'], 'set')))) ? op('NotEq', method($armor, 'get', 'category'), 'heavy') : $_v)) ? 10 : 0));
    if (truth(((truth($_v = op('In', method($armor, 'get', 'category'), new Bag(['medium', 'heavy'], 'set')))) ? op('NotEq', at($data, 'race'), 'dwarf') : $_v))) {
        $speed = ((truth($_v = method($armor, 'get', op('Add', 'speed_', pk_str($speed))))) ? $_v : method(mapping([[20, 15], [30, 20], [40, 30]]), 'get', $speed, $speed));
    }
    $cantrip_count = method($starting_known, 'get', '0');
    $languages = op('Add', at($race, 'languages'), (truth(op('Eq', at($data, 'class_id'), 'druid')) ? ', Druidic' : ''));
    return mapping([['base', $base], ['racial', $racial], ['scores', $scores], ['modifiers', $modifiers], ['point_spent', $point_spent], ['hp', $hp], ['skill_budget', $skill_budget], ['ranks_used', $ranks_used], ['class_skills', pk_sorted($class_skills)], ['skill_totals', $skill_totals], ['general_slots', $general_slots], ['bonus_feat', $bonus], ['automatic_feats', $automatic], ['feats', $feat_entries], ['gold_cp', $gold], ['spent_cp', $spent], ['remaining_cp', op('Sub', $gold, $spent)], ['equipment', $equipment], ['weight', pk_sum((function() use (&$equipment, &$small) { $_out = new Bag([], 'list'); foreach (seq($equipment) as $item) { $_out[] = op('Mult', op('Mult', ((truth($_v = at($item, 'weight'))) ? $_v : 0), at($item, 'quantity')), (truth(((truth($_v = $small)) ? op('In', at($item, 'kind'), new Bag(['armor', 'shield', 'weapon'], 'set')) : $_v)) ? 0.5 : 1)); } return $_out; })())], ['ac', $ac], ['touch_ac', op('Add', op('Add', op('Add', op('Add', 10, $dex_ac), $small), $dodge), $monk_ac)], ['flat_ac', op('Add', op('Add', op('Add', op('Add', op('Add', 10, method($armor, 'get', 'armor', 0)), method($shield, 'get', 'shield', 0)), pk_min(0, $dex_ac)), $small), $monk_ac)], ['armor_check_penalty', $acp], ['saves', $saves], ['initiative', $initiative], ['bab', $bab], ['melee', op('Add', op('Add', $bab, at($modifiers, 'str')), $small)], ['ranged', op('Add', op('Add', $bab, at($modifiers, 'dex')), $small)], ['cmb', op('Sub', op('Add', $bab, at($modifiers, 'str')), $small)], ['cmd', op('Add', op('Add', op('Sub', op('Add', op('Add', op('Add', 10, $bab), at($modifiers, 'str')), at($modifiers, 'dex')), $small), $dodge), $monk_ac)], ['weapon_attack', op('Add', op('Add', op('Add', op('Add', $bab, $attack_mod), $small), $weapon_focus), $composite_penalty)], ['weapon_damage', method($weapon, 'get', (truth($small) ? 'small_damage' : 'damage'), (truth(op('Eq', at($data, 'class_id'), 'monk')) ? (truth($small) ? '1d4' : '1d6') : (truth($small) ? '1d2' : '1d3')))], ['damage_modifier', $damage_mod], ['speed', $speed], ['automatic_languages', $languages], ['bonus_languages', pk_max(0, at($modifiers, 'int'))], ['caster', $caster], ['spell_count', $spell_count], ['cantrip_count', $cantrip_count], ['spell_dc', op('Add', 11, method($modifiers, 'get', $caster, 0))], ['errors', $errors], ['warnings', pk_list(pk_dict_fromkeys($warnings))]]);
}
