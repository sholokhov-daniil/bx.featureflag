import type { FeatureFlagItem, FeatureFlagsFilterCode } from '@/types/featureFlag'
import { getFlagRemovalState } from './featureFlagDates'

export function isFlagMatchedByFilter(flag: FeatureFlagItem, filter: FeatureFlagsFilterCode): boolean {
  switch (filter) {
    case 'enabled':
      return flag.enabled
    case 'disabled':
      return !flag.enabled
    case 'deleting':
      return isFlagDeleting(flag)
    case 'expired':
      return getFlagRemovalState(flag.removePlannedAt) === 'expired'
    case 'all':
    default:
      return true
  }
}

function isFlagDeleting(flag: FeatureFlagItem): boolean {
  return flag.removePlannedAt !== '' && getFlagRemovalState(flag.removePlannedAt) !== 'expired'
}

export function isFlagMatchedBySearch(flag: FeatureFlagItem, query: string): boolean {
  const normalizedQuery = query.trim().toLowerCase()
  if (normalizedQuery === '') {
    return true
  }

  return [
    flag.name,
    flag.code,
    flag.tag?.name ?? '',
  ].some((value) => value.toLowerCase().includes(normalizedQuery))
}
