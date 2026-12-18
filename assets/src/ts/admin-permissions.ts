/*
 * This file is part of user_tags package
 *
 * Copyright(c) Nicolas Roudaire  https://www.phyxo.net/
 * Licensed under the GPL version 2.0 license.
 *
 * For the full copyright and license information, please view the COPYING
 * file that was distributed with this source code.
 */

import { callApi, readData } from './api'
import { showBadge } from './admin'
import { TokenField, type Suggestion } from './token-field'

interface Audience {
  status: string
  groups: number[]
  users: number[]
}

interface Rule {
  allowed: Audience
  moderated: boolean
  trusted: Audience
}

interface Config {
  add: Rule
  delete: Rule
  existing_tags_only: boolean
  show_pending_added: boolean
  show_pending_deleted: boolean
  notify_admins: boolean
}

interface ConfigData {
  api: string
  token: string
  config: Config
  groupNames: Record<string, string>
  userNames: Record<string, string>
  labels: Record<'groups' | 'users' | 'searchGroup' | 'searchUser' | 'noResults' | 'remove' | 'error', string>
}

const data = readData<ConfigData>()

function searchGroups(query: string): Promise<Suggestion[]> {
  const needle = query.toLowerCase()

  return Promise.resolve(
    Object.entries(data.groupNames)
      .filter(([, name]) => name.toLowerCase().includes(needle))
      .map(([key, label]) => ({ key, label }))
  )
}

async function searchUsers(query: string, signal: AbortSignal): Promise<Suggestion[]> {
  const result = await callApi<{ users: { id: number; username: string }[] }>(
    data.api,
    'pwg.users.getList',
    {
      username: `%${query}%`,
      order: 'username',
      per_page: 20,
      display: 'username',
    },
    { signal }
  )

  return result.users.map((user) => ({
    key: String(user.id),
    label: user.username,
  }))
}

class AudienceField {
  private readonly status: HTMLSelectElement
  private readonly groups: TokenField
  private readonly users: TokenField

  constructor(element: HTMLElement, audience: Audience) {
    this.status = element.querySelector('select')!
    this.groups = this.picker(
      element,
      'groups',
      data.labels.searchGroup,
      searchGroups,
      audience.groups,
      data.groupNames
    )
    this.users = this.picker(element, 'users', data.labels.searchUser, searchUsers, audience.users, data.userNames)
  }

  value(): Audience {
    const ids = (field: TokenField) => field.getTokens().map((token) => Number(token.key))

    return {
      status: this.status.value,
      groups: ids(this.groups),
      users: ids(this.users),
    }
  }

  private picker(
    element: HTMLElement,
    kind: 'groups' | 'users',
    placeholder: string,
    search: (query: string, signal: AbortSignal) => Promise<Suggestion[]>,
    ids: number[],
    names: Record<string, string>
  ): TokenField {
    const field = new TokenField({
      search,
      allowCreate: false,
      labels: {
        placeholder,
        noResults: data.labels.noResults,
        remove: data.labels.remove,
      },
    })
    field.setTokens(
      ids.map((id) => ({
        key: String(id),
        label: names[id] ?? `#${id}`,
        button: 'remove',
      }))
    )

    const container = element.querySelector<HTMLElement>(`.user-tags-picker[data-kind="${kind}"]`)!
    const label = document.createElement('span')
    label.className = 'user-tags-picker-label'
    label.textContent = data.labels[kind]
    container.append(label, field.element)

    return field
  }
}

const audiences = new Map<string, AudienceField>()
document.querySelectorAll<HTMLElement>('.user-tags-audience').forEach((element) => {
  const name = element.dataset.audience!
  const [action, kind] = name.split('.') as ['add' | 'delete', 'allowed' | 'trusted']
  audiences.set(name, new AudienceField(element, data.config[action][kind]))
})

document.querySelectorAll<HTMLInputElement>('.user-tags-moderated').forEach((checkbox) => {
  const trusted = document.querySelector<HTMLElement>(`[data-trusted="${checkbox.dataset.rule}"]`)!
  const toggle = () => (trusted.style.display = checkbox.checked ? '' : 'none')
  checkbox.addEventListener('change', toggle)
  toggle()
})

const checked = (id: string) => document.querySelector<HTMLInputElement>(`#${id}`)!.checked
const rule = (action: 'add' | 'delete'): Rule => ({
  allowed: audiences.get(`${action}.allowed`)!.value(),
  moderated: document.querySelector<HTMLInputElement>(`.user-tags-moderated[data-rule="${action}"]`)!.checked,
  trusted: audiences.get(`${action}.trusted`)!.value(),
})

const saveButton = document.querySelector<HTMLButtonElement>('#user-tags-save')!
saveButton.addEventListener('click', async () => {
  const config: Config = {
    add: rule('add'),
    delete: rule('delete'),
    existing_tags_only: checked('user-tags-existing-only'),
    show_pending_added: checked('user-tags-show-pending-added'),
    show_pending_deleted: checked('user-tags-show-pending-deleted'),
    notify_admins: checked('user-tags-notify-admins'),
  }

  saveButton.disabled = true
  try {
    const message = await callApi<string>(
      data.api,
      'user_tags.config.save',
      { pwg_token: data.token, config: JSON.stringify(config) },
      { post: true }
    )
    showBadge('saved', message)
  } catch (error) {
    showBadge('error', error instanceof Error && error.message ? error.message : data.labels.error)
  } finally {
    saveButton.disabled = false
  }
})
