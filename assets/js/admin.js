const reveal = document.querySelector('#show-password');
if (reveal) {
  const password = document.querySelector('#admin-password');
  const eye = reveal.querySelector('use');
  const sprite = eye.getAttribute('href').split('#')[0];
  reveal.hidden = false;
  reveal.addEventListener('click', () => {
    const visible = password.type === 'text';
    password.type = visible ? 'password' : 'text';
    reveal.setAttribute('aria-label', visible ? 'Show password' : 'Hide password');
    eye.setAttribute('href', sprite + (visible ? '#EyeOn' : '#EyeOff'));
  });
}

const search = document.querySelector('#team-search');
if (search) {
  const normalize = value => value.trim().replace(/\s+/g, ' ').toLowerCase();
  const teams = Array.from(document.querySelectorAll('.team'), team => ({
    team,
    summary: normalize(team.querySelector('.team-name').textContent + ' ' + team.querySelector('.reference').textContent),
    hint: team.querySelector('.search-match'),
    members: Array.from(team.querySelectorAll('.people li'), card => ({
      role: card.dataset.role,
      name: card.querySelector('strong').textContent.trim(),
      phone: card.querySelector('a[href^="tel:"]')?.textContent.replace(/\D/g, '') || '',
    })),
  }));

  const exportsForm = document.querySelector('#team-exports');
  const exportButtons = exportsForm.querySelectorAll('button[type="submit"]');
  const panel = document.querySelector('#team-filters');
  const toggle = document.querySelector('#show-filters');
  const toggleCount = toggle.querySelector('.filter-count');
  const steps = Array.from(document.querySelectorAll('.step-filter'));
  let step = '';
  const filters = Array.from(panel.querySelectorAll('select'));
  const clear = document.querySelector('#clear-filters');
  const sort = new Intl.Collator('en', { numeric: true, sensitivity: 'base' });

  // Build the two variable lists from the registrations currently on screen.
  for (const key of ['payment', 'problem']) {
    const select = document.querySelector('#filter-' + key);
    const values = new Set(teams.map(({ team }) => team.dataset[key]));
    for (const value of Array.from(values).sort(sort.compare)) {
      if (!value) continue;
      const label = key === 'payment'
        ? value.replaceAll('_', ' ').replace(/^./, c => c.toUpperCase())
        : value;
      select.add(new Option(label, value));
    }
  }

  function filterTeams() {
    const query = normalize(search.value);
    // Keep digits in team names and registration IDs separate from phone searches.
    let digits = /^\+?[\d ().-]+$/.test(query) ? query.replace(/\D/g, '') : '';
    if (/^91\d{10}$/.test(digits)) digits = digits.slice(2);

    const active = filters.filter(filter => filter.value !== '');
    const filtering = query !== '' || active.length > 0 || step !== '';
    clear.hidden = !filtering;
    toggleCount.hidden = active.length === 0;
    toggleCount.textContent = active.length;
    for (const button of steps) button.setAttribute('aria-pressed', String(button.dataset.step === step));
    const visibleIds = [];
    for (const { team, summary, members, hint } of teams) {
      const matches = query ? members.filter(member =>
        normalize(member.name).includes(query) || (digits && member.phone.includes(digits))
      ) : [];
      const passesFilters = (!step || team.dataset.step === step) && active.every(filter => team.dataset[filter.dataset.filter] === filter.value);
      team.hidden = !passesFilters || (!summary.includes(query) && matches.length === 0);
      hint.hidden = matches.length === 0;
      hint.textContent = matches.map(member => member.role + ' - ' + member.name).join(' / ');
      if (!team.hidden) visibleIds.push(team.dataset.teamId);
    }
    const count = visibleIds.length;
    exportsForm.elements.team_ids.value = visibleIds.join(',');
    for (const button of exportButtons) button.disabled = count === 0;
    document.querySelector('#team-count').textContent = filtering
      ? count + ' of ' + teams.length + ' teams'
      : count + ' teams';
    document.querySelector('#no-results').hidden = count > 0;
  }

  toggle.hidden = false;
  toggle.addEventListener('click', () => {
    panel.hidden = !panel.hidden;
    toggle.setAttribute('aria-expanded', String(!panel.hidden));
  });
  panel.addEventListener('change', filterTeams);
  for (const button of steps) {
    button.addEventListener('click', () => {
      step = step === button.dataset.step ? '' : button.dataset.step;
      filterTeams();
    });
  }
  clear.addEventListener('click', () => {
    search.value = '';
    step = '';
    for (const filter of filters) filter.value = '';
    filterTeams();
    search.focus();
  });
  search.hidden = false;
  search.addEventListener('input', filterTeams);
  filterTeams();
}

// Search and one checkbox filter for a simple list: rate limits, and a judge's teams.
const listSearch = document.querySelector('#list-search');
if (listSearch) {
  const list = document.querySelector('[data-list]');
  const items = Array.from(list.querySelectorAll('[data-item]'));
  const filters = Array.from(document.querySelectorAll('[data-filter]'));
  const sortBy = document.querySelector('#list-sort');
  const found = document.querySelector('.list-found');
  const collator = new Intl.Collator('en', { numeric: true, sensitivity: 'base' });
  const linkIn = item => item.matches('a') ? item : item.querySelector('a');
  // "ai01" finds "AI-01".
  const plain = text => text.toLowerCase().replace(/[-_]/g, '');
  const text = new Map(items.map(item => [item, plain(item.dataset.search || item.textContent)]));

  const chosen = () => Object.fromEntries(filters.filter(f => f.type !== 'radio' || f.checked).map(f => [f.name, f.value]));
  const choose = values => {
    for (const filter of filters) {
      const value = values[filter.name] || '';
      if (filter.type === 'radio') filter.checked = filter.value === value;
      else filter.value = Array.from(filter.options).some(o => o.value === value) ? value : '';
    }
  };

  // The judging panel reloads for each team, so its search, filters and sorting last for the visit.
  const memory = list.dataset.list;
  if (memory) {
    try {
      const kept = JSON.parse(sessionStorage.getItem(memory)) || {};
      listSearch.value = kept.query || '';
      choose(kept.filters || {});
      sortBy.value = kept.sort || '';
    } catch { /* Start fresh. */ }
    addEventListener('pagehide', () => {
      try {
        sessionStorage.setItem(memory, JSON.stringify({ query: listSearch.value, filters: chosen(), sort: sortBy.value }));
      } catch { /* Private browsing: nothing to keep. */ }
    });
  }

  // Moving between teams follows the list as the judge has filtered and sorted it.
  const linkTeams = () => {
    const current = items.find(item => item.hasAttribute('aria-current'));
    const nextTeam = document.querySelector('#next-team');
    if (!current) return;
    const order = Array.from(list.querySelectorAll('[data-item]'));
    const at = order.indexOf(current);
    const after = order.slice(at + 1).filter(item => !item.hidden);
    const before = order.slice(0, at).filter(item => !item.hidden);
    for (const [id, name, item] of [['prev', 'Previous', before.at(-1)], ['next', 'Next', after[0]]]) {
      const link = document.querySelector('#team-' + id);
      link.hidden = false;
      link.ariaLabel = item ? `${name} team: ${item.dataset.name}` : `No ${name.toLowerCase()} team`;
      if (item) link.href = item.href;
      else link.removeAttribute('href');
    }
    const next = [...after, ...before].find(item => item.dataset.status === 'left');
    if (nextTeam) nextTeam.value = next ? new URL(next.href).searchParams.get('team') : '';
    const nextLink = document.querySelector('[data-next]');
    if (nextLink && next) nextLink.href = next.href;
  };

  const update = () => {
    const words = plain(listSearch.value).split(/\s+/).filter(Boolean);
    const wanted = Object.entries(chosen()).filter(([, value]) => value);
    let count = 0;
    for (const item of items) {
      item.hidden = !words.every(word => text.get(item).includes(word)) || !wanted.every(([name, value]) => item.dataset[name] === value);
      if (!item.hidden) count++;
    }
    document.querySelector('#list-empty').hidden = count > 0;
    found.hidden = !words.length && !wanted.length;
    document.querySelector('#list-count').textContent = found.hidden ? '' : `${count} of ${items.length} shown`;
    linkTeams();
  };

  const sort = () => {
    const key = sortBy.value;
    const sorted = Array.from(items);
    if (key.endsWith('score')) {
      const direction = key === 'score' ? -1 : 1;
      // Teams without a score stay last either way.
      sorted.sort((a, b) => (a.dataset.score === '') - (b.dataset.score === '') || direction * (a.dataset.score - b.dataset.score));
    } else if (key) sorted.sort((a, b) => collator.compare(a.dataset[key], b.dataset[key]));
    list.append(...sorted);
    linkTeams();
  };

  listSearch.closest('.list-tools').hidden = false;
  listSearch.addEventListener('input', update);
  for (const filter of filters) filter.addEventListener('change', update);
  sortBy?.addEventListener('change', sort);
  document.querySelector('#list-clear').addEventListener('click', () => {
    listSearch.value = '';
    choose({});
    update();
    listSearch.focus();
  });
  // Enter opens the team when only one is left; otherwise it puts the keyboard away.
  listSearch.addEventListener('keydown', e => {
    if (e.key !== 'Enter' || e.isComposing) return;
    const shown = items.filter(item => !item.hidden);
    if (listSearch.value.trim() && shown.length === 1 && linkIn(shown[0])) linkIn(shown[0]).click();
    else listSearch.blur();
  });
  if (sortBy) sort(); // Going back in the browser can restore an earlier choice.
  update();
  if (location.hash === '#list-search') listSearch.focus();
}

// The judging panel: resizable panes when three fit side by side.
const panes = document.querySelector('.bench-panes');
if (panes) {
  const wide = matchMedia('(width >= 75em)');
  // The page with a team has more panes than the one without, so keep the sizes of both.
  const storage = {
    getItem: key => localStorage.getItem(key),
    setItem(key, value) {
      let old = {};
      try { old = JSON.parse(localStorage.getItem(key)).sizes; } catch { /* Nothing saved yet. */ }
      const next = JSON.parse(value);
      localStorage.setItem(key, JSON.stringify({ ...next, sizes: { ...old, ...next.sizes } }));
    },
  };
  let layout = null;
  const arrange = async () => {
    if (wide.matches && !layout) {
      const { panels } = await import(new URL(panes.dataset.runtime, document.baseURI));
      if (wide.matches && !layout) layout = panels(panes, { id: 'judge', storage });
    } else if (!wide.matches && layout) {
      layout.destroy();
      layout = null;
    }
  };
  wide.addEventListener('change', arrange);
  arrange();
  const current = panes.querySelector('.bench-row[aria-current]');
  const listPane = current?.closest('.pane');
  // Bring the open team into view, but leave the list alone when it already is.
  const below = listPane ? current.getBoundingClientRect().bottom - listPane.getBoundingClientRect().bottom : 0;
  if (below > 0) listPane.scrollTop += below + listPane.clientHeight / 2;
}

// Scoring: slider and +/- buttons for each criterion, and a live total.
const scoreForm = document.querySelector('#score-form');
let scoreChanged = false;
if (scoreForm) {
  const criteria = Array.from(scoreForm.querySelectorAll('.criterion'), box => ({
    max: Number(box.dataset.max),
    input: box.querySelector('input[type=number]'),
    slider: box.querySelector('.slider'),
    buttons: box.querySelectorAll('[data-step]'),
  }));
  const update = () => {
    let total = 0;
    for (const { input, slider, max, buttons } of criteria) {
      const value = Number(input.value) || 0;
      slider.value = value;
      slider.style.setProperty('--fill', value / max * 100 + '%');
      buttons[0].disabled = value <= 0;
      buttons[1].disabled = value >= max;
      total += value;
    }
    document.querySelector('#score-total').textContent = total;
  };
  for (const { input, slider, max, buttons } of criteria) {
    slider.hidden = false;
    slider.addEventListener('input', () => { input.value = slider.value; });
    for (const button of buttons) {
      button.hidden = false;
      button.addEventListener('click', () => {
        input.value = Math.min(max, Math.max(0, (Number(input.value) || 0) + Number(button.dataset.step)));
        scoreChanged = true;
        update();
      });
    }
  }
  scoreForm.addEventListener('input', () => { scoreChanged = true; update(); });
  scoreForm.addEventListener('submit', e => {
    const zeros = criteria.filter(({ input }) => Number(input.value) === 0).length;
    if (e.submitter?.value === 'submit' && zeros
      && !confirm((zeros === 1 ? '1 criterion is' : zeros + ' criteria are') + ' at 0 points. Submit anyway?')) {
      e.preventDefault();
      return;
    }
    scoreChanged = false;
  });
  addEventListener('beforeunload', e => { if (scoreChanged) e.preventDefault(); });
  update();
}

document.addEventListener('submit', async e => {
  const question = e.submitter?.dataset.confirm;
  if (question && !confirm(question)) {
    e.preventDefault();
    return;
  }
  // Task buttons update only the task list, so an unsaved score stays as typed.
  if (!e.target.matches('[data-task-form]')) return;
  e.preventDefault();
  const list = document.querySelector('#tasks');
  const body = new FormData(e.target, e.submitter);
  for (const button of list.querySelectorAll('button')) button.disabled = true;
  let problem = 'The task was not saved. Check your connection and try again.';
  try {
    // Not form.action: the buttons named "action" hide it.
    const response = await fetch(e.target.getAttribute('action'), { method: 'POST', body });
    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
    const fresh = page.querySelector('#tasks');
    if (fresh) {
      list.replaceChildren(...fresh.childNodes);
      problem = page.querySelector('.alert')?.textContent;
    }
  } catch { /* The message below covers it. */ }
  for (const button of list.querySelectorAll('button')) button.disabled = false;
  if (problem) alert(problem);
  list.querySelector('summary').focus();
});

// Open the section named in the address, such as after saving it.
const setup = /^#(setup-|tasks$)/.test(location.hash) && document.querySelector(location.hash);
if (setup) setup.open = true;

// Close an open menu when the focus or a click goes elsewhere.
for (const menu of document.querySelectorAll('.menu')) {
  document.addEventListener('click', e => { if (!menu.contains(e.target)) menu.open = false; });
  menu.addEventListener('focusout', e => { if (e.relatedTarget && !menu.contains(e.relatedTarget)) menu.open = false; });
  menu.addEventListener('keydown', e => {
    if (e.key !== 'Escape' || !menu.open) return;
    menu.open = false;
    menu.querySelector('summary').focus();
  });
}
