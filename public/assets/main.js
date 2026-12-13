document.addEventListener('DOMContentLoaded', () => {
  const menu = document.querySelector('[data-context-menu]');
  const menuDownload = menu?.querySelector('[data-ctx-download]');
  const menuReplaceBtn = menu?.querySelector('[data-ctx-file-only]');

  const overlay = document.querySelector('[data-modal-overlay]');
  const modalForm = overlay?.querySelector('[data-modal-form]');
  const modalTitle = overlay?.querySelector('[data-modal-title]');
  const modalText = overlay?.querySelector('[data-modal-text]');
  const textGroup = overlay?.querySelector('[data-modal-group="text"]');
  const textLabel = overlay?.querySelector('[data-modal-input-label]');
  const textInput = overlay?.querySelector('[data-modal-input]');
  const hintEl = overlay?.querySelector('[data-modal-hint]');
  const errorEl = overlay?.querySelector('[data-modal-error]');
  const fileGroup = overlay?.querySelector('[data-modal-group="file"]');
  const fileInput = overlay?.querySelector('[data-modal-file]');
  const fileErrorEl = overlay?.querySelector('[data-modal-file-error]');
  const submitBtn = overlay?.querySelector('[data-modal-submit]');

  const actionInput = modalForm?.querySelector('[data-modal-action]');
  const sourceInput = modalForm?.querySelector('[data-modal-source]');
  const targetInput = modalForm?.querySelector('[data-modal-target]');

  let activeTarget = null;
  let activeTriggerBtn = null;
  let selectedRow = null;
  let validationMode = null;

  const clearSelectedRow = () => {
    if (selectedRow instanceof HTMLElement) {
      selectedRow.classList.remove('resource-row-selected');
      selectedRow = null;
    }
  };

  const setSelectedRow = (row) => {
    clearSelectedRow();
    if (row instanceof HTMLElement) {
      row.classList.add('resource-row-selected');
      selectedRow = row;
    }
  };

  const setFieldError = (message) => {
    if (!(errorEl instanceof HTMLElement)) {
      return;
    }
    if (message) {
      errorEl.textContent = message;
      errorEl.hidden = false;
    } else {
      errorEl.textContent = '';
      errorEl.hidden = true;
    }
  };

  const setFileError = (message) => {
    if (!(fileErrorEl instanceof HTMLElement)) {
      return;
    }
    if (message) {
      fileErrorEl.textContent = message;
      fileErrorEl.hidden = false;
    } else {
      fileErrorEl.textContent = '';
      fileErrorEl.hidden = true;
    }
  };

  const validateTextInput = () => {
    if (!validationMode || !(textInput instanceof HTMLInputElement)) {
      return true;
    }
    const trimmed = textInput.value.trim();

    if (validationMode === 'item-name') {
      if (trimmed === '') {
        setFieldError('Имя не может быть пустым.');
        return false;
      }
      if (trimmed.includes('/') || trimmed.includes('\\')) {
        setFieldError('Имя не должно содержать символы «/» и «\\».');
        return false;
      }
      setFieldError('');
      return true;
    }

    if (validationMode === 'target-dir') {
      if (trimmed === '') {
        setFieldError('Укажите путь директории (например, / или /папка).');
        return false;
      }
      if (!trimmed.startsWith('/')) {
        setFieldError('Путь должен начинаться с символа «/».');
        return false;
      }
      setFieldError('');
      return true;
    }

    setFieldError('');
    return true;
  };

  const closeMenu = () => {
    if (!(menu instanceof HTMLElement)) {
      return;
    }
    menu.hidden = true;
    activeTarget = null;
    clearSelectedRow();
    if (activeTriggerBtn instanceof HTMLElement) {
      activeTriggerBtn.setAttribute('aria-expanded', 'false');
      activeTriggerBtn = null;
    }
  };

  const openMenuAt = (x, y, meta, triggerBtn = null, rowEl = null) => {
    if (!(menu instanceof HTMLElement) || !(menuDownload instanceof HTMLAnchorElement)) {
      return;
    }

    closeMenu();
    activeTarget = meta;
    activeTriggerBtn = triggerBtn;
    setSelectedRow(rowEl);

    if (activeTriggerBtn instanceof HTMLElement) {
      activeTriggerBtn.setAttribute('aria-expanded', 'true');
    }

    const encodedPath = encodeURIComponent(meta.path).replace(/%2F/g, '/');
    menuDownload.href = `${encodedPath}?action=download`;

    if (menuReplaceBtn instanceof HTMLElement) {
      menuReplaceBtn.hidden = meta.isDir;
    }

    menu.hidden = false;
    const rect = menu.getBoundingClientRect();
    const clampedX = Math.min(x, window.innerWidth - rect.width - 12);
    const clampedY = Math.min(y, window.innerHeight - rect.height - 12);

    menu.style.left = `${Math.max(12, clampedX)}px`;
    menu.style.top = `${Math.max(12, clampedY)}px`;
  };

  const closeModal = () => {
    if (!(overlay instanceof HTMLElement) || !(modalForm instanceof HTMLFormElement)) {
      return;
    }
    overlay.hidden = true;
    validationMode = null;
    setFieldError('');
    setFileError('');
    clearSelectedRow();
    modalForm.reset();
    if (textInput instanceof HTMLInputElement) {
      textInput.removeAttribute('name');
    }
  };

  const openModal = (config, keepRowSelection = false) => {
    if (
      !(overlay instanceof HTMLElement) ||
      !(modalForm instanceof HTMLFormElement) ||
      !(modalTitle instanceof HTMLElement) ||
      !(modalText instanceof HTMLElement) ||
      !(textGroup instanceof HTMLElement) ||
      !(textLabel instanceof HTMLElement) ||
      !(textInput instanceof HTMLInputElement) ||
      !(hintEl instanceof HTMLElement) ||
      !(fileGroup instanceof HTMLElement) ||
      !(fileInput instanceof HTMLInputElement) ||
      !(submitBtn instanceof HTMLButtonElement) ||
      !(actionInput instanceof HTMLInputElement) ||
      !(sourceInput instanceof HTMLInputElement) ||
      !(targetInput instanceof HTMLInputElement)
    ) {
      return;
    }

    const rowToKeep = keepRowSelection ? selectedRow : null;
    closeMenu();
    if (rowToKeep) {
      setSelectedRow(rowToKeep);
    }

    modalForm.reset();
    setFieldError('');
    setFileError('');
    validationMode = config.validationMode ?? null;

    modalTitle.textContent = config.title;
    actionInput.value = config.action;
    sourceInput.value = config.sourcePath ?? '';
    targetInput.value = config.targetPath ?? '';

    modalForm.enctype = config.multipart ? 'multipart/form-data' : 'application/x-www-form-urlencoded';

    if (config.description) {
      modalText.textContent = config.description;
      modalText.hidden = false;
    } else {
      modalText.textContent = '';
      modalText.hidden = true;
    }

    if (config.inputName) {
      textGroup.hidden = false;
      textLabel.textContent = config.inputLabel ?? 'Значение';
      textInput.name = config.inputName;
      textInput.value = config.inputValue ?? '';
      textInput.placeholder = config.placeholder ?? '';

      if (config.hint) {
        hintEl.textContent = config.hint;
        hintEl.hidden = false;
      } else {
        hintEl.textContent = '';
        hintEl.hidden = true;
      }
    } else {
      textGroup.hidden = true;
      textInput.removeAttribute('name');
      hintEl.textContent = '';
      hintEl.hidden = true;
    }

    fileGroup.hidden = !config.fileField;

    submitBtn.textContent = config.submitLabel ?? 'Сохранить';
    submitBtn.className = config.danger ? 'btn btn-danger' : 'btn btn-primary';

    overlay.hidden = false;

    if (!textGroup.hidden) {
      textInput.focus();
      textInput.select();
    } else if (!fileGroup.hidden) {
      fileInput.focus();
    } else {
      submitBtn.focus();
    }
  };

  const openActionModalForTarget = (actionType, meta) => {
    const label = meta.isCurrent ? `папку «${meta.name}»` : `«${meta.name}»`;

    if (actionType === 'rename') {
      openModal({
        title: 'Переименовать',
        action: 'rename_resource',
        sourcePath: meta.path,
        inputName: 'new_name',
        inputLabel: 'Новое название',
        inputValue: meta.name,
        placeholder: 'Введите новое имя',
        hint: 'Не может быть пустым и содержать символы «/» и «\\».',
        validationMode: 'item-name',
        submitLabel: 'Сохранить',
      }, true);
      return;
    }

    if (actionType === 'copy') {
      openModal({
        title: 'Копировать',
        action: 'copy_resource',
        sourcePath: meta.path,
        inputName: 'target_dir',
        inputLabel: 'Целевая директория',
        inputValue: meta.parent || '/',
        placeholder: '/папка',
        hint: 'Укажите путь от корня, например «/» или «/Документы».',
        validationMode: 'target-dir',
        submitLabel: 'Копировать',
      }, true);
      return;
    }

    if (actionType === 'move') {
      openModal({
        title: 'Переместить',
        action: 'move_resource',
        sourcePath: meta.path,
        inputName: 'target_dir',
        inputLabel: 'Целевая директория',
        inputValue: meta.parent || '/',
        placeholder: '/папка',
        hint: 'Укажите путь от корня, например «/» или «/Документы».',
        validationMode: 'target-dir',
        submitLabel: 'Переместить',
      }, true);
      return;
    }

    if (actionType === 'replace') {
      openModal({
        title: 'Заменить файл',
        action: 'replace_file',
        targetPath: meta.path,
        description: `Выбран файл ${label}. Новый файл заменит его.`,
        fileField: true,
        multipart: true,
        submitLabel: 'Заменить',
      }, true);
      return;
    }

    if (actionType === 'delete') {
      openModal({
        title: 'Удалить в корзину',
        action: 'delete_resource',
        targetPath: meta.path,
        description: `Переместить ${label} в корзину?`,
        submitLabel: 'Удалить',
        danger: true,
      }, true);
    }
  };

  // Кнопка «Создать папку»
  document.querySelector('[data-open-modal="create-folder"]')?.addEventListener('click', () => {
    openModal({
      title: 'Новая папка',
      action: 'create_folder',
      inputName: 'folder_name',
      inputLabel: 'Название папки',
      inputValue: '',
      placeholder: 'Имя папки',
      hint: 'Не может быть пустым и содержать символы «/» и «\\».',
      validationMode: 'item-name',
      submitLabel: 'Создать',
    });
  });

  // Валидация при наборе и отправке модальной формы
  textInput?.addEventListener('input', () => {
    if (validationMode) {
      validateTextInput();
    }
  });

  fileInput?.addEventListener('change', () => {
    setFileError('');
  });

  modalForm?.addEventListener('submit', (event) => {
    if (validationMode && !validateTextInput()) {
      event.preventDefault();
      textInput?.focus();
      return;
    }

    if (fileGroup instanceof HTMLElement && !fileGroup.hidden && fileInput instanceof HTMLInputElement) {
      if (!fileInput.files || fileInput.files.length === 0) {
        event.preventDefault();
        setFileError('Выберите файл для замены.');
        fileInput.focus();
      }
    }
  });

  // Выбор файла через системный диалог
  const uploadInput = document.querySelector('[data-upload-input]');
  const uploadFilename = document.querySelector('[data-upload-filename]');
  const uploadSubmit = document.querySelector('[data-upload-submit]');

  uploadInput?.addEventListener('change', () => {
    if (!(uploadInput instanceof HTMLInputElement)) {
      return;
    }
    const file = uploadInput.files?.[0] ?? null;
    if (uploadFilename instanceof HTMLElement) {
      uploadFilename.textContent = file ? file.name : '';
      uploadFilename.hidden = !file;
    }
    if (uploadSubmit instanceof HTMLElement) {
      uploadSubmit.hidden = !file;
    }
  });

  // Быстрый фильтр по элементам текущей папки
  const filterInput = document.querySelector('[data-filter-input]');
  const resourceRows = Array.from(document.querySelectorAll('[data-search-name]'));

  filterInput?.addEventListener('input', () => {
    if (!(filterInput instanceof HTMLInputElement)) {
      return;
    }
    const query = filterInput.value.trim().toLowerCase();
    resourceRows.forEach((row) => {
      if (!(row instanceof HTMLElement)) {
        return;
      }
      const name = row.dataset.searchName ?? '';
      row.hidden = query !== '' && !name.includes(query);
    });
  });

  // Клик по кнопкам «⋮» и элементам меню/модалки/тостов
  document.addEventListener('click', (event) => {
    const target = event.target;
    if (!(target instanceof Element)) {
      return;
    }

    const trigger = target.closest('[data-menu-trigger]');
    if (trigger instanceof HTMLElement) {
      event.preventDefault();
      event.stopPropagation();
      const rect = trigger.getBoundingClientRect();
      const rowEl = trigger.dataset.isCurrent === '1' ? null : trigger.closest('.resource-row');
      openMenuAt(rect.right, rect.bottom + 4, {
        path: trigger.dataset.path ?? '/',
        name: trigger.dataset.name ?? '',
        parent: trigger.dataset.parent ?? '/',
        isDir: trigger.dataset.isDir === '1',
        isCurrent: trigger.dataset.isCurrent === '1',
      }, trigger, rowEl);
      return;
    }

    const ctxActionBtn = target.closest('[data-ctx-action]');
    if (ctxActionBtn instanceof HTMLElement && activeTarget) {
      const actionType = ctxActionBtn.dataset.ctxAction ?? '';
      openActionModalForTarget(actionType, activeTarget);
      return;
    }

    if (
      target.closest('[data-modal-close]') ||
      target.closest('[data-modal-cancel]') ||
      (overlay instanceof HTMLElement && target === overlay)
    ) {
      closeModal();
      return;
    }

    const toastClose = target.closest('[data-toast-close]');
    if (toastClose instanceof HTMLElement) {
      toastClose.closest('[data-toast]')?.remove();
      return;
    }

    if (!target.closest('[data-context-menu]')) {
      closeMenu();
    }
  });

  // Правый клик по строке элемента
  document.addEventListener('contextmenu', (event) => {
    const target = event.target;
    if (!(target instanceof Element)) {
      return;
    }
    const row = target.closest('.resource-row');
    if (!(row instanceof HTMLElement)) {
      return;
    }
    const trigger = row.querySelector('[data-menu-trigger="item"]');
    if (!(trigger instanceof HTMLElement)) {
      return;
    }
    event.preventDefault();
    openMenuAt(event.clientX, event.clientY, {
      path: trigger.dataset.path ?? '/',
      name: trigger.dataset.name ?? '',
      parent: trigger.dataset.parent ?? '/',
      isDir: trigger.dataset.isDir === '1',
      isCurrent: false,
    }, null, row);
  });

  // Двойной клик по папке открывает её
  document.addEventListener('dblclick', (event) => {
    const target = event.target;
    if (!(target instanceof Element)) {
      return;
    }
    if (target.closest('a, button, input, select')) {
      return;
    }
    const row = target.closest('.resource-row-dir');
    if (row instanceof HTMLElement && row.dataset.folderUrl) {
      window.location.href = row.dataset.folderUrl;
    }
  });

  // Закрытие по Escape
  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
      return;
    }
    if (overlay instanceof HTMLElement && !overlay.hidden) {
      closeModal();
      return;
    }
    closeMenu();
  });

  // Автоскрытие успешных уведомлений через 5 секунд
  document.querySelectorAll('[data-toast]').forEach((toast) => {
    if (!(toast instanceof HTMLElement) || toast.classList.contains('toast-error')) {
      return;
    }
    window.setTimeout(() => {
      toast.remove();
    }, 5000);
  });
});
