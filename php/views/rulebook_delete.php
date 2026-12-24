<?php
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '
<header class="page-header"><h1>Delete rulebook</h1></header>
<section class="card form-card">
  <h2>';
    echo escaped(viewAttr(($c['book'] ?? null), 'title'));
    echo '</h2>
  <p>This permanently removes the PDF, its cover, searchable page text, and indexing jobs from the library.</p>
  <form method="post" action="/rulebooks/';
    echo escaped(viewAttr(($c['book'] ?? null), 'id'));
    echo '/delete">
    ';
    echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
    echo '
    <input type="hidden" name="confirm" value="delete">
    <div class="row">
      <button class="button danger" type="submit">Delete PDF permanently</button>
      <a class="button" href="/rulebooks">Cancel</a>
    </div>
  </form>
</section>
';
};
viewFile('base.html', $c, $blocks);
