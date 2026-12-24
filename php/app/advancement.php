<?php

function advancement__track($campaign) {
    return (truth($campaign) ? attr($campaign, 'xp_speed') : 'slow');
}

function advancement__level_for($xp, $speed) {
    return pk_bisect_right(at(setting('advancement_XP_TRACKS'), $speed), $xp);
}

function advancement__saved_xp($character, $speed) {
    $raw = method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'experience');
    try {
        $xp = pk_Decimal(pk_str($raw));
        if (truth(((truth($_v = method($xp, 'is_finite'))) ? ((truth($_v = op('LtE', 0, $xp) && op('LtE', $xp, 1000000000))) ? op('Eq', $xp, method($xp, 'to_integral_value')) : $_v) : $_v))) {
            return pk_int($xp);
        }
    } catch (ValueError|TypeError|JsonException|OutOfBoundsException $_error) {
    }
    $thresholds = at(setting('advancement_XP_TRACKS'), $speed);
    return at($thresholds, op('Sub', pk_min(pk_max(attr($character, 'level'), 1), pk_len($thresholds)), 1));
}

function advancement__apply_advancement($values, $speed) {
    $xp = pk_int(pk_Decimal(((truth($_v = at($values, 'experience'))) ? $_v : '0')));
    $level = pk_int(at($values, 'level'));
    $thresholds = at(setting('advancement_XP_TRACKS'), $speed);
    method($values, 'update', ...['experience' => pk_str($xp), 'next_level' => (truth(op('Lt', $level, pk_len($thresholds))) ? pk_str(at($thresholds, $level)) : '')]);
}

function advancement__preserve_xp($character, $old_speed) {
    $xp = advancement__saved_xp($character, $old_speed);
    $character->play_data = mapping([((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), ['experience', pk_str($xp)]]);
}

function advancement__remove_campaign_characters($db, $campaign, $owner_id = null) {
    $query = method(pk_select(model('Character')), 'where', op('Eq', attr(model('Character'), 'campaign_id'), attr($campaign, 'id')));
    if (truth(($owner_id !== null))) {
        $query = method($query, 'where', op('Eq', attr(model('Character'), 'owner_id'), $owner_id), method(attr(model('Character'), 'is_npc'), 'is_', false));
    }
    foreach (seq(method($db, 'scalars', method(method($query, 'order_by', attr(model('Character'), 'id')), 'with_for_update'))) as $character) {
        if (truth(attr($character, 'is_npc'))) {
            method($db, 'delete', $character);
            continue;
        }
        advancement__preserve_xp($character, attr($campaign, 'xp_speed'));
        $character->campaign_id = null;
    }
}

function advancement__eligible($character, $campaign) {
    return op('Gt', advancement__level_for(advancement__saved_xp($character, advancement__track($campaign)), advancement__track($campaign)), attr($character, 'level'));
}
