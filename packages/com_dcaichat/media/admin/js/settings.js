/**
 * Design Cart AI Chat — provider presets for the settings form.
 */
(function () {
  'use strict';

  function txt(key, fallback) {
    try {
      if (window.Joomla && Joomla.Text && Joomla.Text._) {
        var translated = Joomla.Text._(key);

        if (translated && translated !== key) {
          return translated;
        }
      }
    } catch (e) {
      // Fall through.
    }

    return fallback;
  }

  var form = document.getElementById('dcaichat-settings-form');

  if (!form) {
    return;
  }

  var providers = {};

  try {
    providers = JSON.parse(form.getAttribute('data-providers') || '{}');
  } catch (e) {
    providers = {};
  }

  var byId = {};
  providers.forEach(function (provider) {
    byId[provider.id] = provider;
  });

  function fillModels(datalist, models) {
    if (!datalist) {
      return;
    }
    datalist.innerHTML = '';
    (models || []).forEach(function (model) {
      var option = document.createElement('option');
      option.value = model;
      datalist.appendChild(option);
    });
  }

  var chatProvider = document.getElementById('dcaichat-chat-provider');
  var chatModel = document.getElementById('dcaichat-chat-model');
  var chatEndpoint = document.getElementById('dcaichat-chat-endpoint');
  var chatModels = document.getElementById('dcaichat-chat-models');
  var lastChatProvider = chatProvider ? chatProvider.value : '';

  function applyChat(changed) {
    if (!chatProvider) {
      return;
    }

    var provider = byId[chatProvider.value] || {};
    fillModels(chatModels, provider.models);

    if (changed) {
      if (provider.endpoint) {
        chatEndpoint.value = provider.endpoint;
      }
      if (provider.models && provider.models.length && (!chatModel.value || lastChatProvider !== chatProvider.value)) {
        chatModel.value = provider.models[0];
      }
    }

    lastChatProvider = chatProvider.value;
  }

  if (chatProvider) {
    chatProvider.addEventListener('change', function () {
      applyChat(true);
    });
    applyChat(false);
  }

  var embeddingProvider = document.getElementById('dcaichat-embedding-provider');
  var embeddingModel = document.getElementById('dcaichat-embedding-model');
  var embeddingEndpoint = document.getElementById('dcaichat-embedding-endpoint');
  var embeddingModels = document.getElementById('dcaichat-embedding-models');

  function applyEmbedding(changed) {
    if (!embeddingProvider) {
      return;
    }

    var provider = byId[embeddingProvider.value] || {};
    fillModels(embeddingModels, provider.embedding_models);

    if (changed) {
      if (provider.embedding_model) {
        embeddingModel.value = provider.embedding_model;
      }
      if (provider.embedding_endpoint) {
        embeddingEndpoint.value = provider.embedding_endpoint;
      }
    }
  }

  if (embeddingProvider) {
    embeddingProvider.addEventListener('change', function () {
      applyEmbedding(true);
    });
    applyEmbedding(false);
  }

  var same = document.getElementById('dcaichat-embedding-same');
  var embeddingFields = document.getElementById('dcaichat-embedding-fields');

  function applySame() {
    if (!same || !embeddingFields) {
      return;
    }
    var enabled = !same.checked;
    embeddingFields.style.opacity = enabled ? '1' : '0.55';
    embeddingFields.style.pointerEvents = enabled ? '' : 'none';
  }

  if (same) {
    same.addEventListener('change', applySame);
    applySame();
  }
  var testUrl = form.getAttribute('data-test-url');
  var csrfToken = form.getAttribute('data-csrf-token') || '';

  form.querySelectorAll('[data-dca-test]').forEach(function (button) {
    button.addEventListener('click', function (event) {
      if (!testUrl) {
        return; // Native fallback (redirect) when JS endpoint is unavailable.
      }

      event.preventDefault();

      var kind = button.getAttribute('data-dca-test');
      var box = form.querySelector('[data-dca-test-result="' + kind + '"]');
      var original = button.innerHTML;
      var body = new FormData(form);
      body.delete('task');
      body.append('kind', kind);

      button.disabled = true;
      button.innerHTML = '<span class="dcaichat-spinner"></span>' + button.textContent.trim();

      if (box) {
        box.hidden = false;
        box.className = 'dcaichat-test-result is-info';
        box.textContent = txt('COM_DCAICHAT_JS_TESTING', 'Testing…');
      }

      fetch(testUrl, {
        method: 'POST',
        headers: { 'X-CSRF-Token': csrfToken },
        body: body,
        credentials: 'same-origin'
      })
        .then(function (response) {
          return response.json();
        })
        .then(function (data) {
          var message = data && data.message ? data.message : '';

          if (data && data.ok && data.success) {
            if (box) {
              box.className = 'dcaichat-test-result is-success';
              box.textContent = message;
            }
            return;
          }

          if (box) {
            box.className = 'dcaichat-test-result is-error';
            box.textContent = message + (data && data.detail ? ' ' + data.detail : '');
          }
        })
        .catch(function () {
          if (box) {
            box.className = 'dcaichat-test-result is-error';
            box.textContent = txt('COM_DCAICHAT_JS_NETWORK_ERROR', 'Network error.');
          }
        })
        .then(function () {
          button.disabled = false;
          button.innerHTML = original;
        });
    });
  });

  var saveUrl = form.getAttribute('data-save-url');
  var dashboardUrl = form.getAttribute('data-dashboard-url') || '';

  function saveToast(message, type) {
    var toast = document.getElementById('dcaichat-save-toast');

    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'dcaichat-save-toast';
      document.body.appendChild(toast);
    }

    toast.className = 'dcaichat-save-toast is-' + (type === 'error' ? 'error' : 'success');
    toast.textContent = message;
    toast.hidden = false;

    window.clearTimeout(saveToast.timer);
    saveToast.timer = window.setTimeout(function () {
      toast.hidden = true;
    }, 5000);
  }

  form.addEventListener('submit', function (event) {
    if (!saveUrl || !window.fetch || !window.FormData) {
      return; // Native fallback.
    }

    var submitter = event.submitter || null;

    if (submitter && submitter.hasAttribute('data-dca-test')) {
      return;
    }

    event.preventDefault();

    var closeAfter = submitter && submitter.value === 'settings.save';
    var buttons = form.querySelectorAll('button[type="submit"]');
    var body = new FormData(form);
    body.delete('task');

    buttons.forEach(function (button) {
      button.disabled = true;
    });

    fetch(saveUrl, {
      method: 'POST',
      headers: { 'X-CSRF-Token': csrfToken },
      body: body,
      credentials: 'same-origin'
    })
      .then(function (response) {
        return response.json();
      })
      .then(function (data) {
        if (data && data.ok && data.success) {
          saveToast(data.message || '', 'success');

          if (closeAfter && dashboardUrl) {
            window.setTimeout(function () {
              window.location.href = dashboardUrl;
            }, 700);
          }

          return;
        }

        saveToast((data && data.message) || txt('COM_DCAICHAT_ERROR_SAVE', 'Could not save settings.'), 'error');
      })
      .catch(function () {
        saveToast(txt('COM_DCAICHAT_JS_NETWORK_ERROR', 'Network error.'), 'error');
      })
      .then(function () {
        buttons.forEach(function (button) {
          button.disabled = false;
        });
      });
  });

})();
