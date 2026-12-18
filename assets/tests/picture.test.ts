/*
 * This file is part of user_tags package
 *
 * Copyright(c) Nicolas Roudaire  https://www.phyxo.net/
 * Licensed under the GPL version 2.0 license.
 *
 * For the full copyright and license information, please view the COPYING
 * file that was distributed with this source code.
 */

import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

interface TagFixture {
  key: string
  name: string
  url: string | null
  state: 'validated' | 'pending-add' | 'pending-delete'
  removable: boolean
}

const VALIDATED: TagFixture = { key: '2', name: 'velo', url: '/tags/2-velo', state: 'validated', removable: true }
const PENDING_DELETE: TagFixture = {
  key: '1',
  name: 'facteurs',
  url: '/tags/1-facteurs',
  state: 'pending-delete',
  removable: false,
}
const PENDING_ADD: TagFixture = { key: 'p5', name: 'nouveau', url: null, state: 'pending-add', removable: true }

const fetchMock = vi.fn<typeof fetch>()

async function loadPicturePage(data: Record<string, unknown> = {}, linkClass = ''): Promise<void> {
  const pictureData = {
    api: 'ws.php?format=json',
    token: 'csrf-token',
    imageId: 12,
    canAdd: true,
    canDelete: true,
    canCreate: true,
    showPendingAdded: false,
    showPendingDeleted: false,
    tags: [VALIDATED, PENDING_DELETE, PENDING_ADD],
    labels: {
      edit: 'Edit tags',
      save: 'Save',
      cancel: 'Cancel',
      placeholder: 'Type to search or create a tag',
      placeholderExisting: 'Type to search a tag',
      noResults: 'No results',
      create: 'Create tag "%s"',
      remove: 'Remove tag "%s"',
      restore: 'Keep tag "%s"',
      pendingAdd: 'Waiting for validation',
      pendingDelete: 'Deletion waiting for validation',
      error: 'An error has occured',
    },
    ...data,
  }

  document.body.innerHTML = `
    <dl id="Tags"><dt>Tags</dt><dd><a href="/tags/2-velo" class="${linkClass}">velo</a></dd></dl>
    <script type="application/json" id="user-tags-data">${JSON.stringify(pictureData)}</script>`

  vi.resetModules()
  await import('../src/ts/picture')
}

function respond(body: unknown): void {
  fetchMock.mockResolvedValueOnce(new Response(JSON.stringify(body)))
}

const shownTags = () =>
  [...document.querySelectorAll('.user-tags-current > *')].map((element) => {
    const state = [...element.classList].find((name) => name.startsWith('user-tags-pending--'))

    return state ? `${element.textContent} (${state.replace('user-tags-pending--', '')})` : element.textContent
  })

beforeEach(() => {
  vi.stubGlobal('fetch', fetchMock)
})

afterEach(() => {
  fetchMock.mockReset()
  vi.unstubAllGlobals()
  document.body.replaceChildren()
})

describe('photo page', () => {
  it.each([
    [false, false, ['velo', 'facteurs']],
    [true, false, ['velo', 'facteurs', 'nouveau (pending-add)']],
    [false, true, ['velo', 'facteurs (pending-delete)']],
    [true, true, ['velo', 'facteurs (pending-delete)', 'nouveau (pending-add)']],
  ])('shows pending additions: %s, pending deletions: %s', async (showPendingAdded, showPendingDeleted, expected) => {
    await loadPicturePage({ showPendingAdded, showPendingDeleted })

    expect(shownTags()).toEqual(expected)
  })

  it('renders the tags with the link class of the theme, separated by commas', async () => {
    await loadPicturePage({ tags: [VALIDATED, { ...PENDING_DELETE, state: 'validated' }] }, 'tag-link')

    const current = document.querySelector('.user-tags-current')!
    expect(current.textContent).toBe('velo, facteurs')
    expect([...current.querySelectorAll('a')].map((link) => link.className)).toEqual(['tag-link', 'tag-link'])
  })

  it('separates the tags with spaces when the theme shows them as buttons', async () => {
    await loadPicturePage({ tags: [VALIDATED, { ...PENDING_DELETE, state: 'validated' }] }, 'btn btn-primary')

    expect(document.querySelector('.user-tags-current')!.textContent).toBe('velo facteurs')
  })

  it('has no edit button when the user can neither add nor delete tags', async () => {
    await loadPicturePage({ canAdd: false, canDelete: false })

    expect(document.querySelector('.user-tags-edit')).toBeNull()
  })

  it('shows all the pending changes of the author in the editor', async () => {
    await loadPicturePage()

    document.querySelector<HTMLButtonElement>('.user-tags-edit')!.click()

    const tokens = [...document.querySelectorAll('.user-tags-token')].map((token) => token.className)
    expect(tokens).toEqual([
      'user-tags-token',
      'user-tags-token user-tags-token--pending-delete',
      'user-tags-token user-tags-token--pending-add',
    ])
  })

  it('sends the removed and restored tags, then shows the new tags and the messages', async () => {
    await loadPicturePage({ showPendingAdded: true })
    document.querySelector<HTMLButtonElement>('.user-tags-edit')!.click()

    document.querySelector<HTMLButtonElement>('.user-tags-token-button--remove')!.click()
    document.querySelector<HTMLButtonElement>('.user-tags-token-button--restore')!.click()
    respond({
      stat: 'ok',
      result: {
        tags: [{ ...PENDING_DELETE, state: 'validated', removable: true }, PENDING_ADD],
        infos: ['Tags updated'],
        errors: [],
      },
    })
    document.querySelector<HTMLButtonElement>('.user-tags-save')!.click()
    await vi.waitFor(() => expect(document.querySelector('.user-tags-message')).not.toBeNull())

    const [url, init] = fetchMock.mock.calls[0]!
    expect(url).toBe('ws.php?format=json&method=user_tags.tags.update')
    expect(init?.method).toBe('POST')
    const body = init?.body as URLSearchParams
    expect(body.get('pwg_token')).toBe('csrf-token')
    expect(body.get('image_id')).toBe('12')
    expect(body.getAll('tag_ids[]')).toEqual(['1'])
    expect(body.getAll('removed[]')).toEqual(['2'])
    expect(body.getAll('new_tags[]')).toEqual([])

    expect(shownTags()).toEqual(['facteurs', 'nouveau (pending-add)'])
    expect(document.querySelector('.user-tags-message--info')!.textContent).toBe('Tags updated')
    expect(document.querySelector<HTMLFormElement>('.user-tags-editor')!.hidden).toBe(true)
  })

  it('shows the error of the web service and keeps the editor open', async () => {
    await loadPicturePage()
    document.querySelector<HTMLButtonElement>('.user-tags-edit')!.click()
    respond({ stat: 'fail', err: 401, message: 'You are not allowed to delete tags' })

    document.querySelector<HTMLButtonElement>('.user-tags-save')!.click()
    await vi.waitFor(() => expect(document.querySelector('.user-tags-message')).not.toBeNull())

    expect(document.querySelector('.user-tags-message--error')!.textContent).toBe('You are not allowed to delete tags')
    expect(document.querySelector<HTMLFormElement>('.user-tags-editor')!.hidden).toBe(false)
  })
})
