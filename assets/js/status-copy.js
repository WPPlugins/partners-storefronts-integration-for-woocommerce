(function () {
  function legacyCopy(copyText) {
    copyText.select();
    copyText.setSelectionRange(0, 99999);
    try {
      return document.execCommand('copy');
    } catch (error) {
      return false;
    }
  }

  function showCopyResult(copied) {
    window.alert(
      copied
        ? partnersStorefrontsStatus.copySuccessMessage
        : partnersStorefrontsStatus.copyFailureMessage
    );
  }

  function partnersStorefrontsCopyToClipboard() {
    var copyText = document.getElementById('partners_storefronts_status_log');
    if (!copyText) {
      return;
    }

    var text = copyText.value;
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(function () {
        showCopyResult(true);
      }).catch(function () {
        showCopyResult(legacyCopy(copyText));
      });
      return;
    }

    showCopyResult(legacyCopy(copyText));
  }

  document.addEventListener('DOMContentLoaded', function () {
    var button = document.getElementById('partners_storefronts_status_copy');
    if (button) {
      button.addEventListener('click', partnersStorefrontsCopyToClipboard);
    }
  });
})();
