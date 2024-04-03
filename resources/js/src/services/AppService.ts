import { AppSettings } from '../models/AppSettings'
import { PageTranslations } from '../models/Translations'

export interface AppService {
  getAppSettings(): Promise<AppSettings>
  getTranslations(translation_url: string): Promise<PageTranslations>
}

