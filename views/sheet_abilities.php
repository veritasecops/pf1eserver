<?php
$group = $c['ability_group'];
$rows = $c['ability_groups'][$group];
$ordinary = $group === 'class';
$title = $ordinary ? 'Class Abilities' : setting('pf1_data_CLASSES')[$group]['name'].' Abilities';
$heading = $group.'-abilities-title';
$editors = $c['ability_blocks']['editable'] ?? [];
$entries = $c['ability_blocks']['catalog_entries'] ?? [];
$kineticist = $group === 'kineticist' ? ($c['kineticist'] ?? []) : [];
$choices = !empty($kineticist['inputs']);
$actions = false;
foreach ($rows as [$name]) {
    $choices = $choices || isset($editors[$name]);
    $actions = $actions || isset($entries[$name]);
}
?>
<section class="ds-ability-block" aria-labelledby="<?= escaped($heading) ?>">
  <div class="ds-class-ability-heading">
    <h3 id="<?= escaped($heading) ?>" tabindex="-1"><?= escaped($title) ?></h3>
    <?php if (isset($c['ability_blocks']['catalog_entries'])): ?>
      <button class="button small" type="button" data-add-class-ability="<?= escaped($group) ?>"
              aria-haspopup="dialog" aria-controls="sheet-class-ability-picker">Add <?= $ordinary ? 'Class' : escaped(setting('pf1_data_CLASSES')[$group]['name']) ?> Ability</button>
    <?php endif ?>
  </div>
  <p class="error" data-ability-update-error role="alert" hidden></p>
  <?php if ($rows): ?>
    <div class="ds-table-scroll" tabindex="0" role="region" aria-labelledby="<?= escaped($heading) ?>">
      <table class="ds-table ds-ability-table ds-class-abilities" aria-labelledby="<?= escaped($heading) ?>">
        <thead><tr><th scope="col">Ability</th>
          <?php if ($choices): ?><th scope="col">Choice</th><?php endif ?>
          <?php if ($actions): ?><th scope="col" class="ds-ability-actions">Actions</th><?php endif ?>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as [$name, $url]):
            $editor = $editors[$name] ?? null;
            $label = $c['sheet_label']($editor['label'] ?? $name);
        ?>
          <tr<?php if (isset($kineticist['sources'][$name])): ?> data-kinetic-source="<?= escaped($kineticist['sources'][$name]) ?>"<?php endif ?>>
            <th scope="row">
              <?php if ($url): ?>
                <a class="ds-feature-link" href="<?= escaped($url) ?>" target="_blank" rel="noopener noreferrer"><?= escaped($label) ?></a>
                <?= escaped($c['source_note']($url)) ?>
              <?php else: ?>
                <?= escaped($label) ?>
              <?php endif ?>
            </th>
            <?php if ($choices): ?>
              <td>
                <?php if ($editor): ?>
                  <textarea rows="2" maxlength="150" aria-label="<?= escaped($label) ?> Choice"
                    data-class-ability-input="<?= escaped($editor['row']) ?>"
                    data-ability-label="<?= escaped($editor['label']) ?>"><?= escaped($editor['choice']) ?></textarea>
                <?php elseif (isset($kineticist['inputs'][$name])): ?>
                  <?= $c['control']('psi_kineticist_'.$kineticist['inputs'][$name], bare: true, rows: 2) ?>
                <?php endif ?>
              </td>
            <?php endif ?>
            <?php if ($actions): ?>
              <td class="ds-ability-actions">
                <?php if (isset($entries[$name])): ?>
                  <button class="button small" type="button" data-remove-class-ability="<?= escaped($entries[$name]['id']) ?>"
                    aria-label="Remove <?= escaped($label) ?>">Remove</button>
                <?php endif ?>
              </td>
            <?php endif ?>
          </tr>
        <?php endforeach ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="ds-record-note">No abilities recorded.</p>
  <?php endif ?>
</section>
