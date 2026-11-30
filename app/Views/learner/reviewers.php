<?php /** @var array $subjects */ ?>
<section class="page-head">
  <div>
    <h1>Reviewer Library</h1>
    <p class="lead">Download reviewers while online, then open them anytime — even offline — in your PDF reader.</p>
  </div>
</section>

<div data-library>
  <section class="card">
    <div class="progress-summary">
      <div class="progress-line">
        <span class="label">My progress</span>
        <strong data-lib-count aria-live="polite">— of — completed</strong>
      </div>
      <progress max="1" value="0" data-lib-progress aria-label="Reviewers completed"></progress>
    </div>

    <form class="filters lib-filters" data-lib-filters role="search" aria-label="Filter reviewers">
      <div class="field">
        <label for="lib-q">Search title</label>
        <input id="lib-q" type="search" name="q" maxlength="100" placeholder="e.g. Quadratic">
      </div>
      <div class="field">
        <label for="lib-subject">Subject</label>
        <select id="lib-subject" name="subject_id">
          <option value="">All subjects</option>
          <?php foreach ($subjects as $s): ?><option value="<?= e($s['subject_id']) ?>"><?= e($s['subject_name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="lib-quarter">Quarter</label>
        <select id="lib-quarter" name="quarter">
          <option value="">All quarters</option>
          <?php for ($q = 1; $q <= 4; $q++): ?><option value="<?= $q ?>">Quarter <?= $q ?></option><?php endfor; ?>
        </select>
      </div>
      <div class="field">
        <label for="lib-completion">Status</label>
        <select id="lib-completion" name="completion">
          <option value="all">All</option><option value="pending">Not yet completed</option><option value="completed">Completed</option>
        </select>
      </div>
      <div><button type="reset" class="btn btn-ghost">Clear filters</button></div>
    </form>
    <p class="hint">“Mark completed” is just your own checklist — it isn't graded.</p>
  </section>

  <p class="sr-only" aria-live="polite" data-lib-live></p>
  <h2 class="sr-only">Reviewers</h2>
  <div data-lib-body></div>
</div>
