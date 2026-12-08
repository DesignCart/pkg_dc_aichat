/**
 * Design Cart AI Chat — article vectorisation UI.
 */
(function () {
  'use strict';

  var form = document.getElementById('dcaichat-articles-form');

  if (!form) {
    return;
  }

  var url = form.getAttribute('data-vector-url');
  var token = form.getAttribute('data-token');
  var alertBox = document.getElementById('dcaichat-article-alert');
  var checkAll = document.getElementById('dcaichat-check-all');
  var bulkButton = document.getElementById('dcaichat-vectorize-selected');
  var queue = [];
  var running = false;

  function txt(key, fallback, values) {
    var text = fallback;

    try {
      if (window.Joomla && Joomla.Text && Joomla.Text._) {
        var translated = Joomla.Text._(key);

        if (translated && translated !== key) {
          text = translated;
        }
      }
    } catch (e) {
      text = fallback;
    }

    if (values) {
      Object.keys(values).forEach(function (name) {
        text = text.replace('{' + name + '}', values[name]);
      });
    }

    return text;
  }

  function notify(message, type) {
    if (!alertBox) {
      return;
    }
    alertBox.hidden = false;
    alertBox.className = 'dcaichat-alert is-' + (type || 'info');
    alertBox.innerHTML = '<i class="fa ' + (type === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle') + '" aria-hidden="true"></i><div></div>';
    alertBox.querySelector('div').textContent = message;
  }

  function setBusy(row, busy) {
    var button = row ? row.querySelector('.dcaichat-vectorize') : null;

    if (!button) {
      return;
    }

    button.disabled = busy;
    button.classList.toggle('is-busy', busy);
    button.innerHTML = busy
      ? '<span class="dcaichat-spinner"></span>' + button.getAttribute('data-busy-label')
      : button.getAttribute('data-idle-label');
  }

  function rememberLabels(button) {
    if (!button || button.getAttribute('data-idle-label')) {
      return;
    }
    button.setAttribute('data-idle-label', button.innerHTML);
    button.setAttribute('data-busy-label', button.getAttribute('data-busy-label') || '…');
  }

  function itemKey(item) {
    return item.source + ':' + item.key;
  }

  function vectorize(item) {
    return new Promise(function (resolve) {
      var row = form.querySelector(
        'tr[data-source="' + item.source + '"][data-key="' + item.key + '"]'
      );

      if (row) {
        rememberLabels(row.querySelector('.dcaichat-vectorize'));
        setBusy(row, true);
      }

      var body = new URLSearchParams();
      body.set('source', item.source);
      body.set('key', item.key);
      if (item.source === 'article') {
        body.set('article_id', item.key);
      }
      body.set(token, '1');

      fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
        body: body.toString(),
        credentials: 'same-origin'
      })
        .then(function (response) {
          return response.json();
        })
        .then(function (data) {
          if (row) {
            setBusy(row, false);
          }
          if (!data || !data.ok) {
            notify((data && data.message) || txt('COM_DCAICHAT_JS_VECTOR_FAIL', 'Vectorisation failed.'), 'error');
          } else {
            notify(data.message || txt('COM_DCAICHAT_JS_VECTOR_OK', 'Vectorisation completed.'), 'success');

            if (row) {
              var badge = row.querySelector('.dcaichat-badge');
              if (badge) {
                badge.className = 'dcaichat-badge is-ok';
                badge.textContent = badge.getAttribute('data-ready-label') || badge.textContent;
              }
            }
          }
          resolve();
        })
        .catch(function () {
          if (row) {
            setBusy(row, false);
          }
          notify(txt('COM_DCAICHAT_JS_NETWORK_ERROR', 'Network error.'), 'error');
          resolve();
        });
    });
  }

  function runQueue() {
    if (running || !queue.length) {
      return;
    }
    running = true;
    var item = queue.shift();

    vectorize(item).then(function () {
      running = false;
      if (queue.length) {
        notify(txt('COM_DCAICHAT_JS_REMAINING', '{n} remaining…', { n: queue.length }), 'info');
        runQueue();
      }
    });
  }

  form.addEventListener('click', function (event) {
    var button = event.target.closest('.dcaichat-vectorize');

    if (!button) {
      return;
    }

    event.preventDefault();
    var item = {
      source: button.getAttribute('data-source') || 'article',
      key: button.getAttribute('data-key') || ''
    };

    if (!item.key) {
      return;
    }

    queue.push(item);
    runQueue();
  });

  if (checkAll) {
    checkAll.addEventListener('change', function () {
      form.querySelectorAll('.dcaichat-row-check').forEach(function (box) {
        box.checked = checkAll.checked;
      });
    });
  }

  if (bulkButton) {
    bulkButton.addEventListener('click', function () {
      var items = [];

      form.querySelectorAll('.dcaichat-row-check:checked').forEach(function (box) {
        var parts = String(box.value || '').split('|');
        var source = parts.length > 1 ? parts[0] : 'article';
        var key = parts.length > 1 ? parts[1] : parts[0];

        if (key) {
          items.push({ source: source, key: key });
        }
      });

      if (!items.length) {
        notify(txt('COM_DCAICHAT_JS_SELECT_ITEM', 'Select at least one item.'), 'error');
        return;
      }

      items.forEach(function (item) {
        var exists = queue.some(function (queued) {
          return itemKey(queued) === itemKey(item);
        });

        if (!exists) {
          queue.push(item);
        }
      });

      notify(txt('COM_DCAICHAT_JS_QUEUED', '{n} items queued…', { n: items.length }), 'info');
      runQueue();
    });
  }
})();
