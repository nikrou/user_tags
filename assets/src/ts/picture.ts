/*
 * This file is part of user_tags package
 *
 * Copyright(c) Nicolas Roudaire  https://www.phyxo.net/
 * Licensed under the GPL version 2.0 license.
 *
 * For the full copyright and license information, please view the COPYING
 * file that was distributed with this source code.
 */

import { callApi, readData, type Params } from './api'
import { TokenField, type Suggestion, type Token } from './token-field'

type TagState = 'validated' | 'pending-add' | 'pending-delete'

interface Tag {
  key: string
  name: string
  url: string | null
  state: TagState
  removable: boolean
}

interface PictureData {
  api: string
  token: string
  imageId: number
  canAdd: boolean
  canDelete: boolean
  canCreate: boolean
  showPendingAdded: boolean
  showPendingDeleted: boolean
  tags: Tag[]
  labels: Record<
    | 'edit'
    | 'save'
    | 'cancel'
    | 'placeholder'
    | 'placeholderExisting'
    | 'noResults'
    | 'create'
    | 'remove'
    | 'restore'
    | 'pendingAdd'
    | 'pendingDelete'
    | 'error',
    string
  >
}

interface UpdateResult {
  tags: Tag[]
  infos: string[]
  errors: string[]
}

class TagEditor {
  private tags: Tag[]
  private readonly current: HTMLElement
  private readonly editButton: HTMLButtonElement
  private readonly form: HTMLFormElement
  private readonly messages: HTMLElement
  private readonly field: TokenField
  private readonly linkClass: string
  private readonly separator: string

  constructor(
    container: HTMLElement,
    private readonly data: PictureData
  ) {
    this.tags = data.tags

    const firstLink = container.querySelector('a')
    this.linkClass = firstLink?.className ?? ''
    // Themes that style tags as buttons (bootstrap_darkroom cards) separate them with spaces, the others with commas.
    this.separator = this.linkClass.includes('btn') ? ' ' : ', '

    this.current = document.createElement('span')
    this.current.className = 'user-tags-current'
    this.current.append(...container.childNodes)

    this.editButton = this.button(data.labels.edit, 'user-tags-edit')
    this.editButton.setAttribute('aria-expanded', 'false')
    this.editButton.addEventListener('click', () => this.open())

    this.messages = document.createElement('div')
    this.messages.className = 'user-tags-messages'
    this.messages.setAttribute('role', 'status')

    this.field = new TokenField({
      search: (query, signal) => this.search(query, signal),
      allowCreate: data.canAdd && data.canCreate,
      labels: {
        placeholder: data.canCreate ? data.labels.placeholder : data.labels.placeholderExisting,
        noResults: data.labels.noResults,
        remove: data.labels.remove,
        restore: data.labels.restore,
        create: data.labels.create,
      },
      onRestore: (token) =>
        this.field.replaceToken(token.key, {
          ...token,
          classModifier: undefined,
          note: undefined,
          button: 'remove',
        }),
    })

    const save = this.button(data.labels.save, 'user-tags-save')
    save.type = 'submit'
    const cancel = this.button(data.labels.cancel, 'user-tags-cancel')
    cancel.addEventListener('click', () => this.close())

    const actions = document.createElement('div')
    actions.className = 'user-tags-actions'
    actions.append(save, cancel)

    this.form = document.createElement('form')
    this.form.className = 'user-tags-editor'
    this.form.hidden = true
    this.form.append(this.field.element, actions)
    this.form.addEventListener('submit', (event) => {
      event.preventDefault()
      void this.save(save)
    })
    this.form.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        this.close()
      }
    })

    container.replaceChildren(this.current)
    if (data.canAdd || data.canDelete) {
      container.append(this.editButton, this.form)
    }
    container.append(this.messages)
    this.renderThemeLinks()
  }

  private open(): void {
    this.field.setTokens(this.tags.map((tag) => this.toToken(tag)))
    this.messages.replaceChildren()
    this.current.hidden = true
    this.editButton.hidden = true
    this.editButton.setAttribute('aria-expanded', 'true')
    this.form.hidden = false
    this.field.focus()
  }

  private close(): void {
    this.form.hidden = true
    this.current.hidden = false
    this.editButton.hidden = false
    this.editButton.setAttribute('aria-expanded', 'false')
    this.editButton.focus()
  }

  private async search(query: string, signal: AbortSignal): Promise<Suggestion[]> {
    if (!this.data.canAdd) {
      return []
    }
    const tags = await callApi<{ key: string; name: string }[]>(
      this.data.api,
      'user_tags.tags.search',
      { q: query },
      { signal }
    )

    return tags.map((tag) => ({ key: tag.key, label: tag.name }))
  }

  private async save(button: HTMLButtonElement): Promise<void> {
    const initial = new Map(this.tags.map((tag) => [tag.key, tag]))
    const tokens = this.field.getTokens()
    const kept = new Set(tokens.map((token) => token.key))

    const params: Params = {
      pwg_token: this.data.token,
      image_id: this.data.imageId,
      tag_ids: tokens
        .filter(
          (token) =>
            !token.isNew &&
            (!initial.has(token.key) || (initial.get(token.key)?.state === 'pending-delete' && !token.classModifier))
        )
        .map((token) => token.key),
      new_tags: tokens.filter((token) => token.isNew).map((token) => token.label),
      removed: [...initial.values()]
        .filter((tag) => tag.state !== 'pending-delete' && !kept.has(tag.key))
        .map((tag) => tag.key),
    }

    button.disabled = true
    try {
      const result = await callApi<UpdateResult>(this.data.api, 'user_tags.tags.update', params, { post: true })
      this.tags = result.tags
      this.renderThemeLinks()
      this.close()
      this.showMessages(result.infos, result.errors)
    } catch (error) {
      this.showMessages([], [error instanceof Error && error.message ? error.message : this.data.labels.error])
    } finally {
      button.disabled = false
    }
  }

  private toToken(tag: Tag): Token {
    const pendingDelete = tag.state === 'pending-delete'

    return {
      key: tag.key,
      label: tag.name,
      classModifier: tag.state === 'validated' ? undefined : tag.state,
      note: this.note(tag.state),
      button: tag.removable ? 'remove' : pendingDelete && this.data.canAdd ? 'restore' : undefined,
    }
  }

  private renderThemeLinks(): void {
    const nodes: Node[] = []
    const shownTags = this.tags.filter((tag) => tag.state !== 'pending-add' || this.data.showPendingAdded)
    shownTags.forEach((tag, index) => {
      if (index > 0 && this.separator) {
        nodes.push(document.createTextNode(this.separator))
      }

      const element = document.createElement(tag.url ? 'a' : 'span')
      element.textContent = tag.name
      if (tag.url && element instanceof HTMLAnchorElement) {
        element.href = tag.url
        if (this.linkClass) {
          element.className = this.linkClass
        }
      }
      const marked = tag.state === 'pending-add' || (tag.state === 'pending-delete' && this.data.showPendingDeleted)
      if (marked) {
        element.classList.add('user-tags-pending', `user-tags-pending--${tag.state}`)
        element.title = this.note(tag.state) ?? ''
      }
      nodes.push(element)
    })

    this.current.replaceChildren(...nodes)
  }

  private note(state: TagState): string | undefined {
    return {
      'pending-add': this.data.labels.pendingAdd,
      'pending-delete': this.data.labels.pendingDelete,
      validated: undefined,
    }[state]
  }

  private showMessages(infos: string[], errors: string[]): void {
    this.messages.replaceChildren(
      ...infos.map((text) => this.message(text, 'info')),
      ...errors.map((text) => this.message(text, 'error'))
    )
  }

  private message(text: string, type: 'info' | 'error'): HTMLElement {
    const message = document.createElement('p')
    message.className = `user-tags-message user-tags-message--${type}`
    message.textContent = text

    return message
  }

  private button(label: string, className: string): HTMLButtonElement {
    const button = document.createElement('button')
    button.type = 'button'
    button.className = `user-tags-button ${className}`
    button.textContent = label

    return button
  }
}

const container = document.querySelector<HTMLElement>('#Tags dd') ?? document.getElementById('Tags')
if (container) {
  new TagEditor(container, readData<PictureData>())
}
