import { StringKeyValueContainer } from '../models/StringKeyValueContainer'

export interface FieldOption {
  id?: number | null,
  value?: StringKeyValueContainer
}

export interface Field {
  id?: number | null,
  name?: StringKeyValueContainer,
  slug?: string | null,
  field_type?: 'text' | 'email' | 'number' | 'radio' | 'checkbox' | 'date' | 'dropdown',
  group?: string | null,
  field_options?: Array<FieldOption> | null,
  placeholder?: StringKeyValueContainer,
  meta_attributes?: StringKeyValueContainer,
  required?: boolean | null,
}

export interface FieldServiceInterface {
  getFields(): Promise<Array<Field>>
}

