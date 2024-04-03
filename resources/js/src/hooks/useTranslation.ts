import { useOutletContext } from 'react-router-dom'
import type { TranslationState } from '../HOC/withAppSettings'

export function useTranslation() {
  return useOutletContext<TranslationState>()
}
