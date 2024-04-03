import { createAsyncThunk, createSlice } from '@reduxjs/toolkit'
import { AppContainer } from '../../helpers/inversify.config'
import { TYPES } from '../../helpers/types'
import type { SNTLError } from './AppServiceSlice'
import { Field, FieldServiceInterface } from '../../interface/FieldServiceInterface'
import { FieldApi } from '../../Apis/PROXClient'

export interface FieldState {
  loading?: boolean | null
  fields: Array<Field>
  error?: SNTLError | null
}
const initialState: FieldState = {
  loading: null,
  fields: [
    {
        "id": 3,
        "name": {
            "en": "Language",
            "fr": "Langue",
            "nl": "Taal",
            "de": "Sprache"
        },
        "slug": "language",
        "field_type": "text",
        "group": "Person Information",
        "required": true,
        "field_options": []
    },
    {
        "id": 1,
        "name": {
            "en": "First Name",
            "fr": "Pr\u00e9nom",
            "nl": "Voornaam",
            "de": "Vorname"
        },
        "slug": "first_name",
        "field_type": "text",
        "group": "Person Information",
        "required": true,
        "field_options": []
    },
    {
        "id": 22,
        "name": {
            "en": "Interest",
            "fr": "Interest in Fr",
            "nl": "Interest in nl",
            "de": "Interest in de"
        },
        "slug": "interest_1",
        "field_type": "dropdown",
        "group": "Administration",
        "required": false,
        "field_options": [
            {
                "id": 4,
                "value": {
                    "en": "Football",
                    "fr": "Football",
                    "nl": "Football",
                    "de": "Football"
                }
            },
            {
                "id": 5,
                "value": {
                    "en": "Vollyball",
                    "fr": "Vollyball",
                    "nl": "Vollyball",
                    "de": "Vollyball"
                }
            },
            {
                "id": 6,
                "value": {
                    "en": "Cricket",
                    "fr": "Cricket",
                    "nl": "Cricket",
                    "de": "Cricket"
                }
            }
        ]
    },
    {
        "id": 2,
        "name": {
            "en": "Last Name",
            "fr": "Nom de famille",
            "nl": "Achternaam",
            "de": "Familienname"
        },
        "slug": "last_name",
        "field_type": "text",
        "group": "Person Information",
        "required": false,
        "field_options": []
    },
    {
        "id": 17,
        "name": {
            "en": "CM perm",
            "fr": "CM permanente",
            "nl": "CM toegestaan",
            "de": "CM zul"
        },
        "slug": "optin",
        "field_type": "checkbox",
        "group": "Optin",
        "required": true,
        "field_options": []
    }
],
  error: null,
}

export const getFields = createAsyncThunk<Array<Field>, void, { rejectValue: SNTLError }>(
  'getFields',
  async () => await AppContainer.get<FieldServiceInterface>(TYPES.FieldServiceInterface).getFields(),
)

const fieldSlice = createSlice({
  initialState,
  extraReducers: (builder) => {
    builder
      .addCase(getFields.pending, (state: FieldState) => {
        state.loading = true
        return state
      })
      .addCase(getFields.fulfilled, (state: FieldState, action) => {
        // Add user to the state array
        state.fields = action.payload
        state.loading = false
        return state
      })
      .addCase(getFields.rejected, (state: FieldState, action) => {
        // Add user to the state array
        state.error = action.payload
        state.loading = false
        return state
      })
  },
  name: 'fields',
  reducers: {
    nop: (state) => state,
  },
})

export const fieldReducer = fieldSlice.reducer
