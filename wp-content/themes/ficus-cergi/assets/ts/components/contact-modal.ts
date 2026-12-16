/**
 * Modale di richiesta informazioni.
 *
 * Markup e dati: inc/contact.php. Un solo <dialog> nel footer, aperto da qualunque elemento
 * con data-contact (JSON): { subject, context: { type, id }, band: { kind, code, title } }.
 * Gli elementi si trovano per delega, quindi vale anche per le CTA aggiunte in seguito.
 *
 * Il form e del plugin FNZ Forms: da qui si imposta solo l'oggetto e il contesto (data-fnz-context,
 * che il plugin manda al server) e si ascolta fnz-forms:success per mostrare la conferma.
 * La pagina di partenza la compila il plugin al momento dell'invio.
 *
 * Senza dialog (plugin assente, o pagina con il form inline) le CTA restano link a /contatti/?oggetto=...
 * e il form inline riceve l'oggetto dall'indirizzo.
 *
 * Accessibilita: <dialog>.showModal() da focus trap, Esc e inert sul resto. Il focus torna al
 * pulsante che ha aperto la modale.
 */

interface ContactPayload {
  subject?: string
  context?: { type: string; id: number }
  band?: { kind?: string; code?: string; title?: string }
}

export function initContactModal(): void {
  fillSubjectFromQuery()

  const dialog = document.querySelector<HTMLDialogElement>('[data-contact-modal]')
  if (!dialog || typeof dialog.showModal !== 'function') return

  const form = dialog.querySelector<HTMLFormElement>('form.fnz-form')
  if (!form) return

  const subject = form.querySelector<HTMLInputElement>('input[name$="_oggetto"]')
  const band    = dialog.querySelector<HTMLElement>('[data-contact-band]')
  const body    = dialog.querySelector<HTMLElement>('[data-contact-body]')
  const done    = dialog.querySelector<HTMLElement>('[data-contact-done]')

  let lastTrigger: HTMLElement | null = null

  const setText = (selector: string, text: string): void => {
    const el = dialog.querySelector<HTMLElement>(selector)
    if (el) el.textContent = text
  }

  const open = (trigger: HTMLElement): void => {
    let payload: ContactPayload = {}
    try {
      payload = JSON.parse(trigger.dataset.contact ?? '{}')
    } catch {
      // JSON non valido: si apre comunque, con l'oggetto di default
    }

    lastTrigger = trigger

    // Oggetto: quello della CTA, altrimenti resta il valore del form
    if (subject && payload.subject) subject.value = payload.subject

    // Contesto per il server (il browser manda solo tipo e ID)
    if (payload.context) {
      form.dataset.fnzContext = JSON.stringify(payload.context)
    } else {
      delete form.dataset.fnzContext
    }

    // Fascia colorata: solo con un contesto che ha un titolo (prodotto, materiale, settore)
    if (band) {
      const hasBand = Boolean(payload.band?.title)
      band.hidden = !hasBand
      setText('[data-contact-kind]',  payload.band?.kind  ?? '')
      setText('[data-contact-code]',  payload.band?.code  ?? '')
      setText('[data-contact-title]', payload.band?.title ?? '')
    }

    // Una riapertura dopo un invio riuscito riparte dal form
    if (body) body.hidden = false
    if (done) done.hidden = true

    document.documentElement.classList.add('contact-open')
    dialog.showModal()
    form.querySelector<HTMLElement>('[name$="_nome"]')?.focus()
  }

  document.addEventListener('click', (e) => {
    // Click normale: con ctrl, cmd o tasto centrale il link si apre dove vuole il visitatore
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return

    const trigger = (e.target as Element).closest<HTMLElement>('[data-contact]')
    if (!trigger) return

    e.preventDefault()
    open(trigger)
  })

  dialog.querySelectorAll<HTMLElement>('[data-contact-close]').forEach((btn) => {
    btn.addEventListener('click', () => dialog.close())
  })

  // Click sullo sfondo: il target e il dialog stesso (il pannello occupa tutto il resto)
  let pressedOnBackdrop = false
  dialog.addEventListener('pointerdown', (e) => {
    pressedOnBackdrop = e.target === dialog
  })
  dialog.addEventListener('click', (e) => {
    if (pressedOnBackdrop && e.target === dialog) dialog.close()
  })

  dialog.addEventListener('close', () => {
    document.documentElement.classList.remove('contact-open')
    lastTrigger?.focus()
  })

  // Invio riuscito: il form lascia il posto alla conferma (il plugin ha gia svuotato i campi)
  dialog.addEventListener('fnz-forms:success', (e) => {
    const message = (e as CustomEvent<{ message?: string }>).detail?.message ?? ''
    setText('[data-contact-done-text]', message)
    if (body) body.hidden = true
    if (done) {
      done.hidden = false
      done.querySelector<HTMLElement>('button')?.focus()
    }
  })
}

// Pagina con il form inline (es. Contatti): l'oggetto arriva dall'indirizzo, come dalle CTA senza JS
function fillSubjectFromQuery(): void {
  const wanted = new URLSearchParams(window.location.search).get('oggetto')
  if (!wanted) return

  document
    .querySelectorAll<HTMLInputElement>('form.fnz-form input[name$="_oggetto"]')
    .forEach((input) => { input.value = wanted })
}
