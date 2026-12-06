(() => {
  'use strict';

  const form = document.querySelector('#form-publication');
  if (!form) return;

  const composer = form.closest('details');
  const text = form.elements.contenu;
  const photo = form.elements.photo;
  const audio = form.elements.vocal;
  let audioBloque = false;
  const selectedFormat = () => form.elements.typePublication.value;
  const syncFormat = () => {
    const type = selectedFormat();
    text.toggleAttribute('data-required', type === 'texte');
    if (type === 'texte') {
      text.setAttribute('data-minlength', '10');
    } else {
      text.removeAttribute('data-minlength');
    }
    photo.disabled = type !== 'photo';
    audio.disabled = type !== 'vocal';
    if (audioBloque) audio.disabled = true;
    photo.toggleAttribute('data-required', type === 'photo');
    audio.toggleAttribute('data-required', type === 'vocal');
  };
  photo.setAttribute('data-label', 'La photo');
  audio.setAttribute('data-label', 'Le fichier audio');
  form.addEventListener('change', event => {
    if (event.target.name === 'typePublication') {
      syncFormat();
      for (const champ of ['contenu', 'photo', 'vocal']) {
        form.querySelector('[data-error-for="' + champ + '"]').textContent = '';
      }
      for (const field of [text, photo, audio]) {
        field.classList.remove('is-invalid');
        field.removeAttribute('aria-invalid');
      }
    }
  });
  const status = form.querySelector('#etat-vocal');
  for (const input of [photo, audio]) {
    const bloc = form.querySelector('[data-apercu="' + input.name + '"]');
    const media = bloc.querySelector('img, audio');
    let url;

    function updatePreview() {
      if (url) URL.revokeObjectURL(url);
      const file = input.files[0];
      url = file ? URL.createObjectURL(file) : undefined;
      if (url) {
        media.src = url;
      } else {
        media.removeAttribute('src');
        if (input === audio) media.load();
      }
      bloc.hidden = !file;
    }

    input.addEventListener('change', () => {
      input.classList.remove('is-invalid');
      input.removeAttribute('aria-invalid');
      form.querySelector('[data-error-for="' + input.name + '"]').textContent = '';
      if (input === audio) status.textContent = '';
      updatePreview();
    });
    bloc.querySelector('[data-retirer]').addEventListener('click', () => {
      input.value = '';
      input.dispatchEvent(new Event('change', { bubbles: true }));
      input.focus();
    });
    updatePreview();
  }
  syncFormat();

  const container = form.querySelector('#enregistreur-vocal');
  const button = form.querySelector('#enregistrer-vocal');
  const label = button.querySelector('span');
  const retirerVocal = form.querySelector('[data-apercu="vocal"] [data-retirer]');
  if (!navigator.mediaDevices?.getUserMedia || !window.MediaRecorder || !window.DataTransfer) return;
  container.hidden = false;

  const maximum = 2 * 1024 * 1024;
  let recorder;
  let stream;
  let timer;

  function clearRecorder() {
    window.clearTimeout(timer);
    stream?.getTracks().forEach(track => track.stop());
    stream = null;
    recorder = null;
    audioBloque = false;
    syncFormat();
    retirerVocal.disabled = false;
    button.disabled = false;
    label.textContent = 'Enregistrer au micro';
  }

  function stopRecorder() {
    if (recorder?.state === 'recording') {
      button.disabled = true;
      recorder.stop();
    }
  }

  button.addEventListener('click', async () => {
    if (recorder?.state === 'recording') {
      stopRecorder();
      return;
    }
    audioBloque = true;
    audio.disabled = true;
    retirerVocal.disabled = true;
    button.disabled = true;
    status.textContent = 'En attente de l’autorisation du micro…';
    try {
      stream = await navigator.mediaDevices.getUserMedia({ audio: true });
      if (selectedFormat() !== 'vocal' || !composer.open) {
        clearRecorder();
        status.textContent = '';
        return;
      }
      const formats = ['audio/webm;codecs=opus', 'audio/ogg;codecs=opus', 'audio/mp4'];
      const mimeType = formats.find(format => MediaRecorder.isTypeSupported(format));
      recorder = new MediaRecorder(stream, mimeType ? { mimeType } : {});
      const chunks = [];
      let bytes = 0;
      let recordingError = false;
      recorder.ondataavailable = event => {
        chunks.push(event.data);
        bytes += event.data.size;
        if (bytes > maximum) stopRecorder();
      };
      recorder.onerror = () => {
        recordingError = true;
        status.textContent = 'L’enregistrement a échoué. Réessayez ou choisissez un fichier.';
        if (recorder.state === 'recording') recorder.stop();
      };
      recorder.onstop = () => {
        const type = recorder.mimeType.split(';')[0];
        clearRecorder();
        if (recordingError) return;
        if (bytes === 0 || bytes > maximum) {
          status.textContent = 'Réessayez avec un enregistrement plus court.';
          return;
        }
        const extension = type.includes('mp4') ? 'm4a' : type.includes('ogg') ? 'ogg' : 'webm';
        const transfer = new DataTransfer();
        transfer.items.add(new File(chunks, 'Vocal-Sanad.' + extension, { type }));
        audio.files = transfer.files;
        audio.dispatchEvent(new Event('change', { bubbles: true }));
        status.textContent = 'Enregistrement prêt. Vous pouvez l’écouter avant de publier.';
      };
      recorder.start(250);
      timer = window.setTimeout(stopRecorder, 60000);
      button.disabled = false;
      label.textContent = 'Arrêter l’enregistrement';
      status.textContent = 'Enregistrement en cours · 60 secondes maximum';
    } catch {
      clearRecorder();
      status.textContent = 'Micro indisponible. Vous pouvez choisir un fichier audio.';
    }
  });

  form.addEventListener('change', () => {
    if (selectedFormat() !== 'vocal') stopRecorder();
  });
  composer.addEventListener('toggle', () => {
    if (!composer.open) stopRecorder();
  });
  form.addEventListener('submit', event => {
    if (selectedFormat() === 'vocal' && audioBloque) {
      event.preventDefault();
      status.textContent = 'Terminez l’enregistrement avant de publier.';
      button.focus();
    }
  }, true);
})();
