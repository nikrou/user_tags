/*
 * This file is part of user_tags package
 *
 * Copyright(c) Nicolas Roudaire  https://www.phyxo.net/
 * Licensed under the GPL version 2.0 license.
 *
 * For the full copyright and license information, please view the COPYING
 * file that was distributed with this source code.
 */

export type Params = Record<string, string | number | boolean | ReadonlyArray<string | number>>

interface WsResponse<T> {
  stat: 'ok' | 'fail'
  result?: T
  err?: number
  message?: string
}

export class ApiError extends Error {}

export async function callApi<T>(
  api: string,
  method: string,
  params: Params = {},
  { post = false, signal }: { post?: boolean; signal?: AbortSignal } = {}
): Promise<T> {
  const body = new URLSearchParams()
  for (const [name, value] of Object.entries(params)) {
    if (Array.isArray(value)) {
      value.forEach((item) => body.append(`${name}[]`, String(item)))
    } else {
      body.append(name, String(value))
    }
  }

  const url = `${api}&method=${encodeURIComponent(method)}`
  const response = post
    ? await fetch(url, {
        method: 'POST',
        body,
        signal,
        credentials: 'same-origin',
      })
    : await fetch(`${url}&${body}`, { signal, credentials: 'same-origin' })

  const json = (await response.json()) as WsResponse<T>
  if (json.stat !== 'ok') {
    throw new ApiError(json.message ?? response.statusText)
  }

  return json.result as T
}

export function readData<T>(): T {
  const script = document.getElementById('user-tags-data')
  if (!script?.textContent) {
    throw new Error('user_tags: missing #user-tags-data')
  }

  return JSON.parse(script.textContent) as T
}

export function fillPlaceholder(label: string, value: string): string {
  return label.replace('%s', value)
}
