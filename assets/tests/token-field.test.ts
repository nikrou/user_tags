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
import { TokenField, type Suggestion, type TokenFieldOptions } from '../src/ts/token-field'

const TAGS: Suggestion[] = [
  { key: '1', label: 'facteurs' },
  { key: '2', label: 'velo' },
  { key: '6', label: 'abeille' },
]
const SEARCH_DELAY = 200

let searches: string[]

function createField(options: Partial<TokenFieldOptions> = {}): TokenField {
  const field = new TokenField({
    search: (query) => {
      searches.push(query)
      return Promise.resolve(TAGS.filter((tag) => tag.label.toLowerCase().includes(query.toLowerCase())))
    },
    allowCreate: true,
    labels: {
      placeholder: 'Type',
      noResults: 'No results',
      remove: 'Remove "%s"',
      restore: 'Keep "%s"',
      create: 'Create "%s"',
    },
    ...options,
  })
  document.body.append(field.element)

  return field
}

const input = () => document.querySelector<HTMLInputElement>('.user-tags-input')!
const listbox = () => document.querySelector<HTMLElement>('.user-tags-listbox')!
const options = () =>
  [...document.querySelectorAll('.user-tags-listbox [role="option"]')].map((option) => option.textContent)
const tokens = () => [...document.querySelectorAll('.user-tags-token')].map((token) => token.firstChild?.textContent)

async function type(text: string): Promise<void> {
  input().focus()
  input().value = text
  input().dispatchEvent(new Event('input'))
  await vi.advanceTimersByTimeAsync(SEARCH_DELAY)
}

async function press(key: string): Promise<void> {
  input().dispatchEvent(new KeyboardEvent('keydown', { key, bubbles: true }))
  await vi.advanceTimersByTimeAsync(0)
}

beforeEach(() => {
  vi.useFakeTimers()
  searches = []
})

afterEach(() => {
  vi.useRealTimers()
  document.body.replaceChildren()
})

describe('TokenField', () => {
  it('does not open the list on focus', async () => {
    createField()

    input().focus()
    await vi.advanceTimersByTimeAsync(SEARCH_DELAY)

    expect(listbox().hidden).toBe(true)
    expect(searches).toEqual([])
  })

  it('searches after typing and shows the matching tags', async () => {
    createField()

    await type('fa')

    expect(searches).toEqual(['fa'])
    expect(listbox().hidden).toBe(false)
    expect(options()).toEqual(['facteurs', 'Create "fa"'])
    expect(input().getAttribute('aria-expanded')).toBe('true')
  })

  it('closes the list when the input is emptied', async () => {
    createField()
    await type('fa')

    await type('')

    expect(listbox().hidden).toBe(true)
    expect(searches).toEqual(['fa'])
  })

  it('opens the list with all the tags on ArrowDown, and closes it on Escape', async () => {
    createField()
    input().focus()

    await press('ArrowDown')
    expect(options()).toEqual(['facteurs', 'velo', 'abeille'])

    await press('Escape')
    expect(listbox().hidden).toBe(true)
  })

  it('adds the highlighted suggestion on Enter', async () => {
    const onChange = vi.fn()
    const field = createField({ onChange })
    await type('ve')

    await press('Enter')

    expect(tokens()).toEqual(['velo'])
    expect(field.getTokens()).toEqual([{ key: '2', label: 'velo', button: 'remove' }])
    expect(input().value).toBe('')
    expect(onChange).toHaveBeenCalledOnce()
  })

  it('does not suggest a tag that is already a token', async () => {
    const field = createField()
    field.setTokens([{ key: '1', label: 'facteurs', button: 'remove' }])

    await type('fa')

    expect(options()).toEqual(['Create "fa"'])
  })

  it('does not suggest to create a tag that exists, whatever the case', async () => {
    createField()

    await type('VELO')

    expect(options()).toEqual(['velo'])
  })

  it('shows "No results" when nothing matches and creation is not allowed', async () => {
    createField({ allowCreate: false })

    await type('zz')

    expect(options()).toEqual([])
    expect(document.querySelector('.user-tags-option--empty')?.textContent).toBe('No results')
  })

  it('does not suggest to create a tag when creation is not allowed', async () => {
    createField({ allowCreate: false })

    await type('fa')

    expect(options()).toEqual(['facteurs'])
  })

  it('removes the last removable token on Backspace in the empty input', async () => {
    const field = createField()
    field.setTokens([
      { key: '1', label: 'facteurs', button: 'remove' },
      { key: '2', label: 'velo', button: 'remove' },
    ])
    input().focus()

    await press('Backspace')

    expect(tokens()).toEqual(['facteurs'])
  })

  it('does not remove a token without button on Backspace', async () => {
    const field = createField()
    field.setTokens([{ key: '1', label: 'facteurs' }])
    input().focus()

    await press('Backspace')

    expect(tokens()).toEqual(['facteurs'])
    expect(document.querySelector('.user-tags-token button')).toBeNull()
  })

  it('removes a token with its button', () => {
    const field = createField()
    field.setTokens([{ key: '1', label: 'facteurs', button: 'remove' }])

    const button = document.querySelector<HTMLButtonElement>('.user-tags-token-button--remove')!
    expect(button.getAttribute('aria-label')).toBe('Remove "facteurs"')
    button.click()

    expect(tokens()).toEqual([])
  })

  it('calls onRestore when the restore button of a token is clicked', () => {
    const onRestore = vi.fn()
    const field = createField({ onRestore })
    const token = { key: '1', label: 'facteurs', button: 'restore' as const, classModifier: 'pending-delete' }
    field.setTokens([token])

    const item = document.querySelector('.user-tags-token')!
    expect(item.classList.contains('user-tags-token--pending-delete')).toBe(true)
    document.querySelector<HTMLButtonElement>('.user-tags-token-button--restore')!.click()

    expect(onRestore).toHaveBeenCalledWith(token)
  })
})
