/* DropSlop Editorial Check — block editor document panel and pre-publish panel. License: GPL-2.0-or-later.
 * Strings are translatable through wp.i18n (text domain "dropslop").
 * Zero-build vanilla JS using standard WordPress editor globals (wp.plugins, wp.editor / wp.editPost,
 * wp.element, wp.components, wp.data, wp.apiFetch). Every call goes through `/wp-json/dropslop/v1/check`
 * so the site's DropSlop API key never leaves WordPress PHP. */
(function (wp) {
  'use strict';

  if (!wp || !wp.plugins || !wp.element || !wp.components || !wp.data || !wp.apiFetch) {
    return;
  }

  // WordPress 6.6+ provides the panels on wp.editor; reading them from wp.editPost there logs a
  // deprecation warning, so only fall back to wp.editPost on 6.2-6.5.
  const panelSource = (wp.editor && wp.editor.PluginDocumentSettingPanel) ? wp.editor : wp.editPost;
  if (!panelSource || !panelSource.PluginDocumentSettingPanel || !panelSource.PluginPrePublishPanel) {
    return;
  }
  const PluginDocumentSettingPanel = panelSource.PluginDocumentSettingPanel;
  const PluginPrePublishPanel = panelSource.PluginPrePublishPanel;

  const el = wp.element.createElement;
  const Fragment = wp.element.Fragment;
  const useState = wp.element.useState;
  const registerPlugin = wp.plugins.registerPlugin;
  const Button = wp.components.Button;
  const Notice = wp.components.Notice;
  const Spinner = wp.components.Spinner;
  const useSelect = wp.data.useSelect;
  const i18n = wp.i18n || {};
  const __ = i18n.__ || function (s) { return s; };
  const _n = i18n._n || function (one, many, n) { return n === 1 ? one : many; };
  const sprintf = i18n.sprintf || function (f) { const a = [].slice.call(arguments, 1); let i = 0; return f.replace(/%[sd]/g, function () { return String(a[i++]); }); };

  const CFG = window.DropSlopWP || {
    restPath: '/dropslop/v1/check',
    hasApiKey: false,
    settingsUrl: '/wp-admin/options-general.php?page=dropslop-settings'
  };

  const CAVEAT = __('A mark is a signal, not a verdict on a person.', 'dropslop');

  const BANDS = {
    HOT: { bg: '#fef2f2', fg: '#991b1b', label: __('Reads as AI-written', 'dropslop') },
    WARM: { bg: '#fffbeb', fg: '#92400e', label: __('Partly reads as AI-written', 'dropslop') },
    CLEAN: { bg: '#ecfdf5', fg: '#065f46', label: __('Does not read as AI-written', 'dropslop') }
  };

  function pillStyle(bg, fg) {
    return {
      display: 'inline-block',
      padding: '3px 8px',
      borderRadius: '999px',
      fontSize: '11.5px',
      fontWeight: 600,
      background: bg,
      color: fg
    };
  }

  function cardStyle() {
    return {
      marginTop: '12px',
      padding: '10px 12px',
      border: '1px solid #dcdcde',
      borderRadius: '8px',
      background: '#f9f9f9',
      fontSize: '12.5px',
      lineHeight: 1.45
    };
  }

  function caveat() {
    return el('p', { style: { margin: '8px 0 0', color: '#50575e', fontStyle: 'italic', fontSize: '11.5px' } }, CAVEAT);
  }

  function wordSuggestions(list) {
    return (list || []).map(function (s) { return String(s || '').trim(); })
      .filter(function (s) { return /[A-Za-z]/.test(s); })
      .slice(0, 2);
  }

  function renderXrayResult(data) {
    const sc = data.scores || {};
    if (sc.not_enough_text || sc.checker === 'legacy_short') {
      return el('div', { style: cardStyle() }, __('Too short to judge. The check needs about 50 words of prose.', 'dropslop'), caveat());
    }
    const band = BANDS[sc.band];
    const raw = sc.combined != null ? sc.combined : sc.local_combined;
    const score = raw != null && !isNaN(Number(raw)) ? (Number(raw) * 100).toFixed(1) + '%' : null;

    // One row per distinct phrase, with how often it appears.
    const seen = {};
    const tells = [];
    (data.tell_phrases || []).forEach(function (tp) {
      const key = String(tp.matched_text || '').trim();
      if (!key) { return; }
      if (seen[key]) { seen[key].count += 1; return; }
      seen[key] = { text: key, label: tp.label || '', repl: wordSuggestions(tp.replacements), count: 1 };
      tells.push(seen[key]);
    });
    const shown = tells.slice(0, 8);

    return el(
      'div',
      { style: cardStyle() },
      el(
        'div',
        { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: '8px', marginBottom: '6px' } },
        band ? el('span', { style: pillStyle(band.bg, band.fg) }, band.label) : el('span', null, __('Whole-post result', 'dropslop')),
        score && el('span', { style: { fontSize: '11.5px', color: '#50575e' } }, sprintf(__('DropSlop score: %s', 'dropslop'), score))
      ),
      el(
        'div',
        { style: { color: '#50575e', marginBottom: shown.length ? '8px' : '0' } },
        tells.length
          ? sprintf(_n('%d phrase that reads as AI-written:', '%d phrases that read as AI-written:', tells.length, 'dropslop'), tells.length)
          : __('No phrases flagged as reading AI-written.', 'dropslop')
      ),
      shown.length > 0 && el(
        'ul',
        { style: { margin: '0', paddingLeft: '16px', color: '#1e1e1e' } },
        shown.map(function (t, idx) {
          return el(
            'li',
            { key: idx, style: { marginBottom: '5px' } },
            el('code', null, t.text),
            t.count > 1 ? ' ×' + t.count : '',
            t.repl.length
              ? ' — ' + sprintf(__('try “%s”', 'dropslop'), t.repl.join(__('” or “', 'dropslop')))
              : (t.label ? ' — ' + t.label : '')
          );
        })
      ),
      tells.length > shown.length && el('div', { style: { color: '#50575e', marginTop: '4px' } }, sprintf(__('and %d more', 'dropslop'), tells.length - shown.length)),
      caveat()
    );
  }

  function CheckControls() {
    const [busy, setBusy] = useState(false);
    const [errorMsg, setErrorMsg] = useState('');
    const [resultData, setResultData] = useState(null);

    const editorState = useSelect(function (select) {
      const ed = select('core/editor');
      return {
        postId: ed ? ed.getCurrentPostId() : 0,
        content: ed ? ed.getEditedPostContent() : ''
      };
    }, []);

    function runCheck() {
      if (busy) {
        return;
      }
      setErrorMsg('');
      setBusy(true);

      wp.apiFetch({
        path: CFG.restPath,
        method: 'POST',
        data: {
          action: 'xray',
          post_id: editorState.postId || 0,
          text: editorState.content || ''
        }
      })
        .then(function (res) {
          setResultData(res || {});
        })
        .catch(function (err) {
          const msg = (err && (err.message || (err.data && err.data.message))) || __('The DropSlop check failed.', 'dropslop');
          setErrorMsg(String(msg));
        })
        .finally(function () {
          setBusy(false);
        });
    }

    return el(
      Fragment,
      null,
      !CFG.hasApiKey && el(
        Notice,
        { status: 'warning', isDismissible: false },
        __('No API key saved yet, so checks run without an account and may hit a limit.', 'dropslop') + ' ',
        el('a', { href: CFG.settingsUrl }, __('Add your DropSlop key', 'dropslop'))
      ),
      el(
        'div',
        { style: { display: 'grid', gap: '8px', marginTop: '8px' } },
        el(
          Button,
          {
            variant: 'primary',
            onClick: runCheck,
            disabled: busy,
            style: { justifyContent: 'center' }
          },
          busy ? el(Fragment, null, el(Spinner, null), ' ' + __('Checking…', 'dropslop')) : __('X-Ray: does it read as AI-written?', 'dropslop')
        )
      ),
      errorMsg && el(
        'div',
        { style: { marginTop: '10px' } },
        el(Notice, { status: 'error', isDismissible: true, onRemove: function () { setErrorMsg(''); } }, errorMsg)
      ),
      resultData && renderXrayResult(resultData)
    );
  }

  function DropSlopEditorPanels() {
    return el(
      Fragment,
      null,
      el(
        PluginDocumentSettingPanel,
        {
          name: 'dropslop-document-panel',
          title: __('DropSlop Editorial Check', 'dropslop'),
          className: 'dropslop-document-panel'
        },
        el(CheckControls, null)
      ),
      el(
        PluginPrePublishPanel,
        {
          title: __('DropSlop check before publishing', 'dropslop'),
          initialOpen: true
        },
        el(CheckControls, null)
      )
    );
  }

  registerPlugin('dropslop-editorial-gate', {
    render: DropSlopEditorPanels,
    icon: 'shield'
  });
})(window.wp);
