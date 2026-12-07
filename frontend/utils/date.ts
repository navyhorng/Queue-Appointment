export function getPhnomPenhToday(): string {
  return new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Phnom_Penh',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).format(new Date())
}

export function formatUsd(amount: number | string): string {
  const num = typeof amount === 'string' ? Number.parseFloat(amount) : amount
  return `$${num.toFixed(2)}`
}
