<?php
echo '<form method="post" action="/rulebooks/';
echo escaped(viewAttr(($c['book'] ?? null), 'id'));
echo '/reindex" class="row">
  ';
echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
echo '
  ';
if (truth((($c['reader_return_page'] ?? null) !== null))) {
    echo '<input type="hidden" name="reader_page" value="';
    echo escaped(($c['reader_return_page'] ?? null));
    echo '">';
}
echo '
  <label class="checkbox"><input type="checkbox" name="force_ocr"> OCR every page</label>
  <button class="button" type="submit"';
if (truth(((truth($_v = ($c['index'] ?? null))) ? (op('Eq', viewAttr(($c['index'] ?? null), 'status'), 'indexing')) : $_v))) {
    echo ' disabled';
}
echo '>';
echo escaped((truth(((truth($_v = ($c['index'] ?? null))) ? (op('In', viewAttr(($c['index'] ?? null), 'status'), pk_list(['failed', 'partial']))) : $_v)) ? 'Retry indexing' : 'Reindex'));
echo '</button>
</form>';
