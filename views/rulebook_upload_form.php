<?php
$macros = viewFile('rulebook_fields.html', $c, [], true);
$c['category_choice'] = $macros['category_choice'];
$c['role_choices'] = $macros['role_choices'];
echo '
<form method="post" action="/rulebooks/upload" enctype="multipart/form-data" class="';
if (truth(($c['modal'] ?? null))) {
    echo 'rulebook-upload-form';
} else {
    echo 'card form-card';
}
echo '" data-rulebook-upload>
  ';
echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
echo '
  ';
if (truth(((truth($_v = ($c['modal'] ?? null))) ? $_v : ($c['return_to_library'] ?? null)))) {
    echo '<input type="hidden" name="return_to" value="library">';
}
echo '
  <label class="field"><span>Title</span><input name="title" value="';
echo escaped(viewFilter('default', ($c['book_title'] ?? null), ''));
echo '" maxlength="150" required';
if (truth(($c['modal'] ?? null))) {
    echo ' autofocus';
}
echo '></label>
  ';
echo escaped($c['category_choice'](viewFilter('default', ($c['upload_category'] ?? null), null), required: true));
echo '
  ';
echo escaped($c['role_choices'](viewFilter('default', ($c['selected_roles'] ?? null), pk_list([]))));
echo '
  <label class="field rulebook-drop-zone" data-rulebook-drop>
    <span>PDF file</span>
    <span>Drop a PDF here or browse for a file.</span>
    <input type="file" name="pdf" accept=".pdf,application/pdf" required aria-describedby="rulebook-file-hint rulebook-file-status">
    <span class="secondary-text" id="rulebook-file-hint">Up to 500 MB. The front cover becomes the thumbnail.</span>
    <span id="rulebook-file-status" data-rulebook-file-status aria-live="polite"></span>
  </label>
  <div class="pdf-transfer" data-transfer hidden>
    <div class="row"><strong class="grow" data-amount></strong><strong data-percent></strong></div>
    <progress aria-label="PDF upload" max="100" value="0"></progress>
    <div role="status" data-transfer-status></div>
  </div>

  <div class="row">
    <button class="button primary" type="submit">Upload PDF</button>
    <button class="button danger" type="button" data-stop-upload hidden>Cancel upload</button>
    ';
if (truth(($c['modal'] ?? null))) {
    echo '<button class="button" type="button" data-rulebook-cancel>Cancel</button>';
}
echo '
  </div>
</form>';
