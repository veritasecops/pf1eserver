<?php

function psionics__classes($levels) {
    $eligible = [];
    foreach (pairs($levels) as $id => $level) {
        if ($level > 0 && isset(dataset('psionics')[$id])) $eligible[$id] = $level;
    }
    return $eligible;
}

function psionics__choices($id, $input) {
    if (!pk_isinstance($input, 'dict')) throw pk_HTTPException(422, 'Invalid Psionics choices.');
    $choices = mapping([]);
    foreach (pairs(dataset('psionics')[$id]['fields'] ?? []) as $key => $label) {
        $value = $input[$id.'_'.$key] ?? '';
        if (!is_string($value) || mb_strlen($value) > 1000) {
            throw pk_HTTPException(422, "$label must be text of at most 1,000 characters.");
        }
        $choices[$id.'_'.$key] = trim($value);
    }
    return $choices;
}

function psionics__fields($levels) {
    $fields = [];
    foreach (psionics__classes($levels) as $id => $level) {
        $profile = dataset('psionics')[$id];
        $prefix = 'psi_'.$id.'_';
        foreach (pairs($profile['fields']) as $key => $label) {
            $fields[$prefix.$key] = new Bag(['label'=>$label, 'kind'=>'textarea', 'maximum'=>1000]);
        }
        $fields[$prefix.'count'] = new Bag(['label'=>$profile['counter'], 'kind'=>'number', 'maximum'=>6]);
        $fields[$prefix.'notes'] = new Bag(['label'=>'Current effects and notes', 'kind'=>'textarea', 'maximum'=>3000]);
    }
    return $fields;
}

// Split only the displayed rows. Editing, ownership and feat exclusion use the full list.
function psionics__ability_groups($blocks, $classes) {
    $groups = ['class' => []];
    foreach ($classes as $id) $groups[$id] = [];
    foreach ($blocks['class'] ?? [] as $row) {
        $source = $blocks['catalog_entries'][$row[0]]['class_id'] ?? null;
        $groups[isset($groups[$source]) ? $source : 'class'][] = $row;
    }
    return $groups;
}

// Keep the existing wizard/sheet fields as inputs for abilities with no choice slot.
function psionics__kineticist_inputs($rows, $blocks) {
    $fields = [
        'kineticist:elemental focus' => 'element',
        'kineticist:kinetic blast' => 'blast',
        'kineticist:infusion' => 'infusions',
        'kineticist:utility wild talent' => 'talents',
        'kineticist:expanded element' => 'expanded',
    ];
    $sources = $inputs = [];
    $extra = array_fill_keys(seq(dataset('psionics')['kineticist']['fields']), true);
    foreach ($rows as [$name]) {
        $id = $blocks['catalog_entries'][$name]['id'] ?? '';
        $key = $fields[$id] ?? null;
        if (!$key) continue;
        $sources[$name] = $key;
        if (isset($extra[$key]) && !isset($blocks['editable'][$name])) {
            $inputs[$name] = $key;
            unset($extra[$key]);
        }
    }
    return compact('sources', 'inputs', 'extra');
}
