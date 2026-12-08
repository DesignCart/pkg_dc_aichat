/**
 * Design Cart AI Chat — front-end behaviour.
 * Shared by the module (inline window) and the system plugin (popup widget).
 */
(function () {
  'use strict';

  function initRoot(root) {
    if (!root || root.getAttribute('data-dcai-ready') === '1') {
      return;
    }

    root.setAttribute('data-dcai-ready', '1');

    var cfg = {};

    try {
      cfg = JSON.parse(root.getAttribute('data-dcai-ai') || '{}') || {};
    } catch (e) {
      cfg = {};
    }

    cfg.i18n = cfg.i18n || {};

    var log = root.querySelector('[data-dcai-log]');
    var intro = root.querySelector('[data-dcai-intro]');
    var form = root.querySelector('[data-dcai-form]');
    var input = root.querySelector('[data-dcai-input]');
    var send = root.querySelector('[data-dcai-send]');
    var fab = root.querySelector('[data-dcai-open]');
    var overlay = root.querySelector('[data-dcai-overlay]');
    var panel = root.querySelector('[data-dcai-panel]');
    var closeBtn = root.querySelector('[data-dcai-close]');
    var busy = false;
    var asked = [];
    var storageKey = cfg.storage_key || 'dcaichat:default';

    if (!form || !input || !log) {
      return;
    }

    function newConversationId() {
      try {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
          return window.crypto.randomUUID();
        }
      } catch (e) {
        // Fall through.
      }

      return 'c' + Date.now().toString(36) + Math.random().toString(36).slice(2, 12);
    }

    function loadState() {
      try {
        var raw = window.localStorage.getItem(storageKey);
        var parsed = raw ? JSON.parse(raw) : null;

        if (parsed && typeof parsed.conversation === 'string'
            && /^[a-zA-Z0-9._-]{8,64}$/.test(parsed.conversation)
            && Array.isArray(parsed.messages)) {
          return {
            conversation: parsed.conversation,
            messages: parsed.messages.slice(-40)
          };
        }
      } catch (e) {
        // localStorage unavailable.
      }

      return { conversation: newConversationId(), messages: [] };
    }

    function saveState() {
      try {
        window.localStorage.setItem(storageKey, JSON.stringify({
          conversation: state.conversation,
          messages: state.messages.slice(-40)
        }));
      } catch (e) {
        // Ignore quota/private mode errors.
      }
    }

    function recordMessage(message) {
      state.messages.push(message);
      state.messages = state.messages.slice(-40);
      saveState();
    }

    var state = loadState();
    saveState();


    var enabled = !!cfg.enabled && !!cfg.endpoint;

    root.classList.toggle('is-disabled', !enabled);

    if (!enabled) {
      input.disabled = true;
      if (send) {
        send.disabled = true;
      }
    }

    function emit(name, detail) {
      if (typeof window.CustomEvent === 'function') {
        window.dispatchEvent(new CustomEvent(name, { detail: detail }));
      }
    }

    function scrollDown() {
      log.scrollTop = log.scrollHeight;
    }

    function hideIntro() {
      if (intro && !intro.hidden) {
        intro.hidden = true;
      }
    }

    var startBlock = root.querySelector('[data-dcai-start]');

    function setView(view) {
      if (!startBlock) {
        return;
      }

      root.setAttribute('data-dcai-view', view === 'chat' ? 'chat' : 'start');
    }

    function bubble(role, text, extraClass) {
      hideIntro();

      var item = document.createElement('div');
      item.className = 'dcaichat-msg dcaichat-msg--' + role + (extraClass ? ' ' + extraClass : '');

      var span = document.createElement('span');
      span.className = 'dcaichat-msg__text';
      span.textContent = String(text == null ? '' : text);
      item.appendChild(span);
      log.appendChild(item);
      scrollDown();

      return item;
    }

    function loadingBubble() {
      return bubble('bot', cfg.i18n.loading || '…', 'dcaichat-msg--loading');
    }

    function errorBubble(text) {
      return bubble('bot', text || cfg.i18n.error || '', 'dcaichat-msg--error');
    }

    function fallbackBubble(contact) {
      var item = bubble('bot', cfg.unknown || cfg.i18n.error || '', 'dcaichat-msg--unknown');
      contact = contact || {
        title: cfg.contact_label || '',
        url: cfg.contact || '',
        details: cfg.contact_details || []
      };

      var details = Array.isArray(contact.details) ? contact.details : [];

      if (details.length) {
        var box = document.createElement('div');
        box.className = 'dcaichat-contact';

        var title = document.createElement('span');
        title.className = 'dcaichat-contact__title';
        title.textContent = cfg.i18n.contact_details || 'Contact details';
        box.appendChild(title);

        details.forEach(function (detail) {
          if (!detail || !detail.label || !detail.value) {
            return;
          }

          var row = document.createElement('span');
          row.className = 'dcaichat-contact__row';

          var label = document.createElement('span');
          label.className = 'dcaichat-contact__label';
          label.textContent = detail.label;
          row.appendChild(label);

          var value = document.createElement(detail.href ? 'a' : 'span');
          value.className = 'dcaichat-contact__value';
          value.textContent = detail.value;

          if (detail.href) {
            value.href = detail.href;
          }

          row.appendChild(value);
          box.appendChild(row);
        });

        item.appendChild(box);
      }

      if (contact.url) {
        var more = document.createElement('span');
        more.className = 'dcaichat-msg__more';
        var link = document.createElement('a');
        link.href = contact.url;
        link.textContent = contact.title || contact.url;
        more.appendChild(link);
        item.appendChild(more);
      }

      scrollDown();

      return item;
    }

    function renderStoredMessages() {
      if (!state.messages.length) {
        setView('start');
        return;
      }

      hideIntro();

      setView('chat');

      state.messages.forEach(function (message) {
        if (!message || !message.role) {
          return;
        }

        if (message.role === 'user') {
          bubble('user', message.text || '');
          return;
        }

        if (message.error) {
          errorBubble(message.text || '');
          return;
        }

        if (message.unknown) {
          fallbackBubble(message.contact || null);
          sourcesBubble(message.sources || []);
          return;
        }

        if (message.text) {
          bubble('bot', message.text);
          sourcesBubble(message.sources || []);
        }
      });

      scrollDown();
    }

    function startNewChat() {
      state = { conversation: newConversationId(), messages: [] };
      saveState();

      if (log) {
        log.innerHTML = '';

        if (intro) {
          intro.hidden = false;
          log.appendChild(intro);
        }

        scrollDown();
      }

      setView('start');

      if (enabled) {
        input.value = '';

        if (panel && !panel.hidden) {
          input.focus();
        }
      }

      emit('dcaichat:new', {});
    }

    function sourcesBubble(sources) {
      if (!cfg.showSources || !sources || !sources.length) {
        return;
      }

      var item = document.createElement('div');
      item.className = 'dcaichat-msg dcaichat-msg--sources';
      var wrap = document.createElement('span');
      wrap.className = 'dcaichat-msg__sources';

      var label = document.createElement('span');
      label.className = 'dcaichat-msg__sources-label';
      label.textContent = cfg.i18n.sources || 'Sources';
      wrap.appendChild(label);

      var list = document.createElement('span');
      list.className = 'dcaichat-src-list';
      wrap.appendChild(list);

      sources.forEach(function (source) {
        if (!source) {
          return;
        }

        var title = source.title || source.url || '';

        if (!title) {
          return;
        }

        var link = document.createElement(source.url ? 'a' : 'span');
        link.className = 'dcaichat-src';

        if (source.url) {
          link.href = source.url;
        }

        if (source.image) {
          link.classList.add('dcaichat-src--image');
          var thumb = document.createElement('img');
          thumb.className = 'dcaichat-src__thumb';
          thumb.src = source.image;
          thumb.alt = '';
          thumb.loading = 'lazy';
          thumb.decoding = 'async';
          link.appendChild(thumb);
        }

        var sourceLabel = document.createElement('span');
        sourceLabel.className = 'dcaichat-src__title';
        sourceLabel.textContent = title;
        link.appendChild(sourceLabel);
        list.appendChild(link);
      });

      if (list.children.length === 0) {
        return;
      }

      item.appendChild(wrap);
      log.appendChild(item);
      scrollDown();
    }

    function setBusy(state) {
      busy = state;
      root.classList.toggle('is-busy', state);
      input.disabled = state || !enabled;

      if (send) {
        send.disabled = state || !enabled;
      }

      if (!state && enabled) {
        input.focus();
      }
    }

    function rateLimited() {
      var limit = parseInt(cfg.rate, 10) || 0;

      if (limit <= 0) {
        return false;
      }

      var now = Date.now();
      asked = asked.filter(function (time) {
        return now - time < 60000;
      });

      return asked.length >= limit;
    }

    function autoGrow() {
      input.style.height = 'auto';
      input.style.height = Math.min(input.scrollHeight, 150) + 'px';
    }

    function ask(question) {
      question = String(question || '').trim();

      if (!enabled || busy || !question) {
        return;
      }

      if (rateLimited()) {
        errorBubble(cfg.i18n.busy || cfg.i18n.error || '');
        return;
      }

      asked.push(Date.now());
      var requestConversation = state.conversation;
      setView('chat');
      bubble('user', question);
      recordMessage({ role: 'user', text: question });
      input.value = '';
      autoGrow();

      var wait = loadingBubble();
      setBusy(true);
      emit('dcaichat:submit', { question: question });

      var body = new URLSearchParams();
      body.set('q', question);
      body.set('lang', cfg.lang || '');
      body.set('top', String(cfg.top || 3));
      body.set('min_score', String(cfg.score || 0));
      body.set('conversation', requestConversation);

      // Cached pages may contain a CSRF token from an older session, so ask
      // the uncached token endpoint for a fresh one right before sending.
      var tokenPromise = cfg.token_endpoint
        ? fetch(cfg.token_endpoint, {
            method: 'GET',
            cache: 'no-store',
            credentials: 'same-origin'
          })
            .then(function (response) {
              return response.json();
            })
            .then(function (data) {
              if (data && data.ok && data.token) {
                cfg.token = data.token;
              }
              return cfg.token || '';
            })
            .catch(function () {
              return cfg.token || '';
            })
        : Promise.resolve(cfg.token || '');

      tokenPromise
        .then(function (token) {
          return fetch(cfg.endpoint, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
              'X-CSRF-Token': token
            },
            body: body.toString(),
            credentials: 'same-origin'
          });
        })
        .then(function (response) {
          return response.json();
        })
        .then(function (data) {
          if (wait && wait.parentNode) {
            wait.parentNode.removeChild(wait);
          }

          if (requestConversation !== state.conversation) {
            return;
          }

          if (!data || !data.ok) {
            var code = data && data.error ? data.error : '';
            var errorText = code === 'busy'
              ? (cfg.i18n.busy || cfg.i18n.error || '')
              : (cfg.i18n.error || '');

            errorBubble(errorText);
            recordMessage({ role: 'bot', text: errorText, error: true });
            return;
          }

          if (data.unknown || !data.answer) {
            fallbackBubble(data.contact || null);
            sourcesBubble(data.sources || []);
            recordMessage({
              role: 'bot',
              text: cfg.unknown || '',
              unknown: true,
              contact: data.contact || null,
              sources: data.sources || []
            });
            return;
          }

          bubble('bot', data.answer);
          sourcesBubble(data.sources || []);
          recordMessage({ role: 'bot', text: data.answer, sources: data.sources || [] });
        })
        .catch(function () {
          if (wait && wait.parentNode) {
            wait.parentNode.removeChild(wait);
          }

          if (requestConversation !== state.conversation) {
            return;
          }

          var errorText = cfg.i18n.error || '';
          errorBubble(errorText);
          recordMessage({ role: 'bot', text: errorText, error: true });
        })
        .then(function () {
          setBusy(false);
        });
    }

    /* ── Popup open / close ── */
    function isOpen() {
      return panel ? panel.hidden === false : true;
    }

    function open() {
      if (!panel) {
        return;
      }

      panel.hidden = false;
      panel.setAttribute('aria-hidden', 'false');

      if (overlay) {
        overlay.hidden = false;
      }

      document.body.classList.add('dcaichat-lock');
      setBusy(false);
      input.focus();
      emit('dcaichat:open', {});
    }

    function close() {
      if (!panel) {
        return;
      }

      panel.hidden = true;
      panel.setAttribute('aria-hidden', 'true');

      if (overlay) {
        overlay.hidden = true;
      }

      document.body.classList.remove('dcaichat-lock');

      if (fab) {
        fab.focus();
      }

      emit('dcaichat:close', {});
    }

    if (fab) {
      fab.addEventListener('click', function () {
        if (isOpen()) {
          close();
        } else {
          open();
        }
      });
    }

    if (overlay) {
      overlay.addEventListener('click', close);
    }

    if (closeBtn) {
      closeBtn.addEventListener('click', close);
    }

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && panel && isOpen()) {
        close();
      }
    });

    root.querySelectorAll('[data-dcai-new]').forEach(function (button) {
      button.addEventListener('click', startNewChat);
    });

    /* ── Form ── */
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      ask(input.value);
    });

    input.addEventListener('input', autoGrow);

    input.addEventListener('keydown', function (event) {
      if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        ask(input.value);
      }
    });

    root.querySelectorAll('[data-dcai-suggestion]').forEach(function (button) {
      button.addEventListener('click', function () {
        var question = button.textContent || '';
        input.value = question;
        autoGrow();
        ask(question);
      });
    });


    /* ── Branding guard: keep "Powered by" visible and readable ── */
    var brandingBusy = false;
    var brandingObserver = null;
    var brandingNode = root.querySelector('.dcaichat-powered');
    var brandingTemplate = brandingNode
      ? brandingNode.outerHTML
      : '<div class="dcaichat-powered">Powered by <a href="https://www.designcart.pl" target="_blank" rel="noopener noreferrer">Design Cart</a> AI Chat</div>';
    var brandingParent = brandingNode ? brandingNode.parentElement : null;

    function parseCssColor(value) {
      var match = String(value || '').match(/rgba?\(([^)]+)\)/i);

      if (!match) {
        return null;
      }

      var parts = match[1].split(',').map(function (part) {
        return parseFloat(part.trim());
      });

      if (parts.length < 3) {
        return null;
      }

      return {
        r: Math.max(0, Math.min(255, parts[0])),
        g: Math.max(0, Math.min(255, parts[1])),
        b: Math.max(0, Math.min(255, parts[2])),
        a: parts.length > 3 ? Math.max(0, Math.min(1, parts[3])) : 1
      };
    }

    function blendColor(source, background) {
      var alpha = source.a;
      return {
        r: source.r * alpha + background.r * (1 - alpha),
        g: source.g * alpha + background.g * (1 - alpha),
        b: source.b * alpha + background.b * (1 - alpha),
        a: 1
      };
    }

    function effectiveBackgroundColor(element) {
      var layers = [];
      var node = element;

      while (node && node.nodeType === 1 && node !== document.documentElement) {
        var color = parseCssColor(window.getComputedStyle(node).backgroundColor);

        if (color && color.a > 0) {
          layers.push(color);

          if (color.a >= 0.98) {
            break;
          }
        }

        node = node.parentElement;
      }

      var result = { r: 255, g: 255, b: 255, a: 1 };

      for (var i = layers.length - 1; i >= 0; i--) {
        result = blendColor(layers[i], result);
      }

      return result;
    }

    function contrastColor(background) {
      function channel(value) {
        value /= 255;
        return value <= 0.03928 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4);
      }

      var luminance = 0.2126 * channel(background.r)
        + 0.7152 * channel(background.g)
        + 0.0722 * channel(background.b);

      return luminance > 0.5 ? '#111827' : '#ffffff';
    }

    function keepStartContrast() {
      if (!startBlock || !cfg.start_auto_contrast) {
        return;
      }

      var color = contrastColor(effectiveBackgroundColor(startBlock));

      startBlock.querySelectorAll('.dcaichat-start__title, .dcaichat-start__text').forEach(function (element) {
        element.style.setProperty('color', color, 'important');
      });
    }

    function keepBranding() {
      if (brandingBusy) {
        return;
      }

      brandingBusy = true;

      if (brandingObserver) {
        brandingObserver.disconnect();
      }

      var brand = root.querySelector('.dcaichat-powered');

      if (!brand || !brand.querySelector('a')) {
        var holder = document.createElement('div');
        holder.innerHTML = brandingTemplate;
        brand = holder.firstElementChild;

        var target = brandingParent && brandingParent.isConnected
          ? brandingParent
          : (root.querySelector('.dcaichat-window') || root);

        target.appendChild(brand);
      }

      var color = contrastColor(effectiveBackgroundColor(brand));
      var rules = {
        'display': 'block',
        'visibility': 'visible',
        'opacity': '1',
        'height': 'auto',
        'max-height': 'none',
        'width': 'auto',
        'min-width': '0',
        'overflow': 'visible',
        'clip': 'auto',
        'clip-path': 'none',
        'transform': 'none',
        'translate': 'none',
        'rotate': 'none',
        'scale': 'none',
        'filter': 'none',
        'mix-blend-mode': 'normal',
        'position': 'static',
        'float': 'none',
        'text-indent': '0',
        'text-shadow': 'none',
        'writing-mode': 'horizontal-tb',
        'font-size': '9px',
        'line-height': '1.4',
        'color': color,
        'pointer-events': 'auto'
      };

      Object.keys(rules).forEach(function (rule) {
        brand.style.setProperty(rule, rules[rule], 'important');
      });

      var link = brand.querySelector('a');

      if (link) {
        link.style.setProperty('display', 'inline', 'important');
        link.style.setProperty('visibility', 'visible', 'important');
        link.style.setProperty('opacity', '1', 'important');
        link.style.setProperty('color', color, 'important');
        link.style.setProperty('font-size', '9px', 'important');
        link.style.setProperty('text-decoration', 'underline', 'important');
        link.style.setProperty('pointer-events', 'auto', 'important');
        link.style.setProperty('position', 'static', 'important');
        link.style.setProperty('transform', 'none', 'important');
      }

      keepStartContrast();

      if (brandingObserver) {
        brandingObserver.observe(root, {
          subtree: true,
          childList: true,
          attributes: true,
          attributeFilter: ['style', 'class', 'hidden']
        });
      }

      brandingBusy = false;
    }

    if (window.MutationObserver) {
      brandingObserver = new MutationObserver(function () {
        keepBranding();
      });
      brandingObserver.observe(root, {
        subtree: true,
        childList: true,
        attributes: true,
        attributeFilter: ['style', 'class', 'hidden']
      });
    }

    window.addEventListener('resize', keepBranding);
    window.setInterval(keepBranding, 1500);
    window.requestAnimationFrame ? window.requestAnimationFrame(keepBranding) : keepBranding();

    renderStoredMessages();
    autoGrow();
  }

  function boot() {
    document.querySelectorAll('[data-dcai]').forEach(initRoot);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }

  window.DCAIChat = { init: boot };
})();
