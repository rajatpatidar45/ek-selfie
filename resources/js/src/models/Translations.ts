/*
Language Translation
 */
import { StringKeyValueContainer } from './StringKeyValueContainer'

export interface PageTranslation {
  launch: StringKeyValueContainer | null,
  choose_artist: StringKeyValueContainer | null,
  registration: StringKeyValueContainer | null,
  preview: StringKeyValueContainer | null,
  thankyou: StringKeyValueContainer | null
}

/*
Multiple Language Translation
{
  'NL': {
      launch: StringKeyValueContainer | null,
      choose_artist: StringKeyValueContainer | null,
      registration: StringKeyValueContainer | null,
      preview: StringKeyValueContainer | null,
      thankyou: StringKeyValueContainer | null
  },
  'EN': {
      launch: StringKeyValueContainer | null,
      choose_artist: StringKeyValueContainer | null,
      registration: StringKeyValueContainer | null,
      preview: StringKeyValueContainer | null,
      thankyou: StringKeyValueContainer | null
  },
}
 */
export interface PageTranslations {
  [key: string]: PageTranslation | null
}
