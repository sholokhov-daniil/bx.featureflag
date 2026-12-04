export interface TagColorOption {
  color: string
  name: string
}

export const DEFAULT_TAG_COLOR = '#64748b'

export const TAG_COLORS: TagColorOption[] = [
  { color: '#64748b', name: 'Серый' },
  { color: '#3974cf', name: 'Синий' },
  { color: '#7955b6', name: 'Фиолетовый' },
  { color: '#16877e', name: 'Бирюзовый' },
  { color: '#b57925', name: 'Янтарный' },
  { color: '#37835a', name: 'Зелёный' },
  { color: '#2786b5', name: 'Голубой' },
  { color: '#76872f', name: 'Оливковый' },
  { color: '#c26836', name: 'Оранжевый' },
  { color: '#bd5057', name: 'Красный' },
  { color: '#b85b87', name: 'Розовый' },
  { color: '#8a6954', name: 'Коричневый' },
]

export function getTagColorName(color: string): string {
  return TAG_COLORS.find(option => option.color === color)?.name ?? 'Серый'
}

export function getTagColorStyle(color: string): Record<string, string> {
  return { '--tag-color': color || DEFAULT_TAG_COLOR }
}
