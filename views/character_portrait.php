<?php
echo '<div class="character-portrait-editor" data-portrait-editor data-endpoint="';
echo escaped(($c['portrait_endpoint'] ?? null));
echo '" data-csrf="';
echo escaped(($c['csrf'] ?? null));
echo '">
  <label class="character-portrait-picker" title="Choose Character Image">
    <img data-character-portrait ';
if (truth(($c['portrait_url'] ?? null))) {
    echo 'src="';
    echo escaped(($c['portrait_url'] ?? null));
    echo '"';
}
echo ' alt="Character portrait"';
if (truth(!truth(($c['portrait_url'] ?? null)))) {
    echo ' hidden';
}
echo '>
    <span class="character-portrait-placeholder" data-character-portrait-placeholder';
if (truth(($c['portrait_url'] ?? null))) {
    echo ' hidden';
}
echo '>';
echo escaped($c['icon']('user'));
echo '</span>
    <span class="character-portrait-edit" aria-hidden="true">';
echo escaped($c['icon']('edit'));
echo '</span>
    <input type="file" accept="image/jpeg,image/png,image/webp" aria-label="Choose Character Image">
  </label>
  <button type="button" class="text-button character-portrait-remove" data-portrait-remove';
if (truth(!truth(($c['portrait_url'] ?? null)))) {
    echo ' hidden';
}
echo '>Remove Image</button>
</div>';
