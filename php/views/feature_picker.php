<?php
echo '<dialog id="sheet-feature-picker" class="pw-weapon-picker" aria-labelledby="sheet-feature-title" data-endpoint="/characters/';
echo escaped(viewAttr(($c['character'] ?? null), 'id'));
echo '/features">
  <form class="pw-weapon-picker-form" id="sheet-feature-form">
    <header class="pw-weapon-picker-heading">
      <div><h2 id="sheet-feature-title">Add Feat</h2><p>Choose a feat your character qualifies for at their current level.</p></div>
      <button type="button" class="icon-button" data-feature-close aria-label="Close Feat Picker">×</button>
    </header>
    <div class="pw-weapon-filters">
      <label>Search By Name<input type="search" data-feature-search autocomplete="off" autofocus></label>
    </div>
    <p class="pw-weapon-result-count" data-feature-status role="status"></p>
    <div class="pw-weapon-results">
      <table><thead><tr><th scope="col">Name And Reference</th><th scope="col">Select</th></tr></thead><tbody data-feature-results></tbody></table>
      <button class="button" type="button" data-feature-more hidden>Show More</button>
    </div>
    <div class="card-body stack">
      <p data-feature-selection>No entry selected.</p>
      <label class="field" data-feature-target hidden><span>Additional Selection</span><select name="target" disabled></select></label>
      <p class="error" data-feature-error role="alert" hidden></p>
      <div class="row"><button class="button primary" type="submit" disabled>Add To Sheet</button><button class="button" type="button" data-feature-close>Cancel</button></div>
    </div>
  </form>
</dialog>';
