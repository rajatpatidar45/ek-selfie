import React, { ChangeEvent, FormHTMLAttributes, useRef, useState } from 'react'
import { Field } from '../../interface/FieldServiceInterface';
import { Utils } from '../../utils/Utils';
import { useTranslation } from 'react-i18next';
import { StringKeyValueContainer } from '../../models/StringKeyValueContainer';
import { PageRoutes } from '../../models/RootEnum';
import { useNavigate } from 'react-router-dom';
import { Locals } from '../../helpers/Storage';
import { useAppSettings } from '../../hooks/useAppSettings';
import Modal from 'react-bootstrap/Modal';
import { RegisterApi } from '../../Apis/PROXClient';
import { Spinner } from '../common/Spinner';
import countries from '../../mock-data/countries.json'
import { isValid, parse } from 'date-fns';

const Fields = ({fields, handleSubmitForm} : {fields: Array<Field>, handleSubmitForm: () => void }) => {

  const { t, i18n } = useTranslation();
  const navigate = useNavigate()
  const app_settings = useAppSettings();
  const currentLocale = i18n.language;

  const [fieldValues, setFieldValues] = useState<StringKeyValueContainer>({mobile_number_country_code : "+32"});
  const [errors, setErrors] = useState<StringKeyValueContainer>({});
  const [showNewsletterModal, setShowNewletterModal] = useState<boolean>(false);

  const [saving, setSaving] = useState<boolean>(false)

  const handleChange = (e: any) => {
    const {name, value, type} = e.target;
    let _value = value;
      // console.info({name, value, type})
    if (name === 'birthdate'){
        let input = e.target.value.replace(/\D/g, '');  // Remove non-numeric characters
        let formattedDate = 'dd/mm/yyyy';  // Placeholder format
        let cursorPosition = e.target.selectionStart;  // Capture the cursor position

        // Handle backspace when user deletes first component
        if (input.length === 0) {
            e.target.value = formattedDate;
            return;
        }

        // Replace day (first two digits)
        if (input.length >= 1) {
            formattedDate = formattedDate.replace('dd', input.slice(0, 2));
        } else {
            formattedDate = formattedDate.replace('dd', 'dd');  // Reset to 'dd' if cleared
        }

        // Replace month (next two digits after day)
        if (input.length >= 3) {
            formattedDate = formattedDate.replace('mm', input.slice(2, 4));
        } else {
            formattedDate = formattedDate.replace('mm', 'mm');  // Reset to 'mm' if cleared
        }

        // Replace year (next four digits after month)
        if (input.length >= 5) {
            formattedDate = formattedDate.replace('yyyy', input.slice(4, 8));
        } else {
            formattedDate = formattedDate.replace('yyyy', 'yyyy');  // Reset to 'yyyy' if cleared
        }

        // Update the input value to show the formatted date
        e.target.value = formattedDate;

        // Restore cursor position appropriately, ensuring it skips over '/'
        let newCursorPos = cursorPosition;

        if (cursorPosition === 3 || cursorPosition === 6) {
            newCursorPos++;  // Skip over the '/' when typing or deleting
        }

        e.target.setSelectionRange(newCursorPos, newCursorPos);  // Set cursor
        // Limit to 10 characters (dd/mm/yyyy)
        _value = formattedDate
    }
    if (name === 'email') {
      const strictEmailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
      setErrors(prev => {
        const newErrors = { ...prev };

        if (!strictEmailRegex.test(value)) {
          newErrors[name] = 'Invalid email format';
        } else {
          delete newErrors[name];
        }

        return newErrors;
      });
    }
    // if(errors?.[name]){
    //   setErrors(prev => {
    //     delete prev[name];
    //     return {...prev}
    //   })
    // }

    setFieldValues(prev => {
      return {
        ...prev,
        [name] : type === 'checkbox' ? e.target.checked : _value
      }
    })
  }

  const handleSubmit = (e: any) => {
    e.preventDefault()
    if (errors && Object.keys(errors).length > 0) return;
    setSaving(true)
    const payload = { locale: currentLocale, fields: fieldValues, email : fieldValues?.email }
    // console.info({ payload })
    RegisterApi.register(payload).then((res) => {
      const mail_recipient = res.data;
      let registration_expire_after = Number(app_settings.appSettings?.registration_expire_after) ?? 48;
      let expire_at = new Date().getTime()+(registration_expire_after*60*60*1000);

      const stringifyForm = JSON.stringify(mail_recipient?.data);
      localStorage.setItem(Locals.MAIL_RECIPIENT_ID, mail_recipient?.id);
      localStorage.setItem(Locals.REGISTRATION_DATA, stringifyForm);
      localStorage.setItem(Locals.REGISTRATION_DATA_EXPIRE_AT, expire_at.toString());

      setSaving(false)
      navigate(PageRoutes.CameraType);
      handleSubmitForm();

    }).catch((err) => {
      console.log(err);
      setSaving(false)

      if(err?.response?.status === 422) {
        const tmpErrors = err?.response?.data?.errors;
        var errs = {...errors};
        Object.keys(tmpErrors).forEach(key => {
          if(key.startsWith('fields.')){
            errs[key.replace('fields.', '')] = tmpErrors[key][0]
          }else{
            errs[key] = tmpErrors[key][0];
          }
        })

        setErrors(errs);
      }
    })
  }

  const getColNumber = (field_slug) => {
    if(field_slug === 'mobile_number_country_code'){
      return 'col-4 pe-0'
    }else if(field_slug === 'mobile_number'){
      return 'col-8'
    }else if(field_slug === 'postal_code'){
      return 'col-5 pe-0'
    }else if(field_slug === 'birthdate'){
      return 'col-7'
    }else{
      return 'col-12'
    }
  }

  const inputRef = useRef(null);
  const changeType = () => {
    // if (inputRef.current) {
    //   inputRef.current.type = 'date';
    // }
  }
  
  const handledateBlur = (e: ChangeEvent<HTMLInputElement>) => {
    const { name, value } = e.target;
  
    const dobDate = parse(value, 'dd/MM/yyyy', new Date());
    const currentDate = new Date();
    const minAgeDate = new Date(currentDate.getFullYear() - 18, currentDate.getMonth(), currentDate.getDate());
  
    const isValidDate = isValid(dobDate);
    console.log('Is valid date: ' + isValidDate);
  
    setErrors(prev => {
      const newErrors = { ...prev };
      if (!isValidDate) {
        newErrors[name] = 'Invalid date, please check format.';
      } else if (dobDate > minAgeDate) {
        newErrors[name] = 'You must be at least 18 years old.';
      } else {
        delete newErrors[name]; 
      }
      return newErrors;
    });
  };

  const renderFields = fields.map((field: Field) => {
      return <div className={`field-item ${getColNumber(field.slug)}`} key={`field_${field?.id}`}>
        {['text', 'email', 'number'].includes(field.field_type ?? '') &&
          <div className="form-group">
            <input type={field.field_type}
              className={`form-control input-box ${errors?.[field.slug] ? 'is-invalid' : ''}`}
              placeholder={Utils.getFieldName(field?.name ?? '', currentLocale) + (field.required ? '*' : '') }
              name={field?.slug?.toString()}
              required={field.required ?? false}
              onChange={handleChange}
              minLength={field?.meta_attributes?.min ?? 0}
              maxLength={field?.meta_attributes?.max ?? 0}
              value={fieldValues?.[field?.slug?.toString()] ?? ""}
            />
            { (errors?.[field.slug] && fieldValues?.[field?.slug?.toString()]?.length > 0) ? <p className="text-danger pt-0">{errors?.[field.slug]}</p> : ''}

          </div>
        }

        {field.field_type === 'date' &&
          <div className="form-group">
            <input
              ref={inputRef}
              type="text"
              onFocus={changeType}
              onBlur={handledateBlur}
              className={`form-control input-box ${errors?.[field.slug] ? 'is-invalid' : ''} `}
              placeholder={Utils.getFieldName(field?.name ?? '', currentLocale) + (field.required ? '*' : '')}
              name={field?.slug?.toString()}
              required={field.required ?? false}
              onChange={handleChange}
              value={fieldValues?.[field?.slug?.toString()] ?? ""}
            />
            { (errors?.[field.slug] && fieldValues?.[field?.slug?.toString()]?.length > 0) ? <p className="text-danger pt-0">{errors?.[field.slug]}</p> : ''}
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
            <select className={`form-control input-box ${errors?.[field.slug] ? 'is-invalid' : ''} `} defaultValue={"+32"} onChange={handleChange} required={field.required ?? false} name={field?.slug?.toString()}>
              {/* <option value="" disabled>{Utils.getFieldName(field?.name ?? '', currentLocale)}</option> */}
              {field?.slug === "mobile_number_country_code" ? countries.map((cntr) => {
                return <option key={cntr.code} value={cntr.dial_code}>
                  {cntr.code} ({cntr.dial_code})
                </option>
              })
              :
              field?.field_options?.map((fo) => {
                return <option key={field?.id + '_' + fo?.id} value={Utils.getFieldName(fo?.value ?? '', currentLocale)}>{Utils.getFieldName(fo?.value ?? '', currentLocale)}</option>
              })}
            </select>
            { (errors?.[field.slug] && fieldValues?.[field?.slug?.toString()]?.length > 0) ? <p className="text-danger pt-0">{errors?.[field.slug]}</p> : ''}

            {/* <span className="select-arrow">
              <svg fill="none" strokeWidth="1.5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                  <path d="m6 9 6 6 6-6" strokeLinecap="round" strokeLinejoin="round" className="stroke-000000"></path>
              </svg>
            </span> */}
          </div>
        }

      </div>
  })

  return (
    <div className="fields-wrapper">
      {fields.length > 0 &&
        <form onSubmit={handleSubmit} id="registration_form" autoComplete="off" >
          <div className="row">
          {renderFields}

          <div className="form-group">
            <button type="submit" className="main-btn" style={{width: '60%'}} disabled={saving}>
              {!saving ? t('registration.submit_button') :
                <Spinner animating color="#fff" />
              }
            </button>
          </div>
          </div>
        </form>
      }

      <Modal centered show={showNewsletterModal} onHide={() => setShowNewletterModal(false)}>
        <Modal.Body>
          {t('general.newsletter_content')}
          <br />
          <br />
          {t('general.if_not_accept_newsletter')}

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
