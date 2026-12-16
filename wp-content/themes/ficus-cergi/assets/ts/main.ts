/**
 * FiCus Cergi - main TypeScript
 * JS minimale: solo comportamenti che CSS non puo gestire.
 */

import '../scss/main.scss'
import { initGalleries } from './components/gallery'
import { initContactModal } from './components/contact-modal'

document.addEventListener('DOMContentLoaded', () => {
  initNavToggle()
  initScrollHeader()
  initGalleries()
  initContactModal()
})

// -- Navigazione --------------------------------------------------------------
//
// Markup generato dal blocco ficus/primary-nav (inc/setup.php):
//   nav.site-header__nav > button.site-nav__toggle + ul.site-nav__menu
//   con eventuali li.menu-item-has-children > a + ul.sub-menu
//
// Desktop (da 1024px): le sottovoci si aprono con hover e focus, solo CSS.
// Sotto i 1024px: il bottone "Menu" apre il pannello; ogni voce con sottovoci riceve
// un chevron (aggiunto qui) che apre il suo elenco.
//
// Accessibilita:
//   - aria-expanded su bottone e chevron comunica lo stato agli screen reader
//   - Escape chiude e riporta il focus al bottone
//   - click fuori chiude
//   - a pannello aperto la pagina sotto non scorre (html.nav-open)

const DESKTOP = window.matchMedia('(min-width: 1024px)')

function initNavToggle(): void {
  const btn = document.querySelector<HTMLButtonElement>('.site-nav__toggle')
  if (!btn) return

  const nav  = btn.closest<HTMLElement>('.site-header__nav')
  const menu = document.getElementById('site-nav-menu')
  if (!nav || !menu) return

  initSubmenuToggles(menu)

  const setOpen = (open: boolean): void => {
    btn.setAttribute('aria-expanded', String(open))
    nav.classList.toggle('nav-is-open', open)
    document.documentElement.classList.toggle('nav-open', open)

    if (!open) {
      menu.querySelectorAll<HTMLElement>('.menu-item-has-children.is-open').forEach(closeSubmenu)
    }
  }

  btn.addEventListener('click', () => {
    setOpen(btn.getAttribute('aria-expanded') !== 'true')
  })

  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return

    // Prima le sottovoci aperte (desktop), poi il pannello
    const openItems = menu.querySelectorAll<HTMLElement>('.menu-item-has-children.is-open')
    if (openItems.length) {
      openItems.forEach(closeSubmenu)
      return
    }

    if (nav.classList.contains('nav-is-open')) {
      setOpen(false)
      btn.focus()
    }
  })

  document.addEventListener('click', (e) => {
    if (!nav.contains(e.target as Node)) {
      if (nav.classList.contains('nav-is-open')) setOpen(false)
      menu.querySelectorAll<HTMLElement>('.menu-item-has-children.is-open').forEach(closeSubmenu)
    }
  })

  // Tornando a desktop il pannello mobile non ha piu senso
  DESKTOP.addEventListener('change', (e) => {
    if (e.matches) setOpen(false)
  })
}

function closeSubmenu(item: HTMLElement): void {
  item.classList.remove('is-open')
  item.querySelector<HTMLButtonElement>(':scope > .submenu-toggle')?.setAttribute('aria-expanded', 'false')
}

function initSubmenuToggles(menu: HTMLElement): void {
  menu.querySelectorAll<HTMLElement>('.menu-item-has-children').forEach((item) => {
    const link = item.querySelector<HTMLAnchorElement>(':scope > a')
    if (!link) return

    const toggle = document.createElement('button')
    toggle.type = 'button'
    toggle.className = 'submenu-toggle'
    toggle.setAttribute('aria-expanded', 'false')
    toggle.setAttribute('aria-label', `Mostra le sottovoci di ${link.textContent?.trim() ?? 'questa voce'}`)
    link.after(toggle)

    toggle.addEventListener('click', () => {
      const open = !item.classList.contains('is-open')
      item.classList.toggle('is-open', open)
      toggle.setAttribute('aria-expanded', String(open))
    })
  })
}

// -- Scroll header ------------------------------------------------------------
// Aggiunge .is-scrolled all'header dopo 20px di scroll.

function initScrollHeader(): void {
  const header = document.querySelector<HTMLElement>('.wp-block-template-part')
  if (!header) return

  const onScroll = (): void => {
    header.classList.toggle('is-scrolled', window.scrollY > 20)
  }

  window.addEventListener('scroll', onScroll, { passive: true })
  onScroll()
}
