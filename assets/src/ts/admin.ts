/*
 * This file is part of user_tags package
 *
 * Copyright(c) Nicolas Roudaire  https://www.phyxo.net/
 * Licensed under the GPL version 2.0 license.
 *
 * For the full copyright and license information, please view the COPYING
 * file that was distributed with this source code.
 */

let timer: number | undefined

export function showBadge(kind: 'saved' | 'error', text: string): void {
  const badges = {
    saved: document.getElementById('user-tags-saved'),
    error: document.getElementById('user-tags-error'),
  }

  for (const [name, badge] of Object.entries(badges)) {
    if (badge) {
      // The admin theme sets display:block on the badges, which overrides the hidden attribute.
      badge.style.display = name === kind ? '' : 'none'
    }
  }

  const badge = badges[kind]
  const span = badge?.querySelector('span')
  if (span) {
    span.textContent = text
  }

  window.clearTimeout(timer)
  if (kind === 'saved') {
    timer = window.setTimeout(() => badge && (badge.style.display = 'none'), 5000)
  }
}
