import { useOutletContext } from 'react-router-dom'
import type { AppServiceState } from '../redux/slices/AppServiceSlice'

export function useAppSettings() {
  return useOutletContext<AppServiceState>()
}
