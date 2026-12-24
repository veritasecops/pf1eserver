<?php

function character_weapons__character_values($ctx, $character) {
    $owner = method(attr($ctx, 'db'), 'get', model('User'), attr($character, 'owner_id'));
    $campaign = (truth(attr($character, 'campaign_id')) ? method(attr($ctx, 'db'), 'get', model('Campaign'), attr($character, 'campaign_id')) : null);
    $gm = (truth($campaign) ? method(attr($ctx, 'db'), 'get', model('User'), attr($campaign, 'owner_id')) : null);
    return deluxe_sheet__sheet_values($character, $owner, $campaign, $gm, ...['progression_catalog' => rule_catalog__load_catalog(attr($ctx, 'db'))]);
}

function character_weapons__inventory($character, $values, $catalog) {
    $saved = method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'weapon_inventory');
    $entries = (truth(($saved !== null)) ? pk_deepcopy($saved) : new Bag([], 'list'));
    $names = mapping([]);
    foreach (seq(method(at($catalog, 'weapons'), 'items')) as [$key, $item]) {
        if (truth(op('NotEq', method($item, 'get', 'kind'), 'weapon'))) {
            continue;
        }
        foreach (seq(new Bag([at($item, 'name'), ...seq(method($item, 'get', 'aliases', new Bag([], 'list')))], 'list')) as $name) {
            method($names, 'setdefault', method($name, 'casefold'), $key);
        }
    }
    $snapshot = ((truth($_v = attr($character, 'sheet_data'))) ? $_v : mapping([]));
    $sources = (function() use (&$snapshot) { $_out = new Bag([], 'map'); foreach (seq(method(method($snapshot, 'get', 'computed', mapping([])), 'get', 'equipment', new Bag([], 'list'))) as $item) { $_out[at($item, 'id')] = $item; } return $_out; })();
    foreach (seq(method(method(((truth($_v = method($snapshot, 'get', 'catalog'))) ? $_v : mapping([])), 'get', 'weapons', mapping([])), 'items')) as [$key, $item]) {
        if (truth(op('In', $key, at($catalog, 'weapons')))) {
            method($names, 'setdefault', method(at($item, 'name'), 'casefold'), $key);
        }
    }
    foreach (seq(method($sources, 'items')) as [$key, $item]) {
        if (truth(((truth($_v = op('In', $key, at($catalog, 'weapons')))) ? op('Eq', method($item, 'get', 'kind'), 'weapon') : $_v))) {
            method($names, 'setdefault', method(at($item, 'name'), 'casefold'), $key);
        }
    }
    foreach (seq(pk_range((truth(($saved !== null)) ? 0 : 6))) as $row) {
        $name = method(method($values, 'get', ('weapon.' . fmt($row, null) . '.name'), ''), 'strip');
        if (truth(!truth($name))) {
            continue;
        }
        $key = method($names, 'get', method($name, 'casefold'));
        $item = mapping([method(at($catalog, 'weapons'), 'get', $key, mapping([])), method($sources, 'get', $key, mapping([]))]);
        $quantity = method(method($sources, 'get', $key, mapping([])), 'get', 'quantity', 1);
        $agreed = method(method(method($snapshot, 'get', 'input', mapping([])), 'get', 'equipment_prices', mapping([])), 'get', $key);
        method($entries, 'append', mapping([['id', $key], ['row', $row], ['quantity', $quantity], ['item', $item], ['agreed_unit_price', $agreed], ['fields', (function() use (&$row, &$values) { $_out = new Bag([], 'map'); foreach (seq(setting('character_weapons_PARTS')) as $part) { if (!truth(op('NotEq', $part, 'quantity'))) continue; $_out[$part] = method($values, 'get', ('weapon.' . fmt($row, null) . '.' . fmt($part, null)), ''); } return $_out; })()]]));
    }
    foreach (seq(method((truth(method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'backpack_gear_version')) ? mapping([]) : $sources), 'items')) as [$key, $item]) {
        if (truth(((truth($_v = armor__purchasable($item))) ? ((truth($_v = op('Eq', method($item, 'get', 'kind'), 'gear'))) ? !truth(pk_any((function() use (&$entries, &$key) { $_out = new Bag([], 'list'); foreach (seq($entries) as $entry) { $_out[] = op('Eq', method($entry, 'get', 'id'), $key); } return $_out; })())) : $_v) : $_v))) {
            method($entries, 'append', mapping([['id', $key], ['row', null], ['quantity', at($item, 'quantity')], ['item', pk_deepcopy($item)], ['agreed_unit_price', method(method(method($snapshot, 'get', 'input', mapping([])), 'get', 'equipment_prices', mapping([])), 'get', $key)]]));
        }
    }
    $armors = method($catalog, 'get', 'armor', mapping([]));
    $armor_names = (function() use (&$armors) { $_out = new Bag([], 'map'); foreach (seq(method($armors, 'items')) as [$key, $item]) { foreach (seq(new Bag([at($item, 'name'), ...seq(method($item, 'get', 'aliases', new Bag([], 'list')))], 'list')) as $name) { $_out[method($name, 'casefold')] = $key; } } return $_out; })();
    foreach (seq(method($sources, 'items')) as [$key, $item]) {
        if (truth(op('In', $key, $armors))) {
            method($armor_names, 'setdefault', method(at($item, 'name'), 'casefold'), $key);
        }
    }
    foreach (seq(pk_range(6)) as $row) {
        if (truth(pk_any((function() use (&$entries, &$row) { $_out = new Bag([], 'list'); foreach (seq($entries) as $entry) { $_out[] = op('Eq', method($entry, 'get', 'armor_row'), $row); } return $_out; })()))) {
            continue;
        }
        $name = method(method($values, 'get', ('armor.' . fmt($row, null) . '.name'), ''), 'strip');
        if (truth(!truth($name))) {
            continue;
        }
        $key = method($armor_names, 'get', method($name, 'casefold'));
        $item = mapping([method($armors, 'get', $key, mapping([])), method($sources, 'get', $key, mapping([]))]);
        $quantity = method(method($sources, 'get', $key, mapping([])), 'get', 'quantity', 1);
        method($entries, 'append', mapping([['id', $key], ['row', null], ['armor_row', $row], ['quantity', $quantity], ['item', $item], ['armor_fields', (function() use (&$row, &$values) { $_out = new Bag([], 'map'); foreach (seq(new Bag(['name', 'type', 'bonus', 'max_dex', 'penalty', 'failure', 'weight'], 'list')) as $part) { $_out[$part] = method($values, 'get', ('armor.' . fmt($row, null) . '.' . fmt($part, null)), ''); } return $_out; })()], ['agreed_unit_price', method(method(method($snapshot, 'get', 'input', mapping([])), 'get', 'equipment_prices', mapping([])), 'get', $key)]]));
    }
    foreach (seq($entries) as $entry) {
        $item = at($entry, 'item');
        $expected = (fmt(method($item, 'get', 'name', ''), null) . ' × ' . fmt(at($entry, 'quantity'), null));
        foreach (seq(pk_range(setting('gear_backpack_GEAR_SLOTS'))) as $row) {
            if (truth(op('Eq', method($values, 'get', ('gear.' . fmt($row, null) . '.name')), $expected))) {
                method($entry, 'update', ...['gear_row' => $row, 'gear_label' => $expected, 'gear_quantity' => at($entry, 'quantity')]);
                break;
            }
        }
    }
    return $entries;
}

function character_weapons__apply_inventory($character, $values, $progression_catalog = null) {
    $catalog = rule_catalog__character_catalog($character);
    $live_weapons = (truth(($progression_catalog !== null)) ? at($progression_catalog, 'weapons') : weapons__table_weapons());
    $snapshot = ((truth($_v = attr($character, 'sheet_data'))) ? $_v : mapping([]));
    $classes = class_catalog__character_classes($character, $catalog);
    $trained = (truth(op('In', 'fighter', $classes)) ? trait_rules__trained_weapon_groups($character) : mapping([]));
    $feats = op('Add', method(method($snapshot, 'get', 'computed', mapping([])), 'get', 'feats', new Bag([], 'list')), (function() use (&$snapshot) { $_out = new Bag([], 'list'); foreach (seq(method(method($snapshot, 'get', 'computed', mapping([])), 'get', 'automatic_feats', new Bag([], 'list'))) as $name) { $_out[] = mapping([['name', $name]]); } return $_out; })());
    $number = function($key) use (&$values) {
        try {
            $value = pk_Decimal(pk_str(method($values, 'get', $key, '')));
            return (truth(method($value, 'is_finite')) ? $value : null);
        } catch (ValueError|TypeError|JsonException|OutOfBoundsException $_error) {
            return null;
        }
    };
    $ability = function($key) use (&$number, &$values) {
        return $number((truth(op('NotEq', method($values, 'get', ('ability.' . fmt($key, null) . '.temp_score'), ''), '')) ? ('ability.' . fmt($key, null) . '.temp_mod') : ('ability.' . fmt($key, null) . '.mod')));
    };
    foreach (seq(character_weapons__inventory($character, $values, $catalog)) as $entry) {
        if (truth((method($entry, 'get', 'armor_row') !== null))) {
            $prefix = ('armor.' . fmt(at($entry, 'armor_row'), null) . '.');
            $fields = ((truth($_v = method($entry, 'get', 'armor_fields'))) ? $_v : armor__armor_fields(at($entry, 'item'), at($entry, 'quantity'), method($values, 'get', 'size', '')));
            foreach (seq(method($fields, 'items')) as [$part, $value]) {
                $values[op('Add', $prefix, $part)] = $value;
            }
            $item = mapping([method(armor__table_armor(), 'get', method($entry, 'get', 'id'), mapping([])), at($entry, 'item')]);
            $speeds = (function() use (&$item) { $_out = new Bag([], 'list'); foreach (seq(new Bag([30, 20], 'list')) as $base) { $_out[] = (truth((method($item, 'get', ('speed_' . fmt($base, null))) !== null)) ? (fmt(at($item, ('speed_' . fmt($base, null))), null) . ' ft.') : method($item, 'get', ('speed_' . fmt($base, null) . '_text'))); } return $_out; })();
            $values[op('Add', $prefix, 'speed')] = (truth(pk_any($speeds)) ? method(' / ', 'join', (function() use (&$speeds) { $_out = new Bag([], 'list'); foreach (seq($speeds) as $speed) { $_out[] = ((truth($_v = $speed)) ? $_v : '—'); } return $_out; })()) : '');
            $values[op('Add', $prefix, 'quantity')] = pk_str(at($entry, 'quantity'));
            continue;
        }
        $row = method($entry, 'get', 'row');
        if (truth(($row === null))) {
            continue;
        }
        $prefix = ('weapon.' . fmt($row, null) . '.');
        $stats = mapping([method(weapons__table_weapons(), 'get', method($entry, 'get', 'id'), mapping([])), at($entry, 'item')]);
        $damage_dice = new Bag([method($stats, 'get', 'small_damage'), method($stats, 'get', 'damage')], 'list');
        $values[op('Add', $prefix, 'base_damage')] = (truth(pk_any($damage_dice)) ? method(' / ', 'join', (function() use (&$damage_dice) { $_out = new Bag([], 'list'); foreach (seq($damage_dice) as $dice) { $_out[] = ((truth($_v = $dice)) ? $_v : '—'); } return $_out; })()) : '');
        $classification = method($live_weapons, 'get', method($entry, 'get', 'id'), $stats);
        $values[op('Add', $prefix, 'proficiency')] = method(' / ', 'join', (function() use (&$classification) { $_out = new Bag([], 'list'); foreach (seq(method($classification, 'get', 'proficiencies', new Bag([method($classification, 'get', 'group', '')], 'list'))) as $group) { $_out[] = method(setting('weapons_WEAPON_GROUPS'), 'get', $group, method($group, 'capitalize')); } return $_out; })());
        $weight = method($stats, 'get', 'weight');
        $scale = (truth(op('Eq', method(pk_str(method($values, 'get', 'size', '')), 'casefold'), 'small')) ? 0.5 : 1);
        $values[op('Add', $prefix, 'weight')] = (truth(($weight !== null)) ? (fmt(op('Mult', $weight, $scale), ('g')) . ' lb.') : method($stats, 'get', 'weight_text', ''));
        $values[op('Add', $prefix, 'special')] = method($stats, 'get', 'special', '');
        if (truth(((truth($_v = op('In', 'fields', $entry))) ? !truth(((truth($_v = op('Eq', method($values, 'get', op('Add', $prefix, 'equipped')), '1'))) ? method(at($entry, 'item'), 'get', 'damage') : $_v)) : $_v))) {
            foreach (seq(method(at($entry, 'fields'), 'items')) as [$part, $value]) {
                $values[op('Add', $prefix, $part)] = $value;
            }
        } else {
            $item = at($entry, 'item');
            foreach (seq(new Bag([new Bag(['name', 'name'], 'list'), new Bag(['critical', 'critical'], 'list'), new Bag(['type', 'damage_type'], 'list'), new Bag(['range', 'range'], 'list')], 'list')) as [$part, $key]) {
                $values[op('Add', $prefix, $part)] = pk_str(method($item, 'get', $key, ''));
            }
            $values[op('Add', $prefix, 'ammunition')] = '';
            [$strength, $dex, $bab] = new Bag([$ability('str'), $ability('dex'), $number('bab')], 'list');
            $finesse = pk_any((function() use (&$catalog, &$feats) { $_out = new Bag([], 'list'); foreach (seq($feats) as $feat) { $_out[] = method(method(at($catalog, 'feats'), 'get', method($feat, 'get', 'name'), mapping([])), 'get', 'finesse'); } return $_out; })());
            $swashbuckler_weapon = ((truth($_v = op('In', 'swashbuckler', $classes))) ? ((truth($_v = !truth(method($item, 'get', 'ranged')))) ? ((truth($_v = op('In', method($item, 'get', 'category'), new Bag(['light', 'one-handed'], 'set')))) ? op('Eq', method(method($item, 'get', 'damage_type', ''), 'upper'), 'P') : $_v) : $_v) : $_v);
            $attack_ability = (truth(((truth($_v = method($item, 'get', 'ranged'))) ? $_v : ((truth($_v = ((truth($_v = method($item, 'get', 'finesse'))) ? $finesse : $_v))) ? $_v : $swashbuckler_weapon))) ? $dex : $strength);
            $class_bonus = trait_rules__fighter_weapon_bonus($trained, $item, method($classes, 'get', 'fighter', 0));
            if (truth($swashbuckler_weapon)) {
                $class_bonus = op('Add', $class_bonus, op('FloorDiv', op('Sub', at($classes, 'swashbuckler'), 1), 4));
            }
            $size = method(setting('sheet_calculations_SIZE_MODIFIERS'), 'get', method(pk_str(method($values, 'get', 'size', '')), 'casefold'), 0);
            $rating = method($item, 'get', 'strength_rating');
            $penalty = (truth(((truth($_v = method($item, 'get', 'bow'))) ? ((truth($_v = ($rating !== null))) ? ((truth($_v = ($strength !== null))) ? op('Lt', $strength, $rating) : $_v) : $_v) : $_v)) ? -(2) : 0);
            $values[op('Add', $prefix, 'attack')] = (truth(((truth($_v = ($bab === null))) ? $_v : ($attack_ability === null))) ? '' : pk_str(pk_int(op('Add', op('Add', op('Add', op('Add', op('Add', $bab, $attack_ability), $size), rule_catalog__effect_total($feats, $catalog, 'selected_weapon', at($entry, 'id'))), $class_bonus), $penalty))));
            $damage = pk_str(method($item, 'get', (truth(op('Eq', method(pk_str(method($values, 'get', 'size', '')), 'casefold'), 'small')) ? 'small_damage' : 'damage'), ''));
            $modifier = (truth(((truth($_v = method($item, 'get', 'ranged'))) ? !truth(method($item, 'get', 'add_strength')) : $_v)) ? pk_Decimal(0) : $strength);
            if (truth(((truth($_v = method($item, 'get', 'bow'))) ? ($strength !== null) : $_v))) {
                $modifier = pk_min($strength, (truth(($rating !== null)) ? $rating : 0));
            }
            if (truth(((truth($_v = ($modifier !== null))) ? ((truth($_v = op('Gt', $modifier, 0))) ? ((truth($_v = method($item, 'get', 'two_handed'))) ? !truth(method($item, 'get', 'ranged')) : $_v) : $_v) : $_v))) {
                $modifier = pk_Decimal(pk_floor(op('Mult', $modifier, pk_Decimal('1.5'))));
            }
            if (truth(($modifier !== null))) {
                $modifier = op('Add', $modifier, $class_bonus);
            }
            if (truth(((truth($_v = op('NotIn', method($damage, 'casefold'), new Bag(['—', 'see text', ''], 'set')))) ? $modifier : $_v))) {
                $damage = method('/', 'join', (function() use (&$damage, &$modifier) { $_out = new Bag([], 'list'); foreach (seq(method($damage, 'split', '/')) as $part) { $_out[] = op('Add', $part, (fmt(pk_int($modifier), ('+d')))); } return $_out; })());
            }
            $values[op('Add', $prefix, 'damage')] = $damage;
        }
        $values[op('Add', $prefix, 'quantity')] = pk_str(at($entry, 'quantity'));
    }
    return $values;
}

function character_weapons__shop_state($ctx, $character) {
    $values = character_weapons__character_values($ctx, $character);
    $catalog = rule_catalog__load_catalog(attr($ctx, 'db'));
    $entries = character_weapons__inventory($character, $values, $catalog);
    $record = method(attr($ctx, 'db'), 'get', model('RuleCatalog'), 1);
    [$owned, $prices] = new Bag([mapping([]), mapping([])], 'list');
    foreach (seq($entries) as $entry) {
        $key = method($entry, 'get', 'id');
        if (truth($key)) {
            $owned[$key] = op('Add', method($owned, 'get', $key, 0), at($entry, 'quantity'));
            if (truth((method($entry, 'get', 'agreed_unit_price') !== null))) {
                $prices[$key] = at($entry, 'agreed_unit_price');
            }
        }
    }
    foreach (seq(method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'backpack', new Bag([], 'list'))) as $entry) {
        if (truth(((truth($_v = !truth(method($entry, 'get', 'combat')))) ? ($key = method($entry, 'get', 'catalog_id')) : $_v))) {
            $owned[$key] = op('Add', method($owned, 'get', $key, 0), at($entry, 'quantity'));
            if (truth((method($entry, 'get', 'agreed_unit_price') !== null))) {
                $prices[$key] = at($entry, 'agreed_unit_price');
            }
        }
    }
    [$items, $categories] = equipment_index__sheet_equipment($catalog);
    return mapping([['version', attr($character, 'version')], ['catalog_version', (truth($record) ? attr($record, 'version') : 0)], ['equipment', $items], ['equipment_categories', $categories], ['owned', $owned], ['prices', $prices], ['budget', treasure__treasure($values)], ['maxNewArmor', op('Sub', 6, pk_sum((function() use (&$values) { $_out = new Bag([], 'list'); foreach (seq(pk_range(6)) as $row) { $_out[] = pk_bool(method(method($values, 'get', ('armor.' . fmt($row, null) . '.name'), ''), 'strip')); } return $_out; })()))], ['maxNewWeapons', op('Sub', 6, pk_sum((function() use (&$values) { $_out = new Bag([], 'list'); foreach (seq(pk_range(6)) as $row) { $_out[] = pk_bool(method(method($values, 'get', ('weapon.' . fmt($row, null) . '.name'), ''), 'strip')); } return $_out; })()))]]);
}

function character_weapons__weapon_shop($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    return character_weapons__shop_state($ctx, security__get_character($ctx, $character_id));
}

function character_weapons__purchase_weapons($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $character = security__get_character($ctx, $character_id);
    $form = security__read_form($ctx);
    method($db, 'refresh', $character, ...['with_for_update' => true]);
    $character = security__get_character($ctx, $character_id);
    $request_id = pk_str(method($form, 'get', 'request_id', ''));
    if (truth(!truth(pk_re_fullmatch('[a-f0-9]{32}', $request_id)))) {
        throw pk_HTTPException(422, 'Enter a valid purchase identifier.');
    }
    $fingerprint = security__digest(pk_json_dumps(pk_sorted((function() use (&$form) { $_out = new Bag([], 'list'); foreach (seq(method($form, 'multi_items')) as [$key, $value]) { if (!truth(op('NotEq', $key, 'csrf'))) continue; $_out[] = new Bag([$key, $value], 'list'); } return $_out; })())));
    $previous = method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'weapon_purchase', mapping([]));
    if (truth(((truth($_v = op('Eq', method($previous, 'get', 'id'), $request_id))) ? op('Eq', method($previous, 'get', 'actor'), attr(attr($ctx, 'user'), 'id')) : $_v))) {
        if (truth(((truth($_v = op('NotEq', method($previous, 'get', 'fingerprint'), $fingerprint))) ? $_v : op('NotEq', method($previous, 'get', 'version'), attr($character, 'version'))))) {
            throw pk_HTTPException(409, 'The character changed after this purchase. Reload before buying again.');
        }
        return character_weapons__purchase_response($ctx, $character);
    }
    workspace__verify_version($form, $character);
    $record = method($db, 'scalar', method(method(pk_select(model('RuleCatalog')), 'where', op('Eq', attr(model('RuleCatalog'), 'id'), 1)), 'with_for_update'));
    if (truth(op('NotEq', security__integer($form, 'catalog_version', 0, op('Sub', op('Pow', 2, 31), 1)), (truth($record) ? attr($record, 'version') : 0)))) {
        throw pk_HTTPException(409, 'Equipment prices or rules changed. Reload the picker before buying.');
    }
    try {
        $cart = pk_json_loads(pk_str(method($form, 'get', 'payload', '')));
    } catch (ValueError|TypeError|JsonException|OutOfBoundsException $_error) {
        throw pk_HTTPException(422, 'The equipment selection could not be read.');
    }
    if (truth(((truth($_v = !truth(pk_isinstance($cart, 'dict')))) ? $_v : op('Sub', pk_set($cart), new Bag(['quantities', 'prices'], 'set'))))) {
        throw pk_HTTPException(422, 'Choose equipment quantities and optional agreed prices.');
    }
    [$quantities, $prices] = new Bag([method($cart, 'get', 'quantities'), method($cart, 'get', 'prices', mapping([]))], 'list');
    if (truth(((truth($_v = !truth(pk_isinstance($quantities, 'dict')))) ? $_v : ((truth($_v = !truth($quantities))) ? $_v : ((truth($_v = !truth(pk_isinstance($prices, 'dict')))) ? $_v : op('Sub', pk_set($prices), pk_set($quantities))))))) {
        throw pk_HTTPException(422, 'Select at least one equipment entry.');
    }
    $prices = (function() use (&$prices) { $_out = new Bag([], 'map'); foreach (seq(method($prices, 'items')) as [$key, $price]) { $_out[$key] = character_rules__bounded_int($price, 0, 100000000, 'Agreed equipment price'); } return $_out; })();
    $catalog = rule_catalog__load_catalog($db);
    $values = character_weapons__character_values($ctx, $character);
    $entries = character_weapons__inventory($character, $values, $catalog);
    $changes = mapping([]);
    $cost = 0;
    $backpack = pk_deepcopy(method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'backpack', new Bag([], 'list')));
    $before = equipment_effects__contributions($character, $values);
    [$shop_items, $_] = equipment_index__sheet_equipment($catalog);
    $existing_equipment = rule_catalog__equipment($catalog);
    foreach (seq(method($quantities, 'items')) as [$key, $quantity]) {
        $item = ((truth($_v = method($shop_items, 'get', $key))) ? $_v : method($existing_equipment, 'get', $key));
        if (truth(((truth($_v = !truth($item))) ? $_v : ((truth($_v = !truth(method($item, 'get', 'enabled', true)))) ? $_v : ((truth($_v = !truth(armor__purchasable($item)))) ? op('NotIn', method($item, 'get', 'kind'), new Bag(['misc', 'material'], 'set')) : $_v))))) {
            throw pk_HTTPException(422, 'Choose available equipment from the catalog.');
        }
        $quantity = character_rules__bounded_int($quantity, 1, 100, 'Equipment quantity');
        $carried = (function() use (&$backpack, &$key) { $_out = new Bag([], 'list'); foreach (seq($backpack) as $entry) { if (!truth(((truth($_v = !truth(method($entry, 'get', 'combat')))) ? op('Eq', method($entry, 'get', 'catalog_id'), $key) : $_v))) continue; $_out[] = $entry; } return $_out; })();
        $old_quantity = pk_sum((function() use (&$entries, &$key) { $_out = new Bag([], 'list'); foreach (seq($entries) as $entry) { if (!truth(op('Eq', method($entry, 'get', 'id'), $key))) continue; $_out[] = at($entry, 'quantity'); } return $_out; })());
        character_rules__bounded_int(op('Add', op('Add', $old_quantity, pk_sum((function() use (&$carried) { $_out = new Bag([], 'list'); foreach (seq($carried) as $entry) { $_out[] = at($entry, 'quantity'); } return $_out; })())), $quantity), 1, 100, 'Total inventory quantity');
        $entry = pk_next((function() use (&$entries, &$key) { $_out = new Bag([], 'list'); foreach (seq($entries) as $entry) { if (!truth(op('Eq', method($entry, 'get', 'id'), $key))) continue; $_out[] = $entry; } return $_out; })(), null);
        if (truth((at($item, 'cost') === null))) {
            $prior = pk_next((function() use (&$carried) { $_out = new Bag([], 'list'); foreach (seq($carried) as $stack) { if (!truth((method($stack, 'get', 'agreed_unit_price') !== null))) continue; $_out[] = at($stack, 'agreed_unit_price'); } return $_out; })(), null);
            if (truth(((truth($_v = ($prior === null))) ? $entry : $_v))) {
                $prior = method($entry, 'get', 'agreed_unit_price');
            }
            if (truth(($prior !== null))) {
                if (truth(((truth($_v = op('In', $key, $prices))) ? op('NotEq', at($prices, $key), $prior) : $_v))) {
                    throw pk_HTTPException(422, 'Use the existing agreed unit price for this item.');
                }
                $price = $prior;
            } else {
                if (truth(op('NotIn', $key, $prices))) {
                    throw pk_HTTPException(422, ('Enter the agreed unit price for ' . fmt(at($item, 'name'), null) . '.'));
                } else {
                    $price = at($prices, $key);
                }
            }
        } else {
            if (truth(op('In', $key, $prices))) {
                throw pk_HTTPException(422, 'Published equipment prices are calculated by the server.');
            } else {
                $price = at($item, 'cost');
            }
        }
        $cost = op('Add', $cost, op('Mult', $quantity, $price));
        if (truth(op('NotIn', at($item, 'kind'), new Bag(['weapon', 'armor', 'shield'], 'set')))) {
            $stack = pk_next((function() use (&$carried, &$item, &$price) { $_out = new Bag([], 'list'); foreach (seq($carried) as $stack) { if (!truth(((truth($_v = op('Eq', at($stack, 'unit_cp'), $price))) ? ((truth($_v = op('Eq', at($stack, 'catalog'), $item))) ? op('NotIn', 'gear_weight', $stack) : $_v) : $_v))) continue; $_out[] = $stack; } return $_out; })(), null);
            if (truth(($stack !== null))) {
                $stack['quantity'] = op('Add', at($stack, 'quantity'), $quantity);
            } else {
                if (truth(op('GtE', pk_len($backpack), 200))) {
                    throw pk_HTTPException(422, 'The backpack has reached its 200-entry limit.');
                }
                method($backpack, 'append', mapping([['id', pk_secrets_token_hex(16)], ['catalog_id', $key], ['catalog', pk_deepcopy($item)], ['name', at($item, 'name')], ['quantity', $quantity], ['unit_cp', $price], ['gear_row', gear_backpack__available_slot($backpack, $values)], ['agreed_unit_price', (truth((at($item, 'cost') === null)) ? $price : null)]]));
            }
            continue;
        }
        if (truth($entry)) {
            $entry['quantity'] = character_rules__bounded_int(op('Add', at($entry, 'quantity'), $quantity), 1, 100, 'Total inventory quantity');
            if (truth((at($item, 'cost') === null))) {
                $entry['agreed_unit_price'] = $price;
            }
        } else {
            $row = null;
            if (truth(op('Eq', at($item, 'kind'), 'weapon'))) {
                $used = (function() use (&$entries) { $_out = new Bag([], 'set'); foreach (seq($entries) as $entry) { if (!truth((method($entry, 'get', 'row') !== null))) continue; $_out[] = at($entry, 'row'); } return $_out; })();
                $row = pk_next((function() use (&$used) { $_out = new Bag([], 'list'); foreach (seq(pk_range(6)) as $index) { if (!truth(op('NotIn', $index, $used))) continue; $_out[] = $index; } return $_out; })(), null);
                if (truth(($row === null))) {
                    throw pk_HTTPException(422, 'The six weapon rows are full. Choose an existing weapon or ammunition.');
                }
            }
            $entry = mapping([['id', $key], ['row', $row], ['quantity', $quantity], ['item', mapping([pk_deepcopy($item), ['cost', $price]])], ['agreed_unit_price', (truth((at($item, 'cost') === null)) ? $price : null)]]);
            if (truth(op('In', at($item, 'kind'), new Bag(['armor', 'shield'], 'set')))) {
                $used = (function() use (&$entries) { $_out = new Bag([], 'set'); foreach (seq($entries) as $entry) { if (!truth((method($entry, 'get', 'armor_row') !== null))) continue; $_out[] = at($entry, 'armor_row'); } return $_out; })();
                $armor_row = pk_next((function() use (&$used) { $_out = new Bag([], 'list'); foreach (seq(pk_range(6)) as $index) { if (!truth(op('NotIn', $index, $used))) continue; $_out[] = $index; } return $_out; })(), null);
                if (truth(($armor_row === null))) {
                    throw pk_HTTPException(422, 'The six armor rows are full. Choose an existing armor item.');
                }
                $entry['armor_row'] = $armor_row;
                $changes[('armor.' . fmt($armor_row, null) . '.notes')] = ((truth($_v = method($values, 'get', ('armor.' . fmt($armor_row, null) . '.notes'), ''))) ? $_v : method($item, 'get', 'notes', ''));
            }
            method($entries, 'append', $entry);
            if (truth(($row !== null))) {
                $changes[('weapon.' . fmt($row, null) . '.notes')] = ((truth($_v = method($values, 'get', ('weapon.' . fmt($row, null) . '.notes'), ''))) ? $_v : method('
', 'join', (function() use (&$item) { $_out = new Bag([], 'list'); foreach (seq(new Bag([method($item, 'get', 'special', ''), method($item, 'get', 'notes', '')], 'list')) as $text) { if (!truth(((truth($_v = $text)) ? op('NotEq', $text, '—') : $_v))) continue; $_out[] = $text; } return $_out; })()));
            }
        }
        $gear_row = method($entry, 'get', 'gear_row');
        if (truth(((truth($_v = ($gear_row !== null))) ? op('Eq', method($values, 'get', ('gear.' . fmt($gear_row, null) . '.name')), method($entry, 'get', 'gear_label')) : $_v))) {
            $gear_quantity = op('Add', method($entry, 'get', 'gear_quantity', 0), $quantity);
        } else {
            $gear_row = gear_backpack__available_slot($backpack, $values);
            $gear_quantity = $quantity;
        }
        $label = (fmt(at(at($entry, 'item'), 'name'), null) . ' × ' . fmt($gear_quantity, null));
        method($entry, 'update', ...['gear_row' => $gear_row, 'gear_quantity' => $gear_quantity, 'gear_label' => $label]);
        $changes[('gear.' . fmt($gear_row, null) . '.name')] = $label;
        $weight = method(at($entry, 'item'), 'get', 'weight');
        $changes[('gear.' . fmt($gear_row, null) . '.weight')] = (truth(($weight !== null)) ? pk_str(op('Mult', op('Mult', $weight, $gear_quantity), (truth(((truth($_v = op('Eq', method(pk_str(method($values, 'get', 'size', '')), 'casefold'), 'small'))) ? op('In', at($item, 'kind'), new Bag(['weapon', 'armor', 'shield'], 'set')) : $_v)) ? 0.5 : 1))) : ((truth($_v = method($values, 'get', ('gear.' . fmt($gear_row, null) . '.weight'), ''))) ? $_v : method($item, 'get', 'weight_text', 'Special')));
        $combat = (truth((method($entry, 'get', 'row') !== null)) ? mapping([['kind', 'weapon'], ['row', at($entry, 'row')]]) : mapping([['kind', 'armor'], ['row', at($entry, 'armor_row')]]));
        $bag_entry = pk_next((function() use (&$backpack, &$combat) { $_out = new Bag([], 'list'); foreach (seq($backpack) as $stack) { if (!truth(op('Eq', method($stack, 'get', 'combat'), $combat))) continue; $_out[] = $stack; } return $_out; })(), null);
        if (truth(($bag_entry === null))) {
            $bag_entry = mapping([['id', pk_secrets_token_hex(16)], ['combat', $combat]]);
            method($backpack, 'append', $bag_entry);
        }
        method($bag_entry, 'update', ...['catalog' => pk_deepcopy($item), 'catalog_id' => $key, 'name' => at(at($entry, 'item'), 'name'), 'quantity' => $gear_quantity, 'unit_cp' => at(at($entry, 'item'), 'cost'), 'gear_row' => $gear_row, 'gear_label' => $label, 'gear_weight' => at($changes, ('gear.' . fmt($gear_row, null) . '.weight'))]);
        method($values, 'update', $changes);
    }
    method($changes, 'update', treasure__deduct_coins($values, $cost));
    $character->play_data = mapping([((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), ['backpack', $backpack], ['weapon_inventory', $entries]]);
    $updated = sheet_calculations__recalculate($character, mapping([$values, $changes]), ...['equipment_previous' => $before, 'progression_catalog' => $catalog]);
    $character->play_data = mapping([attr($character, 'play_data'), $changes, equipment_effects__persist_effects($character, $updated), ['weapon_purchase', mapping([['id', $request_id], ['actor', attr(attr($ctx, 'user'), 'id')], ['fingerprint', $fingerprint], ['version', op('Add', attr($character, 'version'), 1)]])]]);
    treasure__record_coin_change($db, $character, attr($ctx, 'user'), 'equipment_purchase', $values, $updated);
    security__audit($db, attr($ctx, 'user'), 'character.weapons_purchased', ('Purchased ' . fmt(pk_sum(method($quantities, 'values')), null) . ' equipment units for ' . fmt($cost, null) . ' copper pieces on ' . fmt(attr($character, 'name'), null) . '.'));
    pk_commit($db);
    return character_weapons__purchase_response($ctx, $character);
}

function character_weapons__purchase_response($ctx, $character, $changed_fields = UNSET_ARG) {
    if ($changed_fields === UNSET_ARG) $changed_fields = new Bag([], 'list');
    $response = workspace__autosave_response($ctx, $character);
    $body = pk_json_loads(attr($response, 'body'));
    $body['backpack'] = method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'backpack', new Bag([], 'list'));
    $values = character_weapons__character_values($ctx, $character);
    $body['purchase_fields'] = (function() use (&$changed_fields, &$values) { $_out = new Bag([], 'map'); foreach (seq(method($values, 'items')) as [$key, $value]) { if (!truth(((truth($_v = method($key, 'startswith', new Bag(['weapon.', 'armor.', 'gear.'], 'list')))) ? $_v : ((truth($_v = op('In', $key, new Bag(['money.pp', 'money.gp', 'money.sp', 'money.cp'], 'set')))) ? $_v : op('In', $key, $changed_fields))))) continue; $_out[$key] = $value; } return $_out; })();
    return pk_JSONResponse($body, ...['headers' => mapping([['Cache-Control', 'no-store']])]);
}
