import React, { FormHTMLAttributes, useState } from 'react'
import { Field } from '../../interface/FieldServiceInterface';
import { Utils } from '../../utils/Utils';
import { useTranslation } from 'react-i18next';
import { StringKeyValueContainer } from '../../models/StringKeyValueContainer';
import { PageRoutes } from '../../models/RootEnum';
import { useNavigate } from 'react-router-dom';
import { Locals } from '../../helpers/Storage';
import { useAppSettings } from '../../hooks/useAppSettings';
import Modal from 'react-bootstrap/Modal';

const Fields = ({fields, handleSubmitForm} : {fields: Array<Field>, handleSubmitForm: () => void }) => {

  const { t, i18n } = useTranslation();
  const navigate = useNavigate()
  const app_settings = useAppSettings();
  const currentLocale = i18n.language;

  const [fieldValues, setFieldValues] = useState<StringKeyValueContainer>();
  const [errors, setErrors] = useState<StringKeyValueContainer>();
  const [showNewsletterModal, setShowNewletterModal] = useState<boolean>(false);

  const handleChange = (e: any) => {
    const {name, value, type} = e.target;
    setFieldValues(prev => {
      return {
        ...prev,
        [name] : type === 'checkbox' ? e.target.checked : value
      }
    })
  }

  const handleSubmit = (e: any) => {
    e.preventDefault()
    let registration_expire_after = Number(app_settings.appSettings?.registration_expire_after) ?? 48;
    let expire_at = new Date().getTime()+(registration_expire_after*60*60*1000);

    const stringifyForm = JSON.stringify(fieldValues);
    localStorage.setItem(Locals.REGISTRATION_DATA, stringifyForm);
    localStorage.setItem(Locals.REGISTRATION_DATA_EXPIRE_AT, expire_at.toString());
    navigate(PageRoutes.CameraType);

    handleSubmitForm();
  }

  const renderFields = fields.map((field: Field) => {
      return <div className="field-item" key={`field_${field?.id}`}>
        {['text', 'email', 'number'].includes(field.field_type ?? '') && 
          <div className="form-group">
            <input type={field.field_type}
              className="form-control input-box"
              placeholder={Utils.getFieldName(field?.name ?? '', currentLocale) + (field.required ? '*' : '') }
              name={field?.slug?.toString()}
              required={field.required ?? false}
              onChange={handleChange}
              value={fieldValues?.[field?.slug?.toString()] ?? ""}
            />
          </div>
        }

        {field.field_type === 'date' && 
          <div className="form-group">
            <input type={`date`}
              className="form-control input-box"
              placeholder={Utils.getFieldName(field?.name ?? '', currentLocale)}
              name={field?.slug?.toString()}
              required={field.required ?? false}
              onChange={handleChange}
              value={fieldValues?.[field?.slug?.toString()] ?? ""}
            />
          </div>
        }

        {(field.field_type === 'radio' && (field?.field_options?.length ?? 0) > 0 ) &&
          <div className="form-group">
            <label>{Utils.getFieldName(field?.name ?? '', currentLocale)}</label>
            {field?.field_options?.map((fo, fo_index) => {
                return (
                  <div className="form-check" key={field?.id + '_' + fo?.id}>
                    <input className="form-check-input"
                      type="radio"
                      name={field?.slug?.toString()}
                      id={fo?.id + field?.id?.toString()}
                      value={Utils.getFieldName(fo?.value ?? '', currentLocale)}
                      onChange={handleChange}
                      checked={(fieldValues?.[field?.slug?.toString()] == Utils.getFieldName(fo?.value ?? '', currentLocale)) ? true : false}
                    />
                    <label className="form-check-label" htmlFor={fo?.id + field?.id?.toString()}>
                      {Utils.getFieldName(fo?.value ?? '', currentLocale)}
                    </label>
                  </div>
                )
              })}
          </div>
        }

        {field.field_type === 'checkbox' &&
          <div className="form-group form-check">
            <input className="form-check-input"
              type="checkbox"
              name={field?.slug?.toString()}
              id={field?.id?.toString()}
              value="1"
              onChange={handleChange}
              required={field.required ?? false}
              checked={(fieldValues?.[field?.slug?.toString()] == true) ? true : false}
            />
            <label className="form-check-label" htmlFor={field?.id?.toString() ?? ""}>
              {Utils.getFieldName(field?.name ?? '', currentLocale)}
            </label>

            {field.slug === 'accept_mail_newsletter' && 
              <a href="#" style={{textDecoration: 'underline'}} onClick={(e) => {
                e.preventDefault();
                setShowNewletterModal(true);
              }}>{t('general.more_info')}</a>
            }
          </div>
        }

        {(field.field_type === 'dropdown' && (field?.field_options?.length ?? 0) > 0 ) && 
          <div className="form-group position-relative">
            <select className="form-select input-box" defaultValue={""} onChange={handleChange} required={field.required ?? false} name={field?.slug?.toString()}>
              <option value="" disabled>{Utils.getFieldName(field?.name ?? '', currentLocale)}</option>
              {field?.field_options?.map((fo) => {
                return <option key={field?.id + '_' + fo?.id} value={Utils.getFieldName(fo?.value ?? '', currentLocale)}>{Utils.getFieldName(fo?.value ?? '', currentLocale)}</option>
              })}
            </select>
            <span className="select-arrow">
              <svg fill="none" strokeWidth="1.5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                  <path d="m6 9 6 6 6-6" strokeLinecap="round" strokeLinejoin="round" className="stroke-000000"></path>
              </svg>
            </span>
          </div>
        }

      </div>
  })

  return (
    <div className="fields-wrapper">
      {fields.length > 0 &&
        <form onSubmit={handleSubmit} id="registration_form">
          {renderFields}

          <div className="form-group">
            <button type="submit" className="main-btn" style={{width: '60%'}}>
              {t('registration.submit_button')}
            </button>
          </div>
        </form>
      }

      <Modal centered show={showNewsletterModal} onHide={() => setShowNewletterModal(false)}>
        <Modal.Body>
          {t('general.newsletter_content')}

          <div className="text-center mt-3">
            <a style={{textDecoration: 'underline'}} href="#" onClick={(e) => {
              e.preventDefault();
              setShowNewletterModal(false)
            }}>
              {t('general.close')}
            </a>
          </div>
        </Modal.Body>
        </Modal>
    </div>
    
  )
}

export default Fields