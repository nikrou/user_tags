/*
 * This file is part of user_tags package
 *
 * Copyright(c) Nicolas Roudaire  https://www.phyxo.net/
 * Licensed under the GPL version 2.0 license.
 *
 * For the full copyright and license information, please view the COPYING
 * file that was distributed with this source code.
 */

import { fillPlaceholder } from './api'

export interface Suggestion {
  key: string
  label: string
}

export interface Token extends Suggestion {
  isNew?: boolean
  classModifier?: string
  note?: string
  button?: 'remove' | 'restore'
}

export interface TokenFieldOptions {
  search: (query: string, signal: AbortSignal) => Promise<Suggestion[]>
  allowCreate: boolean
  labels: {
    placeholder: string
    noResults: string
    remove: string
    restore?: string
    create?: string
  }
  onRestore?: (token: Token) => void
  onChange?: () => void
}

let counter = 0

// https://www.w3.org/WAI/ARIA/apg/patterns/combobox/
export class TokenField {
  readonly element: HTMLDivElement
  private readonly list: HTMLUListElement
  private readonly input: HTMLInputElement
  private readonly listbox: HTMLUListElement
  private readonly status: HTMLSpanElement
  private tokens: Token[] = []
  private suggestions: Token[] = []
  private active = -1
  private searchController?: AbortController
  private searchTimer?: number

  constructor(private readonly options: TokenFieldOptions) {
    const id = `user-tags-field-${++counter}`

    this.element = document.createElement('div')
    this.element.className = 'user-tags-field'

    this.list = document.createElement('ul')
    this.list.className = 'user-tags-tokens'

    this.input = document.createElement('input')
    this.input.type = 'text'
    this.input.className = 'user-tags-input'
    this.input.autocomplete = 'off'
    this.input.placeholder = options.labels.placeholder
    this.input.setAttribute('aria-label', options.labels.placeholder)
    this.input.setAttribute('role', 'combobox')
    this.input.setAttribute('aria-autocomplete', 'list')
    this.input.setAttribute('aria-expanded', 'false')
    this.input.setAttribute('aria-controls', `${id}-listbox`)

    this.listbox = document.createElement('ul')
    this.listbox.className = 'user-tags-listbox'
    this.listbox.id = `${id}-listbox`
    this.listbox.setAttribute('role', 'listbox')
    this.listbox.hidden = true

    this.status = document.createElement('span')
    this.status.className = 'user-tags-visually-hidden'
    this.status.setAttribute('role', 'status')

    this.element.append(this.list, this.input, this.listbox, this.status)

    this.element.addEventListener('click', (event) => {
      if (event.target === this.element || event.target === this.list) {
        this.input.focus()
      }
    })
    this.input.addEventListener('input', () => this.onInput())
    this.input.addEventListener('keydown', (event) => this.onKeydown(event))
    this.input.addEventListener('blur', () => window.setTimeout(() => this.close(), 150))
    this.listbox.addEventListener('mousedown', (event) => event.preventDefault())
  }

  getTokens(): readonly Token[] {
    return this.tokens
  }

  setTokens(tokens: Token[]): void {
    this.tokens = [...tokens]
    this.renderTokens()
  }

  replaceToken(key: string, token: Token): void {
    this.tokens = this.tokens.map((current) => (current.key === key ? token : current))
    this.renderTokens()
    this.options.onChange?.()
  }

  focus(): void {
    this.input.focus()
  }

  private add(token: Token): void {
    if (!this.tokens.some((current) => current.key === token.key)) {
      this.tokens.push({ button: 'remove', ...token })
      this.renderTokens()
      this.options.onChange?.()
    }
    this.input.value = ''
    this.close()
    this.input.focus()
  }

  private remove(key: string): void {
    this.tokens = this.tokens.filter((token) => token.key !== key)
    this.renderTokens()
    this.options.onChange?.()
    this.input.focus()
  }

  private renderTokens(): void {
    this.list.replaceChildren(
      ...this.tokens.map((token) => {
        const item = document.createElement('li')
        item.className = 'user-tags-token'
        if (token.classModifier) {
          item.classList.add(`user-tags-token--${token.classModifier}`)
        }

        const label = document.createElement('span')
        label.textContent = token.label
        item.append(label)

        if (token.note) {
          item.title = token.note
          const note = document.createElement('span')
          note.className = 'user-tags-visually-hidden'
          note.textContent = ` (${token.note})`
          item.append(note)
        }

        if (token.button) {
          const restore = token.button === 'restore'
          const button = document.createElement('button')
          button.type = 'button'
          button.className = `user-tags-token-button user-tags-token-button--${token.button}`
          button.setAttribute(
            'aria-label',
            fillPlaceholder(
              (restore ? this.options.labels.restore : undefined) ?? this.options.labels.remove,
              token.label
            )
          )
          button.textContent = restore ? '↺' : '×'
          button.addEventListener('click', () => (restore ? this.options.onRestore?.(token) : this.remove(token.key)))
          item.append(button)
        }

        return item
      })
    )
  }

  private onInput(): void {
    window.clearTimeout(this.searchTimer)
    if (this.input.value.trim() === '') {
      this.searchController?.abort()
      this.close()
      return
    }
    this.searchTimer = window.setTimeout(() => void this.search(), 200)
  }

  private async search(): Promise<void> {
    this.searchController?.abort()
    this.searchController = new AbortController()
    const query = this.input.value.trim()

    let results: Suggestion[]
    try {
      results = await this.options.search(query, this.searchController.signal)
    } catch (error) {
      if (error instanceof DOMException && error.name === 'AbortError') {
        return
      }
      throw error
    }

    const taken = new Set(this.tokens.map((token) => token.key))
    this.suggestions = results.filter((result) => !taken.has(result.key))

    const exists = [...results, ...this.tokens].some((item) => item.label.toLowerCase() === query.toLowerCase())
    if (this.options.allowCreate && query !== '' && !exists) {
      this.suggestions.push({ key: `new:${query}`, label: query, isNew: true })
    }

    this.active = this.suggestions.length > 0 ? 0 : -1
    this.renderListbox(query)
  }

  private renderListbox(query: string): void {
    if (document.activeElement !== this.input) {
      return
    }

    const options = this.suggestions.map((suggestion, index) => {
      const option = document.createElement('li')
      option.id = `${this.listbox.id}-${index}`
      option.className = 'user-tags-option'
      option.setAttribute('role', 'option')
      option.setAttribute('aria-selected', String(index === this.active))
      option.textContent =
        suggestion.isNew && this.options.labels.create
          ? fillPlaceholder(this.options.labels.create, suggestion.label)
          : suggestion.label
      option.addEventListener('click', () => this.add(suggestion))

      return option
    })

    if (options.length === 0 && query !== '') {
      const empty = document.createElement('li')
      empty.className = 'user-tags-option user-tags-option--empty'
      empty.textContent = this.options.labels.noResults
      options.push(empty)
    }

    this.listbox.replaceChildren(...options)
    this.listbox.hidden = options.length === 0
    this.input.setAttribute('aria-expanded', String(!this.listbox.hidden))
    this.status.textContent = this.suggestions.length === 0 && query !== '' ? this.options.labels.noResults : ''
    this.highlight()
  }

  private highlight(): void {
    this.listbox.querySelectorAll('[role="option"]').forEach((option, index) => {
      option.setAttribute('aria-selected', String(index === this.active))
      if (index === this.active) {
        option.scrollIntoView({ block: 'nearest' })
      }
    })
    if (this.active >= 0) {
      this.input.setAttribute('aria-activedescendant', `${this.listbox.id}-${this.active}`)
    } else {
      this.input.removeAttribute('aria-activedescendant')
    }
  }

  private close(): void {
    this.listbox.hidden = true
    this.input.setAttribute('aria-expanded', 'false')
    this.input.removeAttribute('aria-activedescendant')
    this.active = -1
  }

  private onKeydown(event: KeyboardEvent): void {
    const open = !this.listbox.hidden

    switch (event.key) {
      case 'ArrowDown':
      case 'ArrowUp':
        event.preventDefault()
        if (!open) {
          void this.search()
        } else if (this.suggestions.length > 0) {
          const step = event.key === 'ArrowDown' ? 1 : -1
          this.active = (this.active + step + this.suggestions.length) % this.suggestions.length
          this.highlight()
        }
        break
      case 'Enter': {
        const suggestion = open ? this.suggestions[this.active] : undefined
        if (suggestion) {
          event.preventDefault()
          this.add(suggestion)
        }
        break
      }
      case 'Escape':
        if (open) {
          event.preventDefault()
          event.stopPropagation()
          this.close()
        }
        break
      case 'Backspace': {
        const last = this.tokens.at(-1)
        if (this.input.value === '' && last?.button === 'remove') {
          this.remove(last.key)
        }
        break
      }
    }
  }
}
