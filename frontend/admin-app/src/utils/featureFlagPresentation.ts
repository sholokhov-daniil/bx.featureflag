export function formatStrategyCount(count: number): string {
  const lastTwoDigits = count % 100
  if (lastTwoDigits >= 11 && lastTwoDigits <= 14) {
    return `${count} стратегий`
  }

  const lastDigit = count % 10
  const suffix = lastDigit === 1 ? 'стратегия' : lastDigit >= 2 && lastDigit <= 4 ? 'стратегии' : 'стратегий'

  return `${count} ${suffix}`
}

export function formatDateOnly(value: string): string {
  return value.match(/^(\d{2}\.\d{2}\.\d{4})(?:\s|$)/)?.[1] ?? value
}
