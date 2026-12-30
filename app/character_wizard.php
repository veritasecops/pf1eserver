<?php

function character_wizard__get_draft($ctx, $draft_id, $lock = false) {
    security__authenticated($ctx);
    $query = method(pk_select(model('CharacterDraft')), 'where', op('Eq', attr(model('CharacterDraft'), 'id'), $draft_id));
    $draft = method(attr($ctx, 'db'), 'scalar', $query);
    if (truth(((truth($_v = !truth($draft))) ? $_v : op('NotEq', attr($draft, 'actor_id'), attr(attr($ctx, 'user'), 'id'))))) {
        throw pk_HTTPException(404, 'Character draft not found.');
    }
    if (truth((attr($draft, 'npc_campaign_id') !== null))) {
        security__get_campaign($ctx, attr($draft, 'npc_campaign_id'), ...['manage' => true, 'lock' => $lock]);
    }
    if (truth($lock)) {
        $draft = method(attr($ctx, 'db'), 'scalar', method(method($query, 'with_for_update'), 'execution_options', ...['populate_existing' => true]));
        if (truth(!truth($draft))) {
            throw pk_HTTPException(404, 'Character draft not found.');
        }
    }
    if (truth(op('Eq', attr($draft, 'mode'), 'edit'))) {
        if (truth(!truth(attr($draft, 'editing_id')))) {
            throw pk_HTTPException(404, 'The character being edited was deleted.');
        }
        security__get_character($ctx, attr($draft, 'editing_id'));
    }
    return $draft;
}

function character_wizard__roll_history($db, $draft_id) {
    $recent = pk_list(method($db, 'scalars', method(method(method(pk_select(model('DiceRoll')), 'where', op('Eq', attr(model('DiceRoll'), 'draft_id'), $draft_id)), 'order_by', method(attr(model('DiceRoll'), 'created_at'), 'desc')), 'limit', 300)));
    $draft = method($db, 'get', model('CharacterDraft'), $draft_id);
    $selected = op('Sub', new Bag([method(attr($draft, 'data'), 'get', 'ability_roll'), method(attr($draft, 'data'), 'get', 'wealth_roll')], 'set'), new Bag([null, ''], 'set'));
    $known = (function() use (&$recent) { $_out = new Bag([], 'set'); foreach (seq($recent) as $roll) { $_out[] = attr($roll, 'id'); } return $_out; })();
    if (truth(op('Sub', $selected, $known))) {
        $recent = op('Add', $recent, pk_list(method($db, 'scalars', method(pk_select(model('DiceRoll')), 'where', op('Eq', attr(model('DiceRoll'), 'draft_id'), $draft_id), method(attr(model('DiceRoll'), 'id'), 'in_', op('Sub', $selected, $known))))));
    }
    return (function() use (&$recent) { $_out = new Bag([], 'map'); foreach (seq(pk_sorted($recent, ...['key' => fn($roll) => new Bag([attr($roll, 'created_at'), attr($roll, 'id')], 'list')])) as $roll) { $_out[attr($roll, 'id')] = mapping([['id', attr($roll, 'id')], ['purpose', attr($roll, 'purpose')], ['result', attr($roll, 'result')], ['created_at', op('Add', method(attr($roll, 'created_at'), 'isoformat'), 'Z')]]); } return $_out; })();
}

function character_wizard__display_wizard($ctx, $draft) {
    $campaign = (truth((attr($draft, 'npc_campaign_id') !== null)) ? security__get_campaign($ctx, attr($draft, 'npc_campaign_id'), ...['manage' => true]) : null);
    $campaigns = (truth($campaign) ? new Bag([$campaign], 'list') : at(workspace__character_options($ctx, ...['include_owners' => false]), 'campaigns'));
    $return_path = (truth($campaign) ? ('/campaigns/' . fmt(attr($campaign, 'id'), null) . '#npcs') : '/characters');
    $rolls = character_wizard__roll_history(attr($ctx, 'db'), attr($draft, 'id'));
    $data = (truth(op('Eq', attr($draft, 'mode'), 'create')) ? mapping([attr($draft, 'data'), ['owner_id', attr(attr($ctx, 'user'), 'id')]]) : attr($draft, 'data'));
    if (truth($campaign)) {
        $data = mapping([$data, ['owner_id', attr($campaign, 'owner_id')], ['campaign_id', attr($campaign, 'id')]]);
    }
    $catalog = rule_catalog__load_catalog(attr($ctx, 'db'));
    [$deities, $selected_deity] = deities__deity_choices(method($catalog, 'get', 'deities', mapping([])), method($data, 'get', 'deity', ''));
    $data = mapping([$data, ['deity', $selected_deity]]);
    $catalog_record = method(attr($ctx, 'db'), 'get', model('RuleCatalog'), 1);
    $image_url = portraits__portrait_url(attr($ctx, 'db'), $draft);
    $return_path = siteUrl($return_path);
    if ($image_url) $image_url = siteUrl($image_url);
    $boot = mapping([['psionics', dataset('psionics')], ['deities', $deities], ['catalog_version', (truth($catalog_record) ? attr($catalog_record, 'version') : 0)], ['portrait_url', $image_url], ['draft_id', attr($draft, 'id')], ['version', attr($draft, 'version')], ['data', $data], ['step', (truth(op('In', attr($draft, 'step'), setting('pf1_data_STEPS'))) ? attr($draft, 'step') : pk_next(pk_iter(setting('pf1_data_STEPS'))))], ['rolls', pk_list(method($rolls, 'values'))], ['computed', character_rules__calculate($data, $rolls, rule_catalog__load_catalog(attr($ctx, 'db')))], ['mode', attr($draft, 'mode')], ['role', attr(attr($ctx, 'user'), 'role')], ['user_id', attr(attr($ctx, 'user'), 'id')], ['favored_classes_locked', ((truth($_v = op('Eq', attr($draft, 'mode'), 'edit'))) ? pk_bool(method($data, 'get', 'favored_class')) : $_v)], ['steps', setting('pf1_data_STEPS')], ['step_order', pk_list(setting('pf1_data_STEPS'))], ['abilities', setting('pf1_data_ABILITIES')], ['ability_order', pk_list(setting('pf1_data_ABILITIES'))], ['races', setting('pf1_data_RACES')], ['classes', (function() use (&$catalog) { $_out = new Bag([], 'map'); foreach (seq(setting('pf1_data_CLASSES')) as $key) { $_out[$key] = mapping([class_catalog__creation_class($catalog, $key), ['skills', rule_catalog__class_skills($catalog, $key)]]); } return $_out; })()], ['skills', at($catalog, 'skills')], ['feats', at($catalog, 'feats')], ['equipment', rule_catalog__equipment($catalog)], ['alignments', setting('pf1_data_ALIGNMENTS')], ['point_cost', setting('pf1_data_POINT_COST')], ['monk_bonus', (function() use (&$catalog) { $_out = new Bag([], 'list'); foreach (seq(method(at($catalog, 'feats'), 'items')) as [$name, $meta]) { if (!truth(((truth($_v = method($meta, 'get', 'monk'))) ? method($meta, 'get', 'enabled', true) : $_v))) continue; $_out[] = $name; } return $_out; })()], ['campaigns', (function() use (&$campaigns) { $_out = new Bag([], 'list'); foreach (seq($campaigns) as $option) { $_out[] = mapping([['id', attr($option, 'id')], ['name', attr($option, 'name')]]); } return $_out; })()], ['is_npc', pk_bool($campaign)], ['return_path', $return_path]]);
    return ui__render($ctx, 'character_wizard.html', ...['title' => (truth($campaign) ? 'NPC creation' : 'Character creation'), 'draft' => $draft, 'boot' => $boot, 'outline' => setting('pf1_data_OUTLINE'), 'npc_campaign' => $campaign, 'portrait_url' => $image_url, 'portrait_endpoint' => ('/api/character-drafts/' . fmt(attr($draft, 'id'), null) . '/portrait')]);
}

function character_wizard__start($request, $db = null) {
    $ctx = security__context($request, $db);
    $account = security__authenticated($ctx);
    $data = character_rules__defaults(attr($account, 'id'));
    if (truth(method(attr($request, 'query_params'), 'get', 'campaign_id'))) {
        $data['campaign_id'] = attr(security__get_campaign($ctx, security__integer(attr($request, 'query_params'), 'campaign_id', 1, PHP_INT_MAX)), 'id');
    }
    return character_wizard__start_draft($ctx, $data);
}

function character_wizard__start_npc($campaign_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $campaign = security__get_campaign($ctx, $campaign_id, ...['manage' => true, 'lock' => true]);
    $data = character_rules__defaults(attr($campaign, 'owner_id'));
    $data['campaign_id'] = attr($campaign, 'id');
    return character_wizard__start_draft($ctx, $data, ...['npc_campaign_id' => attr($campaign, 'id')]);
}

function character_wizard__start_draft($ctx, $data, $npc_campaign_id = null) {
    $draft = recordOf('CharacterDraft', ...['id' => pk_secrets_token_hex(16), 'actor_id' => attr(attr($ctx, 'user'), 'id'), 'data' => $data, 'npc_campaign_id' => $npc_campaign_id]);
    method(attr($ctx, 'db'), 'add', $draft);
    return ui__redirect($ctx, ('/characters/drafts/' . fmt(attr($draft, 'id'), null)));
}

function character_wizard__resume($draft_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $draft = character_wizard__get_draft($ctx, $draft_id);
    if (truth(attr($draft, 'finalized_at'))) {
        if (truth(!truth(attr($draft, 'completed_id')))) {
            throw pk_HTTPException(404, 'The completed character was deleted.');
        }
        security__get_character($ctx, attr($draft, 'completed_id'));
        return ui__redirect($ctx, ('/characters/' . fmt(attr($draft, 'completed_id'), null)));
    }
    return character_wizard__display_wizard($ctx, $draft);
}

function character_wizard__edit_sheet($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $character = security__get_character($ctx, $character_id);
    if (truth(attr($character, 'is_npc'))) {
        security__get_campaign($ctx, attr($character, 'campaign_id'), ...['manage' => true, 'lock' => true]);
        $character = security__get_character($ctx, $character_id);
    }
    if (truth(((truth($_v = !truth(attr($character, 'sheet_data')))) ? $_v : op('NotEq', attr($character, 'level'), 1)))) {
        throw pk_HTTPException(422, 'This wizard edits first-level creation sheets. Use the basic editor for legacy or higher-level records.');
    }
    $draft = method($db, 'scalar', method(method(method(pk_select(model('CharacterDraft')), 'where', op('Eq', attr(model('CharacterDraft'), 'actor_id'), attr(attr($ctx, 'user'), 'id')), op('Eq', attr(model('CharacterDraft'), 'editing_id'), attr($character, 'id')), method(attr(model('CharacterDraft'), 'finalized_at'), 'is_', null)), 'order_by', method(attr(model('CharacterDraft'), 'updated_at'), 'desc')), 'limit', 1));
    if (truth(!truth($draft))) {
        $data = pk_dict(at(attr($character, 'sheet_data'), 'input'));
        $choices = psionics__choices($data['class_id'], $data['psionics'] ?? mapping([]));
        foreach ($choices as $key) {
            $choices[$key] = $character->play_data['psi_'.$key] ?? $choices[$key];
        }
        $data['psionics'] = $choices;
        $data['deity'] = method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'deity', method($data, 'get', 'deity', ''));
        method($data, 'update', ...['name' => attr($character, 'name'), 'notes' => attr($character, 'notes'), 'owner_id' => attr($character, 'owner_id'), 'campaign_id' => attr($character, 'campaign_id')]);
        $draft = recordOf('CharacterDraft', ...['id' => pk_secrets_token_hex(16), 'actor_id' => attr(attr($ctx, 'user'), 'id'), 'mode' => 'edit', 'editing_id' => attr($character, 'id'), 'npc_campaign_id' => (truth(attr($character, 'is_npc')) ? attr($character, 'campaign_id') : null), 'existing_version' => attr($character, 'version'), 'data' => $data, 'portrait' => attr($character, 'portrait')]);
        method($db, 'add', $draft);
        method($db, 'flush');
        $mapping = mapping([]);
        foreach (seq(method(attr($character, 'sheet_data'), 'get', 'rolls', new Bag([], 'list'))) as $original) {
            $new_id = pk_secrets_token_hex(16);
            $mapping[at($original, 'id')] = $new_id;
            method($db, 'add', recordOf('DiceRoll', ...['id' => $new_id, 'draft_id' => attr($draft, 'id'), 'actor_id' => attr(attr($ctx, 'user'), 'id'), 'request_id' => pk_secrets_token_hex(16), 'purpose' => at($original, 'purpose'), 'result' => at($original, 'result')]));
        }
        $draft->data = mapping([attr($draft, 'data'), ['ability_roll', method($mapping, 'get', at($data, 'ability_roll'), '')], ['wealth_roll', method($mapping, 'get', at($data, 'wealth_roll'), '')]]);
        pk_commit($db);
    }
    return character_wizard__display_wizard($ctx, $draft);
}

function character_wizard__saved_form($ctx, $draft) {
    if (truth(attr($draft, 'finalized_at'))) {
        throw pk_HTTPException(409, 'This draft has already been finalized.');
    }
    $form = security__read_form($ctx);
    if (truth(op('NotEq', security__integer($form, 'version', 1, op('Sub', op('Pow', 2, 31), 1)), attr($draft, 'version')))) {
        throw pk_HTTPException(409, 'This draft changed in another window. Reload to continue with the latest version.');
    }
    try {
        $payload = pk_json_loads(pk_str(method($form, 'get', 'payload', '')));
    } catch (ValueError|TypeError|JsonException|OutOfBoundsException $_error) {
        throw pk_HTTPException(422, 'The character draft could not be read.');
    }
    if (truth(pk_isinstance($payload, 'dict'))) {
        if (truth((attr($draft, 'npc_campaign_id') !== null))) {
            $campaign = security__get_campaign($ctx, attr($draft, 'npc_campaign_id'), ...['manage' => true]);
            method($payload, 'update', ...['owner_id' => attr($campaign, 'owner_id'), 'campaign_id' => attr($campaign, 'id')]);
        } else {
            if (truth(op('Eq', attr($draft, 'mode'), 'create'))) {
                $payload['owner_id'] = attr(attr($ctx, 'user'), 'id');
            }
        }
        foreach (seq(new Bag(['spells', 'cantrips', 'spell_notes'], 'list')) as $key) {
            $payload[$key] = method(attr($draft, 'data'), 'get', $key, at(character_rules__defaults(attr(attr($ctx, 'user'), 'id')), $key));
        }
    }
    $data = character_rules__clean($payload, attr(attr($ctx, 'user'), 'id'), rule_catalog__load_catalog(attr($ctx, 'db')));
    $data['deity'] = deities__choose_deity(at($data, 'deity'), method(rule_catalog__load_catalog(attr($ctx, 'db')), 'get', 'deities', mapping([])), method(attr($draft, 'data'), 'get', 'deity', ''));
    return new Bag([$form, $data], 'list');
}

function character_wizard__save($draft_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $draft = character_wizard__get_draft($ctx, $draft_id, true);
    [$form, $data] = character_wizard__saved_form($ctx, $draft);
    [$draft->data, $draft->step, $draft->updated_at] = new Bag([$data, ((truth($_v = security__integer($form, 'step', 0, pk_max(setting('pf1_data_STEPS'))))) ? $_v : pk_next(pk_iter(setting('pf1_data_STEPS')))), pk_utcnow()], 'list');
    pk_commit($db);
    return mapping([['version', attr($draft, 'version')], ['computed', character_rules__calculate($data, character_wizard__roll_history($db, attr($draft, 'id')), rule_catalog__load_catalog($db))]]);
}

function character_wizard__buy_weapons($draft_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $draft = character_wizard__get_draft($ctx, $draft_id, true);
    $form = security__read_form($ctx);
    if (truth(attr($draft, 'finalized_at'))) {
        throw pk_HTTPException(409, 'This draft has already been finalized.');
    }
    if (truth(op('NotEq', security__integer($form, 'version', 1, op('Sub', op('Pow', 2, 31), 1)), attr($draft, 'version')))) {
        throw pk_HTTPException(409, 'This draft changed or the purchase was already saved. Reload to check inventory before buying again.');
    }
    try {
        $cart = pk_json_loads(pk_str(method($form, 'get', 'payload', '')));
    } catch (ValueError|TypeError|JsonException|OutOfBoundsException $_error) {
        throw pk_HTTPException(422, 'The weapon selection could not be read.');
    }
    if (truth(((truth($_v = !truth(pk_isinstance($cart, 'dict')))) ? $_v : op('Sub', pk_set($cart), new Bag(['quantities', 'prices'], 'set'))))) {
        throw pk_HTTPException(422, 'Choose weapon quantities and optional agreed prices.');
    }
    [$quantities, $prices] = new Bag([method($cart, 'get', 'quantities'), method($cart, 'get', 'prices', mapping([]))], 'list');
    if (truth(((truth($_v = !truth(pk_isinstance($quantities, 'dict')))) ? $_v : ((truth($_v = !truth($quantities))) ? $_v : ((truth($_v = !truth(pk_isinstance($prices, 'dict')))) ? $_v : op('Sub', pk_set($prices), pk_set($quantities))))))) {
        throw pk_HTTPException(422, 'Select at least one weapon or ammunition entry.');
    }
    $prices = (function() use (&$prices) { $_out = new Bag([], 'map'); foreach (seq(method($prices, 'items')) as [$key, $value]) { $_out[$key] = character_rules__bounded_int($value, 0, 100000000, 'Agreed weapon price'); } return $_out; })();
    $catalog_record = method($db, 'scalar', method(method(pk_select(model('RuleCatalog')), 'where', op('Eq', attr(model('RuleCatalog'), 'id'), 1)), 'with_for_update'));
    if (truth(op('NotEq', security__integer($form, 'catalog_version', 0, op('Sub', op('Pow', 2, 31), 1)), (truth($catalog_record) ? attr($catalog_record, 'version') : 0)))) {
        throw pk_HTTPException(409, 'Equipment prices or rules changed. Reload the wizard before buying.');
    }
    $catalog = rule_catalog__load_catalog($db);
    $entries = rule_catalog__equipment($catalog);
    $data = character_rules__clean(attr($draft, 'data'), attr(attr($ctx, 'user'), 'id'), $catalog);
    $rolls = character_wizard__roll_history($db, attr($draft, 'id'));
    if (truth(op('Eq', at($data, 'wealth_method'), 'rolled'))) {
        $roll = method($rolls, 'get', at($data, 'wealth_roll'));
        if (truth(((truth($_v = !truth($roll))) ? $_v : ((truth($_v = op('NotEq', at($roll, 'purpose'), 'wealth'))) ? $_v : ((truth($_v = op('NotEq', method(at($roll, 'result'), 'get', 'class_id'), at($data, 'class_id')))) ? $_v : op('NotEq', pk_len(method(at($roll, 'result'), 'get', 'dice', new Bag([], 'list'))), at(class_catalog__creation_class($catalog, at($data, 'class_id')), 'wealth_dice'))))))) {
            throw pk_HTTPException(422, 'Roll starting wealth for the selected class before buying equipment.');
        }
    }
    foreach (seq(method($quantities, 'items')) as [$key, $quantity]) {
        $item = method($entries, 'get', $key, mapping([]));
        if (truth(((truth($_v = !truth($item))) ? $_v : ((truth($_v = !truth(armor__purchasable($item)))) ? $_v : !truth(method($item, 'get', 'enabled', true)))))) {
            throw pk_HTTPException(422, 'Choose available weapons, armor, shields, or armor extras from the catalog.');
        }
        $quantity = character_rules__bounded_int($quantity, 1, 100, 'Weapon quantity');
        at($data, 'equipment')[$key] = character_rules__bounded_int(op('Add', method(at($data, 'equipment'), 'get', $key, 0), $quantity), 1, 100, 'Total equipment quantity');
        if (truth((at($item, 'cost') === null))) {
            $previous_price = method(at($data, 'equipment_prices'), 'get', $key);
            if (truth(((truth($_v = ($previous_price !== null))) ? op('Gt', method(method(attr($draft, 'data'), 'get', 'equipment', mapping([])), 'get', $key, 0), 0) : $_v))) {
                if (truth(((truth($_v = op('In', $key, $prices))) ? op('NotEq', at($prices, $key), $previous_price) : $_v))) {
                    throw pk_HTTPException(422, 'Use the existing agreed unit price for this item.');
                }
            } else {
                if (truth(op('NotIn', $key, $prices))) {
                    throw pk_HTTPException(422, ('Enter the agreed unit price for ' . fmt(at($item, 'name'), null) . '.'));
                } else {
                    at($data, 'equipment_prices')[$key] = character_rules__bounded_int(at($prices, $key), 0, 100000000, 'Agreed weapon price');
                }
            }
        } else {
            if (truth(op('In', $key, $prices))) {
                throw pk_HTTPException(422, 'Published equipment prices are calculated by the server.');
            }
        }
    }
    $computed = character_rules__calculate($data, $rolls, $catalog);
    if (truth(op('Lt', at($computed, 'remaining_cp'), 0))) {
        throw pk_HTTPException(422, 'This equipment exceeds the character’s remaining treasure. Reduce quantities or adjust starting wealth.');
    }
    [$draft->data, $draft->updated_at] = new Bag([$data, pk_utcnow()], 'list');
    security__audit($db, attr($ctx, 'user'), 'character.weapons_added', ('Added ' . fmt(pk_sum(method($quantities, 'values')), null) . ' equipment units to a character draft.'));
    pk_commit($db);
    return mapping([['version', attr($draft, 'version')], ['data', $data], ['computed', $computed]]);
}

function character_wizard__roll($draft_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $draft = character_wizard__get_draft($ctx, $draft_id, true);
    if (truth(attr($draft, 'finalized_at'))) {
        throw pk_HTTPException(409, 'This draft has already been finalized.');
    }
    $form = security__read_form($ctx);
    $key = pk_str(method($form, 'get', 'request_id', ''));
    if (truth(!truth(pk_re_fullmatch('[a-f0-9]{32}', $key)))) {
        throw pk_HTTPException(422, 'Enter a valid roll request identifier.');
    }
    $existing = method($db, 'scalar', method(pk_select(model('DiceRoll')), 'where', op('Eq', attr(model('DiceRoll'), 'draft_id'), attr($draft, 'id')), op('Eq', attr(model('DiceRoll'), 'request_id'), $key)));
    if (truth($existing)) {
        return mapping([['id', attr($existing, 'id')], ['purpose', attr($existing, 'purpose')], ['result', attr($existing, 'result')]]);
    }
    security__throttle('wizard-dice', pk_str(attr(attr($ctx, 'user'), 'id')), 120, 15);
    $purpose = pk_str(method($form, 'get', 'purpose', 'free'));
    if (truth(op('Eq', $purpose, 'ability'))) {
        $method = pk_str(method($form, 'get', 'method', 'standard'));
        if (truth(op('NotIn', $method, new Bag(['standard', 'classic', 'heroic'], 'set')))) {
            throw pk_HTTPException(422, 'Choose a supported rolling method.');
        }
        $groups = new Bag([], 'list');
        foreach (seq(pk_range(6)) as $_) {
            $dice = (function() use (&$method) { $_out = new Bag([], 'list'); foreach (seq(pk_range(at(mapping([['standard', 4], ['classic', 3], ['heroic', 2]]), $method))) as $_) { $_out[] = op('Add', pk_secrets_randbelow(6), 1); } return $_out; })();
            $dropped = (truth(op('Eq', $method, 'standard')) ? method($dice, 'index', pk_min($dice)) : null);
            $kept = (function() use (&$dice, &$dropped) { $_out = new Bag([], 'list'); foreach (seq(pk_enumerate($dice)) as [$index, $value]) { if (!truth(op('NotEq', $index, $dropped))) continue; $_out[] = $value; } return $_out; })();
            method($groups, 'append', mapping([['dice', $dice], ['dropped', $dropped], ['total', op('Add', pk_sum($kept), (truth(op('Eq', $method, 'heroic')) ? 6 : 0))]]));
        }
        $result = mapping([['method', $method], ['groups', $groups], ['sides', 6]]);
    } else {
        if (truth(op('Eq', $purpose, 'wealth'))) {
            $class_id = pk_str(method($form, 'get', 'class_id', ''));
            if (truth(op('NotIn', $class_id, setting('pf1_data_CLASSES')))) {
                throw pk_HTTPException(422, 'Choose a class before rolling wealth.');
            }
            $wealth_dice = at(class_catalog__creation_class(rule_catalog__load_catalog($db), $class_id), 'wealth_dice');
            if (truth(!truth($wealth_dice))) {
                throw pk_HTTPException(422, 'Enter GM-approved starting wealth for this NPC class.');
            }
            $dice = (function() use (&$wealth_dice) { $_out = new Bag([], 'list'); foreach (seq(pk_range($wealth_dice)) as $_) { $_out[] = op('Add', pk_secrets_randbelow(6), 1); } return $_out; })();
            $result = mapping([['dice', $dice], ['sides', 6], ['class_id', $class_id], ['total', op('Mult', pk_sum($dice), 10)], ['gold_cp', op('Mult', pk_sum($dice), 1000)], ['modifier', 0]]);
        } else {
            if (truth(op('Eq', $purpose, 'free'))) {
                $result = character_dice__free_roll($form);
            } else {
                throw pk_HTTPException(422, 'Choose a supported roll purpose.');
            }
        }
    }
    $record = recordOf('DiceRoll', ...['id' => pk_secrets_token_hex(16), 'draft_id' => attr($draft, 'id'), 'actor_id' => attr(attr($ctx, 'user'), 'id'), 'request_id' => $key, 'purpose' => $purpose, 'result' => $result]);
    method($db, 'add', $record);
    pk_commit($db);
    return mapping([['id', attr($record, 'id')], ['purpose', $purpose], ['result', $result]]);
}

function character_wizard__finish($draft_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $draft = character_wizard__get_draft($ctx, $draft_id, true);
    $form = security__read_form($ctx);
    if (truth(attr($draft, 'finalized_at'))) {
        if (truth(!truth(attr($draft, 'completed_id')))) {
            throw pk_HTTPException(409, 'The completed character was deleted.');
        }
        security__get_character($ctx, attr($draft, 'completed_id'));
        return mapping([['location', ('/characters/' . fmt(attr($draft, 'completed_id'), null))]]);
    }
    if (truth(op('NotEq', security__integer($form, 'version', 1, op('Sub', op('Pow', 2, 31), 1)), attr($draft, 'version')))) {
        throw pk_HTTPException(409, 'This draft changed. Reload before creating the character.');
    }
    $rolls = character_wizard__roll_history($db, attr($draft, 'id'));
    $data = character_rules__clean(attr($draft, 'data'), attr(attr($ctx, 'user'), 'id'), rule_catalog__load_catalog($db));
    $computed = character_rules__calculate($data, $rolls, rule_catalog__load_catalog(attr($ctx, 'db')));
    if (truth(at($computed, 'errors'))) {
        return pk_JSONResponse(mapping([['detail', 'Complete the highlighted steps.'], ['errors', at($computed, 'errors')]]), 422);
    }
    $existing = (truth(op('Eq', attr($draft, 'mode'), 'edit')) ? security__get_character($ctx, attr($draft, 'editing_id')) : null);
    if (truth(((truth($_v = $existing)) ? op('NotEq', attr($existing, 'version'), attr($draft, 'existing_version')) : $_v))) {
        throw pk_HTTPException(409, 'The character changed after this draft began. Start a fresh editing draft.');
    }
    $original = (truth($existing) ? method(((truth($_v = attr($existing, 'sheet_data'))) ? $_v : mapping([])), 'get', 'input', mapping([])) : mapping([]));
    if (truth(((truth($_v = method($original, 'get', 'favored_class'))) ? pk_any((function() use (&$data, &$original) { $_out = new Bag([], 'list'); foreach (seq(new Bag(['favored_class', 'second_favored'], 'list')) as $key) { $_out[] = op('NotEq', at($data, $key), method($original, 'get', $key, '')); } return $_out; })()) : $_v))) {
        throw pk_HTTPException(422, 'Favored classes are fixed once the character is created.');
    }
    if (truth(((truth($_v = !truth($existing))) ? ((truth($_v = op('Eq', at($data, 'race'), 'half-elf'))) ? !truth(at($data, 'second_favored')) : $_v) : $_v))) {
        return pk_JSONResponse(mapping([['detail', 'Choose two favored classes for a half-elf.'], ['errors', new Bag([mapping([['step', 4], ['message', 'Choose a second favored class.']])], 'list')]]), 422);
    }
    $data['favored_class'] = ((truth($_v = at($data, 'favored_class'))) ? $_v : at($data, 'class_id'));
    $values = workspace__character_values($ctx, mapping([['name', at($data, 'name')], ['owner_id', pk_str(at($data, 'owner_id'))], ['campaign_id', pk_str(((truth($_v = at($data, 'campaign_id'))) ? $_v : ''))], ['ancestry', at(at(setting('pf1_data_RACES'), at($data, 'race')), 'name')], ['class_name', at(class_catalog__creation_class(rule_catalog__load_catalog($db), at($data, 'class_id')), 'name')], ['level', '1'], ['notes', at($data, 'notes')]]), $existing, ...['npc_campaign_id' => attr($draft, 'npc_campaign_id')]);
    [$data['owner_id'], $data['campaign_id']] = new Bag([at($values, 'owner_id'), at($values, 'campaign_id')], 'list');
    if (truth($existing)) {
        method($db, 'refresh', $existing, ...['with_for_update' => true]);
        if (truth(op('NotEq', attr($existing, 'version'), attr($draft, 'existing_version')))) {
            throw pk_HTTPException(409, 'The character changed after this draft began. Start a fresh editing draft.');
        }
    }
    $owner = method($db, 'get', model('User'), at($values, 'owner_id'));
    $prior_treasure = (truth($existing) ? mapping([deluxe_sheet__baseline($existing, $owner), ((truth($_v = attr($existing, 'play_data'))) ? $_v : mapping([]))]) : mapping([]));
    if (truth($existing)) {
        $current = deluxe_sheet__sheet_values($existing, $owner);
        $existing->play_data = mapping([((truth($_v = attr($existing, 'play_data'))) ? $_v : mapping([])), (function() use (&$current) { $_out = new Bag([], 'map'); foreach (seq(method($current, 'items')) as [$key, $value]) { if (!truth(((truth($_v = method($key, 'startswith', new Bag(['gear.', 'weapon.', 'armor.'], 'list')))) ? $_v : ((truth($_v = ((truth($_v = method($key, 'startswith', 'spell.'))) ? method($key, 'endswith', '.list') : $_v))) ? $_v : op('Eq', $key, 'spell_notes'))))) continue; $_out[$key] = $value; } return $_out; })()]);
    }
    $old_speed = (truth(((truth($_v = $existing)) ? attr($existing, 'campaign_id') : $_v)) ? advancement__track(method($db, 'get', model('Campaign'), attr($existing, 'campaign_id'))) : 'slow');
    $character = ((truth($_v = $existing)) ? $_v : recordOf('Character', ...[...pairs($values), 'is_npc' => (attr($draft, 'npc_campaign_id') !== null)]));
    if (truth($existing)) {
        foreach (seq(method($values, 'items')) as [$key, $value]) {
            pk_setattr($character, $key, $value);
        }
    }
    advancement__preserve_xp($character, $old_speed);
    $active_rolls = pk_set();
    if (truth(op('In', at($data, 'method'), new Bag(['standard', 'classic', 'heroic'], 'set')))) {
        method($active_rolls, 'add', at($data, 'ability_roll'));
    }
    if (truth(op('Eq', at($data, 'wealth_method'), 'rolled'))) {
        method($active_rolls, 'add', at($data, 'wealth_roll'));
    }
    $selected = (function() use (&$active_rolls, &$rolls) { $_out = new Bag([], 'list'); foreach (seq(method($rolls, 'items')) as [$key, $item]) { if (!truth(op('In', $key, $active_rolls))) continue; $_out[] = $item; } return $_out; })();
    if (truth(((truth($_v = !truth($existing))) ? $_v : attr($draft, 'portrait_changed')))) {
        $character->portrait = attr($draft, 'portrait');
    }
    $draft->portrait = null;
    if (truth(((truth($_v = $existing)) ? op('In', 'deity', ((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([]))) : $_v))) {
        $character->play_data = (function() use (&$character) { $_out = new Bag([], 'map'); foreach (seq(method(attr($character, 'play_data'), 'items')) as [$key, $value]) { if (!truth(op('NotEq', $key, 'deity'))) continue; $_out[$key] = $value; } return $_out; })();
    }
    $catalog = rule_catalog__load_catalog($db);
    $overrides = method($catalog, 'get', 'classes', mapping([]));
    $snapshot = (function() use (&$catalog) { $_out = new Bag([], 'map'); foreach (seq(method($catalog, 'items')) as [$group, $entries]) { if (!truth(op('NotIn', $group, new Bag(['classes', 'equipment_index'], 'set')))) continue; $_out[$group] = $entries; } return $_out; })();
    $selected_feats = op('BitOr', (function() use (&$computed) { $_out = new Bag([], 'set'); foreach (seq(at($computed, 'feats')) as $feat) { $_out[] = at($feat, 'name'); } return $_out; })(), pk_set(at($computed, 'automatic_feats')));
    $snapshot['feats'] = (function() use (&$catalog, &$selected_feats) { $_out = new Bag([], 'map'); foreach (seq(method(at($catalog, 'feats'), 'items')) as [$name, $item]) { if (!truth(((truth($_v = op('In', $name, $selected_feats))) ? $_v : op('NotEq', method($item, 'get', 'hint'), setting('feats_REVIEW_HINT'))))) continue; $_out[$name] = $item; } return $_out; })();
    if (truth(op('In', at($data, 'class_id'), $overrides))) {
        $snapshot['classes'] = mapping([[at($data, 'class_id'), at($overrides, at($data, 'class_id'))]]);
    }
    if ($existing && truth($character->play_data)) {
        // A newer wizard choice supersedes the corresponding sheet override.
        $play = pk_dict($character->play_data);
        foreach ($data['psionics'] as $key) unset($play['psi_'.$key]);
        $character->play_data = $play;
    }
    $character->sheet_data = mapping([['schema', 1], ['catalog', $snapshot], ['input', $data], ['computed', $computed], ['rolls', $selected], ['source', setting('pf1_data_OUTLINE')]]);
    if (truth(!truth($existing))) {
        gear_backpack__seed_backpack($character, deluxe_sheet__baseline($character, $owner), rule_catalog__character_catalog($character));
    }
    method($db, 'add', $character);
    method($db, 'flush');
    treasure__record_coin_change($db, $character, attr($ctx, 'user'), (truth($existing) ? 'creation_edit' : 'starting_wealth'), $prior_treasure, mapping([deluxe_sheet__baseline($character, $owner), ((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([]))]));
    [$draft->finalized_at, $draft->completed_id, $draft->updated_at] = new Bag([pk_utcnow(), attr($character, 'id'), pk_utcnow()], 'list');
    security__audit($db, attr($ctx, 'user'), 'character.wizard_saved', (fmt((truth($existing) ? 'Updated' : 'Created'), null) . ' ' . fmt(attr($character, 'name'), null) . ' through the first-level creation wizard.'));
    pk_commit($db);
    return mapping([['location', ('/characters/' . fmt(attr($character, 'id'), null))]]);
}

function character_wizard__discard($draft_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $draft = character_wizard__get_draft($ctx, $draft_id, true);
    security__read_form($ctx);
    if (truth(attr($draft, 'finalized_at'))) {
        throw pk_HTTPException(409, 'A completed character cannot be discarded as a draft.');
    }
    $location = (truth((attr($draft, 'npc_campaign_id') !== null)) ? ('/campaigns/' . fmt(attr($draft, 'npc_campaign_id'), null) . '#npcs') : '/characters');
    method($db, 'delete', $draft);
    pk_commit($db);
    return mapping([['location', $location]]);
}

function character_wizard__draft_portrait($draft_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $draft = character_wizard__get_draft($ctx, $draft_id);
    if (truth(((truth($_v = attr($draft, 'finalized_at'))) ? attr($draft, 'completed_id') : $_v))) {
        $character = security__get_character($ctx, attr($draft, 'completed_id'));
        return portraits__image_response(attr($character, 'portrait'));
    }
    return portraits__image_response(attr($draft, 'portrait'));
}

function character_wizard__draft_portrait_upload($draft_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    character_wizard__get_draft($ctx, $draft_id);
    $content = portraits__uploaded_portrait($ctx);
    $draft = character_wizard__get_draft($ctx, $draft_id, true);
    if (truth(attr($draft, 'finalized_at'))) {
        throw pk_HTTPException(409, 'This draft has already been finalized.');
    }
    method($db, 'execute', method(method(pk_update(model('CharacterDraft')), 'where', op('Eq', attr(model('CharacterDraft'), 'id'), attr($draft, 'id'))), 'values', ...['portrait' => $content, 'portrait_changed' => true, 'updated_at' => pk_utcnow()]));
    pk_commit($db);
    return mapping([['url', ('/api/character-drafts/' . fmt(attr($draft, 'id'), null) . '/portrait?v=' . fmt(pk_secrets_token_hex(8), null))]]);
}

function character_wizard__draft_portrait_remove($draft_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $draft = character_wizard__get_draft($ctx, $draft_id, true);
    security__read_form($ctx);
    if (truth(attr($draft, 'finalized_at'))) {
        throw pk_HTTPException(409, 'This draft has already been finalized.');
    }
    method($db, 'execute', method(method(pk_update(model('CharacterDraft')), 'where', op('Eq', attr(model('CharacterDraft'), 'id'), attr($draft, 'id'))), 'values', ...['portrait' => null, 'portrait_changed' => true, 'updated_at' => pk_utcnow()]));
    pk_commit($db);
    return mapping([['url', null]]);
}
