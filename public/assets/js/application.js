document.addEventListener("DOMContentLoaded", function () {
  const imagePreviewInput = document.getElementById("image_preview_input");
  const preview = document.getElementById("image_preview");
  const imagePreviewSubmit = document.getElementById("image_preview_submit");

  if (!(imagePreviewInput && preview)) return;

  imagePreviewInput.style.display = "none";
  imagePreviewSubmit.style.display = "none";

  preview.addEventListener("click", function () {
    imagePreviewInput.click();
  });

  imagePreviewInput.addEventListener("change", function (event) {
    const file = event.target.files[0];
    if (file) {
      const reader = new FileReader();
      reader.onload = function (e) {
        document.getElementById("image_preview").src = e.target.result;
        imagePreviewSubmit.style.display = "block";
      };
      reader.readAsDataURL(file);
    }
  });
});

//

document.addEventListener('DOMContentLoaded', function () {
  // 1. PREVIEW DA IMAGEM DA CAMPANHA
  const imageInput = document.getElementById('campaign_image_input');
  const imagePreview = document.getElementById('image_preview');
  const previewPlaceholder = document.getElementById('preview_placeholder');

  if (imageInput && imagePreview && previewPlaceholder) {
    imageInput.addEventListener('change', function (e) {
      const file = e.target.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = function (event) {
          imagePreview.src = event.target.result;
          imagePreview.classList.remove('hidden');
          previewPlaceholder.classList.add('hidden');
        };
        reader.readAsDataURL(file);
      }
    });
  }

  // 2. DROPDOWN CUSTOMIZADO DE PERFIS DE LEADS
  const trigger = document.getElementById('lead_profile_dropdown_trigger');
  const menu = document.getElementById('lead_profile_dropdown_menu');
  const chevron = document.getElementById('dropdown_chevron');
  const labelText = document.getElementById('dropdown_selected_text');
  const optionsContainer = document.getElementById('lead_profiles_options_container');

  function updateDropdownLabel() {
    if (!optionsContainer || !labelText) return;

    const checked = Array.from(optionsContainer.querySelectorAll('.profile-checkbox')).filter(
      (cb) => cb.checked
    );

    if (checked.length === 0) {
      labelText.textContent = 'Selecione os perfis de leads';
      labelText.className = 'text-slate-400 text-sm';
    } else if (checked.length === 1) {
      labelText.textContent = checked[0].dataset.name;
      labelText.className = 'text-slate-700 dark:text-slate-200 font-semibold text-sm';
    } else {
      labelText.textContent = `${checked.length} perfis selecionados`;
      labelText.className = 'text-slate-700 dark:text-slate-200 font-semibold text-sm';
    }
  }

  if (trigger && menu && optionsContainer) {
    // Atualiza o rótulo inicial (importante no edit.phtml onde já há perfis marcados)
    updateDropdownLabel();

    trigger.addEventListener('click', function (e) {
      e.stopPropagation();
      const isHidden = menu.classList.contains('hidden');
      menu.classList.toggle('hidden', !isHidden);
      chevron?.classList.toggle('rotate-180', isHidden);
    });

    // Delegação de evento para funcionar também com os perfis criados via AJAX
    optionsContainer.addEventListener('change', function (e) {
      if (e.target.classList.contains('profile-checkbox')) {
        updateDropdownLabel();
      }
    });

    document.addEventListener('click', function (e) {
      if (!menu.contains(e.target) && !trigger.contains(e.target)) {
        menu.classList.add('hidden');
        chevron?.classList.remove('rotate-180');
      }
    });
  }

  // 3. MODAL + AJAX PARA CRIAR NOVO PERFIL DE LEAD SEM RECARREGAR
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
    openModalBtn.addEventListener('click', () => modal.classList.remove('hidden'));
    closeModalBtn?.addEventListener('click', closeModal);
    cancelModalBtn?.addEventListener('click', closeModal);
  }

  if (modalForm && optionsContainer) {
    modalForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      modalErrors?.classList.add('hidden');

      const response = await fetch(modalForm.action, {
        method: 'POST',
        headers: {
          Accept: 'application/json',
        },
        body: new FormData(modalForm),
      });

      const data = await response.json();

      if (response.ok && data.id) {
        document.getElementById('empty_lead_profiles_state')?.remove();

        const label = document.createElement('label');
        label.className =
          'flex items-center justify-between px-3 py-2 rounded-lg cursor-pointer transition-all hover:bg-slate-50 dark:hover:bg-slate-800/50 has-[:checked]:bg-primary/5 group';

        label.innerHTML = `
          <input
            type="checkbox"
            name="campaign[lead_profile_ids][]"
            value="${data.id}"
            class="hidden profile-checkbox"
            data-name="${escapeHtml(data.name)}"
            checked
          />
          <div class="flex flex-col">
            <span class="text-sm font-semibold text-slate-700 dark:text-slate-200 group-has-[:checked]:text-primary transition-colors">
              ${escapeHtml(data.name)}
            </span>
            ${
              data.description
                ? `<span class="text-xs text-slate-400 line-clamp-1">${escapeHtml(data.description)}</span>`
                : ''
            }
          </div>
          <span class="material-symbols-outlined text-primary text-lg opacity-0 group-has-[:checked]:opacity-100 transition-all scale-75 group-has-[:checked]:scale-100">check_circle</span>
        `;

        optionsContainer.appendChild(label);
        updateDropdownLabel();
        closeModal();
      } else if (data.errors && modalErrors) {
        const messages = Object.values(data.errors)
          .map((msg) => `• ${escapeHtml(String(msg))}`)
          .join('<br>');
        modalErrors.innerHTML = messages;
        modalErrors.classList.remove('hidden');
      }
    });
  }

  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }
});
