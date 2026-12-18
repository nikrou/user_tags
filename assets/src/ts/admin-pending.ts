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

interface PendingData {
  api: string
  token: string
  labels: Record<'none' | 'validated' | 'rejected' | 'error', string>
}

const data = readData<PendingData>()
const root = document.getElementById('user-tags-pending')!
const selectAll = document.querySelector<HTMLInputElement>('#user-tags-select-all')
const buttons = {
  validate: document.querySelector<HTMLButtonElement>('#user-tags-validate'),
  reject: document.querySelector<HTMLButtonElement>('#user-tags-reject'),
}

const checkboxes = () => [...root.querySelectorAll<HTMLInputElement>('tbody input[type="checkbox"]')]
const selected = () => checkboxes().filter((checkbox) => checkbox.checked)

function refresh(): void {
  const all = checkboxes()
  const count = selected().length
  for (const button of Object.values(buttons)) {
    if (button) {
      button.disabled = count === 0
    }
  }
  if (selectAll) {
    selectAll.checked = all.length > 0 && count === all.length
    selectAll.indeterminate = count > 0 && count < all.length
  }
}

async function moderate(action: 'validate' | 'reject'): Promise<void> {
  const checked = selected()
  const ids = checked.map((checkbox) => checkbox.value)

  for (const button of Object.values(buttons)) {
    if (button) {
      button.disabled = true
    }
  }
  try {
    await callApi<{ count: number }>(
      data.api,
      `user_tags.pending.${action}`,
      { pwg_token: data.token, ids },
      { post: true }
    )
    checked.forEach((checkbox) => checkbox.closest('tr')?.remove())
    showBadge('saved', action === 'validate' ? data.labels.validated : data.labels.rejected)

    if (checkboxes().length === 0) {
      const empty = document.createElement('p')
      empty.className = 'user-tags-empty'
      empty.textContent = data.labels.none
      root.querySelector('table')?.replaceWith(empty)
      Object.values(buttons).forEach((button) => button?.closest('.savebar-footer-block')?.remove())
    }
  } catch (error) {
    showBadge('error', error instanceof Error && error.message ? error.message : data.labels.error)
  } finally {
    refresh()
  }
}

root.addEventListener('change', (event) => {
  if (selectAll && event.target === selectAll) {
    checkboxes().forEach((checkbox) => (checkbox.checked = selectAll.checked))
  }
  refresh()
})
buttons.validate?.addEventListener('click', () => void moderate('validate'))
buttons.reject?.addEventListener('click', () => void moderate('reject'))
