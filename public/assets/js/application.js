document.addEventListener('DOMContentLoaded', function () {
  if (window.__campaignLeadProfilesInitialized) return;
  window.__campaignLeadProfilesInitialized = true;

  // 1. PREVIEW DE IMAGEM DE PERFIL (image_preview_input)
  const imagePreviewInput = document.getElementById('image_preview_input');
  const avatarPreview = document.getElementById('image_preview');
  const imagePreviewSubmit = document.getElementById('image_preview_submit');

  if (imagePreviewInput && avatarPreview) {
    imagePreviewInput.style.display = 'none';
    if (imagePreviewSubmit) {
      imagePreviewSubmit.style.display = 'none';
    }

    avatarPreview.addEventListener('click', function () {
      imagePreviewInput.click();
    });

    imagePreviewInput.addEventListener('change', function (event) {
      const file = event.target.files?.[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = function (e) {
          avatarPreview.src = e.target.result;
          if (imagePreviewSubmit) {
            imagePreviewSubmit.style.display = 'block';
          }
        };
        reader.readAsDataURL(file);
      }
    });
  }

  // 2. PREVIEW DA IMAGEM DA CAMPANHA (campaign_image_input)
  const campaignImageInput = document.getElementById('campaign_image_input');
  const campaignImagePreview = document.getElementById('image_preview');
  const previewPlaceholder = document.getElementById('preview_placeholder');

  if (campaignImageInput && campaignImagePreview && previewPlaceholder) {
    campaignImageInput.addEventListener('change', function (e) {
      const file = e.target.files?.[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = function (event) {
          campaignImagePreview.src = event.target.result;
          campaignImagePreview.classList.remove('hidden');
          previewPlaceholder.classList.add('hidden');
        };
        reader.readAsDataURL(file);
      }
    });
  }

  // 3. DROPDOWN CUSTOMIZADO DE PERFIS DE LEADS
  const trigger = document.getElementById('lead_profile_dropdown_trigger');
  const menu = document.getElementById('lead_profile_dropdown_menu');
  const chevron = document.getElementById('dropdown_chevron');
  const labelText = document.getElementById('dropdown_selected_text');
  const optionsContainer = document.getElementById('lead_profiles_options_container');
  const dropdownError = document.getElementById('lead_profile_dropdown_error');

  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text ?? '';
    return div.innerHTML;
  }

  function getCheckboxProfileName(cb) {
    if (cb.dataset.name && cb.dataset.name.trim() !== '') {
      return cb.dataset.name.trim();
    }

    const row = cb.closest('[data-profile-option-row]') || cb.closest('label') || cb.parentElement;
    const titleEl = row?.querySelector('[data-profile-name]') || row?.querySelector('span.font-semibold') || row?.querySelector('span');
    return titleEl ? titleEl.textContent.trim() : '';
  }

  function updateDropdownLabel() {
    if (!optionsContainer || !labelText) return;

    const checked = Array.from(optionsContainer.querySelectorAll('input[type="checkbox"].profile-checkbox')).filter(
      (cb) => cb.checked
    );

    const names = checked.map(getCheckboxProfileName).filter(Boolean);

    if (names.length === 0) {
      labelText.textContent = 'Selecione os perfis de leads';
      labelText.className = 'text-slate-400 text-sm';
    } else if (names.length === 1) {
      labelText.textContent = names[0];
      labelText.className = 'text-slate-700 dark:text-slate-200 font-semibold text-sm';
    } else {
      labelText.textContent = `${names.length} perfis selecionados`;
      labelText.className = 'text-slate-700 dark:text-slate-200 font-semibold text-sm';
    }
  }

  function buildProfileOptionRow(profile) {
    const row = document.createElement('div');
    row.setAttribute('data-profile-option-row', '');
    row.className =
      'flex items-center justify-between px-3 py-2 rounded-lg transition-all hover:bg-slate-50 dark:hover:bg-slate-800/50 has-[:checked]:bg-primary/5 group';

    const deleteUrl = profile.delete_url || `/lead-profiles/${profile.id}`;
    const safeName = escapeHtml(profile.name);

    row.innerHTML = `
      <label class="flex-1 flex items-center justify-between cursor-pointer pr-2">
        <input
          type="checkbox"
          name="campaign[lead_profile_ids][]"
          value="${escapeHtml(String(profile.id))}"
          class="sr-only profile-checkbox"
          data-name="${safeName}"
          checked
        />
        <div class="flex flex-col">
          <span data-profile-name class="text-sm font-semibold text-slate-700 dark:text-slate-200 group-has-[:checked]:text-primary transition-colors">
            ${safeName}
          </span>
          ${
            profile.description
              ? `<span class="text-xs text-slate-400 line-clamp-1">${escapeHtml(profile.description)}</span>`
              : ''
          }
        </div>
        <span class="material-symbols-outlined text-primary text-lg opacity-0 group-has-[:checked]:opacity-100 transition-all scale-75 group-has-[:checked]:scale-100">check_circle</span>
      </label>

      <button
        type="button"
        data-delete-profile-url="${escapeHtml(deleteUrl)}"
        title="Excluir perfil de lead"
        class="delete-lead-profile-btn p-1.5 rounded-lg text-slate-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-950/30 transition-colors"
      >
        <span class="material-symbols-outlined text-base">delete</span>
      </button>
    `;

    return row;
  }

  if (trigger && menu && optionsContainer) {
    updateDropdownLabel();

    trigger.addEventListener('click', function (e) {
      e.stopPropagation();
      const isHidden = menu.classList.contains('hidden');
      menu.classList.toggle('hidden', !isHidden);
      chevron?.classList.toggle('rotate-180', isHidden);
      if (!isHidden) {
        dropdownError?.classList.add('hidden');
      }
      updateDropdownLabel();
    });

    optionsContainer.addEventListener('change', function (e) {
      if (e.target.matches('input[type="checkbox"].profile-checkbox')) {
        updateDropdownLabel();
      }
    });

    optionsContainer.addEventListener('click', function (e) {
      const label = e.target.closest('label');
      if (!label || !optionsContainer.contains(label)) return;

      // Garante sincronização mesmo se o navegador alternar o estado logo após o click
      requestAnimationFrame(updateDropdownLabel);
    });

    // 4. EXCLUSÃO DE PERFIL DE LEAD VIA AJAX DENTRO DO DROPDOWN
    optionsContainer.addEventListener('click', async function (e) {
      const deleteBtn = e.target.closest('.delete-lead-profile-btn');
      if (!deleteBtn) return;

      e.preventDefault();
      e.stopPropagation();
      dropdownError?.classList.add('hidden');

      const url = deleteBtn.dataset.deleteProfileUrl;
      const row = deleteBtn.closest('[data-profile-option-row]');

      try {
        const formData = new FormData();
        formData.append('_method', 'DELETE');

        const response = await fetch(url, {
          method: 'POST',
          headers: {
            Accept: 'application/json',
          },
          body: formData,
        });

        const data = await response.json().catch(() => ({}));

        if (response.ok && data.deleted) {
          row?.remove();
          updateDropdownLabel();

          if (optionsContainer.querySelectorAll('[data-profile-option-row]').length === 0) {
            optionsContainer.innerHTML = `
              <div id="empty_lead_profiles_state" class="flex flex-col items-center justify-center py-6 px-4 text-center">
                <span class="material-symbols-outlined text-slate-300 text-3xl mb-1">group_off</span>
                <p class="text-xs text-slate-400 font-medium">Nenhum perfil criado ainda</p>
              </div>
            `;
          }
        } else if (dropdownError) {
          dropdownError.textContent =
            data.error || 'Não é possível excluir este perfil pois há campanhas vinculadas.';
          dropdownError.classList.remove('hidden');
        }
      } catch (err) {
        if (dropdownError) {
          dropdownError.textContent = 'Erro de comunicação ao tentar excluir o perfil.';
          dropdownError.classList.remove('hidden');
        }
      }
    });

    document.addEventListener('click', function (e) {
      if (!menu.contains(e.target) && !trigger.contains(e.target)) {
        menu.classList.add('hidden');
        chevron?.classList.remove('rotate-180');
        dropdownError?.classList.add('hidden');
      }
    });
  }

  // 5. MODAL + AJAX PARA CRIAR NOVO PERFIL DE LEAD SEM RECARREGAR
  const openModalBtn = document.getElementById('open_new_profile_modal');
  const modal = document.getElementById('new_profile_modal');
  const closeModalBtn = document.getElementById('close_new_profile_modal');
  const cancelModalBtn = document.getElementById('cancel_new_profile');
  const modalForm = document.getElementById('new_profile_form');
  const modalErrors = document.getElementById('new_profile_errors');

  function closeModal() {
    if (!modal) return;
    modal.classList.add('hidden');
    modalForm?.reset();
    modalErrors?.classList.add('hidden');
  }

  if (openModalBtn && modal) {
    openModalBtn.addEventListener('click', () => {
      dropdownError?.classList.add('hidden');
      modal.classList.remove('hidden');
    });
    closeModalBtn?.addEventListener('click', closeModal);
    cancelModalBtn?.addEventListener('click', closeModal);
  }

  if (modalForm && optionsContainer) {
    modalForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      modalErrors?.classList.add('hidden');

      try {
        const response = await fetch(modalForm.action, {
          method: 'POST',
          headers: {
            Accept: 'application/json',
          },
          body: new FormData(modalForm),
        });

        const data = await response.json().catch(() => ({}));

        if (response.ok && data.id) {
          document.getElementById('empty_lead_profiles_state')?.remove();
          optionsContainer.appendChild(buildProfileOptionRow(data));
          updateDropdownLabel();
          closeModal();
        } else if (modalErrors) {
          const messages = data.errors
            ? Object.values(data.errors)
                .flat()
                .map((msg) => `• ${escapeHtml(String(msg))}`)
                .join('<br>')
            : `• ${escapeHtml(data.message || data.error || 'Não foi possível salvar o perfil.')}`;
          modalErrors.innerHTML = messages;
          modalErrors.classList.remove('hidden');
        }
      } catch (err) {
        if (modalErrors) {
          modalErrors.innerHTML = '• Erro de comunicação ao salvar o perfil.';
          modalErrors.classList.remove('hidden');
        }
      }
    });
  }

  // 6. REMOÇÃO DA RELAÇÃO CAMPANHA <-> PERFIL DE LEAD VIA AJAX (show.phtml)
  document.addEventListener('click', async function (e) {
    const detachBtn = e.target.closest('.detach-lead-profile-btn');
    if (!detachBtn) return;

    const url = detachBtn.dataset.detachUrl;
    const card = detachBtn.closest('[data-attached-profile-card]');

    try {
      const formData = new FormData();
      formData.append('_method', 'DELETE');

      const response = await fetch(url, {
        method: 'POST',
        headers: {
          Accept: 'application/json',
        },
        body: formData,
      });

      if (response.ok && card) {
        card.remove();
        const grid = document.getElementById('attached_profiles_grid');
        if (grid && grid.children.length === 0) {
          grid.outerHTML =
            '<p class="text-sm text-slate-400">Nenhum perfil de lead vinculado a esta campanha.</p>';
        }
      }
    } catch (err) {
      // Falha silenciosa preservada para não quebrar fluxo existente
    }
  });
});