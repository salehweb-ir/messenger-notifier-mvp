(function($) {
  'use strict';

  $(document).ready(function() {

    // ========== تست اتصال ==========
    $('#mni_test_connection').on('click', function(e) {
      e.preventDefault();

      const $btn = $(this);
      const $result = $('#mni_test_result');
      const nonce = $('#mni_ajax_nonce').val();

      // جمع‌آوری مقادیر فرم
      const messengers = {};
      $('.mni-messenger-row').each(function() {
        const key = $(this).data('messenger-key'); // باید این data attribute را در HTML بگذاریم
        if (!key) return;
        const enabled = $(this).find('input[name*="[enabled]"]').is(':checked') ? 1 : 0;
        const token = $(this).find('input[name*="[bot_token]"]').val().trim();
        const chatId = $(this).find('input[name*="[chat_id]"]').val().trim();
        messengers[key] = {
          enabled: enabled,
          bot_token: token,
          chat_id: chatId
        };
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