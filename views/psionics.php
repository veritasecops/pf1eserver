<section class="ds-page" id="psionics" aria-labelledby="psionics-title">
  <h2 class="ds-bar" id="psionics-title">Psionics</h2>
  <?php foreach (pairs($c['psionic_classes']) as $id => $level):
      $profile = dataset('psionics')[$id];
      $class = setting('pf1_data_CLASSES')[$id];
      $prefix = 'psi_'.$id.'_';
  ?>
    <div class="row">
      <strong><?= escaped($class['name']) ?> · Level <?= escaped($level) ?></strong>
      <a href="<?= escaped($class['url']) ?>" target="_blank" rel="noopener noreferrer">Archives of Nethys</a>
    </div>
    <?php if ($id === 'kineticist'): ?>
      <p><a href="https://aonprd.com/KineticistElements.aspx" target="_blank" rel="noopener noreferrer">Elements and compatible blasts</a> ·
      <a href="https://aonprd.com/KineticistTalents.aspx" target="_blank" rel="noopener noreferrer">Wild talents and infusions</a></p>
    <?php endif ?>
    <p><?= escaped($profile['rule']) ?></p>
    <div class="ds-fields ds-two">
      <?= $c['control']($prefix.'count') ?>
      <?php if ($id === 'kineticist'): ?>
        <div class="ds-field">
          <span>Burn per round · <?= max(1, intdiv($level, 3)) ?></span>
          <strong data-burn-summary></strong>
          <small>Include this damage in your nonlethal total manually.</small>
        </div>
      <?php elseif (in_array($id, ['psychic','mesmerist','occultist'], true)): ?>
        <div class="ds-field"><span>Base daily limit</span>
          <strong data-psi-limit="<?= escaped($id) ?>" data-class-level="<?= escaped($level) ?>"></strong>
        </div>
      <?php endif ?>
      <?php if ($id === 'kineticist'):
          $c['kineticist'] = psionics__kineticist_inputs($c['ability_groups'][$id], $c['ability_blocks']);
      ?>
        <?php foreach (pairs($profile['fields']) as $key => $label): ?>
          <div class="ds-field">
            <span><?= escaped($c['sheet_label']($label)) ?></span>
            <div data-kinetic-summary="<?= escaped($key) ?>"></div>
          </div>
        <?php endforeach ?>
      <?php else: ?>
        <?php foreach ($profile['fields'] as $key) echo $c['control']($prefix.$key, rows: 2); ?>
      <?php endif ?>
      <?= $c['control']($prefix.'notes', rows: 2) ?>
    </div>
    <?php if ($id === 'kineticist'): ?>
      <p class="ds-record-note" data-kinetic-elements="<?= escaped(pk_json_dumps($profile['elements'])) ?>">
        Edit choices in Kineticist Abilities below. The four summaries update automatically.
      </p>
      <?php if ($c['kineticist']['extra']): ?>
        <details>
          <summary>Additional choices and wizard entries</summary>
          <div class="ds-fields ds-two">
            <?php foreach ($c['kineticist']['extra'] as $key => $_) echo $c['control']($prefix.$key, rows: 2); ?>
          </div>
        </details>
      <?php endif ?>
    <?php endif ?>
    <?php viewFile('sheet_abilities.html', ['ability_group'=>$id] + $c); ?>
  <?php endforeach ?>
</section>
