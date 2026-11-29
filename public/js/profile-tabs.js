(() => {
  'use strict';

  const shell = document.querySelector('[data-profile-shell]');
  if (!shell) return;

  const accountTabBtn = shell.querySelector('[data-profile-tab="account"]');
  const passwordTabBtn = shell.querySelector('[data-profile-tab="password"]');
  const accountPanel = shell.querySelector('[data-profile-panel="account"]');
  const passwordPanel = shell.querySelector('[data-profile-panel="password"]');
  const accountForm = shell.querySelector('form[data-profile-form="account"]');
  const passwordForm = shell.querySelector('form[data-profile-form="password"]');
  const dirtyDots = {
    account: shell.querySelector('[data-dirty-dot="account"]'),
    password: shell.querySelector('[data-dirty-dot="password"]'),
  };

  const verifyDialog = document.getElementById('profile-email-verify-dialog');
  const verifyDesc = document.getElementById('profile-email-verify-desc');
  const verifyPasswordInput = document.getElementById('profile-verify-password-input');
  const verifyPasswordError = document.getElementById('profile-verify-password-error');
  const hiddenAccountCurrentPassword = document.getElementById('profile-current-password');

  const unsavedDialog = document.getElementById('profile-unsaved-dialog');
  const unsavedDesc = document.getElementById('profile-unsaved-desc');

  if (!accountTabBtn || !passwordTabBtn || !accountPanel || !passwordPanel || !accountForm || !passwordForm) {
    return;
  }

  let activeTab = shell.dataset.initialTab === 'password' ? 'password' : 'account';
  let pendingTargetTab = null;
  let submitting = false;

  const embedded = window.parent !== window && window.frameElement?.hasAttribute('data-editor-frame');

  const notifyParent = (payload) => {
    if (!embedded) return;
    try {
      window.parent.postMessage(payload, location.origin);
    } catch (_) {}
  };

  const normalizeEmail = (val) => String(val ?? '').trim().toLowerCase();

  let originalEmail = accountForm.dataset.originalEmail || accountForm.querySelector('[name="email"]')?.value || '';
  const readAccountValues = () => ({
    name: accountForm.querySelector('[name="name"]')?.value ?? '',
    email: accountForm.querySelector('[name="email"]')?.value ?? '',
    timezone: accountForm.querySelector('[name="timezone"]')?.value ?? '',
  });
  let accountBaseline = readAccountValues();

  const isAccountDirty = () => {
    const cur = readAccountValues();
    return cur.name !== accountBaseline.name
      || cur.email !== accountBaseline.email
      || cur.timezone !== accountBaseline.timezone;
  };

  const isPasswordDirty = () => ['current_password', 'password', 'password_confirmation'].some(
    name => (passwordForm.querySelector(`[name="${name}"]`)?.value ?? '') !== ''
  );

  const isTabDirty = (tab) => (tab === 'password' ? isPasswordDirty() : isAccountDirty());

  const syncDirtyIndicators = () => {
    const accDirty = isAccountDirty();
    const pwdDirty = isPasswordDirty();
    if (dirtyDots.account) dirtyDots.account.hidden = !accDirty;
    if (dirtyDots.password) dirtyDots.password.hidden = !pwdDirty;
    notifyParent({ workEditor: (accDirty || pwdDirty) ? 'dirty' : 'clean' });
  };

  const clearFieldError = (form, field) => {
    const input = form.querySelector(`[name="${CSS.escape(field)}"]`);
    if (input) {
      input.removeAttribute('aria-invalid');
      const wrap = input.closest('.field');
      wrap?.querySelectorAll('small.error').forEach(el => el.remove());
    }
  };

  const clearFormErrors = (form) => {
    form.querySelectorAll('[aria-invalid="true"]').forEach(el => el.removeAttribute('aria-invalid'));
    form.querySelectorAll('small.error').forEach(el => el.remove());
    form.querySelectorAll('.notice.errors[data-profile-inline-alert]').forEach(el => el.remove());
  };

  const renderFormErrors = (form, errors) => {
    clearFormErrors(form);
    if (!errors || typeof errors !== 'object') return;
    let firstInvalid = null;

    Object.entries(errors).forEach(([field, messages]) => {
      const msg = Array.isArray(messages) ? messages[0] : String(messages || '');
      if (!msg) return;

      const input = [...form.querySelectorAll(`[name="${CSS.escape(field)}"]`)]
        .find(el => el.type !== 'hidden' && !el.disabled);

      if (input) {
        input.setAttribute('aria-invalid', 'true');
        const container = input.closest('.field') || input.parentElement;
        const small = document.createElement('small');
        small.className = 'error';
        small.textContent = msg;
        small.id = `${input.id || field}-ajax-error`;
        input.setAttribute('aria-describedby', small.id);
        container?.appendChild(small);
        if (!firstInvalid) firstInvalid = input;
      } else {
        const alert = document.createElement('div');
        alert.className = 'notice errors';
        alert.dataset.profileInlineAlert = '1';
        alert.setAttribute('role', 'alert');
        alert.style.margin = '0.75rem 0';
        alert.textContent = msg;
        form.prepend(alert);
      }
    });

    firstInvalid?.focus();
  };

  // Prevent stale server error highlighting across tabs on initial load
  if (activeTab === 'account') {
    clearFieldError(passwordForm, 'current_password');
  }

  const activateTab = (tab) => {
    activeTab = tab === 'password' ? 'password' : 'account';
    const isAccount = activeTab === 'account';

    accountTabBtn.classList.toggle('is-active', isAccount);
    accountTabBtn.setAttribute('aria-selected', String(isAccount));
    accountPanel.hidden = !isAccount;

    passwordTabBtn.classList.toggle('is-active', !isAccount);
    passwordTabBtn.setAttribute('aria-selected', String(!isAccount));
    passwordPanel.hidden = isAccount;

    if (!embedded && window.history?.replaceState) {
      const url = new URL(location.href);
      if (isAccount) url.searchParams.delete('tab');
      else url.searchParams.set('tab', 'password');
      history.replaceState(null, '', url.toString());
    }

    const focusTarget = (isAccount ? accountPanel : passwordPanel).querySelector('input:not([type="hidden"]):not([disabled])');
    focusTarget?.focus();
  };

  const discardTabChanges = (tab) => {
    if (tab === 'account') {
      const nameInput = accountForm.querySelector('[name="name"]');
      const emailInput = accountForm.querySelector('[name="email"]');
      const tzSelect = accountForm.querySelector('[name="timezone"]');
      const tzSearch = accountForm.querySelector('.timezone-search-input');

      if (nameInput) nameInput.value = accountBaseline.name;
      if (emailInput) emailInput.value = accountBaseline.email;
      if (tzSelect) {
        tzSelect.value = accountBaseline.timezone;
        if (tzSearch) tzSearch.value = accountBaseline.timezone;
        tzSelect.dispatchEvent(new Event('change', { bubbles: true }));
      }
      if (hiddenAccountCurrentPassword) hiddenAccountCurrentPassword.value = '';
      clearFormErrors(accountForm);
    } else {
      ['current_password', 'password', 'password_confirmation'].forEach(name => {
        const input = passwordForm.querySelector(`[name="${name}"]`);
        if (input) input.value = '';
      });
      clearFormErrors(passwordForm);
    }
    syncDirtyIndicators();
  };

  const setFormBusy = (form, busy) => {
    const btn = form.querySelector('button[type="submit"]');
    if (!btn) return;
    if (busy) {
      btn.dataset.originalLabel = btn.textContent;
      btn.disabled = true;
      btn.textContent = 'Đang lưu…';
      form.setAttribute('aria-busy', 'true');
    } else {
      btn.disabled = false;
      if (btn.dataset.originalLabel) {
        btn.textContent = btn.dataset.originalLabel;
        delete btn.dataset.originalLabel;
      }
      form.removeAttribute('aria-busy');
    }
  };

  const showToastSafe = (msg, type = 'success') => {
    if (window.showToast) {
      window.showToast(msg, type);
    } else if (embedded && window.parent?.showToast) {
      window.parent.showToast(msg, type);
    }
  };

  const updateAccountNameDisplay = (newName) => {
    if (!newName) return;
    document.querySelectorAll('[data-account-name]').forEach(el => {
      el.textContent = newName;
    });
    if (embedded) {
      try {
        window.parent.document.querySelectorAll('[data-account-name]').forEach(el => {
          el.textContent = newName;
        });
      } catch (_) {}
    }
  };

  const askEmailVerifyPassword = (fromEmail, toEmail) => new Promise((resolve) => {
    if (!verifyDialog || typeof verifyDialog.showModal !== 'function') {
      const promptPwd = window.prompt('Bạn đang đổi Email. Vui lòng nhập mật khẩu hiện tại để xác thực:');
      if (!promptPwd) return resolve(null);
      if (hiddenAccountCurrentPassword) hiddenAccountCurrentPassword.value = promptPwd;
      return resolve(promptPwd);
    }

    if (verifyDesc) {
      verifyDesc.innerHTML = '';
      verifyDesc.append('Bạn đang thay đổi địa chỉ Email từ ');
      const fromStrong = document.createElement('strong');
      fromStrong.textContent = fromEmail;
      verifyDesc.append(fromStrong, ' sang ');
      const toStrong = document.createElement('strong');
      toStrong.textContent = toEmail;
      verifyDesc.append(toStrong, '. Vui lòng nhập mật khẩu hiện tại để xác thực trước khi lưu.');
    }

    if (verifyPasswordInput) verifyPasswordInput.value = '';
    if (verifyPasswordError) {
      verifyPasswordError.textContent = '';
      verifyPasswordError.hidden = true;
    }

    const cleanup = () => {
      verifyDialog.removeEventListener('cancel', onCancel);
      verifyDialog.querySelectorAll('[data-verify-cancel]').forEach(el => el.removeEventListener('click', onCancelBtn));
      verifyDialog.querySelector('[data-verify-confirm]')?.removeEventListener('click', onConfirm);
      verifyPasswordInput?.removeEventListener('keydown', onKeydown);
    };

    const finish = (pwd) => {
      cleanup();
      if (verifyDialog.open) verifyDialog.close();
      resolve(pwd);
    };

    const onCancel = (e) => {
      e.preventDefault();
      finish(null);
    };
    const onCancelBtn = () => finish(null);
    const onConfirm = () => {
      const val = verifyPasswordInput?.value ?? '';
      if (!val.trim()) {
        if (verifyPasswordError) {
          verifyPasswordError.textContent = 'Vui lòng nhập mật khẩu hiện tại.';
          verifyPasswordError.hidden = false;
        }
        verifyPasswordInput?.focus();
        return;
      }
      if (hiddenAccountCurrentPassword) hiddenAccountCurrentPassword.value = val;
      finish(val);
    };
    const onKeydown = (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        onConfirm();
      }
    };

    verifyDialog.addEventListener('cancel', onCancel);
    verifyDialog.querySelectorAll('[data-verify-cancel]').forEach(el => el.addEventListener('click', onCancelBtn));
    verifyDialog.querySelector('[data-verify-confirm]')?.addEventListener('click', onConfirm);
    verifyPasswordInput?.addEventListener('keydown', onKeydown);

    verifyDialog.showModal();
    verifyPasswordInput?.focus();
  });

  const reopenEmailVerifyWithError = (errorMsg) => new Promise((resolve) => {
    if (!verifyDialog || typeof verifyDialog.showModal !== 'function') {
      showToastSafe(errorMsg, 'error');
      return resolve(null);
    }

    if (verifyPasswordInput) verifyPasswordInput.value = '';
    if (verifyPasswordError) {
      verifyPasswordError.textContent = errorMsg;
      verifyPasswordError.hidden = false;
    }

    const cleanup = () => {
      verifyDialog.removeEventListener('cancel', onCancel);
      verifyDialog.querySelectorAll('[data-verify-cancel]').forEach(el => el.removeEventListener('click', onCancelBtn));
      verifyDialog.querySelector('[data-verify-confirm]')?.removeEventListener('click', onConfirm);
      verifyPasswordInput?.removeEventListener('keydown', onKeydown);
    };

    const finish = (pwd) => {
      cleanup();
      if (verifyDialog.open) verifyDialog.close();
      resolve(pwd);
    };

    const onCancel = (e) => {
      e.preventDefault();
      finish(null);
    };
    const onCancelBtn = () => finish(null);
    const onConfirm = () => {
      const val = verifyPasswordInput?.value ?? '';
      if (!val.trim()) {
        if (verifyPasswordError) {
          verifyPasswordError.textContent = 'Vui lòng nhập mật khẩu hiện tại.';
          verifyPasswordError.hidden = false;
        }
        verifyPasswordInput?.focus();
        return;
      }
      if (hiddenAccountCurrentPassword) hiddenAccountCurrentPassword.value = val;
      finish(val);
    };
    const onKeydown = (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        onConfirm();
      }
    };

    verifyDialog.addEventListener('cancel', onCancel);
    verifyDialog.querySelectorAll('[data-verify-cancel]').forEach(el => el.addEventListener('click', onCancelBtn));
    verifyDialog.querySelector('[data-verify-confirm]')?.addEventListener('click', onConfirm);
    verifyPasswordInput?.addEventListener('keydown', onKeydown);

    verifyDialog.showModal();
    verifyPasswordInput?.focus();
  });

  const submitAjaxForm = async (form) => {
    const csrf = form.querySelector('[name="_token"]')?.value
      || document.querySelector('meta[name="csrf-token"]')?.content
      || '';
    const formData = new FormData(form);
    const response = await fetch(form.action, {
      method: 'POST',
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrf,
      },
      body: formData,
      credentials: 'same-origin',
    });

    const data = await response.json().catch(() => ({}));
    return { response, data };
  };

  const saveAccountTab = async () => {
    if (submitting) return false;
    clearFormErrors(accountForm);

    if (!accountForm.reportValidity()) return false;

    const currentEmail = accountForm.querySelector('[name="email"]')?.value ?? '';
    const emailChanged = normalizeEmail(currentEmail) !== normalizeEmail(originalEmail);

    if (!emailChanged && hiddenAccountCurrentPassword) {
      hiddenAccountCurrentPassword.value = '';
    }

    if (emailChanged) {
      const pwd = await askEmailVerifyPassword(originalEmail, currentEmail);
      if (pwd === null) {
        return false;
      }
    }

    while (true) {
      submitting = true;
      setFormBusy(accountForm, true);
      try {
        const { response, data } = await submitAjaxForm(accountForm);

        if (response.status === 422 && data?.errors) {
          setFormBusy(accountForm, false);
          submitting = false;

          if (emailChanged && data.errors.current_password && !data.errors.name && !data.errors.email && !data.errors.timezone) {
            const retryPwd = await reopenEmailVerifyWithError(data.errors.current_password[0] || 'Mật khẩu hiện tại không đúng.');
            if (retryPwd === null) {
              if (hiddenAccountCurrentPassword) hiddenAccountCurrentPassword.value = '';
              return false;
            }
            continue;
          }

          renderFormErrors(accountForm, data.errors);
          showToastSafe(data.message || 'Vui lòng kiểm tra lại thông tin tài khoản.', 'error');
          if (hiddenAccountCurrentPassword) hiddenAccountCurrentPassword.value = '';
          return false;
        }

        if (!response.ok || !data?.success) {
          throw new Error(data?.message || 'Không thể cập nhật thông tin tài khoản.');
        }

        if (data.user) {
          originalEmail = data.user.email;
          accountForm.dataset.originalEmail = data.user.email;
          const nameInput = accountForm.querySelector('[name="name"]');
          const emailInput = accountForm.querySelector('[name="email"]');
          const tzSelect = accountForm.querySelector('[name="timezone"]');
          const tzSearch = accountForm.querySelector('.timezone-search-input');
          if (nameInput) nameInput.value = data.user.name;
          if (emailInput) emailInput.value = data.user.email;
          if (tzSelect) {
            tzSelect.value = data.user.timezone;
            if (tzSearch) tzSearch.value = data.user.timezone;
            tzSelect.dispatchEvent(new Event('change', { bubbles: true }));
          }
          accountBaseline = readAccountValues();
          updateAccountNameDisplay(data.user.name);
        } else {
          accountBaseline = readAccountValues();
        }

        if (hiddenAccountCurrentPassword) hiddenAccountCurrentPassword.value = '';
        syncDirtyIndicators();
        notifyParent({ workEditor: 'profile-saved', tab: 'account', name: data.user?.name });
        showToastSafe(data.message || 'Đã cập nhật hồ sơ.', 'success');

        if (data.requires_verification && data.redirect_url) {
          setTimeout(() => {
            (window.top || window).location.href = data.redirect_url;
          }, 500);
          return false;
        }

        return true;
      } catch (err) {
        showToastSafe(err?.message || 'Có lỗi xảy ra khi lưu thông tin.', 'error');
        return false;
      } finally {
        setFormBusy(accountForm, false);
        submitting = false;
      }
    }
  };

  const savePasswordTab = async () => {
    if (submitting) return false;
    clearFormErrors(passwordForm);

    if (!passwordForm.reportValidity()) return false;

    submitting = true;
    setFormBusy(passwordForm, true);
    try {
      const { response, data } = await submitAjaxForm(passwordForm);

      if (response.status === 422 && data?.errors) {
        renderFormErrors(passwordForm, data.errors);
        showToastSafe(data.message || 'Vui lòng kiểm tra lại thông tin mật khẩu.', 'error');
        return false;
      }

      if (!response.ok || !data?.success) {
        throw new Error(data?.message || 'Không thể đổi mật khẩu.');
      }

      discardTabChanges('password');
      notifyParent({ workEditor: 'profile-saved', tab: 'password' });
      showToastSafe(data.message || 'Đã đổi mật khẩu và kết thúc các phiên đăng nhập khác.', 'success');
      return true;
    } catch (err) {
      showToastSafe(err?.message || 'Có lỗi xảy ra khi đổi mật khẩu.', 'error');
      return false;
    } finally {
      setFormBusy(passwordForm, false);
      submitting = false;
    }
  };

  const saveActiveTab = () => (activeTab === 'password' ? savePasswordTab() : saveAccountTab());

  const showUnsavedSwitchDialog = (targetTab) => {
    if (!unsavedDialog || typeof unsavedDialog.showModal !== 'function') {
      const wantSave = window.confirm('Bạn có thay đổi chưa lưu ở tab hiện tại. Nhấn OK để lưu trước khi chuyển tab, hoặc Cancel để hủy.');
      if (wantSave) {
        saveActiveTab().then(ok => { if (ok) activateTab(targetTab); });
      }
      return;
    }

    pendingTargetTab = targetTab;
    const fromLabel = activeTab === 'account' ? 'Thông tin tài khoản' : 'Đổi mật khẩu';
    const toLabel = targetTab === 'account' ? 'Thông tin tài khoản' : 'Đổi mật khẩu';

    if (unsavedDesc) {
      unsavedDesc.textContent = `Bạn có thay đổi chưa lưu ở tab "${fromLabel}". Bạn muốn lưu lại, bỏ thay đổi hay ở lại trước khi chuyển sang tab "${toLabel}"?`;
    }

    unsavedDialog.showModal();
    unsavedDialog.querySelector('[data-unsaved-action="stay"]')?.focus();
  };

  // Capture Escape so inner sub-dialogs close cleanly without dismissing the parent #page-editor popup
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    if (verifyDialog?.open || unsavedDialog?.open) {
      e.preventDefault();
      e.stopImmediatePropagation();
      if (verifyDialog?.open) {
        verifyDialog.dispatchEvent(new Event('cancel', { cancelable: true }));
      } else if (unsavedDialog?.open) {
        pendingTargetTab = null;
        unsavedDialog.close();
      }
    }
  }, true);

  unsavedDialog?.addEventListener('cancel', (e) => {
    e.preventDefault();
    pendingTargetTab = null;
    unsavedDialog.close();
  });

  unsavedDialog?.querySelectorAll('[data-unsaved-action]').forEach(btn => {
    btn.addEventListener('click', async () => {
      const action = btn.dataset.unsavedAction;
      const dest = pendingTargetTab;
      if (action === 'stay') {
        pendingTargetTab = null;
        unsavedDialog.close();
        return;
      }
      if (action === 'discard') {
        pendingTargetTab = null;
        unsavedDialog.close();
        discardTabChanges(activeTab);
        if (dest) activateTab(dest);
        return;
      }
      if (action === 'save') {
        unsavedDialog.close();
        const saved = await saveActiveTab();
        pendingTargetTab = null;
        if (saved && dest) {
          activateTab(dest);
        }
      }
    });
  });

  [accountTabBtn, passwordTabBtn].forEach(btn => {
    btn.addEventListener('click', () => {
      const targetTab = btn.dataset.profileTab;
      if (!targetTab || targetTab === activeTab) return;
      if (isTabDirty(activeTab)) {
        showUnsavedSwitchDialog(targetTab);
        return;
      }
      activateTab(targetTab);
    });
  });

  accountForm.addEventListener('submit', (e) => {
    e.preventDefault();
    saveAccountTab();
  });

  passwordForm.addEventListener('submit', (e) => {
    e.preventDefault();
    savePasswordTab();
  });

  for (const evt of ['input', 'change']) {
    accountForm.addEventListener(evt, syncDirtyIndicators);
    passwordForm.addEventListener(evt, syncDirtyIndicators);
  }

  window.addEventListener('beforeunload', (e) => {
    if (window.self === window.top && (isAccountDirty() || isPasswordDirty())) {
      e.preventDefault();
      e.returnValue = '';
    }
  });

  syncDirtyIndicators();
})();
