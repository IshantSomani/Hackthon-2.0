<details class="editor <?= $isTrack ? 'is-track' : '' ?> <?= $id ? '' : 'add' ?>" id="<?= admin_escape($editor) ?>" <?= $retry ? 'open' : '' ?>>
  <summary>
    <?php if (!$id): ?>
      <?= admin_icon('Plus') ?>
      <strong>Add <?= $isTrack ? 'a track' : 'a problem statement' ?></strong>
    <?php else: ?>
      <strong>
        <small><?= admin_escape($isTrack ? $item['category'] . ' · ' . $problemCount . ($problemCount === 1 ? ' problem' : ' problems') : $item['ps_no']) ?></small>
        <?= admin_escape($isTrack ? $item['name'] : $item['title']) ?>
      </strong>
      <?php if ($notice === $editor): ?><span role="status">Saved</span><?php endif; ?>
      <span class="badge <?= $item['is_active'] ? 'good' : '' ?>"><?= $item['is_active'] ? 'Published' : 'Hidden' ?></span>
      <span class="chevron"><?= admin_icon('ChevronDown') ?></span>
    <?php endif; ?>
  </summary>
  <form method="post" action="admin/challenges">
    <?= admin_token() ?>
    <input type="hidden" name="editor" value="<?= admin_escape($editor) ?>">
    <input type="hidden" name="kind" value="<?= $kind ?>">
    <input type="hidden" name="id" value="<?= $id ?>">
    <?php if ($isTrack): ?>
      <label>Track name
        <input name="name" maxlength="120" placeholder="e.g. Smart Farming" required value="<?= admin_escape($values['name'] ?? '') ?>">
      </label>
      <label>Category
        <select name="category">
          <?php foreach (['Software', 'Hardware'] as $category): ?>
            <option <?= ($values['category'] ?? '') === $category ? 'selected' : '' ?>><?= $category ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Track slug <?= $id ? '(fixed)' : '' ?>
        <input name="slug" required maxlength="80" placeholder="e.g. ai-ml" <?= $id ? 'readonly' : '' ?> value="<?= admin_escape($id ? $slug : ($values['slug'] ?? '')) ?>">
      </label>
    <?php else: ?>
      <input type="hidden" name="slug" value="<?= admin_escape($slug) ?>">
      <label>Problem code <?= $id ? '(fixed)' : '' ?>
        <input name="ps_no" maxlength="50" placeholder="e.g. AI-01" required <?= $id ? 'readonly' : '' ?> value="<?= admin_escape($id ? $item['ps_no'] : ($values['ps_no'] ?? '')) ?>">
      </label>
      <label class="wide">Problem title
        <input name="title" maxlength="255" placeholder="e.g. Voice assistant for clinics" required value="<?= admin_escape($values['title'] ?? '') ?>">
      </label>
    <?php endif; ?>
    <label>Display order
      <input name="sort_order" type="number" inputmode="numeric" min="0" max="99999" placeholder="e.g. 1" required value="<?= admin_escape($values['sort_order'] ?? 0) ?>">
    </label>
    <label class="wide"><?= $isTrack ? 'Track summary' : 'Task description' ?>
      <?php $textField = $isTrack ? 'summary' : 'description'; ?>
      <textarea name="<?= $textField ?>" rows="4" placeholder="<?= $isTrack ? 'Describe the track in 1–2 sentences' : 'Describe the problem and the prototype you expect' ?>" <?= $isTrack ? 'required maxlength="4000"' : 'maxlength="16000"' ?>><?= admin_escape($values[$textField] ?? '') ?></textarea>
    </label>
    <label class="check wide"><input type="checkbox" name="is_active" value="1" <?= $published ? 'checked' : '' ?>> Published</label>
    <button type="submit" class="primary wide">Save <?= $isTrack ? 'track' : 'problem statement' ?></button>
  </form>
</details>
