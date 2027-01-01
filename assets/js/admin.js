(function($) {
  'use strict';

  $(document).ready(function() {

    // ========== Tabs ==========
    // Without JavaScript all panels stay visible.
    const $tabs = $('.mni-tabs .nav-tab');
    const $panels = $('.mni-tab-panel');

    function showTab(tab) {
      if (!$tabs.filter('[data-tab="' + tab + '"]').length) {
        tab = $tabs.first().data('tab');
      }
      $tabs.removeClass('nav-tab-active').filter('[data-tab="' + tab + '"]').addClass('nav-tab-active');
      $panels.hide().filter('[data-tab="' + tab + '"]').show();

      // Remembered, so the same tab is open after saving.
      try { sessionStorage.setItem('mniTab', tab); } catch (e) {}
    }

    $tabs.on('click', function(e) {
      e.preventDefault();
      showTab($(this).data('tab'));
    });

    let savedTab = '';
    try { savedTab = sessionStorage.getItem('mniTab'); } catch (e) {}
    showTab(savedTab);

    // ========== تست اتصال ==========
    $('#mni_test_connection').on('click', function(e) {
      e.preventDefault();

      const $btn = $(this);
      const $result = $('#mni_test_result');
      const nonce = $('#mni_ajax_nonce').val();

      // جمع‌آوری مقادیر فرم
      const messengers = {};
      $('input[name^="mni_settings[messengers]"]').each(function() {
        const match = this.name.match(/\[messengers\]\[([^\]]+)\]\[([^\]]+)\]/);
        if (!match) return;
        const key = match[1], field = match[2];
        messengers[key] = messengers[key] || {};
        if (field === 'enabled') {
          if (this.checked) messengers[key].enabled = 1;
        } else {
          messengers[key][field] = this.value.trim();
        }
      });

      $btn.prop('disabled', true).text('⏳ در حال تست...');
      $result.hide().removeClass('mni-test-success mni-test-error').text('');

      $.post(ajaxurl, {
        action: 'mni_test_all_connections',
        nonce: nonce,
        messengers: messengers
      })
      .done(function(response) {
        if (response.success && response.data && response.data.results) {
          const results = response.data.results;
          let messages = [];
          let allSuccess = true;

          $.each(results, function(key, item) {
            const icon = item.result.success ? '✅' : '❌';
            messages.push(icon + ' <strong>' + item.label + ':</strong> ' + item.result.message);
            if (!item.result.success) allSuccess = false;
          });

          $result.html(messages.join('<br>'));
          $result.addClass(allSuccess ? 'mni-test-success' : 'mni-test-error');
        } else {
          const msg = response.data && response.data.message ? response.data.message : 'خطای ناشناخته';
          $result.html('❌ ' + msg);
          $result.addClass('mni-test-error');
        }
      })
      .fail(function() {
        $result.html('❌ خطا در برقراری ارتباط با سرور.');
        $result.addClass('mni-test-error');
      })
      .always(function() {
        $btn.prop('disabled', false).text('🧪 تست اتصال');
        $result.fadeIn();
      });
    });

  });
})(jQuery);